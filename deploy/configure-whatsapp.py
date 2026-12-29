"""Run interactively over SSH on the Hostinger account, outside public_html."""
import argparse
import getpass
import json
import os
from pathlib import Path
import re
import secrets
import sys
import tempfile


def prompt(label, pattern, default=None, hidden=False):
    read = getpass.getpass if hidden else input
    value = read(label + (f" [{default}]" if default else "") + ": ").strip() or default
    if not value or not re.fullmatch(pattern, value):
        raise SystemExit(f"Invalid {label}. No changes saved.")
    return value


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--web-root", required=True, type=Path)
    root = parser.parse_args().web_root.expanduser()
    if not sys.stdin.isatty() or not sys.stdout.isatty():
        raise SystemExit("Run in a private interactive terminal.")
    if root.is_symlink() or not root.is_dir() or root.resolve().name != "public_html":
        raise SystemExit("Specify the actual public_html directory.")
    folder = root.resolve().parent / ".axxis-whatsapp"
    if folder.is_symlink() or "public_html" in folder.parts:
        raise SystemExit("Private settings must be outside public_html.")
    target = folder / "config.json"
    if target.is_symlink():
        raise SystemExit("Refusing a symlinked configuration.")
    if target.exists() and input("Replace existing credentials and verification token? Type YES: ") != "YES":
        raise SystemExit("No changes saved.")
    settings = {
        "phone_id": prompt("Sender Phone Number ID", r"[0-9]+"),
        "template": prompt("Approved template name", r"[a-z0-9_]+"),
        "language": prompt("Approved template language", r"[a-z]{2,3}(_[A-Z]{2})?", "en_GB"),
        "version": prompt("Graph API version", r"v[0-9]+\.0", "v27.0"),
        "access_token": prompt("System user access token", r"\S+", hidden=True),
        "app_secret": prompt("Meta app secret", r"\S+", hidden=True),
        "verify_token": secrets.token_hex(32),
    }
    os.umask(0o077)
    folder.mkdir(mode=0o700, exist_ok=True)
    folder.chmod(0o700)
    with tempfile.NamedTemporaryFile(mode="w", dir=folder, delete=False) as temp:
        json.dump(settings, temp)
    os.replace(temp.name, target)
    print("Saved private settings. Copy this verification token only into the Meta webhook setup.")
    print(settings["verify_token"])


if __name__ == "__main__":
    main()
