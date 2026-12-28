"""Read-only checks of the public site. No form submissions or paid API calls."""
import socket
import ssl
import sys
import time
from html.parser import HTMLParser
from urllib.robotparser import RobotFileParser
from urllib.parse import urlsplit
from urllib.error import URLError

from release import production_url, read_url, require


class SearchTags(HTMLParser):
    def __init__(self):
        super().__init__()
        self.canonicals = []
        self.directives = []

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "link" and attrs.get("rel") == "canonical":
            self.canonicals.append(attrs.get("href"))
        if tag == "meta" and attrs.get("name", "").lower() in {"robots", "googlebot"}:
            self.directives.append(attrs.get("content", ""))


def check_search(origin, path, headers, body):
    if path == "/robots.txt":
        policy = RobotFileParser()
        policy.parse(body.decode().splitlines())
        for route in ("/", "/umrah-packages/", "/assets/style.css"):
            require(policy.can_fetch("Googlebot", origin + route), f"Googlebot blocked on {route}")
    elif path in ("/", "/umrah-packages/"):
        tags = SearchTags()
        tags.feed(body.decode())
        require(tags.canonicals == [origin + path], f"Incorrect canonical on {path}")
        directives = tags.directives + headers.get_all("X-Robots-Tag", [])
        for rule in directives:
            tokens = rule.lower().replace(",", " ").split()
            require(not {"noindex", "none"}.intersection(tokens), f"Indexing blocked on {path}")


def probe(origin):
    host = urlsplit(origin).hostname
    with socket.create_connection((host, 443), timeout=8) as sock:
        with ssl.create_default_context().wrap_socket(sock, server_hostname=host) as tls:
            expires = ssl.cert_time_to_seconds(tls.getpeercert()["notAfter"])
    days = (expires - time.time()) / 86400
    print(f"TLS certificate valid for {days:.1f} more days")
    require(days > 7, "TLS certificate has less than a week remaining")
    for path, expected, marker in [
        ("/", 200, b"Axxis Travels"),
        ("/umrah-packages/", 200, b"package-results"),
        ("/contact/", 200, b"contact-message"),
        ("/robots.txt", 200, f"Sitemap: {origin}/sitemap.xml".encode()),
        ("/sitemap.xml", 200, b"<urlset"),
        ("/get-a-quote/", 200, b'id="quote-form"'),
        ("/release.json", 200, b'"commit"'),
    ]:
        start = time.monotonic()
        headers, body = read_url(origin, path, expected)
        elapsed = time.monotonic() - start
        require(marker in body, f"Incorrect response for {path}")
        check_search(origin, path, headers, body)
        print(f"{path} HTTP {expected} in {elapsed:.3f}s, CDN {headers.get('X-Hcdn-Cache-Status', 'unknown')}")
        require(elapsed < 5, f"Response over five seconds for {path}")


if __name__ == "__main__":
    url = production_url()
    for attempt in range(3):
        try:
            probe(url)
            break
        except (OSError, ValueError, URLError) as error:
            print(f"Probe failed: {error}", file=sys.stderr)
            if attempt == 2:
                sys.exit(1)
            time.sleep(15)
