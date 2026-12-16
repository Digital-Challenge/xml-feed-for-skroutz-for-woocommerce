# Baseline: security sniffs, PHPStan and house standard (repo-adopt, 2026-11-30)

State of `main` at `a387e1d` (version 1.2.4) when the repo was adopted. Nothing here was fixed in
the adopt PR. The quality-gate hook checks only the files a branch changes, so these findings are
met file by file; the security ones below are candidate fix tasks for `/dc-dev-team:feature`.

## Security sniffs (`.phpcs-security.xml`, whole repo)

2 errors, 10 warnings in 3 files.

| Sniff | Count | Where |
|---|---|---|
| `WordPress.Security.NonceVerification.Recommended` (warning) | 8 | `admin/class-dc-skroutz-feed-admin.php:102`, `:125`, `:529`, `:534`, `:535` (reads of `$_GET` for the page, tab and notices) |
| `WordPress.Security.EscapeOutput.OutputNotEscaped` (error) | 2 | `admin/class-dc-skroutz-feed-admin.php:1126` (`$max_hours_allowed`), `includes/dicha-skroutz-feed-create-cron.php:20` (CLI echo of `$feed_type`) |
| `WordPress.Security.SafeRedirect.wp_redirect_wp_redirect` (warning) | 2 | `admin/class-dc-skroutz-feed-admin.php:466`, `admin/class-dc-skroutz-feed-creator.php:416` |

Top files: `admin/class-dc-skroutz-feed-admin.php` (1 error, 9 warnings),
`includes/dicha-skroutz-feed-create-cron.php` (1 error), `admin/class-dc-skroutz-feed-creator.php`
(1 warning).

## PHPStan (level 5, `phpstan-baseline.neon`)

19 errors went into the baseline (15 entries). Most are type noise, a few look like real bugs
worth a look when the file is touched:

- `admin/class-dc-skroutz-feed-creator.php:211`, `:277`: `$original_lang_product_id` might not be
  defined (WPML branch).
- `admin/class-dc-skroutz-feed-creator.php:328`, `:338`: `is_wp_error()` on a value PHPStan sees as
  never an error (dead check or wrong docblock).
- `admin/class-dc-skroutz-feed-creator.php:1005`, `:1031`, `:1082`: arithmetic on the
  `memory_limit` string (`'256M'`) in the memory helpers.
- `xml-feed-for-skroutz-for-woocommerce.php:50`: `Dicha_Skroutz_Feed_Activator::activate()` has no
  effect (empty activator).
- Type mismatches: `esc_attr()` with `int` (admin `:696`, `:699`, `:724`), `gmdate()` with `float`
  (creator `:989`), `wp_get_attachment_url()` with `string` and `wc_get_weight()` with `string`
  (data helper `:188`, `:534`); `method_exists( ..., 'get_global_unique_id' )` always true with the
  WooCommerce stubs (data helper `:333`, kept for older WooCommerce).
- `WP_CLI` unknown (no WP-CLI stubs): `includes/class-dc-skroutz-feed-cli.php:30`, `:33`, `:57`.

## House standard (`.phpcs.xml.dist`, not blocking)

173 errors and 54 warnings in 10 files, 101 fixable by phpcbf. They go away with the reformat of
DCP-003 and DCP-015 (`docs/decisions.md`). The ones phpcbf cannot fix: `Squiz.Scope.MethodScope.Missing`
(43), `WordPress.PHP.StrictInArray.MissingTrueStrict` (26), `PrefixAllGlobals` (12),
`Squiz.PHP.CommentedOutCode.Found` (6), `Squiz.PHP.DisallowMultipleAssignments` (7) and smaller ones.

## security-reviewer on the whole plugin (2026-11-30)

Overall: BLOCK-level finding present (1 high). Second-vendor model (Codex CLI) not available.
Candidate fix tasks, in this order:

1. **[high] Manual feed generation has no capability and no nonce check.**
   `admin/class-dc-skroutz-feed-creator.php:410-418` (`create_feed_manual_mode`, hooked on
   `admin_post_dicha_skroutz_feed_create_feed` at `includes/class-dc-skroutz-feed.php:173`); the form
   at `admin/class-dc-skroutz-feed-admin.php:371-390` has no `wp_nonce_field`. Any logged-in user
   (a WooCommerce customer or subscriber: WooCommerce lets them reach `admin-post.php`) can POST
   the action repeatedly and run a full synchronous feed generation each time (all products,
   minutes and 256-512 MB on large catalogs): a cheap way to take the shop down, plus CSRF against
   an admin. Fix: `current_user_can( 'manage_options' )` (or `manage_woocommerce`) + `check_admin_referer()`
   in the handler, `wp_nonce_field()` in the form, `wp_safe_redirect()`. Size S, needs a `security` test.
2. **[medium] No lock against parallel runs, non-atomic XML/zip write.**
   `admin/class-dc-skroutz-feed-creator.php:109`, `:1220-1236`. Action Scheduler, server cron,
   WP-CLI and the button can run at the same time and rewrite the same `skroutz.xml` / `.zip`;
   Skroutz/BestPrice may download a half-written file. Fix: a lock option/transient with TTL at the
   start of `create_feed()`, write to `*.tmp` and `rename()`.
3. **[low] Password-protected products go into the public feed.** Query args at
   `admin/class-dc-skroutz-feed-creator.php:470-479` do not exclude `post_password`. Fix:
   `'has_password' => false` (a behaviour change for shops: needs Theo's yes).
4. **[low] Custom availability meta not checked against the allowed values.**
   `admin/class-dc-skroutz-feed-admin.php:1678-1681`, `:1782-1785`, `:1978`, `:1990`: staff can store
   any string that ends up in `<availability>`. Output is escaped (no XSS). Fix: validate against
   the keys of `skroutz_get_availability_options()`.
5. **[low] `uninstall.php`**: raw `LIKE` query (no injection: constant string), misses the two
   `dicha_skroutz_incl_excl_mode_*` options, no cache flush. Fix with `$wpdb->prepare()` +
   `$wpdb->esc_like()` and `wp_cache_delete( 'alloptions', 'options' )`. Product meta and the
   feed files stay on purpose (Theo's decision, `docs/decisions.md`).
6. **[low] `wp_redirect()`** at `admin/class-dc-skroutz-feed-admin.php:466` and
   `admin/class-dc-skroutz-feed-creator.php:416`: fixed admin URLs, not exploitable; use
   `wp_safe_redirect()`.

Sniff findings dismissed or downgraded by the reviewer:

- `admin/class-dc-skroutz-feed-admin.php:1126` (`$max_hours_allowed`): value comes only from the
  developer filter `dicha_skroutz_feed_max_hours_before_alert`; info, escape it when touched.
- `includes/dicha-skroutz-feed-create-cron.php:20`: CLI only (`PHP_SAPI !== 'cli'` exits before
  anything is loaded); not exploitable.
- `NonceVerification.Recommended` on `$_GET` (admin `:102`, `:125`, `:529`, `:534`, `:535`): only
  compared with constants to pick a static notice or screen; no state change, no output.

Checked and fine: `save_settings` (nonce + `manage_options`, every field sanitized), product and
variation meta saves (nonces, WooCommerce capability), quick and bulk edit, escaping of the settings
screens and the list columns, XML building (no element injection; an `&` in a non-CDATA field is a
functional bug, not a security one), file paths (only developer filters or the CLI change them;
extension always `.xml` / `.xml.zip`), logs (WooCommerce logger, no secrets). No AJAX, REST,
webhooks, outbound HTTP or secrets in the plugin. Info: an `ABSPATH` guard in the class files would
add defense in depth.
