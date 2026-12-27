"""Set the local OpenRouter secret without putting it in shell history or the public build."""
import getpass
import os
from pathlib import Path
import re
import sys
import tempfile
import warnings


def configure(path: Path) -> None:
    if not sys.stdin.isatty() or not sys.stderr.isatty():
        raise SystemExit("Run npm run chat:connect in an interactive terminal.")
    if path.is_symlink() or (path.exists() and not path.is_file()):
        raise SystemExit("Expected a regular .dev.vars file.")
    warnings.simplefilter("error", getpass.GetPassWarning)
    key = getpass.getpass("OpenRouter API key (hidden): ").strip()
    if not re.fullmatch(r"sk-or-[A-Za-z0-9_-]{16,256}", key):
        raise SystemExit("Unexpected OpenRouter key format. The existing settings were kept.")

    previous = path.read_text(encoding="utf-8") if path.exists() else ""
    settings = [line for line in previous.splitlines()
                if not re.match(r"^\s*(?:export\s+)?OPENROUTER_API_KEY\s*=", line)]
    settings.append("OPENROUTER_API_KEY=" + key)
    with tempfile.NamedTemporaryFile(mode="w", encoding="utf-8", dir=path.parent,
                                     prefix=".dev.vars.", delete=False) as tmp:
        temp_path = Path(tmp.name)
        try:
            os.fchmod(tmp.fileno(), 0o600)
            tmp.write("\n".join(settings) + "\n")
            tmp.flush()
            os.replace(temp_path, path)
        finally:
            temp_path.unlink(missing_ok=True)
    print("Local key saved. Open http://127.0.0.1:8788/ when the preview is ready.")


if __name__ == "__main__":
    configure(Path(__file__).resolve().parents[1] / ".dev.vars")
