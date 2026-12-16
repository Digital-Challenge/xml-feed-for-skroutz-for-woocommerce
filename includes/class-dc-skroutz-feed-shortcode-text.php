<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes shortcode tags from a text and keeps the text they wrap. Nothing is rendered.
 *
 * WordPress `strip_shortcodes()` is not used: it drops the content a registered shortcode wraps, which
 * deletes the text of `[vc_column_text]Hello[/vc_column_text]`, and it knows only the shortcodes registered
 * in the current request (a WP-CLI or Action Scheduler run has no WPBakery). So the registered tags and
 * every WPBakery `vc_*` tag are matched here.
 */
class Dicha_Skroutz_Feed_Shortcode_Text {

	/**
	 * Drops the opening, closing and self-closing tags of the registered shortcodes and of the `vc_*` ones.
	 *
	 * Bracketed text that is not such a tag (`[1]`, `[new]`) and an escaped shortcode (`[[gallery]]`) stay.
	 *
	 * @param string $text The text.
	 *
	 * @return string
	 */
	public static function strip_tags_keep_text( string $text ): string {

		if ( false === strpos( $text, '[' ) ) {
			return $text;
		}

		global $shortcode_tags;

		$names = [ 'vc_[\w-]*' ];

		foreach ( array_keys( (array) $shortcode_tags ) as $tag ) {
			$names[] = preg_quote( (string) $tag, '/' );
		}

		$pattern = '/(?<!\[)\[\/?(?:' . implode( '|', $names ) . ')(?=[\s\]\/])(?:"[^"]*+"|\'[^\']*+\'|[^\]"\']++)*+\](?!\])/';
		$result  = preg_replace( $pattern, '', $text );

		return null === $result ? $text : $result;
	}
}
