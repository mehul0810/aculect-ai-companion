=== Aculect AI Companion ===
Contributors: mehul0810
Tags: ai, mcp, chatgpt, claude, content
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 0.9.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect ChatGPT or Claude to WordPress via MCP. Draft posts, review internal links, and control what each assistant can change.

== Description ==

**Manage WordPress from the AI assistant you already use.**

Writing a new article? Ask your assistant to find related posts on your site, suggest where to link to them and prepare a draft using WordPress blocks. You can review the draft in the block editor before publishing.

Aculect AI Companion connects WordPress to ChatGPT, Claude, Grok, Cursor and other apps that support the Model Context Protocol (MCP). You work in your AI app. WordPress checks the connected user's permissions each time the assistant requests an action.

**Before you start:** This is an early release. Test on a development or staging site, not a production site. Your AI app must support remote MCP connections and be able to reach the site over HTTPS. You don't need an Aculect account. Your AI provider may require an account, a particular plan or workspace approval.

= What can I ask my assistant to do? =

Try these prompts with your own topics and pages. Available actions depend on the connection, the enabled tools and your WordPress permissions.

* **Plan an article:** "Find posts we've published about growing herbs. What's missing from our coverage?"
* **Draft a post:** "Write a guide to growing basil indoors. Save it as a WordPress draft, not a published post."
* **Review internal links:** "Suggest three pages I could link to from the basil guide. Show the anchor text and destination for each. Don't insert the links."
* **Manage comments:** "Summarize pending comments and suggest replies. Don't send them."
* **Check the site:** "Which theme and plugins are active? List them without changing anything."

= Connect your assistant and check your first result =

1. After activation, open **Settings > AI Companion > Connect** in WordPress.
2. Select **Copy endpoint** and follow the guide for your AI app. Paste the URL into the app's remote MCP server or connector settings.
3. Return to WordPress to review the requested access and return URL. Approve only a connection you started and recognize.
4. In a conversation with the connector enabled, try this read-only request:

"Use Aculect to tell me my site name, WordPress version and active theme. Don't change anything."

Check that the details match your staging site. If the assistant can't get them, open **Diagnostics** to check the connection, then review access in **Connections** and **Abilities**. You don't need to grant write access for this check.

= From a first draft to a content review =

* **Content:** Plan an outline, save a draft or update an existing post, page or supported custom post type. Organize content with categories, tags and custom taxonomies.
* **Internal linking:** Find gaps in existing articles, review suggested links and apply the ones you approve. Connecting an assistant never inserts links by itself.
* **SEO:** Update titles, meta descriptions and focus keywords with a supported SEO plugin. With the relevant Rank Math modules active, review recent 404s and check proposed redirects before saving.
* **Media and comments:** Find, upload or attach media, review the moderation queue and reply to readers. Media audits scan a limited set of recent posts. Review likely unused files before removing them.
* **Navigation:** Preview and confirm edits to existing menu links and submenus in supported classic, hybrid and block themes. These tools don't create menus or items or edit dynamic, custom or inline template navigation.

= You decide what your assistant can change =

* **Connections:** Choose **Read** to require confirmation before a permitted write. With **Write**, some authorized changes can run without an extra prompt. Pause or disconnect an assistant at any time.
* **Abilities:** Choose optional tools, set role policies and configure confirmations. Basic discovery and guidance tools stay available to authorized readers. A connection never grants extra WordPress permissions.
* **Activity:** See which assistant requested an action, which WordPress user it acted as and whether the request succeeded or was blocked.

An instruction like "don't publish" guides the assistant. Use WordPress permissions and connection settings to enforce limits.

= What's new in 0.9.0? =

* **MCP Apps:** In **Advanced**, turn on **Enable MCP Apps**, save and reconnect to see interactive results in compatible apps. Review site information or audit findings, pick a pattern or select media. Choosing a reference doesn't insert it. Apps are off by default, and text responses remain available.
* **Post updates:** When an assistant requests approval in WordPress, review the proposed edit. Approval records your decision. The assistant must submit the same request again to apply it. After an update, you can review revisions in WordPress.
* **MCP Skills:** Give a compatible assistant reusable instructions for your site. Compare changes before saving or importing a Skill. Imports stay disabled until you enable them. Skills don't grant permissions.
* **Agent Readiness:** Check which features are enabled and what a connected app has requested. These checks can't confirm what appears on the app's screen.

= For developers and agencies =

Use Aculect as a remote WordPress MCP server. Clients can read site and content context through MCP resources and discover supported WordPress abilities. Administrators can limit optional tools by role. For example, an editorial team can work on drafts while a site administrator reviews diagnostics.

Public WebMCP is separate. In compatible browsers, one read-only tool can return a public page's URL, title, language, meta description and a summary of visible text. It can include links from the same site on request. It skips forms and editable fields and doesn't grant access to WordPress administration.

= Help and support =

Start with the setup guide for your app in **Connect**. For help, visit the [WordPress.org support forum](https://wordpress.org/support/plugin/aculect-ai-companion/). Include the step that failed, your WordPress and plugin versions and the name of your AI app. Leave out credentials, tokens and private site content.

== Third Party Services ==

Aculect AI Companion does not automatically send site data to an AI provider on activation, page load or scheduled tasks. A remote assistant needs an approved connection to request WordPress data through MCP. The public WebMCP tool described above runs separately in the browser.

When a site administrator copies the connection URL into an external AI assistant and approves the connection screen in WordPress, that assistant can request the enabled abilities. Depending on the enabled abilities and the connected WordPress user's permissions, requested data may include post titles, post content, excerpts, slugs, statuses, authors, dates, permalinks, category and tag names, media metadata, comments, and safe site settings such as site name, description, URLs, locale, timezone, date format, time format, permalink structure, and active theme name.

The external service that receives this data is the AI assistant selected and configured by the administrator. Aculect AI Companion's built-in setup UI includes links for:

* ChatGPT by OpenAI: https://chatgpt.com/, terms at https://openai.com/policies/terms-of-use/, and privacy policy at https://openai.com/policies/row-privacy-policy/
* Claude by Anthropic: https://claude.ai/, terms at https://www.anthropic.com/legal/consumer-terms, and privacy policy at https://www.anthropic.com/legal/privacy
* Cursor by Anysphere: https://cursor.com/, terms at https://cursor.com/terms-of-service, and privacy policy at https://cursor.com/privacy
* Gemini by Google: https://gemini.google.com/, terms at https://policies.google.com/terms, and privacy policy at https://policies.google.com/privacy
* Grok by xAI: https://grok.com/, terms at https://x.ai/legal/terms-of-service, and privacy policy at https://x.ai/legal/privacy-policy

Administrators should review the terms and privacy policy for the AI assistant they connect. Aculect AI Companion controls the WordPress-side approval and permissions checks; it does not control how a connected external assistant processes data after the administrator authorizes access.

== Installation ==

1. On your development or staging site, open **Plugins > Add New Plugin** and search for **Aculect AI Companion**, or upload the plugin ZIP.
2. Install and activate the plugin. Open **Settings > AI Companion > Connect**.
3. Select **Copy endpoint**. Follow your app's guide to add this URL as a remote MCP connection.
4. In WordPress, check the return URL and requested permissions before approving. The app supplies its own name, so don't rely on the name alone.
5. Enable the connection in your AI app and ask: "Use Aculect to tell me my site name, WordPress version and active theme. Don't change anything."

For optional encryption key configuration, see the FAQ. You don't need to edit WordPress files to connect.

== Frequently Asked Questions ==

= Is this a chatbot for visitors? =

No. You use your own AI app to work on your site. Aculect doesn't add a chat window to your pages.

= Do I need an Aculect account? =

No. You may need an account or a specific plan with your AI provider. Check whether your app supports remote MCP connections before installing.

= Can I try the plugin in WordPress Playground? =

The WordPress.org preview opens the settings screen in a temporary site. Use it to explore setup and controls. To test a real connection, use a development or staging site your AI app can reach over HTTPS.

= Can I use ChatGPT or Claude to draft a post without publishing it? =

Yes. Ask for a WordPress draft and check it in **Posts > All Posts**. For a firm publishing limit, use a WordPress account that can create drafts but can't publish. A prompt alone doesn't restrict access.

= Will the assistant add internal links automatically? =

Connecting an assistant doesn't change your links. Ask for suggested anchor text and destinations first. To apply suggestions, the assistant needs the appropriate tools, permissions and approval.

= Do I need Rank Math for internal link suggestions? =

No. Internal link suggestions use your site's content. With Rank Math active, you can also update supported SEO fields. Its Redirections and 404 Monitor modules let authorized users review redirects and recent errors.

= Can I limit or revoke access? =

Yes. After connecting, open **Abilities** to disable optional tools or limit them by role. Basic guidance and discovery tools stay enabled for authorized users. Open **Connections** to pause or disconnect an assistant, or disconnect all assistants.

= Does Aculect send my data automatically? =

No site data goes to a remote assistant just because you installed the plugin. Once you approve a connection, its provider can receive data returned by permitted requests. Review your provider's terms and privacy policy before connecting. The separate WebMCP browser tool can return public page text and metadata without an admin connection.

= Can an assistant access my database directly? =

No. The assistant requests specific actions through WordPress. Aculect checks access when each tool runs.

= Where can I review what an assistant did? =

Open **Activity** to see the assistant, WordPress user, requested action, target and result. The log includes sanitized details, not full post contents.

= Why does Diagnostics recommend an encryption key? =

Aculect uses a dedicated key to encrypt OAuth signing material, not your WordPress salts. By default the plugin manages the key in the database. To store it separately, define `ACULECT_AI_COMPANION_ENCRYPTION_KEY` in `wp-config.php` with at least 32 random characters. If you change the active key, assistants must reconnect.

= I use Cloudflare. Can Bot Fight Mode block the connection? =

Yes. Cloudflare Bot Fight Mode can block automated MCP requests from an AI assistant before they reach WordPress. If setup or later tool calls fail, check Aculect connection diagnostics and your Cloudflare security events. Ask the site owner to review edge rules for the connection hostname before changing any protections.

= I use Cloudflare. Can Flexible SSL prevent the connection from working? =

Yes. If your DNS record is proxied through Cloudflare and SSL/TLS mode is set to Flexible, the AI assistant connection may fail. Use an end-to-end HTTPS mode such as Full or Full (strict) with a valid origin certificate for the hostname used by your connection URL.

= Where do I report security bugs found in this plugin? =

Please report security bugs found in the source code of the Aculect AI Companion plugin through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/vdp/cbfe33ed-4024-49b5-a693-c93757d1fe22). The Patchstack team will assist you with verification, CVE assignment, and notify the developers of this plugin.

== Screenshots ==

1. Explore the tasks your assistant can help with from Overview.
2. Copy your connection URL and follow the setup steps for your AI app.
3. Review access levels, pause an assistant or disconnect it in Connections.
4. Choose which tools are available to each role and which changes need confirmation in Abilities.
5. Check Activity to see which requests succeeded and which were blocked.
6. Review suggested site guidance before accepting it in Learning.
7. Use Diagnostics to investigate connection problems.
8. Browse release notes by version in Changelog.

== Development ==

The installable ZIP includes built assets and production PHP dependencies. For source code, build instructions and integration details, see the [GitHub repository](https://github.com/mehul0810/aculect-ai-companion), [contributing guide](https://github.com/mehul0810/aculect-ai-companion/blob/main/CONTRIBUTING.md) and [security policy](https://github.com/mehul0810/aculect-ai-companion/security/policy).

== Changelog ==

= 0.9.0 =

* Restricted existing internal-link target IDs to currently authorized content.
* Corrected media ID matching and featured-image detection on empty posts. Unmatched media now shows as unverified when the content scan is disabled or incomplete. Media audits can continue into older attachment windows.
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
* Reduced repeated database queries when reviewing internal links and preparing suggestions.
* Let MCP clients request shorter responses or fetch site, content and developer context in one call. Full responses remain the default.
* Changed several admin screens and tables to load on demand, with a retry option if loading fails.
* Prevented pending or contradictory post-update results from displaying completion details or completed-action links.
* Corrected indexed content searches and avoided repeating the same lookup when no match is found.
* Included versioned MCP Apps assets, including both reference pickers, and packaged core Skills in production-package verification.
* Limited how much content indexing and log cleanup run at once. Unfinished work can retry without changing retention settings.
* Updated phpseclib to 3.0.60 and lcobucci/jwt to 5.6.2. Release checks now verify packaged PHP dependencies against the lock file and check on-demand assets.

= 0.8.4 =

* Hardened access checks for content intelligence, media, comments and SEO metadata.
* Restored discovery of existing Core abilities on WordPress 7.2 without enabling new Core abilities by default.
* Preserved navigation spacer markup when WordPress 7.2 only reorders HTML attributes.
* Fixed the Learning tab so only the selected panel appears.
* Updated the bundled JWT library to 5.6.2 and phpseclib to 3.0.60.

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

= 0.8.4 =

Security maintenance update.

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
