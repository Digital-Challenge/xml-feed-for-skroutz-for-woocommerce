<?php
/**
 * Shared stubs of the optional fields tests (spec 013): WordPress functions of the value source and
 * small product builders. Use in a Dicha_Skroutz_Feed_Test_Case after calling stub_field_functions().
 */

use Brain\Monkey\Functions;

require_once __DIR__ . '/class-fake-wc-products.php';

trait Dicha_Skroutz_Feed_Field_Stubs {

	/**
	 * Taxonomies that exist.
	 *
	 * @var string[]
	 */
	protected array $taxonomies = [];

	/**
	 * Term names: product id => taxonomy => names (as stored, HTML-escaped).
	 *
	 * @var array<int, array<string, string[]>>
	 */
	protected array $terms = [];

	/**
	 * Post meta: product id => key => value.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	protected array $post_meta = [];

	/**
	 * Calls of wc_get_object_terms(): each [ id, taxonomy, field ].
	 *
	 * @var array<int, array>
	 */
	protected array $term_calls = [];

	/**
	 * Calls of get_post_meta(): each [ id, key, single ].
	 *
	 * @var array<int, array>
	 */
	protected array $meta_calls = [];

	/**
	 * Options as stored.
	 *
	 * @var array<string, mixed>
	 */
	protected array $options = [];

	protected function stub_field_functions(): void {
		$this->taxonomies = [];
		$this->terms      = [];
		$this->post_meta  = [];
		$this->term_calls = [];
		$this->meta_calls = [];
		$this->options    = [];

		Functions\stubs(
			[
				'__'                   => null,
				'wc_clean'             => static function ( $value ) {
					return is_array( $value ) ? array_map( 'wc_clean', $value ) : trim( strip_tags( (string) $value ) );
				},
				'sanitize_text_field'  => static function ( $value ) {
					return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $value ) ) );
				},
				// The real function percent-encodes non-ASCII letters; this does the same for the key.
				'sanitize_title'       => static function ( $title ) {
					return strtolower( rawurlencode( (string) $title ) );
				},
				'wp_specialchars_decode' => static function ( $text, $quote_style = ENT_NOQUOTES ) {
					return htmlspecialchars_decode( (string) $text, $quote_style );
				},
			]
		);
		Functions\when( 'taxonomy_exists' )->alias(
			function ( $taxonomy ) {
				return in_array( $taxonomy, $this->taxonomies, true );
			}
		);
		Functions\when( 'wc_get_object_terms' )->alias(
			function ( $id, $taxonomy, $field = 'all' ) {
				$this->term_calls[] = [ $id, $taxonomy, $field ];

				$stored = $this->terms[ $id ][ $taxonomy ] ?? [];
				if ( ! is_array( $stored ) ) {
					return $stored;
				}

				// A fixture holds a string (the name) or a term object; the code asks for objects or for names.
				return array_map(
					static function ( $term ) use ( $field ) {
						if ( 'name' === $field ) {
							return is_object( $term ) ? $term->name : $term;
						}

						return is_object( $term ) ? $term : (object) [
							'slug' => $term,
							'name' => $term,
						];
					},
					$stored
				);
			}
		);
		Functions\when( 'get_post_meta' )->alias(
			function ( $id, $key = '', $single = false ) {
				$this->meta_calls[] = [ $id, $key, $single ];

				return $this->post_meta[ $id ][ $key ] ?? '';
			}
		);
		Functions\when( 'get_option' )->alias(
			function ( $option, $default = false ) {
				return array_key_exists( $option, $this->options ) ? $this->options[ $option ] : $default;
			}
		);
	}

	/**
	 * A product with the given taxonomy attributes: taxonomy name => used for variations (bool).
	 */
	protected function product_with_attributes( array $attributes = [], string $type = 'simple', int $id = 370 ): WC_Product {
		$built = [];
		foreach ( $attributes as $taxonomy => $variation ) {
			$built[ sanitize_title( $taxonomy ) ] = new WC_Product_Attribute(
				[
					'name'      => $taxonomy,
					'variation' => $variation,
				]
			);
		}

		return $this->make_product( $type, [ 'id' => $id, 'attributes' => $built ] );
	}

	/**
	 * A term object as wc_get_object_terms() returns it (slug and name; the name as stored, HTML-escaped).
	 */
	protected function make_term( string $slug, string $name ): stdClass {
		return (object) [
			'slug' => $slug,
			'name' => $name,
		];
	}

	protected function make_product( string $type, array $props ): WC_Product {
		if ( 'variation' === $type ) {
			return new WC_Product_Variation( $props );
		}

		return 'variable' === $type ? new WC_Product_Variable( $props ) : new WC_Product_Simple( $props );
	}

	/**
	 * A product that fails the test on any method call (nothing may be read).
	 */
	protected function untouchable_product(): WC_Product {
		return Mockery::mock( WC_Product::class );
	}

	/**
	 * A simple product whose get_meta() throws: meta must be read with get_post_meta().
	 */
	protected function product_without_get_meta( int $id = 370 ): WC_Product {
		return new class( [ 'id' => $id ] ) extends WC_Product_Simple {
			public function get_meta( $key = '', $single = true, $context = 'view' ) {
				throw new LogicException( 'get_meta() must not be called.' );
			}
		};
	}
}
