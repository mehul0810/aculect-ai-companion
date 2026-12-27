# Aculect AI Companion

[![Security](https://github.com/mehul0810/aculect-ai-companion/actions/workflows/security.yml/badge.svg)](https://github.com/mehul0810/aculect-ai-companion/actions/workflows/security.yml)
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777bb4.svg)
![WordPress 6.5+](https://img.shields.io/badge/WordPress-6.5%2B-21759b.svg)
![License: GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)

**Manage WordPress from the AI assistant you already use.** Aculect AI Companion is a remote Model Context Protocol (MCP) server for WordPress. Connect a compatible assistant, find related articles on your site, review internal link suggestions and save a draft to edit in WordPress.

> **Early release:** Use a development or staging site, not a production website. A connected assistant can make real changes within the permissions you grant.

## Requirements

- WordPress 6.5 or later and PHP 8.2 or later.
- A site your assistant can reach over HTTPS and an AI app that supports remote MCP connections. Your provider may require a particular account, plan or workspace approval. No Aculect account is required.

## User Setup

This branch describes the 0.9.0 candidate. The [WordPress.org listing](https://wordpress.org/plugins/aculect-ai-companion/) describes the public release, which may have different features.

1. Install and activate the plugin from WordPress.org or upload an installable release ZIP. A source checkout requires a [build](#release-packaging).
2. Open **Settings > AI Companion > Connect**, select **Copy endpoint** and follow the guide for your app.
3. Paste the URL into the app's MCP connector settings. In WordPress, check the return URL and requested permissions. Only approve a connection you initiated.
4. Enable the connector in your conversation and try a read-only request:

> Use Aculect to tell me my site name, WordPress version and active theme. Don't change anything.

Compare the answer with your staging site. If a request fails, check **Diagnostics**, **Connections** and **Abilities** before you change access.

Next, try asking for links to related articles without inserting them. With the relevant tools enabled, review the proposed destinations and anchor text before applying any changes. **Read** requires confirmation for permitted writes. **Write** can allow an authorized action without another prompt. Neither bypasses WordPress permissions.

## Features

- Create, edit, and publish posts and pages.
- Route multi-step MCP requests through guided content, SEO, site audit, and troubleshooting workflows.
- Manage categories, tags, and content groups.
- Moderate and reply to comments.
- Upload and list media.
- View site settings, active plugins, and themes.
- Inspect Site Editor and Admin Menu intelligence before planning admin-level theme or settings work.
- Audit internal links and review suggestions in your assistant before applying approved changes.
- Read compact MCP resources for capability, site, Site Editor, admin menu, content, brand, workflow, and memory context.
- Connect and disconnect AI assistants.

## WordPress Tools boundaries

- `tools.prepare_handoff` returns a capability-checked native screen for Import,
  Export, Site Health, Export Personal Data, or Erase Personal Data. It does not
  execute operations or verify completion. Users handle files, requester details,
  verification, downloads, and erasure confirmation manually in WordPress; these
  inputs must not be captured through AI chat or browser automation.
- `site.get_health` uses `view_site_health_checks`. Its selected configuration
  signals are not full native Site Health coverage. REST URL discovery is not a
  connectivity test, update information is cached, and native aggregate counters
  are reported with unknown freshness when available. Missing counters are not a pass.
- Navigation to Theme File Editor, Plugin File Editor, or Delete Site includes an
  explicit `not_allowed` operation policy. No file-editing or site-deletion
  operation is provided. Other navigation targets also do not grant execution authority.
- `site.health_info` reads fixed, redacted fields from four native Info sections:
  core, server, database, and constants. Private-marked fields, paths, identities,
  arbitrary constants, and third-party sections are excluded. This is not a full
  debug dump; native WordPress builds the diagnostics before projection.
- `tools.privacy_request_status` reads one known native request ID and action
  with the corresponding export/erasure capability. It returns lifecycle state
  only, never requester details, confirmation keys, archives, or a job percentage.
  A completed native request does not prove that no personal data remains.
- Full native health test execution and importer/exporter jobs remain in their
  native screens. Handoffs do not provide an Aculect-managed job engine or report
  browser-only per-exporter/eraser progress.

## Supported AI Tools

Aculect AI Companion keeps the primary setup surface focused on:

- ChatGPT custom apps. Developer Mode availability depends on your plan and workspace settings.
- Claude custom connectors through `Customize > Connectors`.
- Grok custom MCP connectors through [Grok Connectors](https://grok.com/connectors). Grok must be able to reach your WordPress MCP endpoint over public HTTPS.
- Cursor remote MCP servers.
- Standards-compatible remote MCP clients.

### Integration notes

- **ChatGPT and Cursor:** If the available tools look outdated after an update or policy change, refresh the app's actions in ChatGPT or reconnect the MCP server in Cursor. Check **Abilities** before expanding access.
- **Claude API:** Follow [Anthropic's MCP connector guide](https://platform.claude.com/docs/en/agents-and-tools/mcp-connector) for the current header and `mcp_toolset` format. The API connector is not eligible for Zero Data Retention. Check your data policy before enabling it.
- **Other clients:** Use the URL in **Connect**. Check the return URL in WordPress before approval. A familiar client name or callback does not verify the client's identity. Client-side tool filters can reduce the number of tools shown but never replace WordPress permissions.

For provider setup and troubleshooting, see the [provider registry](src/Connectors/Providers/README.md) and the guides for [ChatGPT](src/Connectors/Providers/ChatGPT/Provider.php), [Claude](src/Connectors/Providers/Claude/Provider.php) and [Cursor](src/Connectors/Providers/Cursor/Provider.php).

### MCP Apps

Beta 2 preparation adds a read-only Site Audit card for `site_workflow_audit`, with evidence, severity and recommended read tools. The same result remains available as text. Configured URLs and cached update signals do not prove external reachability or fresh update status. See [Beta 2 preparation and remaining gates](docs/0.9.0-beta.2-release-notes.md).

To enable experimental interactive cards and pickers in compatible assistants, open **Settings > AI Companion > Advanced**, turn on **Enable MCP Apps**, and save. MCP Apps are off by default. Reconnect your assistant after enabling them. Clients without Apps support continue receiving text responses. The existing `aculect_ai_companion_mcp_apps_enabled` PHP filter can override this preference; the settings screen reports a differing effective state.

## Supported Abilities

Admins can enable or disable optional abilities from `AI Companion > Abilities` after the first assistant connection is active. Baseline read/discovery abilities for core MCP guidance remain default-active and are not individually disableable, but WordPress capabilities, OAuth scopes, connection access, and execution-time policy checks still apply.

### Content

- List readable content types, including custom post types.
- List posts, pages, and custom content items with pagination.
- Read one content item by ID.
- Create a post, page, or custom content item.
- Update title, content, excerpt, slug, or status for an existing item.
- Discover, read and update permitted existing registered scalar custom fields with schema validation and confirmation.

### Navigation

- Inspect classic and block navigation sources.
- Read and update existing classic-menu item labels, custom-link URLs, parent, order, target and rel with state checks and confirmation.
- Edit existing native block-navigation links and submenus with item previews, explicit confirmation and a recovery revision. Classic, hybrid and block themes use their detected navigation sources; [compatibility and limits](docs/0.9.0-navigation-editing.md) apply.

### Content Groups

- List available categories, tags, and custom content groups.
- List terms for a supported taxonomy with pagination.
- Create a category, tag, or custom content group.
- Update a category, tag, or custom content group.
- Assign or clear existing categories, tags, or custom taxonomy terms on a content item.

### Comments

- List comments for review with pagination.
- Read one comment by ID.
- Reply to a comment as the connected WordPress user.
- Moderate comment content or status.

### Media

- List media library attachments with pagination.
- Audit visible media in windows of up to 500 attachments. For older files pass `bounds.next_before_id` as `before_id` and start at page 1. See [scan limits and verification](docs/0.9.0-stabilization.md) before acting on usage estimates.
- Upload media from a public URL with server-side request checks.

### Site Information

- View safe, non-secret site settings.
- View WordPress version, PHP version, active theme, and basic site metadata.
- List installed plugins and active state for users who can manage plugins.
- List installed themes and active state for users who can manage themes.
- Inspect bounded public server-rendered headings, links and head metadata without forwarding credentials.
- Request targeted native post-cache invalidation or a current-site soft rewrite flush with administrator confirmation.
- Compare bounded batches of installed core or plugin files against official WordPress.org checksums; unsupported packages are not treated as verified.

### WordPress Abilities

- Discover supported public WordPress abilities registered by WordPress and plugins.
- Inspect one supported public WordPress ability.
- Run a supported public WordPress ability using the connected user's permissions.

## Activity Logging

`AI Companion > Activity` shows MCP actions requested by connected AI assistants, including the assistant, connected WordPress user, action, target, status, and sanitized metadata. Large content payloads are not stored in activity metadata.

Activity and diagnostic logging use the existing retention windows. A successful log write can start a cleanup batch of at most 500 expired rows. After a full batch or database failure, the next eligible write can retry after one minute. A completed sweep waits an hour. Cleanup is driven by log activity, so inactive sites can retain expired rows until logging resumes.

## Project Docs

- [Contributing guidelines](CONTRIBUTING.md)
- [Release-candidate regression checklist](docs/release-candidate-regression-checklist.md)
- [MCP Skills in 0.9.0](docs/mcp-skills-0.9.md)
- [Security policy](SECURITY.md)

## Developer Notes

Aculect AI Companion implements a remote MCP interface secured by OAuth-style authorization with automatic client setup for compatible assistants. Those protocol details are intentionally hidden from the primary WordPress admin experience so non-technical users only need the connection URL.

### Release Packaging

To build a development checkout, use the Node version in `.nvmrc` and run `composer install`, `npm ci` and `npm run build` from the repository root. See the [local checks and packaging instructions](TESTING.md) before preparing a ZIP.

Production ZIP files include built assets and Composer dependencies. Development manifests such as `composer.json`, `composer.lock`, and `package.json` stay in the GitHub repository but are excluded from release artifacts with `.distignore`. Generated files under `build/` are not committed to the source repository; GitHub Actions runs `npm run build` before packaging so the release ZIP still ships `build/index.js`, `build/index.asset.php`, and stylesheets required by WordPress.

### MCP Ability Architecture

First-party MCP tools are registered as internal ability modules. Each module owns its metadata, JSON input schema, required OAuth scope, read-only flag, and execution callback. `AbilitiesRegistry` maps internal dotted IDs to client-safe public tool names and keeps legacy aliases working.

Safe baseline read/discovery modules can be classified as `core_default` in `AbilitiesRegistry`. Core-default abilities are always registered for connected assistants and omitted from user-facing enable/disable toggles. This policy is limited to read/discovery surfaces; write and admin operations still require normal global ability policy, role policy, OAuth scopes, confirmation or dry-run controls where applicable, WordPress capability checks, and audit logging.

`workflow_route_request` is the preferred first call for ambiguous or multi-step work. It classifies the user request, returns the next tool with arguments, points to a workflow guide, and reports operation blockers. `workflow_session_start`, `workflow_session_get`, and `workflow_session_update` provide compact server-side workflow state so clients do not need saved chat memory to resume long content or site-management work. `workflow_loop_create`, `workflow_loop_run_next`, and `workflow_loop_run_batch` add bounded item-aware progress for "do all" style collection workflows such as thin-page cleanup.

`content_media_apply_image` handles common image workflows end to end: use an existing media attachment, sideload a public image URL, import an externally generated image URL, accept base64/data URL image payloads, or search Openverse CC0 candidates before importing. The workflow can set the resolved image as featured media or insert safe core image, gallery, cover, or media/text blocks into existing content while preserving the existing media upload guardrails and content validation.

Internal-link intelligence is intentionally assistant-first. Use `content_internal_link_policy`, `content_audit_internal_links`, `content_find_internal_links`, and the reviewed suggestion flow to inspect policy, audit existing link health, find candidates, and only then dry-run or apply a reviewed update with the normal confirmation safeguards. This capability is not exposed as a dedicated admin tab.

Clients that support MCP resources can use `resources/list` and `resources/read` on the MCP endpoint for compact capability, site, Site Editor, admin menu, content, brand, workflow guide, and approved memory context. Parse JSON resources as JSON, independent of whitespace. When a route includes a complete, current `workflow_guide`, reuse its steps. The `next_tool` starts the recommended sequence; do not call it twice.

For `intelligence_site_get_context`, `intelligence_content_get_context`, and `intelligence_developer_get_context`, omit `context` or use `"full"` for the original operations manifest. Pass `{"context":"compact"}` for a smaller response. The equivalent resource URIs are `aculect://site/summary?context=compact` and `aculect://content/model?context=compact`.

When you need site context plus content or developer context, call `intelligence_site_get_context` once with `{"context":"compact","include":"content_and_developer"}`. Use `"include":"content"` or `"include":"developer"` for just one extra section. The usual site result gains the requested `content` or `developer` sections. Read shared fields (including operations, guidance, runtime and learning protocol) from the top level. Omitting `include` keeps the original response. This option does not run arbitrary tools or change permissions.

Compact mode keeps the policy, description and non-operation context. Each operation group lists available tool names in `read` and `write` and maps unavailable names to reasons in `blocked`. Availability is specific to this request. A listed write still requires all normal checks and confirmation. Use full context when you need per-tool metadata such as required scopes.

### Indexed retrieval

`content_search_items` and `content_search_chunks` use fixed, numbered windows. Read permissions can leave a page short or empty. `total` and `visible_total` count the readable results on that page, not the whole site. Continue with the same filters and page size when `has_more` is true. False indicates a confirmed end for a caller with global index access. If the field is absent, continuation is unknown: the bounded check found no readable match in up to four following windows. Narrow the search or request another page if coverage matters. An omitted hint does not imply that hidden records exist.

An item search with no indexed match can return a limited live sample on page one. A sample has `degraded: true`, no continuation hint, and no claim to complete coverage. Refresh the index before paginating. An explicit `stale` filter requires indexed items. Section search reports freshness but does not accept that filter. Fetch a specific section using `wp-chunk:<post_id>:<chunk_id>`, not a section key alone.

WP-Cron processes deferred saves and stale index entries in slices of at most five posts. Each sweep checks up to 100 pending IDs without moving the worker cursor and admits at most six missing stale entries. Queued counts describe durable work, not all stale posts. Failed discovery or queue storage leaves a recovery event scheduled. A working cron runner is required.

Base `aculect://` resource reads require `content:read` and honor current site-wide and per-user access pauses. Resource outcomes and persisted role-policy changes produce bounded activity events without content or policy payloads. Raw post, excerpt, search, and chunk projections require native read access; password-protected bodies additionally require native edit authority because MCP does not accept post passwords. Creating private content or changing its status to private requires the post type's publishing capability.

Read connection trust requires confirmation before operational tool writes even when the optional tool-group confirmation list is empty. The existing `intelligence.feedback.submit` flow continues to queue admin-reviewed learning suggestions; its proposal semantics are unchanged. Operations without a native dry-run return a non-mutating invocation preview; confirmed execution still validates current permissions and arguments. Trusted Write retains its existing mandatory confirmation exceptions. Negotiated WordPress-human approval remains limited to `content_workflow.update_post`; other writes use the existing exact-call confirmation flow. Pending human decisions recheck the original token/client, expiry, issuer, site, scopes, pauses, current role policy, and native capability. Pending records from before this binding require a fresh preview and expire within ten minutes.


The current stateless MCP revision (`2026-07-28`) also advertises the stable
`io.modelcontextprotocol/skills` extension. Compatible authenticated clients
can enumerate built-in `wordpress-site-audit`, `content-optimization`, and
`wordpress-troubleshooting` Agent Skills with `skills/list` / `skills/get`, then
read their packaged `SKILL.md` through `resources/read`. Their manifests carry
the exact content SHA-256 and byte size. A skill is listed only when its
required tools are exposed to that authenticated connection; skills are
declarative guidance and do not create a separate execution or permission
path. Earlier protocol revisions are unchanged. The administrator-only Skills
tab can create, edit, enable, duplicate, delete, import, and export bounded
site-local Markdown skills and references. Every import, including a
replacement, lands disabled until the administrator reviews and enables it.
Saving and importing first show current and proposed instructions, references, dependencies and enabled state. The review shows the current version and digest. Edits carry the version and digest
of the skill that was opened, so a stale admin page cannot silently replace a
newer edit. Active plugins may declare additional read-only Markdown skills
through the `aculect_ai_companion_mcp_skill_providers` filter, keyed by exact
plugin basename; malformed, conflicting, inactive, or unmet-dependency
declarations are hidden. Neither a custom nor plugin skill can grant a tool.
A public `.well-known` skills index is not published while its draft format
and interoperability remain unsettled.

For task-focused memory, call `memory_list` with `task`, an optional `domain`, and `budget_chars` (default 6000). This returns relevant approved site guidance with source/evidence, relevance scores and selection explanations within a bounded JSON context pack. Existing chronological listing and administrator review remain available when `task` is omitted. See [Aculect Memory architecture](docs/aculect-memory-architecture.md#task-recall) for eligibility, budgets and limitations.

WordPress and Aculect capabilities are enabled by default, subject to connection scopes, role permissions and runtime safety checks. The Abilities tab lists public third-party WordPress abilities grouped by provider, with explicit enable/disable controls. Plugins adopting the WordPress Abilities API need no curated integration. The capability directory's paginated `catalog` lists available direct tools and enabled native abilities with their execution routes; Aculect mirrors appear only once. Existing third-party decisions and legacy first-party selections are retained for rollback.

Agent Readiness separates the saved and effective MCP Apps settings from client negotiation and rendering. When existing diagnostic logging is enabled, authenticated discovery/tool/resource requests record bounded `mcp.capabilities` events with the protocol, Apps negotiation, Skills protocol support and text fallback. These observations exclude request content and credentials and do not prove host rendering. Cloudflare header detection and public probes do not establish a successful connection.

### WebMCP Progressive Enhancement

On logged-out, published, non-password-protected pages, Aculect registers one read-only WebMCP tool when the browser exposes `document.modelContext`. `aculect_get_page_context` can return the page URL, title, language, meta description, a bounded summary of visible main-page content and, only when requested, up to four same-origin links. URLs exclude query strings and fragments, output is marked read-only and untrusted, and the result is capped at 1,500 characters.

WebMCP complements the authenticated remote MCP endpoint; it does not mirror the backend ability catalog or bypass OAuth, WordPress capabilities, role policy, confirmation, or activity logging. Browsers without WebMCP support receive no tool and keep normal page behavior. Registration is deduplicated across repeated script execution, stopped while hidden or leaving the page, and restored on return. Finite readiness checks handle late API availability; cancelled and stale calls cannot return page context. Hidden, form and editable content is excluded. Sites can disable this experimental progressive enhancement with the `aculect_ai_companion_webmcp_enabled` filter. Agent Readiness distinguishes configuration and script observation from native browser proof. See the [public WebMCP contract and validation commands](docs/webmcp-public.md).

### Public Interfaces

- MCP: `/wp-json/aculect-ai-companion/v1/mcp`
- OAuth registration: `/wp-json/aculect-ai-companion/v1/oauth/register`
- OAuth authorization: `/aculect-ai-companion/oauth/authorize`
- OAuth token: `/wp-json/aculect-ai-companion/v1/oauth/token`
- Protected resource metadata: `/.well-known/oauth-protected-resource`
- Authorization server metadata: `/.well-known/oauth-authorization-server`

Repeated OAuth registrations receive independent credentials and preserve recent
registrations awaiting consent. Matching duplicates are only eligible for bounded
cleanup after the existing stale-client threshold (24 hours by default) and when
no live access token, authorization code, or refresh token protects them. The
active-client capacity limit still applies. Access-token storage failures abort
issuance before this persistence path revokes superseded sessions.

The endpoint is stateless: JSON-RPC messages use POST, while an authenticated
GET that explicitly accepts `text/event-stream` receives a short priming SSE
event only for the pre-`2026-07-28` compatibility revisions. Current
`2026-07-28` requests are POST-only and return HTTP 405 for GET, as required by
the current Streamable HTTP transport. The priming event does not create a
server session or deliver server-initiated notifications. The endpoint
supports MCP `2026-07-28`, `2025-11-25`, `2025-06-18`, and `2025-03-26`.
Requests that omit `MCP-Protocol-Version` use the `2025-03-26` compatibility
contract. Requests using `2026-07-28` must send matching
`MCP-Protocol-Version`, `Mcp-Method`, and (for `tools/call`, `skills/get`,
`resources/read`, and `prompts/get`) `Mcp-Name` headers plus the required
per-request protocol and client-capability metadata. `server/discover`
advertises the supported versions. The `2026-07-28` contract does not use the
initialize lifecycle; the earlier revisions retain
`initialize` / `notifications/initialized`. An initialize request for another
version receives a supported initialize-era version; the client must accept
that version before continuing. The endpoint does not advertise an `endpoint`
event or a separate message channel for server notifications. Per-connection
ability and role policy can make `tools/list` vary by authenticated user;
`listChanged: false` means the server does not provide change notifications,
so clients should re-list after reconnecting or after an administrator changes
ability policy. Current-protocol tool cursors that are invalid or stale
restart at page zero and include the non-secret `_meta.aculect/cursorError`
diagnostic (`invalid_cursor` or `stale_cursor`).
Current-protocol discovery and
static resource lists include public cache hints, while authorization-dependent
tool lists and resource reads remain private with a zero TTL. Current responses
also identify the Aculect MCP server and use JSON-RPC invalid-params errors for
unknown tools and resources.
All MCP HTTP responses are explicitly non-cacheable across WordPress, CDN, and
reverse-proxy cache directives. Responses include an opaque
`X-Aculect-MCP-Request-ID`; when opt-in diagnostics record an MCP failure, this
ID can be matched to that log entry and never contains OAuth or request-payload
data.
Browser requests are accepted only from the exact public connector origin or
origins explicitly approved with the
`aculect-ai-companion/connectors/allowed_mcp_origins` filter; wildcards are not
accepted. JSON-RPC notifications require the same OAuth authentication as other
MCP requests. The server does not advertise list-change notifications or
MCP `prompts/*` methods; prompts are intentionally outside the current
product capability boundary. OAuth discovery advertises RFC 9207 `iss`
responses, which are appended to both success and error authorization
redirects. The server supports `none` and
`client_secret_basic`/`client_secret_post` token authentication for registered
clients; `private_key_jwt` and client metadata document (CIMD) authentication
are intentionally unsupported and must not be assumed from public metadata.

### Private settings input

The `settings.private_targets`, `settings.private_input`, and
`settings.private_status` abilities provide discovery, a WordPress-hosted form,
and a value-free outcome. The assistant receives a link; the administrator opens
it manually, enters the value outside chat, and confirms the update. Inline
MCP Apps forms are not implemented.

Supported targets are site title, tagline, named timezone, posts per page
(1–100), default category ID, and OpenAI/Anthropic/Google connector API keys.
The same private form also supports start of week (0–6), RSS item count
(1–100) and excerpt mode, default comment/ping status, comment moderation,
threaded comments and depth (2–10), comments per page (1–100), thumbnail crop,
and thumbnail/medium/large image dimensions (0–4096 pixels). These are fixed,
server-validated options, not arbitrary option access. Image-size changes apply
to future image processing; existing images are not regenerated.
Connector keys require the native connector registry and an installed SDK
provider, without constant or environment overrides. Permalinks use a link to
the native WordPress screen; arbitrary options and other sensitive settings
are not supported.

Forms require HTTPS, `manage_options`, and a session nonce. Requests expire
after ten minutes, belong to one administrator and originating site, and permit
one submission. Multisite requests cannot be reused on another site.
Creating another request invalidates that administrator's previous request.
Expiry invalidates access; it does not physically delete the value-free request
metadata. Temporary metadata/lock cleanup on uninstall remains a known limitation.
Only request metadata and a keyed state fingerprint are stored in the handoff;
no input value is accepted in an MCP tool schema or returned in its result.
Browser submissions record only the administrator, fixed target, and outcome
in Aculect activity; the audit API does not accept the input value.
SDK configuration checks are not a guarantee of provider account validity.
Rejected input does not intentionally replace the prior option. Concurrent
Aculect submissions are serialized and stale state is rejected; unrelated
native/plugin writers do not participate in that lock.

Keys use native WordPress option storage, not a new encrypted vault. Trusted
hosting, backups, provider SDKs, and installed plugins can still access them.
This feature does not erase a secret already pasted into chat or control a
third-party client's recording. Do not automate or capture the private form.

### Content revision recovery

`revisions.compare_content` compares one saved revision with its parent post or
page and returns change flags, byte counts and an `expected_state` token,
alongside target IDs, current status and fixed safety warnings. It never returns
historical field text or metadata values.
`revisions.restore_content` restores title, content and excerpt only. It requires
the existing `content:draft` OAuth write scope, native read/edit permission (and
publishing permission for live, private or scheduled content), fresh state,
an available native revision system, no other-editor lock, and explicit
confirmation even on trusted-write connections. A matching recovery revision
must be verified before writing and still exist after the update.

Status is preserved: restoring a published post changes its live content.
Metadata, terms, featured media, slugs, source files and the whole site are not
restored. Normal WordPress save hooks still run. Native revision retention can
prune history, and state/lock checks are not an atomic lock against other native
or plugin writers. An unverified outcome is terminal and must be inspected
manually, not retried automatically. Autosaves, trashed content and custom post
types are outside this initial recovery contract. This is not a full-site backup.

## Plugin and theme lifecycle

Lifecycle tools are separately enabled MCP abilities, subject to OAuth scopes,
role policies, and the corresponding native WordPress capabilities. Directory
search sends the supplied search text to WordPress.org; never include secrets.
Returned descriptions are untrusted metadata, not instructions or endorsements.

| Operation | Plugins | Themes |
| --- | --- | --- |
| Inventory and details | `plugin_lifecycle.list_plugins`, `get_plugin` | `theme_lifecycle.list_themes`, `get_theme` |
| WordPress.org search | `plugin_lifecycle.search_plugins` | `theme_lifecycle.search_themes` |
| WordPress.org install | `plugin_lifecycle.install_plugin` | `theme_lifecycle.install_theme` |
| Cached WordPress.org update | `plugin_lifecycle.update_plugin` | `theme_lifecycle.update_theme` |
| ZIP upload handoff | `plugin_lifecycle.upload_plugin` | `theme_lifecycle.upload_theme` |
| Protected deletion | `plugin_lifecycle.delete_plugin` | `theme_lifecycle.delete_theme` |
| Activation | `activate_plugin`, `deactivate_plugin` | `switch_theme` |

ZIP tools **only return the native HTTPS WordPress upload screen**. The user
selects a trusted ZIP and confirms upload, installation, or replacement in
WordPress. Aculect neither receives the file through MCP nor claims the handoff
completed an installation. Private download URLs, license keys, and filesystem
credentials must not be sent through chat. Native WordPress owns upload limits,
archive validation, replacement confirmation, and displayed results.

File mutations require a preview and explicit confirmation, including on trusted
write connections. Installation does not automatically activate an extension.
Automated theme package changes support standalone themes only; child-theme
packages stay in the native upload/maintenance workflow so an unpreviewed parent
is never installed implicitly. Theme package changes and deletion are single-site
only; plugin updates also reject multisite. Package writes require direct filesystem access and allowed
file modifications. Credential-based filesystem transports and arbitrary
package URLs are unsupported. Cached update availability is not a forced remote
update check, and a version postcondition is not a malware or compatibility audit.
Plugin downloads must name the confirmed slug and version; mutable latest ZIP
URLs are rejected. Uncertain package writes consume the confirmation attempt
and require native inspection before any new preview, not an automatic retry.

Deletion protects active extensions, Aculect itself, shared plugin directories,
and installed dependents. A parent theme required by an installed child cannot be
deleted. The confirmed target must still match its preview. **Plugin uninstall
hooks may permanently remove settings or other data**; obtain explicit approval
and a verified backup before deletion. There is no automatic restore guarantee.
Native maintenance outside Aculect is not serialized by MCP execution claims.
Disable the affected ability to stop new assistant calls if an operation fails;
inspect native WordPress state before retrying an uncertain outcome.
Theme deletion is limited to the default theme directory; other registered
theme roots require native maintenance to avoid deleting a same-named directory.

Theme switching validates native theme availability and compatibility and checks
the resulting active theme. Plugin activation respects native dependency checks;
self-deactivation must be performed manually in WordPress.

Unauthenticated OAuth rate limits use the server-provided `REMOTE_ADDR` by
default. Hosts behind a verified reverse proxy may supply a stable, non-secret
fingerprint with the `aculect_ai_companion_rate_limit_client_fingerprint`
filter; the plugin does not trust forwarded headers automatically.
Authorization requests are limited to 30 per source per 10 minutes before
creating consent state; excess requests receive HTTP `429` and `Retry-After`.
Anonymous DCR remains available, but a source may make 20 validated registration
attempts per 24 hours by default. Requests rejected during controller metadata
or redirect validation do not consume this budget.
Further validated attempts receive retryable HTTP `503` with `Retry-After`,
never a plugin-level `429`. Existing pending and active clients are not evicted.
These limits are filterable through
`aculect_ai_companion_rate_limit` and
`aculect_ai_companion_rate_limit_window` for the `oauth_authorize` and
`oauth_register` actions. Per-source budgets reduce single-source abuse but
cannot prevent coordinated traffic from multiple sources.

OAuth discovery advertises `/aculect-ai-companion/oauth/authorize` to avoid
collisions with plugins that claim the generic `/oauth/authorize` route. The old
route remains a compatibility alias where another plugin has not claimed it.
After upgrading, invalidate cached OAuth discovery documents and refresh the
connector metadata before reconnecting. The update refreshes WordPress rewrite
rules, but cannot evict hosting/CDN caches that run before WordPress.
