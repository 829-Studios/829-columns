<?php
/**
 * Integration helpers, run inside WordPress Playground (see run.sh).
 *
 * @package E29\Columns
 */

/**
 * Render every fixture through the_content and write the HTML to $outfile.
 *
 * @param string $outfile JSON output path.
 */
function e29_it_render_fixtures( string $outfile ): void {
	$fixtures = require __DIR__ . '/fixtures.php';
	$out      = array();
	foreach ( $fixtures as $name => $content ) {
		// Hostile input goes straight to do_shortcode(), as a theme template
		// would; the_content's wptexturize would otherwise mangle the quotes.
		$out[ $name ] = false !== strpos( $name, 'hostile' ) ? do_shortcode( $content ) : apply_filters( 'the_content', $content );
	}
	$out['_head'] = e29_it_head();
	file_put_contents( $outfile, wp_json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
}

/**
 * Capture wp_head output, to confirm which stylesheets load.
 */
function e29_it_head(): string {
	ob_start();
	wp_head();
	return (string) ob_get_clean();
}

/**
 * Create one published page per fixture (legacy fixtures only).
 */
function e29_it_create_pages(): void {
	// Insert as an editor with unfiltered_html would (no kses), so the iframe
	// check below tests the converter's save, not this setup.
	kses_remove_filters();
	$fixtures = require __DIR__ . '/fixtures.php';
	foreach ( $fixtures as $name => $content ) {
		if ( 0 === strpos( $name, 'e29-' ) ) {
			continue;
		}
		wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $name,
					'post_name'    => $name,
					'post_content' => $content,
				)
			)
		);
	}
	// A page with an iframe, to prove the CLI doesn't run content through kses.
	wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'kses-check',
				'post_name'    => 'kses-check',
				'post_content' => "[one_half_last]<iframe src=\"https://www.youtube.com/embed/x\"></iframe>[/one_half_last]",
			)
		)
	);
	// Legacy tags in post meta (an ACF-style WYSIWYG field).
	$page = get_page_by_path( 'cs-pair' );
	update_post_meta( $page->ID, 'sidebar_text', '[ezcol_1half]M1[/ezcol_1half][ezcol_1half_end]M2[/ezcol_1half_end]' );
	// And in a text widget.
	update_option(
		'widget_text',
		array(
			2              => array(
				'title' => 'Footer',
				'text'  => '[one_half]W1[/one_half][one_half_last]W2[/one_half_last]',
			),
			'_multiwidget' => 1,
		)
	);
}

/**
 * After conversion: render each converted page and record post content,
 * revision counts and leftover legacy tags.
 *
 * @param string $outfile JSON output path.
 */
function e29_it_render_converted( string $outfile ): void {
	$fixtures = require __DIR__ . '/fixtures.php';
	$out      = array();
	foreach ( array_merge( array_keys( $fixtures ), array( 'kses-check' ) ) as $name ) {
		$page = get_page_by_path( $name );
		if ( ! $page ) {
			continue;
		}
		$out[ $name ] = array(
			'post_content' => $page->post_content,
			'html'         => apply_filters( 'the_content', $page->post_content ),
			'revisions'    => count( wp_get_post_revisions( $page->ID ) ),
		);
	}
	$page                  = get_page_by_path( 'cs-pair' );
	$out['_meta']          = get_post_meta( $page->ID, 'sidebar_text', true );
	$out['_widget']        = get_option( 'widget_text' )[2]['text'];
	// Same query the CLI scan uses, to confirm nothing is left behind.
	global $wpdb;
	$out['_leftover_posts'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type <> 'revision' AND post_status NOT IN ('auto-draft','trash') AND post_content REGEXP %s", '\\[/?(one_|two_|three_|four_|five_|full_width|ezcol_|wpcol_|ezdiv|wpdiv)' ) );
	file_put_contents( $outfile, wp_json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
}
