# Skroutz XML feed: product data rules

This file holds the rules of the Skroutz XML specification for the product data that this plugin
writes. The plugin reads it for the AI ability `get-skroutz-feed-rules`, so an AI assistant can judge
what the plugin does not check itself. Each section starts with `## <Skroutz field name> {#<section id>}`.

- The field table of the Skroutz XML specification is authoritative; the XSD on the same page is outdated and ignored.
- Where the English and Greek pages differ, the Greek one is followed, except the quantity limit (English: `10000000` is valid).
- Lengths ("Max") are counted in characters, not bytes. Whether Skroutz itself counts bytes is unverified.
- Sources:
  - English: https://github.com/skroutz/developer.skroutz.gr/blob/master/source/localizable/products/xml_feed/index.en.html.md.erb
  - Greek: https://github.com/skroutz/developer.skroutz.gr/blob/master/source/localizable/products/xml_feed/index.el.html.md.erb
- Read on 2026-12-05 (last commit of the sources 2026-11-13).
- How to update: keep the section ids, update the date above, and update `Dicha_Skroutz_Feed_Node_Warnings` when a checked limit changes.

## General rules {#general}

Applies to: all fields.

- No HTML in any field of the product or of a size variation.
- One entry per Unique ID (the first one wins).
- Prices are with VAT, in euros.
- Several languages: each product once, preferably in Greek (English page: English).

Plugin checks: general.html

## Unique ID {#unique_id}

Node: `id`. Required: yes. Max: 200 characters.

- The same for the product's whole life, never reused.
- A title changed to another model disables the product.
- WooCommerce colour variations: `<parent id>-<term id>` is recommended.

Plugin checks: unique_id.required, unique_id.max_length

## Name {#name}

Node: `name`. Required: yes. Max: 300 characters.

- Contains all attributes: manufacturer, model, colour, version, condition.
- A product that is not new says so (used, refurbished, display), or it is disabled.
- No warranty, shipping, payment, gifts or offers, no marketing text.
- No size.

Plugin checks: name.required, name.max_length

## Product Link {#product_link}

Node: `link`. Required: yes. Max: 1000 characters.

- A valid URL starting with `https`.
- Not URL-encoded. Note: WordPress percent-encodes Greek slugs and the plugin does not warn about it.
- A product page, not a category or collection page.
- No session id (Greek page only).

Plugin checks: product_link.required, product_link.max_length, product_link.https

## Image Link {#image_link}

Node: `image`. Required: yes. Max: 400 characters.

- Starts with `https`; the real image file, not a script.
- No watermark or shop logo.
- Not URL-encoded.
- No "No image" placeholder (send the field empty instead).
- No borders.
- The object in the image is larger than 1000 px in at least one dimension. The plugin warns below 1000 px on the longer side.
- Publicly accessible.
- AVIF is not supported.

Plugin checks: image_link.required, image_link.max_length, image_link.https, image_link.avif, image_link.min_size

## Additional Image Link {#additional_image_link}

Node: `additional_imageurl`. Required: no (footnote 1: fashion with sizes; additional images when the shop shows them). Max: 400 characters.

- The same limits as Image Link (https, not URL-encoded, no watermark, no borders, no AVIF, larger than 1000 px in at least one dimension; the plugin warns below 1000 px on the longer side).
- At most 15 unique image links per product.

Plugin checks: additional_image_link.max_length, additional_image_link.https, additional_image_link.avif, additional_image_link.min_size, additional_image_link.max_count

## Category Name {#category_name}

Node: `category`. Required: yes. Max: 250 characters.

- The full category path.
- Avoid ambiguous categories (for example "Printers & Scanners").

Plugin checks: category_name.required, category_name.max_length

## Price {#price}

Node: `price_with_vat`. Required: yes. Max: 2 decimals.

- With VAT, the same for everyone, with no conditions, in euros.

Plugin checks: price.required, price.format

## VAT Rate {#vat_rate}

Node: `vat`. Required: yes. Max: 2 decimals.

- `0`, or a number between `1` and `100`.

Plugin checks: vat_rate.required, vat_rate.range

## Availability {#availability}

Node: `availability`. Required: yes. Max: 60 characters.

- One of these values (the texts are Greek and must be exact):
  - `Άμεσα διαθέσιμο`: handed to the courier within 1 working day.
  - `Διαθέσιμο από 1 έως 3 ημέρες`: handed to the courier within up to 2 working days.
  - `Διαθέσιμο από 4 έως 6 ημέρες`: up to 6 working days.
  - `Διαθέσιμο από 7 έως 12 ημέρες`: up to 12 working days.
- Working days are Monday to Friday, without holidays; the transit time comes on top.

Plugin checks: availability.required, availability.allowed_value

## Manufacturer {#manufacturer}

Node: `manufacturer`. Required: yes. Max: 100 characters.

- Also in the name.
- The real manufacturer, not the brand an accessory is made for (a Belkin case for iPhone: Belkin).

Plugin checks: manufacturer.required, manufacturer.max_length

## MPN / ISBN {#mpn}

Node: `mpn`. Required: yes. Max: 80 characters.

- Required for all categories.
- Books: the ISBN.

Plugin checks: mpn.required, mpn.max_length

## EAN / Barcode {#ean}

Node: `ean`. Required: yes. Max: 13 characters.

- Type Integer: digits only.
- Required for all categories.
- One unique EAN per retail product.

Plugin checks: ean.required, ean.max_length, ean.digits

## Size {#size}

Node: `size`. Required: no (footnote 1: fashion with sizes). Max: 500 characters.

- Comma separated; `1/2` for halves; ranges with `-`; two sizes with `/`.
- Not in the name.
- Only clothing, footwear and standard sizes, never dimensions or colours.
- A sized product without it is not classified.

Plugin checks: size.max_length

## Weight {#weight}

Node: `weight`. Required: no (footnote 2: shops with weight shipping rules). Max: none stated.

- In grams, or with `kg`.

Plugin checks: none

## Shipping Costs {#shipping_costs}

Node: `shipping_costs`. Required: no. Max: a decimal number.

- Independent of weight and location, otherwise empty.
- `0` means free shipping.
- If it is wrong for one product, it is removed for all products.
- Used for redirection billing only.

Plugin checks: shipping_costs.format

## Color {#color}

Node: `color`. Required: no (footnote 3: all fashion). Max: 100 characters.

- The colour shown in the image.
- One colour per entry; other colours are other entries.

Plugin checks: color.max_length

## Description {#description}

Node: `description`. Required: yes. Max: 10000 characters.

- Required for all categories.

Plugin checks: description.required, description.max_length

## Quantity {#quantity}

Node: `quantity`. Required: yes. Max: 8 characters.

- An integer `>= 0` and `<= 10000000`. The value `10000000` is valid: the English page says "less or equal"; the Greek page says "μικρότερες", and the English one was decided to be right. Do not flag it.
- `0` when out of stock.
- With sizes: the sum of the sizes.

Plugin checks: quantity.required, quantity.range

## Season {#season}

Node: `season`. Required: no. Max: 100 characters.

- The season associated with the product. Useful for fashion and seasonal items. Example: `SS26`.
- Product level only.

Plugin checks: season.max_length

## Size Fit {#size_fit}

Node: `size_fit`. Required: no. Max: 100 characters.

- The fit type of the product. Applicable to fashion/apparel items. Example: `regular`.
- Product level only.

Plugin checks: size_fit.max_length

## Author {#author}

Node: `author`. Required: no. Max: 255 characters.

- The author of the product. Useful for books and publications. Example: `J.K. Rowling`.
- Product level only.
- A Specifications entry for it is ignored.

Plugin checks: author.max_length

## Country of Origin {#country_of_origin}

Node: `country_of_origin`. Required: no. Max: 255 characters.

- The country where the product was manufactured. Example: `Greece`.
- Product level only. No allowed values or format are stated.
- A Specifications entry for it is ignored.

Plugin checks: country_of_origin.max_length

## Outlet {#outlet}

Node: `outlet`. Required: no. Max: 1 character (the table's value).

- Indicates whether the product is an outlet item. Allowed values: `Y`, `N`, `Yes`, `No`. Example: `Y`.
- The length 1 and the values `Yes` and `No` contradict each other; the plugin writes only `Y`, never `N`, which meets
  both. A simple product gets `<outlet>Y</outlet>` at top level. A product with size variations gets no outlet node
  on its entry; each size `<variation>` gets `Y` from its own value, else the product's. A colour entry without sizes
  is outlet when all its variations say so, not when all say not, else as its product.
- It can also be set per size variation (see Variation Outlet).

Plugin checks: outlet.yes_no

## Expiration Date {#expiration_date}

Node: `expiration_date`. Required: no. Max: 255 characters.

- The expiration date of the product. Useful for perishable goods, cosmetics, and supplements. Recommended format:
  `YYYY-MM-DD`. Example: `2026-12-31`.
- Product level only: a size variation has no such node.

Plugin checks: expiration_date.max_length, expiration_date.date_format

## Specifications {#specifications}

Node: `specifications`, one `spec` per specification (`<spec name="...">value</spec>`). Required: no. Max: none stated.

- Skroutz (EN, EL): arbitrary product-specific attributes as key-value pairs, the product attributes that no basic XML field covers. The `name` XML attribute is the name, the text is the value.
- Skroutz stores these extra attributes and may use them internally for catalogue enrichment.
- Names and values must not contain HTML notation.
- If the same `name` appears more than once, the last occurrence is taken into consideration.
- Not for information a dedicated feed field already covers (for example `manufacturer`, `mpn`, `color`, `size`, `author`, `country_of_origin`): such entries are ignored.
- Product level only: a size `<variation>` has no specifications.
- Limits on the number of specs, the length of a name or value, and how Skroutz matches a name to a dedicated field are not stated.
- The plugin writes the product attributes the shop chose (at most 10): the attribute label from Products > Attributes as the name, the product's terms joined with `, ` as the value (a value is cut to 1,024 characters), in the order of the product page, with the value in CDATA. An attribute used for variations gives each entry the value of its own variations ("Any" gives the parent's terms). An attribute is left out of an entry whose own node already holds its value (manufacturer, color, size, season, size_fit, author, country_of_origin). The node is the last one in the product.

Plugin checks: specifications.html

## Size Variations {#size_variations}

Node: `variations`. Required: no (footnote 4: recommended where sizes are required). Max: none stated.

- Only for sizes, never dimensions or colours.
- The parent product keeps every field.
- No HTML.
- The variation fields marked beta (link, MPN, EAN) are not used yet by Skroutz (the product's are) and may be removed.

Plugin checks: none

## Variation Unique ID {#variation_unique_id}

Node: `variations.variationid`. Required: yes. Max: 200 characters.

- The same rules as Unique ID.

Plugin checks: variation_unique_id.required, variation_unique_id.max_length

## Variation Availability {#variation_availability}

Node: `variations.availability`. Required: yes. Max: 100 characters.

- The same four values as Availability.

Plugin checks: variation_availability.required, variation_availability.allowed_value

## Variation Size {#variation_size}

Node: `variations.size`. Required: yes. Max: 64 characters.

- The same formats as Size.

Plugin checks: variation_size.required, variation_size.max_length

## Variation Quantity {#variation_quantity}

Node: `variations.quantity`. Required: yes. Max: 8 characters.

- The same range as Quantity: an integer `>= 0` and `<= 10000000`. The value `10000000` is valid (English page, decided over the Greek "μικρότερες"). Do not flag it.

Plugin checks: variation_quantity.required, variation_quantity.range

## Variation Price {#variation_price}

Node: `variations.price_with_vat`. Required: no. Max: 2 decimals.

- As Price.

Plugin checks: variation_price.format

## Variation Link {#variation_link}

Node: `variations.link`. Required: no (beta). Max: 2000 characters.

- As Product Link: starts with `https`, not URL-encoded (WordPress percent-encodes Greek slugs and the plugin does not warn about it).

Plugin checks: variation_link.https, variation_link.max_length

## Variation MPN {#variation_mpn}

Node: `variations.mpn`. Required: no (beta). Max: 80 characters.

- Used where the MPN identifies the variation.

Plugin checks: variation_mpn.max_length

## Variation EAN {#variation_ean}

Node: `variations.ean`. Required: no (beta). Max: 80 characters (the table's value).

- Type Integer: digits only.

Plugin checks: variation_ean.max_length, variation_ean.digits

## Variation Outlet {#variation_outlet}

Node: `variations.outlet`. Required: no (not beta). Max: 1 character (the table's value).

- Indicates whether this specific variation is an outlet item. It overrides the product-level outlet value for the
  given variation. Allowed values: `Y`, `N`, `Yes`, `No`. Example: `Y`.
- The plugin writes only `Y`, never `N`: each size variation gets `Y` when its own value says outlet, else when the
  product's does.

Plugin checks: variation_outlet.yes_no

## Other fields {#other_fields}

Not written by the plugin. Required: no.

- Wholesale Price: 2 decimals, `>= 0`, without VAT.
- InStock: deprecated.

Plugin checks: none
