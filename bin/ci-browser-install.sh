#!/usr/bin/env bash
# Run on a fresh proof checkout, keeping the repository's package.json intact.
set -euo pipefail
test ! -e node_modules
proof="$(mktemp -d "${RUNNER_TEMP:?}/aculect-browser.XXXXXX")"
node bin/browser-dependencies.mjs "$proof"
npm ci --prefix "$proof" --ignore-scripts --no-audit --no-fund
ln -s "$proof/node_modules" node_modules
node --input-type=module -e 'import { chromium } from "@playwright/test"; if (!chromium) process.exit(1)'
