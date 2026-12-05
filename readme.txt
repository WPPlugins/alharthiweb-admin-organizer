
=== Alharthiweb Admin Organizer ===
Contributors: moayyedalharthi
Tags: admin, dashboard, menus, organization
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.3.8
License: GPL-3.0-only
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Help clients find everyday work with clear admin menu groups, live preview and easy recovery.

== Description ==

Alharthiweb Admin Organizer helps WordPress designers and agencies simplify the admin sidebar for client handovers. Keep content and everyday tasks directly accessible, and group site tools under a name that makes sense to your client.

The default layout works immediately. Open Settings > Admin Organizer to change a group name or a menu's placement, preview the result and save. Existing submenu links and WordPress capabilities are preserved. This is a navigation tool, not access control.

**Included in Free**

* One named menu group with direct or grouped placement for each menu.
* Live preview, menu search, recommended reset and unsaved-change warning.
* Keyboard controls, session state, translation-ready English source and RTL support.
* Existing settings retained on upgrade and after deactivation.
* Recovery from the top toolbar and the Plugins settings link.

No third-party account or optional usage sharing is required for Free menu organization. Settings remain in your site's options table. Only group open/closed state is stored in browser session storage. Network administration is not rearranged. Uninstall retains settings intentionally; reset or remove them only with a deliberate site-administration decision.

== External Services and Privacy ==

This plugin includes Freemius WordPress SDK 2.13.4 (GPLv3) for optional account connection, Pro licensing and Pro updates. Free menu organization works without an account: choose Skip if you do not want to connect. Optional usage sharing requires the SDK's consent. The SDK explains the account/site data sent when you connect; license activation sends license and installation details needed to Freemius. The Free edition receives executable updates through WordPress.org, and Pro is installed through the normal WordPress plugin upload workflow.

Service: https://freemius.com/
Privacy: https://freemius.com/privacy/
Terms: https://freemius.com/terms/
SDK source and policy adaptations: vendor/freemius/POLICY-PATCH.txt and the human-readable bundled PHP source. No product-specific analytics or advertising tracking is added.

= Optional WordPress.org plugin directory =

More Plugins displays the included official Alharthi Web artwork locally, without account setup, an icon activation step, or network requests. A site administrator can optionally enable directory sync in More Plugins > Directory sync and privacy. When enabled, opening the admin tab can retrieve public names, summaries and icon addresses from https://api.wordpress.org/plugins/info/1.2/ and cache the response. WordPress.org receives the publisher query and server IP, not your site URL, account details or customer data. When official remote artwork is loaded, the administrator browser uses only https://ps.w.org/ with no referrer. The image server receives the browser IP. See https://wordpress.org/about/privacy/. No analytics or remote code is loaded. Existing consent is honored; earlier metadata-only consent does not grant permission for remote images. Turning off directory sync clears its cached results and leaves the included official icons visible.

WordPress.org directory API reference: https://developer.wordpress.org/reference/functions/plugins_api/
WordPress.org privacy policy: https://wordpress.org/about/privacy/

== Installation ==

1. Upload and activate the plugin. Keep only one Admin Organizer edition active.
2. Open Settings > Admin Organizer or Organize menus in the toolbar.
3. Preview your menu and select Save menu.

== Frequently Asked Questions ==

= Does this change permissions or hide pages securely? =
No. WordPress continues to enforce capabilities. Grouping changes presentation only.

= What if JavaScript is disabled? =
Groups stay expanded, all permitted links remain available and group headings open shortcut pages. The visual preview and live search require JavaScript; saving menu choices does not.

= Can I undo the organization? =
Turn off Organize the sidebar and save. Your choices remain stored. Deactivating the plugin restores native navigation as well.

= What happens to a deactivated plugin's menu settings? =
Its choices are retained and used if its menu returns. Newly discovered plugin menus remain directly accessible.

= Does it work with every third-party admin menu? =
Standard WordPress admin menus are supported. Plugins that replace the admin sidebar or change markup after rendering may need compatibility testing. No universal compatibility guarantee is made.

= Store submenus and accessibility =
Open Submenus beneath a registered store menu to keep its entries with the parent, move them directly into the sidebar, or assign a group. Only entries permitted by WordPress are listed. Operational Orders and Coupons remain distinct from similarly named Analytics reports. Fresh installations give the registered Orders screen direct access; existing installations keep original submenu placement until you choose otherwise. Unavailable entries retain their choices. With JavaScript disabled, native submenu links remain in their original menus and groups stay expanded; group headings also provide authorized shortcuts.

= Language and appearance =
This plugin uses English for its own interface, including on an Arabic site. Custom names and other plugins keep their existing language. The former WordPress-language checkbox has been removed; its stored value is retained for compatibility and no longer changes the interface. Soft sidebar styling adds a calm light palette, subtle borders and rounded items. It is optional and independent of organization. Turn it off and save to restore native styling. Deactivation restores native navigation and styling without deleting choices.

Orders keeps the same placement when switching between HPOS and legacy order storage. The actual destination always comes from the current WooCommerce menu.

== Screenshots ==

1. Name your group, place menus and preview the client experience.
2. Organized sidebar with accessible groups and unchanged submenu links.

== Changelog ==

= 1.3.8 =
* Add a clear, optional Upgrade to Pro button beside the Pro feature explanation and on the Plugins screen. Free remains available without an account; Pro installation stays manual.


= 1.3.7 =
* Add a More Plugins tab that shows the included official Alharthi Web icons immediately.
* Keep optional WordPress.org discovery in the collapsed Directory sync and privacy section.

= 1.3.6 =
* Keep directory-only artwork and translation packs out of the public plugin package.
* Use WordPress translation loading without a redundant manual text-domain registration.
* Preserve updater callbacks instead of sweeping registered hooks; keep Free distribution on WordPress.org and retain Pro license navigation.

= 1.3.5 =
* Reject malformed layout-action nonces without PHP warnings. Preserve capability checks, native nonce handling, layout operations and stored settings.
* Private Owner maintenance release; no new public commercial deployment.

= 1.3.2 =
* Prepare the production Freemius integration, optional account consent and in-plugin Pro license navigation. Preserve existing settings and the private Owner edition.
* Give optional sidebar styling a visible calm light palette, subtle borders, rounded items and clearer spacing. Native navigation, permissions and organization stay unchanged.
* Remove the WordPress-language checkbox as requested by the owner. Keep this product UI English, saved user names untouched, and the retired raw preference intact for compatibility.

= 1.3.1 =
* Refresh native sidebar geometry when groups open, close or change, so long menus remain scrollable immediately without a page reload.
* Preserve collapsed defaults, native scrolling and submenu behavior, optional styling and existing settings.

= 1.3.0 =
* Keep plugin-owned UI English by default, including on Arabic WordPress. Optional translation requires an explicit choice; custom names and external labels are preserved.
* Start groups collapsed in a new session. Explicit open/closed choices survive navigation and reload; older automatic-open session values are ignored.
* Place registered WooCommerce, Marketing and Analytics submenu entries independently while preserving native routes and permissions. Free includes its single group; private Pro and Owner include saved group/role choices.
* Add optional restrained sidebar styling that works independently of organization and preserves native color schemes.
* Preserve existing settings and schema-1 imports. Exports with submenu choices require version 1.3.0 or later.


= 1.2.0 =
* Require WordPress 6.4, matching the verified minimum runtime with PHP 7.4.
* Preserve group selections while renaming, unavailable roles and cloned-header controls.
* Keep all layout-editor implementation outside Free; improve import preview and saved feedback.
* English-first interface with Arabic translation, group naming, preview and recovery.
* Preserve existing option names, menu keys and legacy Dashboard placement.
* Preserve meaningful native separators and clarify JavaScript fallback.
* Isolated optional layout tools for private evaluation; no public commercial release yet.

== Upgrade Notice ==

= 1.3.6 =
Review corrections for packaging, translation loading and updater integration. Existing menu choices, custom names, layouts and roles are preserved.

= 1.3.5 =
Private Owner maintenance: harden layout-action nonce input. Existing menu settings, layouts and role assignments are preserved. Keep one edition active.

= 1.3.2 =
The optional appearance is now a light sidebar. Own UI stays English; the former language opt-in is retired without rewriting stored names or preferences. Organization and layout data are preserved.

= 1.3.1 =
Fix long-menu scrolling after opening Site tools. Existing settings and session choices are preserved. Keep one edition active.

= 1.3.0 =
Keep one edition active and back up first. Existing names and menu choices remain. Plugin text defaults to English; translated UI is now an explicit choice. Old schema-1 imports remain supported. Submenu exports need 1.3.0 or newer.

= 1.2.0 =
Back up first and keep one edition active. Existing settings are preserved. New installations keep Dashboard directly visible.
