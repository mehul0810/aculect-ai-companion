# Development dependency advisories

This register covers advisories in the Node.js dependency tree used for development and frontend asset builds. The production plugin ZIP excludes `node_modules`; built-asset exposure requires separate review. `npm audit --omit=dev` must remain at zero findings.

## 0.9.0 synchronization with 0.8.4 — 2026-12-26

On Node 24 and npm 11, the full lockfile audit after the DataViews update reported 25 distinct advisories. Compatible Axios, Hono, postcss-selector-parser and SemVer updates reduced the count to 20 across 27 affected records. The audit still fails. The critical finding concerns websocket-driver in development tooling. Keep the development server isolated from untrusted traffic. The remaining fixes require changes outside current dependency ranges. Verify upstream compatibility and rebuild before adopting them.

| Locked package | Outstanding advisories |
| --- | --- |
| css-what 6.2.2 | [GHSA-4x64-245j-54h4](https://github.com/advisories/GHSA-4x64-245j-54h4) (moderate) [GHSA-2xp8-p559-r942](https://github.com/advisories/GHSA-2xp8-p559-r942) (moderate) [GHSA-9j36-46c5-8qff](https://github.com/advisories/GHSA-9j36-46c5-8qff) (moderate) |
| domutils 3.2.2 | [GHSA-42h4-gpjh-8xhf](https://github.com/advisories/GHSA-42h4-gpjh-8xhf) (high) [GHSA-qx47-vpjg-465w](https://github.com/advisories/GHSA-qx47-vpjg-465w) (moderate) [GHSA-f3vc-4w2g-4762](https://github.com/advisories/GHSA-f3vc-4w2g-4762) (moderate) [GHSA-5pwf-qwq7-cwxj](https://github.com/advisories/GHSA-5pwf-qwq7-cwxj) (moderate) [GHSA-pvqx-4ghw-x6gp](https://github.com/advisories/GHSA-pvqx-4ghw-x6gp) (moderate) [GHSA-67qx-9g9r-35qr](https://github.com/advisories/GHSA-67qx-9g9r-35qr) (high) |
| minimatch 10.2.6 | [GHSA-g3hv-75wg-m249](https://github.com/advisories/GHSA-g3hv-75wg-m249) (moderate) [GHSA-c859-jr93-m5j4](https://github.com/advisories/GHSA-c859-jr93-m5j4) (moderate) |
| parse5 7.3.0 | [GHSA-wp8c-jm64-5g84](https://github.com/advisories/GHSA-wp8c-jm64-5g84) (high) |
| websocket-driver 0.7.5 | [GHSA-c4gv-fww2-jp3r](https://github.com/advisories/GHSA-c4gv-fww2-jp3r) (high) [GHSA-v36f-rjg3-3v46](https://github.com/advisories/GHSA-v36f-rjg3-3v46) (critical) [GHSA-9g4r-f5gq-qjrr](https://github.com/advisories/GHSA-9g4r-f5gq-qjrr) (high) [GHSA-7487-9gcw-9w8w](https://github.com/advisories/GHSA-7487-9gcw-9w8w) (high) [GHSA-v674-7268-hvqh](https://github.com/advisories/GHSA-v674-7268-hvqh) (high) [GHSA-j7r2-xppq-m353](https://github.com/advisories/GHSA-j7r2-xppq-m353) (high) [GHSA-mxfr-rg9v-vp3c](https://github.com/advisories/GHSA-mxfr-rg9v-vp3c) (high) [GHSA-pgmr-8h6h-x8vv](https://github.com/advisories/GHSA-pgmr-8h6h-x8vv) (high) |

## 0.9.0 stabilization — 2026-12-12

On Node 24/npm 11, `npm audit --package-lock-only --include=dev` went from 47 affected records (22 distinct advisories) to 42 (14 distinct: 1 critical, 7 high and 6 moderate). The full audit still fails. This is not an exception or a runtime exploitability claim.

Updated cross-spawn, http-proxy-middleware, webpack-dev-middleware, webpack-dev-server, both ws majors, minimatch 10 and Terser without changing the WordPress scripts major. The previous 743-module webpack inspection found no modules from the four remaining families. Compared with the previous build, only chunk version hashes in index.js and the index.asset.php version changed. MCP Apps HTML matched. Build and CI exposure still matters.

- websocket-driver 0.7.5: webpack-dev-server uses SockJS 0.3.24, which requires ^0.7.4. Its Faye consumer accepts >=0.5.1. Wait for a compatible parent or separately validate the protocol before moving to 0.8.3 or later. [GHSA-c4gv-fww2-jp3r](https://github.com/advisories/GHSA-c4gv-fww2-jp3r), [GHSA-v36f-rjg3-3v46](https://github.com/advisories/GHSA-v36f-rjg3-3v46), [GHSA-9g4r-f5gq-qjrr](https://github.com/advisories/GHSA-9g4r-f5gq-qjrr), [GHSA-7487-9gcw-9w8w](https://github.com/advisories/GHSA-7487-9gcw-9w8w), [GHSA-v674-7268-hvqh](https://github.com/advisories/GHSA-v674-7268-hvqh), [GHSA-j7r2-xppq-m353](https://github.com/advisories/GHSA-j7r2-xppq-m353), [GHSA-mxfr-rg9v-vp3c](https://github.com/advisories/GHSA-mxfr-rg9v-vp3c), [GHSA-pgmr-8h6h-x8vv](https://github.com/advisories/GHSA-pgmr-8h6h-x8vv).
- css-what 6.2.2: css-select and SVGO require ^6.1.0. Review upstream SVG tooling updates. [GHSA-4x64-245j-54h4](https://github.com/advisories/GHSA-4x64-245j-54h4), [GHSA-2xp8-p559-r942](https://github.com/advisories/GHSA-2xp8-p559-r942), [GHSA-9j36-46c5-8qff](https://github.com/advisories/GHSA-9j36-46c5-8qff).
- glob 7.2.3: Jest and coverage tooling require 7.x. Upgrade the owning tools before crossing major versions. [GHSA-c6wh-w8c3-cv3g](https://github.com/advisories/GHSA-c6wh-w8c3-cv3g).
- minimatch 10.2.6: TypeScript ESLint, ESLint and markdownlint-cli constrain these copies to 10.x. Check the lint/config consumers before migration. [GHSA-g3hv-75wg-m249](https://github.com/advisories/GHSA-g3hv-75wg-m249), [GHSA-c859-jr93-m5j4](https://github.com/advisories/GHSA-c859-jr93-m5j4).

Earlier inventories below are historical, not the current audit.

## Beta 2 readiness follow-up — 2026-11-04

Supported owning-package and in-range updates resolve **24 of the 26 distinct advisories** in the earlier checkpoint. A fresh locked install and complete audit now report **54 affected package records: 0 high, 43 moderate, 11 low**, representing these **two unresolved advisories**:

| Dependency | Advisory | Current evidence and safe remaining path |
| --- | --- | --- |
| `deepmerge` 4.3.1 | [GHSA-gcqx-w48m-w2h4](https://github.com/advisories/GHSA-gcqx-w48m-w2h4), low | npm's latest remains 4.3.1; `@wordpress/dataviews` pins it exactly. It is bundled into the shipped admin chunk through DataViews. A supported patched upstream release or separately reviewed mitigation is required; npm's suggested DataViews downgrade is not a compatible fix. |
| `minimatch` 3.1.5 / 10.2.5 / 10.2.6 | [GHSA-g3hv-75wg-m249](https://github.com/advisories/GHSA-g3hv-75wg-m249), moderate | The fixed version starts at 11.0.1, outside the owning 3.x/10.x dependency ranges. It is absent from the emitted production module graph but remains in repository lint/config/coverage tooling. Update supported owning packages or independently validate the major migration; no forced global override was applied. |

The full audit still fails. `npm audit --omit=dev` returns zero, but cannot clear shipped frontend dependencies. Neither advisory is suppressed or accepted as a release exception. All regenerated production build files match the prior candidate ZIP byte for byte; the earlier emitted-module mapping therefore still establishes the bundled deepmerge boundary.

Key fixes include MCP SDK 1.32.2, supported Puppeteer 25.16.0 / Chromium BiDi 157.0.8090-0 / Zod 4.6.7, Hono, body-parser, fast-uri, follow-redirects, ip-address, Joi, launch-editor, Markdown, qs, and serialize-javascript. The Puppeteer owning update removes the last Zod 3 copy without forcing Zod 4 into a consumer that declares only Zod 3. WordPress UI packages and Playwright 1.64.1 remain unchanged.

Fresh `npm ci`, `npm ls --all`, 13 dependency consumer tests, all 208 JS tests, build, JS/CSS lint and modularity pass. Node 20.19.0 passes the SDK fixture tests and Playwright CLI/import checks. Puppeteer retains its existing Node >=22.12 requirement and is checked under the Node 24 tooling runtime; this does not raise the Node 20 hosted fixture requirement. No browser or local OAuth execution was performed. Parser/CLI checks do not establish browser interoperability.

Exact old/new versions, owning ranges, registry queries, first failure logs and raw audit results are retained with the candidate evidence. Composer's current advisory audit remains blocked by local access to `packagist.org`; the unchanged lock and passing platform requirements do not substitute for a current audit.

## Earlier Beta 2 checkpoint — 7c24d53, 2026-11-04

A fresh Node 24/npm 11 install of the release candidate with Playwright 1.64.1 passes `npm ls --all`. The full `npm audit --package-lock-only` exits 1: **71 affected package records (10 high, 48 moderate, 13 low), representing 26 distinct advisories**. `npm audit --omit=dev` reports zero findings. No finding names the three updated Playwright packages; all implicated package lock records are unchanged from `f1276ea681268b00d648700bdc031a21d46126d1`.

This is an unresolved readiness issue, not an accepted exception or a passing full audit. The production ZIP excludes `node_modules`, but that alone does not establish whether an affected frontend dependency is bundled into built assets. Exposure and compatible remediations need review before Beta 2 recommendation. npm proposes breaking WordPress package downgrades for some aggregate findings; those suggestions have not been applied. The MCP SDK remains 1.31.0 in this scoped Playwright reconciliation; its newly reported advisories are included below.

| Package | Severity | Advisory |
| --- | --- | --- |
| `@hono/node-server` | moderate | [GHSA-rmxm-3fg6-px4f](https://github.com/advisories/GHSA-rmxm-3fg6-px4f) |
| `@modelcontextprotocol/sdk` | high | [GHSA-22jm-h49p-29qw](https://github.com/advisories/GHSA-22jm-h49p-29qw) |
| `@modelcontextprotocol/sdk` | high | [GHSA-46jr-4wx8-v453](https://github.com/advisories/GHSA-46jr-4wx8-v453) |
| `@modelcontextprotocol/sdk` | moderate | [GHSA-6prh-2h8m-c8cw](https://github.com/advisories/GHSA-6prh-2h8m-c8cw) |
| `@modelcontextprotocol/sdk` | moderate | [GHSA-rvq5-wwqv-78pq](https://github.com/advisories/GHSA-rvq5-wwqv-78pq) |
| `body-parser` | high | [GHSA-27r3-jxmh-p828](https://github.com/advisories/GHSA-27r3-jxmh-p828) |
| `deepmerge` | low | [GHSA-gcqx-w48m-w2h4](https://github.com/advisories/GHSA-gcqx-w48m-w2h4) |
| `fast-uri` | low | [GHSA-333x-w4r6-6crp](https://github.com/advisories/GHSA-333x-w4r6-6crp) |
| `fast-uri` | moderate | [GHSA-w74x-v6f9-j3xg](https://github.com/advisories/GHSA-w74x-v6f9-j3xg) |
| `fast-uri` | moderate | [GHSA-wjr9-j795-jxcr](https://github.com/advisories/GHSA-wjr9-j795-jxcr) |
| `fast-uri` | low | [GHSA-xhq7-xmqj-769h](https://github.com/advisories/GHSA-xhq7-xmqj-769h) |
| `follow-redirects` | high | [GHSA-8r9p-f939-6h3c](https://github.com/advisories/GHSA-8r9p-f939-6h3c) |
| `follow-redirects` | high | [GHSA-mrwp-f3q8-3g9p](https://github.com/advisories/GHSA-mrwp-f3q8-3g9p) |
| `follow-redirects` | high | [GHSA-q3jh-wrc6-jgq8](https://github.com/advisories/GHSA-q3jh-wrc6-jgq8) |
| `hono` | moderate | [GHSA-5r4p-p66f-jhc7](https://github.com/advisories/GHSA-5r4p-p66f-jhc7) |
| `ip-address` | moderate | [GHSA-rxp7-6hxx-x8q5](https://github.com/advisories/GHSA-rxp7-6hxx-x8q5) |
| `joi` | high | [GHSA-4528-x5fx-h6hg](https://github.com/advisories/GHSA-4528-x5fx-h6hg) |
| `launch-editor` | high | [GHSA-587h-7wmj-h5pm](https://github.com/advisories/GHSA-587h-7wmj-h5pm) |
| `launch-editor` | moderate | [GHSA-698v-4r3x-3vcv](https://github.com/advisories/GHSA-698v-4r3x-3vcv) |
| `launch-editor` | moderate | [GHSA-r825-w8mm-5pxw](https://github.com/advisories/GHSA-r825-w8mm-5pxw) |
| `markdown-it` | high | [GHSA-gfr2-rv44-r23c](https://github.com/advisories/GHSA-gfr2-rv44-r23c) |
| `markdown-it` | low | [GHSA-vfgh-jcmw-g37q](https://github.com/advisories/GHSA-vfgh-jcmw-g37q) |
| `minimatch` | moderate | [GHSA-g3hv-75wg-m249](https://github.com/advisories/GHSA-g3hv-75wg-m249) |
| `qs` | moderate | [GHSA-6pq8-jhm2-2vcw](https://github.com/advisories/GHSA-6pq8-jhm2-2vcw) |
| `serialize-javascript` | low | [GHSA-m5mm-p8h7-m29v](https://github.com/advisories/GHSA-m5mm-p8h7-m29v) |
| `zod` | high | [GHSA-mrhx-c7xc-m3w5](https://github.com/advisories/GHSA-mrhx-c7xc-m3w5) |

The older inventory below is retained as historical evidence and does not waive the current findings. Raw current audit output is retained with the candidate validation artifacts.

## Historical inventory — 2026-08-19

- Last verified: 2026-08-19 with Node 24.16 and npm 11.
- Full development tree: 12 advisory packages (10 high, 2 moderate).
- Production tree: zero advisories from `npm audit --omit=dev`.
- Direct owner: `@wordpress/scripts` is declared as `^32.2.0` and currently resolves to 32.6.0. npm's automated force fix proposes installing 19.2.4, which is a breaking downgrade and is not an acceptable remediation.

## WordPress Scripts archive, browser, and Markdown tooling

- Owner: Aculect engineering
- Review deadline: 2026-09-30
- Affected development paths:
  - Archive/browser chain: `@wordpress/scripts` -> `adm-zip`; and `@wordpress/scripts` -> `@wordpress/e2e-test-utils-playwright` -> `lighthouse` -> `puppeteer-core` -> `@puppeteer/browsers` -> `extract-zip`.
  - Markdown/YAML chain: `@wordpress/scripts` -> `markdownlint-cli` -> `markdownlint` -> `markdown-it` -> `linkify-it`; plus the nested `js-yaml` used by `markdownlint-cli`.

| Package | Severity | Owning path / current fix status |
| --- | --- | --- |
| `@wordpress/scripts` | High | Direct development dependency; aggregate npm fix is the rejected 19.2.4 downgrade. |
| `adm-zip` | High | Directly below WordPress Scripts; fixed 0.6.0 requires separate compatibility proof. |
| `@wordpress/e2e-test-utils-playwright` | High | WordPress Scripts browser-test path; no compatible owning update is currently selected. |
| `lighthouse` | High | Browser-test path; updating independently can alter audit behavior and requires its own proof. |
| `puppeteer-core` | High | WordPress Scripts and Lighthouse browser path; fixed versions are outside the locked owning ranges. |
| `@puppeteer/browsers` | High | Puppeteer path; fixed versions are outside the locked owning ranges. |
| `extract-zip` | High | Puppeteer archive path; no fixed published 2.x release in this path. |
| `js-yaml` | High | Nested Markdown CLI parser; an in-major fix exists but the non-force aggregate update expanded the vulnerable graph, so isolate before adopting. |
| `linkify-it` | High | Markdown parser path; fixed 5.0.2 requires a separately proven owning Markdown update. |
| `markdown-it` | High | Markdown parser path; fixed 14.2.0 requires a separately proven owning Markdown update. |
| `markdownlint` | Moderate | Markdown CLI path; current owning range remains affected. |
| `markdownlint-cli` | Moderate | WordPress Scripts lint path; current owning range remains affected. |
- Current exposure: development-only. The production package excludes `node_modules`, `package.json`, and `package-lock.json`.
- Risk: crafted archives can trigger path traversal or excessive memory allocation; crafted Markdown, YAML, or browser-audit input can trigger excessive CPU or memory use. These parsers are not reachable from the shipped WordPress runtime.
- Temporary control: run the repository toolchain only against reviewed repository source and trusted build inputs. Do not use these development commands to inspect untrusted archives or documents.
- Fix availability:
  - Safe in-range refreshes must be evaluated independently; a non-force `npm audit fix` trial increased the installed advisory graph and is not suitable evidence for a lockfile update.
  - `extract-zip` has no fixed published 2.x release in the current dependency path.
  - npm's aggregate fix recommendation is the breaking `@wordpress/scripts` downgrade noted above. Do not use `npm audit fix --force` or add unreviewed transitive overrides.
- Exit condition: upgrade to a compatible `@wordpress/scripts` dependency tree, or separately prove compatible owning-package updates that remove every advisory. Then remove this exception only after a clean install, full Node gates, package verification, no-secret fixture, and a zero-production-advisory check pass.
