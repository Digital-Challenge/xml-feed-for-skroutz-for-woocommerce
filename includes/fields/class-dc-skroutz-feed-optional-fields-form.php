<?php
/**
 * The settings form of the optional Skroutz fields (season, size_fit, author, country_of_origin, outlet, expiration_date).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the section "Optional product data" of the settings page: a source select and its inputs per field.
 */
class Dicha_Skroutz_Feed_Optional_Fields_Form {

	/**
	 * The product attributes of the shop as slug => label, read once (WooCommerce caches the query).
	 *
	 * @var array<string, string>|null
	 */
	private $attributes = null;

	/**
	 * The settings fields of the page, which keep the tree of each taxonomy for the request.
	 *
	 * @var Dicha_Skroutz_Feed_Settings_Fields
	 */
	private $data_fields;

	/**
	 * @param Dicha_Skroutz_Feed_Settings_Fields $data_fields The settings fields of the page.
	 */
	public function __construct( Dicha_Skroutz_Feed_Settings_Fields $data_fields ) {
		$this->data_fields = $data_fields;
	}

	/**
	 * Prints the description of the section.
	 */
	public function print_section_info(): void {
		esc_html_e( 'Extra information Skroutz accepts for some categories, such as fashion and books. Each field is sent only for products that have a value.', 'xml-feed-for-skroutz-for-woocommerce' );
		echo '<br>';
		esc_html_e( 'Choose an attribute that no other field uses and that is not used for variations.', 'xml-feed-for-skroutz-for-woocommerce' );
	}

	/**
	 * Prints the inputs of one field.
	 *
	 * @param array<string, mixed> $args The arguments of add_settings_field(); `field` is the field (a key of Dicha_Skroutz_Feed_Optional_Fields::FIELDS).
	 */
	public function render_field( array $args ): void {

		$field = isset( $args['field'] ) && is_string( $args['field'] ) ? $args['field'] : '';

		if ( ! isset( Dicha_Skroutz_Feed_Optional_Fields::FIELDS[ $field ] ) ) {
			return;
		}

		$definition  = Dicha_Skroutz_Feed_Optional_Fields::FIELDS[ $field ];
		$option      = $definition['option'];
		$config      = Dicha_Skroutz_Feed_Optional_Fields::sanitize( $field, get_option( $option, [] ) );
		$field_label = Dicha_Skroutz_Feed_Optional_Fields::label( $field );
		/* translators: %s: the label of the field, e.g. Season. */
		$meta_aria   = sprintf( __( 'Meta key of the custom field for %s', 'xml-feed-for-skroutz-for-woocommerce' ), $field_label );
		/* translators: %s: the label of the field, e.g. Country of Origin. */
		$text_aria   = sprintf( __( 'Fixed text for %s', 'xml-feed-for-skroutz-for-woocommerce' ), $field_label );
		$sources     = $definition['sources'];
		$has_text    = in_array( Dicha_Skroutz_Feed_Value_Source::TEXT, $sources, true );
		$has_attr    = in_array( Dicha_Skroutz_Feed_Value_Source::ATTRIBUTE, $sources, true );
		$has_tag     = in_array( Dicha_Skroutz_Feed_Value_Source::TAG, $sources, true );
		$has_plugin  = in_array( Dicha_Skroutz_Feed_Value_Source::PLUGIN_FIELD, $sources, true );
		$attributes  = $has_attr ? $this->attributes() : [];
		$selected    = Dicha_Skroutz_Feed_Value_Source::ATTRIBUTE === $config['source'] && '' !== $config['attribute']
			? Dicha_Skroutz_Feed_Value_Source::FORM_ATTRIBUTE_PREFIX . $config['attribute']
			: $config['source'];

		?>
		<div class="dicha-skroutz-optional-field">
			<!--suppress HtmlFormInputWithoutLabel -->
			<select id="<?php echo esc_attr( $option ); ?>" name="<?php echo esc_attr( $option ); ?>[source]" class="select-woo-input dicha-skroutz-optional-source">
				<option value=""<?php selected( '', $selected ); ?>><?php esc_html_e( 'Not used', 'xml-feed-for-skroutz-for-woocommerce' ); ?></option>
				<?php if ( $has_attr ) : ?>
					<optgroup label="<?php esc_attr_e( 'Product attributes', 'xml-feed-for-skroutz-for-woocommerce' ); ?>">
						<?php foreach ( $attributes as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( Dicha_Skroutz_Feed_Value_Source::FORM_ATTRIBUTE_PREFIX . $slug ); ?>"<?php selected( Dicha_Skroutz_Feed_Value_Source::FORM_ATTRIBUTE_PREFIX . $slug, $selected ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
						<?php if ( Dicha_Skroutz_Feed_Value_Source::ATTRIBUTE === $config['source'] && '' !== $config['attribute'] && ! isset( $attributes[ $config['attribute'] ] ) ) : ?>
							<option value="<?php echo esc_attr( $selected ); ?>" selected="selected">
								<?php
								/* translators: %s: the slug of a product attribute that no longer exists. */
								echo esc_html( sprintf( __( '%s (not found)', 'xml-feed-for-skroutz-for-woocommerce' ), $config['attribute'] ) );
								?>
							</option>
						<?php endif; ?>
					</optgroup>
				<?php endif; ?>
				<?php if ( $has_tag ) : ?>
					<option value="<?php echo esc_attr( Dicha_Skroutz_Feed_Value_Source::TAG ); ?>"<?php selected( Dicha_Skroutz_Feed_Value_Source::TAG, $selected ); ?>><?php esc_html_e( 'Product tag', 'xml-feed-for-skroutz-for-woocommerce' ); ?></option>
				<?php endif; ?>
				<option value="<?php echo esc_attr( Dicha_Skroutz_Feed_Value_Source::META ); ?>"<?php selected( Dicha_Skroutz_Feed_Value_Source::META, $selected ); ?>><?php esc_html_e( 'Custom field', 'xml-feed-for-skroutz-for-woocommerce' ); ?></option>
				<?php if ( $has_plugin ) : ?>
					<option value="<?php echo esc_attr( Dicha_Skroutz_Feed_Value_Source::PLUGIN_FIELD ); ?>"<?php selected( Dicha_Skroutz_Feed_Value_Source::PLUGIN_FIELD, $selected ); ?>><?php esc_html_e( 'Field on the product page', 'xml-feed-for-skroutz-for-woocommerce' ); ?></option>
				<?php endif; ?>
				<?php if ( $has_text ) : ?>
					<option value="<?php echo esc_attr( Dicha_Skroutz_Feed_Value_Source::TEXT ); ?>"<?php selected( Dicha_Skroutz_Feed_Value_Source::TEXT, $selected ); ?>><?php esc_html_e( 'Fixed text', 'xml-feed-for-skroutz-for-woocommerce' ); ?></option>
				<?php endif; ?>
			</select>
			<?php if ( $has_tag ) : ?>
				<p class="dicha-skroutz-optional-tag">
					<?php $this->print_tag_select( $option, (string) ( $config['tag'] ?? '' ), $field_label ); ?>
				</p>
			<?php endif; ?>
			<p class="dicha-skroutz-optional-meta">
				<input type="text" id="<?php echo esc_attr( $option ); ?>_meta_key" name="<?php echo esc_attr( $option ); ?>[meta_key]" value="<?php echo esc_attr( $config['meta_key'] ); ?>" maxlength="<?php echo esc_attr( (string) Dicha_Skroutz_Feed_Value_Source::MAX_KEY ); ?>" class="dicha-skroutz-optional-input" placeholder="<?php esc_attr_e( 'Enter meta key…', 'xml-feed-for-skroutz-for-woocommerce' ); ?>" aria-label="<?php echo esc_attr( $meta_aria ); ?>" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore>
			</p>
			<?php if ( $has_plugin ) : ?>
				<p class="dicha-skroutz-optional-plugin description">
					<?php echo esc_html( $this->plugin_field_line( $field ) ); ?>
				</p>
			<?php endif; ?>
			<?php if ( $has_text ) : ?>
				<p class="dicha-skroutz-optional-text">
					<input type="text" id="<?php echo esc_attr( $option ); ?>_text" name="<?php echo esc_attr( $option ); ?>[text]" value="<?php echo esc_attr( $config['text'] ); ?>" maxlength="<?php echo esc_attr( (string) $definition['max'] ); ?>" class="dicha-skroutz-optional-input" placeholder="<?php esc_attr_e( 'Fixed text, e.g. Greece', 'xml-feed-for-skroutz-for-woocommerce' ); ?>" aria-label="<?php echo esc_attr( $text_aria ); ?>" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore>
					<span class="description"><?php esc_html_e( 'With Fixed text, every product gets this value. With an attribute or custom field, it is used only for products without a value of their own.', 'xml-feed-for-skroutz-for-woocommerce' ); ?></span>
				</p>
			<?php endif; ?>
			<p class="desc">
				<?php
				if ( $definition['entry'] ) {
					echo esc_html( $this->entry_description( $field ) );
				} else {
					printf(
						/* translators: 1: the maximum number of characters Skroutz accepts, 2: an example value. */
						esc_html__( 'Up to %1$s characters. Example: %2$s', 'xml-feed-for-skroutz-for-woocommerce' ),
						esc_html( (string) $definition['max'] ),
						esc_html( $this->example( $field ) )
					);
				}
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Prints the Specifications row: the attributes written as Skroutz Specifications (spec 016).
	 *
	 * @param array<string, mixed> $args The arguments of add_settings_field().
	 */
	public function render_specifications( array $args ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- the callback signature of add_settings_field().

		$option     = Dicha_Skroutz_Feed_Specifications::OPTION;
		$stored     = Dicha_Skroutz_Feed_Specifications::stored_slugs();
		$attributes = $this->attributes();

		?>
		<div class="dicha-skroutz-optional-field">
			<!--suppress HtmlFormInputWithoutLabel -->
			<select id="<?php echo esc_attr( $option ); ?>" name="<?php echo esc_attr( $option ); ?>[]" class="select-woo-input" multiple data-maximum-selection-length="<?php echo esc_attr( (string) Dicha_Skroutz_Feed_Specifications::MAX_CHOSEN ); ?>">
				<?php foreach ( $attributes as $slug => $label ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>"<?php selected( in_array( $slug, $stored, true ) ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
				<?php foreach ( $stored as $slug ) : ?>
					<?php if ( ! isset( $attributes[ $slug ] ) ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>" selected="selected">
							<?php
							/* translators: %s: the slug of a product attribute that no longer exists. */
							echo esc_html( sprintf( __( '%s (not found)', 'xml-feed-for-skroutz-for-woocommerce' ), $slug ) );
							?>
						</option>
					<?php endif; ?>
				<?php endforeach; ?>
			</select>
			<p class="desc">
				<?php
				printf(
					/* translators: %s: the maximum number of attributes. */
					esc_html__( 'Up to %s attributes, sent to Skroutz as product specifications (for example Material: Cotton). An attribute already sent in another field, such as Color, is not sent twice.', 'xml-feed-for-skroutz-for-woocommerce' ),
					esc_html( (string) Dicha_Skroutz_Feed_Specifications::MAX_CHOSEN )
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Prints the product tag select of a field: WooCommerce's term search with the stored tag as its only option
	 * (WooCommerce 7.1.0 and later), else every tag of the shop.
	 *
	 * @param string $option      The option of the field.
	 * @param string $stored      The stored tag id, `''` for none.
	 * @param string $field_label The label of the field.
	 */
	private function print_tag_select( string $option, string $stored, string $field_label ): void {

		$search = version_compare( defined( 'WC_VERSION' ) ? WC_VERSION : '6.5.0', '7.1.0', '>=' );
		$tags   = $search ? [] : $this->data_fields->get_taxonomy_list_tree( 'product_tag' );
		/* translators: %s: the label of the field, e.g. Outlet. */
		$aria = sprintf( __( 'Product tag for %s', 'xml-feed-for-skroutz-for-woocommerce' ), $field_label );

		// The stored tag is printed once: inside the list when it is there, else alone.
		if ( '' !== $stored && ! isset( $tags[ (int) $stored ] ) ) {
			$term = get_term( (int) $stored, 'product_tag' );

			/* translators: %s: the id of a product tag that no longer exists. */
			$tags[ (int) $stored ] = $term instanceof WP_Term ? $term->name : sprintf( __( '%s (not found)', 'xml-feed-for-skroutz-for-woocommerce' ), $stored );
		}

		?>
		<!--suppress HtmlFormInputWithoutLabel -->
		<select id="<?php echo esc_attr( $option ); ?>_tag" name="<?php echo esc_attr( $option ); ?>[tag]" class="<?php echo esc_attr( $search ? 'wc-taxonomy-term-search' : 'select-woo-input' ); ?>" aria-label="<?php echo esc_attr( $aria ); ?>"
			<?php if ( $search ) : ?>
				data-taxonomy="product_tag" data-return_id="true" data-limit="50" data-minimum_input_length="1" data-allow_clear="true" data-placeholder="<?php esc_attr_e( 'Choose a tag…', 'xml-feed-for-skroutz-for-woocommerce' ); ?>"
			<?php endif; ?>>
			<option value=""></option>
			<?php foreach ( $tags as $tag_id => $tag_name ) : ?>
				<option value="<?php echo (int) $tag_id; ?>"<?php selected( (string) $tag_id, $stored ); ?>><?php echo esc_html( $tag_name ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * The line that points to the product screen when the source is the field on the product page.
	 *
	 * @param string $field The field.
	 */
	private function plugin_field_line( string $field ): string {

		if ( 'outlet' === $field ) {
			return __( 'Set in the Export Feeds tab of each product, and of each variation.', 'xml-feed-for-skroutz-for-woocommerce' );
		}

		return __( 'Set in the Export Feeds tab of each product.', 'xml-feed-for-skroutz-for-woocommerce' );
	}

	/**
	 * The description under the inputs of an entry field (Outlet, Expiration Date).
	 *
	 * @param string $field The field.
	 */
	private function entry_description( string $field ): string {

		if ( 'outlet' === $field ) {
			return __( 'Marks which products are sold as outlet. A custom field should contain Yes or No (Ναι / Όχι, and Y/N also work).', 'xml-feed-for-skroutz-for-woocommerce' );
		}

		return __( 'Example: 2026-12-31. Common date formats such as 31/12/2026 are also recognized.', 'xml-feed-for-skroutz-for-woocommerce' );
	}

	/**
	 * An example value of a field, from the Skroutz documentation.
	 *
	 * @param string $field The field.
	 */
	private function example( string $field ): string {

		$examples = [
			'season'            => 'SS26',
			'size_fit'          => 'Regular',
			'author'            => 'Tom Robbins',
			'country_of_origin' => 'Greece',
		];

		return $examples[ $field ] ?? '';
	}

	/**
	 * The product attributes of the shop, slug (without pa_) => label.
	 *
	 * @return array<string, string>
	 */
	private function attributes(): array {

		if ( null === $this->attributes ) {
			$this->attributes = [];
			foreach ( wc_get_attribute_taxonomies() as $taxonomy ) {
				$this->attributes[ (string) $taxonomy->attribute_name ] = (string) $taxonomy->attribute_label;
			}
		}

		return $this->attributes;
	}
}
