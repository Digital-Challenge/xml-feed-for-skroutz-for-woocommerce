<?php
/**
 * Feed scenario suite (spec 018): the settings of a run, answered from memory.
 *
 * Test code, never shipped (.distignore). Run only through WP-CLI on a local QA site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pins every option the feed build reads with a `pre_option_<name>` callback (R7): nothing is saved,
 * so no change-log entry and no row to roll back. The values are in the stored format of the settings page.
 */
class Dicha_Skroutz_Feed_Suite_Settings {

	/**
	 * The pinned values (option => value).
	 *
	 * @var array<string,mixed>
	 */
	private array $values = [];

	/**
	 * The callbacks added, by option.
	 *
	 * @var array<string,Closure>
	 */
	private array $callbacks = [];

	/**
	 * The options of this plugin that were read without a pin.
	 *
	 * @var array<string,bool>
	 */
	private array $unpinned = [];

	/**
	 * If the watcher on every hook is on.
	 *
	 * @var bool
	 */
	private bool $watching = false;

	/**
	 * The values of a profile (R14), in the stored format of the settings page.
	 *
	 * @param string $name base, full or no-tax.
	 *
	 * @return array<string,mixed>
	 */
	public function profile( string $name ): array {
		$empty_field = [
			'source'    => '',
			'attribute' => '',
			'meta_key'  => '',
			'text'      => '',
		];

		$values = [
			// The plugin: every entry of the settings registry.
			'dicha_skroutz_feed_cron'                    => [
				'h' => '',
				'm' => 0,
			],
			'dicha_skroutz_feed_manufacturer'            => [ 'dcs-brand', 'woo__product_brand' ],
			'dicha_skroutz_feed_color'                   => [ 'dcs-colour', 'dcs-χρώμα' ],
			'dicha_skroutz_feed_size'                    => [ 'dcs-size', 'dcs-μέγεθος' ],
			'dicha_skroutz_feed_size_default_one_size'   => '',
			'dicha_skroutz_feed_availability'            => '1',
			'dicha_skroutz_feed_include_backorders'      => '',
			'dicha_skroutz_feed_title_attributes'        => [],
			'dicha_skroutz_feed_description'             => 'short',
			'dicha_skroutz_feed_global_markup'           => '',
			'dicha_skroutz_feed_enable_ean_field'        => '',
			'dicha_skroutz_incl_excl_mode_categories'    => '0',
			'dicha_skroutz_incl_excl_mode_tags'          => '0',
			'dicha_skroutz_feed_filter_categories'       => [],
			'dicha_skroutz_feed_filter_tags'             => [],
			'dicha_skroutz_feed_shipping_cost'           => '',
			'dicha_skroutz_feed_free_shipping'           => '',
			'dicha_skroutz_feed_log_level'               => 'disabled',
			'dicha_skroutz_feed_monitor_enabled'         => '',
			'dicha_skroutz_feed_monitor_email'           => '',
			'dicha_skroutz_feed_season'                  => $empty_field,
			'dicha_skroutz_feed_size_fit'                => $empty_field,
			'dicha_skroutz_feed_author'                  => $empty_field,
			'dicha_skroutz_feed_country_of_origin'       => $empty_field,
			'dicha_skroutz_feed_outlet'                  => $empty_field + [ 'tag' => '' ],
			'dicha_skroutz_feed_expiration_date'         => $empty_field,
			'dicha_skroutz_feed_specifications'          => [],
			'dicha_skroutz_feed_private_file_name'       => '',
			'dicha_skroutz_feed_file_key'                => '',
			'dicha_skroutz_feed_agent_access'            => 'off',
			'dicha_skroutz_feed_agent_access_until'      => '',
			// WooCommerce, pinned the same in every profile.
			'woocommerce_default_country'                => 'GR',
			'woocommerce_tax_based_on'                   => 'base',
			'woocommerce_price_num_decimals'             => '2',
			'woocommerce_tax_round_at_subtotal'          => 'no',
			'woocommerce_manage_stock'                   => 'yes',
			'woocommerce_weight_unit'                    => 'kg',
			'default_product_cat'                        => 0,
			// WooCommerce, what the profiles differ in.
			'woocommerce_calc_taxes'                     => 'yes',
			'woocommerce_prices_include_tax'             => 'yes',
			'woocommerce_hide_out_of_stock_items'        => 'no',
		];

		if ( 'full' === $name ) {
			$values['woocommerce_prices_include_tax']      = 'no';
			$values['woocommerce_hide_out_of_stock_items'] = 'yes';
			$values['dicha_skroutz_feed_availability']     = '2';
			$values['dicha_skroutz_feed_global_markup']    = '10';
			$values['dicha_skroutz_feed_shipping_cost']    = '3.50';
			$values['dicha_skroutz_feed_free_shipping']    = '50';
			$values['dicha_skroutz_feed_include_backorders'] = 'yes';
			$values['dicha_skroutz_feed_enable_ean_field'] = 'yes';
			$values['dicha_skroutz_feed_size_default_one_size'] = 'yes';
			$values['dicha_skroutz_feed_description']      = 'long';
			$values['dicha_skroutz_feed_title_attributes'] = [ 'dcs-material' ];
		} elseif ( 'no-tax' === $name ) {
			$values['woocommerce_calc_taxes']          = 'no';
			$values['dicha_skroutz_feed_availability'] = '2.5';
		}

		return $values;
	}

	/**
	 * Pins the values: `get_option()` of each returns it, whatever the database holds.
	 *
	 * @param array<string,mixed> $values Option => value.
	 *
	 * @return void
	 */
	public function apply( array $values ): void {
		$this->clear();

		$this->values = $values;

		foreach ( $values as $option => $value ) {
			$this->callbacks[ $option ] = function () use ( $option ) {
				return $this->values[ $option ];
			};

			add_filter( 'pre_option_' . $option, $this->callbacks[ $option ], PHP_INT_MAX );
		}
	}

	/**
	 * Removes every pin: the options answer from the database again.
	 *
	 * @return void
	 */
	public function clear(): void {
		foreach ( $this->callbacks as $option => $callback ) {
			remove_filter( 'pre_option_' . $option, $callback, PHP_INT_MAX );
		}

		$this->callbacks = [];
		$this->values    = [];
	}

	/**
	 * Starts or stops recording the options of this plugin that are read without a pin.
	 *
	 * @param bool $on True to record.
	 *
	 * @return void
	 */
	public function watch( bool $on ): void {
		if ( $on && ! $this->watching ) {
			add_filter( 'all', [ $this, 'record_read' ] );
		} elseif ( ! $on && $this->watching ) {
			remove_filter( 'all', [ $this, 'record_read' ] );
		}

		$this->watching = $on;
	}

	/**
	 * The callback on every hook: notes a `pre_option_dicha_skroutz*` that has no pin.
	 *
	 * @param string $tag The hook name.
	 *
	 * @return void
	 */
	public function record_read( $tag ): void {
		if ( is_string( $tag ) && 0 === strpos( $tag, 'pre_option_dicha_skroutz' ) ) {
			$option = substr( $tag, strlen( 'pre_option_' ) );

			if ( ! array_key_exists( $option, $this->values ) ) {
				$this->unpinned[ $option ] = true;
			}
		}
	}

	/**
	 * The options of this plugin read without a pin since the last call, as failure texts.
	 *
	 * @return string[]
	 */
	public function unpinned_reads(): array {
		$reads          = array_map( fn( $option ) => 'unpinned option read: ' . $option, array_keys( $this->unpinned ) );
		$this->unpinned = [];

		return $reads;
	}
}
