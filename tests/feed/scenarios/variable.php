<?php
/**
 * Feed scenario suite (spec 018), group variable: the other variable-product scenarios of spec 018 R17.
 *
 * The scenarios live in three files by theme (grouping, stock, details) that share the builders of
 * variable-helpers.php, so no file passes the size limit.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array_merge(
	require __DIR__ . '/variable-grouping.php',
	require __DIR__ . '/variable-stock.php',
	require __DIR__ . '/variable-details.php',
	require __DIR__ . '/variable-review.php',
	require __DIR__ . '/variable-second.php'
);
