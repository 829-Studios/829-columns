<?php
/**
 * Small HTML helpers shared by the shortcode renderers.
 *
 * @package E29\Columns
 */

namespace E29\Columns;

defined( 'ABSPATH' ) || exit;

/**
 * Attribute building and content cleanup.
 */
final class Html {

	/** Marker printed after each row so unwrap_rows() can find its end. */
	const ROW_END = '<!--/e29-row-->';

	/**
	 * Build an attribute string from a map, skipping empty values.
	 *
	 * @param array<string,string> $attrs Attribute name => raw value.
	 * @return string Leading-space attribute string, values escaped.
	 */
	public static function attrs( array $attrs ): string {
		$out = '';
		foreach ( $attrs as $name => $value ) {
			$value = (string) $value;
			if ( '' === $value ) {
				continue;
			}
			$out .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
		return $out;
	}

	/**
	 * Split a user-supplied class list into sanitized class names.
	 *
	 * @param string $classes Space-separated class names.
	 * @return string[]
	 */
	public static function classes( string $classes ): array {
		$clean = array();
		foreach ( preg_split( '/\s+/', trim( $classes ) ) as $class ) {
			$class = sanitize_html_class( $class );
			if ( '' !== $class ) {
				$clean[] = $class;
			}
		}
		return $clean;
	}

	/**
	 * Run inline CSS through WordPress' safe CSS filter.
	 *
	 * @param string $css Declarations, e.g. "padding: 10px; color: red".
	 * @return string
	 */
	public static function style( string $css ): string {
		$css = trim( $css );
		if ( '' === $css ) {
			return '';
		}
		return safecss_filter_attr( $css );
	}

	/**
	 * Whether $value is a CSS padding shorthand: one to four lengths.
	 *
	 * Padding is built into a style attribute, so anything else (a
	 * semicolon and another property) must not get through.
	 *
	 * @param string $value Padding attribute.
	 * @return bool
	 */
	public static function is_padding( string $value ): bool {
		$parts = preg_split( '/\s+/', trim( $value ) );
		if ( ! $parts || count( $parts ) > 4 ) {
			return false;
		}
		foreach ( $parts as $part ) {
			if ( ! preg_match( '/^-?(?:\d+(?:\.\d+)?|\.\d+)(?:px|em|rem|%|vw|vh|pt|ch|ex)?$/i', $part ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Strip the stray paragraph and line break tags wpautop leaves at the
	 * edges of shortcode content (a closing tag on its own line becomes a
	 * trailing <br />).
	 *
	 * @param string|null $content Shortcode content.
	 * @return string
	 */
	public static function trim_autop( $content ): string {
		$content = (string) $content;
		$content = preg_replace( '#^\s*(?:</p>|<br\s*/?>)+|(?:<p>|<br\s*/?>)+\s*$#i', '', trim( $content ) );
		return trim( (string) $content );
	}

	/**
	 * Undo the paragraph and line-break tags wpautop wraps around rows.
	 *
	 * Runs on the_content after shortcodes render. A row on its own line
	 * otherwise lands inside <p>...<br /></p>, which adds stray spacing.
	 *
	 * @param string $html Rendered content.
	 * @return string
	 */
	public static function unwrap_rows( $html ) {
		if ( ! is_string( $html ) || false === strpos( $html, self::ROW_END ) ) {
			return $html;
		}
		$start = '(<div class="e29-row[ "])';
		$html  = (string) preg_replace( '#<p>\s*' . $start . '#', '$1', $html );
		$html  = (string) preg_replace( '#<br\s*/?>\s*' . $start . '#', '$1', $html );
		return (string) preg_replace( '#' . preg_quote( self::ROW_END, '#' ) . '(?:\s*<br\s*/?>)?(?:\s*</p>)?#', '', $html );
	}

	/**
	 * Remove whitespace, paragraph tags and line breaks that wpautop puts
	 * between [e29_col] tags inside a row, so the row's only children are
	 * its columns.
	 *
	 * @param string $content Raw (unrendered) row content.
	 * @return string
	 */
	public static function clean_row( string $content ): string {
		$gap = '(?:\s|&nbsp;|</?p>|<br\s*/?>)+';
		$col = '(?=\[e29_col[\s\]])';

		$content = (string) preg_replace( '#^' . $gap . $col . '#i', '', $content );
		$content = (string) preg_replace( '#(\[/e29_col\])' . $gap . $col . '#i', '$1', $content );
		$content = (string) preg_replace( '#(\[/e29_col\])' . $gap . '$#i', '$1', $content );

		return $content;
	}
}
