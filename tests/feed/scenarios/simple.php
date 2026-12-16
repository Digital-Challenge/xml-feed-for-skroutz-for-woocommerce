<?php
/**
 * Feed scenario suite (spec 018), group simple: the simple-product scenarios of spec 018 R19.
 *
 * The scenarios live in three files by theme (money, data, fields) that share the builders of
 * simple-helpers.php, so no file passes the size limit.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array_merge(
	require __DIR__ . '/simple-money.php',
	require __DIR__ . '/simple-data.php',
	require __DIR__ . '/simple-fields.php',
	require __DIR__ . '/simple-review.php'
);
