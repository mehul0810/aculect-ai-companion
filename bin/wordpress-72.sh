#!/usr/bin/env bash
# Prepare the same, verified final core for source and packaged proofs.
set -euo pipefail
destination="$(mktemp -d "${RUNNER_TEMP:-/tmp}/aculect-core.XXXXXX")"
archive="$destination/wordpress-7.2.zip"
if [[ $# == 1 ]]; then
  archive="$1"
elif [[ $# == 0 ]]; then
  curl --proto '=https' --proto-redir '=https' --fail --silent --show-error --location \
    --retry 2 --retry-max-time 90 --max-time 120 \
    https://wordpress.org/wordpress-7.2.zip --output "$archive"
else
  exit 2
fi
digest=1c2cc8b25bf47aedc0bf5efcdd3188280cadab326ef40f2f90f84940517889a7
test "$(shasum -a 256 "$archive" | cut -d ' ' -f 1)" = "$digest" || {
  echo 'WordPress 7.2 checksum mismatch; refusing to boot.' >&2
  exit 1
}
unzip -q "$archive" -d "$destination"
grep -Fqx "\$wp_version = '7.2';" "$destination/wordpress/wp-includes/version.php"
printf '%s\n' "$destination/wordpress"
