"""Exercise the real remote script against an isolated hosting directory, without an SSH account."""
import hashlib
import json
import os
import subprocess
import sys
from pathlib import Path
from tempfile import TemporaryDirectory
from unittest.mock import patch
from zipfile import ZipFile

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "deploy"))
import hostinger
import release

# The SSH client normally passes a single shell command to the hosting account.
local = ["bash", "-c"]


def rejected(action, *args):
    try:
        hostinger.remote(local, action, *args)
    except subprocess.CalledProcessError:
        return
    raise AssertionError(f"Expected {action} to stop before changing the site.")


def bundle(run):
    os.environ["GITHUB_RUN_ID"] = str(run)
    with ZipFile(hostinger.BUNDLE, "w") as archive:
        archive.writestr("release.json", json.dumps(release.release_marker()))
        archive.writestr("index.html", f"Site {run}")
        archive.writestr("robots.txt", f"Sitemap: {release.production_url()}/sitemap.xml")
        archive.writestr(".htaccess", "DirectoryIndex index.html")
        archive.writestr(f"package/{run}/index.html", "Sample page")
    os.environ["RELEASE_SHA256"] = hashlib.sha256(hostinger.BUNDLE.read_bytes()).hexdigest()


with TemporaryDirectory() as home, patch.dict(os.environ, HOME=home, HOSTINGER_ROOT="domains/axxistravel.co.uk/public_html",
        GITHUB_SHA="a" * 40, GITHUB_RUN_ATTEMPT="1"), patch.object(hostinger, "BUNDLE", Path(home) / "site.zip"):
    live = Path(home) / os.environ["HOSTINGER_ROOT"]
    live.mkdir(parents=True)
    index = live / "index.html"
    acme = live / ".well-known" / "challenge"
    acme.parent.mkdir()
    acme.write_text("preserve")
    index.write_text("Existing site")
    rejected("preflight")
    assert index.read_text() == "Existing site"
    index.unlink()
    placeholder = live / "default.php"
    placeholder.write_text("Custom site")
    rejected("preflight")
    assert placeholder.read_text() == "Custom site"
    placeholder.unlink()
    with patch.dict(os.environ, HOSTINGER_ROOT="domains/axxistravel.com/public_html"):
        rejected("preflight")
    with patch.dict(os.environ, HOSTINGER_ROOT="domains/example.org/public_html"):
        rejected("preflight")
    hostinger.remote(local, "preflight")
    bundle(100)
    rejected("publish", "100-1", "b" * 64)
    assert not index.exists()
    with patch.object(hostinger, "verify_live") as smoke:
        hostinger.publish(local)
        smoke.assert_called_once_with(release.release_marker())
    assert index.stat().st_mode & 0o004 and index.read_text() == "Site 100"
    with patch.dict(os.environ, HOSTINGER_ROOT="domains/axxistravel.com/public_html"):
        global_site = Path(home) / os.environ["HOSTINGER_ROOT"]
        global_site.mkdir(parents=True)
        with patch.object(hostinger, "verify_live"):
            hostinger.publish(local)
        assert (global_site / "index.html").read_text() == "Site 100"
        assert (Path(home) / ".axxis-travel/active").read_text().split()[2] == os.environ["HOSTINGER_ROOT"]
    rejected("rollback", "100-1")
    (live / "manual.txt").write_text("keep")
    rejected("preflight")
    (live / "manual.txt").unlink()
    index.write_text("local change")
    rejected("preflight")
    index.write_text("Site 100")
    bundle(101)
    with patch.object(hostinger, "verify_live", side_effect=[ValueError("bad release"), None]) as smoke:
        try:
            hostinger.publish(local)
            raise AssertionError("A failed smoke test must fail the workflow.")
        except ValueError as error:
            assert str(error) == "bad release"
        assert [call.args[0]["run"] for call in smoke.call_args_list] == ["101", "100"]
        assert smoke.call_args.kwargs == {"restoring": True}
    assert index.read_text() == "Site 100" and not (live / "package/101").exists()
    bundle(102)
    with patch.object(hostinger, "verify_live"):
        hostinger.publish(local)
        assert not (Path(home) / ".axxis-travel-uk/101-1").exists()
        rejected("rollback", "100-1")
        assert index.read_text() == "Site 102" and not (live / "package/100").exists()
        hostinger.restore(local, "102-1")
    assert index.read_text() == "Site 100" and acme.read_text() == "preserve"
    assert not (live / ".axxis-travel-uk").exists()
print("Passed deployment, drift detection, bad upload, stale rollback, automatic recovery and manual rollback.")
