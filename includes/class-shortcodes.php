<?php
/**
 * The e29 shortcodes: [e29_row], [e29_col], [e29_div] .. [e29_div5].
 *
 * @package E29\Columns
 */

namespace E29\Columns;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the plugin's own row/column shortcodes.
 *
 * Usage:
 *
 *     [e29_row gap="md" stack="md"]
 *       [e29_col width="1/3"]...[/e29_col]
 *       [e29_col width="2/3"]...[/e29_col]
 *     [/e29_row]
 */
final class Shortcodes {

	/** Allowed column widths => CSS class suffix. */
	const WIDTHS = array(
		'1/1' => '1-1',
		'1/2' => '1-2',
		'1/3' => '1-3',
		'2/3' => '2-3',
		'1/4' => '1-4',
		'3/4' => '3-4',
		'1/5' => '1-5',
		'2/5' => '2-5',
		'3/5' => '3-5',
		'4/5' => '4-5',
		'1/6' => '1-6',
		'5/6' => '5-6',
	);

	/** Allowed values for the row's gap attribute. */
	const GAPS = array( 'none', 'sm', 'md', 'lg' );

	/** Breakpoints at which a row's columns stack to full width. */
	const STACKS = array( 'none', 'sm', 'md', 'lg' );

	/** Allowed values for the row's align attribute. */
	const ALIGNS = array( 'top', 'center', 'bottom', 'stretch' );

	/**
	 * WordPress can't nest a shortcode inside itself, so the div wrapper
	 * comes in numbered copies (Easy Columns did the same with ezdiv1-5).
	 */
	const DIV_TAGS = array( 'e29_div', 'e29_div1', 'e29_div2', 'e29_div3', 'e29_div4', 'e29_div5' );

	/**
	 * Register the shortcodes. Runs on init.
	 */
	public static function register(): void {
		add_shortcode( 'e29_row', array( self::class, 'row' ) );
		add_shortcode( 'e29_col', array( self::class, 'col' ) );
		foreach ( self::DIV_TAGS as $tag ) {
			add_shortcode( $tag, array( self::class, 'div' ) );
		}
	}

	/**
	 * [e29_row gap="md" stack="md" align="" class="" id=""]
	 *
	 * @param array|string $atts    Shortcode attributes.
	 * @param string|null  $content Inner content.
	 * @param string       $tag     Shortcode tag.
	 * @return string
	 */
	public static function row( $atts, $content = null, $tag = 'e29_row' ): string {
		$atts = shortcode_atts(
			array(
				'gap'   => 'md',
				'stack' => 'md',
				'align' => '',
				'class' => '',
				'id'    => '',
			),
			$atts,
			$tag
		);

		$classes   = array( 'e29-row' );
		$classes[] = 'e29-gap-' . self::pick( $atts['gap'], self::GAPS, 'md' );
		$classes[] = 'e29-stack-' . self::pick( $atts['stack'], self::STACKS, 'md' );
		if ( in_array( $atts['align'], self::ALIGNS, true ) ) {
			$classes[] = 'e29-align-' . $atts['align'];
		}
		$classes = array_merge( $classes, Html::classes( (string) $atts['class'] ) );

		$inner = Html::clean_row( Html::trim_autop( $content ) );

		// class comes first so Html::unwrap_rows() can find the row; the
		// trailing marker tells it where the row ends.
		return '<div' . Html::attrs(
			array(
				'class' => implode( ' ', $classes ),
				'id'    => $atts['id'],
			)
		) . '>' . do_shortcode( $inner ) . '</div>' . self::row_end_marker();
	}

	/**
	 * [e29_col width="1/2" padding="" style="" class="" id=""]
	 *
	 * The padding attribute wraps the content in an inner div, matching how
	 * Column Shortcodes applied it, so converted pages keep their spacing.
	 *
	 * @param array|string $atts    Shortcode attributes.
	 * @param string|null  $content Inner content.
	 * @param string       $tag     Shortcode tag.
	 * @return string
	 */
	public static function col( $atts, $content = null, $tag = 'e29_col' ): string {
		$atts = shortcode_atts(
			array(
				'width'   => '1/1',
				'padding' => '',
				'style'   => '',
				'class'   => '',
				'id'      => '',
			),
			$atts,
			$tag
		);

		$width   = isset( self::WIDTHS[ $atts['width'] ] ) ? $atts['width'] : '1/1';
		$classes = array_merge(
			array( 'e29-col', 'e29-col-' . self::WIDTHS[ $width ] ),
			Html::classes( (string) $atts['class'] )
		);

		$inner   = do_shortcode( shortcode_unautop( Html::trim_autop( $content ) ) );
		$padding = trim( (string) $atts['padding'] );
		if ( '' !== $padding && Html::is_padding( $padding ) ) {
			$inner = '<div' . Html::attrs(
				array(
					'class' => 'e29-col__inner',
					'style' => Html::style( 'padding: ' . $padding ),
				)
			) . '>' . $inner . '</div>';
		}

		return '<div' . Html::attrs(
			array(
				'id'    => $atts['id'],
				'class' => implode( ' ', $classes ),
				'style' => Html::style( (string) $atts['style'] ),
			)
		) . '>' . $inner . '</div>';
	}

	/**
	 * [e29_div class="" id="" style=""] — a plain wrapper.
	 *
	 * @param array|string $atts    Shortcode attributes.
	 * @param string|null  $content Inner content.
	 * @param string       $tag     Shortcode tag.
	 * @return string
	 */
	public static function div( $atts, $content = null, $tag = 'e29_div' ): string {
		$atts = shortcode_atts(
			array(
				'class' => '',
				'id'    => '',
				'style' => '',
			),
			$atts,
			$tag
		);

		return '<div' . Html::attrs(
			array(
				'id'    => $atts['id'],
				'class' => implode( ' ', array_merge( array( 'e29-div' ), Html::classes( (string) $atts['class'] ) ) ),
				'style' => Html::style( (string) $atts['style'] ),
			)
		) . '>' . do_shortcode( shortcode_unautop( Html::trim_autop( $content ) ) ) . '</div>';
	}

	/**
	 * The end-of-row marker, only where Html::unwrap_rows() will remove it.
	 *
	 * @return string
	 */
	private static function row_end_marker(): string {
		foreach ( array( 'the_content', 'widget_text_content', 'widget_block_content' ) as $filter ) {
			if ( doing_filter( $filter ) ) {
				return Html::ROW_END;
			}
		}

		return '';
	}

	/**
	 * Return $value if it's in $allowed, otherwise $fallback.
	 *
	 * @param mixed    $value   Value to check.
	 * @param string[] $allowed Allowed values.
	 * @param string   $fallback Fallback.
	 * @return string
	 */
	private static function pick( $value, array $allowed, string $fallback ): string {
		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}
}
