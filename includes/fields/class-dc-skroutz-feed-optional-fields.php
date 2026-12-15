<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The optional Skroutz fields (season, size_fit, author, country_of_origin, outlet, expiration_date): their settings,
 * and the values written to a product's node for the four of `entry` false (the others: Dicha_Skroutz_Feed_Entry_Fields).
 */
class Dicha_Skroutz_Feed_Optional_Fields {

	/**
	 * Field (= node name), in node order: its option, the Skroutz limit in characters, the sources it allows, whether
	 * it is an entry field (read from variations too) and the meta key of its field on the product page.
	 */
	const FIELDS = [
		'season'            => [
			'option'      => 'dicha_skroutz_feed_season',
			'max'         => 100,
			'sources'     => [ '', 'attribute', 'meta' ],
			'entry'       => false,
			'plugin_meta' => '',
		],
		'size_fit'          => [
			'option'      => 'dicha_skroutz_feed_size_fit',
			'max'         => 100,
			'sources'     => [ '', 'attribute', 'meta' ],
			'entry'       => false,
			'plugin_meta' => '',
		],
		'author'            => [
			'option'      => 'dicha_skroutz_feed_author',
			'max'         => 255,
			'sources'     => [ '', 'attribute', 'meta' ],
			'entry'       => false,
			'plugin_meta' => '',
		],
		'country_of_origin' => [
			'option'      => 'dicha_skroutz_feed_country_of_origin',
			'max'         => 255,
			'sources'     => [ '', 'attribute', 'meta', 'text' ],
			'entry'       => false,
			'plugin_meta' => '',
		],
		'outlet'            => [
			'option'      => 'dicha_skroutz_feed_outlet',
			'max'         => 1,
			'sources'     => [ '', 'tag', 'meta', 'plugin_field' ],
			'entry'       => true,
			'plugin_meta' => Dicha_Skroutz_Feed_Product_Fields::OUTLET_META,
		],
		'expiration_date'   => [
			'option'      => 'dicha_skroutz_feed_expiration_date',
			'max'         => 255,
			'sources'     => [ '', 'meta', 'plugin_field' ],
			'entry'       => true,
			'plugin_meta' => Dicha_Skroutz_Feed_Product_Fields::DATE_META,
		],
	];

	/**
	 * The sanitized config of each field.
	 *
	 * @var array<string, array{source: string, attribute: string, meta_key: string, text: string, tag?: string}>
	 */
	private $configs = [];

	/**
	 * The value sources of the fields that have a source, in field order.
	 *
	 * @var array<string, Dicha_Skroutz_Feed_Value_Source>
	 */
	private $sources = [];

	/**
	 * Sanitizes the input of one field (the form's shape or the stored object).
	 *
	 * @param string $field The field.
	 * @param mixed  $input The input.
	 *
	 * @return array{source: string, attribute: string, meta_key: string, text: string, tag?: string}
	 */
	public static function sanitize( string $field, $input ): array {
		if ( ! isset( self::FIELDS[ $field ] ) ) {
			return Dicha_Skroutz_Feed_Value_Source::sanitize( null, [], 0 );
		}

		return Dicha_Skroutz_Feed_Value_Source::sanitize( $input, self::FIELDS[ $field ]['sources'], self::FIELDS[ $field ]['max'] );
	}

	/**
	 * The stored configs of the six fields, sanitized.
	 *
	 * @return array<string, array{source: string, attribute: string, meta_key: string, text: string, tag?: string}>
	 */
	public static function stored_configs(): array {
		$configs = [];
		foreach ( self::FIELDS as $field => $definition ) {
			$configs[ $field ] = self::sanitize( $field, get_option( $definition['option'], [] ) );
		}

		return $configs;
	}

	/**
	 * The translated label of a field.
	 *
	 * @param string $field The field.
	 */
	public static function label( string $field ): string {
		switch ( $field ) {
			case 'season':
				return __( 'Season', 'xml-feed-for-skroutz-for-woocommerce' );
			case 'size_fit':
				return __( 'Size Fit', 'xml-feed-for-skroutz-for-woocommerce' );
			case 'author':
				return __( 'Author', 'xml-feed-for-skroutz-for-woocommerce' );
			case 'country_of_origin':
				return __( 'Country of Origin', 'xml-feed-for-skroutz-for-woocommerce' );
			case 'outlet':
				return __( 'Outlet', 'xml-feed-for-skroutz-for-woocommerce' );
			case 'expiration_date':
				return __( 'Expiration Date', 'xml-feed-for-skroutz-for-woocommerce' );
		}

		return '';
	}

	/**
	 * @param array<string, mixed> $configs Configs keyed by field, as stored_configs() gives them (a filter may have changed them).
	 */
	public function __construct( array $configs ) {
		foreach ( self::FIELDS as $field => $definition ) {
			$this->configs[ $field ] = self::sanitize( $field, $configs[ $field ] ?? [] );

			if ( ! $definition['entry'] && Dicha_Skroutz_Feed_Value_Source::NONE !== $this->configs[ $field ]['source'] ) {
				$this->sources[ $field ] = new Dicha_Skroutz_Feed_Value_Source( $this->configs[ $field ] );
			}
		}
	}

	/**
	 * The sanitized config of each field.
	 *
	 * @return array<string, array{source: string, attribute: string, meta_key: string, text: string, tag?: string}>
	 */
	public function configs(): array {
		return $this->configs;
	}

	/**
	 * The values to write to a product's node, only the fields that have one, keyed by node name (the four of 013).
	 *
	 * @param WC_Product $product A simple product, or a variable product's parent.
	 *
	 * @return array<string, string>
	 */
	public function for_node( WC_Product $product ): array {
		$nodes = [];
		foreach ( $this->sources as $field => $source ) {
			if ( Dicha_Skroutz_Feed_Value_Source::TEXT === $source->source() ) {
				$value = $source->text();
			} else {
				$value = $source->read( $product );
				if ( '' === $value ) {
					$value = $source->text();
				}
			}

			if ( '' !== $value ) {
				$nodes[ $field ] = $value;
			}
		}

		return $nodes;
	}
}
