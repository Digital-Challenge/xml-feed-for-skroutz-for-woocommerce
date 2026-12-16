# Spec 017: Non-guessable feed file name

Status: approved (Theo, 2026-12-08, with his remarks applied in bf9bae9) · Size: M · Depends on: none (016 merged, PR #18; `dev` at `4d544c1`) · Branch: feature/017-non-guessable-feed-name

Plan: `docs/decisions.md` → "After spec 016: 015 on hold, the next specs (Theo, 2026-12-06)", entry "017". Reason: spec 015,
open question 4 (the shop's costs would go into a file anyone can download if they guess its URL).

## Goal
The feed file name gets a random part (`skroutz-<16 hex>.xml`, `.xml.zip`), so only Skroutz, BestPrice and whoever the
shop gives the URL to can read the feed. New installs have it from the start, with no setting. Existing installs keep
`skroutz.xml` until a person ticks "Use a private feed URL"; from then on every generation writes the new name and, until
the person clicks "Remove the old URL", the old one too, so Skroutz never gets a 404 or a stale file while the shop changes
the URL at Skroutz, BestPrice and every other marketplace that reads the feed (the page says so). The feed folder gets
an `index.php`, so servers stop listing its files. A person can change the random part (a leaked URL). Assistants see the state, never the random part, and may opt in after the person's yes.

## Out of scope
- IP access lists (Skroutz's preferred method): server configuration differs per host and BestPrice publishes no addresses.
  A redirect from the old URL: it would hand the new name to anyone who guesses the old one.
- Turning the private name off from the page or an ability (one way; support can `php wp-cli option delete` it).
- A URL in the output of `wp dicha-skroutz-xml generate` or the server-cron script; a new WP-CLI command (decision 4).
- Any change to the XML content, streaming (F-UP-013-01), Wholesale Price (015). Other DC plugins' files in the folder.

## External API facts
Skroutz XML specification, EN and EL (spec 007's sources), read 2026-12-08 with `gh api
repos/skroutz/developer.skroutz.gr/contents/<path>`, last commit of both `843ddc8` (2026-11-13):
- EN https://github.com/skroutz/developer.skroutz.gr/blob/master/source/localizable/products/xml_feed/index.en.html.md.erb
- EL https://github.com/skroutz/developer.skroutz.gr/blob/master/source/localizable/products/xml_feed/index.el.html.md.erb

| Fact | EN | EL |
|---|---|---|
| "SkroutzBot does not do basic HTTP authentication or any other kind of authentication. The preferred method is to use IP access control lists." | 107-109 | 108-110 |
| The bot reads "the feed URL", image URLs and a sample of product URLs; `User-Agent: SkroutzBot`; IP ranges, also `/ip_ranges.json` | 57-88 | 87 |
| "The xml link's domain does not matter." Nothing about the file name or path | 92 | 91 |
| A feed over 10 MB "has to be compressed (zip or gzip)": large shops give Skroutz the `.zip` URL | 42 | 39 |

UNVERIFIED: BestPrice's rules for the feed URL and its crawler addresses (no official page found, 2026-12-08; Theo:
BestPrice reads the same file); any limit on the URL's length at Skroutz or BestPrice (none stated).

Local facts, 2026-12-08 (WordPress 7.2-RC6, WooCommerce 11.3.1):
- An update never runs the activation hook: `update.php?action=activate-plugin` activates silently (`wp-admin/update.php:86`),
  and a silent `activate_plugin()` fires no `activate_<plugin>` (`wp-admin/includes/plugin.php:681-708`).
- The local Apache lists the folder: `curl http://demo-wordpress.test/wp-content/uploads/dc-export-feeds/` → 200 "Index of"
  with `skroutz.xml`, its zip and the random names of `Digital-Challenge/dc-feed-google-meta`, which writes
  `{prefix}-{id}-{token}.xml` there (`includes/shared/class-dc-feeds-core.php` → `get_xml_filename()`), adds no index file
  and deletes only its own files. Local feed: 6 entries, 11,045 B, zip 1,529 B (1.8 KB per entry, zip ≈ 14 %).
- Hard links on the local NTFS disk (PHP 8.2 CLI): `link()` works; a second `link()` to an existing name returns false and
  changes nothing; `rename()` over one name of a linked pair replaces only that name; `stat()['nlink']` and Git Bash
  `stat -c %h` give 2; `php -d disable_functions=link` makes `function_exists( 'link' )` false.
- libzip writes the zip on `close()` to its own temp file next to it and renames it: `<archive>.XXXXXX.part` in
  https://github.com/nih-at/libzip/blob/main/lib/zip_source_file_stdio_named.c (read 2026-12-08); the Windows build and
  older versions use other suffixes. A run killed there leaves `skroutz.xml.zip.<8>.tmp.<suffix>`.

## Design notes (Theo's "for the architect" points)
1. **New or existing install.** A missing option means an existing install on the old name (updates never reach the
   activation hook). The activation hook decides once, first match: the option exists (reactivation) → nothing; a file
   `skroutz-<16 hex>.xml` exists (a reinstall: uninstall keeps the files) → private with that file's random part; `last_run`
   or `skroutz.xml` exists → nothing (old name); else → private, new random part. A network activation decides only for the
   site it runs in; the others stay on the old name (safe).
2. **The old file** (decision 1): opting in gives `skroutz.xml` (and zip) the new name too, as a hard link (`link()`:
   one file, two names, no bytes copied), so the new URL works at once; while `skroutz.xml` exists every generation links it
   to the new file; "Remove the old URL" deletes that name. Every writer replaces a name by `rename()` of a temp file, never
   writes into an existing file, so a write never reaches the other name. Hosts without hard links: the generation copies
   instead, the opt-in does nothing until the next generation (performance-review fix, 2026-12-08).
3. **BestPrice, feed types:** one random part per site for every feed type (`bestprice-<key>.xml`); the page shows the
   `skroutz` URL that Skroutz and BestPrice both read. **The filter** `dicha_skroutz_feed_custom_xml_filename` is called as
   today; when it returns the feed type unchanged the random part is added, any other name is used as it is.
4. **Listing:** `index.php` (security.md: an index file and a random name), decision 5. **The URL** shows on the page
   only: the random part is the feed's only protection, so abilities never return it (decision 7); guides show
   `skroutz-<random>.xml`. **AI:** opting in changes nothing Skroutz reads (decision 2); removing the old URL and a new
   random part (decision 3) break the URL Skroutz reads: human-only buttons. **Change log:** both options in the
   registry, the key `secret`. **Uninstall:** unchanged (decision 6).
5. **The zip's entry is always `<base>.xml`:** the zip at the guessable URL must not reveal the private name.
6. **The random part** (Theo, 2026-12-08: 16 characters, not 32): 16 lowercase hex = 64 bits. Guessing it over HTTP at
   1,000 requests per second takes on average 2^63 / 1,000 s ≈ 2.9 × 10^8 years; lowercase hex has no case to get wrong on
   hosts with case-insensitive file names. It is shorter than what `get-last-errors`' `redact()` hides
   (`[A-Za-z0-9_-]{32,}`, catalogue code, not edited), so `redact()` is no guard: every ability output that can carry a
   feed file name passes `mask()` first (requirement 21).

## Decisions (Theo, 2026-12-08; also in `docs/decisions.md` → 017)
All seven questions of the draft as recommended; the remarks on the random part's length, the texts and the guides are in
Design notes 6 and requirements 16, 18, 21, 23.
1. The old file after opting in: kept and updated at every generation until a person clicks "Remove the old URL" (not
   deleted at once: a 404 at Skroutz; not kept stale; no redirect: it would reveal the new name). Cost while kept: none
   with hard links; on a host without them double disk and 3 to 17 s per run (Performance budget).
2. An assistant may opt in (`agent` true), as spec 005 decided for settings: nothing Skroutz reads changes, the preview
   says what follows, and the URL-breaking steps stay human-only.
3. Changing the random part: the human-only button "Change the private URL"; the previous URL stops at once (the answer
   to a leaked URL).
4. WP-CLI and the server-cron script print no URL (their output ends in cron mails and log files); no new command.
5. `index.php` in the shared folder on every site, also those still on `skroutz.xml` (it also hides dc-feed-google-meta's
   random names).
6. Uninstall unchanged; a reinstall takes the random part back from the file name.
7. The private URL only on the plugin's page, never through an ability (`skroutz-[hidden].xml`; DCP-020: never secrets).

## Requirements
Names (`File_Name`, `Paths`)
1. `File_Name::is_on()`: option `dicha_skroutz_feed_private_file_name` is `'yes'`. `key()`: option `dicha_skroutz_feed_file_key`
   when it matches `^[0-9a-f]{16}$`, else `''`.
2. `Paths::get_base_feed_filename( $type )` = today's `get_feed_filename()` (filter, trim, `.xml` removed). `File_Name::suffix(
   $type, $base )` = `'-' . key()` when `is_on()`, `key()` ≠ `''` and `$base === trim( $type )`, else `''`.
   `get_feed_filename()` = base + suffix; `get_old_feed_filename()` = base when the suffix ≠ `''`, else `''`;
   `get_xml_file_url( $name )` = `<uploads baseurl>/<folder>/<name>.xml`; `set_by_filter( $type )` = base ≠ `trim( $type )`.
3. `new_key()`: `bin2hex( random_bytes( 8 ) )`, `''` on an `Exception`. `ensure_key()`: when `key()` is `''`, stores
   `new_key()` (autoload off); returns `key()` ≠ `''`. `replace_key()`: stores a new key, returns the previous `key()` (`''`
   if none); `null` and nothing stored when `new_key()` is `''`. `mask( $text )`: each `key()` → `[hidden]` (none: as is).
4. One way: `pre_update_option_` of the private option → `keep_on( $value, $old_value )` = `'yes'` when `$old_value` is
   `'yes'`, else `$value`. Its `add_option_` / `update_option_` → `on_added()` / `on_updated()`: new value `'yes'` →
   `ensure_key()`.
5. `on_activation()` (Design notes 1), called by `Dicha_Skroutz_Feed_Activator::activate()` (which requires the paths and
   file-name files). Private = first the key, `update_option( key, …, false )`, then `add_option( private, 'yes', '', false )`
   (so requirement 4's hooks, where they run, find the key). Adoption: `glob( <folder><base>-*.xml )` (first 50), names
   matching `^<preg_quote( base )>-([0-9a-f]{16})\.xml$`, the newest by `filemtime()`.
6. A site updated from 1.2.4 (neither option, `skroutz.xml`, `last_run`) keeps the name `skroutz`; loading, a page view or a
   generation stores no new option.

Folder and generation (`Folder`, creator)
7. `protect( $folder )`: writes `<?php // Silence is golden.` + newline to `<folder>index.php` when missing; never overwrites,
   creates no folder; returns whether it exists after. File writes use PHP's `file_put_contents`, `link`, `copy`, `rename`
   with a `phpcs:ignore` naming the sniff and the reason, as `saveXML()`'s `rename()` (`WP_Filesystem` may need FTP
   credentials). `link()` only when `function_exists( 'link' )`, called with `@` (it warns where the filesystem has no hard
   links; the caller falls back), the `phpcs:ignore` saying so. No code writes into an existing feed file (the creator
   writes new temp files): each replaces a name by `rename()` (Design notes 2).
8. `saveXML()`: added lines `protect( $xml_location_path )` and `remove_stale_temp_files( $xml_location_path,
   $this->feed_type )` after the folder check (results unused) and, after the zip rename, `refresh_old_file(
   $xml_location_path, $this->feed_type, $filename_with_path )`: a non-empty result goes to `xml_creation_errors` and ends
   `saveXML()` (run failed, `last_run` not updated, like the other write errors). One changed line:
   `$zip->addFile( $tmp_xml_path, Dicha_Skroutz_Feed_Paths::get_base_feed_filename( $this->feed_type ) . '.xml' )`.
9. `refresh_old_file()`: old = `get_old_feed_filename( $type )`; `''` or no `<folder><old>.xml` → `''`, nothing done. Else
   temp = `<old>.xml.<8 random>.tmp`: `link( <written>, temp )`; when `link()` is missing or returns false, `copy( <written>,
   temp )` (the fallback, inside the run and its lock); then `rename( temp, <old>.xml )`. When `<written>.zip` exists, the
   same for `<old>.xml.zip`. A failure removes its temp file and returns `Could not update the old feed file: <path>`.
   After it, on the link path, `<old>.xml` and the written file are one file (`nlink` 2), the zips too.
10. `kept_old_files()`: `[]` when the suffix of `skroutz` is `''`; else, among the base of `skroutz` and each B with a
    `<folder>B-<key>.xml` (glob, first 50), those whose `<folder>B.xml` exists; unique, sorted.
11. `remove_old_files()`: `wp_delete_file()` on `B.xml` and `B.xml.zip` of each kept B; never another file (another plugin's,
    `index.php`, a private one). On the link path this removes one name; the data stays under the private name.
12. `link_to_private( $type = 'skroutz' )`: when the suffix applies and `B.xml` exists, `link( B.xml, B-<key>.xml )`, and
    `link( B.xml.zip, B-<key>.xml.zip )` when that zip exists, straight to the final names: no temp file, no copy. An existing
    target makes `link()` fail and stay unchanged, so a private file a generation wrote is never replaced (no race with a
    running generation). `link()` missing or failing: nothing is done; the private file appears at the next generation (18,
    20). Returns `private_file_exists( $type )` after. `private_file_exists( $type = 'skroutz' )`: `is_on()`, a key, and
    `<folder>B-<key>.xml` is a file. Listeners `on_option_added()` / `on_option_updated()` (priority 20, after 4): value now
    `'yes'` → `protect()` (folder exists), then `link_to_private()`.
13. `rename_to_key( $old_key )`: each `<folder>*-<old_key>.xml` and `.xml.zip` (glob, first 50) renamed to the same name
    with `key()`, deleted when it can not be renamed; returns whether no file of `$old_key` remains.
14. `generation_running()`: one prepared query, options `LIKE` `esc_like( 'dicha_skroutz_feed_generation_lock_' ) . '%'`;
    true when one holds a time younger than `Generation_Lock::STALE_AFTER`.
15. `remove_stale_temp_files( $folder, $type )`: base = `get_base_feed_filename( $type )`; `glob( <folder><base>*.tmp* )`,
    first 50; `wp_delete_file()` on each name matching `^<preg_quote( base )>(-[0-9a-f]{16})?\.xml(\.zip)?\.[A-Za-z0-9]{8}
    \.tmp(\.[A-Za-z0-9]+){0,2}$` (no spaces) whose `filemtime()` is older than `Generation_Lock::STALE_AFTER` (a younger one
    may belong to a live writer); never another file. Returns how many it deleted. The temp files of a killed run (the
    creator's, requirement 9's, libzip's) go at the first run of that feed type after they are 600 s old.

Settings page (`Url_Settings`, settings class)
16. While `! is_on()`: a first section "Feed URL", row "Private feed URL", checkbox `dicha_skroutz_feed_private_file_name`
    value `yes`, label "Use a private feed URL"; description, in this order (Theo, 2026-12-08: the URL change must be
    clear): a random part (e.g. `skroutz-<random>.xml`) lets only Skroutz, BestPrice and whoever gets the URL read the feed;
    in bold, "After saving you must change the feed URL at Skroutz, at BestPrice and at every other marketplace or service
    that reads this feed, to the new URL shown above."; the old URL keeps working and is updated until you remove it above;
    this can not be turned off. With `set_by_filter()`: instead of the checkbox "A developer filter
    (dicha_skroutz_feed_custom_xml_filename) sets the file name: no random part is added."
17. `sanitize_private_file_name( $input ): string`: truncated save → stored; stored `'yes'` → `'yes'`; `'yes'` posted →
    `'yes'`; else `''`. `register_setting()` type `string`.
18. XML Feed Tools unchanged (its URL is the current name). After its form, `render_url_box()`: the result notice (19), then
    the first match: `is_on()`, no filter, `! private_file_exists()` → "The file at this URL is created at the next generation
    (Update XML feed above)." and no button; old files kept → warning listing each old URL ("The feed is also written to
    the old URL, which anyone can guess. Change the feed URL at Skroutz, at BestPrice and at every other marketplace that
    reads this feed to the URL above; when all of them read it, remove the old URL.") and button "Remove the old URL";
    `is_on()`, no filter → "Only those you give this URL to can read the feed." and secondary button "Change the
    private URL"; a filter → the text of 16; else "Anyone who guesses this URL can read the feed. You can turn on a private
    URL in Feed URL below." Each button is its own form to `admin-post.php` (action, nonce) with `data-dicha-skroutz-confirm`
    (remove, the person's last confirmation that the URL is changed, Theo 2026-12-08: "Have you already given the new URL to
    Skroutz, BestPrice and every other marketplace that reads this feed? The old URL stops working at once. Remove it?" /
    new key: "The current URL stops working at once, and Skroutz, BestPrice and every other marketplace that reads this
    feed get an error until you give them the new one. Change it?"); `admin/js/dc-skroutz-feed-admin.js` submits it only
    after `window.confirm()` of that text returns true.
19. `handle_remove_old_file()`, `handle_new_key()`: without `Dicha_Skroutz_Feed_Settings::CAPABILITY` → `wp_die( …, 403 )`
    first; `check_admin_referer( <action> )`; `generation_running()` → `busy`. Remove: nothing kept, or
    `private_file_exists()` false (removing would leave no file) → `not_allowed`; else
    `removed`, or `remove_failed` when a file remains. New key: `! is_on()`, a filter or files kept → `not_allowed`;
    `replace_key()` null → `change_failed`; else `rename_to_key( previous )` → `changed`, or `changed_partly` (works after the
    next generation). Then `wp_safe_redirect()` to the page with `dicha_skroutz_feed_file_result=<code>` and
    `dicha_skroutz_feed_file_notice=wp_create_nonce( 'dicha_skroutz_feed_file_result' )`, `exit`; the notice shows only with a
    valid nonce (security.md → redirect flag); both args in `removable_query_args`.

Status, AI, release
20. `Agent_Status::checks()` gains `File_Status::check()` after `feed_fresh`; `details()` gains `'feed_file_name' =>
    File_Status::details()` and passes `feed_url` through `mask()`. States, first match: a filter → `off`; `! is_on()` → `off`
    ("can be guessed"); on without a key → `error` (written to the guessable name; "Change the private URL"); `B.xml` exists
    and `private_file_exists()` is false → `attention` (the private URL works after the next generation); files kept →
    `attention` (names them; remove once Skroutz, BestPrice and every other marketplace read the new URL); no `index.php`
    → `attention` (added at the next generation); else `ok`.
21. No ability returns the key (decision 7; `redact()` no longer hides it, Design notes 6). Every output that can carry a
    feed file name, path or URL passes `File_Name::mask()` before any cut: `get-status` `details.feed_url` (20);
    `get-generation-stats`: `Generation_Stats::normalise()` masks each error before `mb_substr()`; `get-last-errors`:
    `Agent_Status::failed_job_item()` masks the Action Scheduler log message before `mb_substr()` (a PHP error that failed
    the job can quote a feed file's path), and `feed_errors()` messages name no file. The rest never holds it:
    `list-settings` (secret, `null`), `list-setting-changes` (`hidden`), `update-setting` (refused), `File_Status` (old
    names only), `list-setting-values` (taxonomy settings only), the product, rules and missing-data abilities (no file
    names).
22. `README.txt` under `= Unreleased =`: "Security: The feed file name gets a random part so nobody can guess its URL: on new
    installs always, on existing shops after "Use a private feed URL" (the old URL works until they remove it). The feed
    folder gets an index.php so servers do not list it." and a "Dev:" line for the filter rule. `.pot` regenerated.
23. Docs (docs-writer, same PR; Theo, 2026-12-08: the guides must say the right things). Each guide says:
    - `docs/user-guide.md` (client, Greek): why a private URL; ticking "Use a private feed URL" and that it can not be
      undone; that the feed URL must then be changed at Skroutz, at BestPrice and at every other marketplace or service
      that reads the feed, where to copy it (the plugin's page only); "Remove the old URL" only after all of them read the
      new one (its confirm); "Change the private URL" for a leaked URL (the old one stops at once, change it everywhere
      again); new installs have a private URL from the start; the note shown until the first generation.
    - `docs/support-agent.md` (support team and AI support agents, Greek): the `get-status` check `feed_url` and each state
      of requirement 20 with what to tell the client; `details.feed_file_name` fields; that assistants see
      `skroutz-[hidden].xml`, never the random part, and send the client to the plugin's page for the URL; the random
      part is 16 lowercase hex; the files in `dc-export-feeds/` (private, kept old, `index.php`, temp files); hard links
      (one file under two names) and hosts without them (`old_file_linked` false: double disk, the URL works after the
      next generation); the filter rule; going back with `php wp-cli option delete dicha_skroutz_feed_private_file_name
      dicha_skroutz_feed_file_key` and then the URL at every marketplace again; a reinstall takes the random part back
      from the file; log lines that hold the private name (WooCommerce → Status → Logs); an assistant may opt in only
      after the person's yes, the two buttons are human-only.
    - `docs/developer.md` (English): `Dicha_Skroutz_Feed_File_Name`, `_Folder`, `_File_Status`, the two options, the
      filter rule of Design notes 3, the rename-only rule of Design notes 2 for any code that writes feed files, the
      temp-name pattern of requirement 15, `mask()` for any new ability output that can hold a file name.

## Interfaces
- `includes/class-dc-skroutz-feed-file-name.php` → `Dicha_Skroutz_Feed_File_Name` (new, static): `OPTION_PRIVATE`, `OPTION_KEY`
  (the two options), `KEY_PATTERN = '/^[0-9a-f]{16}$/'`, `MASK = '[hidden]'`; `is_on(): bool`; `key(): string`; `suffix( string
  $feed_type, string $base_name ): string`; `set_by_filter( string $feed_type = 'skroutz' ): bool`; `new_key(): string`;
  `ensure_key(): bool`; `replace_key(): ?string`; `mask( string $text ): string`; `on_activation(): void`; `keep_on( $value,
  $old_value )`; `on_added( $option, $value ): void`; `on_updated( $old_value, $value ): void`.
- `includes/class-dc-skroutz-feed-paths.php` → `Dicha_Skroutz_Feed_Paths`: `get_feed_filename()` new body; new
  `get_base_feed_filename( string $feed_type = 'skroutz' ): string`, `get_old_feed_filename( string $feed_type = 'skroutz' ):
  string`, `get_xml_file_url( string $name ): string`. `get_default_xml_file_url()` unchanged (the current name).
- `includes/class-dc-skroutz-feed-folder.php` → `Dicha_Skroutz_Feed_Folder` (new, static): `INDEX_FILE = 'index.php'`,
  `MAX_FILES = 50`; `protect( string $folder ): bool`; `is_protected(): bool`; `refresh_old_file( string $folder, string
  $feed_type, string $written_xml ): string`; `kept_old_files(): array`; `remove_old_files(): array`; `link_to_private( string
  $feed_type = 'skroutz' ): bool`; `private_file_exists( string $feed_type = 'skroutz' ): bool`; `rename_to_key( string
  $old_key ): bool`; `generation_running(): bool`; `remove_stale_temp_files( string $folder, string $feed_type ): int`
  (files deleted, `0` when none); `on_option_added( $option, $value ): void`; `on_option_updated( $old_value, $value ): void`.
  - `kept_old_files()` → `[ "bestprice", "skroutz" ]`: base names (strings) whose guessable `<base>.xml` is still written;
    `[]` when none or the random part is not in use.
  - `remove_old_files()` → `{ "removed": [ "skroutz.xml", "skroutz.xml.zip" ], "failed": [] }`: file names without path,
    deleted / still there after the attempt; both `[]` when nothing is kept.
- `includes/class-dc-skroutz-feed-file-status.php` → `Dicha_Skroutz_Feed_File_Status` (new, static): `check(): array`,
  `details(): array`.
  - `check()` → `{ "id": "feed_url", "label": "Feed URL", "state": "attention", "message": "The feed is also written to the
    old URL, which anyone can guess (skroutz.xml). …", "where": "<the plugin's page>" }`: strings, as every check.
  - `details()` → `{ "private": true, "set_by_filter": false, "private_file_ready": true, "old_urls":
    [ "https://shop.gr/wp-content/uploads/dc-export-feeds/skroutz.xml" ], "old_file_linked": true, "folder_protected": true }`:
    `private` the random part is in the `skroutz` name; `set_by_filter` a developer filter sets that name;
    `private_file_ready` `private_file_exists()` (false when not private); `old_urls` full URLs of the kept old files, `[]`
    when none; `old_file_linked` the kept `skroutz.xml` is the private file under a second name (`stat()['nlink']` ≥ 2),
    false a separate copy (host without hard links: double disk), `null` when nothing is kept; `folder_protected`
    `index.php` exists (false when the folder does not). Booleans, a boolean or null, a list of strings.
  - `get-status` `details.feed_url` → `"https://shop.gr/wp-content/uploads/dc-export-feeds/skroutz-[hidden].xml"` while the
    random part is in use, the real URL otherwise.
- `admin/class-dc-skroutz-feed-url-settings.php` → `Dicha_Skroutz_Feed_Url_Settings` (new): `ACTION_REMOVE =
  'dicha_skroutz_feed_remove_old_file'`, `ACTION_NEW_KEY = 'dicha_skroutz_feed_new_file_key'`, `RESULT_ARG`, `NOTICE_ARG`
  (requirement 19); `render_url_box(): void`; `print_section_info(): void`; `render_private_field( array $args ): void`;
  `handle_remove_old_file(): void`; `handle_new_key(): void`; `add_removable_query_args( array $args ): array`. Result codes:
  `removed`, `remove_failed`, `changed`, `changed_partly`, `change_failed`, `busy`, `not_allowed`.
- Changed: `Dicha_Skroutz_Feed_Activator::activate()`; `Dicha_Skroutz_Feed::load_dependencies()`, new private
  `define_feed_file_hooks()`; `Dicha_Skroutz_Feed_Creator::saveXML()`; `Dicha_Skroutz_Feed_Settings::register_plugin_settings()`,
  `render_plugin_settings()` (one line), new `public sanitize_private_file_name( $input ): string`;
  `Dicha_Skroutz_Feed_Settings_Registry::entries()`; `Dicha_Skroutz_Feed_Agent_Status::checks()`, `details()`,
  `failed_job_item()` (one changed line; 594 lines, +2, limit 600); `Dicha_Skroutz_Feed_Generation_Stats::normalise()`;
  `admin/js/dc-skroutz-feed-admin.js`.
- Options, autoload off, removed by `uninstall.php`'s `dicha_skroutz_feed_%`: `dicha_skroutz_feed_private_file_name` `'yes'`
  or `''` (missing = `''`); `dicha_skroutz_feed_file_key` `"9f3c2a7b1e4d6c8a"` (16 lowercase hex, 64 bits, missing =
  none). Files: `skroutz-<key>.xml`, `skroutz-<key>.xml.zip` (entry `skroutz.xml`), `index.php`; while kept, `skroutz.xml`
  and its zip (hard links to the private files; copies on a host without hard links); for a moment during a run,
  `<name>.<8 alnum>.tmp` (and libzip's `….tmp.<suffix>`), removed by requirement 15 when a killed run leaves them.
- Hooks, WordPress's only: `pre_update_option_`, `add_option_`, `update_option_` of the private option;
  `admin_post_dicha_skroutz_feed_remove_old_file`, `admin_post_dicha_skroutz_feed_new_file_key`, `removable_query_args`. No
  table, meta, Action Scheduler action, custom ability or public `dicha_skroutz_feed*` hook.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | logic: requirements 1 to 5 (off; on with a key; on with an invalid key; a filter that renames; a filter returning `skroutz.xml`; `bestprice`; `mask()`; `keep_on()`; a key made on opt-in, a valid one kept; activation: option present, a private file adopted (the newer of two), `last_run` only, `skroutz.xml` only, nothing → on with a 16-hex key); data: requirement 6 | `FileNameTest` |
| 2 | logic: requirements 7, 9 to 15 on a temp folder (index never overwritten; old file refreshed only while it exists, then `stat()['nlink']` 2 and the same bytes as the written file, zip too; error and no temp file left; kept bases; removal leaves `dc-feed-google-meta-1-x.xml`, `index.php` and private files, and the private file keeps its bytes; opt-in link: `nlink` 2 on both names, no `.tmp`, an existing private file with other bytes untouched, `private_file_exists()`; rename to a new key, an unmovable file deleted; fresh and stale lock; temp cleanup: deletes 601-s-old `skroutz.xml.<8>.tmp`, `skroutz-<key>.xml.zip.<8>.tmp.<6>.part` and a `.tmp` hard-linked to the private file (which stays intact), keeps a 60-s-old one, an old `dc-feed-google-meta-1-x.xml.<8>.tmp`, `skroutz.xml`, `index.php`) | `FeedFolderTest` |
| 3 | security: each admin-post action refuses a user without the capability (403) and a bad nonce, and changes nothing; logic: `busy`, `not_allowed` (new key while files are kept, removal with nothing kept, removal while the private file is missing); `sanitize_private_file_name()` one way and on a truncated save | `FileUrlActionsTest`, `SettingsSanitizeTest` |
| 4 | logic (what reaches the AI client): the check's state order (private file missing included), `details()` (`old_file_linked` true, false, null), `feed_url` masked, a stats error masked, a failed job's log message holding `…/skroutz-<key>.xml` returned as `…/skroutz-[hidden].xml` (and masked before the 200-character cut) | `FileStatusTest`, `GenerationStatsTest`, `AgentStatusFailedJobsTest` |

None for the form row, the box, the notices, the confirm and the registry entries (output, texts, wiring: browser QA).
`FeedFolderTest` writes real files under `sys_get_temp_dir()` (ages set with `touch()`) and removes them in `tear_down()`.
The fallback without `link()` is an acceptance criterion (`php -d disable_functions=link`): Brain Monkey can not redefine
an internal function without a `patchwork.json`, which this repo does not have.

test-engineer: yes, for `FileNameTest` and `FeedFolderTest`: they decide which file Skroutz and BestPrice read after an
update (a wrong decision is a 404 or a silently stale feed on every live shop) and what is deleted in a folder shared with
other plugins. The implementer writes the others.

## Acceptance criteria
Local site, from `C:/laragon/www/demo-wordpress`, `php wp-cli`; `$P` the plugin folder, `$F` the feed folder. Today: old
name (`skroutz.xml`, neither option). Restore at the end (Browser check, step 8).
- [ ] Task test classes, `composer analyse`, `composer lint:security -- <changed PHP files>` green.
- [ ] `git -C $P diff "$(git -C $P merge-base HEAD origin/dev)" -- admin/class-dc-skroutz-feed-creator.php | grep -E '^-[^-]'`
      prints only the `addFile` line.
- [ ] Byte for byte (testing.md → Comparing generated output), neither option: the branch's `skroutz.xml` equals the
      merge-base's without `<created_at>`; afterwards still no `dicha_skroutz_feed_private_file_name`, and `$F/index.php` exists.
- [ ] `php wp-cli plugin deactivate xml-feed-for-skroutz-for-woocommerce && php wp-cli plugin activate
      xml-feed-for-skroutz-for-woocommerce`: still neither option.
- [ ] New install, one `php wp-cli eval`: keep `dicha_skroutz_feed_last_run`, delete it and both options, filter
      `dicha_skroutz_feed_upload_folder` to an empty `dc-qa-017`, `on_activation()` → `is_on()` and a 16-hex `key()`; then
      `skroutz-<16 × a>.xml` there, both options deleted, `on_activation()` → `key()` is the 16 `a`. Restore `last_run`,
      delete both options and `dc-qa-017`.
- [ ] Hard links, before the Browser check (neither option, no `skroutz-*` in `$F`), Git Bash: `head -c 600000000
      /dev/zero > $F/skroutz.xml; head -c 80000000 /dev/zero > $F/skroutz.xml.zip`; `df -k $F` (A); `php wp-cli eval '$t =
      microtime( true ); update_option( "dicha_skroutz_feed_private_file_name", "yes" ); printf( "%.3f\n", microtime( true )
      - $t );'` prints at most `1.000` (WP-CLI's boot alone takes 3.6 to 4.8 s here, so the whole command is not timed);
      `df -k $F` (B): available space A − B < 10000 KB; `stat -c %h $F/skroutz.xml $F/skroutz-*.xml $F/skroutz.xml.zip
      $F/skroutz-*.xml.zip` prints `2` four times; no `*.tmp*` in `$F`. Then `touch -d '-20 minutes'
      $F/skroutz.xml.AbCdEfGh.tmp $F/dc-qa-017.xml.AbCdEfGh.tmp` and `php wp-cli dicha-skroutz-xml generate --type=skroutz`:
      the same `stat` prints `2` four times, `cmp $F/skroutz.xml $F/skroutz-*.xml` prints nothing, `stat -c %s
      $F/skroutz.xml` < 1000000 (the filler is gone), `skroutz.xml.AbCdEfGh.tmp` is gone, `dc-qa-017.xml.AbCdEfGh.tmp`
      stays (delete it). Restore: `php wp-cli option delete dicha_skroutz_feed_private_file_name dicha_skroutz_feed_file_key`,
      `rm $F/skroutz-*`, generate.
- [ ] No hard links: `php -d disable_functions=link wp-cli eval 'update_option( "dicha_skroutz_feed_private_file_name",
      "yes" ); echo wp_json_encode( Dicha_Skroutz_Feed_File_Status::check() );'` prints state `attention` and `ls
      $F/skroutz-*` finds nothing; `php -d disable_functions=link wp-cli dicha-skroutz-xml generate --type=skroutz`: `stat -c
      %h $F/skroutz.xml $F/skroutz-*.xml` prints `1` twice, `cmp` of the two prints nothing, `php wp-cli eval 'echo
      wp_json_encode( Dicha_Skroutz_Feed_File_Status::details() );'` has `"old_file_linked":false`. Restore as above.
- [ ] After Browser check step 4: `cmp $F/skroutz.xml $F/skroutz-<key>.xml` prints nothing, `stat -c %h` of both prints
      `2`; `unzip -l` of both zips lists `skroutz.xml`.
- [ ] Access `read_changes` (precondition the human sets). Before step 3: `get-status` check `feed_url` `off`,
      `details.feed_url` `…/skroutz.xml`; `update-setting` `private_file_name` `"yes"` previews (before `null`, after `"yes"`),
      not applied. After step 4: the check `attention`, `details.feed_url` ends `skroutz-[hidden].xml`, `old_urls`
      `[ "…/skroutz.xml" ]`; `list-settings` `feed_file_key` `secret` true, `value` null; `update-setting` `feed_file_key` →
      `dc_not_changeable`, `private_file_name` `""` → `dc_value_rejected`; `list-setting-changes` has `private_file_name`
      (via `admin`, `null` → `"yes"`) and `feed_file_key` (`hidden` `secret`). No output holds the key.

## Tasks
1. Names and the install decision (requirements 1 to 6). Files: new `includes/class-dc-skroutz-feed-file-name.php`,
   `includes/class-dc-skroutz-feed-paths.php`, `includes/class-dc-skroutz-feed-activator.php`, `includes/class-dc-skroutz-feed.php`
   (require, `define_feed_file_hooks()` with requirement 4). Tests: `FileNameTest` (test-engineer).
2. Folder and generation (requirements 7 to 15). Files: new `includes/class-dc-skroutz-feed-folder.php`,
   `admin/class-dc-skroutz-feed-creator.php` (added lines, the `addFile` line), `includes/class-dc-skroutz-feed.php` (require,
   listeners at priority 20), the test files that require the creator. Tests: `FeedFolderTest` (test-engineer); byte for
   byte; the hard-link and no-hard-link acceptance criteria.
3. Settings page and actions (requirements 16 to 19): field, sanitizer and registry entries of the settings class of DCP-016
   (`patterns/DCP-016-settings-page/admin/class-{{SLUG}}-settings.php`); the DCP-019 change log
   (`patterns/DCP-019-settings-change-log/includes/class-{{SLUG}}-change-log.php`, not edited) follows the registry. Files:
   new `admin/class-dc-skroutz-feed-url-settings.php`, `admin/class-dc-skroutz-feed-settings.php`, `-settings-registry.php`,
   `admin/js/dc-skroutz-feed-admin.js`, `includes/class-dc-skroutz-feed.php` (require, admin-post and `removable_query_args`
   hooks), `tests/unit/SettingsSanitizeTest.php`. Tests: `FileUrlActionsTest`, `SettingsSanitizeTest`.
4. Status, AI, release (requirements 20 to 22): the plugin's parts of DCP-020
   (`patterns/DCP-020-ai-abilities/includes/ai/class-{{SLUG}}-abilities.php`, not edited). Files: new
   `includes/class-dc-skroutz-feed-file-status.php`, `includes/class-dc-skroutz-feed-agent-status.php`,
   `includes/class-dc-skroutz-feed-generation-stats.php`, `includes/class-dc-skroutz-feed.php` (require), `README.txt`, the
   `.pot`. Tests: `FileStatusTest`, `GenerationStatsTest`, `AgentStatusFailedJobsTest`. Requirement 23: docs-writer, same PR.

## WooCommerce compatibility
- HPOS: not affected (no order data). Block checkout: not affected.

## Performance budget
Touches the generation path (`saveXML()`): performance-reviewer reads this (its BLOCK of 2026-12-08 is fixed by hard links
and the temp cleanup). Target (spec 016): 290,000 entries at 1.8 KB (local feed) to 2.6 KB (016's cap of 10
specifications) per entry → XML 530 to 750 MB, zip (≈ 14 %) 73 to 105 MB, together S = 603 to 855 MB; shared hosting disk
50 to 200 MB/s; no object cache; one run over the catalogue (spec 005). Decimal units.
- Every generation: 2 option reads (autoload off, ≤ 2 queries on the unique `option_name`) in `saveXML()` after the product
  loop; 2 file stats (`index.php`, the old name); 1 `glob()` of temp names (requirement 15: a handful, at most 50
  `filemtime()` and deletions). No loop over products, no memory growth, the same XML bytes.
- Generation while an old file is kept, hard links (the normal case): 2 `link()` + 2 `rename()`, metadata only: O(1), 0
  bytes, milliseconds. Disk as today: one copy of the data under two names; peak 2 × S during the write (the new temp file
  next to the current one), as today.
- Same, host without hard links (fallback): `copy()` of XML and zip inside the run and its lock (`STALE_AFTER` 600 s;
  streamed in C, outside `memory_limit`): S / 200 to S / 50 MB/s = 3 to 17 s per run with the source in the page cache (it
  was just written), up to 2 × S / 50 = 34 s cold; + S of disk while kept, peak 3 × S (1.8 to 2.6 GB) at the end of the
  copy. A full disk fails the run (requirement 8: error, `last_run` kept; the private file is already new, the old one a
  run behind). `details().old_file_linked` false tells support it is this case.
- Opting in (the form's save or the ability's apply, once): ≤ 2 `is_file()` + ≤ 2 `link()`: O(1), 0 bytes, no temp file, so
  nothing for a killed request to leave and no URL that 404s (the option and the link are made in milliseconds). Fallback:
  nothing in the request; the private URL works after the next generation (box, status), Skroutz keeps reading the old one.
- Concurrency: `link()` never replaces a name and every writer replaces names by `rename()`, so an opt-in during a run can
  not overwrite a newer private file; a run that read the options before the opt-in leaves the private file one run old.
- Temp files of killed runs (up to S, or hard links that keep a replaced file's data on disk): deleted at the next run of
  that feed type once 600 s old (requirement 15): at most one schedule interval (a day on a daily schedule).
- Page, `get-status`, handlers: one `glob()` of the shared folder (≤ 50 names), ≤ 53 `is_file()`/`stat()`; handlers + 1 query
  (lock options, fixed-prefix `LIKE`: a range on the unique `option_name` index); renames are metadata, removals ≤ 2 files
  per base (on the link path a removal frees no space: the private name keeps the data). Activation: 1 `glob()`, 2 stats, ≤
  4 option reads and writes.
- Storefront: 0. External calls: 0. Scheduled actions: none added.

## Security notes
- Two admin-post actions (logged-in only, no `nopriv`): `Dicha_Skroutz_Feed_Settings::CAPABILITY` (`manage_options`) first
  (403), then `check_admin_referer()` with each action's own nonce; a refused request changes nothing; the result flag
  carries a nonce and is removed from the address bar.
- The checkbox is on the existing `options.php` form (`settings_fields()` nonce, `option_page_capability_*`), sanitized one
  way; `pre_update_option_` keeps `'yes'` for every other writer (WP-CLI, code).
- Secret: the key. `random_bytes()`, 64 bits (16 lowercase hex, Design notes 6), autoload off, `secret` in the registry
  (null in `list-settings`, hidden in the change log, refused by `update-setting`), masked in `get-status`,
  `get-generation-stats` and `get-last-errors` (requirement 21: `redact()` does not catch 16 characters), never printed by
  WP-CLI, the server-cron script or the monitor's email. A failed write logs its path to WooCommerce → Status → Logs
  (`manage_woocommerce`): accepted, in the support guide.
- Files: no path or name comes from a request; `index.php` makes the public folder unlistable; deletions and renames
  touch only the plugin's own `<base>.xml`/`.zip` and names carrying the key. No redirect from the old URL, which stays
  public until a person removes it (as today). The opt-in link is made only after the capability and nonce, or an ability
  apply. A hard link shares the data, never the name: the private name stays unguessable, and removing the old name leaves
  the private file. The temp cleanup deletes only the running feed type's temp names (requirement 15's pattern) older than
  600 s; `link()` and `glob()` take no input from a request.

## AI abilities (MCP)
- `get-status`: check `feed_url`, details `feed_file_name`, `feed_url` masked (requirement 20). `get-last-errors`: no new
  area (a kept old URL is a state; a failed refresh is in the run's errors and the log), messages masked (requirement 21).
  `get-generation-stats`: masked.
- Registry `private_file_name`: option `dicha_skroutz_feed_private_file_name`, key null, label "Private feed URL", `enum`
  `{ "yes": "On: random part in the file name", "": "Off: guessable file name" }`, `secret` false, `sanitize`
  `sanitize_private_file_name`, `agent` true (decision 2). Description: 'Whether the feed file name has a random part
  (skroutz-<random>.xml), so that nobody can guess its URL. One way: after "yes", "" changes nothing. Turning it on gives
  the current feed the new URL too (on a few hosts only from the next generation) and keeps the old URL (skroutz.xml)
  updated at every generation, so Skroutz keeps working. After it the person must change the feed URL at Skroutz, at
  BestPrice and at every other marketplace that reads the feed, copying the new URL from the plugin\'s page (the only
  place that shows it), and then remove the old URL there (Remove the old URL). Tell the person this before asking for
  the yes. New installs have it on from the start.'
- Registry `feed_file_key`: option `dicha_skroutz_feed_file_key`, key null, label "Random part of the feed file name",
  `string`, `secret` true, `sanitize` `''`, `agent` false. Description: 'The random part of the private feed file name. Never
  shown to assistants; a person changes it on the plugin\'s page (Change the private URL).'
- No custom ability: the state is in `get-status`, opting in is `update-setting` (preview, the person's yes, change log);
  removing the old URL and changing the random part stay human-only.

## Browser check
Theo's own Chrome (Claude in Chrome), admin logged in; the AI steps of the Acceptance criteria need access `read_changes`
(the human sets it); no step lowers it. Page: http://demo-wordpress.test/wp-admin/admin.php?page=xml-feed-for-skroutz-for-woocommerce
1. "Update XML feed", then http://demo-wordpress.test/wp-content/uploads/dc-export-feeds/: no "Index of" listing.
2. Page: URL `…/dc-export-feeds/skroutz.xml`, "Anyone who guesses this URL…"; first section "Feed URL" with the unticked
   "Use a private feed URL" and its description, which says in bold that the feed URL must then be changed at Skroutz,
   BestPrice and every other marketplace or service that reads the feed.
3. Tick, Save: "Settings saved."; URL `…/skroutz-<16 hex>.xml`; a warning names `…/skroutz.xml`, tells to change the URL
   at Skroutz, BestPrice and every other marketplace, with "Remove the old URL"; no "Feed URL" section. The new URL opens
   the XML with the same `<created_at>` as `skroutz.xml`.
4. "Update XML feed": both URLs show the same, newer `<created_at>`.
5. "Remove the old URL": the browser's confirm asks "Have you already given the new URL to Skroutz, BestPrice and every
   other marketplace that reads this feed? …"; Cancel changes nothing (both URLs still open); OK → "The old URL is
   removed."; `…/skroutz.xml` and its zip give 404, the private URL opens; dc-feed-google-meta's files are still there; the box offers "Change the private URL".
6. "Change the private URL", OK: a success notice; a new random part that opens the same XML; the previous URL gives 404.
7. Reload: no notice.
8. Restore: `php wp-cli option delete dicha_skroutz_feed_private_file_name dicha_skroutz_feed_file_key`, "Update XML feed"
   (writes `skroutz.xml`), delete `skroutz-*` and `index.php` from the folder.

## Open questions
None: the seven questions of the draft are decided (Decisions, Theo, 2026-12-08).

## Follow-ups
Review findings that did not block (major, medium, minor, low) and what QA found. The supervisor writes them, a human
decides: fix now, new task, or reject. The requirements above never change because of a review.

Each one starts with its ID, `[F-UP-<spec number>-<n>]`, so that it can be named exactly. When one is fixed or rejected,
its line is removed and its ID is never used again: the `Next:` line only goes up.

- [F-UP-017-05] minor (code), kept as a follow-up (Theo, 2026-12-08): a separate `bestprice` feed type (`--type=bestprice`): the warning lists
  `…/bestprice.xml` and says "to the URL above", but the page shows only the `skroutz` private URL; after "Remove the old
  URL" `bestprice-<key>.xml` is shown nowhere (`admin/class-dc-skroutz-feed-url-settings.php:260-276`). Proposal: next to
  each kept old URL, its private URL, on the page only.
- [F-UP-017-07] minor (code): test lines 1,865 against 1,216 of production (1.53×, limit 1.5×), mostly the test-engineer's
  `FileNameTest` and `FeedFolderTest` the spec asked for.
- [F-UP-017-08] minor (code, delta review): `admin/class-dc-skroutz-feed-creator.php:1692`: when the heartbeat added by
  F-UP-017-06 finds the lock lost, `lock_lost` is not checked; `refresh_old_file()` runs and the cycle writes `last_run`.
  Very rare, no data lost. Fix: `if ( $this->lock_lost ) { return; }` after the call.
- [F-UP-017-09] minor (code, delta review): `tests/unit/UninstallTest.php:38` sets `$GLOBALS['wpdb']` and
  `WP_UNINSTALL_PLUGIN` and does not restore them; they stay for the later tests of the run.

Next: [F-UP-017-10]
