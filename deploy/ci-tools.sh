#!/usr/bin/env bash
# Linux x64 CI runners. Verify release archives before extracting any executable.
set -euo pipefail
target=${1:?Provide a temporary tools directory}
mkdir -p "$target"
cd "$target"
install_tool() {
    local url=$1 digest=$2 binary=$3
    curl --fail --silent --show-error --location --retry 3 --max-time 60 --proto '=https' "$url" -o "$binary.tar.gz"
    printf '%s  %s\n' "$digest" "$binary.tar.gz" | sha256sum --check -
    tar -xzf "$binary.tar.gz" "$binary"
}

install_tool https://github.com/rhysd/actionlint/releases/download/v1.7.12/actionlint_1.7.12_linux_amd64.tar.gz \
    8aca8db96f1b94770f1b0d72b6dddcb1ebb8123cb3712530b08cc387b349a3d8 actionlint
install_tool https://github.com/gitleaks/gitleaks/releases/download/v8.30.1/gitleaks_8.30.1_linux_x64.tar.gz \
    551f6fc83ea457d62a0d98237cbad105af8d557003051f41f3e7ca7b3f2470eb gitleaks
