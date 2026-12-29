"""Serve the exact deployment ZIP on a private Apache instance with .htaccess enabled."""
import hashlib
import json
import os
import socket
import subprocess
import sys
import time
from http.client import HTTPConnection
from email.message import Message
from unittest import TestCase
from pathlib import Path
from tempfile import TemporaryDirectory
from zipfile import ZipFile

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "deploy"))
import release
from monitor import check_search

checks = TestCase()
for route, blocked in [
    ("/robots.txt", b"User-agent: *\nDisallow: /\n"),
    ("/", b'<link rel="canonical" href="https://example.org/">'),
    ("/", b'<link rel="canonical" href="https://axxistravel.co.uk/"><meta name="robots" content="noindex">'),
]:
    with checks.assertRaises(ValueError):
        check_search(release.ORIGIN, route, Message(), blocked)

with TemporaryDirectory() as temp:
    root = Path(temp)
    web = root / "public_html"
    with ZipFile(release.BUNDLE) as archive:
        assert archive.testzip() is None
        assert json.loads(archive.read("release.json")) == release.release_marker()
        assert not {"_headers", "_routes.json"} & set(archive.namelist())
        archive.extractall(web)

    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        port = sock.getsockname()[1]
    origin = f"http://127.0.0.1:{port}"
    modules = "\n".join(f"LoadModule {name}_module /usr/lib/apache2/modules/mod_{name}.so"
                        for name in ("mpm_event", "authz_core", "mime", "dir", "headers", "autoindex",
                                     "alias", "rewrite", "setenvif", "filter", "deflate"))
    config = root / "apache.conf"
    config.write_text(f"""
ServerRoot "{root}"
DefaultRuntimeDir "{root}"
PidFile "{root}/httpd.pid"
ErrorLog "{root}/apache.log"
ServerName localhost
Listen 127.0.0.1:{port}
{modules}
TypesConfig /etc/mime.types
DocumentRoot "{web}"
<Directory "{web}">
    AllowOverride All
    Require all granted
</Directory>
""")
    server = subprocess.Popen(["/usr/sbin/apache2", "-X", "-f", str(config)])
    try:
        for _ in range(50):
            try:
                with socket.create_connection(("127.0.0.1", port), timeout=0.2):
                    break
            except OSError:
                if server.poll() is not None:
                    raise
                time.sleep(0.1)
        release.smoke(origin, release.release_marker())
        for path in ("/", "/umrah-packages/", "/faqs/"):
            headers, _ = release.read_url(origin, path)
            assert '</llms.txt>' in headers['Link']
            headers, body = release.read_url(origin, path + "index.md")
            assert headers.get_content_type() == "text/markdown" and body.startswith(b"# ")
            assert "noindex" in headers["X-Robots-Tag"]
            connection = HTTPConnection("127.0.0.1", port, timeout=5)
            try:
                connection.request("GET", path, headers={"Accept": "text/markdown"})
                response = connection.getresponse()
                assert response.status == 302 and response.getheader("Location") == release.ORIGIN + path + "index.md"
            finally:
                connection.close()
        release.read_url(origin, "/get-a-quote/index.md", 404)
        image = "/assets/images/makkah-portrait.webp"
        digest = hashlib.sha256((web / image.lstrip("/")).read_bytes()).hexdigest()[:12]
        assert image + "?v=" + digest in (web / "index.html").read_text()
        assert "immutable" in release.read_url(origin, image + "?v=" + digest)[0]["Cache-Control"]
        assert "immutable" not in release.read_url(origin, image)[0]["Cache-Control"]
        detail = "/" + next(web.glob("package/*/index.html")).parent.relative_to(web).as_posix() + "/"
        for path in ("/", "/umrah-packages/?stars=4", detail, "/sitemap.xml", "/robots.txt"):
            headers, body = release.read_url(origin, path)
            assert headers.get("Cache-Control", "").startswith("public, max-age=0, s-maxage=60"), path
            check_search(release.ORIGIN, path.split("?")[0], headers, body)
        for path in ("/flights/", "/contact/", "/get-a-quote/", "/get-a-quote/hotels/", detail + "quote/",
                     "/b2b-travel-agents/", "/release.json", "/500.html", "/503.html", "/missing/"):
            headers, _ = release.read_url(origin, path, 404 if path == "/missing/" else 200)
            assert "no-store" in headers.get("Cache-Control", ""), path
        connection = HTTPConnection("127.0.0.1", port, timeout=5)
        try:
            connection.request("GET", "/umrah-packages/", headers={"Accept-Encoding": "gzip"})
            response = connection.getresponse()
            assert response.getheader("Content-Encoding") == "gzip"
            assert "Accept-Encoding" in response.getheader("Vary", "")
            assert len(response.read()) < (web / "umrah-packages/index.html").stat().st_size
        finally:
            connection.close()
        for path in ("/", "/umrah-packages/?stars=4"):
            connection = HTTPConnection("127.0.0.1", port, timeout=5)
            try:
                connection.request("GET", path, headers={"Host": release.ORIGIN.replace("https://", "www.")})
                response = connection.getresponse()
                assert response.status == 301 and response.getheader("Location") == release.ORIGIN + path
            finally:
                connection.close()
        for path in ("/contact", "/contact-us", "/contact-us/", "/contact-us/index.html"):
            headers, _ = release.read_url(origin, path, 301)
            assert headers["Location"] == origin + "/contact/", path
        for old, target in [("tours", "international-tours"), ("flight-tickets", "flights"),
                            ("visa", "visa-assistance"), ("about", "about-us"), ("quote", "get-a-quote")]:
            headers, _ = release.read_url(origin, f"/{old}?source=search", 301)
            assert headers["Location"] == f"{release.ORIGIN}/{target}/?source=search", headers
            release.read_url(origin, f"/{target}/")
        release.read_url(origin, "/.htaccess", 403)
        if (web / "api/enquiry-settings.php").exists():
            release.read_url(origin, "/api/enquiry-settings.php", 403)
            release.read_url(origin, "/api/.htaccess", 403)
        release.read_url(origin, "/assets/", 403)
        release.read_url(origin, "/_routes.json", 404)
        subprocess.run(["node", "tests/static-catalogue.cjs"], check=True,
                       env={**os.environ, "AXXIS_TEST_URL": origin})
    except Exception:
        if (root / "apache.log").exists():
            print((root / "apache.log").read_text(), file=sys.stderr)
        raise
    finally:
        server.terminate()
        server.wait(timeout=10)
