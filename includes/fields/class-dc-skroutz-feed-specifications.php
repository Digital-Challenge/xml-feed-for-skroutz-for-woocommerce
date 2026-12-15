<?php
/**
 * The Skroutz specifications: product attributes written as `<spec name="...">` (spec 016).
 *
 * @package Dicha_Skroutz_Feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the chosen attributes of a product and writes them as the Skroutz `specifications` node.
 */
class Dicha_Skroutz_Feed_Specifications {

	const OPTION     = 'dicha_skroutz_feed_specifications';
	const NODE       = 'specifications';
	const SPEC       = 'spec';
	const MAX_VALUE  = 1024;
	const MAX_CHOSEN = 10;

	/**
	 * The chosen attributes: key (sanitize_title of the taxonomy) => taxonomy.
	 *
	 * @var array<string, string>
	 */
	private $chosen = [];

	/**
	 * The name of each chosen attribute: key => label.
	 *
	 * @var array<string, string>
	 */
	private $names = [];

	/**
	 * The nodes that hold the value of an attribute themselves: key => node names.
	 *
	 * @var array<string, string[]>
	 */
	private $own_nodes;

	/**
	 * The result of the last for_group() call since values().
	 *
	 * @var array|null
	 */
	private $last_group = null;

	/**
	 * @param string[]                $slugs     The attribute slugs the shop chose.
	 * @param array<string, string[]> $own_nodes The result of own_nodes().
	 */
	public function __construct( array $slugs, array $own_nodes ) {
		$this->own_nodes = $own_nodes;

		foreach ( self::slugs( $slugs ) as $slug ) {
			$taxonomy = Dicha_Skroutz_Feed_Attributes::taxonomy( $slug );
			if ( taxonomy_exists( $taxonomy ) ) {
				$this->chosen[ sanitize_title( $taxonomy ) ] = $taxonomy;
			}
		}

		if ( [] === $this->chosen ) {
			return;
		}

		$labels = [];
		foreach ( (array) wc_get_attribute_taxonomies() as $row ) {
			if ( is_object( $row ) && isset( $row->attribute_name, $row->attribute_label ) ) {
				$labels[ 'pa_' . $row->attribute_name ] = (string) $row->attribute_label;
			}
		}

		foreach ( $this->chosen as $key => $taxonomy ) {
			$name = isset( $labels[ $taxonomy ] ) ? self::clean( wp_specialchars_decode( $labels[ $taxonomy ], ENT_QUOTES ) ) : '';

			$this->names[ $key ] = '' === $name ? substr( $taxonomy, 3 ) : $name;
		}
	}

	/**
	 * The chosen slugs, cleaned: trimmed strings, no duplicates, at most MAX_CHOSEN.
	 *
	 * @param mixed $raw The stored or posted value.
	 * @return string[]
	 */
	public static function slugs( $raw ): array {
		if ( ! is_array( $raw ) ) {
			return [];
		}

		$slugs = [];
		foreach ( $raw as $item ) {
			if ( ! is_scalar( $item ) ) {
				continue;
			}

			$slug = trim( (string) $item );
			if ( '' === $slug ) {
				continue;
			}

			$key = sanitize_title( Dicha_Skroutz_Feed_Attributes::taxonomy( $slug ) );
			if ( ! isset( $slugs[ $key ] ) ) {
				$slugs[ $key ] = $slug;
			}
		}

		return array_slice( array_values( $slugs ), 0, self::MAX_CHOSEN );
	}

	/**
	 * The slugs stored in the option.
	 *
	 * @return string[]
	 */
	public static function stored_slugs(): array {
		return self::slugs( get_option( self::OPTION, [] ) );
	}

	/**
	 * The nodes that take an attribute's value themselves, by attribute key.
	 *
	 * @param array $options The creator's options.
	 * @return array<string, string[]>
	 */
	public static function own_nodes( array $options ): array {
		$own = [];

		foreach ( [ 'manufacturer', 'color', 'size' ] as $node ) {
			if ( ! isset( $options[ $node ] ) || ! is_array( $options[ $node ] ) ) {
				continue;
			}

			foreach ( $options[ $node ] as $slug ) {
				self::add_own( $own, $slug, $node );
			}
		}

		$configs = $options['optional_fields'] ?? [];
		if ( is_array( $configs ) ) {
			foreach ( $configs as $field => $config ) {
				if ( is_array( $config ) && 'attribute' === ( $config['source'] ?? '' ) ) {
					self::add_own( $own, $config['attribute'] ?? '', (string) $field );
				}
			}
		}

		return $own;
	}

	/**
	 * Adds a node to the list of an attribute.
	 *
	 * @param array<string, string[]> $own  The list.
	 * @param mixed                   $slug The attribute slug.
	 * @param string                  $node The node name.
	 */
	private static function add_own( array &$own, $slug, string $node ): void {
		if ( ! is_string( $slug ) || '' === trim( $slug ) ) {
			return;
		}

		$key = sanitize_title( Dicha_Skroutz_Feed_Attributes::taxonomy( trim( $slug ) ) );
		if ( ! isset( $own[ $key ] ) || ! in_array( $node, $own[ $key ], true ) ) {
			$own[ $key ][] = $node;
		}
	}

	/**
	 * Control characters (tab and line breaks too) to spaces, trimmed.
	 *
	 * @param string $text The text.
	 */
	private static function clean( string $text ): string {
		return Dicha_Skroutz_Feed_Xml_Text::clean( str_replace( [ "\t", "\n", "\r" ], ' ', $text ) );
	}

	/**
	 * The chosen attributes of a product (a simple product or a variable product's parent), in the product's order.
	 *
	 * @param WC_Product $product The product.
	 * @return array<string, array{name: string, value: string, terms: array<string, string>}>
	 */
	public function values( WC_Product $product ): array {
		$this->last_group = null;
		if ( [] === $this->chosen ) {
			return [];
		}

		$variable = $product->is_type( 'variable' );
		$values   = [];
		foreach ( $product->get_attributes() as $key => $attribute ) {
			if ( ! isset( $this->chosen[ $key ] ) || ! $attribute instanceof WC_Product_Attribute || ! $attribute->is_taxonomy() ) {
				continue;
			}

			$names = [];
			$terms = [];
			foreach ( (array) wc_get_object_terms( $product->get_id(), $attribute->get_name() ) as $term ) {
				$name = wp_specialchars_decode( (string) $term->name, ENT_QUOTES );

				$names[] = $name;
				if ( $variable ) {
					$terms[ (string) $term->slug ] = $name;
				}
			}

			$value = self::clean( implode( ', ', $names ) );
			if ( '' === $value ) {
				continue;
			}
			if ( mb_strlen( $value ) > self::MAX_VALUE ) {
				$value = mb_substr( $value, 0, self::MAX_VALUE );
			}

			$values[ $key ] = [
				'name'  => $this->names[ $key ],
				'value' => $value,
				'terms' => $variable && $attribute->get_variation() ? $terms : [],
			];
		}

		return $values;
	}

	/**
	 * The `specifications` node of an entry: the values without those whose own node has a value.
	 *
	 * @param array<string, array{name: string, value: string, terms: array<string, string>}> $values    The values.
	 * @param array                                                                             $node_data The entry's nodes so far.
	 * @return array{specifications?: array<int|string, string>}
	 */
	public function nodes( array $values, array $node_data ): array {
		$map = [];
		foreach ( $values as $key => $item ) {
			foreach ( $this->own_nodes[ $key ] ?? [] as $node ) {
				if ( isset( $node_data[ $node ] ) && is_scalar( $node_data[ $node ] ) && '' !== trim( (string) $node_data[ $node ] ) ) {
					continue 2;
				}
			}

			$map[ $item['name'] ] = $item['value'];
		}

		return [] === $map ? [] : [ self::NODE => $map ];
	}

	/**
	 * The `specifications` node of a simple product.
	 *
	 * @param WC_Product $product   The product.
	 * @param array      $node_data The entry's nodes so far.
	 * @return array{specifications?: array<int|string, string>}
	 */
	public function for_node( WC_Product $product, array $node_data ): array {
		return $this->nodes( $this->values( $product ), $node_data );
	}

	/**
	 * The `specifications` node of one entry of a variable product: its own variations' values.
	 *
	 * @param array<string, array{name: string, value: string, terms: array<string, string>}> $parent_values    The parent's values.
	 * @param WC_Product[]                                                                      $group_variations The variations of the entry.
	 * @param array                                                                             $node_data        The entry's nodes so far.
	 * @return array{specifications?: array<int|string, string>}
	 */
	public function for_group( array $parent_values, array $group_variations, array $node_data ): array {
		$values = [];
		foreach ( $parent_values as $key => $item ) {
			if ( ! isset( $this->chosen[ $key ] ) ) {
				continue;
			}

			if ( [] !== $item['terms'] ) {
				$slugs = [];
				foreach ( $group_variations as $variation ) {
					$slugs[] = (string) ( $variation->get_attributes()[ $key ] ?? '' );
				}

				if ( in_array( '', $slugs, true ) ) {
					$value = $item['value'];
				} else {
					$names = [];
					foreach ( array_unique( $slugs ) as $slug ) {
						if ( isset( $item['terms'][ $slug ] ) ) {
							$names[] = $item['terms'][ $slug ];
						}
					}
					$value = self::clean( implode( ', ', $names ) );
				}

				if ( '' === $value ) {
					continue;
				}
				$item['value'] = $value;
			}

			$values[ $key ] = $item;
		}

		$result = $this->nodes( $values, $node_data );
		if ( null !== $this->last_group && $this->last_group === $result ) {
			return $this->last_group;
		}
		$this->last_group = $result;

		return $result;
	}

	/**
	 * Writes the `<specifications>` node into a product node. Keeps no reference to the XML.
	 *
	 * @param SimpleXMLElement           $product_node The product's node.
	 * @param array<int|string, string>  $specs        Name => value.
	 * @param bool                       $cdata        Write the values as CDATA.
	 */
	public static function write_xml( SimpleXMLElement $product_node, array $specs, bool $cdata ): void {
		$pairs = [];
		foreach ( $specs as $name => $value ) {
			if ( ! is_scalar( $value ) ) {
				continue;
			}

			$name  = self::clean( (string) $name );
			$value = self::clean( (string) $value );
			if ( '' !== $name && '' !== $value ) {
				$pairs[] = [ $name, $value ];
			}
		}

		if ( [] === $pairs ) {
			return;
		}

		$node = $product_node->addChild( self::NODE );
		foreach ( $pairs as $pair ) {
			if ( $cdata ) {
				$spec     = $node->addChild( self::SPEC );
				$dom_spec = dom_import_simplexml( $spec );
				$dom_spec->appendChild( $dom_spec->ownerDocument->createCDATASection( $pair[1] ) ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM property.
			} else {
				$spec = $node->addChild( self::SPEC, htmlspecialchars( $pair[1], ENT_XML1 | ENT_QUOTES, 'UTF-8' ) );
			}
			$spec->addAttribute( 'name', $pair[0] );
		}
	}
}
