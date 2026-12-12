# Aculect AI Companion Validation Contract

## Beta 1 local performance smoke

Declare the exact ZIP, PHP/WordPress/database versions, fixture size, cache state, concurrency, warm-up count and quantile method before measuring. On an isolated loopback fixture, use one authenticated connection, exclude the declared warm-up calls, then retain 30 sequential samples each for `site_get_info` and a negotiated UI `resources/read`. The local smoke guardrails are zero errors, `site_get_info` p95 at most 1,500 ms and resource-read p95 at most 500 ms. Retain every failed sample: any measured error fails the zero-error guardrail, with no selective retries or sample removal. Record raw durations, p50/p95/max, sample count and payload bytes; identify any cold sample separately. These guardrails are chosen before the run and are not a public SLA, production-capacity claim or representative-site benchmark.

Where practical, compare Apps-on and Apps-off site-information calls on the same fixture with the same token, dataset, warm-up, cache state and concurrency; do not create another OAuth client for each sample or retry an unsuccessful OAuth contract. The existing widget budgets remain 16 KiB inline JavaScript and 24 KiB initial HTML. Browser startup/render/interaction and actual-host performance remain unverified when browser testing is excluded, with owner-run site/host follow-up after Beta 1 under `RELEASE.md`.

## Baseline Expectations
- Every scoped change must name the exact validation commands that prove the touched behavior.
- Validation should scale with risk: narrow fixes get narrow checks; MCP, OAuth, release, and packaging changes need broader proof.
- If a required check cannot run, record the exact blocker and the remaining risk.

## Standard Checks
- Public WebMCP: follow `docs/webmcp-public.md` for native browser and disposable WordPress checks. `npm run smoke:webmcp` uses native discovery/execution, not a mocked API. Keep experimental-browser, installed-package and external-site evidence separate; authenticated management and OAuth are outside this proof.
- Media/content MCP reference pickers: `vendor/bin/phpunit --filter 'McpAppsControllerTest|McpAppsNegotiationTest|McpAppsPickerResourceTest'`, `node --test tests/js/mcp-apps-reference-pickers.test.mjs`, `composer analyse:mcp:0.9`, and `npm run build:widgets`. Cover existing text fallback, negotiated resources, strict image origin, authorized reads, bounded projection, stale records, and selection-only behavior. Rendered checks must verify keyboard/focus, 320px layout, filtering/paging, host rejection and late replies. Simulated-host proof is not real-host verification; see `docs/mcp-apps-reference-pickers.md`.
- MCP Apps upload entry and readiness: `vendor/bin/phpunit --filter 'McpAppsControllerTest|McpAppsImageUploadResourceTest|AgentReadinessDiagnosticsTest'`. Cover tool discovery, negotiated UI metadata, text fallback, upload capability, scope, site opt-in, cross-site URL rejection and rejection of file-byte arguments. The handoff must not upload a file or claim that it did.
- Post-update card regressions: `node --test tests/js/mcp-apps-post-update.test.mjs tests/js/agent-readiness-ui.test.mjs`, then `npm run build:widgets` and `npm run smoke:post-update-widget`. Verify untitled successful updates retain their revision-review handoff, malformed titles remain partial, and streamed input clears stale results and links. Browser fixtures are not ChatGPT or mobile-host proof.
- Tools inspection: `vendor/bin/phpunit --filter 'SiteHealthInfoTest|PrivacyRequestStatusTest|NativeHealthSummaryTest|ToolsHandoffAbilitiesTest|ToolsOperationPolicyTest|SiteOperationsToolSurfaceTest'`. Validate capability-before-read, strict action/ID binding, native lifecycle changes, private-field exclusion, malformed data and unknown freshness. Native gateway proof must exercise a disposable WordPress runtime: unit adapters do not prove native admin dependencies are loaded. Never invoke real exports, send requester emails or erase real data during validation. Privacy lifecycle state is not exporter progress or proof that retained data is absent.
- Site-operation PHPStan lane: `composer analyse:mcp:site-operations`; focused tests: `vendor/bin/phpunit --filter 'NavigationItemWriteAbilitiesTest|RegisteredFieldAbilitiesTest|BoundedSiteOperationsTest|SiteOperationsToolSurfaceTest'`. These are WordPress-light tests, not live WordPress or hosted-connector proof.
- PHP syntax: `composer run lint:php`
- PHP unit and static analysis: `composer test` or the narrow `composer` scripts relevant to the touched surface
- JavaScript tests: `npm run test:js`
- JavaScript lint: `npm run lint:js`
- Diff hygiene: `git diff --check`
- Modularity budgets and dependency boundaries: `composer check:modularity`. For the pull-request ratchet (legacy files may not grow), run `php bin/check-modularity.php --config=.codex/modularity-rules.php --changed-from=origin/<base-branch>`.

## Navigation editing

- Run the classic navigation, discovery and tool-surface PHPUnit suites after
  navigation changes. `composer analyse:mcp:site-operations` includes the targeted
  block item service and transformer; module/gateway/availability lanes remain
  required for changed contracts.
- `tests/Integration/Navigation/block-tree.php` exercises native block parsing and
  serialization using synthetic strings only. `tests/Integration/Navigation/contract.php`
  exercises synthetic classic menus, locations and database navigation through the
  execution gateway, including confirmation, stale state and replay. Run the latter
  only in a disposable local WordPress site, with `wp --user=<fixture-admin>
  eval-file .../contract.php disposable-loopback source-checkout`.
- Both contracts run in the hosted WordPress matrix. The gateway contract must
  restore theme state and remove its synthetic menus/posts; it does not exercise
  OAuth endpoints, browser rendering or real host interoperability. Do not run it
  against production content or treat source-checkout proof as exact-package proof.

## Development Dependency Updates

- Keep Node 24/npm 11 for dependency installation and asset checks. The hosted
  WordPress fixtures still switch to Node 20 after installation; do not raise
  that fixture requirement or change the supported WordPress/PHP matrix to
  accommodate a development dependency update.
- Run `node --test tests/js/development-dependencies.test.mjs`, `npm ls --all`,
  and `npm audit --package-lock-only` as well as the existing local/release gates.
  The regression tests inspect every locked copy, reject the unpatched
  `sprintf-js` chain, and exercise the affected YAML, shell quoting, CSS minifier
  and Markdown math APIs. A manifest override alone is not proof: npm can retain
  stale nested lock entries, so verify a fresh `npm ci` and the installed tree.
- The Istanbul override moves only `@istanbuljs/load-nyc-config` to YAML 4. Its
  configuration reader uses the retained `load()` API; configuration inheritance,
  lists, malformed YAML and merge limits have regression coverage. Other YAML 4
  and YAML 5 consumers retain their respective majors. The selector parser moves
  to 7.1.6 because no fixed 6.x release exists; cover its CSS minifier consumers
  with regression tests and the complete asset build/style lint. KaTeX is pinned
  to the patched 0.18.2 release to retain its Node 20-compatible CLI dependency.
- Review and report the complete development audit, not only the runtime audit.
  Record the current advisory URLs, owning dependency ranges and bundled-asset
  exposure in `docs/development-dependency-advisories.md`. Older inventories,
  including the earlier braces finding, are historical evidence and do not
  replace a current audit. No inventory is an audit exemption or a passing full
  audit. Do not downgrade WordPress UI packages, suppress advisories or weaken
  release gates to hide findings. Revisit unresolved dependencies when a
  compatible upstream fix exists.
- All npm dependencies remain declared in devDependencies; that classification
  does not establish runtime absence. Verify the production ZIP excludes `node_modules` and includes rebuilt assets, and run the unchanged
  exact-package OAuth, compatibility and release proof gates. Dependabot's open
  alert status follows the default branch, not a release-branch-only push.

## Extension Lifecycle Changes

- Static lane: `composer analyse:mcp:extensions`; module and gateway checks remain
  in their existing MCP lanes. No dependency or baseline increase is required.
- Focused regressions: `vendor/bin/phpunit --filter 'ExtensionDirectoryAbilitiesTest|ExtensionActivationGuardTest|ExtensionDeletionAbilitiesTest|ExtensionDeletionPolicyTest|ThemePackageAbilitiesTest|PluginLifecycleAbilitiesTest|ThemeLifecycleAbilitiesTest|AbilityExecutionGatewayTest|McpDiscoveryDeterminismTest'`.
- Prove directory limits, malformed remote fields, permission denial, closed
  schemas, metadata projection, and non-mutating native upload handoffs.
- Prove confirmed package identity, installed version postconditions, stale
  requests, replay, protected active/dependent extensions, single-site limits,
  direct-filesystem requirements, and disabled file modifications. Never run
  destructive tests against the working Studio site or real extension data.
- Round-trip deletion bindings through `ToolSafety` confirmation storage in
  regressions: it canonicalizes scalar values and key order. Comparing only
  service-local previews can miss a gateway integration failure.
- Check duplicate theme slugs in default and secondary registered roots: deletion
  must reject secondary-root targets without changing either directory. Core's
  theme deletion API resolves the default root, unlike theme inventory lookups.
- Use disposable WordPress and synthetic ZIPs for native upgrader/deletion proof.
  Test through the execution gateway and independently inspect native inventory.
  Locally substituted package downloads prove core integration, not WordPress.org
  availability, package trust, premium updates, or a full supported-version matrix.
- ZIP handoff success means only that the correct native upload screen was
  returned. Do not report an uploaded or installed ZIP until the native screen
  and subsequent inventory establish it. Do not automate private inputs.
- Run `npm run smoke:mcp-local` for changed discovery contracts. This uses fixture
  authentication and is not a hosted ChatGPT/Claude OAuth interoperability test.

## WordPress Abilities Integration

The PHPUnit suite deliberately uses WordPress-light stubs and cannot prove the
native Abilities API lifecycle. `.github/workflows/compatibility.yml`
runs `tests/Integration/WordPressAbilities/contract.php` in `wp-env` against
WordPress 6.9, 7.0, 7.1 and checksum-pinned final 7.2. The contract verifies native
registration, object schemas, public exposure metadata, permission callback
return types, and the expected Aculect read abilities. Older core versions
without `wp_get_abilities()` report an explicit skip only outside the supported isolated gate.
For a running disposable local wp-env with the checkout mapped as in compatibility.yml and
the plugin active, `composer test:integration` runs the read-only native contract.
The isolated mode rejects non-loopback installations and missing APIs. On 7.2 it checks
registration and the paginated Abilities discovery bridge, including both positive
controls and all three default exclusions. The package proof mounts tests outside the ZIP.
This does not test external-client OAuth.

## Local-First Validation and Hosted Gates

- Install the locked dependencies with `composer install` and `npm ci`, using PHP 8.2+ and the Node version in `.nvmrc`.
- Run `npm run doctor` to check the pinned Node version, npm, packaging tools, local dependencies and Composer's real platform requirements. The PHP 8.5 compatibility lane tests syntax and units but the current locked lcobucci/clock 3.3.1 declares PHP 8.2–8.4 only. Use PHP 8.2–8.4 for the full preflight.
- `npm run dev` watches webpack and widget sources. If native watchers report `EMFILE`, use `WATCHPACK_POLLING=600 npm run dev`. Use `npm run check:fast` for Composer validation, modularity, coverage guard, selected PHP packaging/approval/settings/discovery tests and the JS suite. This is not a pre-push receipt.
- `npm run check:workflows` runs checksum-pinned actionlint and ShellCheck (Linux x64, Apple Silicon; install both on other platforms) and workflow contract tests. The first two platforms download the verified release into a temporary directory.
- `composer analyse` analyzes the full configured production roots in one pass. The scoped MCP and core aliases are for debugging only. `composer analyse:coverage` rejects narrowed paths, missing production files or exclusions. Local PHPStan results live in ignored `artifacts/smoke/phpstan`; hosted runs do not restore executable result caches from PRs.
- `npm run build:analyze` creates a production build, prints chunk groups and byte budgets and writes `artifacts/smoke/assets/report.json`. `npm run check:assets` verifies the existing build. One language direction loads at a time. Each initial direction is capped at 300,000 bytes raw and 62,000 gzip; deferred assets per direction at 2,100,000/370,000. The entire build including both directions and PHP metadata is capped at 2,525,000/440,000. Gzip uses the pinned Node runtime at level 9. Staging verifies every emitted asset digest, including lazy chunks. Any budget change needs a reviewed before/after report, reason, owner and follow-up target in the PR. Keep the release gate on.
- Run `npm run check:local` before pushing: Composer validation, PHP syntax, modularity, PHPStan, PHPUnit, JS tests/build, runtime dependency audits, WPCS, JS/CSS lint and diff hygiene. `npm run check:local -- --list` lists commands without running them.
- `npm run check:ci` is the shared essential subset and includes WPCS. Independent hosted PHP and JS/package jobs run the same list split by tool. Receipts record elapsed time for each attempted check. CI also runs the base-relative modularity ratchet and secrets scan. JavaScript and CSS style lint remain mandatory locally.
- Run `npm run check:release` from a clean committed checkout for local release preflight. It adds the existing no-secret MCP/metadata fixtures, then builds and verifies the canonical production ZIP in an isolated temporary clone. It does not modify the developer's installed dependencies or publish anything. Git, PHP/Composer, Node/npm, Bash, rsync, zip and shasum are required; dependency installs and audits need network access.
- Check receipts are written under ignored `artifacts/smoke/checks/`, recording the commit, dirty-state flag, tracked diff digest, completed stages and pass/fail result. Release receipts also identify the retained temporary checkout, ZIP and checksum. These receipts are evidence, not trusted attestations or permission to release.
- Local release preflight does **not** replace the hosted WordPress/PHP/database/OAuth matrix. Synthetic fixture smoke is not hosted connector or Cloudflare proof. Browser/admin UI proof runs locally with `npm run smoke:release-ui` and safe disposable-site inputs when applicable.
- Routine PR CI keeps Quality/package on the minimum PHP 8.2 (including WPCS), PHP 8.3/8.4/8.5 compatibility, packaged OAuth, and Required CI. Relevant changes add database and WordPress 6.9/7.0/7.1/7.2 proofs. Release integration PRs and full validation run the complete hosted matrix. Branch pushes do not duplicate PR runs; manual full validation is available for branches without a PR.
- `Required CI` rejects failed, cancelled, missing and unexpectedly skipped applicable jobs. Workflow configuration is not proof that GitHub branch protection is enabled; owner approval and repository settings remain separate.
- Semgrep PHP and CodeQL run for corresponding production changes, full release validation and their documented schedules/on demand. A separate secrets check always runs.
- `package-proof.yml` always requires exact-ZIP OAuth proof when CI creates a required package. Its separate release job adds final 7.2 native discovery, Plugin Check, guarded memory rollback/migration/replay and bounded admin/removed-route browser proof when `release-proof: true`. Both publishers pass that input through full CI; manual CI exposes the same read-only option. The release checks share one disposable localhost:8882 environment, isolated from OAuth on localhost:8884. Broad responsive/admin UI smoke remains the separate local command.
- Compatibility and security retain independent matrix/scanner jobs inside their consolidated workflows. Every workflow family has an `always()` result gate; the stable outer `Required CI` gate rejects unsuccessful selected families. `bin/ci-required.mjs` rejects incomplete selectors and missing, failed, cancelled or unexpectedly skipped jobs. The Semgrep Wednesday and CodeQL Monday schedules retain their individual weekly frequency.
- If `phpstan-baseline.neon` changes, the PR body must include a non-empty `PHPStan baseline justification:` line that explains the reviewed reason for the baseline delta.

## Release and Proof Checks
- Protected OAuth contract: see `docs/oauth-contract.md`. `npm run smoke:oauth-browser` uses a disposable WordPress fixture, synthetic credentials and a local callback. The OAuth job in `.github/workflows/package-proof.yml` verifies the canonical ZIP digest before installation; both release publishers depend on its success. This does not prove hosted ChatGPT/Claude connectivity or Cloudflare compatibility.
- An OAuth failure is a release blocker. Do not automatically retry the contract, weaken an assertion, skip a check or change the flow. Report redacted stage evidence and request explicit owner approval before any OAuth behavior/test-contract change.
- OAuth login/consent routing: `composer smoke:oauth` with disposable-site `ACULECT_SMOKE_BASE_URL` and locally supplied `ACULECT_SMOKE_COOKIE_HEADER`. The smoke checks repeated DCR and logged-in/logged-out redirects on both `/aculect-ai-companion/oauth/authorize` and the REST authorization entry, without a REST nonce. The legacy `/oauth/authorize` alias remains available but may be claimed by another OAuth provider. Never paste cookies into chat. A valid session must reach admin consent directly; missing or invalid sessions must log in first with an admin-consent return target. Cookie inspection for redirect selection must never authenticate the REST request or bypass consent checks.
- OAuth retry/persistence regressions: `vendor/bin/phpunit --filter 'OAuthDcrSqlitePersistenceTest|OAuthRepositoryTest'`. Repeated registrations must preserve pending clients, including at capacity; duplicate cleanup must retain live credentials and only remove registrations older than the existing stale-client threshold (24 hours by default). Failed access-token insertion must stop issuance before superseded-session revocation. These repository tests do not prove an end-to-end hosted OAuth exchange or transactional refresh rollback.
- Non-live release proof may use fixture-backed smoke coverage when secrets are unavailable.
- Before any live MCP credential is used, run `npm run smoke:mcp-local`. This starts a local PHP fixture server around the actual `McpController`, drives it with the pinned MCP SDK, and proves the no-secret `initialize` → initialized notification → paginated `tools/list` → `site_get_info` flow plus invalid-bearer rejection. Its summary is written to `artifacts/smoke/mcp-local/latest/summary.json`.
- Live admin/browser proof still requires the owner-provided smoke inputs documented in `scripts/smoke/README.md`.
- MCP discovery changes must prove deterministic `initialize` and paginated `tools/list` behavior.
- MCP transport changes also require `npm run smoke:mcp-sdk` against the target using locally configured OAuth smoke credentials. The SDK performs initialization, the initialized notification, paginated discovery, and a read-only `site_get_info` call. The result identifies the failed stage and HTTP status without printing bearer tokens or tool payloads. Unit tests, synthetic HTTP fixtures, and a successful GET response do not prove a hosted connector works.
- Distinguish Streamable HTTP from legacy HTTP+SSE when diagnosing fallback. An optional GET 405 is valid for Streamable HTTP; a legacy SSE client expects an `endpoint` event. Capture the failing exchange before changing transport behavior or adding protocol versions.
- High-risk write-path changes must include confirmation, capability, rollback, and audit-log validation.

## PR Reporting

### Private settings handoff

- Run `vendor/bin/phpunit --filter PrivateSettingRequestsTest` for allowlists,
  role/HTTPS/site-binding gates, expiration/replacement, replay, stale writes, owner-checked
  locks, provider rejection, and value-free schemas/results/metadata. These
  tests use isolated SDK and metadata doubles, not a live provider or database.
- Before release, use a disposable HTTPS WordPress instance and synthetic input
  only: request a form through MCP, manually save a distinct site title, reload,
  and verify native persistence plus status-only MCP output. Repeat with an
  unauthorized account, missing/invalid nonce, expired request, replay, and a
  changed underlying setting. Inspect redirects and activity for value leakage.
- Verify desktop/mobile keyboard flow and response security headers. Connector
  coverage requires installed supported provider plugins; fixture acceptance
  must not be described as live credential verification. Never paste keys into
  chat or capture populated private fields in screenshots or automation traces.
- Development proof on 2026-09-15 used a disposable WordPress 7.1/PHP 8.4.8
  SQLite site behind a loopback HTTPS proxy. A fresh source-blind browser run
  verified save/persistence, value-free result/redirect/audit, replay, invalid
  nonce, anonymous/subscriber denial, replacement/expiry, stale state, desktop
  and 320px layout, labels/descriptions, and keyboard traversal. The fixture
  explicitly marked its trusted local proxy as HTTPS; this does not prove
  production TLS/proxy configuration, live provider credentials, external MCP
  OAuth clients, MySQL concurrency, or live multisite behavior.
- A bounded independent source review found and verified a multisite site-ID
  binding fix; cross-site and legacy-unbound requests have regression tests.
  The separate formal security scans remained incomplete on earlier snapshots
  and must not be described as passing. Native storage is not encrypted by this
  feature; opt-in uninstall cleanup of value-free request/lock metadata remains
  a low-priority limitation.

- PRs must list the commands actually run.
- Negative-path checks should be called out when they are part of the acceptance criteria.
- CI failures should be owned by the surface they block: PHP lint, WPCS, PHPStan, and PHPUnit failures stay with the author; Semgrep findings need either a code fix or an explicit owner-reviewed triage note before merge.
- If screenshots, manual OAuth proof, or external client reconnect proof are deferred, say that explicitly in the PR or release brief.
