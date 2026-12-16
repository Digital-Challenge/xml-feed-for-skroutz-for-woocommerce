# Cost check of spec 016 (task 5)

Local site, fixture `create 1000 variable 10 fields` (1,000 parents, 10,000 one-variation groups), option
`["dcperffit","color"]`. Base = merge-base `7086aaf`; task 3 = `131d67a`; HEAD = `a494bf3` (task 4). Medians of 3 fresh
processes, spec 013's command.

Feed counts (`grep -o '<spec ' | wc -l`): D_A = 2 and D_B = 0 (demo products, before the fixture). Every tenth fixture
product has no image and is not in the feed, so 900 parents x 10 entries = 9,000 nodes: expected (A) 18,000 + 2 = 18,002
(measured 18,002), (B) 9,000 + 0 (measured 9,000).

Microbenchmark (branch): `us_values` 113.9 (limit 150), `us_group` 2.8 (limit 20).

| Run | queries | growth MB | maxrss MB | seconds |
|---|---|---|---|---|
| base, Color `[]` | 21,965 | 350.5 | 712.8 | 35.60 |
| task 3, (A) Color `[]` | 21,965 | 353.6 | 740.1 | 35.76 |
| base, Color `["color"]` | 21,965 | 350.5 | 718.3 | 37.67 |
| task 3, (B) Color `["color"]` | 21,965 | 350.8 | 732.3 | 37.87 |
| HEAD (task 4), (C) Color `[]` | 21,965 | 353.6 | 699.9 | 35.91 |

Against the limits:

| Check | Measured | Limit |
|---|---|---|
| (A) queries | base + 0 | ≤ base + 3 |
| (A) growth | base + 3.1 MB | ≤ base + 8 MB |
| (A) maxrss | base + 27.3 MB | ≤ base + 40 MB |
| (B) queries | base + 0 | ≤ base + 3 |
| (B) growth | base + 0.3 MB | ≤ base + 3 MB |
| (B) maxrss | base + 14.0 MB | ≤ base + 25 MB |
| (C) maxrss HEAD vs base, Color `[]` | 699.9 vs 712.8 MB (−12.9 MB) | ≤ base |

All limits hold. Byte for byte of task 4 (option missing, merge-base against HEAD, without `<created_at>`): no
difference; requirement 12's diff prints only the `loadXML` and `'expiration_date'` lines. The fixture was deleted
(marker count 0), Color restored to `["color"]`, the option `dicha_skroutz_feed_specifications` deleted.
