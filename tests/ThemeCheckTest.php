<?php
/**
 * ThemeCheck tests (the parts that need no WordPress).
 *
 * @package E29\Columns
 */

use E29\Columns\ThemeCheck;
use PHPUnit\Framework\TestCase;

final class ThemeCheckTest extends TestCase {

	public function test_finds_legacy_selectors_with_line_numbers(): void {
		$css  = (string) file_get_contents( __DIR__ . '/fixtures/theme/style.css' );
		$hits = ThemeCheck::find( $css );
		$this->assertSame(
			array(
				array(
					'line'     => 6,
					'selector' => '.content-column',
				),
				array(
					'line'     => 6,
					'selector' => '.last_column',
				),
			),
			$hits
		);
	}

	public function test_ignores_comments_lookalikes_and_full_width(): void {
		$this->assertSame( array(), ThemeCheck::find( "/* .one_half */\n// .one_third\n.full_width{}\n.one_half_banner{}\n.content-columns{}\n.x-one_half{}\nurl(img/one_half.png)" ) );
	}

	public function test_finds_easy_columns_and_scss_nesting(): void {
		$css       = (string) file_get_contents( __DIR__ . '/fixtures/theme/scss/_page.scss' );
		$selectors = array_column( ThemeCheck::find( $css ), 'selector' );
		$this->assertSame( array( '.one_half', '.ezcol-one-third', '.ezcol-divider' ), $selectors );
	}

	public function test_minified_css_counts_each_selector_once_per_line(): void {
		$hits = ThemeCheck::find( '.a .content-column{x:1}.b .content-column{x:2}.one_third{}' );
		$this->assertSame( array( '.content-column', '.one_third' ), array_column( $hits, 'selector' ) );
	}

	public function test_files_skips_dependencies_and_other_extensions(): void {
		$root  = __DIR__ . '/fixtures/theme';
		$files = array_map(
			static function ( $path ) use ( $root ) {
				return substr( $path, strlen( $root ) + 1 );
			},
			ThemeCheck::files( $root )
		);
		$this->assertSame( array( 'scss/_page.scss', 'style.css' ), $files );
	}

	public function test_summary(): void {
		$hits = array(
			array(
				'file'     => 'a/style.css',
				'line'     => 1,
				'selector' => '.content-column',
			),
			array(
				'file'     => 'a/x.scss',
				'line'     => 4,
				'selector' => '.Content-Column',
			),
			array(
				'file'     => 'a/x.scss',
				'line'     => 9,
				'selector' => '.last_column',
			),
		);
		$this->assertSame( '3 reference(s) in 2 file(s): .content-column .last_column', ThemeCheck::summary( $hits ) );
	}
}
