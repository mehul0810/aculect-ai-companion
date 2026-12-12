#!/usr/bin/env bash
# No global install. Only execute checksum-verified upstream release archives.
set -euo pipefail
version=1.7.12
case "$(uname -sm)" in
  "Linux x86_64")
    target=linux_amd64
    shellcheck_target=linux.x86_64
    shellcheck_sha=11b3672390576d2dc9d7172d52d51a90f917100b07e0f840a1a96bcc6bc9294e
    digest=8aca8db96f1b94770f1b0d72b6dddcb1ebb8123cb3712530b08cc387b349a3d8 ;;
  "Darwin arm64")
    target=darwin_arm64
    shellcheck_target=darwin.aarch64
    shellcheck_sha=c014f7e5f766d68c9ce6f2cd322f8c2b7e531dc7ad7f008b30ec76b6d606a307
    digest=aba9ced2dee8d27fecca3dc7feb1a7f9a52caefa1eb46f3271ea66b6e0e6953f ;;
  *) command -v shellcheck
     exec actionlint .github/workflows/*.yml ;;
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
shellcheck_version=v0.12.0
shellcheck_archive="shellcheck-$shellcheck_version.$shellcheck_target.tar.gz"
curl --proto '=https' --proto-redir '=https' --fail --silent --show-error --location \
  --retry 2 --max-time 60 "https://github.com/koalaman/shellcheck/releases/download/$shellcheck_version/$shellcheck_archive" --output "$directory/$shellcheck_archive"
test "$(shasum -a 256 "$directory/$shellcheck_archive" | cut -d ' ' -f 1)" = "$shellcheck_sha" || {
  echo 'ShellCheck checksum mismatch' >&2
  exit 1
}
tar -xzf "$directory/$shellcheck_archive" -C "$directory" "shellcheck-$shellcheck_version/shellcheck"
exec "$directory/actionlint" -shellcheck "$directory/shellcheck-$shellcheck_version/shellcheck" .github/workflows/*.yml
