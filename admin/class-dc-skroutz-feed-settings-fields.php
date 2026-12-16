<?php

/**
 * Renders the feed data fields of the settings page.
 *
 * @noinspection PhpUnused
 */
class Dicha_Skroutz_Feed_Settings_Fields {

	/**
	 * The attribute labels and the brands the selects offer, read once per request.
	 *
	 * @var array{attributes: array<string, string>, brands: array<string, string>}|null $attribute_choices
	 */
	private ?array $attribute_choices = null;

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

		$this->print_attribute_select( 'dicha_skroutz_feed_manufacturer', __( 'Other brand taxonomies:', 'xml-feed-for-skroutz-for-woocommerce' ) );
		?>
		<p class="desc">
			<?php esc_html_e( 'Select the manufacturer source. A product attribute or data from a compatible plugin.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
		</p>
		<?php
	}


	/**
	 * Prints the HTML for the color field in the settings.
	 */
	public function dicha_skroutz_feed_color_callback(): void {

		$this->print_attribute_select( 'dicha_skroutz_feed_color' );
		?>
		<p class="desc">
			<?php esc_html_e( 'Select all color-related attributes.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
		</p>
		<?php
	}


	/**
	 * Prints the HTML for the size field in the settings.
	 */
	public function dicha_skroutz_feed_size_callback(): void {

		$this->print_attribute_select( 'dicha_skroutz_feed_size' );
		?>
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

		$this->print_attribute_select( 'dicha_skroutz_feed_title_attributes', __( 'Other taxonomies:', 'xml-feed-for-skroutz-for-woocommerce' ) );
		?>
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

		$this->print_term_filter( 'product_cat', 'dicha_skroutz_incl_excl_mode_categories', 'dicha_skroutz_feed_filter_categories' );
		?>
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

		$this->print_term_filter( 'product_tag', 'dicha_skroutz_incl_excl_mode_tags', 'dicha_skroutz_feed_filter_tags' );
		?>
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
	 * Returns the attribute labels and the brands the selects offer, read once per request.
	 *
	 * @return array{attributes: array<string, string>, brands: array<string, string>}
	 */
	private function attribute_choices(): array {

		if ( null === $this->attribute_choices ) {
			$this->attribute_choices = [
				'attributes' => Dicha_Skroutz_Feed_Attributes::labels(),
				'brands'     => Dicha_Skroutz_Feed_Brands::choices(),
			];
		}

		return $this->attribute_choices;
	}


	/**
	 * Prints a multiple select of the product attributes, with an optional group of brand taxonomies.
	 *
	 * @param string $option            The option name, also the field id and name.
	 * @param string $brand_group_label The label of the brand group; '' prints no brand group.
	 */
	private function print_attribute_select( string $option, string $brand_group_label = '' ): void {

		$choices         = $this->attribute_choices();
		$selected_lookup = $this->get_selected_lookup( get_option( $option, [] ) );
		?>
		<!--suppress HtmlFormInputWithoutLabel -->
		<select id="<?php echo esc_attr( $option ); ?>" name="<?php echo esc_attr( $option ); ?>[]" class="select-woo-input" multiple="multiple">
			<optgroup label="<?php esc_html_e( 'Available product attributes:', 'xml-feed-for-skroutz-for-woocommerce' ); ?>">
				<?php foreach ( $choices['attributes'] as $attr_slug => $attr_name ) : ?>
					<option value="<?php echo esc_attr( $attr_slug ); ?>"<?php selected( isset( $selected_lookup[ $attr_slug ] ) ); ?>>
						<?php echo esc_html( $attr_name ); ?>
					</option>
				<?php endforeach; ?>
			</optgroup>
			<?php if ( '' !== $brand_group_label && ! empty( $choices['brands'] ) ) : ?>
				<optgroup label="<?php echo esc_attr( $brand_group_label ); ?>">
					<?php foreach ( $choices['brands'] as $tax_slug => $tax_name ) : ?>
						<option value="<?php echo esc_attr( $tax_slug ); ?>"<?php selected( isset( $selected_lookup[ $tax_slug ] ) ); ?>>
							<?php echo esc_html( $tax_name ); ?>
						</option>
					<?php endforeach; ?>
				</optgroup>
			<?php endif; ?>
		</select>
		<?php
	}


	/**
	 * Prints an Include/Exclude mode select and the multiple select of the terms of a taxonomy.
	 *
	 * @param string $taxonomy     The taxonomy slug.
	 * @param string $mode_option  The option of the Include/Exclude mode, also the field name.
	 * @param string $terms_option The option of the selected term ids, also the field id and name.
	 */
	private function print_term_filter( string $taxonomy, string $mode_option, string $terms_option ): void {

		$terms                = $this->get_taxonomy_list_tree( $taxonomy );
		$include_exclude_mode = get_option( $mode_option );
		$selected_terms       = get_option( $terms_option, [] );
		$selected_terms       = is_array( $selected_terms ) ? $selected_terms : [];
		$selected_lookup      = $this->get_selected_lookup( $selected_terms );
		?>
		<select name="<?php echo esc_attr( $mode_option ); ?>" class="dicha-skroutz-incl-excl-mode"
		        aria-label="<?php esc_html_e( 'Include/Exclude mode', 'xml-feed-for-skroutz-for-woocommerce' ); ?>">
			<option value="0"<?php selected( $include_exclude_mode, '0' ); ?>>
				<?php esc_html_e( 'Exclude', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
			</option>
			<option value="1"<?php selected( $include_exclude_mode, '1' ); ?>>
				<?php esc_html_e( 'Include', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
			</option>
		</select>
		<!--suppress HtmlFormInputWithoutLabel -->
		<select id="<?php echo esc_attr( $terms_option ); ?>"
		        name="<?php echo esc_attr( $terms_option ); ?>[]" class="select-woo-input" multiple="multiple">
			<?php foreach ( $terms as $term_id => $term_name ) : ?>
				<option value="<?php echo (int) $term_id; ?>"<?php selected( isset( $selected_lookup[ $term_id ] ) ); ?>>
					<?php echo esc_html( $term_name ); ?>
				</option>
			<?php endforeach; ?>
			<?php $this->print_missing_selected_terms( $taxonomy, $selected_terms, $terms ); ?>
		</select>
		<?php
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
