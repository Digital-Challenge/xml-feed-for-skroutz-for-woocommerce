<?php
/**
 * Feed scenario suite (spec 018): the printed report.
 *
 * Test code, never shipped (.distignore). Run only through WP-CLI on a local QA site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One line per scenario, the failures under it, then the invariants, the database check and the totals (R13).
 */
class Dicha_Skroutz_Feed_Suite_Report {

	/**
	 * Scenarios that passed.
	 *
	 * @var int
	 */
	private int $passed = 0;

	/**
	 * Scenarios that were skipped (not a pass, not a failure).
	 *
	 * @var int
	 */
	private int $skipped = 0;

	/**
	 * Scenarios, invariant checks and the like that failed.
	 *
	 * @var int
	 */
	private int $failed = 0;

	/**
	 * Prints one line.
	 *
	 * @param string $text The text.
	 *
	 * @return void
	 */
	public function line( string $text ): void {
		WP_CLI::line( $text );
	}

	/**
	 * The header: site, versions, groups and the callbacks removed from the hooks.
	 *
	 * @param string[]                                $groups  The groups of the run.
	 * @param array<int,array{0:string,1:int,2:string}> $removed The removed callbacks.
	 *
	 * @return void
	 */
	public function header( array $groups, array $removed ): void {
		$this->line( 'Feed scenario suite: ' . home_url() );
		$this->line( 'WordPress ' . get_bloginfo( 'version' ) . ', WooCommerce ' . WC()->version . ', PHP ' . PHP_VERSION . ', plugin ' . DICHA_SKROUTZ_FEED_VERSION );
		$this->line( 'Groups: ' . implode( ', ', $groups ) );
		$this->line( 'Third-party callbacks removed for the run: ' . count( $removed ) );

		foreach ( $removed as $callback ) {
			$this->line( '  ' . $callback[0] . ' (priority ' . $callback[1] . ') ' . $callback[2] );
		}

		$this->line( '' );
	}

	/**
	 * A scenario's result: its line, the pin and the failures.
	 *
	 * @param string   $id       The scenario id.
	 * @param string   $profile  The profile.
	 * @param string   $pinned   The F-UP text of a pinned expectation, or ''.
	 * @param string[] $failures The failure lines, empty when it passed.
	 *
	 * @return void
	 */
	public function scenario( string $id, string $profile, string $pinned, array $failures ): void {
		$this->tally( [] === $failures );
		$this->line( ( [] === $failures ? '[PASS] ' : '[FAIL] ' ) . $id . ' (' . $profile . ')' . ( '' === $pinned ? '' : ' - pinned ' . $pinned ) );

		foreach ( $failures as $failure ) {
			$this->line( '         ' . $failure );
		}
	}

	/**
	 * A scenario that could not run on this site: reported as SKIP with the reason, never as a pass.
	 *
	 * @param string $id      The scenario id.
	 * @param string $profile The profile.
	 * @param string $reason  Why.
	 *
	 * @return void
	 */
	public function skip( string $id, string $profile, string $reason ): void {
		++$this->skipped;
		$this->line( '[SKIP] ' . $id . ' (' . $profile . ') - ' . $reason );
	}

	/**
	 * The result of the invariants of a profile.
	 *
	 * @param string   $profile    The profile.
	 * @param int      $products   The number of products the feed held.
	 * @param string[] $violations The violations, empty when none.
	 *
	 * @return void
	 */
	public function invariants( string $profile, int $products, array $violations ): void {
		$this->tally( [] === $violations );
		$this->line( ( [] === $violations ? '[PASS] ' : '[FAIL] ' ) . 'invariants (' . $profile . '), ' . $products . ' products' );

		foreach ( $violations as $violation ) {
			$this->line( '         ' . $violation );
		}
	}

	/**
	 * A line that is only information.
	 *
	 * @param string $text The text.
	 *
	 * @return void
	 */
	public function note( string $text ): void {
		$this->line( '[NOTE] ' . $text );
	}

	/**
	 * Counts a pass or a failure.
	 *
	 * @param bool $passed If it passed.
	 *
	 * @return void
	 */
	public function tally( bool $passed ): void {
		if ( $passed ) {
			++$this->passed;
		} else {
			++$this->failed;
		}
	}

	/**
	 * The number of failures so far.
	 *
	 * @return int
	 */
	public function failed(): int {
		return $this->failed;
	}

	/**
	 * The totals line.
	 *
	 * @param float $seconds The whole run.
	 *
	 * @return void
	 */
	public function totals( float $seconds ): void {
		$this->line( '' );
		$this->line( $this->passed . ' passed, ' . $this->failed . ' failed, ' . $this->skipped . ' skipped, ' . round( $seconds, 1 ) . ' s' );
	}
}
