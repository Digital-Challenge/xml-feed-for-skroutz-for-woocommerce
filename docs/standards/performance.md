# Performance rules (the performance-reviewer blocks on these)

Design for the largest client, not the first one: 50.000 products, 250.000 variations, 5.000
terms, 20.000 values per attribute, 2.000 orders/day, shared hosting without persistent object
cache, 128 MB and 20 s per Action Scheduler action. The spec's "Performance budget" may set
other numbers. The architect designs to these rules and the implementer writes to them, so the
reviewer finds nothing new.

## Database and WooCommerce

- No N+1: no `wc_get_product()`, `get_post_meta()`, `get_term()` or `wc_get_order()` inside a
  loop without priming (`_prime_post_caches`, `update_meta_cache`, `update_object_term_cache`,
  or ids first with `'return' => 'ids'` and a batched load).
- No unbounded queries: no `posts_per_page => -1`, `limit => -1`, `get_terms()` without
  `number`. Ask for ids when ids are enough.
- No `meta_query` or `LIKE` on `meta_value` at catalog scale. Use `wc_product_meta_lookup`
  (sku, stock, price), or a plugin table whose index matches the WHERE and the ORDER BY. Every
  custom table: the spec shows the query and the index that serves it.
- Orders through `wc_get_orders()`/CRUD (HPOS). Lookup by external id through an indexed column
  or a plugin table, never a meta scan.
- One `$product->save()` per product per job, not per field. Bulk inserts in chunks.
  `wp_defer_term_counting( true )` around term-heavy work.
- Large data (category trees, attribute values, mappings) never in an autoloaded option and
  never in one giant serialized option or transient: without object cache a transient is a row
  in `wp_options`.

## Jobs, memory, time

- Every Action Scheduler action does bounded work (N items, cursor in the args) and schedules
  the next chunk. Work proportional to catalog size inside one request is forbidden.
- Release objects per item, keep id lists instead of arrays of full objects, clear the runtime
  cache between chunks in long loops.
- Chunks are idempotent: a retried or duplicated action does not double the work.
- Memory in a budget, a criterion or a benchmark is the growth over the boot of the same process:
  `memory_get_usage()` right after WordPress has loaded (start of the WP-CLI command or of the
  action; on PHP 8.2+ also `memory_reset_peak_usage()` there), `memory_get_peak_usage()` at the
  end, and the difference is what the budget limits. An absolute number measures the site more than the
  code (a WordPress site with WooCommerce takes about 60 to 120 MB just to boot, depending on its
  other plugins), so the same code would pass on one site and fail on another.
- Unique actions (`as_has_scheduled_action` or the `unique` argument), small args (ids and
  cursor, never payloads), one group per plugin, one batched action instead of thousands of
  single-item actions.

## Change propagation and hooks

- `save_post`, `woocommerce_update_product`, stock and price hooks fire thousands of times
  during an ERP or CSV import. Coalesce: mark dirty (flag or dedup queue), then sync in batches.
  Never one HTTP call or one scheduled action per hook fire.
- Delta sync: send only what changed (stored hash or `date_modified` cursor). A full re-sync is
  explicit and chunked.
- Storefront: zero added queries and zero HTTP on public page loads unless the spec requires it.
  Admin: heavy work only on the plugin's own screens.

## External APIs

- Respect the documented rate limit with headroom, use batch endpoints where they exist, page
  by cursor where offset paging has a cap, back off on 429/5xx.
- The spec computes the time of a full sync at target scale: items / batch size / allowed rate.

## Admin UI with large data

- Selects with thousands of options use AJAX search (selectWoo) and pagination. Mapping screens
  paginate. Counts come from aggregate queries.
- Matching that is O(n×m) uses an index map built once.

## Logging and growth

- Log volume is bounded at target scale (no line per item at info level). Log tables, Action
  Scheduler tables and plugin tables have retention or cleanup.
