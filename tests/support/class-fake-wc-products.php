<?php
/**
 * Fake WooCommerce product classes for unit tests that run without WooCommerce.
 *
 * Each class is declared only when the real one is missing. A fake is built from an array of
 * properties (keys below, all optional); a getter returns what the array holds or a plain default.
 *
 *   id, name, parent_id, permalink, image_id, gallery (int[]), short_description, description,
 *   meta (array), sku, weight, price, backorder (bool), managing_stock (bool), stock_quantity,
 *   in_stock (bool), stock_status, attributes (array), taxable (bool), tax_class, category_ids (int[]), tag_ids (int[]),
 *   global_unique_id, date_modified (UTC timestamp or null), children (int[]),
 *   variations (WC_Product_Variation[]), variation_attributes (array)
 */

if ( ! class_exists( 'WC_DateTime', false ) ) {
	class WC_DateTime extends DateTime {
	}
}

if ( ! class_exists( 'WC_Product', false ) ) {
	class WC_Product {

		/**
		 * @var string
		 */
		protected $type = 'simple';

		/**
		 * @var array
		 */
		protected $props;

		public function __construct( array $props = [] ) {
			$this->props = $props + [
				'id'                   => 0,
				'name'                 => '',
				'parent_id'            => 0,
				'permalink'            => '',
				'image_id'             => 0,
				'gallery'              => [],
				'short_description'    => '',
				'description'          => '',
				'meta'                 => [],
				'sku'                  => '',
				'weight'               => '',
				'price'                => '10',
				'backorder'            => false,
				'managing_stock'       => false,
				'stock_quantity'       => null,
				'in_stock'             => true,
				'stock_status'         => 'instock',
				'attributes'           => [],
				'taxable'              => true,
				'tax_class'            => '',
				'category_ids'         => [],
				'global_unique_id'     => '',
				'date_modified'        => null,
				'children'             => [],
				'variations'           => [],
				'variation_attributes' => [],
			];
		}

		public function get_id() {
			return (int) $this->props['id'];
		}

		public function get_type() {
			return $this->type;
		}

		public function get_name() {
			return $this->props['name'];
		}

		public function get_parent_id() {
			return (int) $this->props['parent_id'];
		}

		public function get_permalink() {
			return $this->props['permalink'];
		}

		public function get_image_id() {
			return $this->props['image_id'];
		}

		public function get_gallery_image_ids() {
			return $this->props['gallery'];
		}

		public function get_short_description() {
			return $this->props['short_description'];
		}

		public function get_description() {
			return $this->props['description'];
		}

		public function get_meta( $key = '', $single = true, $context = 'view' ) {
			return $this->props['meta'][ $key ] ?? '';
		}

		public function get_sku( $context = 'view' ) {
			return $this->props['sku'];
		}

		public function get_weight() {
			return $this->props['weight'];
		}

		public function get_price() {
			return $this->props['price'];
		}

		public function is_on_backorder( $qty = 0 ) {
			return (bool) $this->props['backorder'];
		}

		public function managing_stock() {
			return (bool) $this->props['managing_stock'];
		}

		public function get_stock_quantity() {
			return $this->props['stock_quantity'];
		}

		public function is_in_stock() {
			return (bool) $this->props['in_stock'];
		}

		public function get_stock_status() {
			return $this->props['stock_status'];
		}

		public function get_attributes() {
			return $this->props['attributes'];
		}

		public function get_attribute( $attribute ) {
			return '';
		}

		public function is_taxable() {
			return (bool) $this->props['taxable'];
		}

		public function get_tax_class() {
			return $this->props['tax_class'];
		}

		public function get_category_ids() {
			return $this->props['category_ids'];
		}

		public function get_tag_ids( $context = 'view' ) {
			return $this->props['tag_ids'];
		}

		public function get_global_unique_id() {
			return $this->props['global_unique_id'];
		}

		public function get_date_modified() {
			return null === $this->props['date_modified'] ? null : new WC_DateTime( '@' . (int) $this->props['date_modified'] );
		}

		public function get_children() {
			return $this->props['children'];
		}

		public function is_type( $type ) {
			return is_array( $type ) ? in_array( $this->type, $type, true ) : $this->type === $type;
		}
	}
}

if ( ! class_exists( 'WC_Product_Attribute', false ) ) {
	/**
	 * Built from an array: name (the taxonomy name for a taxonomy attribute, e.g. pa_yliko), taxonomy (bool),
	 * variation (bool, used for variations).
	 */
	class WC_Product_Attribute {

		/**
		 * @var array
		 */
		private $props;

		public function __construct( array $props = [] ) {
			$this->props = $props + [
				'name'      => '',
				'taxonomy'  => true,
				'variation' => false,
			];
		}

		public function get_name() {
			return $this->props['name'];
		}

		public function is_taxonomy() {
			return (bool) $this->props['taxonomy'];
		}

		public function get_taxonomy() {
			return $this->is_taxonomy() ? $this->props['name'] : '';
		}

		public function get_variation() {
			return (bool) $this->props['variation'];
		}
	}
}

if ( ! class_exists( 'WC_Product_Simple', false ) ) {
	class WC_Product_Simple extends WC_Product {
		protected $type = 'simple';
	}
}

if ( ! class_exists( 'WC_Product_Variable', false ) ) {
	class WC_Product_Variable extends WC_Product {
		protected $type = 'variable';

		public function get_available_variations( $return = 'array' ) {
			return $this->props['variations'];
		}

		public function get_variation_attributes() {
			return $this->props['variation_attributes'];
		}
	}
}

if ( ! class_exists( 'WC_Product_Variation', false ) ) {
	class WC_Product_Variation extends WC_Product {
		protected $type = 'variation';

		public function get_variation_attributes( $with_prefix = true ) {
			return $this->props['variation_attributes'];
		}
	}
}
