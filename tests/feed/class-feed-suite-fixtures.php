<?php
/**
 * Feed scenario suite (spec 018): builds the fixture products in the local WooCommerce.
 *
 * Test code, never shipped (.distignore). Run only through WP-CLI on a local QA site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates attributes, terms, categories, tax classes, images and products with WooCommerce's own CRUD, inside
 * the transaction of the run. Every post carries the meta `_dicha_skroutz_feed_suite`; every term, attribute,
 * tax class and product slug starts with `dcs-` (R9).
 */
class Dicha_Skroutz_Feed_Suite_Fixtures {

	/**
	 * The meta every fixture post carries.
	 */
	public const MARKER = '_dicha_skroutz_feed_suite';

	/**
	 * The tax class of a product that names none.
	 */
	private const DEFAULT_TAX_CLASS = 'dcs-24';

	/**
	 * Attribute taxonomies created or found: taxonomy => attribute id.
	 *
	 * @var array<string,int>
	 */
	private array $taxonomies = [];

	/**
	 * Terms of the attribute taxonomies: taxonomy => lower-case name => [ id, slug ].
	 *
	 * @var array<string,array<string,array{0:int,1:string}>>
	 */
	private array $terms = [];

	/**
	 * Attachments by name.
	 *
	 * @var array<string,int>
	 */
	private array $images = [];

	/**
	 * The fixture names of the running scenario: name => id.
	 *
	 * @var array<string,int>
	 */
	private array $names = [];

	/**
	 * The ids of every simple product and variable parent made in the run.
	 *
	 * @var int[]
	 */
	private array $products = [];

	/**
	 * How many products and parents were given a creation date, so each is one second older than the one before.
	 *
	 * @var int
	 */
	private int $dated = 0;

	/**
	 * Starts a scenario: its names are its own.
	 *
	 * @return void
	 */
	public function begin_scenario(): void {
		$this->names = [];
	}

	/**
	 * Keeps the fixture names a scenario's build returned.
	 *
	 * @param array<string,int> $names Name => id.
	 *
	 * @return void
	 */
	public function remember( array $names ): void {
		$this->names = $names;
	}

	/**
	 * The id of a fixture of the running scenario.
	 *
	 * @param string $name The fixture name.
	 *
	 * @return int
	 */
	public function id( string $name ): int {
		if ( ! isset( $this->names[ $name ] ) ) {
			throw new RuntimeException( 'the scenario has no fixture named "' . $name . '"' );
		}

		return $this->names[ $name ];
	}

	/**
	 * The id of a term of an attribute taxonomy, by its name (the same in every scenario of the run).
	 *
	 * @param string $name The term name, any case.
	 *
	 * @return int
	 */
	public function term_id( string $name ): int {
		$found = [];

		foreach ( $this->terms as $terms ) {
			if ( isset( $terms[ mb_strtolower( $name ) ] ) ) {
				$found[] = $terms[ mb_strtolower( $name ) ][0];
			}
		}

		if ( 1 !== count( $found ) ) {
			throw new RuntimeException( 'the term name "' . $name . '" is ' . ( [] === $found ? 'unknown' : 'in more than one attribute' ) );
		}

		return $found[0];
	}

	/**
	 * Every simple product and variable parent made so far.
	 *
	 * @return int[]
	 */
	public function all_product_ids(): array {
		return $this->products;
	}

	/**
	 * Creates a global attribute and its terms when they do not exist yet, registers its taxonomy as
	 * WooCommerce does at init, and returns the taxonomy.
	 *
	 * @param string   $slug  The slug, e.g. dcs-colour (without pa_).
	 * @param string   $name  The label.
	 * @param string[] $terms The term names.
	 *
	 * @return string The taxonomy, pa_<slug>.
	 */
	public function attribute( string $slug, string $name, array $terms ): string {
		global $wc_product_attributes;

		$taxonomy = 'pa_' . wc_sanitize_taxonomy_name( $slug );

		if ( ! isset( $this->taxonomies[ $taxonomy ] ) ) {
			$id = wc_create_attribute(
				[
					'name'         => $name,
					'slug'         => $slug,
					'type'         => 'select',
					'order_by'     => 'menu_order',
					'has_archives' => false,
				]
			);

			if ( is_wp_error( $id ) ) {
				throw new RuntimeException( 'could not create the attribute ' . $slug . ': ' . $id->get_error_message() );
			}

			$created = wc_get_attribute( (int) $id );

			if ( ! $created || $taxonomy !== $created->slug ) {
				throw new RuntimeException( 'the attribute slug "' . $taxonomy . '" was changed to "' . ( $created ? $created->slug : '' ) . '" (a sanitize_title callback is still active?)' );
			}

			foreach ( wc_get_attribute_taxonomies() as $tax ) {
				if ( (int) $tax->attribute_id === (int) $id ) {
					$wc_product_attributes[ $taxonomy ] = $tax;
				}
			}

			register_taxonomy(
				$taxonomy,
				[ 'product' ],
				[
					'hierarchical' => false,
					'labels'       => [ 'name' => $name ],
					'show_ui'      => false,
					'query_var'    => true,
					'rewrite'      => false,
					'sort'         => false,
					'public'       => true,
				]
			);

			$this->taxonomies[ $taxonomy ] = (int) $id;
		}

		foreach ( $terms as $term_name ) {
			$this->term( $taxonomy, $term_name );
		}

		return $taxonomy;
	}

	/**
	 * Creates a term of an attribute taxonomy when it does not exist yet.
	 *
	 * @param string $taxonomy  The taxonomy.
	 * @param string $term_name The term name.
	 *
	 * @return void
	 */
	private function term( string $taxonomy, string $term_name ): void {
		$key = mb_strtolower( $term_name );

		if ( isset( $this->terms[ $taxonomy ][ $key ] ) ) {
			return;
		}

		$result = wp_insert_term( $term_name, $taxonomy, [ 'slug' => 'dcs-' . $term_name ] );

		if ( is_wp_error( $result ) ) {
			throw new RuntimeException( 'could not create the term ' . $term_name . ': ' . $result->get_error_message() );
		}

		$term = get_term( (int) $result['term_id'], $taxonomy );

		$this->terms[ $taxonomy ][ $key ] = [ (int) $result['term_id'], ( $term instanceof WP_Term ) ? $term->slug : '' ];
	}

	/**
	 * A product category (found when it exists), its slug starting with dcs-.
	 *
	 * @param string $name   The name.
	 * @param int    $parent The parent category id.
	 *
	 * @return int
	 */
	public function category( string $name, int $parent = 0 ): int {
		return $this->plain_term( $name, 'product_cat', $parent );
	}

	/**
	 * A product tag (found when it exists), its slug starting with dcs-.
	 *
	 * @param string $name The name.
	 *
	 * @return int
	 */
	public function tag( string $name ): int {
		return $this->plain_term( $name, 'product_tag', 0 );
	}

	/**
	 * Finds or creates a term of a category or tag taxonomy.
	 *
	 * @param string $name     The name.
	 * @param string $taxonomy The taxonomy.
	 * @param int    $parent   The parent term id.
	 *
	 * @return int
	 */
	private function plain_term( string $name, string $taxonomy, int $parent ): int {
		$slug     = 'dcs-' . sanitize_title( $name );
		$existing = get_term_by( 'slug', $slug, $taxonomy );

		if ( $existing instanceof WP_Term ) {
			return $existing->term_id;
		}

		$result = wp_insert_term(
			$name,
			$taxonomy,
			[
				'slug'   => $slug,
				'parent' => $parent,
			]
		);

		if ( is_wp_error( $result ) ) {
			throw new RuntimeException( 'could not create ' . $taxonomy . ' ' . $name . ': ' . $result->get_error_message() );
		}

		return (int) $result['term_id'];
	}

	/**
	 * A tax class with one rate for Greece (found when it exists).
	 *
	 * @param string   $slug      The class slug, e.g. dcs-24.
	 * @param string   $rate      The rate in percent.
	 * @param string[] $postcodes Rate in percent => postcode, for more rates of the class that apply to one postcode only.
	 *
	 * @return string The slug.
	 */
	public function tax_class( string $slug, string $rate, array $postcodes = [] ): string {
		if ( in_array( $slug, WC_Tax::get_tax_class_slugs(), true ) ) {
			return $slug;
		}

		$class = WC_Tax::create_tax_class( strtoupper( $slug ), $slug );

		if ( is_wp_error( $class ) ) {
			throw new RuntimeException( 'could not create the tax class ' . $slug . ': ' . $class->get_error_message() );
		}

		WC_Tax::_insert_tax_rate(
			[
				'tax_rate_country'  => 'GR',
				'tax_rate_state'    => '',
				'tax_rate'          => $rate,
				'tax_rate_name'     => 'VAT',
				'tax_rate_priority' => 1,
				'tax_rate_compound' => 0,
				'tax_rate_shipping' => 1,
				'tax_rate_order'    => 0,
				'tax_rate_class'    => $slug,
			]
		);

		foreach ( $postcodes as $postcode_rate => $postcode ) {
			$id = WC_Tax::_insert_tax_rate(
				[
					'tax_rate_country'  => 'GR',
					'tax_rate_state'    => '',
					'tax_rate'          => (string) $postcode_rate,
					'tax_rate_name'     => 'VAT ' . $postcode,
					'tax_rate_priority' => 1,
					'tax_rate_compound' => 0,
					'tax_rate_shipping' => 1,
					'tax_rate_order'    => 1,
					'tax_rate_class'    => $slug,
				]
			);

			WC_Tax::_update_tax_rate_postcodes( $id, $postcode );
		}

		return $slug;
	}

	/**
	 * An attachment (no file) whose URL is <uploads>/dcs/<name>.jpg.
	 *
	 * @param string $name The image name.
	 *
	 * @return int
	 */
	public function image( string $name ): int {
		if ( isset( $this->images[ $name ] ) ) {
			return $this->images[ $name ];
		}

		$id = wp_insert_attachment(
			[
				'post_mime_type' => 'image/jpeg',
				'post_title'     => 'dcs-' . $name,
				'post_name'      => 'dcs-' . sanitize_title( $name ),
				'post_status'    => 'inherit',
			],
			false,
			0,
			true
		);

		if ( is_wp_error( $id ) || ! $id ) {
			throw new RuntimeException( 'could not create the image ' . $name );
		}

		update_post_meta( $id, '_wp_attached_file', 'dcs/' . $name . '.jpg' );
		update_post_meta( $id, self::MARKER, '1' );

		$this->images[ $name ] = (int) $id;

		return (int) $id;
	}

	/**
	 * A simple product.
	 *
	 * @param array<string,mixed> $props The properties: the WC_Product setters without "set_" (name, sku,
	 *                                   regular_price, stock_quantity…), plus image, gallery (names), categories,
	 *                                   tags (ids), meta (key => value) and attributes (see product_attributes()).
	 *
	 * @return int
	 */
	public function simple( array $props ): int {
		$product = new WC_Product_Simple();

		$this->fill( $product, $props );

		$id               = $product->save();
		$this->products[] = $id;

		return $id;
	}

	/**
	 * A grouped or external product, which the feed query never takes.
	 *
	 * @param string              $type  grouped or external.
	 * @param array<string,mixed> $props The properties, as simple() (children for a grouped, product_url for an external).
	 *
	 * @return int
	 */
	public function other( string $type, array $props ): int {
		$product = 'grouped' === $type ? new WC_Product_Grouped() : new WC_Product_External();

		$this->fill( $product, $props );

		$id               = $product->save();
		$this->products[] = $id;

		return $id;
	}

	/**
	 * A variable product with its variations, synced as the product screen does.
	 *
	 * @param array<string,mixed>              $props      The parent, as simple().
	 * @param array<string,array<string,mixed>> $variations Variation name => properties, as simple() plus attributes
	 *                                                      (taxonomy => term name, '' for "Any").
	 *
	 * @return array<string,int> [ 'parent' => id, '<variation name>' => id, ... ].
	 */
	public function variable( array $props, array $variations ): array {
		global $wc_deferred_product_sync;

		$parent = new WC_Product_Variable();

		$this->fill( $parent, $props );

		$parent_id = $parent->save();
		$ids       = [ 'parent' => $parent_id ];

		foreach ( $variations as $name => $variation_props ) {
			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $parent_id );

			$variation_props['attributes'] = $this->variation_attributes( (array) ( $variation_props['attributes'] ?? [] ) );
			$variation_props              += [ 'slug' => $this->slug( (string) $name ) ];

			$this->fill( $variation, $variation_props );

			$ids[ $name ] = $variation->save();
		}

		WC_Product_Variable::sync( $parent_id );

		// The variations' saves queued the parent's sync for `shutdown`, which would write after the rollback.
		$wc_deferred_product_sync = [];

		$this->products[] = $parent_id;

		return $ids;
	}

	/**
	 * A post slug that starts with dcs-.
	 *
	 * @param string $name The name.
	 *
	 * @return string
	 */
	private function slug( string $name ): string {
		$slug = sanitize_title( $name );

		return 0 === strpos( $slug, 'dcs-' ) ? $slug : 'dcs-' . $slug;
	}

	/**
	 * Sets the properties of a product and marks it.
	 *
	 * @param WC_Product          $product The product.
	 * @param array<string,mixed> $props   The properties.
	 *
	 * @return void
	 */
	private function fill( WC_Product $product, array $props ): void {
		$props += [ 'status' => 'publish' ];

		if ( ! $product instanceof WC_Product_Variation ) {
			$props += [
				'catalog_visibility' => 'visible',
				'tax_class'          => $this->tax_class( self::DEFAULT_TAX_CLASS, '24' ),
				'slug'               => $this->slug( (string) ( $props['name'] ?? 'product' ) ),
				// The feed lists the newest first: the products of a scenario come in the order they were made.
				'date_created'       => time() - 3600 - $this->dated++,
			];
		}

		foreach ( $props as $key => $value ) {
			if ( 'image' === $key ) {
				$product->set_image_id( $this->image( (string) $value ) );
			} elseif ( 'gallery' === $key ) {
				$product->set_gallery_image_ids( array_map( [ $this, 'image' ], (array) $value ) );
			} elseif ( 'categories' === $key ) {
				$product->set_category_ids( (array) $value );
			} elseif ( 'tags' === $key ) {
				$product->set_tag_ids( (array) $value );
			} elseif ( 'meta' === $key ) {
				foreach ( (array) $value as $meta_key => $meta_value ) {
					$product->update_meta_data( (string) $meta_key, $meta_value );
				}
			} elseif ( 'attributes' === $key && ! $product instanceof WC_Product_Variation ) {
				$product->set_attributes( $this->product_attributes( (array) $value ) );
			} else {
				$product->{ 'set_' . $key }( $value );
			}
		}

		$product->update_meta_data( self::MARKER, '1' );
	}

	/**
	 * The attributes of a product.
	 *
	 * @param array<string,array<string,mixed>> $attributes Taxonomy => [ 'terms' => names, 'variation' => bool ], or
	 *                                                      a custom attribute: label => [ 'options' => values, 'variation' => bool ].
	 *
	 * @return WC_Product_Attribute[]
	 */
	private function product_attributes( array $attributes ): array {
		$list     = [];
		$position = 0;

		foreach ( $attributes as $key => $definition ) {
			$attribute = new WC_Product_Attribute();
			$attribute->set_position( $position++ );
			$attribute->set_visible( true );
			$attribute->set_variation( ! empty( $definition['variation'] ) );

			if ( isset( $this->taxonomies[ $key ] ) ) {
				$attribute->set_id( $this->taxonomies[ $key ] );
				$attribute->set_name( (string) $key );
				$attribute->set_options( array_map( fn( $term ) => $this->terms[ $key ][ mb_strtolower( (string) $term ) ][0], (array) $definition['terms'] ) );
			} else {
				$attribute->set_name( (string) $key );
				$attribute->set_options( (array) ( $definition['options'] ?? [] ) );
			}

			$list[] = $attribute;
		}

		return $list;
	}

	/**
	 * The attributes of a variation: term names become the term slugs WooCommerce stores.
	 *
	 * @param array<string,string> $attributes Taxonomy => term name ('' is "Any"), or custom name => value.
	 *
	 * @return array<string,string>
	 */
	private function variation_attributes( array $attributes ): array {
		$slugs = [];

		foreach ( $attributes as $key => $value ) {
			// The product screen stores the key sanitized, and WooCommerce reads it back that way.
			$slugs[ sanitize_title( (string) $key ) ] = ( isset( $this->taxonomies[ $key ] ) && '' !== $value )
				? $this->terms[ $key ][ mb_strtolower( $value ) ][1]
				: $value;
		}

		return $slugs;
	}
}
