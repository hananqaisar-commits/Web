#!/usr/bin/env bash
# Runs inside the Hostinger SSH account. The only file input is a verified ZIP on stdin.
set -euo pipefail
umask 077
action=${1:?}
root=${2:?}
id=${3:-}
digest=${4:-}
fail() { echo "$*" >&2; exit 1; }
valid_id() { [[ $1 =~ ^[0-9]+-[0-9]+$ ]]; }
case "$root" in
    domains/axxistravel.co.uk/public_html) state="$HOME/.axxis-travel-uk" ;;
    domains/axxistravel.com/public_html) state="$HOME/.axxis-travel" ;;
    *) fail 'Unexpected Hostinger web root.' ;;
esac
live="$HOME/$root"
[[ -d "$live" && "$(realpath "$live")" == "$(realpath "$HOME")/$root" ]] || fail 'Check the real domain web root in hPanel. Symlinks are not supported.'
for tool in rsync flock unzip sha256sum mktemp; do
    command -v "$tool" >/dev/null || fail "Missing on hosting account: $tool"
done
[[ ! -L "$state" && ! -L "$state/empty" ]] || fail 'Unexpected deployment state directory.'
mkdir -p "$state/empty"
exec 9>"$state/lock"
flock -n 9 || fail 'Another deployment is running.'

current=empty
previous=empty
if [[ -f "$state/active" ]]; then
    read -r current previous saved_root < "$state/active"
    [[ "$saved_root" == "$root" ]] || fail 'The managed web root has changed.'
    valid_id "$current" || fail 'Invalid active release ID.'
    [[ -s "$state/$current/release.json" ]] || fail 'Current snapshot is missing.'
    [[ "$previous" == empty ]] || valid_id "$previous" || fail 'Invalid snapshot ID.'
fi

# Snapshot only the verified Hostinger "Coming soon" page on first deployment.
if [[ "$current" == empty && -f "$live/default.php" && ! -L "$live/default.php" ]]; then
    placeholder=b379ec4e1a18e7b2daaf905a693cd26d6bb117050e9de0ec29a5076ce67f6bef
    printf '%s  %s\n' "$placeholder" "$live/default.php" | sha256sum --check --status || fail 'Unrecognised default.php.'
    [[ -e "$state/empty/default.php" ]] || cp "$live/default.php" "$state/empty/default.php"
    printf '%s  %s\n' "$placeholder" "$state/empty/default.php" | sha256sum --check --status || fail 'Invalid placeholder backup.'
fi

# Never adopt a site, discard manual changes, or follow symlinks in the web root.
options=(-rc --exclude=/.well-known --delete-delay --delay-updates)
check_root() {
    local links changes
    links=$(find "$live" -mindepth 1 -path "$live/.well-known" -prune -o -type l -print -quit)
    [[ -z "$links" ]] || fail 'Unexpected link in web root.'
    changes=$(rsync "${options[@]}" --dry-run --itemize-changes "$state/$current/" "$live/")
    [[ -z "$changes" ]] || fail 'Web root is not empty or differs from the last deployment. Back it up and reconcile in hPanel first.'
}
check_root

if [[ "$action" == preflight ]]; then
    echo "Hostinger preflight passed. Active release: $current. Previous: $previous."
    exit 0
fi
valid_id "$id" || fail 'Invalid release ID.'
stage=$(mktemp -d "$state/stage.XXXXXXXX")
sync_site() {
    (umask 022; rsync "${options[@]}" --chmod=D755,F644 "$state/$1/" "$live/")
}
changing=false
cleanup() {
    if [[ "$changing" == true ]]; then
        echo 'Interrupted update. Restoring prior files.' >&2
        sync_site "$current" || echo 'Restore failed. Inspect the private snapshots before retrying.' >&2
    fi
    rm -rf -- "$stage"
}
trap cleanup EXIT
trap 'exit 1' INT TERM HUP

case "$action" in
    publish)
        [[ "$digest" =~ ^[a-f0-9]{64}$ && ! -e "$state/$id" ]] || fail 'Invalid checksum or reused release ID.'
        cat > "$stage/site.zip"
        printf '%s  %s\n' "$digest" "$stage/site.zip" | sha256sum --check --status || fail 'Upload checksum mismatch.'
        unzip -q "$stage/site.zip" -d "$stage/site"
        [[ -s "$stage/site/index.html" && -s "$stage/site/release.json" && -s "$stage/site/.htaccess" ]] || fail 'Incomplete release.'
        check_root
        mv "$stage/site" "$state/$id"
        next=$id
        ;;
    rollback)
        [[ "$current" == "$id" ]] || fail 'The active release changed. Rollback cancelled.'
        [[ "$previous" != empty && -s "$state/$previous/release.json" ]] || fail 'No previous managed release to restore.'
        next=$previous
        ;;
    *) fail 'Unknown deployment command.' ;;
esac

# Transfer changes locally, delay file replacement until the end and retain the last build.
changing=true
sync_site "$next"
printf '%s %s %s\n' "$next" "$current" "$root" > "$stage/active"
mv -f "$stage/active" "$state/active"
changing=false
if [[ "$previous" != empty && "$previous" != "$next" && "$previous" != "$current" ]]; then
    rm -rf -- "${state:?}/${previous:?}"
fi
cat "$state/$next/release.json"
