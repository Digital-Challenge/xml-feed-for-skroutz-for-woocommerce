<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where one optional feed field gets its value from: nothing, a product attribute, a product tag, a custom field,
 * the plugin's own field on the product page or a fixed text.
 *
 * A config is { source, attribute, meta_key, text }, strings only, in that order, and a fifth key `tag` when the
 * field allows the source `tag`. The value is read from the product it is given (for a variable product the parent
 * unless the caller passes a variation).
 */
class Dicha_Skroutz_Feed_Value_Source {

	const NONE                  = '';
	const ATTRIBUTE             = 'attribute';
	const META                  = 'meta';
	const TEXT                  = 'text';
	const TAG                   = 'tag';
	const PLUGIN_FIELD          = 'plugin_field';
	const FORM_ATTRIBUTE_PREFIX = 'attribute:';
	const MAX_KEY               = 255;
	const MAX_VALUE             = 1024;

	/**
	 * The sanitized config.
	 *
	 * @var array{source: string, attribute: string, meta_key: string, text: string, tag?: string}
	 */
	private $config;

	/**
	 * The meta key of the plugin's own field ('' when the field has none).
	 *
	 * @var string
	 */
	private $plugin_meta_key;

	/**
	 * The term ids a product's tag must be one of (empty when the source is not a tag).
	 *
	 * @var int[]
	 */
	private $tag_ids = [];

	/**
	 * The attribute taxonomy ('' when the source is not an attribute).
	 *
	 * @var string
	 */
	private $taxonomy = '';

	/**
	 * The key of the taxonomy in WC_Product::get_attributes().
	 *
	 * @var string
	 */
	private $attribute_key = '';

	/**
	 * Whether the taxonomy exists.
	 *
	 * @var bool
	 */
	private $taxonomy_exists = false;

	/**
	 * Sanitizes an input (the form's shape or the stored object) into a config.
	 *
	 * @param mixed    $input    The input.
	 * @param string[] $sources  The sources the field allows ('' always).
	 * @param int      $max_text Maximum characters of the text.
	 *
	 * @return array{source: string, attribute: string, meta_key: string, text: string, tag?: string}
	 */
	public static function sanitize( $input, array $sources, int $max_text ): array {
		$config = [
			'source'    => '',
			'attribute' => '',
			'meta_key'  => '',
			'text'      => '',
		];

		$with_tag = in_array( self::TAG, $sources, true );
		if ( $with_tag ) {
			$config['tag'] = '';
		}

		if ( ! is_array( $input ) ) {
			return $config;
		}

		$values = [];
		foreach ( array_keys( $config ) as $key ) {
			$values[ $key ] = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? (string) $input[ $key ] : '';
		}

		$source = $values['source'];
		if ( 0 === strpos( $source, self::FORM_ATTRIBUTE_PREFIX ) ) {
			$values['attribute'] = substr( $source, strlen( self::FORM_ATTRIBUTE_PREFIX ) );
			$source              = self::ATTRIBUTE;
		}

		$config['source']    = in_array( $source, $sources, true ) ? $source : self::NONE;
		$config['attribute'] = in_array( self::ATTRIBUTE, $sources, true ) ? mb_substr( (string) wc_clean( $values['attribute'] ), 0, self::MAX_KEY ) : '';
		$config['meta_key']  = mb_substr( (string) wc_clean( $values['meta_key'] ), 0, self::MAX_KEY );
		$config['text']      = in_array( self::TEXT, $sources, true ) ? mb_substr( sanitize_text_field( $values['text'] ), 0, $max_text ) : '';

		if ( $with_tag ) {
			$tag           = $values['tag'];
			$config['tag'] = '' !== $tag && absint( $tag ) > 0 ? (string) absint( $tag ) : '';
		}

		return $config;
	}

	/**
	 * @param array{source: string, attribute: string, meta_key: string, text: string, tag?: string} $config A sanitized config.
	 * @param string                                                                                 $plugin_meta_key The meta key of the plugin's own field, '' when the field has none.
	 */
	public function __construct( array $config, string $plugin_meta_key = '' ) {
		$this->config          = $config;
		$this->plugin_meta_key = $plugin_meta_key;

		if ( self::TAG === $config['source'] && '' !== ( $config['tag'] ?? '' ) ) {
			$tag = (int) $config['tag'];
			// WPML's own filter.
			$translated    = (int) apply_filters( 'wpml_object_id', $tag, 'product_tag', true, 'el' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			$this->tag_ids = array_values( array_unique( [ $tag, $translated ] ) );
		}

		if ( self::ATTRIBUTE === $config['source'] && '' !== $config['attribute'] ) {
			$this->taxonomy        = Dicha_Skroutz_Feed_Attributes::taxonomy( $config['attribute'] );
			$this->attribute_key   = sanitize_title( $this->taxonomy );
			$this->taxonomy_exists = taxonomy_exists( $this->taxonomy );
		}
	}

	/**
	 * The source: '', 'attribute', 'tag', 'meta', 'plugin_field' or 'text'.
	 */
	public function source(): string {
		return $this->config['source'];
	}

	/**
	 * The fixed text, '' when no source is chosen.
	 */
	public function text(): string {
		return self::NONE === $this->config['source'] ? '' : $this->config['text'];
	}

	/**
	 * The sanitized config.
	 *
	 * @return array{source: string, attribute: string, meta_key: string, text: string, tag?: string}
	 */
	public function config(): array {
		return $this->config;
	}

	/**
	 * Reads the value of the product itself (never the fixed text).
	 *
	 * @param WC_Product $product A simple product, the parent of a variable one or (meta, plugin field) a variation.
	 */
	public function read( WC_Product $product ): string {
		switch ( $this->config['source'] ) {
			case self::ATTRIBUTE:
				$value = $this->read_attribute( $product );
				break;
			case self::TAG:
				$value = $this->read_tag( $product );
				break;
			case self::META:
				$value = $this->read_meta( $product, $this->config['meta_key'] );
				break;
			case self::PLUGIN_FIELD:
				$value = $this->read_meta( $product, $this->plugin_meta_key );
				break;
			default:
				return '';
		}

		return mb_substr( trim( $value ), 0, self::MAX_VALUE );
	}

	/**
	 * The term names of the attribute, joined with a comma.
	 *
	 * @param WC_Product $product The product.
	 */
	private function read_attribute( WC_Product $product ): string {
		if ( ! $this->taxonomy_exists ) {
			return '';
		}

		$attribute = $product->get_attributes()[ $this->attribute_key ] ?? null;
		if ( ! $attribute instanceof WC_Product_Attribute || ! $attribute->is_taxonomy() ) {
			return '';
		}

		if ( $attribute->get_variation() && $product->is_type( 'variable' ) ) {
			return '';
		}

		$names = wc_get_object_terms( $product->get_id(), $this->taxonomy, 'name' );
		if ( ! is_array( $names ) ) {
			return '';
		}

		$decoded = [];
		foreach ( $names as $name ) {
			$decoded[] = wp_specialchars_decode( (string) $name, ENT_QUOTES );
		}

		return implode( ', ', $decoded );
	}

	/**
	 * 'yes' when the product has the chosen tag (or its Greek translation); a variation never has one.
	 *
	 * @param WC_Product $product The product.
	 */
	private function read_tag( WC_Product $product ): string {
		if ( [] === $this->tag_ids || $product->is_type( 'variation' ) ) {
			return '';
		}

		return [] !== array_intersect( $this->tag_ids, array_map( 'intval', $product->get_tag_ids( 'edit' ) ) ) ? 'yes' : '';
	}

	/**
	 * The custom field, with get_post_meta() (cached with the product, and fine for internal keys).
	 *
	 * @param WC_Product $product  The product (a variation reads its own meta).
	 * @param string     $meta_key The meta key.
	 */
	private function read_meta( WC_Product $product, string $meta_key ): string {
		if ( '' === $meta_key ) {
			return '';
		}

		$value = get_post_meta( $product->get_id(), $meta_key, true );

		if ( is_scalar( $value ) ) {
			return (string) $value;
		}

		if ( ! is_array( $value ) ) {
			return '';
		}

		$items = [];
		foreach ( $value as $item ) {
			if ( null === $item ) {
				continue;
			}
			if ( ! is_scalar( $item ) ) {
				return '';
			}
			if ( '' !== (string) $item ) {
				$items[] = (string) $item;
			}
		}

		return implode( ', ', $items );
	}
}
