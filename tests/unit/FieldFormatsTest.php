<?php
/**
 * Tests for the Outlet words and the date formats of the feed (spec 014, requirements 4 and 5).
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-field-formats.php';

class FieldFormatsTest extends Dicha_Skroutz_Feed_Test_Case {

	protected function set_up(): void {
		parent::set_up();
		Functions\when( 'wp_date' )->alias(
			static function ( $format, $timestamp = null ) {
				return gmdate( $format, $timestamp );
			}
		);
	}

	/**
	 * Kind: logic. The constants are the two values the feed writes.
	 */
	public function test_outlet_constants_are_y_and_n(): void {
		$this->assertSame( 'Y', Dicha_Skroutz_Feed_Field_Formats::OUTLET_YES );
		$this->assertSame( 'N', Dicha_Skroutz_Feed_Field_Formats::OUTLET_NO );
	}

	/**
	 * Kind: logic. Every yes word gives Y, in any case and with spaces around.
	 */
	public function test_outlet_yes_words_give_y_in_any_case(): void {
		foreach ( [ 'y', 'Y', 'yes', 'Yes', 'YES', '1', 'true', 'TRUE', 'on', 'On', 'ναι', 'Ναι', 'ΝΑΙ', '  yes ', "Y\n" ] as $raw ) {
			$this->assertSame( 'Y', Dicha_Skroutz_Feed_Field_Formats::outlet( $raw ), $raw );
		}
	}

	/**
	 * Kind: logic. Every no word gives N, in any case, the Greek one with and without the accent.
	 */
	public function test_outlet_no_words_give_n_in_any_case(): void {
		foreach ( [ 'n', 'N', 'no', 'No', 'NO', '0', 'false', 'False', 'off', 'OFF', 'όχι', 'Όχι', 'ΌΧΙ', 'οχι', 'ΟΧΙ', ' no ' ] as $raw ) {
			$this->assertSame( 'N', Dicha_Skroutz_Feed_Field_Formats::outlet( $raw ), $raw );
		}
	}

	/**
	 * Kind: logic. Anything else is no value: nothing is guessed.
	 */
	public function test_outlet_of_any_other_value_is_empty(): void {
		foreach ( [ '', '   ', 'maybe', '2', '-1', 'yess', 'y es', 'ναι ναι', 'Yes, No', 'null' ] as $raw ) {
			$this->assertSame( '', Dicha_Skroutz_Feed_Field_Formats::outlet( $raw ), $raw );
		}
	}

	/**
	 * Kind: logic. A date that is already YYYY-MM-DD stays as it is, trimmed.
	 */
	public function test_date_in_the_recommended_format_is_unchanged(): void {
		$this->assertSame( '2027-05-30', Dicha_Skroutz_Feed_Field_Formats::date( '2027-05-30' ) );
		$this->assertSame( '2027-05-30', Dicha_Skroutz_Feed_Field_Formats::date( "  2027-05-30 \n" ) );
	}

	/**
	 * Kind: logic. Empty gives empty.
	 */
	public function test_date_of_an_empty_value_is_empty(): void {
		$this->assertSame( '', Dicha_Skroutz_Feed_Field_Formats::date( '' ) );
		$this->assertSame( '', Dicha_Skroutz_Feed_Field_Formats::date( '   ' ) );
	}

	/**
	 * Kind: logic. A date with a time keeps its date part (ACF Date Time Picker, ISO 8601).
	 */
	public function test_date_with_a_time_keeps_the_date_part(): void {
		$this->assertSame( '2027-05-30', Dicha_Skroutz_Feed_Field_Formats::date( '2027-05-30 10:00:00' ) );
		$this->assertSame( '2027-05-30', Dicha_Skroutz_Feed_Field_Formats::date( '2027-05-30T10:00:00+02:00' ) );
	}

	/**
	 * Kind: logic. ACF Date Picker saves YYYYMMDD.
	 */
	public function test_date_of_eight_digits_is_year_month_day(): void {
		$this->assertSame( '2027-11-30', Dicha_Skroutz_Feed_Field_Formats::date( '20271130' ) );
	}

	/**
	 * Kind: logic. Year first with a slash or a dot, month and day padded to two digits.
	 */
	public function test_date_year_first_with_slashes_or_dots_is_padded(): void {
		$this->assertSame( '2027-05-03', Dicha_Skroutz_Feed_Field_Formats::date( '2027/5/3' ) );
		$this->assertSame( '2027-12-31', Dicha_Skroutz_Feed_Field_Formats::date( '2027.12.31' ) );
		$this->assertSame( '2027/12.31', Dicha_Skroutz_Feed_Field_Formats::date( '2027/12.31' ), 'Mixed separators are not a date.' );
	}

	/**
	 * Kind: logic. Day first with a slash, a dash or a dot, never the American order.
	 */
	public function test_date_day_first_with_slashes_dashes_or_dots(): void {
		$this->assertSame( '2027-12-31', Dicha_Skroutz_Feed_Field_Formats::date( '31/12/2027' ) );
		$this->assertSame( '2027-12-31', Dicha_Skroutz_Feed_Field_Formats::date( '31-12-2027' ) );
		$this->assertSame( '2027-12-31', Dicha_Skroutz_Feed_Field_Formats::date( '31.12.2027' ) );
		$this->assertSame( '2027-06-05', Dicha_Skroutz_Feed_Field_Formats::date( '5-6-2027' ) );
		$this->assertSame( '31/12-2027', Dicha_Skroutz_Feed_Field_Formats::date( '31/12-2027' ), 'Mixed separators are not a date.' );
	}

	/**
	 * Kind: logic. 05/06/2026 is the 5th of June, not the 6th of May.
	 */
	public function test_date_05_06_2026_is_the_fifth_of_june(): void {
		$this->assertSame( '2026-06-05', Dicha_Skroutz_Feed_Field_Formats::date( '05/06/2026' ) );
	}

	/**
	 * Kind: logic. A match that is not a real date is written unchanged.
	 */
	public function test_date_that_is_not_a_calendar_date_is_unchanged(): void {
		foreach ( [ '31/02/2027', '13/13/2027', '2027/13/01', '20271331', '29/02/2027' ] as $raw ) {
			$this->assertSame( $raw, Dicha_Skroutz_Feed_Field_Formats::date( $raw ), $raw );
		}
		$this->assertSame( '2028-02-29', Dicha_Skroutz_Feed_Field_Formats::date( '29/02/2028' ) );
	}

	/**
	 * Kind: logic. A Unix time of 9 or 10 digits goes through wp_date() as Y-m-d.
	 */
	public function test_date_of_a_unix_time_uses_wp_date(): void {
		$this->assertSame( '2027-12-31', Dicha_Skroutz_Feed_Field_Formats::date( '1830254400' ) );
		$this->assertSame( '2001-09-09', Dicha_Skroutz_Feed_Field_Formats::date( '999999999' ) );
	}

	/**
	 * Kind: logic. A number of another length is not a date and stays as it is.
	 */
	public function test_date_of_other_numbers_and_words_is_the_trimmed_raw_value(): void {
		$this->assertSame( '1234567', Dicha_Skroutz_Feed_Field_Formats::date( ' 1234567 ' ) );
		$this->assertSame( '12345678901', Dicha_Skroutz_Feed_Field_Formats::date( '12345678901' ) );
		$this->assertSame( 'next spring', Dicha_Skroutz_Feed_Field_Formats::date( ' next spring ' ) );
	}

	/**
	 * Kind: logic. is_date() accepts only a real YYYY-MM-DD.
	 */
	public function test_is_date_accepts_only_a_real_year_month_day(): void {
		$this->assertTrue( Dicha_Skroutz_Feed_Field_Formats::is_date( '2027-05-30' ) );
		$this->assertTrue( Dicha_Skroutz_Feed_Field_Formats::is_date( '2028-02-29' ) );
		foreach ( [ '', '2027-02-30', '2027-13-01', '2027-5-30', '30/05/2027', '20270530', '2027-05-30 10:00:00', 'next spring' ] as $value ) {
			$this->assertFalse( Dicha_Skroutz_Feed_Field_Formats::is_date( $value ), $value );
		}
	}
}
