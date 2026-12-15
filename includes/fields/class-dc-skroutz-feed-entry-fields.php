<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Outlet and Expiration Date of a feed entry (spec 014): what a simple product, the parent of a variable one and its
 * variations give to the nodes `outlet` and `expiration_date`, and the Outlet of a size `<variation>`.
 */
class Dicha_Skroutz_Feed_Entry_Fields {

	const FIELDS = [ 'outlet', 'expiration_date' ];

	/**
	 * The value sources of the fields that have a source.
	 *
	 * @var array<string, Dicha_Skroutz_Feed_Value_Source>
	 */
	private $sources = [];

	/**
	 * @param array<string, mixed> $configs Configs keyed by field, as Optional_Fields::stored_configs() gives them.
	 */
	public function __construct( array $configs ) {
		foreach ( self::FIELDS as $field ) {
			$config = Dicha_Skroutz_Feed_Optional_Fields::sanitize( $field, $configs[ $field ] ?? [] );

			if ( Dicha_Skroutz_Feed_Value_Source::NONE !== $config['source'] ) {
				$this->sources[ $field ] = new Dicha_Skroutz_Feed_Value_Source( $config, Dicha_Skroutz_Feed_Optional_Fields::FIELDS[ $field ]['plugin_meta'] );
			}
		}
	}

	/**
	 * Whether at least one of the two fields has a source.
	 */
	public function has_source(): bool {
		return [] !== $this->sources;
	}

	/**
	 * The values of a product: 'Y', 'N' or '' for the outlet, a date or '' for the expiration date (never read from a variation).
	 *
	 * @param WC_Product $product A simple product, the parent of a variable one or a variation.
	 *
	 * @return array{outlet: string, expiration_date: string}
	 */
	public function values( WC_Product $product ): array {
		$values = [
			'outlet'          => '',
			'expiration_date' => '',
		];

		if ( isset( $this->sources['outlet'] ) ) {
			$values['outlet'] = Dicha_Skroutz_Feed_Field_Formats::outlet( $this->sources['outlet']->read( $product ) );
		}

		if ( isset( $this->sources['expiration_date'] ) && ! $product->is_type( 'variation' ) ) {
			$values['expiration_date'] = Dicha_Skroutz_Feed_Field_Formats::date( $this->sources['expiration_date']->read( $product ) );
		}

		return $values;
	}

	/**
	 * The nodes of a set of values: the outlet only as Y, the expiration date only when set.
	 *
	 * @param array<string, string> $values As values() gives them.
	 *
	 * @return array<string, string>
	 */
	public static function nodes( array $values ): array {
		$nodes = [];

		if ( Dicha_Skroutz_Feed_Field_Formats::OUTLET_YES === ( $values['outlet'] ?? '' ) ) {
			$nodes['outlet'] = Dicha_Skroutz_Feed_Field_Formats::OUTLET_YES;
		}

		if ( '' !== ( $values['expiration_date'] ?? '' ) ) {
			$nodes['expiration_date'] = $values['expiration_date'];
		}

		return $nodes;
	}

	/**
	 * The nodes of a simple product.
	 *
	 * @param WC_Product $product The product.
	 *
	 * @return array<string, string>
	 */
	public function for_node( WC_Product $product ): array {
		return self::nodes( $this->values( $product ) );
	}

	/**
	 * Whether the outlet is read from the variations (custom field or the plugin's field).
	 */
	private function reads_variations(): bool {
		return isset( $this->sources['outlet'] )
			&& in_array( $this->sources['outlet']->source(), [ Dicha_Skroutz_Feed_Value_Source::META, Dicha_Skroutz_Feed_Value_Source::PLUGIN_FIELD ], true );
	}

	/**
	 * The outlet of an entry: what the variations of its group share when each has a value and they agree, else the parent's.
	 * For an entry without size variations (a size variation gets its own outlet from variation_outlet()).
	 *
	 * @param string       $parent_outlet   The parent's outlet, 'Y' or something else.
	 * @param WC_Product[] $group_variations The variations of the entry.
	 *
	 * @return string 'Y' or ''.
	 */
	public function group_outlet( string $parent_outlet, array $group_variations ): string {
		$fallback = Dicha_Skroutz_Feed_Field_Formats::OUTLET_YES === $parent_outlet ? Dicha_Skroutz_Feed_Field_Formats::OUTLET_YES : '';

		if ( ! $this->reads_variations() || [] === $group_variations ) {
			return $fallback;
		}

		$shared = [];
		foreach ( $group_variations as $variation ) {
			$shared[ $this->variation_value( $variation ) ] = true;
		}

		$shared = array_keys( $shared );
		if ( 1 !== count( $shared ) || '' === reset( $shared ) ) {
			return $fallback;
		}

		return Dicha_Skroutz_Feed_Field_Formats::OUTLET_YES === reset( $shared ) ? Dicha_Skroutz_Feed_Field_Formats::OUTLET_YES : '';
	}

	/**
	 * The nodes of an entry of a variable product.
	 *
	 * @param array<string, string> $parent_values As values() gives them for the parent.
	 * @param string                $group_outlet  As group_outlet() gave it.
	 *
	 * @return array<string, string>
	 */
	public function for_group( array $parent_values, string $group_outlet ): array {
		return self::nodes(
			[
				'outlet'          => $group_outlet,
				'expiration_date' => $parent_values['expiration_date'] ?? '',
			]
		);
	}

	/**
	 * The outlet of a size `<variation>`: its own value, else the parent's. Only Y is written, a variation that is not outlet gets nothing.
	 *
	 * @param WC_Product $variation     The variation.
	 * @param string     $parent_outlet The parent's outlet ('Y' or something else).
	 *
	 * @return string 'Y' or ''.
	 */
	public function variation_outlet( WC_Product $variation, string $parent_outlet ): string {
		$value = $this->reads_variations() ? $this->variation_value( $variation ) : '';

		if ( '' === $value ) {
			$value = $parent_outlet;
		}

		return Dicha_Skroutz_Feed_Field_Formats::OUTLET_YES === $value ? Dicha_Skroutz_Feed_Field_Formats::OUTLET_YES : '';
	}

	/**
	 * The outlet of one variation.
	 *
	 * @param WC_Product $variation The variation.
	 */
	private function variation_value( WC_Product $variation ): string {
		return Dicha_Skroutz_Feed_Field_Formats::outlet( $this->sources['outlet']->read( $variation ) );
	}
}
