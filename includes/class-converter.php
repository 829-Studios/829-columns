<?php
/**
 * Rewrites Column Shortcodes and Easy Columns tags into e29 shortcodes.
 *
 * Pure string work with no WordPress calls, so it can be unit-tested on its
 * own. The WP-CLI command feeds it post content, meta values and widgets.
 *
 * @package E29\Columns
 */

namespace E29\Columns;

defined( 'ABSPATH' ) || exit;

/**
 * Legacy-to-e29 shortcode converter.
 *
 * A run of legacy columns becomes one [e29_row]. The row closes at the
 * column marked _last (Column Shortcodes) or _end (Easy Columns), at an
 * Easy Columns divider/clear tag, or, failing those, at the next
 * non-column content (reported as a warning).
 *
 * Content the converter can't map safely (nested columns, unbalanced tags)
 * is returned unchanged with an error, for manual review.
 */
final class Converter {

	/** Column Shortcodes base name => e29 width. */
	const CS_WIDTHS = array(
		'one_half'     => '1/2',
		'one_third'    => '1/3',
		'two_third'    => '2/3',
		'one_fourth'   => '1/4',
		'three_fourth' => '3/4',
		'one_fifth'    => '1/5',
		'two_fifth'    => '2/5',
		'three_fifth'  => '3/5',
		'four_fifth'   => '4/5',
		'one_sixth'    => '1/6',
		'five_sixth'   => '5/6',
	);

	/** Easy Columns size => e29 width. */
	const EC_WIDTHS = array(
		'1half'    => '1/2',
		'1third'   => '1/3',
		'2third'   => '2/3',
		'1quarter' => '1/4',
		'3quarter' => '3/4',
		'1fifth'   => '1/5',
		'2fifth'   => '2/5',
		'3fifth'   => '3/5',
		'4fifth'   => '4/5',
	);

	/** Easy Columns wrapper => e29 wrapper. */
	const EC_DIVS = array(
		'ezdiv'  => 'e29_div',
		'wpdiv'  => 'e29_div',
		'ezdiv1' => 'e29_div1',
		'ezdiv2' => 'e29_div2',
		'ezdiv3' => 'e29_div3',
		'ezdiv4' => 'e29_div4',
		'ezdiv5' => 'e29_div5',
	);

	/** Easy Columns clearing tags (they become row breaks). */
	const EC_BREAKS = array( 'divider', 'end_left', 'end_right', 'end_both' );

	/**
	 * Legacy tag name => what it means.
	 *
	 * @var array<string,array{type:string,width?:string,last?:bool,to?:string}>
	 */
	private $tags = array();

	/**
	 * Regex matching any legacy tag.
	 *
	 * @var string
	 */
	private $pattern = '';

	/**
	 * Build the tag map.
	 *
	 * @param string $cs_prefix Column Shortcodes prefix (its cpsh_prefix filter), usually empty.
	 */
	public function __construct( string $cs_prefix = '' ) {
		foreach ( self::CS_WIDTHS as $base => $width ) {
			$this->tags[ $cs_prefix . $base ]           = array(
				'type'  => 'col',
				'width' => $width,
				'last'  => false,
			);
			$this->tags[ $cs_prefix . $base . '_last' ] = array(
				'type'  => 'col',
				'width' => $width,
				'last'  => true,
			);
		}
		// full_width spans the row on its own, so it opens and closes one.
		$this->tags[ $cs_prefix . 'full_width' ] = array(
			'type'  => 'col',
			'width' => '1/1',
			'last'  => true,
		);

		foreach ( array( 'ezcol_', 'wpcol_' ) as $prefix ) {
			foreach ( self::EC_WIDTHS as $size => $width ) {
				$this->tags[ $prefix . $size ]          = array(
					'type'  => 'col',
					'width' => $width,
					'last'  => false,
				);
				$this->tags[ $prefix . $size . '_end' ] = array(
					'type'  => 'col',
					'width' => $width,
					'last'  => true,
				);
			}
			foreach ( self::EC_BREAKS as $break ) {
				$this->tags[ $prefix . $break ] = array( 'type' => 'break' );
			}
		}

		foreach ( self::EC_DIVS as $from => $to ) {
			$this->tags[ $from ] = array(
				'type' => 'div',
				'to'   => $to,
			);
		}

		$names = array_keys( $this->tags );
		usort(
			$names,
			static function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);
		$names = array_map(
			static function ( $name ) {
				return preg_quote( $name, '#' );
			},
			$names
		);

		// [tag attrs], [/tag], [tag /]. Escaped [[tag]] is left alone.
		$this->pattern = '#(?<!\[)\[(/?)(' . implode( '|', $names ) . ')(?=[\s\]/])([^\]]*?)(/?)\](?!\])#';
	}

	/**
	 * Count legacy tags (opening and self-closing tags only) in $content.
	 *
	 * Also reports Easy Columns-style tags it doesn't recognize, under the
	 * key "unknown:<tag>", so odd forks show up in a scan.
	 *
	 * @param string $content Content to scan.
	 * @return array<string,int>
	 */
	public function count( string $content ): array {
		$counts = array();
		if ( preg_match_all( $this->pattern, $content, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $m ) {
				if ( '/' === $m[1] ) {
					continue;
				}
				$counts[ $m[2] ] = isset( $counts[ $m[2] ] ) ? $counts[ $m[2] ] + 1 : 1;
			}
		}

		if ( preg_match_all( '#(?<!\[)\[((?:ezcol|wpcol)_[a-z0-9_]+|ezdiv[a-z0-9_]*|wpdiv[a-z0-9_]*)(?=[\s\]/])#i', $content, $unknown ) ) {
			foreach ( $unknown[1] as $tag ) {
				if ( ! isset( $this->tags[ $tag ] ) ) {
					$key            = 'unknown:' . $tag;
					$counts[ $key ] = isset( $counts[ $key ] ) ? $counts[ $key ] + 1 : 1;
				}
			}
		}

		ksort( $counts );
		return $counts;
	}

	/**
	 * Whether $content contains any legacy tag.
	 *
	 * @param string $content Content to check.
	 */
	public function has_legacy( string $content ): bool {
		return 1 === preg_match( $this->pattern, $content );
	}

	/**
	 * Convert $content.
	 *
	 * @param string $content Content to convert.
	 * @return array{content:string,changed:bool,warnings:string[],error:string}
	 */
	public function convert( string $content ): array {
		$result = array(
			'content'  => $content,
			'changed'  => false,
			'warnings' => array(),
			'error'    => '',
		);

		if ( ! preg_match_all( $this->pattern, $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			return $result;
		}

		$out      = '';
		$cursor   = 0;
		$in_row   = false;
		$open_col = null; // Legacy width of the open column, or null.
		$divs     = array(); // Stack of open legacy div tags.
		$warnings = array();

		foreach ( $matches as $m ) {
			$raw         = $m[0][0];
			$offset      = $m[0][1];
			$is_close    = ( '/' === $m[1][0] );
			$name        = $m[2][0];
			$attr_string = $m[3][0];
			$self_close  = ( '/' === $m[4][0] );
			$spec        = $this->tags[ $name ];

			// Text between the previous tag and this one.
			$text    = substr( $content, $cursor, $offset - $cursor );
			$cursor  = $offset + strlen( $raw );
			$is_text = ! self::is_blank( $text );

			if ( $in_row && null === $open_col && $is_text ) {
				// Stray content between columns: end the row before it.
				$out       .= '[/e29_row]';
				$in_row     = false;
				$warnings[] = 'Row closed early: content sits between columns with no _last/_end tag.';
			}
			$out .= $text;

			switch ( $spec['type'] ) {
				case 'col':
					if ( $is_close ) {
						if ( null === $open_col ) {
							return self::fail( $result, "Closing [/{$name}] has no matching opening tag." );
						}
						if ( $open_col !== $spec['width'] ) {
							return self::fail( $result, "[/{$name}] closes a {$open_col} column; tags don't match." );
						}
						$out     .= '[/e29_col]';
						$open_col = null;
						if ( $spec['last'] ) {
							$out   .= '[/e29_row]';
							$in_row = false;
						}
						break;
					}

					if ( null !== $open_col ) {
						return self::fail( $result, "Nested columns ([{$name}] inside another column) need manual conversion." );
					}
					if ( ! $in_row ) {
						$out   .= '[e29_row]';
						$in_row = true;
					}
					$out     .= '[e29_col width="' . $spec['width'] . '"' . self::attrs( $attr_string ) . ']';
					$open_col = $spec['width'];

					if ( $self_close ) {
						$out     .= '[/e29_col]';
						$open_col = null;
						if ( $spec['last'] ) {
							$out   .= '[/e29_row]';
							$in_row = false;
						}
					}
					break;

				case 'break':
					if ( null !== $open_col ) {
						$warnings[] = "[{$name}] inside a column was dropped.";
					} elseif ( $in_row ) {
						$out   .= '[/e29_row]';
						$in_row = false;
					}
					// Clearing tags print nothing in the new grid.
					break;

				case 'div':
					if ( $is_close ) {
						if ( end( $divs ) !== $name ) {
							return self::fail( $result, "Closing [/{$name}] doesn't match the open wrapper." );
						}
						array_pop( $divs );
						$out .= '[/' . $spec['to'] . ']';
						break;
					}
					$out .= '[' . $spec['to'] . self::attrs( $attr_string ) . ( $self_close ? ' /' : '' ) . ']';
					if ( ! $self_close ) {
						$divs[] = $name;
					}
					break;
			}
		}

		$tail = substr( $content, $cursor );
		if ( $in_row && null === $open_col && ! self::is_blank( $tail ) ) {
			$out       .= '[/e29_row]';
			$in_row     = false;
			$warnings[] = 'Row closed early: content follows the last column with no _last/_end tag.';
		}
		$out .= $tail;

		if ( null !== $open_col ) {
			return self::fail( $result, 'A column is never closed.' );
		}
		if ( $divs ) {
			return self::fail( $result, 'A wrapper ([ezdiv]/[wpdiv]) is never closed.' );
		}
		if ( $in_row ) {
			$out       .= '[/e29_row]';
			$warnings[] = 'Row closed at the end of the content (no _last/_end tag).';
		}

		$result['content']  = $out;
		$result['changed']  = ( $out !== $content );
		$result['warnings'] = array_values( array_unique( $warnings ) );
		return $result;
	}

	/**
	 * Carry attributes over unchanged, normalized to double quotes.
	 *
	 * @param string $attr_string Raw attribute text from the legacy tag.
	 * @return string
	 */
	private static function attrs( string $attr_string ): string {
		$out = '';
		if ( preg_match_all( '#([a-zA-Z_][\w-]*)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\']+))#', $attr_string, $pairs, PREG_SET_ORDER ) ) {
			foreach ( $pairs as $pair ) {
				$key   = strtolower( $pair[1] );
				$value = isset( $pair[4] ) && '' !== $pair[4] ? $pair[4] : ( isset( $pair[3] ) && '' !== $pair[3] ? $pair[3] : $pair[2] );
				if ( 'width' === $key ) {
					continue; // The width comes from the tag name.
				}
				$out .= ' ' . $key . '="' . str_replace( '"', '&quot;', $value ) . '"';
			}
		}
		return $out;
	}

	/**
	 * True when $text is only whitespace, empty paragraphs or line breaks.
	 *
	 * @param string $text Text between tags.
	 */
	private static function is_blank( string $text ): bool {
		return '' === trim( (string) preg_replace( '#</?p[^>]*>|<br\s*/?>|&nbsp;|\x{00A0}#iu', '', $text ) );
	}

	/**
	 * Return $result unchanged with an error.
	 *
	 * @param array  $result  The result being built.
	 * @param string $message Why conversion stopped.
	 * @return array
	 */
	private static function fail( array $result, string $message ): array {
		$result['error'] = $message;
		return $result;
	}
}
