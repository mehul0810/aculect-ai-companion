# Aculect AI Companion Release Governance

## Release Branch Rule
- Milestone release work targets `release/<version>`.
- Use the milestone version string as the branch base name, never the GitHub milestone number.
- Do not merge production branches, create tags, publish releases, or ship prereleases without explicit owner approval.

## Production Mainline Sync
- Beta and prerelease tags must never advance `main`.
- A production release remains open until its exact release tag is an ancestor of `origin/main` and the main plugin-header version matches the released version.
- Use a dedicated `release/<version>` to `main` sync PR only when the release branch head is the tagged commit. If the branch moved after tagging, create a narrow sync branch at the exact tag instead of merging untagged work.
- Require explicit owner approval for the `main` merge. Do not push directly to `main`.
- Before WordPress.org deployment and in the post-release check, fetch `origin/main`, prove `git merge-base --is-ancestor <release-tag-commit> origin/main`, and confirm the tag (minus an optional `v` prefix), tagged plugin header, and main plugin header use the same version. If it fails, keep the train open as `mainline sync missing` and reconcile the sync before the next prerelease.

## Current Pre-1.0 Train
- `0.8.4` is the latest published production release. Its tag points to `8e1aba13ce33306c23aa84ca2a937eda08a6269c` on `main`, and the production workflow reported a successful WordPress.org deployment on 2026-12-26.
- `0.9.0` is the active release candidate on `release/0.9.0`. Its changelog date is a candidate-preparation date, not evidence of beta or production publication.
- `0.9.0-beta.1` was published on 2026-10-20 from `d4c874144b3b963ef5664d11b6de115b61d4288c`. Beta 2 is in preparation; see `docs/0.9.0-beta.2-release-notes.md`. As with the existing prerelease convention, plugin header, runtime constant, package metadata and readme target the base train (`0.9.0`). Beta 2 tagging and publication remain unapproved.
- The candidate adds opt-in MCP Apps presentation, authenticated MCP Skills, site-local custom Skill administration, and read-only Agent Readiness diagnostics. The owner chose a private, schema-neutral Agent Skills discovery foundation for 0.9.0 and deferred the public index and experience to 1.0.0. Do not publish an experimental endpoint merely for a scanner mark.
- Preserve the reviewed 0.8.2 final OAuth redirect boundary and 0.8.3 consent identity disclosures alongside the issuer, DCR, authorization, PKCE, token, refresh, revocation, scope, and client-storage contracts. Generic and native clients remain functional. Consent treats every registering client identity as unverified; a documented provider callback identifies only the return destination. Any failing OAuth contract blocks release, and a flow change needs separate explicit owner approval.
- Cloudflare Bot Fight Mode and edge-metadata behavior must be tested by the owner with a beta on a suitable hostname. Local fixtures and a loopback WordPress site cannot claim Cloudflare compatibility. Record these as beta validation gaps; do not mark them passed or silently remove them from the 0.9.0 milestone.
- Candidate package metadata may target `0.9.0`; production remains `0.8.4` until the owner explicitly approves the exact production merge, tag, and publication workflow. Never imply that a planned date or candidate metadata means production was released.

## Beta 2 Preparation Gates

- The Beta 1 testing deferral does not apply to Beta 2. Record current-package approval, replay, decline, stale-state and text-fallback evidence separately from real-host rendering and transport/OAuth proof.
- Local OAuth and rendered/browser testing remain stopped by owner direction. Missing current-package hosted OAuth or host/browser proof is a blocker, not a passing result.
- Cloudflare readiness requires owner-run discovery, registration, consent, token exchange, refresh and authenticated MCP calls on the intended hostname with its real protections enabled. Retain redacted stage results and edge events; header absence and successful public probes cannot pass this gate. Do not weaken security settings to obtain a pass.
- Run the full npm audit including development dependencies during release preflight. High and critical findings block that check. The production-only audit excludes asset tooling.
- Record dependency audit failures independently of implementation tests and package verification. No earlier CI result certifies a changed Beta 2 package.

## Deferred Development Data
- The deferred 0.8.0 custom Content Workflows builder/runner has no admin, MCP, native-ability, or installation surface. Earlier fixed content planning/draft tools remain supported.
- Existing development workflow tables and options are left untouched, including by the current uninstall path. No automatic migration or data cleanup is included; any later recovery or cleanup needs an explicit owner decision.

## Quality Gates
- Local preparation starts with `npm run check:release` from a clean committed checkout. Its receipt pins local checks and the production ZIP; it is preflight evidence, not a complete release decision or hosted-connector proof.
- Browser/admin UI proof is local: run `npm run smoke:release-ui` with safe disposable-site inputs when applicable and record its artifact. Hosted CI retains WPCS, the minimum PHP 8.2 quality gate, PHP 8.3/8.4/8.5 compatibility, WordPress 6.5–6.8 activation and settings fallback, WordPress 6.9/7.0/7.1/7.2 native Abilities, security, database and exact-package OAuth gates. The 7.2 row must pass against the final WordPress 7.2 ZIP; release candidate results do not qualify.
- Routine PR checks are consolidated and risk-selected; full validation remains required for release integration and publication. The full gate must build one canonical artifact and pass that exact artifact to packaged proofs and publication. No tag/release/deployment is performed by local check commands or manual CI validation.
- The 0.8.0 rejected-token cache-header exception is historical and does not apply to 0.8.1 or later. Every successful and rejected token response must include `Cache-Control: no-store` and `Pragma: no-cache`; every functional OAuth assertion remains mandatory.
- The exact canonical ZIP must pass the packaged OAuth contract before attaching a beta asset or deploying a production package. Failed, cancelled, missing or skipped OAuth proof is not a pass. No automatic retries of the OAuth contract are permitted.
- Before Beta 1 recommendation, complete the applicable current-package, authorization, text-fallback and package/CI proof. The owner-selected Beta 1 validation boundary below defers real-site and ChatGPT web/mobile checks until after the first beta is available; local simulated hosts do not establish host compatibility. Cloudflare staging evidence remains a separate owner-run beta validation item as described above.
- OAuth failures require explicit owner authorization for any flow or test-contract change. Diagnose and preserve redacted stage evidence first; unrelated work may continue. Infrastructure fixes do not authorize OAuth behavior changes.
- Security/privacy
- Performance
- Modularity/architecture
- Maintainability
- Test coverage
- Docs/readme/changelog/release notes
- Dead-code/debug hygiene
- Compatibility
- Package/version metadata
- UI/browser proof when relevant

Release briefs must summarize each gate as passed, blocked, or not applicable with a reason.

## Beta 1 Owner Validation Boundary, 2026-10-20
- The owner will test the candidate on their own site after `0.9.0-beta.1` is created and directed the agent not to use a site or ChatGPT connection for those checks. Real-site, ChatGPT web/mobile and applicable other-host validation remain unverified owner-run beta testing, not prerequisites to this first beta's technical recommendation.
- This exception changes validation timing only for Beta 1. It does not mark #374 complete, establish host compatibility, waive a known defect, weaken OAuth/security checks, or carry forward to stable release or a later beta without a fresh decision.
- Local rendered/browser proof remains excluded by the owner's earlier direction, not passed. VoiceOver and narration are also excluded, not passed. Available non-browser authorization, persistence, import, protocol, package and performance checks remain required.
- Preparation and this accepted testing deferral do not authorize creating a tag/release, merging `main`, publishing or deploying. Exact owner approval remains required for those actions. MCP Apps remain disabled by default.

## Proof Model
- Non-live fixture proof is acceptable for bounded release-gate coverage when secrets are unavailable.
- Live admin/browser proof remains required for visual and authenticated workflow validation when the train depends on it.
- Record exact missing inputs when live proof is blocked:
  - `ACULECT_SMOKE_BASE_URL`
  - `ACULECT_SMOKE_USERNAME`
  - `ACULECT_SMOKE_PASSWORD`
  - optional MCP smoke tokens when applicable

## Package and Metadata Expectations
- Plugin header version, runtime version constant, `readme.txt`, and package metadata must describe the same target train.
- Release-facing docs must not imply a production release before owner approval.
- Keep WordPress.org-facing copy and changelog entries aligned with the package under review.
- The production release workflow checks the tagged commit and plugin-header version against `main` before it deploys to WordPress.org.
