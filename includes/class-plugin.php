<?php
/**
 * Plugin bootstrap: registers shortcodes and styles.
 *
 * @package E29\Columns
 */

namespace E29\Columns;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin into WordPress.
 */
final class Plugin {

	/**
	 * Hook everything up. Called once from the main plugin file.
	 */
	public static function boot(): void {
		add_action( 'init', array( Shortcodes::class, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue_styles' ) );
		// After do_shortcode (11), tidy the paragraphs wpautop put around rows.
		add_filter( 'the_content', array( Html::class, 'unwrap_rows' ), 12 );
		add_filter( 'widget_text_content', array( Html::class, 'unwrap_rows' ), 12 );
		add_filter( 'widget_block_content', array( Html::class, 'unwrap_rows' ), 12 );
		Legacy::boot();
		Usage::boot();
	}

	/**
	 * Enqueue the e29 grid stylesheet on the front end.
	 *
	 * The file is small, so it loads on every page, the same way the
	 * plugins it replaces did. Return false from the filter to opt out.
	 */
	public static function enqueue_styles(): void {
		if ( ! apply_filters( 'e29_columns_load_styles', true ) ) {
			return;
		}
		wp_enqueue_style(
			'e29-columns',
			E29_COLUMNS_URL . 'assets/css/e29-columns.css',
			array(),
			E29_COLUMNS_VERSION
		);
	}
}
