<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds the values of a feed node that break an objective Skroutz rule (includes/reference/skroutz-feed-rules.md).
 *
 * Pure apart from image_sizes(). It only reads nodes; it never changes a feed value.
 */
class Dicha_Skroutz_Feed_Node_Warnings {

	/**
	 * Availability keys the Skroutz field table lists today.
	 */
	const CURRENT_AVAILABILITY_KEYS = [ '1', '2', '2.5', '3.5' ];

	/**
	 * Most distinct ids kept per group.
	 */
	const MAX_IDS = 10;

	/**
	 * Longest value kept in a hit.
	 */
	const MAX_VALUE = 100;

	/**
	 * Most unique image links per product.
	 */
	const MAX_IMAGES = 15;

	/**
	 * Attachment ids primed per query.
	 */
	const PRIME_CHUNK = 200;

	/**
	 * Smallest accepted size of the longer side of an image, in pixels.
	 */
	const MIN_IMAGE_SIDE = 1000;

	/**
	 * Largest quantity Skroutz accepts.
	 */
	const MAX_QUANTITY = 10000000;

	/**
	 * Checks of the product node: key => [ section, max length (0: none), rules ].
	 *
	 * @return array
	 */
	private static function node_fields(): array {
		$image = [ 'https', 'avif', 'min_size' ];

		return [
			'id'                  => [ 'unique_id', 200, [ 'required' ] ],
			'name'                => [ 'name', 300, [ 'required' ] ],
			'link'                => [ 'product_link', 1000, [ 'required', 'https' ] ],
			'image'               => [ 'image_link', 400, array_merge( [ 'required' ], $image ) ],
			'additional_imageurl' => [ 'additional_image_link', 400, array_merge( $image, [ 'max_count' ] ) ],
			'category'            => [ 'category_name', 250, [ 'required' ] ],
			'price_with_vat'      => [ 'price', 0, [ 'required', 'format' ] ],
			'vat'                 => [ 'vat_rate', 0, [ 'required', 'range' ] ],
			'availability'        => [ 'availability', 0, [ 'required', 'allowed_value' ] ],
			'manufacturer'        => [ 'manufacturer', 100, [ 'required' ] ],
			'mpn'                 => [ 'mpn', 80, [ 'required' ] ],
			'ean'                 => [ 'ean', 13, [ 'required', 'digits' ] ],
			'size'                => [ 'size', 500, [] ],
			'shipping_costs'      => [ 'shipping_costs', 0, [ 'format' ] ],
			'color'               => [ 'color', 100, [] ],
			'description'         => [ 'description', 10000, [ 'required' ] ],
			'quantity'            => [ 'quantity', 0, [ 'required', 'range' ] ],
			'season'              => [ 'season', 100, [] ],
			'size_fit'            => [ 'size_fit', 100, [] ],
			'author'              => [ 'author', 255, [] ],
			'country_of_origin'   => [ 'country_of_origin', 255, [] ],
			'outlet'              => [ 'outlet', 0, [ 'yes_no' ] ],
			'expiration_date'     => [ 'expiration_date', 255, [ 'date_format' ] ],
		];
	}

	/**
	 * Checks of a size variation item: key => [ section, max length (0: none), rules ].
	 *
	 * @return array
	 */
	private static function item_fields(): array {
		return [
			'variationid'    => [ 'variation_unique_id', 200, [ 'required' ] ],
			'availability'   => [ 'variation_availability', 0, [ 'required', 'allowed_value' ] ],
			'size'           => [ 'variation_size', 64, [ 'required' ] ],
			'quantity'       => [ 'variation_quantity', 0, [ 'required', 'range' ] ],
			'price_with_vat' => [ 'variation_price', 0, [ 'format' ] ],
			'link'           => [ 'variation_link', 2000, [ 'https' ] ],
			'mpn'            => [ 'variation_mpn', 80, [] ],
			'ean'            => [ 'variation_ean', 80, [ 'digits' ] ],
			'outlet'         => [ 'variation_outlet', 0, [ 'yes_no' ] ],
		];
	}

	/**
	 * Lists every rule id check_node() can return.
	 *
	 * @return string[]
	 */
	public static function rule_ids(): array {
		$ids = [ 'general.html' ];
		foreach ( [ self::node_fields(), self::item_fields() ] as $fields ) {
			foreach ( $fields as $config ) {
				list( $section, $max, $rules ) = $config;
				if ( $max > 0 ) {
					$ids[] = $section . '.max_length';
				}
				foreach ( $rules as $rule ) {
					$ids[] = $section . '.' . $rule;
				}
			}
		}

		$ids[] = 'specifications.html';

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Reads the width, height and mime type of attachments, priming their caches in chunks.
	 *
	 * @param int[] $attachment_ids Attachment ids.
	 *
	 * @return array url => { width, height, mime }
	 */
	public static function image_sizes( array $attachment_ids ): array {
		$ids = array_values(
			array_unique(
				array_filter(
					array_map( 'intval', $attachment_ids ),
					static function ( $id ) {
						return $id > 0;
					}
				)
			)
		);

		foreach ( array_chunk( $ids, self::PRIME_CHUNK ) as $chunk ) {
			_prime_post_caches( $chunk, false, true );
		}

		$sizes = [];
		foreach ( $ids as $id ) {
			$url = wp_get_attachment_url( $id );
			if ( ! is_string( $url ) ) {
				continue;
			}
			$meta          = wp_get_attachment_metadata( $id );
			$meta          = is_array( $meta ) ? $meta : [];
			$sizes[ $url ] = [
				'width'  => (int) ( $meta['width'] ?? 0 ),
				'height' => (int) ( $meta['height'] ?? 0 ),
				'mime'   => (string) get_post_mime_type( $id ),
			];
		}

		return $sizes;
	}

	/**
	 * Checks one product node and its size variation items.
	 *
	 * @param array $node              The feed node.
	 * @param array $image_sizes       url => { width, height, mime }.
	 * @param int   $only_variation_id Check only the item of this variation (0: all).
	 *
	 * @return array Hits { rule, section, field, id, value }.
	 */
	public function check_node( array $node, array $image_sizes = [], int $only_variation_id = 0 ): array {
		$id   = $this->read( $node['id'] ?? null, 'id' );
		$hits = $this->check_fields( $node, self::node_fields(), '', $id, $image_sizes );

		$unique = [];
		foreach ( array_merge( [ $node['image'] ?? null ], $this->images( $node ) ) as $url ) {
			$url = $this->read( $url, 'additional_imageurl' );
			if ( '' !== $url ) {
				$unique[ $url ] = true;
			}
		}
		if ( count( $unique ) > self::MAX_IMAGES ) {
			$hits[] = $this->hit( 'additional_image_link.max_count', 'additional_image_link', 'additional_imageurl', $id, count( $unique ) );
		}

		$items = is_array( $node['variations'] ?? null ) ? $node['variations'] : [];
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$item_id = $this->read( $item['variationid'] ?? null, 'variationid' );
			if ( $only_variation_id > 0 && (int) $item_id !== $only_variation_id ) {
				continue;
			}
			array_push( $hits, ...$this->check_fields( $item, self::item_fields(), 'variations.', $item_id, $image_sizes ) );
		}

		return $hits;
	}

	/**
	 * Groups the hits of many nodes by rule and field.
	 *
	 * @param array $nodes             Feed nodes.
	 * @param array $image_sizes       url => { width, height, mime }.
	 * @param int   $only_variation_id Check only the item of this variation (0: all).
	 *
	 * @return array Groups { rule, section, field, message, value, count, ids }.
	 */
	public function for_nodes( array $nodes, array $image_sizes = [], int $only_variation_id = 0 ): array {
		$groups = [];
		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}
			foreach ( $this->check_node( $node, $image_sizes, $only_variation_id ) as $hit ) {
				$key = $hit['rule'] . '|' . $hit['field'];
				if ( ! isset( $groups[ $key ] ) ) {
					$groups[ $key ] = [
						'rule'    => $hit['rule'],
						'section' => $hit['section'],
						'field'   => $hit['field'],
						'message' => $this->message( $hit['rule'] ),
						'value'   => $hit['value'],
						'count'   => 0,
						'ids'     => [],
					];
				}
				++$groups[ $key ]['count'];
				if ( count( $groups[ $key ]['ids'] ) < self::MAX_IDS && ! in_array( $hit['id'], $groups[ $key ]['ids'], true ) ) {
					$groups[ $key ]['ids'][] = $hit['id'];
				}
			}
		}

		return array_values( $groups );
	}

	/**
	 * Runs the checks of one node or item, in its key order (missing required fields last).
	 */
	private function check_fields( array $data, array $fields, string $prefix, string $id, array $image_sizes ): array {
		$hits = [];
		$keys = array_keys( $data );
		foreach ( $fields as $key => $config ) {
			if ( ! in_array( $key, $keys, true ) && in_array( 'required', $config[2], true ) ) {
				$keys[] = $key;
			}
		}

		foreach ( $keys as $key ) {
			if ( 'variations' === $key ) {
				continue;
			}
			if ( 'specifications' === $key && '' === $prefix ) {
				array_push( $hits, ...$this->check_specifications( $data[ $key ], $id ) );
				continue;
			}
			$field  = $prefix . $key;
			$config = $fields[ $key ] ?? null;
			$values = 'additional_imageurl' === $key ? $this->images( $data ) : [ $data[ $key ] ?? null ];

			foreach ( $values as $raw ) {
				$value = $this->read( $raw, (string) $key );
				if ( $config ) {
					array_push( $hits, ...$this->check_value( $config, $field, $id, $value, $image_sizes ) );
				}
				if ( is_scalar( $raw ) && 1 === preg_match( '/<\/?[a-z][a-z0-9]*\b[^>]*>/i', $value ) ) {
					$hits[] = $this->hit( 'general.html', 'general', $field, $id, $value );
				}
			}
		}

		return $hits;
	}

	/**
	 * Checks the pairs of the specifications: HTML in a name or a value.
	 *
	 * @param mixed $specs The name => value map of the node.
	 */
	private function check_specifications( $specs, string $id ): array {
		$hits = [];
		if ( ! is_array( $specs ) ) {
			return $hits;
		}
		foreach ( $specs as $name => $raw ) {
			$name  = $this->read( (string) $name, null );
			$value = $this->read( $raw, null );
			if ( 1 === preg_match( '/<\/?[a-z][a-z0-9]*\b[^>]*>/i', $name . ' ' . $value ) ) {
				$hits[] = $this->hit( 'specifications.html', 'specifications', 'specifications', $id, $name . ': ' . $value );
			}
		}

		return $hits;
	}

	/**
	 * Runs the rules of one value.
	 */
	private function check_value( array $config, string $field, string $id, string $value, array $image_sizes ): array {
		list( $section, $max, $rules ) = $config;

		$hits = [];
		$add  = function ( string $check, $shown ) use ( &$hits, $section, $field, $id ) {
			$hits[] = $this->hit( $section . '.' . $check, $section, $field, $id, $shown );
		};

		if ( '' === $value ) {
			if ( in_array( 'required', $rules, true ) ) {
				$add( 'required', null );
			}

			return $hits;
		}

		$length = mb_strlen( $value );
		if ( $max > 0 && $length > $max ) {
			$add( 'max_length', $length );
		}
		if ( in_array( 'https', $rules, true ) && 0 !== stripos( $value, 'https://' ) ) {
			$add( 'https', $value );
		}
		if ( in_array( 'digits', $rules, true ) && 1 !== preg_match( '/^\d+$/', $value ) ) {
			$add( 'digits', $value );
		}
		if ( in_array( 'format', $rules, true ) ) {
			$pattern = 'shipping_costs' === $section ? '/^\d+(\.\d+)?$/' : '/^\d+(\.\d{1,2})?$/';
			if ( 1 !== preg_match( $pattern, $value ) ) {
				$add( 'format', $value );
			}
		}
		if ( in_array( 'range', $rules, true ) && ! $this->in_range( $section, $value ) ) {
			$add( 'range', $value );
		}
		if ( in_array( 'allowed_value', $rules, true ) && ! in_array( $value, $this->allowed_availability(), true ) ) {
			$add( 'allowed_value', $value );
		}
		if ( in_array( 'yes_no', $rules, true ) && ! in_array( $value, [ 'Y', 'N', 'Yes', 'No' ], true ) ) {
			$add( 'yes_no', $value );
		}
		if ( in_array( 'date_format', $rules, true ) && ! Dicha_Skroutz_Feed_Field_Formats::is_date( $value ) ) {
			$add( 'date_format', $value );
		}
		if ( in_array( 'avif', $rules, true ) ) {
			$path = (string) wp_parse_url( $value, PHP_URL_PATH );
			if ( 'image/avif' === ( $image_sizes[ $value ]['mime'] ?? '' ) || '.avif' === strtolower( substr( $path, -5 ) ) ) {
				$add( 'avif', $value );
			}
		}
		if ( in_array( 'min_size', $rules, true ) && isset( $image_sizes[ $value ] ) ) {
			$width  = (int) ( $image_sizes[ $value ]['width'] ?? 0 );
			$height = (int) ( $image_sizes[ $value ]['height'] ?? 0 );
			if ( $width > 0 && $height > 0 && max( $width, $height ) < self::MIN_IMAGE_SIDE ) {
				$add( 'min_size', $width . 'x' . $height );
			}
		}

		return $hits;
	}

	/**
	 * Tells whether a vat rate or a quantity is valid.
	 */
	private function in_range( string $section, string $value ): bool {
		if ( 'vat_rate' === $section ) {
			if ( 1 !== preg_match( '/^\d+(\.\d{1,2})?$/', $value ) ) {
				return false;
			}
			$number = (float) $value;

			return ! ( $number > 0 && $number < 1 ) && $number <= 100;
		}

		return 1 === preg_match( '/^\d+$/', $value ) && (float) $value <= self::MAX_QUANTITY;
	}

	/**
	 * The availability texts Skroutz lists today.
	 *
	 * @return string[]
	 */
	private function allowed_availability(): array {
		$options = Dicha_Skroutz_Feed_Availability::get_options();
		$texts   = [];
		foreach ( self::CURRENT_AVAILABILITY_KEYS as $key ) {
			if ( isset( $options[ $key ] ) ) {
				$texts[] = (string) $options[ $key ];
			}
		}

		return $texts;
	}

	/**
	 * The additional image values of a node as a list.
	 *
	 * @return array
	 */
	private function images( array $node ): array {
		$images = $node['additional_imageurl'] ?? [];

		return is_array( $images ) ? array_values( $images ) : [ $images ];
	}

	/**
	 * Reads a value as the XML writes it.
	 *
	 * @param mixed       $value     Raw value.
	 * @param string|null $node_name The node key of the value; null for a specification name or value, which is only cleaned.
	 */
	private function read( $value, ?string $node_name ): string {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		return null === $node_name ? Dicha_Skroutz_Feed_Xml_Text::clean( $value ) : Dicha_Skroutz_Feed_Xml_Text::as_written( $node_name, $value );
	}

	/**
	 * Builds a hit; a string value is cut to MAX_VALUE characters.
	 *
	 * @param mixed $value Value shown.
	 */
	private function hit( string $rule, string $section, string $field, string $id, $value ): array {
		return [
			'rule'    => $rule,
			'section' => $section,
			'field'   => $field,
			'id'      => $id,
			'value'   => is_string( $value ) ? mb_substr( $value, 0, self::MAX_VALUE ) : $value,
		];
	}

	/**
	 * A short English text for a rule.
	 */
	private function message( string $rule ): string {
		$messages = [
			'required'      => 'A required field is empty.',
			'max_length'    => 'The value is longer than Skroutz allows.',
			'https'         => 'The link does not start with https://.',
			'digits'        => 'The value must contain digits only.',
			'format'        => 'The number has a wrong format.',
			'range'         => 'The number is outside the range Skroutz allows.',
			'allowed_value' => 'The value is not one of the availability texts Skroutz lists.',
			'yes_no'        => 'The value is not Y, N, Yes or No.',
			'date_format'   => 'The date is not in the format YYYY-MM-DD that Skroutz recommends.',
			'avif'          => 'AVIF images are not supported by Skroutz.',
			'min_size'      => 'The image is smaller than 1000 px on its longer side.',
			'max_count'     => 'More than 15 unique images.',
			'html'          => 'The value contains HTML.',
		];
		$check    = substr( (string) strrchr( $rule, '.' ), 1 );

		return $messages[ $check ] ?? $rule;
	}
}
