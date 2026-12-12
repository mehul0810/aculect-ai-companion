#!/usr/bin/env bash
# No global install. Only execute checksum-verified upstream release archives.
set -euo pipefail
version=1.7.12
case "$(uname -sm)" in
  "Linux x86_64")
    target=linux_amd64
    digest=8aca8db96f1b94770f1b0d72b6dddcb1ebb8123cb3712530b08cc387b349a3d8 ;;
  "Darwin arm64")
    target=darwin_arm64
    digest=aba9ced2dee8d27fecca3dc7feb1a7f9a52caefa1eb46f3271ea66b6e0e6953f ;;
  *) exec actionlint .github/workflows/*.yml ;;
esac
directory="$(mktemp -d "${RUNNER_TEMP:-/tmp}/aculect-actionlint.XXXXXX")"
archive="actionlint_${version}_${target}.tar.gz"
curl --proto '=https' --proto-redir '=https' --fail --silent --show-error --location \
  --retry 2 --max-time 60 "https://github.com/rhysd/actionlint/releases/download/v$version/$archive" --output "$directory/$archive"
test "$(shasum -a 256 "$directory/$archive" | cut -d ' ' -f 1)" = "$digest" || {
  echo 'actionlint checksum mismatch' >&2
  exit 1
}
tar -xzf "$directory/$archive" -C "$directory" actionlint
exec "$directory/actionlint" .github/workflows/*.yml
