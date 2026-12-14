<?php

/**
 * Renders the feed data fields of the settings page.
 *
 * @noinspection PhpUnused
 */
class Dicha_Skroutz_Feed_Settings_Fields {

	/**
	 * A list of attribute slug/labels, ready for display in inputs.
	 *
	 * @var array $attributes_list
	 */
	private array $attributes_list = [];

	/**
	 * The installed version of WooCommerce plugin.
	 *
	 * @var string $woo_version
	 */
	private string $woo_version;

	/**
	 * The number of terms the last list query of each taxonomy returned.
	 *
	 * @var int[] $fetched_terms_count
	 */
	private array $fetched_terms_count = [];

	/**
	 * The tree of each taxonomy, built once per request (the tags filter and the Outlet tag select share it).
	 *
	 * @var array<string, array<int, string>> $taxonomy_trees
	 */
	private array $taxonomy_trees = [];

	/**
	 * Maximum terms per taxonomy in the filter lists.
	 */
	private const TERMS_CAP = 20000;


	/**
	 * Initialize the class.
	 */
	public function __construct() {
		$this->woo_version = defined( 'WC_VERSION' ) ? WC_VERSION : '6.5.0';
	}


	/**
	 * Prints the XML Settings section description.
	 */
	public function print_skroutz_settings_info(): void {
		esc_html_e( 'Choose which product information appears on the XML feed.', 'xml-feed-for-skroutz-for-woocommerce' );
	}


	/**
	 * Prints the HTML for the manufacturer field in the settings.
	 */
	public function dicha_skroutz_feed_manufacturer_callback(): void {

		$selected_values      = get_option( 'dicha_skroutz_feed_manufacturer', [] );
		$selected_lookup      = $this->get_selected_lookup( $selected_values );
		$options              = $this->prepare_attributes_list();
		$custom_brand_options = [];

		if ( ! empty( $options['custom_taxonomies'] ) ) {
			if ( isset( $options['custom_taxonomies']['pwb-brand'] ) ) {
				$custom_brand_options['pwb-brand'] = 'Perfect Brands for WooCommerce';
			}
			if ( isset( $options['custom_taxonomies']['yith_product_brand'] ) ) {
				$custom_brand_options['yith_product_brand'] = 'YITH Brands Add-On';
			}
			if ( isset( $options['custom_taxonomies']['product_brand'] ) ) {
				$custom_brand_options['woo__product_brand'] = 'WooCommerce Brands';
			}
			// maybe add support for other brands plugins here...
		}

		?>
		<!--suppress HtmlFormInputWithoutLabel -->
		<select id="dicha_skroutz_feed_manufacturer" name="dicha_skroutz_feed_manufacturer[]" class="select-woo-input" multiple="multiple">
			<optgroup label="<?php esc_html_e( 'Available product attributes:', 'xml-feed-for-skroutz-for-woocommerce' ); ?>">
				<?php foreach ( $options['attribute_taxonomies'] as $attr_slug => $attr_name ) : ?>
					<option value="<?php echo esc_attr( $attr_slug ); ?>"<?php selected( isset( $selected_lookup[ $attr_slug ] ) ); ?>>
						<?php echo esc_html( $attr_name ); ?>
					</option>
				<?php endforeach; ?>
			</optgroup>
			<?php if ( ! empty( $custom_brand_options ) ) : ?>
				<optgroup label="<?php esc_html_e( 'Other brand taxonomies:', 'xml-feed-for-skroutz-for-woocommerce' ); ?>">
					<?php foreach ( $custom_brand_options as $tax_slug => $tax_name ) : ?>
						<option value="<?php echo esc_attr( $tax_slug ); ?>"<?php selected( isset( $selected_lookup[ $tax_slug ] ) ); ?>>
							<?php echo esc_html( $tax_name ); ?>
						</option>
					<?php endforeach; ?>
				</optgroup>
			<?php endif; ?>
		</select>
		<p class="desc">
			<?php esc_html_e( 'Select the manufacturer source. A product attribute or data from a compatible plugin.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
		</p>
		<?php
	}


	/**
	 * Prints the HTML for the color field in the settings.
	 */
	public function dicha_skroutz_feed_color_callback(): void {

		$options         = $this->prepare_attributes_list();
		$selected_values = get_option( 'dicha_skroutz_feed_color', [] );
		$selected_lookup = $this->get_selected_lookup( $selected_values );
		?>
		<!--suppress HtmlFormInputWithoutLabel -->
		<select id="dicha_skroutz_feed_color" name="dicha_skroutz_feed_color[]" class="select-woo-input" multiple="multiple">
			<optgroup label="<?php esc_html_e( 'Available product attributes:', 'xml-feed-for-skroutz-for-woocommerce' ); ?>">
				<?php foreach ( $options['attribute_taxonomies'] as $attr_slug => $attr_name ) : ?>
					<option value="<?php echo esc_attr( $attr_slug ); ?>"<?php selected( isset( $selected_lookup[ $attr_slug ] ) ); ?>>
						<?php echo esc_html( $attr_name ); ?>
					</option>
				<?php endforeach; ?>
			</optgroup>
		</select>
		<p class="desc">
			<?php esc_html_e( 'Select all color-related attributes.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
		</p>
		<?php
	}


	/**
	 * Prints the HTML for the size field in the settings.
	 */
	public function dicha_skroutz_feed_size_callback(): void {

		$options         = $this->prepare_attributes_list();
		$selected_values = get_option( 'dicha_skroutz_feed_size', [] );
		$selected_lookup = $this->get_selected_lookup( $selected_values );
		?>
		<!--suppress HtmlFormInputWithoutLabel -->
		<select id="dicha_skroutz_feed_size" name="dicha_skroutz_feed_size[]" class="select-woo-input" multiple="multiple">
			<optgroup label="<?php esc_html_e( 'Available product attributes:', 'xml-feed-for-skroutz-for-woocommerce' ); ?>">
				<?php foreach ( $options['attribute_taxonomies'] as $attr_slug => $attr_name ) : ?>
					<option value="<?php echo esc_attr( $attr_slug ); ?>"<?php selected( isset( $selected_lookup[ $attr_slug ] ) ); ?>>
						<?php echo esc_html( $attr_name ); ?>
					</option>
				<?php endforeach; ?>
			</optgroup>
		</select>
		<p class="desc">
			<?php echo wp_kses_post( __( 'Select only the size attributes that will create size variations, <u><strong>not</strong></u> all sizes. This depends on Skroutz <a href="https://partnersupport.skroutz.gr/hc/en-us/sections/34841019047057-Technical-Specifications-by-Category" target="_blank">Technical Specifications by Category</a>.', 'xml-feed-for-skroutz-for-woocommerce' ) ); ?>
		</p>
		<?php
	}


	/**
	 * Prints the HTML for the default size field in the settings.
	 */
	public function dicha_skroutz_feed_size_default_one_size_callback(): void {

		$dicha_skroutz_feed_size_default_one_size = get_option( 'dicha_skroutz_feed_size_default_one_size', 'no' );
		?>
		<label for="dicha_skroutz_feed_size_default_one_size">
			<input type="checkbox" id="dicha_skroutz_feed_size_default_one_size" name="dicha_skroutz_feed_size_default_one_size" value="yes"<?php checked( 'yes', $dicha_skroutz_feed_size_default_one_size ); ?>>
			<?php esc_html_e( 'Show "One Size" for products that are missing size information.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
		</label>
		<?php
	}


	/**
	 * Prints the HTML for the availability field in the settings.
	 */
	public function dicha_skroutz_feed_availability_callback(): void {

		$selected_availability  = get_option( 'dicha_skroutz_feed_availability' );
		$skroutz_availabilities = Dicha_Skroutz_Feed_Availability::get_options( false, true );
		?>
		<!--suppress HtmlFormInputWithoutLabel -->
		<select id="dicha_skroutz_feed_availability" name="dicha_skroutz_feed_availability">
			<?php foreach ( $skroutz_availabilities as $key => $availability_label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>"<?php selected( $selected_availability, $key ); ?>>
					<?php echo esc_html( $availability_label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="desc">
			<?php echo wp_kses_post( __( 'Used for products without their own availability. Not sure? See <a href="https://developer.skroutz.gr/el/feedspec/#availability" target="_blank">Skroutz instructions</a>.', 'xml-feed-for-skroutz-for-woocommerce' ) ); ?>
		</p>
		<?php
	}


	/**
	 * Prints the HTML for the backorders inclusion field in the settings.
	 */
	public function dicha_skroutz_feed_include_backorders_callback(): void {

		$dicha_skroutz_feed_include_backorders = get_option( 'dicha_skroutz_feed_include_backorders', 'no' );
		?>
		<label for="dicha_skroutz_feed_include_backorders">
			<input type="checkbox" id="dicha_skroutz_feed_include_backorders" name="dicha_skroutz_feed_include_backorders" value="yes"<?php checked( 'yes', $dicha_skroutz_feed_include_backorders ); ?>>
			<?php esc_html_e( 'Include products on backorder in the feed.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
		</label>
		<?php
	}


	/**
	 * Prints the HTML for the attributes in product name field in the settings.
	 */
	public function dicha_skroutz_feed_title_attributes_callback(): void {

		$selected_values         = get_option( 'dicha_skroutz_feed_title_attributes', [] );
		$selected_lookup         = $this->get_selected_lookup( $selected_values );
		$options                 = $this->prepare_attributes_list();
		$custom_taxonomy_options = [];

		if ( ! empty( $options['custom_taxonomies'] ) ) {
			if ( isset( $options['custom_taxonomies']['pwb-brand'] ) ) {
				$custom_taxonomy_options['pwb-brand'] = 'Perfect Brands for WooCommerce';
			}
			if ( isset( $options['custom_taxonomies']['yith_product_brand'] ) ) {
				$custom_taxonomy_options['yith_product_brand'] = 'YITH Brands Add-On';
			}
			if ( isset( $options['custom_taxonomies']['product_brand'] ) ) {
				$custom_taxonomy_options['woo__product_brand'] = 'WooCommerce Brands';
			}
			// maybe add support for other custom taxonomies here...
		}

		?>
		<!--suppress HtmlFormInputWithoutLabel -->
		<select id="dicha_skroutz_feed_title_attributes" name="dicha_skroutz_feed_title_attributes[]"
		        class="select-woo-input" multiple="multiple">
			<optgroup label="<?php esc_html_e( 'Available product attributes:', 'xml-feed-for-skroutz-for-woocommerce' ); ?>">
				<?php foreach ( $options['attribute_taxonomies'] as $attr_slug => $attr_name ) : ?>
					<option
						value="<?php echo esc_attr( $attr_slug ); ?>"<?php selected( isset( $selected_lookup[ $attr_slug ] ) ); ?>>
						<?php echo esc_html( $attr_name ); ?>
					</option>
				<?php endforeach; ?>
			</optgroup>
			<?php if ( ! empty( $custom_taxonomy_options ) ) : ?>
				<optgroup label="<?php esc_html_e( 'Other taxonomies:', 'xml-feed-for-skroutz-for-woocommerce' ); ?>">
					<?php foreach ( $custom_taxonomy_options as $tax_slug => $tax_name ) : ?>
						<option value="<?php echo esc_attr( $tax_slug ); ?>"<?php selected( isset( $selected_lookup[ $tax_slug ] ) ); ?>>
							<?php echo esc_html( $tax_name ); ?>
						</option>
					<?php endforeach; ?>
				</optgroup>
			<?php endif; ?>
		</select>
		<p class="desc">
			<?php echo wp_kses_post( __( 'Their values are added to the product name in the feed, unless the name already contains them.', 'xml-feed-for-skroutz-for-woocommerce' ) ); ?>
		</p>
		<?php
	}


	/**
	 * Prints the HTML for the description field in the settings.
	 */
	public function dicha_skroutz_feed_description_callback(): void {

		$dicha_skroutz_feed_description = get_option( 'dicha_skroutz_feed_description', 'short' );
		?>
		<input type="radio" name="dicha_skroutz_feed_description"
		       id="dicha_skroutz_feed_description_short"
		       value="short"<?php checked( $dicha_skroutz_feed_description, 'short' ); ?>>
		<label for="dicha_skroutz_feed_description_short">
			<?php esc_html_e( 'Short description', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
		</label>
		<br>
		<input type="radio" name="dicha_skroutz_feed_description" id="dicha_skroutz_feed_description_long"
		       value="long"<?php checked( $dicha_skroutz_feed_description, 'long' ); ?>>
		<label for="dicha_skroutz_feed_description_long">
			<?php esc_html_e( 'Description', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
		</label>
		<?php
	}


	/**
	 * Prints the HTML for the global markup field in the settings.
	 */
	public function dicha_skroutz_feed_global_markup_callback(): void {

		$dicha_skroutz_feed_global_markup = get_option( 'dicha_skroutz_feed_global_markup', '' );
		?>
		<!--suppress HtmlFormInputWithoutLabel -->
		<input id="dicha_skroutz_feed_global_markup" name="dicha_skroutz_feed_global_markup" type="number"
		       min="0" step="0.01" value="<?php echo esc_attr( $dicha_skroutz_feed_global_markup ); ?>" />
		<p class="desc">
			<?php esc_html_e( 'Raises the prices in the feed by this percentage.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
			<br>
			<?php esc_html_e( 'Note: Products with their own Skroutz Price are not affected.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
		</p>
		<?php
	}


	/**
	 * Prints the HTML for the ean field in the settings.
	 */
	public function dicha_skroutz_feed_enable_ean_field_callback(): void {

		$default_ean_enabled = version_compare( $this->woo_version, '9.2', '>=' ) ? 'no' : 'yes';
		$dicha_skroutz_feed_enable_ean_field = get_option( 'dicha_skroutz_feed_enable_ean_field', $default_ean_enabled );
		?>
		<label for="dicha_skroutz_feed_enable_ean_field">
			<input type="checkbox" id="dicha_skroutz_feed_enable_ean_field" name="dicha_skroutz_feed_enable_ean_field" value="yes"<?php checked( 'yes', $dicha_skroutz_feed_enable_ean_field ); ?>>
			<?php esc_html_e( 'Adds an EAN/Barcode field to each product, under the SKU.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
			<?php if ( ! wc_string_to_bool( $dicha_skroutz_feed_enable_ean_field ) && version_compare( $this->woo_version, '9.2', '>=' ) ) : ?>
				<br><?php esc_html_e( 'We suggest leaving this off and using WooCommerce\'s own "GTIN, UPC, EAN, or ISBN" field instead.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
			<?php endif; ?>
		</label>
		<?php
	}


	/**
	 * Prints the HTML for the categories filter field in the settings.
	 */
	public function dicha_skroutz_feed_filter_categories_callback(): void {

		$terms                = $this->get_taxonomy_list_tree( 'product_cat' );
		$include_exclude_mode = get_option( 'dicha_skroutz_incl_excl_mode_categories' );
		$selected_terms       = get_option( 'dicha_skroutz_feed_filter_categories', [] );
		$selected_terms       = is_array( $selected_terms ) ? $selected_terms : [];
		$selected_lookup      = $this->get_selected_lookup( $selected_terms );

		?>
		<select name="dicha_skroutz_incl_excl_mode_categories" style="vertical-align:top;"
		        aria-label="<?php esc_html_e( 'Include/Exclude mode', 'xml-feed-for-skroutz-for-woocommerce' ); ?>">
			<option value="0"<?php selected( $include_exclude_mode, '0' ); ?>>
				<?php esc_html_e( 'Exclude', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
			</option>
			<option value="1"<?php selected( $include_exclude_mode, '1' ); ?>>
				<?php esc_html_e( 'Include', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
			</option>
		</select>
		<!--suppress HtmlFormInputWithoutLabel -->
		<select id="dicha_skroutz_feed_filter_categories"
		        name="dicha_skroutz_feed_filter_categories[]" class="select-woo-input" multiple="multiple">
			<?php foreach ( $terms as $term_id => $term_name ) : ?>
				<option value="<?php echo (int) $term_id; ?>"<?php selected( isset( $selected_lookup[ $term_id ] ) ); ?>>
					<?php echo esc_html( $term_name ); ?>
				</option>
			<?php endforeach; ?>
			<?php $this->print_missing_selected_terms( 'product_cat', $selected_terms, $terms ); ?>
		</select>
		<p class="desc">
			<?php esc_html_e( 'Exclude: these products are left out.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
			<br>
			<?php esc_html_e( 'Include: only these products are included.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
		</p>
		<?php
	}


	/**
	 * Prints the HTML for the tags filter field in the settings.
	 */
	public function dicha_skroutz_feed_filter_tags_callback(): void {

		$terms                = $this->get_taxonomy_list_tree( 'product_tag' );
		$include_exclude_mode = get_option( 'dicha_skroutz_incl_excl_mode_tags' );
		$selected_terms       = get_option( 'dicha_skroutz_feed_filter_tags', [] );
		$selected_terms       = is_array( $selected_terms ) ? $selected_terms : [];
		$selected_lookup      = $this->get_selected_lookup( $selected_terms );

		?>
		<select name="dicha_skroutz_incl_excl_mode_tags" style="vertical-align:top;"
		        aria-label="<?php esc_html_e( 'Include/Exclude mode', 'xml-feed-for-skroutz-for-woocommerce' ); ?>">
			<option value="0"<?php selected( $include_exclude_mode, '0' ); ?>>
				<?php esc_html_e( 'Exclude', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
			</option>
			<option value="1"<?php selected( $include_exclude_mode, '1' ); ?>>
				<?php esc_html_e( 'Include', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
			</option>
		</select>
		<!--suppress HtmlFormInputWithoutLabel -->
		<select id="dicha_skroutz_feed_filter_tags"
		        name="dicha_skroutz_feed_filter_tags[]" class="select-woo-input" multiple="multiple">
			<?php foreach ( $terms as $term_id => $term_name ) : ?>
				<option value="<?php echo (int) $term_id; ?>"<?php selected( isset( $selected_lookup[ $term_id ] ) ); ?>>
					<?php echo esc_html( $term_name ); ?>
				</option>
			<?php endforeach; ?>
			<?php $this->print_missing_selected_terms( 'product_tag', $selected_terms, $terms ); ?>
		</select>
		<p class="desc">
			<?php esc_html_e( 'Exclude: these products are left out.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
			<br>
			<?php esc_html_e( 'Include: only these products are included.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
		</p>
		<?php
	}


	/**
	 * Prints the HTML for the shipping cost field in the settings.
	 */
	public function dicha_skroutz_feed_shipping_cost_callback(): void {
		printf(
			'<input type="text" id="dicha_skroutz_feed_shipping_cost" name="dicha_skroutz_feed_shipping_cost" value="%s" />',
			esc_attr( get_option( 'dicha_skroutz_feed_shipping_cost' ) )
		);
	}


	/**
	 * Prints the HTML for the free shipping field in the settings.
	 */
	public function dicha_skroutz_feed_free_shipping_callback(): void {
		printf(
			'<input type="text" id="dicha_skroutz_feed_free_shipping" name="dicha_skroutz_feed_free_shipping" value="%s" />',
			esc_attr( get_option( 'dicha_skroutz_feed_free_shipping' ) )
		);
	}


	/**
	 * Prepare attribute slug/labels for display in settings inputs.
	 *
	 * @return array
	 */
	public function prepare_attributes_list(): array {

		if ( ! empty( $this->attributes_list ) ) return $this->attributes_list;

		$all_product_taxonomies = wp_list_pluck( get_object_taxonomies( 'product', 'objects' ), 'label', 'name' );
		$attribute_taxonomies   = wp_list_pluck( wc_get_attribute_taxonomies(), 'attribute_label', 'attribute_name' );
		$woo_native_taxonomies  = [
			'product_type',
			'product_visibility',
			'product_cat',
			'product_tag',
			'product_shipping_class'
		];

		$attribute_taxonomies_prefixed = array_map( function ( $v ) {
			return 'pa_' . $v;
		}, array_keys( $attribute_taxonomies ) );
		$custom_taxonomies             = array_filter( $all_product_taxonomies, function ( $tax_slug ) use ( $attribute_taxonomies_prefixed, $woo_native_taxonomies ) {
			return ! in_array( $tax_slug, array_merge( $attribute_taxonomies_prefixed, $woo_native_taxonomies ), true );
		}, ARRAY_FILTER_USE_KEY );

		$this->attributes_list = [
			'attribute_taxonomies' => $attribute_taxonomies,
			'custom_taxonomies'    => $custom_taxonomies
		];

		return $this->attributes_list;
	}


	/**
	 * Returns a lookup of the stored values, ready for isset() checks.
	 *
	 * @param mixed $stored The stored option value.
	 *
	 * @return array The values as strings, flipped to keys.
	 */
	private function get_selected_lookup( $stored ): array {

		if ( ! is_array( $stored ) ) return [];

		return array_flip( array_map( 'strval', array_filter( $stored, 'is_scalar' ) ) );
	}


	/**
	 * Returns an hierarchical list of the selected taxonomy.
	 * One query per taxonomy, the terms are grouped by parent in memory.
	 *
	 * @param string $taxonomy The taxonomy slug.
	 *
	 * @return array Term names (prefixed by depth) keyed by term id.
	 */
	public function get_taxonomy_list_tree( string $taxonomy ): array {

		if ( isset( $this->taxonomy_trees[ $taxonomy ] ) ) return $this->taxonomy_trees[ $taxonomy ];

		$terms = get_terms( [
			'taxonomy'               => $taxonomy,
			'hide_empty'             => false,
			'orderby'                => 'name',
			'number'                 => self::TERMS_CAP,
			'update_term_meta_cache' => false,
		] );

		$terms = is_array( $terms ) ? $terms : [];

		$this->fetched_terms_count[ $taxonomy ] = count( $terms );

		$children = [];
		foreach ( $terms as $term ) {
			$children[ (int) $term->parent ][] = $term;
		}

		$tree = [];
		$this->add_terms_to_list( $tree, $children, 0, 0 );

		$this->taxonomy_trees[ $taxonomy ] = $tree;

		return $tree;
	}


	/**
	 * Adds the children of a term to the hierarchical list, depth first.
	 *
	 * @param array  $tree      The list being built (by reference).
	 * @param array  $children  The terms grouped by parent id.
	 * @param int    $parent_id The parent term id.
	 * @param int    $depth     The current depth in the tree.
	 * @param string $separator The prefix repeated per depth level.
	 */
	private function add_terms_to_list( array &$tree, array $children, int $parent_id, int $depth, string $separator = '— ' ): void {

		if ( empty( $children[ $parent_id ] ) ) return;

		foreach ( $children[ $parent_id ] as $term ) {

			// guards against a parent loop in corrupt data
			if ( isset( $tree[ $term->term_id ] ) ) continue;

			$tree[ $term->term_id ] = str_repeat( $separator, $depth ) . $term->name;

			$this->add_terms_to_list( $tree, $children, (int) $term->term_id, $depth + 1, $separator );
		}
	}


	/**
	 * Prints the selected terms that the capped list does not contain, so a save posts them back.
	 * Runs only when the list reached the cap.
	 *
	 * @param string $taxonomy       The taxonomy slug.
	 * @param array  $selected_terms The stored term ids.
	 * @param array  $treeed_terms   The list printed above (names keyed by term id).
	 */
	private function print_missing_selected_terms( string $taxonomy, array $selected_terms, array $treeed_terms ): void {

		if ( ( $this->fetched_terms_count[ $taxonomy ] ?? 0 ) < self::TERMS_CAP ) return;

		$missing_ids = array_diff( array_filter( array_map( 'absint', array_filter( $selected_terms, 'is_scalar' ) ) ), array_keys( $treeed_terms ) );

		if ( empty( $missing_ids ) ) return;

		$missing_terms = get_terms( [
			'taxonomy'               => $taxonomy,
			'include'                => array_values( $missing_ids ),
			'number'                 => count( $missing_ids ),
			'hide_empty'             => false,
			'update_term_meta_cache' => false,
		] );

		if ( ! is_array( $missing_terms ) ) return;

		foreach ( $missing_terms as $term ) {
			?>
			<option value="<?php echo (int) $term->term_id; ?>" selected="selected">
				<?php echo esc_html( $term->name ); ?>
			</option>
			<?php
		}
	}
}
