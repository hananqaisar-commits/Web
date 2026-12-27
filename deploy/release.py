"""Validate the Cloudflare Pages target and verify the published release."""

import json
import os
import re
import sys
import time
from pathlib import Path
from urllib.error import HTTPError, URLError
from urllib.parse import urlsplit
from urllib.request import HTTPRedirectHandler, Request, build_opener

DIST = Path("dist")


class NoRedirects(HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


http = build_opener(NoRedirects())


def require(valid, message):
    if not valid:
        raise ValueError(message)


def checked_env(name, pattern, hint):
    value = os.environ.get(name, "").strip()
    require(re.fullmatch(pattern, value), hint)
    return value


def production_url():
    name = r"[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?"
    return checked_env(
        "PRODUCTION_URL",
        rf"https://(?:{name}\.)+com/?",
        "Set PRODUCTION_URL to the final HTTPS .com origin, without a page path.",
    ).rstrip("/")


def project_name():
    return checked_env(
        "CLOUDFLARE_PAGES_PROJECT", r"[a-z0-9][a-z0-9-]*", "Set CLOUDFLARE_PAGES_PROJECT to the Pages project name."
    )


def read_json(path):
    return json.loads(path.read_text(encoding="utf-8"))


def check_catalogue():
    packages = read_json(Path("content/packages.json"))
    expected = {item["id"] for item in packages if item["sample"] is False}
    published = {page.parent.name for page in DIST.glob("package/*/index.html")}
    require(published == expected, "Production output must contain exactly the catalogue entries marked as live.")
    guide = read_json(DIST / "assets/travel-guide.json")
    require({offer["id"] for offer in guide["offers"]} == expected, "Chat catalogue is out of sync.")
    require('class="sample-badge"' not in (DIST / "index.html").read_text(), "Homepage contains sample packages.")
    print(f"Verified production catalogue with {len(published)} live packages.")


def prepare():
    production_url()
    project_name()
    check_catalogue()
    contact = (DIST / "contact-us/index.html").read_text(encoding="utf-8")
    require(
        re.search(r'href="(?:mailto:|https://wa\.me/)', contact) or 'data-direct="1"' in contact,
        "Set a public enquiry email or WhatsApp number, or configure direct delivery, before launching.",
    )
    release = {
        "commit": checked_env("GITHUB_SHA", r"[a-f0-9]{40}", "Missing release commit."),
        "run": checked_env("GITHUB_RUN_ID", r"\d+", "Missing release run ID."),
        "attempt": checked_env("GITHUB_RUN_ATTEMPT", r"\d+", "Missing release attempt."),
    }
    (DIST / "release.json").write_text(json.dumps(release) + "\n", encoding="utf-8")


def pages_api(endpoint="", method="GET"):
    project = project_name()
    account = checked_env("CLOUDFLARE_ACCOUNT_ID", r"[a-fA-F0-9]{32}", "Set the Cloudflare account ID secret.")
    token = os.environ.get("CLOUDFLARE_API_TOKEN", "")
    require(bool(token), "Set the Cloudflare Pages API token secret.")
    request = Request(
        f"https://api.cloudflare.com/client/v4/accounts/{account}/pages/projects/{project}{endpoint}", method=method,
        headers={"Authorization": f"Bearer {token}", "Accept": "application/json"},
    )
    with http.open(request, timeout=15) as response:
        payload = json.load(response)
    require(payload.get("success"), "Cloudflare rejected the Pages operation.")
    return payload["result"]


def active_deployment(info):
    active = info.get("canonical_deployment") or {}
    return active.get("id"), active.get("deployment_trigger", {}).get("metadata", {}).get("commit_hash")


def check_target():
    host = urlsplit(production_url()).hostname
    info = pages_api()
    require(info["production_branch"] == "main", "Set the Pages production branch to main before publishing.")
    require(host in info.get("domains", []), "Attach PRODUCTION_URL as a custom domain on the selected Pages project.")
    source = (info.get("source") or {}).get("config", {})
    require(
        not source or source.get("deployments_enabled") is False or source.get("production_deployments_enabled") is False,
        "Disable automatic production builds on this Git-integrated Pages project to keep releases manual.",
    )
    mail_enabled = os.environ.get("PUBLIC_TURNSTILE_SITE_KEY")
    chat_enabled = os.environ.get("PUBLIC_CHAT_SITE_KEY")
    if mail_enabled or chat_enabled:
        bindings = info["deployment_configs"]["production"].get("env_vars") or {}
        required = {"ALLOWED_HOSTS", "TURNSTILE_SECRET"}
        if mail_enabled:
            required.update({"MAIL_FROM", "MAIL_TO", "RESEND_API_KEY"})
        if chat_enabled:
            required.add("OPENROUTER_API_KEY")
        missing = required - {name for name, value in bindings.items() if value}
        require(not missing, "Missing Pages production bindings: " + ", ".join(sorted(missing)))
        for name in required & {"TURNSTILE_SECRET", "RESEND_API_KEY", "OPENROUTER_API_KEY"}:
            require(bindings[name].get("type") == "secret_text", f"Store {name} as a Pages secret.")
        hosts = bindings["ALLOWED_HOSTS"].get("value", "").split(",")
        require(host in {item.strip().lower() for item in hosts}, "Add the .com hostname to ALLOWED_HOSTS.")
    previous, _ = active_deployment(info)
    if previous and os.environ.get("GITHUB_OUTPUT"):
        require(re.fullmatch(r"[a-f0-9-]{36}", previous), "Invalid Pages deployment ID.")
        with open(os.environ["GITHUB_OUTPUT"], "a", encoding="utf-8") as outputs:
            print(f"previous={previous}", file=outputs)
    print("Verified Pages project, production branch and attached domain.")


def rollback():
    target = checked_env("PREVIOUS_DEPLOYMENT", r"[a-f0-9-]{36}", "Missing previous production deployment.")
    expected = checked_env("GITHUB_SHA", r"[a-f0-9]{40}", "Missing release commit.")
    current, commit = active_deployment(pages_api())
    require(current and current != target and commit == expected, "Production has moved or is unchanged. No rollback attempted.")
    restored = pages_api(f"/deployments/{target}/rollback", "POST")
    require(restored["id"] == target, "Unexpected rollback response.")
    for _ in range(8):
        if active_deployment(pages_api())[0] == target:
            print("Previous production deployment reactivated.")
            return
        time.sleep(5)
    raise ValueError("Confirm the active release in Cloudflare Pages.")


def read_url(origin, path, status=200):
    request = Request(origin + path, headers={"Cache-Control": "no-cache"})
    try:
        response = http.open(request, timeout=10)
    except HTTPError as error:
        response = error
    with response:
        require(response.status == status, f"{path} returned HTTP {response.status}; expected {status}.")
        return response.headers, response.read()


def smoke():
    origin = production_url()
    expected = read_json(DIST / "release.json")
    for attempt in range(10):
        try:
            headers, body = read_url(origin, f"/release.json?run={expected['run']}-{expected['attempt']}")
            require(json.loads(body) == expected, "The new release has not reached the domain yet.")
            require("no-store" in headers.get("Cache-Control", ""), "Release marker is missing Cache-Control: no-store.")
            break
        except (ValueError, URLError, TimeoutError):
            if attempt == 9:
                raise
            time.sleep(5)

    for path, marker in {
        "/": b"<title>Umrah packages from the UK | Axxis Travels</title>",
        "/robots.txt": b"Sitemap:",
        "/sitemap.xml": b"<urlset",
        "/about-us/": b"about-page",
        "/international-tours/": b"service-tours",
        "/hotels/": b"service-hotels",
        "/visa-assistance/": b"service-visa",
        "/umrah-packages/": b"catalog-page",
        "/contact-us/": b'id="contact-message"',
        "/get-a-quote/": b'id="quote-form"',
    }.items():
        headers, body = read_url(origin, path)
        require(marker in body, f"{path} is missing the expected page content.")
        require(headers.get("X-Content-Type-Options") == "nosniff", f"{path} is missing its security headers.")
        require(headers.get("Content-Security-Policy"), f"{path} is missing its Content Security Policy.")

    homepage = (DIST / "index.html").read_text(encoding="utf-8")
    stylesheet = re.search(r'href="(/assets/style\.css\?v=[a-f0-9]+)"', homepage)
    require(stylesheet is not None, "The build is missing the versioned stylesheet URL.")
    headers, body = read_url(origin, stylesheet[1])
    require(body == (DIST / "assets/style.css").read_bytes(), "The domain is serving an unexpected stylesheet.")
    require("max-age=" in headers.get("Cache-Control", ""), "Stylesheet is missing its cache policy.")
    read_url(origin, "/axxis-release-smoke-missing-page/", 404)
    headers, body = read_url(origin, "/api/enquiry", 405)
    require(json.loads(body) == {"accepted": False}, "The Pages enquiry function did not respond as expected.")
    require("no-store" in headers.get("Cache-Control", ""), "Enquiry response is missing Cache-Control: no-store.")
    headers, body = read_url(origin, "/api/chat", 405)
    require(json.loads(body) == {} and "no-store" in headers.get("Cache-Control", ""), "Check the chat endpoint.")
    print(f"Verified release {expected['commit']} on {origin}. No enquiries sent.")


if __name__ == "__main__":
    tasks = {"check-catalogue": check_catalogue, "prepare": prepare, "check-target": check_target, "smoke": smoke, "rollback": rollback}
    if len(sys.argv) != 2 or sys.argv[1] not in tasks:
        sys.exit("Usage: python3 deploy/release.py {check-catalogue|prepare|check-target|smoke|rollback}")
    try:
        tasks[sys.argv[1]]()
    except (ValueError, KeyError, OSError) as error:
        sys.exit(f"Release check failed: {error}")
