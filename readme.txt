=== Aculect AI Companion ===
Contributors: mehul0810
Tags: ai, mcp, chatgpt, claude, content
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 0.9.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Use ChatGPT, Claude, Grok, and other MCP-compatible AI apps to manage WordPress content, internal linking, media, comments, and site workflows.

== Description ==

Aculect AI Companion is a secure MCP connector for WordPress. It lets approved AI apps such as ChatGPT, Claude, Grok, and other compatible clients work with your WordPress content, media, comments, and site information through permission-aware workflows.

Instead of switching between WordPress admin screens, you can ask your AI assistant in plain English to draft a post, update a page, review comments, upload media, inspect safe site details, or prepare long-form content using WordPress blocks.

WordPress remains the source of truth. Aculect AI Companion checks the connected WordPress user's permissions before every action, lets administrators choose which optional abilities are available, keeps safe baseline read/discovery abilities default-active, and keeps risky write actions behind configurable controls.

= What is MCP for WordPress? =

MCP stands for Model Context Protocol. In Aculect AI Companion, MCP gives supported AI assistants a structured, permission-controlled way to request WordPress actions. The assistant does not receive direct database access. It can only use the enabled tools exposed by WordPress and approved by an administrator.

= Why use Aculect AI Companion? =

* Connect WordPress to ChatGPT, Claude, Grok, and other MCP-compatible AI apps
* Offer one bounded, read-only WebMCP page-context tool on public pages in compatible browsers without exposing backend management abilities
* Create, update, and organize WordPress content through controlled AI workflows
* Audit internal linking, review link opportunities, and apply approved suggestions through MCP
* Work with posts, pages, custom post types, categories, tags, comments, and media
* Preview and confirm edits to supported existing navigation links and submenus in classic, hybrid, and block themes
* Use block-aware content workflows instead of raw custom HTML
* Inspect Site Editor and admin menu surfaces before planning theme or settings work
* Review AI activity with sanitized audit logs
* Control access globally, by connection, by role, and by WordPress user permissions
* Use diagnostics to verify OAuth, MCP, endpoint, and environment readiness

Setup is designed to be simple:

1. Copy your connection URL from AI Companion > Connect.
2. Choose ChatGPT, Claude, Grok, or another AI app for the right setup guide.
3. Paste the URL when prompted by your AI app.
4. Approve the connection on the screen that appears.

After approval, Aculect AI Companion checks the connected WordPress user's permissions before every action. You can also choose which optional abilities each assistant can use and disconnect assistants at any time.

= Provider-specific setup notes =

* ChatGPT custom apps use an approved snapshot of MCP tools. After an Aculect ability or schema change, refresh the app actions in ChatGPT workspace settings; Business apps may need to be recreated and republished.
* Claude API integrations should use the `mcp-client-2025-11-20` beta header and reference Aculect from exactly one `mcp_toolset`. Use tool allowlisting and `defer_loading` to reduce initial context. Anthropic documents that the MCP connector is not eligible for Zero Data Retention.
* Cursor remote MCP setup uses the connection URL with the `url` key. When fixed OAuth registration is required, use `https://www.cursor.com/agents/mcp/oauth/callback` for web and Cursor Agents or `http://localhost:8787/callback` for the desktop app. Toggle the MCP server off and on after ability changes to refresh tool metadata.

= Features =

* Create, edit, and publish posts, pages, and supported custom post types
* Plan and draft long-form block content for WordPress
* Audit internal linking, prepare reviewable link suggestions, and apply approved links through MCP
* Manage categories, tags, custom taxonomies, and content groups
* Moderate, reply to, and bulk-manage comments
* Upload, list, update, attach, detach, and safely rename media
* View safe site settings, active plugins, active themes, and diagnostics
* Edit supported existing navigation items after review; item editing does not create menus or items, or support dynamic, custom, or inline template navigation
* Connect, pause, review, and disconnect AI assistants
* Control which MCP abilities each assistant can use
* Offer opt-in MCP Apps cards and review handoffs in compatible clients while keeping complete text responses for other clients
* Provide authenticated MCP Skills and administrator-managed, site-local custom Skills without granting new permissions

= MCP Apps and Skills in 0.9.0 =

MCP Apps presentation is opt-in for each site and depends on support from the connected AI client. The Site Information card remains read-only. Post-update results can link to WordPress's authenticated revision review; they do not silently undo an edit. Image upload opens a WordPress-authenticated page and saves directly to that site's Media Library, not through the assistant or an Aculect relay. A later content action still needs its own permission check. Clients without MCP Apps support continue to receive the normal text result.

Pattern, media, and content pickers send a selected reference to the assistant without applying a layout or inserting media. Negotiated post updates can request an exact-operation decision in WordPress. Approval records that decision; the assistant must resubmit the same request before the update can execute.

Authenticated MCP Skills are guidance for compatible MCP clients, not executable tools or permission grants. Administrators can manage bounded custom Skills on their own WordPress site. Imported Skills, including replacements, stay disabled until an administrator reviews and enables them. No public Agent Skills Index is published in this version.

= Supported AI Tools =

Aculect AI Companion keeps the primary setup surface focused on:

* ChatGPT custom apps. Developer Mode availability depends on your plan and workspace settings.
* Claude custom connectors through Customize > Connectors.
* Grok custom MCP connectors through https://grok.com/connectors. Grok must be able to reach your WordPress MCP endpoint over public HTTPS.
* Cursor remote MCP servers.
* Standards-compatible remote MCP clients.

Your AI tool must be able to reach your WordPress site over HTTPS to complete OAuth approval and send MCP requests.

= Supported Abilities =

Admins can enable or disable optional abilities from AI Companion > Abilities after the first assistant connection is active. Baseline read/discovery abilities for core MCP guidance remain default-active and are not individually disableable, but WordPress capabilities, OAuth scopes, connection access, and execution-time policy checks still apply.

Long-form content workflows:

* Prepare a post outline, section plan, taxonomy recommendations, media recommendations, and SEO recommendations
* Create a draft from validated serialized WordPress block content
* Update an existing post with block-safe content workflows
* Update Rank Math SEO title, description, and focus keywords when Rank Math is active
* Inspect recent Rank Math 404 Monitor entries and prepare safe Rank Math redirects when those modules are active

Content:

* List readable content types, including custom post types
* List posts, pages, and custom content items with pagination
* Read one content item by ID
* Create a post, page, or custom content item with optional featured image, author, and taxonomy assignments
* Update title, content, excerpt, slug, status, featured image, author, or taxonomy assignments for an existing item
* Update SEO title, SEO description, and focus keywords for supported SEO plugins

Internal linking with MCP:

* Audit supported content for internal-link gaps and discover relevant on-site content
* Map potential linking opportunities and prepare reviewable suggestions
* Review individual suggestions before applying them to supported content
* Apply approved suggestions only when the connected user's WordPress permissions and configured MCP policy allow the change

Aculect AI Companion keeps internal linking in the MCP content workflow instead of a separate Internal Links admin tab. It does not add links automatically when the plugin is activated or when an AI assistant connects.

Redirects and 404 workflows:

* List bounded Rank Math redirection rules when Rank Math Redirections is active
* Validate proposed Rank Math redirects before saving them
* Create one or more Rank Math redirects with per-item results and dry-run support
* Review recent Rank Math 404 Monitor entries with query strings redacted

Content groups:

* List available categories, tags, and custom content groups
* List terms for a supported taxonomy with pagination
* Create a category, tag, or custom content group
* Update a category, tag, or custom content group
* Assign or clear existing categories, tags, or custom taxonomy terms on a content item
* Assign or clear an image for supported taxonomy terms

Comments:

* List comments for review with pagination
* Read one comment by ID
* Reply to a comment as the connected WordPress user
* Moderate comment content or status
* Bulk moderate multiple comments

Media:

* List media library attachments with pagination
* Read, update, trash, and safely rename media items
* Upload media from a public URL with server-side request checks
* Attach media to posts or detach media from posts

Site information:

* View safe, non-secret site settings
* View WordPress version, PHP version, active theme, and basic site metadata
* List installed plugins and active state for users who can manage plugins
* List installed themes and active state for users who can manage themes

WordPress abilities:

* Discover supported public WordPress abilities registered by WordPress and plugins
* Inspect one supported public WordPress ability
* Run a supported public WordPress ability using the connected user's permissions

== Third Party Services ==

Aculect AI Companion does not send site data to an external service on activation, page load, cron, or without a site administrator connecting an AI assistant.

When a site administrator copies the connection URL into an external AI assistant and approves the connection screen in WordPress, that assistant can request the enabled abilities. Depending on the enabled abilities and the connected WordPress user's permissions, requested data may include post titles, post content, excerpts, slugs, statuses, authors, dates, permalinks, category and tag names, media metadata, comments, and safe site settings such as site name, description, URLs, locale, timezone, date format, time format, permalink structure, and active theme name.

The external service that receives this data is the AI assistant selected and configured by the administrator. Aculect AI Companion's built-in setup UI includes links for:

* ChatGPT by OpenAI: https://chatgpt.com/, terms at https://openai.com/policies/terms-of-use/, and privacy policy at https://openai.com/policies/row-privacy-policy/
* Claude by Anthropic: https://claude.ai/, terms at https://www.anthropic.com/legal/consumer-terms, and privacy policy at https://www.anthropic.com/legal/privacy
* Cursor by Anysphere: https://cursor.com/, terms at https://cursor.com/terms-of-service, and privacy policy at https://cursor.com/privacy
* Gemini by Google: https://gemini.google.com/, terms at https://policies.google.com/terms, and privacy policy at https://policies.google.com/privacy
* Grok by xAI: https://grok.com/, terms at https://x.ai/legal/terms-of-service, and privacy policy at https://x.ai/legal/privacy-policy

Administrators should review the terms and privacy policy for the AI assistant they connect. Aculect AI Companion controls the WordPress-side approval and permissions checks; it does not control how a connected external assistant processes data after the administrator authorizes access.

== Installation ==

1. Upload the `aculect-ai-companion` folder to the `/wp-content/plugins/` directory, or install the plugin ZIP from WordPress.
2. Activate Aculect AI Companion from the Plugins screen.
3. For stronger production hardening, define `ACULECT_AI_COMPANION_ENCRYPTION_KEY` in `wp-config.php` with a unique random value of at least 32 characters. If the constant is not defined, Aculect AI Companion generates a database-managed encryption key automatically.
4. Open AI Companion > Connect.
5. Copy your connection URL.
6. Choose ChatGPT, Claude, Grok, or another AI app for the right setup guide.
7. Paste the URL when prompted by your AI app.
8. Approve the connection on the screen that appears.

== Frequently Asked Questions ==

= Does Aculect AI Companion send my data automatically? =

No. Aculect AI Companion does not send site data on activation or admin page load. Data is only available to an AI assistant after an administrator connects that assistant and approves access in WordPress.

= What is Aculect AI Companion used for? =

Aculect AI Companion is used to connect WordPress with AI assistants through MCP. Site owners can use it to draft and update content, manage comments, upload media, review safe site information, and run controlled WordPress workflows from tools such as ChatGPT, Claude, Codex, Cursor, Gemini, Grok, and OpenAI-compatible MCP clients.

= Does Aculect AI Companion give AI assistants direct database access? =

No. Aculect AI Companion exposes structured MCP tools through WordPress. Connected assistants can only request enabled abilities, and WordPress permissions are checked when each tool runs.

= Can ChatGPT or Claude create WordPress posts with Aculect AI Companion? =

Yes. After an administrator connects and approves the assistant, ChatGPT, Claude, Codex, Cursor, Gemini, Grok, or another supported MCP client can create WordPress drafts or update content when the required abilities and WordPress permissions are available.

= Can Aculect AI Companion help with long-form WordPress content? =

Yes. Aculect AI Companion includes guided content workflows for planning long-form posts, validating block content, creating drafts, updating existing content, and applying supported SEO metadata.

= Can Aculect AI Companion help with internal linking? =

Yes. When the appropriate MCP abilities are enabled, a connected AI assistant can audit supported content, find relevant on-site pages and posts, prepare reviewable internal-link suggestions, and apply approved suggestions. The workflow stays permission-aware and policy-controlled; Aculect AI Companion does not insert links automatically just because an assistant is connected.

= Does Aculect AI Companion support Rank Math SEO? =

Yes. Aculect AI Companion can update supported Rank Math SEO fields, including SEO title, meta description, and focus keywords, when Rank Math is active and the connected user has permission to edit the content.

= Does Aculect AI Companion support Rank Math redirects? =

Yes. When Rank Math and the relevant Rank Math modules are active, Aculect AI Companion can list redirects, validate proposed redirects, create redirects with dry-run support, and inspect recent 404 Monitor entries for users with the required permissions.

= Can I disconnect access? =

Yes. Open AI Companion > Connections and disconnect one AI assistant or all active AI assistants.

= Can I control what my AI assistant can do? =

Yes. After a connection exists, open AI Companion > Abilities and enable or disable optional abilities. Baseline read/discovery abilities used for core MCP guidance stay default-active so assistants can understand available workflows and blockers. WordPress permissions are still checked every time your AI assistant asks Aculect AI Companion to do something.

= Why do diagnostics recommend ACULECT_AI_COMPANION_ENCRYPTION_KEY? =

Aculect AI Companion encrypts OAuth signing key material at rest. It does not use WordPress `AUTH_KEY` or other salts for this. If `ACULECT_AI_COMPANION_ENCRYPTION_KEY` is not defined, the plugin generates a random database-managed key so OAuth setup can continue securely. Define a unique `ACULECT_AI_COMPANION_ENCRYPTION_KEY` constant in `wp-config.php` for stronger protection because the key then lives outside the database. If the active key changes later, connected assistants must reconnect through the normal approval flow.

= Can I review what connected AI assistants changed? =

Yes. Open AI Companion > Activity to review MCP actions requested by connected AI assistants. The activity log stores the assistant, connected WordPress user, action, target, status, and sanitized metadata without storing large content payloads.

= Does Aculect AI Companion require an account with a third-party service? =

Aculect AI Companion does not require a separate product account. To use it with an external AI assistant, you may need an account with that external service.

= Can I try Aculect AI Companion in the WordPress.org preview? =

Yes. The WordPress.org preview opens a temporary WordPress Playground site with Aculect AI Companion active and takes you to the plugin settings screen. The preview is useful for reviewing the setup flow, supported abilities, diagnostics, and activity screens. For a full ChatGPT, Claude, or Grok connection test, use your own HTTPS WordPress site because external AI assistants must be able to reach the WordPress site during OAuth and MCP requests.

= I use Cloudflare. Can Bot Fight Mode block the connection? =

Yes. Cloudflare Bot Fight Mode can block automated MCP requests from an AI assistant before they reach WordPress. If setup or later tool calls fail, check Aculect connection diagnostics and your Cloudflare security events. Ask the site owner to review edge rules for the connection hostname before changing any protections.

= I use Cloudflare. Can Flexible SSL prevent the connection from working? =

Yes. If your DNS record is proxied through Cloudflare and SSL/TLS mode is set to Flexible, the AI assistant connection may fail. Use an end-to-end HTTPS mode such as Full or Full (strict) with a valid origin certificate for the hostname used by your connection URL.

= Are custom post types and custom taxonomies supported? =

Yes. Aculect AI Companion can work with supported custom post types and custom taxonomies when they are visible through WordPress and the connected user has the required permissions.

= Where do I report security bugs found in this plugin? =

Please report security bugs found in the source code of the Aculect AI Companion plugin through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/vdp/cbfe33ed-4024-49b5-a693-c93757d1fe22). The Patchstack team will assist you with verification, CVE assignment, and notify the developers of this plugin.

== Screenshots ==

1. Overview tab showing the 0.7.0 AI Companion experience.
2. Connect tab with a copyable connection link, app chooser, and provider setup guide.
3. Connections tab for reviewing connected AI assistants, read/write access, pause controls, and disconnect actions.
4. Abilities tab for controlling global MCP abilities, role policies, and confirmation gates.
5. Activity tab showing sanitized MCP activity across writes, reads, workflows, blocked calls, and batch jobs.
6. Learning tab for reviewing assistant feedback and durable Aculect Intelligence suggestions.
7. Diagnostics tab for checking endpoint, OAuth, MCP, and environment readiness.
8. Changelog tab with the current 0.9.0 release notes.

== Development ==

The production package ships built assets and Composer dependencies. Development manifests such as `composer.json`, `composer.lock`, and `package.json` are intentionally excluded from release ZIP files. Generated files under `build/` are not committed to the source repository; release automation generates them before packaging.

For source code, build tooling, and exact dependency manifests, use the public GitHub repository:

https://github.com/mehul0810/aculect-ai-companion

Contributing guidelines:

https://github.com/mehul0810/aculect-ai-companion/blob/main/CONTRIBUTING.md

Security policy:

https://github.com/mehul0810/aculect-ai-companion/security/policy

From the repository checkout, use the Node.js version in `.nvmrc` and rebuild assets with:

`npm ci`
`npm run build`

Composer dependencies for production releases are installed with:

`composer install --no-dev --prefer-dist --optimize-autoloader`

== Changelog ==

= 0.9.0 =

* Restored discovery of existing WordPress 7.2 Core site and environment abilities while preserving WordPress permission checks and keeping new Core abilities off by default.
* Preserved existing navigation spacer markup when WordPress 7.2 changes only the order of its HTML attributes.
* Added confirmed editing of existing navigation links and submenus across classic, hybrid and block theme sources, with state checks and recovery revisions for block edits. Dynamic/custom navigation, inline template navigation and menu/item creation remain unsupported by the item tools.
* Made native zero-order classic menu items readable and required an explicitly previewed positive position before editing, without automatic repositioning after an uncertain write.
* Added opt-in MCP Apps resources and a Site Information card for compatible clients, with the existing text response preserved for other clients.
* Added authenticated MCP Skills discovery with three packaged core guides and site-local custom Skills managed in WordPress. Imported Skills remain disabled until reviewed and enabled.
* Added post-update revision review, layout and pattern selection, and selection-only media and content reference pickers for supported MCP Apps, with text results preserved for other clients.
* Added an exact-post-update approval handoff authenticated by the current WordPress user, plus a direct WordPress Media Library image-upload handoff.
* Added read-only Agent Readiness diagnostics for plugin and site discovery surfaces.
* Added a read-only Site Audit App with severity, evidence, recommended next steps, and a complete text fallback.
* Completed public WebMCP lifecycle handling and delivery diagnostics, with bounded readiness checks, cancellation protection and editable-content exclusion.
* Clarified Cloudflare connection guidance without claiming that edge challenges can be bypassed.
* Added a review of current and proposed custom Skill content, references, dependencies, version and digest before saving or importing.
* Separated enabled MCP features, observed request negotiation, public WebMCP delivery, and unverified host rendering in diagnostics.
* Kept Cloudflare compatibility unverified until connection testing is completed on the intended hostname.
* Prevented pending or contradictory post-update results from displaying completion details or completed-action links.
* Included versioned MCP Apps assets, including both reference pickers, and packaged core Skills in production-package verification.

= 0.8.3 =

* OAuth consent now shows the client-provided name, selected return URL, client ID, and identity-verification status before approval.
* Prevented self-reported client names and stored provider attribution from being presented as verified provider identity on OAuth consent.
* Added regression coverage for existing spoofed registrations, mixed and deceptive callback forms, documented provider callbacks, and generic OAuth clients.

= 0.8.2 =

* Hardened OAuth client redirects with WordPress safe-redirect validation while preserving registered HTTPS and loopback callbacks.
* Added a second redirect boundary that rejects a final OAuth response when its host differs from the validated client callback.
* Added regression coverage for registered-host enforcement and malformed callback handling.
* Updated the bundled phpseclib runtime dependency to the patched 3.0.57 release.

= 0.8.1 =

* Fixed PHP 8.5 deprecations in MCP schema traversal so protocol responses remain valid JSON.
* Added no-store and no-cache headers to every OAuth token response, including rejected requests.
* Added support for assigning existing taxonomy terms by exact slug as well as term ID; terms are never created implicitly.
* Updated bundled development dependencies to patched adm-zip and SVGO releases.

= 0.8.0 =

* Isolated browser OAuth authorization at a plugin-owned route to avoid conflicts with other OAuth providers; retained the legacy route for compatibility.
* Added guarded editor record and classic-menu deletion with explicit confirmation, while refusing user deletion and sensitive user information retrieval.
* Added bounded Tools inspection and native handoffs, safe core settings, content recovery, navigation location management, and guarded media trash handling.
* Fixed the REST OAuth authorization entry to send already logged-in browsers directly to consent while preserving login, permission and consent checks.
* Added confirmed existing classic-menu item updates and registered scalar custom-field editing with permission, schema and stale-state checks.
* Added bounded public rendered-page inspection, targeted native cache and soft rewrite maintenance, and read-only WordPress.org file checksum comparisons.
* Added MCP 2026-07-28 transport support, authenticated server discovery, strict request metadata, version-aware schemas and results, and continued 2025-06-18 compatibility.
* Unified capability discovery with a paginated catalog, default-enabled WordPress and Aculect capabilities, and a third-party-only Abilities screen with explicit administrator choices and preserved runtime permissions.
* Hardened OAuth registrations with issuer-bound web, native, and legacy DCR profiles, RFC 9207 redirects, bounded resumable backfill, and no-network CIMD handling.
* Made confirmed and idempotent MCP writes transactionally replay-safe across overlapping workers. Execution aliases, request payloads, tools, and identities are stored as bounded hashes; raw tokens, arguments, and identity fields are never persisted. Successful replay results are retained in bounded JSON.
* Added compatibility for the native Abilities lifecycle and client schema preparation, editor integration, and Connect keyboard behavior on WordPress 7.1.
* Improved MCP/OAuth connection diagnostics with exact metadata validation, safe challenge reporting, and request correlation without exposing tokens or request payloads.
* Fixed Connect app picker arrow, Home, and End navigation, including unavailable-provider fallback and disabled-option focus handling.
* Added a first-class taxonomy assignment ability so AI clients can discoverably assign or clear existing categories, tags, and custom taxonomy terms on content items.
* Added site-owned Aculect Memory with versioned records, history, and opt-in client-driven synchronization. Imported proposals remain private and pending review; this does not synchronize provider-owned personal memory stores.
* Improved memory review with namespace and version checks, bounded database queries, and visible migration recovery. Failed learning approvals roll back their memory and history changes together.
* Hardened WebMCP page-context extraction with bounded traversal and output, hidden/form-content exclusion, and sanitized links.
* Kept intelligence groups as navigation and guidance while preserving OAuth scopes, WordPress capabilities, and explicit approval requirements for ability execution.
* Added scoped MySQL 8 and MariaDB 10.11 OAuth/claims proofs, stricter production-package validation, a development-advisory inventory, and a clean production dependency audit.
* Hardened MCP responses against WordPress, CDN, and reverse-proxy caching while preserving safe CORS exposure for protocol and correlation headers.

= 0.7.2 =

* Added current setup guidance for Grok, Cursor, and other MCP-compatible AI apps, including optional client-side tool-selection guidance that does not change server authorization.
* Improved OAuth dynamic client registration, redirect validation, bounded stale-client recovery, and low-overhead storage maintenance.
* Redesigned diagnostics with clearer health summaries, safe evidence, recovery guidance, and public-safe OAuth capacity status.
* Hardened production package verification so generated smoke artifacts are excluded from release ZIPs.

= 0.7.1 =

* Simplified the Connect workspace around one copyable connection link, a lean AI app chooser, and current ChatGPT and Claude setup guidance.
* Improved incident approval authorization and clarified rejected refresh-token activity.
* Removed non-functional controls from pending request views.
* Added production-package checks that require Composer autoloading and the OAuth2 server runtime interfaces.

= 0.7.0 =

* Added WordPress core management discovery for supported site, user, role, capability, revision, autosave, and REST schema surfaces.
* Added MCP internal-linking workflows for auditing content, finding opportunities, reviewing suggestions, applying approved links, and surfacing editor suggestions.
* Improved deterministic MCP discovery, verified connection state, and post-save content-index refresh reliability.
* Fixed content-index refresh scheduling so post-save term and metadata changes settle before indexing.
* Fixed Connect completion state so it reflects a verified active session rather than local setup signals.
* Fixed local sample history so it stays distinct from real connection state.
* Fixed plugin lifecycle safety metadata to accurately report supported activation and deactivation operations.
* Fixed incident reporting so authorized `plugin_incident_list` calls remain read-only while `plugin_incident_report` uses the standard confirmation and replay-safe storage flow.
* Added a production release guard that blocks deployment unless the exact release tag is already on main and the versions match.
* Updated prerelease packaging so a published draft prerelease triggers its build, package verification, Plugin Check, and artifact upload.

= 0.6.1 =

* Fixed the Learning tab so Learning Suggestions, Memory Records, and Incident Reports are separated into clear review surfaces without a large blank layout gap.
* Added Rank Math redirect and recent 404 workflow abilities for listing redirects, validating redirect proposals, creating redirects with dry-run support, and reviewing recent 404 Monitor entries.
* Improved MCP connection discovery and ability hydration reliability with deterministic registry fingerprints, cache refresh handling, and connector diagnostics.
* Added a release-candidate visual and workflow regression gate with browser smoke coverage for critical admin tabs and Learning surface separation.
* Added optional authenticated MCP `tools/list` release smoke coverage with bounded, public-safe summary artifacts.
* Added field-level diff output to dry-run write responses so reviewers can inspect intended changes before applying supported writes.

= 0.6.0 =

* Added a provider registry with setup guidance for ChatGPT, Claude, Codex, Cursor, Gemini, generic MCP clients, and OpenAI-compatible integrations.
* Added public Dynamic Client Registration auth profiles for better compatibility with clients that do not use client secrets.
* Added canonical MCP `search` and `fetch` tools for citation-friendly WordPress content retrieval.
* Added workflow guide discovery so assistants can choose repeatable content, SEO, site audit, and troubleshooting workflows before calling write tools.
* Added `workflow_route_request` so assistants can classify ambiguous content, SEO, site, internal-link, and capability-discovery requests before choosing tools.
* Added bounded workflow session tools so long-running content and site workflows can preserve compact progress without relying on ChatGPT, Claude, or Codex saved memory.
* Added bounded workflow loop tools so assistants can store guidance once and resume item-by-item or in small batches for thin-page cleanup and other collection workflows.
* Added MCP `resources/list` and `resources/read` support for compact capability, site, content, brand, workflow guide, and approved memory context.
* Added a site audit workflow for safe site-management readiness checks.
* Added WordPress Abilities API diagnostics and read-only Aculect Intelligence registrations.
* Added Site Editor and Admin Menu intelligence so assistants can inspect Appearance > Editor surfaces, admin navigation, and registered settings metadata without file-level changes or raw option access.
* Added MCP activity learning inspection so repeated disabled-tool, scope, block-validation, and unknown-tool failures can become admin-reviewed learning suggestions.
* Added MCP metadata fingerprint diagnostics to help detect stale connector tool metadata.
* Added intelligence index diagnostics for freshness, refresh jobs, and search readiness.
* Added atomic block validation for direct content create and update tools so invalid block markup and Custom HTML blocks are rejected earlier.
* Added a `plugin_incident_report` tool that stores local sanitized incident reports and prepares public GitHub issue drafts when the plugin or MCP workflow fails.
* Improved MCP input schemas and descriptors for stricter ChatGPT, Claude, Codex, Cursor, Gemini, and generic client compatibility.
* Improved workflow and read-only intelligence availability so first-party workflow/help tools remain available without separate admin ability toggles when OAuth scope allows them.
* Improved content workflows so assistants infer article, page, landing page, service page, product page, case study, or visual layout mode from the brief and return matching block and pattern plans.
* Improved content index search with an optional word-count threshold for thin-page discovery.
* Improved the Connections tab with effective ability counts, policy-aware ability details, and clearer read/write access copy for trusted AI sessions.
* Improved trusted write handling so admin-trusted connections skip the custom MCP confirmation-token retry after OAuth scope, role policy, pause-state, and WordPress capability checks pass.
* Improved role ability settings by keeping role-specific policy controls behind the Advanced opt-in.
* Improved OAuth and connector diagnostics for authorization methods, provider matching, and tool availability blockers.
* Added layout-aware validation warnings when visual page requests produce paragraph-only block markup.
* Fixed MCP scheduled post validation so future status rejects missing or past dates before WordPress can normalize the post to published.
* Fixed duplicate active connection rows by revoking older refreshable sessions when the same assistant provider reconnects for the same WordPress user and resource.

= 0.5.3 =

* Improved MCP workflow discovery so content and SEO workflows are derived from the enabled atomic abilities instead of requiring separate workflow toggles.
* Improved read-only intelligence discovery so site, content, developer, brand, and capability context tools are available by default when OAuth read access allows them.
* Added an MCP capability help directory so assistants can discover available abilities, workflows, intelligence surfaces, blockers, prompts, and suggested next actions.
* Hardened durable intelligence memory writes so direct memory saves require review controls and normal learning suggestions use feedback submission.

= 0.5.2 =

* Fixed MCP content scheduling so future post status and date metadata persist correctly.
* Fixed missing or roleless MCP users so they resolve to a safe read-only ability policy.
* Fixed MCP tool availability so OAuth scope blockers are reported before exposing tools unavailable to the connected client.
* Added Cloudflare compatibility diagnostics for Bot Fight Mode and Flexible SSL/TLS connector issues.
* Updated GitHub Actions for the Node 24 runtime.
* Resolved an npm development dependency security alert.
* Added an OAuth connector smoke gate for dynamic client registration and authorization redirects.
* Bounded MCP PHPStan analysis into focused groups so release-readiness static analysis remains reliable.

= 0.5.1 =

* Improved OAuth secret storage so sites without `ACULECT_AI_COMPANION_ENCRYPTION_KEY` automatically use a generated database-managed encryption key instead of blocking assistant authorization.
* Updated diagnostics to warn, not fail, when OAuth secrets are encrypted with the database-managed fallback key.
* Kept `ACULECT_AI_COMPANION_ENCRYPTION_KEY` as the strongest production option for storing the encryption key outside the database.

= 0.5.0 =

* Refreshed the AI Companion admin experience with clearer navigation, connection guidance, diagnostics, activity, and changelog surfaces.
* Added AI Activity logging.
* Added role-specific MCP ability policy controls and per-user access pause controls.
* Added per-connection write permission controls for trusted assistants.
* Added Intelligence Layer.
* Added block and pattern knowledge so assistants can understand available WordPress blocks and patterns without relying on custom HTML blocks.
* Added settings import, export, and reset actions for safer configuration transfer and recovery.
* Added an authenticated MCP tool manifest export for diagnosing client-specific tool discovery differences.
* Added guided MCP content workflow tools for long-form post planning, draft creation, section-based post updates, and Rank Math SEO updates.
* Added reviewed learning suggestions so assistants can report improvement opportunities for admin review.
* Reduced unnecessary admin payload work for tab-specific data.
* Refined Connections and Abilities list views with assigned-abilities modals, access-level controls, and desktop-friendly DataViews layouts.
* Polished settings header spacing, tab navigation, Advanced layout, admin notices, loading states, and connector branding.
* Hardened OAuth storage maintenance so repeated dynamic client registration is bounded without blocking valid connector retries.
* Polished the connection access modal logo and form spacing.
* Updated workflow tool availability so workflows only appear when the required underlying global abilities, role policy, and OAuth scopes allow them.
* Added provider compatibility guards for MCP tool descriptors and schemas.
* Expanded cleanup coverage for full uninstall data removal.
* Expanded unit coverage for workflow tools, content intelligence indexing, activity logging, OAuth error handling, tool safety, and cleanup.

= 0.4.0 =

* Added featured image, author, taxonomy, and supported SEO metadata controls to content workflows.
* Added taxonomy term image assignment for supported content groups.
* Expanded media workflows with media read, update, trash, attachment relationship, and safe physical filename rename actions.
* Expanded comment workflows with richer filters and bulk moderation.
* Added safe site health summaries and broader site management visibility.
* Added dry-run previews and confirmation gates for higher-risk write actions.
* Added role-based MCP connection entry points for non-admin users.
* Added policy-controlled bridging for public WordPress Abilities registered by WordPress and other plugins.
* Added Codex connector setup guidance.
* Improved MCP list payloads with compact defaults and sparse field controls for lower-volume responses.
* Modularized MCP tool definitions, schemas, scopes, read-only hints, and handlers to reduce drift as more tools are added.
* Expanded test and CI coverage for MCP tools, permissions, safety controls, media workflows, and release packaging.

= 0.3.0 =

* Added an AI Activity tab for reviewing write actions requested by connected AI assistants.
* Added a Connections control to temporarily pause or resume AI access without disconnecting assistants.
* Added connection diagnostics that check endpoint, OAuth, and MCP readiness from the settings screen.
* Refreshed the settings screen header with Aculect branding and clearer AI agent connection messaging.
* Added WordPress.org plugin icon, banner, branded screenshots, and a Playground preview blueprint for the plugin listing.
* Improved action permission controls so AI tools only expose and run enabled, authorized abilities.
* Added OAuth storage maintenance to clean up expired connection data.
* Hardened media uploads from public URLs with stricter sideload safeguards.
* Expanded connector flow, activity log, access control, media, OAuth, and diagnostics test coverage.
* Fixed the Active Connections screen so the active access notice does not appear when no assistants are connected.

= 0.2.1 =

* Fixed diagnostics logging when the logs table is missing but the saved diagnostics database version is current.
* Added automatic repair for the diagnostics logs table during plugin boot.
* Added Cloudflare troubleshooting guidance for Bot Fight Mode and Flexible SSL/TLS connection issues.
* Clarified that Cloudflare Bot Fight Mode should remain disabled for the hostname used by the MCP connection URL because it can block setup and later tool calls.
* Added unit coverage for diagnostics log table repair.

= 0.2.0 =

* Added opt-in diagnostic logging for AI assistant connection flows.
* Added an Advanced setting to enable diagnostics and a Logs tab that appears only when logging is enabled.
* Added sanitized lifecycle and error logs for dynamic client registration, OAuth discovery, authorization, token exchange, and MCP authorization checks.
* Added 30-day log retention, automatic pruning, pagination, and clear-log controls.
* Hardened OAuth consent and authorization request handling with allowlisted, context-aware sanitization.
* Added stricter validation for response type, resource, PKCE, scopes, redirect URI, and consent decisions.
* Added unit coverage for diagnostic logging, redaction, repository behavior, and OAuth authorization parameter handling.

= 0.1.0 =

* Connect a supported AI assistant by copying one connection URL from WordPress.
* Approve each AI assistant in WordPress before it can access your site.
* Choose which abilities your AI assistant can use after it is connected.
* See connected AI assistants and disconnect them whenever needed.
* Ask your AI assistant to help with content, comments, media, site information, plugins, and themes.
* Added clearer privacy notes and extra safety checks for testing.

== Upgrade Notice ==

= 0.9.0 =

Adds opt-in MCP Apps presentation and authenticated MCP Skills. Existing OAuth connections and text-only MCP clients retain their established behavior; visual responses depend on host support and the site opt-in.

= 0.8.3 =

Hardens OAuth consent identity for new and existing registrations while preserving documented provider callbacks and standards-compatible generic clients.

= 0.8.2 =

Adds a second WordPress safe-redirect check for OAuth responses, keeps valid registered callbacks working, updates the bundled phpseclib runtime, and publishes the Patchstack VDP reporting link.

= 0.8.1 =

Improves PHP 8.5 MCP compatibility, OAuth response cache safety, taxonomy assignment, and dependency security without changing the established OAuth flow.

= 0.8.0 =

Existing OAuth clients are issuer-bound in resumable batches. Registration and credential issuance stay unavailable until verified. Aculect does not fetch Client ID Metadata Documents; use DCR. Changing the external site URL does not rebind credentials and may require reconnecting assistants.

= 0.7.2 =

Adds current AI-client guidance, safer OAuth client handling, clearer connection diagnostics, and stricter production-package hygiene.

= 0.7.1 =

Redesigns Connect setup, improves incident and refresh-token handling, removes non-functional pending request controls, and strengthens production-package dependency checks.

= 0.7.0 =

Adds WordPress management discovery, policy-controlled MCP internal-linking workflows, more reliable connections and content indexing, safer incident reporting, and stronger release packaging safeguards.

= 0.6.1 =

Fixes the Learning tab review layout, adds Rank Math redirect and recent 404 workflows, improves MCP discovery reliability, and adds release-readiness smoke coverage and dry-run field diffs.

= 0.6.0 =

Adds provider compatibility, search/fetch, workflow and MCP resource guidance, site audit, Abilities diagnostics, and safer MCP access controls.

= 0.5.3 =

Improves MCP discovery with derived workflows, default read-only intelligence tools, a capability help directory, and reviewed durable memory writes.

= 0.5.2 =

Improves MCP scheduling, OAuth-scope-aware availability, connector diagnostics, and release-readiness checks.

= 0.5.1 =

Improves OAuth authorization reliability by adding an encrypted database-managed fallback key when the wp-config encryption constant is not defined.

= 0.5.0 =

Refreshes the AI Companion admin experience, adds AI activity logging, role ability controls, Intelligence Layer workflows, and stronger MCP diagnostics.

= 0.4.0 =

Expands content, media, taxonomy, comment, site health, and WordPress Abilities workflows with stronger safety controls and a more modular MCP tool layer.

= 0.3.0 =

Adds AI activity visibility, access pause controls, connection diagnostics, stronger safeguards, and refreshed onboarding screens.

= 0.2.1 =

Fixes diagnostics log table repair and adds Cloudflare MCP connection guidance.

= 0.2.0 =

Adds opt-in connection diagnostics and hardens OAuth consent request handling.

= 0.1.0 =

Initial release.
