"""Deploy an exact CI artifact over pinned SSH. No credentials are copied to the server."""
import hashlib
import json
import os
import shlex
import subprocess
import sys
from pathlib import Path
from tempfile import TemporaryDirectory
from zipfile import ZipFile

from release import BUNDLE, checked_env, production_url, release_marker, require, verify_live

REMOTE = Path(__file__).with_name("hostinger-remote.sh")


def connection(directory):
    host = checked_env("HOSTINGER_HOST", r"[a-zA-Z0-9][a-zA-Z0-9.-]*")
    port = checked_env("HOSTINGER_PORT", r"[0-9]{1,5}")
    user = checked_env("HOSTINGER_USER", r"[a-zA-Z0-9][a-zA-Z0-9_-]*")
    expected = checked_env("HOSTINGER_FINGERPRINT", r"SHA256:[a-zA-Z0-9+/]{43}")
    key = directory / "deploy_key"
    known = directory / "known_hosts"
    private_key = os.environ.pop("HOSTINGER_SSH_KEY", "").strip().replace("\r", "")
    require(private_key, "Missing HOSTINGER_SSH_KEY.")
    key.write_text(private_key + "\n")
    key.chmod(0o600)
    scan = subprocess.check_output(["ssh-keyscan", "-T", "10", "-p", port, "-t", "ed25519", host])
    require(len(scan.splitlines()) == 1, "Expected exactly one ED25519 host key. Use the hPanel IP.")
    known.write_bytes(scan)
    fingerprint = subprocess.check_output(["ssh-keygen", "-E", "sha256", "-lf", known], text=True).split()[1]
    require(fingerprint == expected, "Host key mismatch. Recheck the fingerprint in hPanel.")
    return [
        "ssh", "-F", "/dev/null", "-T", "-p", port, "-i", str(key),
        "-o", "BatchMode=yes", "-o", "IdentitiesOnly=yes", "-o", "StrictHostKeyChecking=yes",
        "-o", f"UserKnownHostsFile={known}", "-o", "GlobalKnownHostsFile=/dev/null",
        "-o", "ConnectTimeout=12", "-o", "ServerAliveInterval=15", "-o", "ServerAliveCountMax=3",
        f"{user}@{host}",
    ]


def remote(ssh, action, identifier="", digest=""):
    root = os.environ.get("HOSTINGER_ROOT") or "domains/axxistravel.co.uk/public_html"
    command = shlex.join(["bash", "-c", REMOTE.read_text(), "axxis", action, root, identifier, digest])
    with (BUNDLE if action == "publish" else Path(os.devnull)).open("rb") as data:
        result = subprocess.run([*ssh, command], stdin=data, stdout=subprocess.PIPE, check=True, timeout=180)
    if action == "preflight":
        print(result.stdout.decode().strip())
    else:
        return json.loads(result.stdout)


def restore(ssh, identifier):
    previous = remote(ssh, "rollback", identifier)
    print("Prior snapshot restored. Checking HTTPS.", flush=True)
    verify_live(previous, restoring=True)


def publish(ssh):
    digest = checked_env("RELEASE_SHA256", r"[a-f0-9]{64}")
    require(hashlib.sha256(BUNDLE.read_bytes()).hexdigest() == digest, "Artifact checksum mismatch.")
    expected = release_marker()
    with ZipFile(BUNDLE) as archive:
        require(f"Sitemap: {production_url()}/sitemap.xml".encode() in archive.read("robots.txt"),
                "Wrong domain in deployment archive.")
        require(json.loads(archive.read("release.json")) == expected, "Artifact belongs to another build.")
    identifier = f"{expected['run']}-{expected['attempt']}"
    installed = remote(ssh, "publish", identifier, digest)
    try:
        require(installed == expected, "Unexpected marker on server.")
        verify_live(expected)
    except Exception:
        print("Production checks failed. Attempting guarded rollback.", file=sys.stderr, flush=True)
        restore(ssh, identifier)
        raise


def main(action):
    origin = production_url()
    expected_root = "domains/" + origin.removeprefix("https://") + "/public_html"
    require((os.environ.get("HOSTINGER_ROOT") or "domains/axxistravel.co.uk/public_html") == expected_root,
            "The release domain and Hostinger root do not match.")
    with TemporaryDirectory() as directory:
        ssh = connection(Path(directory))
        if action == "preflight":
            remote(ssh, action)
        elif action == "publish":
            publish(ssh)
        elif action == "rollback":
            restore(ssh, checked_env("ACTIVE_RELEASE", r"[0-9]+-[0-9]+"))
        else:
            raise ValueError("Unknown deployment command.")


if __name__ == "__main__":
    try:
        main(sys.argv[1])
    except (ValueError, OSError, subprocess.SubprocessError) as error:
        # SSH command arguments may contain account details. Do not echo them.
        sys.exit(str(error) if isinstance(error, ValueError) else "Hostinger operation failed. Check the SSH and deployment logs.")
