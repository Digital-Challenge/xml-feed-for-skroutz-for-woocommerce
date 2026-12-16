# Coding style and working habits (Digital Challenge)

Source: the team's "Generic AI/Agent Guidelines" (formerly `.junie/guidelines.md`). Every agent,
Junie included, reads the plugin's `AGENTS.md` and these files. Where this file and `wordpress-plugin.md` / `security.md`
differ, those two win. Inside an existing plugin, its own style wins over both for naming and
structure, never for formatting (see Formatting).

## Safe and reversible

- Small, incremental changes over big refactors. No breaking changes unless the spec asks.
- Keep the plugin's existing patterns, naming and structure.
- Never remove code "because it looks unused" without searching for its usages (hooks, filters,
  templates, other DC plugins, client child themes).
- Unsure → ask, or propose 2 to 3 options with trade-offs.

## Formatting

Our own files only: the plugin's PHP, JS and CSS. Never vendored or generated code (`vendor/`,
`dc-update/`, `lib/`, `includes/shared/`, `node_modules/`, `languages/`, minified files): we never
edit those by hand and never reformat them. `.pot`, `.po`, `.mo`, `.l10n.php` are not checked.

- Write in the house style from the start, as PhpStorm formats with the repo's `.editorconfig`
  (the same file in every DC repo, pattern DCP-002): tabs for indentation, short arrays `[]`
  (never `array()`), WordPress spacing inside parentheses in PHP (`foo( $a )`, `if ( $x )`),
  aligned `=` and `=>` in a block, `else` on a new line.
- What matters most are the PHP conventions (`[]`, spacing). A stray space or a misaligned line
  is not worth a review round or an extra agent run.
- Lines you write or touch follow the house style, whatever the rest of the file looks like.
  Don't reformat lines you didn't change; a whole-plugin reformat is its own commit, in a PR that
  holds only it and the docblocks pass (DCP-003, DCP-015).
  Legacy formatting is never a "deviation kept on purpose" in `AGENTS.md`.
- One check at the end of your work, on the PHP files you changed:
  `composer lint -- <changed PHP files>` and fix what it reports on
  your lines. In a repo that had the DCP-003 reformat you may run `tools/vendor/bin/phpcbf --standard=.phpcs.xml.dist` on those
  files first; in one that did not, don't (it would reformat lines you did not touch).

## PHP

- **(decided)** Every DC plugin runs unchanged on PHP 7.4 up to 8.6 (`Requires PHP:
  7.4`). The sure check of 7.4 syntax is `php -l` under PHP 7.4: the `PHP lint` workflow of every repo
  runs it on 7.4 and on the latest PHP at each push (pattern DCP-008). PHPStan with `phpVersion`
  70400 reports most 8.x syntax too.
  PHPCompatibility 9.x of the template does NOT know PHP 8 syntax, so a clean `composer lint`
  proves nothing about it: write 7.4 code from the start.
- So 7.4 syntax only: typed properties, arrow functions, `??=`, `?Type`, `: void` are fine. Not
  allowed: union types, `mixed`, `static` return type, `match`, nullsafe `?->`, named arguments,
  constructor promotion, `readonly`, enums, `never`, first-class callables `foo(...)`, `new` in
  default values, `throw` as an expression, a trailing comma in a parameter list.
  `str_contains()` / `str_starts_with()` / `str_ends_with()` only when the plugin's
  `Requires at least` is 5.9 or later (WordPress polyfills them from 5.9).
- And nothing that newer PHP deprecates: declare every property (no dynamic properties), `?Type
  $x = null` instead of `Type $x = null`, `{$var}` instead of `${var}` in strings, no `null` to
  internal functions that expect a string (`trim( (string) $x )`), `#[\ReturnTypeWillChange]` on
  methods of internal interfaces (`ArrayAccess`, `Countable`, `Iterator`, `JsonSerializable`) that
  have no return type (the attribute is a comment for 7.4), `(int)` / `(bool)` / `(float)` instead
  of `(integer)` / `(boolean)` / `(double)`, no backticks for shell commands.
- **(decided)** A docblock on every method and function of our own code (never
  `vendor/`, `tools/vendor/`, `dc-update/`, `lib/`, `includes/shared/` or other dependencies), public or
  private. A method you work in that has none, or misses a `@param` / `@return`, gets it from you,
  even if you did not change it; a one-time pass over the whole plugin is pattern DCP-015. The
  docblock says what it does in one or two lines, `@param` with type and a short description, `@return`
  with type and what it means. No `@return void`: write `: void` on the declaration line instead.
  No `@since`, except where it really helps (a new filter or action, a new compatibility
  declaration).
- New methods: return and parameter types on the declaration line everywhere PHP 7.4 allows
  (`: void`, `: string`, `: array`, `: ?int`, `: bool`); none when several types are possible (no
  `mixed` or unions in 7.4).
  Careful with EXISTING methods: a new return type on a public or protected method breaks any class
  outside the plugin that overrides it without one (fatal), and a strict parameter or return type
  on a hook callback throws a `TypeError` when another plugin passes or expects something else. Existing
  methods get types only where they are certain: private methods whose body proves the type, other
  methods only when nothing outside the plugin extends the class or calls them with other values;
  otherwise only the docblock.
- Method groups in a class are separated by a banner comment:
  ```php
  /**
   *****************************
   ***** TITLE IN ALL CAPS *****
   *****************************
   */
  ```
- WordPress APIs over raw PHP: `wp_remote_get()` / `wp_remote_post()` for HTTP, the WP
  filesystem helpers (`wp_mkdir_p()`, `WP_Filesystem`, `wp_upload_dir()`) for files.
- Errors are returned as `WP_Error` (code + translated message), not thrown as
  `\Exception` / `\Throwable`. Catch third-party exceptions at the boundary and convert them.
  Exception: messages of AI abilities are for the agent and stay in English, like their labels
  and descriptions (DCP-020).
- Orders: compatible with HPOS and with legacy `wp_posts` storage (see wordpress-plugin.md).
- Coexistence: assume many plugins run together. No broad filters that change every page or
  every admin screen; scope by screen, post type or context. Feature-detect optional
  dependencies (`class_exists()`, `function_exists()`, `defined()`).
- Scheduling: Action Scheduler for new work. Existing WP-Cron jobs stay until someone has a
  reason to touch them.

## Single-file plugins

Allowed only for a small plugin with no settings page, no license key and no updates (e.g. a
client-specific tweak), up to about 300 lines, still with the DC header, prefix, `WPINC` guard
and text domain. As soon as it needs one of those, it moves to the WPPB structure.

## JavaScript

- No build step and no framework: jQuery 3 + WordPress APIs (admin-ajax, REST where the plugin
  already uses it). No IE11 support.
- One file per screen / feature / module; no single huge `admin.js`.
- **(decided)** jQuery, because WordPress ships it and it is easier for humans to read and
  extend. Vanilla JS only after asking the human, with the reason (e.g. a real performance gain).
- **(decided)** Every file is wrapped in jQuery's ready handler:
  ```js
  jQuery(function($) {
  	'use strict';
  	// ...
  });
  ```
  It runs when the DOM is ready (the old `(function($){ ... })(jQuery);` ran at once). New files use
  it; an existing file switches when it is touched, after checking that nothing in it must run
  before the DOM is ready (code other scripts call right away, `wp.hooks` filters registered for
  scripts that run earlier). If something must, keep that part outside the ready handler.
- `const` / `let`, never `var`.
- Event delegation (`$(document).on('click', '.dc-x', ...)`) on screens whose content changes
  through AJAX.
- Enqueue only on the screens that need it (`admin_enqueue_scripts` + `$hook_suffix`), dependency
  `jquery`, version and `defer` as wordpress-plugin.md → Assets says, data via `wp_localize_script()`
  / `wp_add_inline_script()`.
- Performance matters: no polling loops, debounce input handlers, cache jQuery selections, touch
  the DOM in batches.

## i18n and output

- The plugin's own text domain everywhere.
- Escape by context: `esc_html()` / `esc_html__()` for text, `esc_attr()` for attributes,
  `esc_url()` for URLs, `wp_kses_post()` for intended HTML.
- A `/* translators: */` comment right before every translatable string with placeholders,
  describing each placeholder.

## Documentation

- Docblocks on every method and function (PHP → docblocks); a short comment where the code is
  surprising (compatibility workarounds, third-party quirks).
- A new setting has a stable option key, a documented default and sanitized input / escaped
  output.
- Code, comments and docblocks, commit messages, specs and `docs/developer.md` in English; the
  client's and the support guides (`docs/user-guide.md`, `docs/support-agent.md`) in Greek. No
  emojis in code or output.

## Verification before "done"

- The repo's gates where they exist (AGENTS.md → Quality gates: security sniffs on the changed PHP
  files, `composer analyse`, `composer test`). They
  are blocking, also for agents that are not Claude (Junie).
- At least one manual check written in the QA checklist: the admin page / shortcode / endpoint
  loads, escaping and translations do not break markup.
- Never against production sites, production credentials or production third-party APIs.
