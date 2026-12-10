<?php
/**
 * Converter unit tests.
 *
 * @package E29\Columns
 */

use E29\Columns\Converter;
use PHPUnit\Framework\TestCase;

final class ConverterTest extends TestCase {

	private function convert( string $content, string $prefix = '' ): array {
		return ( new Converter( $prefix ) )->convert( $content );
	}

	public function test_content_without_legacy_tags_is_untouched(): void {
		$r = $this->convert( '<p>Hello [gallery ids="1,2"]</p>' );
		$this->assertFalse( $r['changed'] );
		$this->assertSame( '<p>Hello [gallery ids="1,2"]</p>', $r['content'] );
	}

	public function test_column_shortcodes_pair_becomes_one_row(): void {
		$r = $this->convert( '[one_half]A[/one_half][one_half_last]B[/one_half_last]' );
		$this->assertSame( '', $r['error'] );
		$this->assertSame( array(), $r['warnings'] );
		$this->assertSame(
			'[e29_row][e29_col width="1/2"]A[/e29_col][e29_col width="1/2"]B[/e29_col][/e29_row]',
			$r['content']
		);
	}

	public function test_every_column_shortcodes_width_maps(): void {
		$expected = array(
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
		foreach ( $expected as $tag => $width ) {
			$r = $this->convert( "[{$tag}_last]x[/{$tag}_last]" );
			$this->assertSame( "[e29_row][e29_col width=\"{$width}\"]x[/e29_col][/e29_row]", $r['content'], $tag );
		}
	}

	public function test_every_easy_columns_width_maps_for_both_prefixes(): void {
		$expected = array(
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
		foreach ( array( 'ezcol_', 'wpcol_' ) as $prefix ) {
			foreach ( $expected as $size => $width ) {
				$tag = $prefix . $size . '_end';
				$r   = $this->convert( "[{$tag}]x[/{$tag}]" );
				$this->assertSame( "[e29_row][e29_col width=\"{$width}\"]x[/e29_col][/e29_row]", $r['content'], $tag );
			}
		}
	}

	public function test_full_width_is_its_own_row(): void {
		$r = $this->convert( '[full_width]Top[/full_width][one_half]A[/one_half][one_half_last]B[/one_half_last]' );
		$this->assertSame(
			'[e29_row][e29_col width="1/1"]Top[/e29_col][/e29_row][e29_row][e29_col width="1/2"]A[/e29_col][e29_col width="1/2"]B[/e29_col][/e29_row]',
			$r['content']
		);
	}

	public function test_wpautop_paragraphs_between_columns_keep_the_row_open(): void {
		$content = "<p>[one_third]</p>\n<p>A</p>\n<p>[/one_third]</p>\n<p>[two_third_last]B[/two_third_last]</p>";
		$r       = $this->convert( $content );
		$this->assertSame( array(), $r['warnings'] );
		$this->assertSame( 1, substr_count( $r['content'], '[e29_row]' ) );
		$this->assertSame( 1, substr_count( $r['content'], '[/e29_row]' ) );
	}

	public function test_text_between_columns_closes_the_row_with_a_warning(): void {
		$r = $this->convert( '[one_half]A[/one_half]<h2>Heading</h2>[one_half_last]B[/one_half_last]' );
		$this->assertSame(
			'[e29_row][e29_col width="1/2"]A[/e29_col][/e29_row]<h2>Heading</h2>[e29_row][e29_col width="1/2"]B[/e29_col][/e29_row]',
			$r['content']
		);
		$this->assertNotEmpty( $r['warnings'] );
	}

	public function test_missing_last_tag_at_end_closes_row_with_warning(): void {
		$r = $this->convert( '[one_half]A[/one_half][one_half]B[/one_half]' );
		$this->assertStringEndsWith( '[/e29_col][/e29_row]', $r['content'] );
		$this->assertCount( 1, $r['warnings'] );
	}

	public function test_missing_last_tag_before_trailing_text(): void {
		$r = $this->convert( '[one_half]A[/one_half][one_half]B[/one_half]<p>After</p>' );
		$this->assertSame(
			'[e29_row][e29_col width="1/2"]A[/e29_col][e29_col width="1/2"]B[/e29_col][/e29_row]<p>After</p>',
			$r['content']
		);
		$this->assertNotEmpty( $r['warnings'] );
	}

	public function test_attributes_carry_over_and_width_is_dropped(): void {
		$r = $this->convert( "[one_half id=\"intro\" class='lead big' padding=\"10px 0 5px 0\" width=99]A[/one_half][one_half_last style=color:red]B[/one_half_last]" );
		$this->assertSame(
			'[e29_row][e29_col width="1/2" id="intro" class="lead big" padding="10px 0 5px 0"]A[/e29_col][e29_col width="1/2" style="color:red"]B[/e29_col][/e29_row]',
			$r['content']
		);
	}

	public function test_attribute_quotes_are_escaped(): void {
		$r = $this->convert( "[one_half_last class='a\"b']x[/one_half_last]" );
		$this->assertStringContainsString( 'class="a&quot;b"', $r['content'] );
	}

	public function test_easy_columns_divider_and_clears_break_rows_and_disappear(): void {
		$content = '[ezcol_1half]A[/ezcol_1half][ezcol_1half]B[/ezcol_1half][ezcol_divider][ezcol_1third]C[/ezcol_1third][ezcol_2third]D[/ezcol_2third][ezcol_end_both]';
		$r       = $this->convert( $content );
		$this->assertSame(
			'[e29_row][e29_col width="1/2"]A[/e29_col][e29_col width="1/2"]B[/e29_col][/e29_row][e29_row][e29_col width="1/3"]C[/e29_col][e29_col width="2/3"]D[/e29_col][/e29_row]',
			$r['content']
		);
		$this->assertSame( array(), $r['warnings'] );
	}

	public function test_easy_columns_divs_map_and_nest(): void {
		$r = $this->convert( '[ezdiv class="box"][ezdiv1 style="color:red"]x[/ezdiv1][/ezdiv][wpdiv]y[/wpdiv]' );
		$this->assertSame(
			'[e29_div class="box"][e29_div1 style="color:red"]x[/e29_div1][/e29_div][e29_div]y[/e29_div]',
			$r['content']
		);
	}

	public function test_div_inside_column(): void {
		$r = $this->convert( '[ezcol_1half_end][ezdiv class="c"]x[/ezdiv][/ezcol_1half_end]' );
		$this->assertSame( '[e29_row][e29_col width="1/2"][e29_div class="c"]x[/e29_div][/e29_col][/e29_row]', $r['content'] );
	}

	public function test_nested_columns_need_manual_review(): void {
		$content = '[one_half][one_third]x[/one_third][/one_half]';
		$r       = $this->convert( $content );
		$this->assertNotSame( '', $r['error'] );
		$this->assertFalse( $r['changed'] );
		$this->assertSame( $content, $r['content'] );
	}

	public function test_mismatched_close_needs_manual_review(): void {
		$r = $this->convert( '[one_half]x[/one_third]' );
		$this->assertNotSame( '', $r['error'] );
		$this->assertSame( '[one_half]x[/one_third]', $r['content'] );
	}

	public function test_unclosed_column_needs_manual_review(): void {
		$r = $this->convert( '[one_half]x' );
		$this->assertNotSame( '', $r['error'] );
	}

	public function test_stray_close_needs_manual_review(): void {
		$r = $this->convert( 'x[/one_half]' );
		$this->assertNotSame( '', $r['error'] );
	}

	public function test_escaped_shortcodes_are_left_alone(): void {
		$r = $this->convert( 'Use [[one_half]] like this.' );
		$this->assertFalse( $r['changed'] );
	}

	public function test_similar_tag_names_are_not_matched(): void {
		$r = $this->convert( '[one_half_banner]x[/one_half_banner][two_thirds]y[/two_thirds][ezcolumns]' );
		$this->assertFalse( $r['changed'] );
	}

	public function test_self_closing_column(): void {
		$r = $this->convert( '[one_half /][one_half_last /]' );
		$this->assertSame( '[e29_row][e29_col width="1/2"][/e29_col][e29_col width="1/2"][/e29_col][/e29_row]', $r['content'] );
	}

	public function test_column_shortcodes_prefix(): void {
		$r = $this->convert( '[cs_one_half]A[/cs_one_half][cs_one_half_last]B[/cs_one_half_last][one_half]untouched', 'cs_' );
		$this->assertSame(
			'[e29_row][e29_col width="1/2"]A[/e29_col][e29_col width="1/2"]B[/e29_col][/e29_row][one_half]untouched',
			$r['content']
		);
	}

	public function test_both_plugins_on_one_page(): void {
		$r = $this->convert( '[one_half]A[/one_half][one_half_last]B[/one_half_last]<p>Mid</p>[ezcol_1third]C[/ezcol_1third][ezcol_2third_end]D[/ezcol_2third_end]' );
		$this->assertSame( 2, substr_count( $r['content'], '[e29_row]' ) );
		$this->assertSame( array(), $r['warnings'] );
	}

	public function test_conversion_is_idempotent(): void {
		$once  = $this->convert( '[ezcol_1half]A[/ezcol_1half][ezcol_1half_end]B[/ezcol_1half_end]' );
		$twice = $this->convert( $once['content'] );
		$this->assertFalse( $twice['changed'] );
	}

	public function test_count_reports_tags_and_unknown_easy_columns_tags(): void {
		$counts = ( new Converter() )->count( '[one_half]a[/one_half][one_half_last]b[/one_half_last][ezcol_1sixth]c[/ezcol_1sixth][ezdiv]d[/ezdiv]' );
		$this->assertSame(
			array(
				'ezdiv'                => 1,
				'one_half'             => 1,
				'one_half_last'        => 1,
				'unknown:ezcol_1sixth' => 1,
			),
			$counts
		);
	}

	public function test_real_world_fixture(): void {
		$content  = (string) file_get_contents( __DIR__ . '/fixtures/legacy-page.html' );
		$expected = (string) file_get_contents( __DIR__ . '/fixtures/legacy-page.expected.html' );
		$r        = $this->convert( $content );
		$this->assertSame( '', $r['error'] );
		$this->assertSame( $expected, $r['content'] );
	}
}
