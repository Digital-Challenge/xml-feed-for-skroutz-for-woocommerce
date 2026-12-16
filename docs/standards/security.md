# Security rules (the security-reviewer blocks on these)

The implementer checks every entry point it adds against this list before it finishes, so the
reviewer's first round finds nothing that is written here.

## Fix or ignore: findings of the security sniffs and the reviewers

- **A real hole** (reachable input that is not checked, a missing capability or nonce, SQL or
  HTML injection, a secret exposed, a privilege that can be gained): always fixed, whatever it
  costs. Never a `phpcs:ignore`, never a follow-up.
- **A sniff finding that is not exploitable here** (the value is already safe, the code runs only
  for admins after a capability check, the sniff cannot see the check): fix it when the fix is
  cheap and keeps the code simple. Example from the shared DC Licenses page: read only the
  registered keys from `$_POST`, each through `sanitize_text_field( wp_unslash( ... ) )` and then
  the plugin's own callback, instead of `wp_unslash( $_POST['x'] )` with an ignore.
- When the fix would complicate the code for no real gain, `phpcs:ignore` is right. Then it names
  the exact sniff and says why the line is safe:
  `// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only to pick the tab; nothing is saved.`
  Never a bare `phpcs:ignore`, never `phpcs:disable` for a whole file, never an ignore only
  because the fix takes a few more minutes.
- Reviewers report an ignore without a reason, or one that hides a real hole, as a finding
  (the second is a BLOCK).

## Rules

- Every state-changing entry point checks a capability AND a nonce: forms, `admin_post_*`,
  `wp_ajax_*`, REST routes (`permission_callback`, never `__return_true` for writes).
  `admin-post.php` and `admin-ajax.php` are reachable by any logged-in user, including
  WooCommerce customers. "It's only linked from an admin page" is not protection.
  A nonce alone is not authorisation: most DC plugins today verify the nonce and skip
  `current_user_can()` in AJAX handlers. New and touched handlers do both.
- Capability: the plugin's page and settings use the `CAPABILITY` of its settings class
  (`manage_options` by default, `manage_woocommerce` for plugins meant for shop managers, DCP-016);
  `manage_options` for the license key and dangerous tools; `manage_woocommerce` for AJAX and REST of
  WooCommerce features. Same capability on the menu entry and in the callback.
- **(decided)** AI abilities (DCP-020): nothing is registered at access level `off`;
  only a person in wp-admin (Digital Challenge → AI assistant) raises the level (the guard refuses abilities,
  REST, AJAX, cron and WP-CLI); `read_changes` ends after 24 hours unless a person chose and
  confirmed "permanently", checked on every request (fail closed). Every write ability needs the
  preview and the `preview_token`, and saves through the change log (DCP-019). No ability reads a
  secret's value or changes credentials, the license key or the access level.
- Nonce values are read as `sanitize_text_field( wp_unslash( $_POST['...'] ?? '' ) )` before
  `wp_verify_nonce()`, or use `check_ajax_referer()` / `check_admin_referer()`.
- `wp_ajax_nopriv_*` only when guests must reach it (checkout, public form); the spec says why,
  and the handler validates the order/email itself and is rate-limited where it is abusable.
- Every AJAX action, nonce action, REST namespace and query var is prefixed with the plugin
  prefix (no bare `installments_change`, `autofill_invoice_fields`).
- Webhooks from third parties: per-site secret compared with `hash_equals()`, safe to replay,
  answer fast, do the work in Action Scheduler.
- Input: `wp_unslash()` then sanitize (`sanitize_text_field`, `absint`, `wc_clean`, allowlists).
  Output: escape late (`esc_html`, `esc_attr`, `esc_url`, `wp_kses`).
- SQL: always `$wpdb->prepare()` with placeholders (never variables interpolated into the string
  passed to `prepare()`, never quoted `'%d'`); `LIKE` values through `$wpdb->esc_like()`; table
  names only from `$wpdb->prefix` + constants.
- Secrets (API keys, tokens): `autoload = false`, encrypted at rest when possible, never echoed in
  full, never logged, never in URLs, never sent anywhere but their own API.
- Outbound HTTP: `wp_remote_*` with timeout, TLS verification on, backoff on 429/5xx, bounded
  retries, rate limits respected.
- Idempotency and races: anything triggered by webhooks or cron must be safe to run twice and
  safe to run at the same time as itself (webhook + cron together, double click, retry). Use an
  atomic lock (`add_option` with autoload off, or a unique DB row), not a read-then-write check.
- License or feature gates: gated code does not load and its hooks do not run without a valid
  entitlement.
- Data loss: an API error, an expired license or a failed job never deletes or overwrites local
  data. Log, keep the old value, retry later.
- File writes: paths never come from input, no writes into public folders without an
  `index.php` and a random name, uploaded types are allowlisted.
- No heavy work reachable by unauthenticated or low-privilege requests.
- `wp_safe_redirect()` instead of `wp_redirect()`.
- A flag in the query string after a redirect (e.g. "settings saved"): the redirect URL carries
  a nonce made for that purpose (`wp_create_nonce( '<prefix>_saved' )`); the page shows the notice
  only when `wp_verify_nonce()` passes, reads both args with `wp_unslash()` + `sanitize_key()` and
  compares strictly (`'1' === ...`). Add the nonce arg to `removable_query_args`, so WordPress
  removes it from the address bar and a reload shows nothing. Reference:
  `DC_Licenses::is_saved_redirect()` (pattern DCP-001).
- No transients (or options) for UI state such as one-time notices (team preference): use the
  redirect flag above, or state the page can compute.
- No `eval`, `extract`, backticks, `unserialize` or shell calls (`exec`, `shell_exec`, `system`,
  `passthru`, `proc_open`, `popen`): the security sniffs block them. Where one is really needed
  (e.g. `unserialize` of the plugin's own stored data, never of a request or an API response), the
  line carries `// phpcs:ignore <sniff> -- <reason>`, and the security reviewer checks the reason.
- Uninstall clears scheduled work and removes the plugin's own data (wordpress-plugin.md →
  Uninstall and deactivation; opt-in setting only where the human decided the data is worth
  keeping). It never touches what other plugins created.
