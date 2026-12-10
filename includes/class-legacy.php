<?php
/**
 * Legacy layer: renders the Column Shortcodes and Easy Columns tags with the
 * same markup and CSS those plugins produced, so a site can swap plugins
 * without touching content.
 *
 * Turn it off once content is converted:
 *
 *     define( 'E29_COLUMNS_LEGACY', false );                // both sets off
 *     define( 'E29_COLUMNS_LEGACY', 'easy-columns' );       // only this set on
 *
 * @package E29\Columns
 */

namespace E29\Columns;

defined( 'ABSPATH' ) || exit;

/**
 * Compatibility renderers for the retired plugins.
 */
final class Legacy {

	const SET_COLUMN_SHORTCODES = 'column-shortcodes';
	const SET_EASY_COLUMNS      = 'easy-columns';

	/** Column Shortcodes widths, as that plugin registered them. */
	const CS_COLUMNS = array(
		'full_width'   => 'full width',
		'one_half'     => 'one half',
		'one_third'    => 'one third',
		'one_fourth'   => 'one fourth',
		'two_third'    => 'two third',
		'three_fourth' => 'three fourth',
		'one_fifth'    => 'one fifth',
		'two_fifth'    => 'two fifth',
		'three_fifth'  => 'three fifth',
		'four_fifth'   => 'four fifth',
		'one_sixth'    => 'one sixth',
		'five_sixth'   => 'five sixth',
	);

	/** Easy Columns size suffix => CSS class. */
	const EC_COLUMNS = array(
		'1half'    => 'ezcol-one-half',
		'1third'   => 'ezcol-one-third',
		'2third'   => 'ezcol-two-third',
		'1quarter' => 'ezcol-one-quarter',
		'3quarter' => 'ezcol-three-quarter',
		'1fifth'   => 'ezcol-one-fifth',
		'2fifth'   => 'ezcol-two-fifth',
		'3fifth'   => 'ezcol-three-fifth',
		'4fifth'   => 'ezcol-four-fifth',
	);

	/** Easy Columns clearing tags => the div each one printed. */
	const EC_CLEARS = array(
		'divider'   => '<div class="ezcol-divider"></div>',
		'end_left'  => '<div class="ezcol-left"></div>',
		'end_right' => '<div  class="ezcol-right"></div>',
		'end_both'  => '<div class="ezcol-both"></div>',
	);

	/** Easy Columns wrapper tags. */
	const EC_DIVS = array( 'ezdiv', 'ezdiv1', 'ezdiv2', 'ezdiv3', 'ezdiv4', 'ezdiv5', 'wpdiv' );

	/**
	 * Register hooks. Tags are registered after every plugin has loaded, so
	 * we can step aside if the original plugin is still active.
	 */
	public static function boot(): void {
		add_action( 'plugins_loaded', array( self::class, 'setup' ) );
	}

	/**
	 * Which legacy sets are on for this site.
	 *
	 * @return string[]
	 */
	public static function enabled_sets(): array {
		$sets = array( self::SET_COLUMN_SHORTCODES, self::SET_EASY_COLUMNS );

		if ( defined( 'E29_COLUMNS_LEGACY' ) ) {
			$setting = constant( 'E29_COLUMNS_LEGACY' );
			if ( false === $setting ) {
				$sets = array();
			} elseif ( is_string( $setting ) ) {
				$sets = array_values( array_intersect( $sets, array_map( 'trim', explode( ',', $setting ) ) ) );
			}
		}

		return (array) apply_filters( 'e29_columns_legacy_sets', $sets );
	}

	/**
	 * Register whichever legacy sets are enabled and not already provided by
	 * the original plugin.
	 */
	public static function setup(): void {
		$sets = self::enabled_sets();

		if ( in_array( self::SET_COLUMN_SHORTCODES, $sets, true ) ) {
			if ( class_exists( 'Codepress_Column_Shortcodes' ) ) {
				self::flag_conflict( 'Column Shortcodes' );
			} else {
				// Column Shortcodes registered on wp_loaded; keep that timing so
				// it wins over theme tags the same way it always has.
				add_action( 'wp_loaded', array( self::class, 'register_column_shortcodes' ) );
				add_action( 'wp_enqueue_scripts', array( self::class, 'column_shortcodes_styles' ) );
			}
		}

		if ( in_array( self::SET_EASY_COLUMNS, $sets, true ) ) {
			if ( class_exists( 'EasyColumns' ) ) {
				self::flag_conflict( 'Easy Columns' );
			} else {
				// Easy Columns registered while plugins loaded, so a theme could
				// override its tags. Registering here keeps that order.
				self::register_easy_columns();
				add_action( 'wp_head', array( self::class, 'easy_columns_styles' ), 100 );
			}
		}
	}

	/*
	 * ---------------------------------------------------------------------
	 * Column Shortcodes
	 * ---------------------------------------------------------------------
	 */

	/**
	 * The Column Shortcodes tag prefix (the old cpsh_prefix filter).
	 */
	public static function column_shortcodes_prefix(): string {
		return (string) apply_filters( 'cpsh_prefix', '' );
	}

	/**
	 * Every Column Shortcodes tag name, honoring the plugin's old filters.
	 *
	 * @return string[]
	 */
	public static function column_shortcodes_tags(): array {
		$prefix  = self::column_shortcodes_prefix();
		$columns = (array) apply_filters( 'cpsh_column_shortcodes', self::CS_COLUMNS );
		$tags    = array();

		foreach ( array_keys( $columns ) as $short ) {
			$tags[] = $prefix . $short;
			if ( 'full_width' !== $short ) {
				$tags[] = $prefix . $short . '_last';
			}
		}
		return $tags;
	}

	/**
	 * Register Column Shortcodes tags. Runs on wp_loaded.
	 */
	public static function register_column_shortcodes(): void {
		foreach ( self::column_shortcodes_tags() as $tag ) {
			add_shortcode( $tag, array( self::class, 'column_shortcodes_column' ) );
		}
	}

	/**
	 * Column Shortcodes' renderer, kept byte-for-byte compatible with 1.0.1.
	 * The only change: null content no longer raises a PHP 8.1+ deprecation.
	 *
	 * @param array|string $atts    Shortcode attributes.
	 * @param string|null  $content Inner content.
	 * @param string       $name    Shortcode tag.
	 * @return string
	 */
	public static function column_shortcodes_column( $atts, $content = null, $name = '' ): string {
		self::styles_for_unexpected( self::SET_COLUMN_SHORTCODES );

		$atts = shortcode_atts(
			array(
				'id'      => '',
				'class'   => '',
				'padding' => '',
			),
			$atts
		);

		$id      = sanitize_text_field( $atts['id'] );
		$class   = sanitize_text_field( $atts['class'] );
		$padding = sanitize_text_field( $atts['padding'] );

		$id    = ( '' !== $id ) ? " id='" . esc_attr( $id ) . "'" : '';
		$class = ( '' !== $class ) ? esc_attr( ' ' . $class ) : '';

		$content = (string) preg_replace( '#^<\/p>|^<br \/>|<p>$#', '', (string) $content );
		$content = do_shortcode( shortcode_unautop( trim( $content ) ) );

		// 1.0.1 put padding straight into the style attribute; only lengths get through here.
		if ( '' !== $padding && Html::is_padding( $padding ) ) {
			$parts = explode( ' ', $padding );

			// With any "0" value, split into per-side declarations and skip the zeros.
			// Loose comparison on purpose: it's what 1.0.1 did ("0.0" counts as zero).
			if ( in_array( '0', $parts ) ) { // phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
				$padding  = ! empty( $parts[0] ) ? "padding-top:{$parts[0]};" : '';
				$padding .= ! empty( $parts[1] ) ? "padding-right:{$parts[1]};" : '';
				$padding .= ! empty( $parts[2] ) ? "padding-bottom:{$parts[2]};" : '';
				$padding .= ! empty( $parts[3] ) ? "padding-left:{$parts[3]};" : '';
			} else {
				$padding = "padding:{$padding};";
			}

			$content = '<div style="' . esc_attr( $padding ) . '">' . $content . '</div>';
		}

		$name = (string) $name;
		$pos  = strpos( $name, '_last' );
		if ( false !== $pos ) {
			$name = str_replace( '_last', ' last_column', $name );
		}

		$prefix = self::column_shortcodes_prefix();
		if ( '' !== $prefix ) {
			$name = str_replace( $prefix, '', $name );
		}

		$output = "<div{$id} class='content-column {$name}{$class}'>{$content}</div>";

		if ( false !== $pos ) {
			$output .= "<div class='clear_column'></div>";
		}

		return $output;
	}

	/**
	 * Enqueue the original Column Shortcodes stylesheet under its original
	 * handle, so themes that dequeue or depend on it keep working.
	 */
	public static function column_shortcodes_styles(): void {
		if ( ! Usage::in_use( self::SET_COLUMN_SHORTCODES ) || ! apply_filters( 'cpsh_load_styles', true ) ) {
			return;
		}
		if ( is_rtl() ) {
			wp_enqueue_style( 'cpsh-shortcodes-rtl', E29_COLUMNS_URL . 'assets/css/legacy/column-shortcodes-rtl.css', array(), E29_COLUMNS_VERSION );
		} else {
			wp_enqueue_style( 'cpsh-shortcodes', E29_COLUMNS_URL . 'assets/css/legacy/column-shortcodes.css', array(), E29_COLUMNS_VERSION );
		}
	}

	/*
	 * ---------------------------------------------------------------------
	 * Easy Columns
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Every Easy Columns tag name.
	 *
	 * @return string[]
	 */
	public static function easy_columns_tags(): array {
		$tags = self::EC_DIVS;
		foreach ( array( 'ezcol_', 'wpcol_' ) as $prefix ) {
			foreach ( array_keys( self::EC_COLUMNS ) as $size ) {
				$tags[] = $prefix . $size;
				$tags[] = $prefix . $size . '_end';
			}
			foreach ( array_keys( self::EC_CLEARS ) as $clear ) {
				$tags[] = $prefix . $clear;
			}
		}
		return $tags;
	}

	/**
	 * Register Easy Columns tags.
	 */
	public static function register_easy_columns(): void {
		foreach ( self::easy_columns_tags() as $tag ) {
			add_shortcode( $tag, array( self::class, 'easy_columns_render' ) );
		}
	}

	/**
	 * Easy Columns' renderers, folded into one callback keyed on the tag.
	 * Output matches Easy Columns 2.1.x except that id, class and style are
	 * now escaped.
	 *
	 * @param array|string $atts    Shortcode attributes.
	 * @param string|null  $content Inner content.
	 * @param string       $tag     Shortcode tag.
	 * @return string
	 */
	public static function easy_columns_render( $atts, $content = null, $tag = '' ): string {
		self::styles_for_unexpected( self::SET_EASY_COLUMNS );
		$tag = (string) $tag;

		if ( in_array( $tag, self::EC_DIVS, true ) ) {
			return '<div' . self::easy_columns_atts( $atts, '' ) . '>' . self::easy_columns_content( $content ) . '</div>';
		}

		$base = (string) preg_replace( '/^(ezcol|wpcol)_/', '', $tag );

		if ( isset( self::EC_CLEARS[ $base ] ) ) {
			return self::EC_CLEARS[ $base ];
		}

		$is_end = ( '_end' === substr( $base, -4 ) );
		$size   = $is_end ? substr( $base, 0, -4 ) : $base;
		if ( ! isset( self::EC_COLUMNS[ $size ] ) ) {
			return '';
		}

		$type = self::EC_COLUMNS[ $size ] . ( $is_end ? ' ezcol-last' : '' );
		$html = '<div' . self::easy_columns_atts( $atts, $type ) . '>' . self::easy_columns_content( $content ) . '</div>';

		return $is_end ? $html . self::EC_CLEARS['divider'] : $html;
	}

	/**
	 * Easy Columns' attribute string: class="ezcol <type> <class>" id style.
	 *
	 * @param array|string $atts     Shortcode attributes.
	 * @param string       $col_type Column classes.
	 * @return string
	 */
	private static function easy_columns_atts( $atts, string $col_type ): string {
		$atts = shortcode_atts(
			array(
				'id'    => '',
				'class' => '',
				'style' => '',
			),
			$atts
		);

		$class  = 'ezcol';
		$class .= ( '' !== $col_type ) ? ' ' . $col_type : '';
		$class .= ( '' !== $col_type && '' !== $atts['class'] ) ? ' ' : '';
		$class .= ( '' !== $atts['class'] ) ? ' ' . $atts['class'] : '';

		$out   = ' class="' . esc_attr( $class ) . '"';
		$out  .= ( '' !== $atts['id'] ) ? ' id="' . esc_attr( $atts['id'] ) . '"' : '';
		$style = Html::style( (string) $atts['style'] );
		$out  .= ( '' !== $style ) ? ' style="' . esc_attr( $style ) . '"' : '';
		return $out;
	}

	/**
	 * Easy Columns' strip_autop().
	 *
	 * @param string|null $content Inner content.
	 * @return string
	 */
	private static function easy_columns_content( $content ): string {
		$content = do_shortcode( shortcode_unautop( (string) $content ) );
		return (string) preg_replace( '#^<\/p>|^<br \/>|<p>$#', '', $content );
	}

	/**
	 * Print the Easy Columns stylesheet and any custom CSS saved in its
	 * settings, at the same wp_head priority (100) the original used, so it
	 * still loads after the theme's styles.
	 */
	public static function easy_columns_styles(): void {
		if ( ! Usage::in_use( self::SET_EASY_COLUMNS ) || ! apply_filters( 'e29_columns_load_easy_columns_styles', true ) ) {
			return;
		}

		// Printed at wp_head 100 like the original, so it still loads after theme CSS.
		printf(
			// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet
			"<link rel='stylesheet' id='e29-legacy-easy-columns-css' href='%s' type='text/css' media='screen, projection' />\n",
			esc_url( E29_COLUMNS_URL . 'assets/css/legacy/easy-columns.css?ver=' . E29_COLUMNS_VERSION )
		);

		$css = self::easy_columns_custom_css( get_option( 'easycol_options' ) );
		if ( '' !== $css ) {
			echo "<style id='e29-legacy-easy-columns-custom-css'>\n" . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from sanitized values in easy_columns_custom_css().
		}
	}

	/**
	 * A legacy tag rendered although detection found that set unused (content
	 * added after activation). Remember the set so later pages load its CSS in
	 * the head, and load it for this page too; after wp_head that lands in
	 * the footer.
	 *
	 * @param string $set self::SET_* constant.
	 */
	private static function styles_for_unexpected( string $set ): void {
		if ( Usage::in_use( $set ) ) {
			return;
		}

		Usage::mark( $set );

		if ( ! did_action( 'wp_head' ) ) {
			return;
		}

		if ( self::SET_COLUMN_SHORTCODES === $set ) {
			self::column_shortcodes_styles();
			return;
		}

		if ( apply_filters( 'e29_columns_load_easy_columns_styles', true ) ) {
			wp_enqueue_style( 'e29-legacy-easy-columns', E29_COLUMNS_URL . 'assets/css/legacy/easy-columns.css', array(), E29_COLUMNS_VERSION, 'screen, projection' );
			wp_add_inline_style( 'e29-legacy-easy-columns', self::easy_columns_custom_css( get_option( 'easycol_options' ) ) );
		}
	}

	/**
	 * Rebuild the custom CSS Easy Columns generated from its settings page.
	 * Kept public so tests can check it.
	 *
	 * The 829 PHP 8 forks read use_custom from the saved options; that is the
	 * behavior sites have today, so it's the one kept here. The one-fifth
	 * rule reads the fifth_* keys the original read (the settings page saved
	 * onefifth_*, so that rule never applied; applying it now would change
	 * live layouts).
	 *
	 * @param mixed $options The easycol_options option value.
	 * @return string
	 */
	public static function easy_columns_custom_css( $options ): string {
		if ( ! is_array( $options ) ) {
			return '';
		}

		$use_custom = ! empty( $options['use_custom'] );
		$custom_css = isset( $options['custom_css'] ) ? (string) $options['custom_css'] : '';
		if ( ! $use_custom && '' === trim( $custom_css ) ) {
			return '';
		}

		$rules = array(
			'quarter'      => '.ezcol-one-quarter',
			'onehalf'      => '.ezcol-one-half',
			'threequarter' => '.ezcol-three-quarter',
			'onethird'     => '.ezcol-one-third',
			'twothird'     => '.ezcol-two-third',
			'fifth'        => '.ezcol-one-fifth',
			'twofifth'     => '.ezcol-two-fifth',
			'threefifth'   => '.ezcol-three-fifth',
			'fourfifth'    => '.ezcol-four-fifth',
		);

		$css = '';
		foreach ( $rules as $key => $selector ) {
			$decl  = self::easy_columns_length( $options, $key . '_width', 'width' );
			$decl .= self::easy_columns_length( $options, $key . '_margin', 'margin-right' );
			if ( '' !== $decl ) {
				$css .= $selector . ' {' . $decl . "}\n";
			}
		}

		if ( '' !== trim( $custom_css ) ) {
			// Plain CSS only: strip tags so the value can't close the <style> element.
			$css .= wp_strip_all_tags( $custom_css ) . "\n";
		}

		return $css;
	}

	/**
	 * One width/margin declaration from the Easy Columns settings.
	 *
	 * @param array  $options  Saved options.
	 * @param string $key      Option key, e.g. onehalf_width.
	 * @param string $property CSS property.
	 * @return string
	 */
	private static function easy_columns_length( array $options, string $key, string $property ): string {
		if ( empty( $options[ $key ] ) ) {
			return '';
		}
		$number = (string) preg_replace( '/[^0-9.]/', '', (string) $options[ $key ] );
		if ( '' === $number ) {
			return '';
		}
		$unit = isset( $options[ $key . '_type' ] ) ? (string) $options[ $key . '_type' ] : '%';
		if ( ! in_array( $unit, array( '%', 'px', 'em', 'rem' ), true ) ) {
			$unit = '%';
		}
		return $property . ':' . $number . $unit . ';';
	}

	/*
	 * ---------------------------------------------------------------------
	 * Conflicts
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Note that an original plugin is still active, and tell admins.
	 *
	 * @param string $plugin Plugin name.
	 */
	private static function flag_conflict( string $plugin ): void {
		add_action(
			'admin_notices',
			static function () use ( $plugin ) {
				if ( ! current_user_can( 'activate_plugins' ) ) {
					return;
				}
				printf(
					'<div class="notice notice-warning"><p>%s</p></div>',
					esc_html(
						sprintf(
							/* translators: %s: plugin name */
							__( '%1$s is still active, so 829 Columns is leaving its shortcodes alone. Deactivate %2$s to let 829 Columns take over.', '829-columns' ),
							$plugin,
							$plugin
						)
					)
				);
			}
		);
	}
}
