"""Package a static Hostinger release and verify the public site without sending mail."""
import hashlib
import json
import os
import re
import sys
import time
from pathlib import Path
from urllib.error import HTTPError, URLError
from urllib.request import HTTPRedirectHandler, Request, build_opener
from zipfile import ZIP_DEFLATED, ZipFile

DIST = Path("dist")
UK = "https://axxistravel.co.uk"
WORLD = "https://axxistravel.com"
ORIGIN = os.environ.get("PRODUCTION_URL", UK).rstrip("/")
BUNDLE = Path("output/hostinger") / ("com" if ORIGIN == WORLD else "uk") / "axxis-hostinger-website.zip"
ENQUIRY_FILES = {"api/enquiry.php", "api/enquiry-settings.php"}


class NoRedirects(HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


http = build_opener(NoRedirects())


def require(valid, message):
    if not valid:
        raise ValueError(message)


def checked_env(name, pattern):
    value = os.environ.get(name, "").strip()
    require(re.fullmatch(pattern, value), f"Missing or invalid {name}.")
    return value


def production_url():
    require(ORIGIN in (UK, WORLD) and os.environ.get("PRODUCTION_URL", "").rstrip("/") == ORIGIN, "Unknown production URL.")
    return ORIGIN


def check_catalogue():
    packages = json.loads(Path("content/packages.json").read_text())
    expected = {item["id"] for item in packages if item["sample"] is False}
    published = {page.parent.name for page in DIST.glob("package/*/index.html")}
    require(expected and published == expected, "Production must contain exactly the approved offers.")
    print(f"Verified production catalogue with {len(published)} live packages.")


def release_marker():
    return {
        "commit": checked_env("GITHUB_SHA", r"[a-f0-9]{40}"),
        "run": checked_env("GITHUB_RUN_ID", r"[0-9]+"),
        "attempt": checked_env("BUILD_ATTEMPT" if os.environ.get("BUILD_ATTEMPT") else "GITHUB_RUN_ATTEMPT", r"[0-9]+"),
    }


def public_files():
    for path in sorted(DIST.rglob("*")):
        name = path.relative_to(DIST).as_posix()
        require(not path.is_symlink(), f"Refusing symlink in public build: {name}")
        if path.is_dir() or name in {"_headers", "_routes.json"}:
            continue
        require(not name.startswith("assets/footer-preview/"), "Footer reference assets cannot be published.")
        allowed = re.fullmatch(
            r"(?:[a-z0-9-]+/)*index\.(?:html|md)|(?:404|500|503)\.html|(?:robots|llms)\.txt|sitemap\.xml"
            r"|assets/(?:[\w-]+/)*[\w-]+(?:\.min)?\.(?:css|js|svg|woff2|webp)|assets/(?:fonts|vendor)/[\w.-]+-LICENSE\.txt"
            r"|assets/footer-marks/(?:(?:iata|atol|abta|aito|companies-house)\.jpg|PAYREXX-LICENSE\.txt)"
            r"|assets/images/axxis-social-preview\.jpg|assets/brand/axxis-favicon\.png",
            name,
        )
        require((allowed or name in ENQUIRY_FILES) and path.is_file(), f"Unexpected file in public build: {name}")
        if path.suffix == ".html":
            html = path.read_text()
            require('class="sample-badge"' not in html and 'data-turnstile="1"' not in html,
                    f"Demo content or Cloudflare-only enquiry delivery in {name}")
        yield name, path


def package():
    origin = production_url()
    check_catalogue()
    require(f"Sitemap: {origin}/sitemap.xml" in (DIST / "robots.txt").read_text(), "Preview build detected.")
    contact = (DIST / "contact/index.html").read_text()
    addresses = json.loads(Path("content/site.json").read_text())
    email = os.environ.get("PUBLIC_EMAIL", addresses["email"])
    support = addresses["support_email"]
    require(all(re.fullmatch(r"[a-zA-Z0-9._+-]+@axxistravel\.co\.uk", address) for address in [email, support]),
            "Expected the approved .co.uk inboxes.")
    require(all(f">{address}</a>" in contact for address in (email, support)), "Missing public inboxes.")
    require(contact.count('src="/assets/footer-marks/') == 11, "Incomplete footer logo set.")
    whatsapp = os.environ.get("PUBLIC_WHATSAPP") or addresses["whatsapp"]
    require(f'href="https://wa.me/{whatsapp}"' in contact and 'mailto:' not in contact,
            "Expected a separate chat shortcut and in-page submission.")
    files = dict(public_files())
    direct = 'action="/api/enquiry.php"' in contact
    require('aria-label="Submit Query"' in contact and direct and 'data-whatsapp=' not in contact,
            "Missing enquiry delivery method.")
    require(files.keys() & ENQUIRY_FILES == (ENQUIRY_FILES if direct else set()),
            "Enquiry endpoint does not match the delivery mode.")
    required = {"index.html", "assets/style.css", "404.html", "500.html", "503.html", "sitemap.xml"}
    require(required <= files.keys(), "Incomplete site build.")
    BUNDLE.parent.mkdir(parents=True, exist_ok=True)
    with ZipFile(BUNDLE, "w", compression=ZIP_DEFLATED) as archive:
        for name, path in files.items():
            archive.write(path, name)
        rules = Path("deploy/hostinger.htaccess").read_text().replace("@ORIGIN@", origin)
        archive.writestr(".htaccess", rules)
        if direct:
            archive.write("deploy/hostinger-api.htaccess", "api/.htaccess")
        archive.writestr("release.json", json.dumps(release_marker()) + "\n")
    digest = hashlib.sha256(BUNDLE.read_bytes()).hexdigest()
    BUNDLE.with_name("SHA256SUMS").write_text(f"{digest}  {BUNDLE.name}\n")
    print(f"Packaged {len(files) + 2 + direct} files, {BUNDLE.stat().st_size:,} bytes. SHA-256 {digest}")


def read_url(origin, path, status=200):
    request = Request(origin + path, headers={"Cache-Control": "no-cache"})
    try:
        response = http.open(request, timeout=10)
    except HTTPError as error:
        response = error
    with response:
        require(response.status == status, f"{path} returned HTTP {response.status}, expected {status}.")
        return response.headers, response.read(4 * 1024 * 1024)


def smoke(origin, expected, *, restoring=False):
    release_id = f"{expected['run']}-{expected['attempt']}"
    headers, body = read_url(origin, f"/release.json?run={release_id}")
    require(json.loads(body) == expected, "The requested release is not being served.")
    require("no-store" in headers.get("Cache-Control", ""), "Release marker is missing no-store.")
    pages = {
        "/": b'id="hero-heading"',
        "/robots.txt": f"Sitemap: {ORIGIN}/sitemap.xml".encode(),
        "/sitemap.xml": b"<urlset",
        "/about-us/": b"about-page",
        "/international-tours/": b"service-tours",
        "/hotels/": b"service-hotels",
        "/visa-assistance/": b"service-visa",
        "/umrah-packages/": b"catalog-page",
        "/get-a-quote/": b'id="quote-form"',
    }
    if not restoring:
        pages["/llms.txt"] = f"({ORIGIN}/sitemap.xml)".encode()
        pages["/index.md"] = f"[View this page]({ORIGIN}/)".encode()
    contact_path = "/contact/"
    for path, marker in pages.items():
        headers, body = read_url(origin, path)
        if restoring and path == "/robots.txt" and origin == WORLD and b"Sitemap: https://axxistravel.co.uk/sitemap.xml" in body:
            # Earlier .com snapshots used the UK sitemap.
            marker = b"Sitemap: https://axxistravel.co.uk/sitemap.xml"
        if not restoring and path.endswith("/"):
            require(f'rel="canonical" href="{ORIGIN}{path}"'.encode() in body, f"Incorrect canonical at {path}")
        if not restoring and path == "/sitemap.xml":
            require(f"<loc>{ORIGIN}/</loc>".encode() in body, "Incorrect sitemap origin.")
        require(marker in body, f"{path} is missing the expected content.")
        require(headers.get("X-Content-Type-Options") == "nosniff", f"Missing nosniff at {path}")
        require(headers.get("Content-Security-Policy"), f"Missing Content Security Policy at {path}")
        if path == "/":
            preview = "/assets/images/axxis-social-preview.jpg"
            if not restoring:
                require(b"<title>Axxis Travels | Umrah Packages from the UK</title>" in body
                        and b'"@type":"WebSite"' in body, "Missing homepage brand metadata.")
                favicon = "/assets/brand/axxis-favicon.png"
                require(f'rel="icon" type="image/png" sizes="96x96" href="{favicon}"'.encode() in body,
                        "Missing the square homepage favicon.")
                icon_headers, icon = read_url(origin, favicon)
                require(icon_headers.get_content_type() == "image/png" and icon.startswith(b"\x89PNG\r\n\x1a\n")
                        and icon[16:24] == (96).to_bytes(4, "big") * 2,
                        "Homepage favicon must be served as a 96 by 96 PNG.")
                require(f'property="og:image" content="{ORIGIN}{preview}"'.encode() in body, "Missing homepage share image.")
                image_headers, image = read_url(origin, preview)
                require(image_headers.get_content_type() == "image/jpeg" and image.startswith(b"\xff\xd8"),
                        "Homepage share image was not served as a JPEG.")
            stylesheet = re.search(rb'href="(/assets/style\.css\?v=([a-f0-9]{12}))"', body)
            require(stylesheet, "Missing versioned stylesheet.")
            css_headers, css = read_url(origin, stylesheet[1].decode())
            require(hashlib.sha256(css).hexdigest()[:12] == stylesheet[2].decode(), "Stale stylesheet.")
            require("max-age=" in css_headers.get("Cache-Control", ""), "Missing asset cache policy.")
        if restoring and path == "/sitemap.xml" and f"<loc>{ORIGIN}/contact-us/</loc>".encode() in body:
            contact_path = "/contact-us/"
    headers, contact = read_url(origin, contact_path)
    require(b'id="contact-message"' in contact, "Missing contact form.")
    direct = b'action="/api/enquiry.php"' in contact
    if not restoring:
        require(direct and b'data-whatsapp=' not in contact and b'aria-label="Submit Query"' in contact,
                "Missing enquiry channel.")
        require(b'id="flight-quote"' in read_url(origin, "/flights/")[1], "Missing flight enquiry.")
    if direct and origin.startswith("https://"):
        read_url(origin, "/api/enquiry.php", 405)
        read_url(origin, "/api/enquiry-settings.php", 403)
    require(headers.get("X-Content-Type-Options") == "nosniff" and headers.get("Content-Security-Policy"),
            "Missing contact page security headers.")
    _, missing = read_url(origin, "/axxis-release-smoke-missing-page/", 404)
    require(b"Page not found | Axxis Travels" in missing, "Missing branded 404.")
    print(f"Verified release {release_id} on {origin}. No enquiries sent.")


def verify_live(expected, *, restoring=False):
    origin = production_url()
    # Allow one full edge cache lifetime before declaring a stale release failed.
    for attempt in range(8):
        try:
            smoke(origin, expected, restoring=restoring)
            return
        except (ValueError, URLError, TimeoutError, OSError) as error:
            if attempt == 7:
                raise
            print(f"Waiting for the published site: {error}", flush=True)
            time.sleep(10)


if __name__ == "__main__":
    tasks = {"check-catalogue": check_catalogue, "package": package}
    if len(sys.argv) != 2 or sys.argv[1] not in tasks:
        sys.exit("Usage: python3 deploy/release.py {check-catalogue|package}")
    try:
        tasks[sys.argv[1]]()
    except (ValueError, KeyError, OSError) as error:
        sys.exit(f"Release check failed: {error}")
