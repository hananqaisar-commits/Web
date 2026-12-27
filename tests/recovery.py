"""Exercise rollback guards without touching any real deployment."""
import os
import sys
from pathlib import Path
from unittest.mock import patch

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "deploy"))
import release

target, active = "1" * 36, "2" * 36
sha = "a" * 40


def project(deployment, commit):
    return {"canonical_deployment": {"id": deployment, "deployment_trigger": {"metadata": {"commit_hash": commit}}}}


with patch.dict(os.environ, PREVIOUS_DEPLOYMENT=target, GITHUB_SHA=sha):
    for info in (project(target, sha), project(active, "b" * 40), {}):
        with patch.object(release, "pages_api", return_value=info) as api:
            try:
                release.rollback()
                raise AssertionError("Unsafe rollback was allowed")
            except ValueError:
                api.assert_called_once_with()
    with patch.object(release, "pages_api", side_effect=[project(active, sha), {"id": target}, project(target, "b"*40)]) as api:
        release.rollback()
        assert api.call_args_list[1].args == (f"/deployments/{target}/rollback", "POST")
print("Simulated rollback and stale deployment guards passed.")
