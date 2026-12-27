"""Serve the exact deployment ZIP on a private Apache instance with .htaccess enabled."""
import json
import os
import socket
import subprocess
import sys
import time
from http.client import HTTPConnection
from pathlib import Path
from tempfile import TemporaryDirectory
from zipfile import ZipFile

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "deploy"))
import release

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
                        for name in ("mpm_event", "authz_core", "mime", "dir", "headers", "autoindex", "alias", "rewrite"))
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
        for path in ("/", "/umrah-packages/?stars=4"):
            connection = HTTPConnection("127.0.0.1", port, timeout=5)
            try:
                connection.request("GET", path, headers={"Host": "www.axxistravel.com"})
                response = connection.getresponse()
                assert response.status == 301 and response.getheader("Location") == release.ORIGIN + path
            finally:
                connection.close()
        for path in ("/contact", "/contact-us", "/contact-us/", "/contact-us/index.html"):
            headers, _ = release.read_url(origin, path, 301)
            assert headers["Location"] == origin + "/contact/", path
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
