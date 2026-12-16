# Spec 001: Plugin constants and WooCommerce features declaration (DCP-012, DCP-005)

Status: approved (Theo, 2026-11-30, open questions: 1 (b), 2 the core class) · Size: S · Depends on: nothing outside PR #1 · Branch: chore/dc-dev-team-adopt (Theo: one PR for everything, PR #1)

Part 1 of 5 of the series that applies the pending DC code patterns and splits
`Dicha_Skroutz_Feed_Admin` (`docs/decisions.md` → Adoption → Big classes). Order and reasons:
see "Series" at the end. Size S by lines (about 60 changed), written as a spec because the rest
of the series builds on these constants and because of open question 1.

## Goal
The main file defines the six DC constants with the canonical names of DCP-012, and the plugin
declares its WooCommerce features in one method of the core class (DCP-005). Nothing changes for
the shop owner: same settings, same feed, same screens. Sites where the plugin folder was renamed
get the "Settings" link on the Plugins screen, which they miss today.

## Out of scope
- The `in_array( 'woocommerce/woocommerce.php', ... active_plugins )` boot check of the main file
  (misses network activation; `Requires Plugins: woocommerce` makes it unnecessary). Follow-up.
- Moving `admin/class-dc-skroutz-feed-admin.php` code (specs 002 and 003).

## External API facts
- `\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true )`,
  called on `before_woocommerce_init` inside a `class_exists()` check; second argument the main
  plugin file (or `slug/file.php`), third argument `true` compatible / `false` incompatible.
  Source: https://developer.woocommerce.com/docs/features/orders/high-performance-order-storage/recipe-book/
  (checked 2026-11-30). The feature id `cart_checkout_blocks`: same call, as in DCP-005; the id
  itself is taken from the pattern and the current code, UNVERIFIED against a WooCommerce page.

## Requirements
1. The main file holds the DCP-012 block right after the `WPINC` guard, with the current version:
   `const DICHA_SKROUTZ_FEED_VERSION = '1.2.4';`, `const DICHA_SKROUTZ_FEED_SLUG = 'xml-feed-for-skroutz-for-woocommerce';`,
   `const DICHA_SKROUTZ_FEED_PLUGIN_FILE = __FILE__;`, `const DICHA_SKROUTZ_FEED_PLUGIN_DIR = __DIR__ . '/';`,
   `define( 'DICHA_SKROUTZ_FEED_PLUGIN_URL', plugin_dir_url( __FILE__ ) );`,
   `define( 'DICHA_SKROUTZ_FEED_BASE_FILE', plugin_basename( __FILE__ ) );`, and the commented
   optional `_UPLOADS_DIR` line of the pattern (the plugin does not need it).
2. The plugin's own code uses only the canonical names: `DICHA_SKROUTZ_FEED_FILE` →
   `DICHA_SKROUTZ_FEED_PLUGIN_FILE`, `DICHA_SKROUTZ_FEED_PLUGIN_DIR_URL` → `DICHA_SKROUTZ_FEED_PLUGIN_URL`,
   and `plugin_dir_path( __FILE__ )` (main file) / `plugin_dir_path( __DIR__ )` (core class) →
   `DICHA_SKROUTZ_FEED_PLUGIN_DIR`. Files: the main file, `includes/class-dc-skroutz-feed.php`,
   `admin/class-dc-skroutz-feed-admin.php`, `tests/bootstrap.php`, `tools/phpstan-bootstrap.php`.
3. No `defined()` check of a required constant remains in the plugin's code
   (`includes/class-dc-skroutz-feed.php:42-43` read the constants directly). The two bootstraps
   keep their `defined()` guards (pattern Apply step 3).
4. The old names, according to open question 1. Recommended (a): right after the block, under
   "Plugin specific constants", `const DICHA_SKROUTZ_FEED_FILE = __FILE__;` and
   `define( 'DICHA_SKROUTZ_FEED_PLUGIN_DIR_URL', DICHA_SKROUTZ_FEED_PLUGIN_URL );`, with a comment
   that they are deprecated since 1.3.0, kept only for third-party code, and never used by the
   plugin. (b): no aliases, the old names disappear.
5. `Dicha_Skroutz_Feed::declare_woocommerce_features_compatibility(): void` exists with the exact
   body of DCP-005 (guard on `class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' )`,
   loop over `custom_order_tables` and `cart_checkout_blocks`, `DICHA_SKROUTZ_FEED_PLUGIN_FILE`,
   `true` each), hooked on `before_woocommerce_init` through the Loader in a new private
   `define_core_hooks(): void` called from the constructor.
   - `custom_order_tables` `true`: the plugin reads and writes no orders (`git grep` finds no
     `shop_order`, `wc_get_order`, order meta or SQL on orders).
   - `cart_checkout_blocks` `true`: the plugin does nothing in cart or checkout.
6. `Dicha_Skroutz_Feed_Admin::declare_compatibility_with_wc_features()` and its hook
   (`includes/class-dc-skroutz-feed.php:129`) are removed: one declaration only.
7. `AGENTS.md` → Repo-specific notes: the sentence that lists `DICHA_SKROUTZ_FEED_FILE` and
   `DICHA_SKROUTZ_FEED_PLUGIN_DIR_URL` "until DCP-012 renames them" is replaced: with (a), they are
   deprecated aliases kept for third-party code (a deviation from DCP-012 with its reason); with
   (b), the sentence goes. The comments in the two bootstraps that say DCP-012 is pending go.
8. `README.txt` changelog of the next version: "Dev: Plugin constants renamed to the Digital
   Challenge names (`DICHA_SKROUTZ_FEED_PLUGIN_FILE`, `_PLUGIN_DIR`, `_PLUGIN_URL`)" and, with (a),
   "the old `DICHA_SKROUTZ_FEED_FILE` and `DICHA_SKROUTZ_FEED_PLUGIN_DIR_URL` still work and are
   deprecated".

## Interfaces
- `xml-feed-for-skroutz-for-woocommerce.php` → constants `DICHA_SKROUTZ_FEED_VERSION`, `_SLUG`,
  `_PLUGIN_FILE`, `_PLUGIN_DIR` (`const`), `_PLUGIN_URL`, `_BASE_FILE` (`define`); with (a) also
  `DICHA_SKROUTZ_FEED_FILE` (`const`) and `DICHA_SKROUTZ_FEED_PLUGIN_DIR_URL` (`define`).
- `includes/class-dc-skroutz-feed.php` → `Dicha_Skroutz_Feed::declare_woocommerce_features_compatibility(): void`
  (public), `Dicha_Skroutz_Feed::define_core_hooks(): void` (private).
- Removed: `Dicha_Skroutz_Feed_Admin::declare_compatibility_with_wc_features()`.
- Hooks: `before_woocommerce_init` (WooCommerce). No option, table or Action Scheduler action.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | none (constants and the WooCommerce declaration: testing.md → "Code from the catalogue": headers, constants, WooCommerce features get no test; checked by grep, PHPStan and browser QA). The existing suite stays green with the updated `tests/bootstrap.php`. | |

test-engineer: no (no test to write).

## Acceptance criteria
- [ ] `git grep -nE "DICHA_SKROUTZ_FEED_(FILE|PLUGIN_DIR_URL)\b" -- '*.php' ':!tools/vendor'` finds
      only the two alias lines of requirement 4 (a), or nothing with (b).
- [ ] `git grep -n "defined( 'DICHA_SKROUTZ_FEED_" -- '*.php'` finds only `tests/bootstrap.php`.
- [ ] `git grep -n "plugin_dir_path" -- xml-feed-for-skroutz-for-woocommerce.php includes/class-dc-skroutz-feed.php` finds nothing.
- [ ] `git grep -n "declare_compatibility" -- '*.php' ':!tools'` finds only the core class method.
- [ ] `php -l` on every changed file; `composer check` green (PHPStan finds no unknown constant).
- [ ] Local site with `WP_DEBUG` on: no "Undefined constant" or "Constant already defined" in
      `wp-content/debug.log` after loading the plugin's page, a product edit page and the Plugins screen.
- [ ] `wp eval 'echo DICHA_SKROUTZ_FEED_BASE_FILE;'` prints `xml-feed-for-skroutz-for-woocommerce/xml-feed-for-skroutz-for-woocommerce.php`;
      with (a) `wp eval 'var_dump( DICHA_SKROUTZ_FEED_FILE === DICHA_SKROUTZ_FEED_PLUGIN_FILE, DICHA_SKROUTZ_FEED_PLUGIN_DIR_URL === DICHA_SKROUTZ_FEED_PLUGIN_URL );'` prints two `true`.
- [ ] Compatibility for sites that update (DCP-012): the values are the same as before (the
      release workflow still reads the version from the `_VERSION =` line); the only difference
      is `_BASE_FILE` on a renamed plugin folder, where the "Settings" link now appears.
- [ ] Compatibility for sites that update (DCP-005): WooCommerce → Settings → Advanced → Features
      does not list the plugin as incompatible, with HPOS on and with HPOS off (it declared
      compatibility before too, with the default `true`).

## Tasks
1. Constants and WooCommerce features (requirements 1 to 8). Files: the main file,
   `includes/class-dc-skroutz-feed.php`, `admin/class-dc-skroutz-feed-admin.php`,
   `tests/bootstrap.php`, `tools/phpstan-bootstrap.php`, `AGENTS.md`, `README.txt`. No tests.

## WooCommerce compatibility
- HPOS: required and true; the plugin touches no orders.
- Block checkout: yes (nothing in cart or checkout); `cart_checkout_blocks` `true`.

## Performance budget
Not applicable: `const` instead of `define()` removes two function calls per request; nothing else
runs differently.

## Security notes
No new form, action, route, cron job or secret.

## AI abilities (MCP)
None in this spec: the abilities come with spec 005 (DCP-020). `get-status` there reports the
plugin version from `DICHA_SKROUTZ_FEED_VERSION`.

## Browser check
On http://demo-wordpress.test/wp-admin/ as an administrator:
- Plugins screen: the plugin's row has the "Settings" link and it opens the plugin's page.
- Digital Challenge → Skroutz/BestPrice XML: the page has its styles and the selectWoo multi
  selects work (assets load through `DICHA_SKROUTZ_FEED_PLUGIN_URL`).
- Products → edit a product: the "Export Feeds" tab and the Skroutz fields show with their styles.
- WooCommerce → Settings → Advanced → Features: no incompatibility notice for this plugin.

## Open questions
1. **Old constant names (DCP-012 says rename without aliases; the repo-update rule says never
   rename what live sites may depend on).** This is a public wordpress.org plugin: a client's
   snippet, child theme or another plugin may read `DICHA_SKROUTZ_FEED_FILE` or
   `DICHA_SKROUTZ_FEED_PLUGIN_DIR_URL`, and an undefined constant is a fatal `Error` in PHP 8, i.e.
   a site down after an automatic update. No local DC plugin uses them (checked: only a comment in
   `dc-feed-google-meta`), but we cannot see client sites. **Recommended: (a)**, canonical names
   everywhere in the plugin plus the two old names as deprecated aliases (two lines), recorded in
   AGENTS.md as a deviation from DCP-012 with this reason; they can go in a later major release
   announced in the changelog. (b) follows DCP-012 to the letter and is right only if you accept
   the risk for unknown custom code.
2. **Where the WooCommerce declaration lives.** `docs/decisions.md` proposed that the admin class
   keeps "WooCommerce features"; DCP-005 puts it in the core class, where `/dc-dev-team:repo-update`
   looks for it (Detect "Present"). **Recommended: the core class**, as written above, so the
   pattern's Detect finds it; the admin class keeps the assets (spec 002, 003).

## Decisions at approval (Theo, 2026-11-30)
- Open question 1: (b), no aliases, the old names disappear (Theo, after (a) was first built by mistake: DCP-012 says no aliases).
- Open question 2: the declaration lives in the core class.
- Built on the adopt branch, in PR #1, instead of its own branch after the merge (Theo asked for
  one PR with everything).

## Follow-ups
- [minor, code-reviewer] When the 1.3.0 changelog entry of README.txt is written, add the "Dev:" line of requirement 8 (constants renamed, old names removed).
- [info, implementer] The `in_array( ... active_plugins )` boot check of the main file still has its old lint error (out of scope, see "Out of scope").

## Series
1. 001 (this): constants and WooCommerce features. First, because 002 to 005 use
   `_PLUGIN_DIR`, `_PLUGIN_URL` and `_BASE_FILE`, and every spec touches the core class.
2. 002: admin class split, part 1 (Paths, Availability, Product_Fields, Product_List, Monitor), a
   pure refactor. Before 003, so that 003's diff shows only the behaviour change of the settings page.
3. 003: settings page on the Settings API (DCP-016) with the settings classes. Needs 002's Monitor.
4. 004: settings change log and registry (DCP-019). Needs 003's settings class and sanitizers.
5. 005: AI access and abilities (DCP-020). Needs 004's change log and registry.
Each is built and merged before the next starts; none can run in parallel (all change the core class).
