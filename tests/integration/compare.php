<?php
/**
 * Checks the JSON written by the Playground runs. Exit code 1 on failure.
 *
 * Usage: php compare.php <output-dir>
 *
 * @package E29\Columns
 */

$dir       = rtrim( $argv[1] ?? '', '/' );
$original  = json_decode( (string) @file_get_contents( "$dir/original.json" ), true );
$ours      = json_decode( (string) @file_get_contents( "$dir/829.json" ), true );
$converted = json_decode( (string) @file_get_contents( "$dir/converted.json" ), true );
$failures  = 0;
$passes    = 0;

function wp_json( $v ): string {
	return (string) json_encode( $v );
}

function check( bool $ok, string $label, string $detail = '' ): void {
	global $failures, $passes;
	if ( $ok ) {
		++$passes;
		echo "  ok    $label\n";
	} else {
		++$failures;
		echo "  FAIL  $label\n" . ( '' !== $detail ? "        $detail\n" : '' );
	}
}

/**
 * Parse $html and report whether any element carries attribute $attr.
 */
function has_attribute( string $html, string $attr ): bool {
	$doc = new DOMDocument();
	libxml_use_internal_errors( true );
	$doc->loadHTML( '<!DOCTYPE html><html><body>' . $html . '</body></html>' );
	libxml_clear_errors();
	return ( new DOMXPath( $doc ) )->query( '//*[@' . $attr . ']' )->length > 0;
}

if ( ! is_array( $original ) || ! is_array( $ours ) || ! is_array( $converted ) ) {
	fwrite( STDERR, "Missing output in $dir (original.json, 829.json, converted.json)\n" );
	exit( 1 );
}

echo "\nLegacy layer matches the original plugins byte for byte\n";
foreach ( $original as $name => $html ) {
	if ( '_head' === $name || 0 === strpos( $name, 'e29-' ) || false !== strpos( $name, 'hostile' ) ) {
		continue;
	}
	$same = ( $html === ( $ours[ $name ] ?? null ) );
	$diff = '';
	if ( ! $same ) {
		$a    = (string) $html;
		$b    = (string) ( $ours[ $name ] ?? '' );
		$i    = strspn( $a ^ $b, "\0" );
		$diff = 'first difference at byte ' . $i . ': original "' . substr( $a, max( 0, $i - 30 ), 80 ) . '" vs 829 "' . substr( $b, max( 0, $i - 30 ), 80 ) . '"';
	}
	check( $same, $name, $diff );
}

echo "\nStylesheets\n";
check( false !== strpos( $original['_head'], "id='cpsh-shortcodes-css'" ), 'original loads Column Shortcodes CSS' );
check( false !== strpos( $original['_head'], 'easy-columns.css' ), 'original loads Easy Columns CSS' );
check( false !== strpos( $ours['_head'], "id='cpsh-shortcodes-css'" ), '829 loads Column Shortcodes CSS under its original handle' );
check( false !== strpos( $ours['_head'], 'e29-legacy-easy-columns-css' ), '829 loads Easy Columns CSS' );
check( false !== strpos( $ours['_head'], "id='e29-columns-css'" ), '829 loads e29 grid CSS' );
$ec_pos    = strpos( $ours['_head'], 'e29-legacy-easy-columns-css' );
$theme_pos = strpos( $ours['_head'], "id='e29-columns-css'" );
check( false !== $ec_pos && false !== $theme_pos && $ec_pos > $theme_pos, 'Easy Columns CSS still prints after enqueued styles (wp_head 100)' );

echo "\nEscaping (829 only)\n";
foreach ( array( 'ec-hostile', 'e29-hostile' ) as $name ) {
	$html = (string) $ours[ $name ];
	check( false === stripos( $html, '<script' ), "$name: no <script> injected" );
	check( ! has_attribute( $html, 'onmouseover' ), "$name: no event-handler attribute injected", $html );
}
check( has_attribute( (string) $original['ec-hostile'], 'onmouseover' ), 'ec-hostile: the original Easy Columns WAS injectable (confirms the test)' );
check( false === strpos( (string) $ours['e29-hostile'], '<!--' ), 'e29-hostile: no row marker outside the_content' );
check( false === stripos( (string) $ours['e29-hostile'], 'javascript:' ), 'e29-hostile: javascript: URL stripped from style' );
check( false !== strpos( (string) $ours['e29-hostile'], 'e29-col-1-1' ), 'e29-hostile: invalid width falls back to 1/1' );
check( false !== strpos( (string) $ours['e29-hostile'], 'e29-gap-md' ), 'e29-hostile: invalid gap falls back to md' );

foreach ( array( 'cs-hostile', 'e29-hostile-pad' ) as $name ) {
	check( false === stripos( (string) $ours[ $name ], 'position' ), "$name: padding can't smuggle in other CSS", (string) $ours[ $name ] );
}
check( false !== stripos( (string) $original['cs-hostile'], 'position:fixed' ), 'cs-hostile: the original Column Shortcodes DID let it through (confirms the test)' );
check( false === stripos( (string) $ours['ec-hostile-css'], 'javascript' ), 'ec-hostile-css: style runs through the CSS filter', (string) $ours['ec-hostile-css'] );

echo "\nNative e29 markup\n";
$native = (string) $ours['e29-native'];
check( 1 === preg_match( '#^<div class="e29-row e29-gap-lg e29-stack-sm e29-align-center feature"><div class="e29-col e29-col-1-3">#', $native ), 'row opens directly into its first column (no stray <p>)', substr( $native, 0, 160 ) );
check( false === strpos( $native, '<!--/e29-row-->' ), 'row end marker removed from the_content' );
check( false !== strpos( $native, '<div class="e29-col__inner" style="padding: 0 20px">' ), 'padding wraps the column content' );
check( false !== strpos( $native, '<div class="e29-col e29-col-2-3 main" style="background:#fafafa">' ), 'class and style on a column' );
check( false !== strpos( $native, '<div class="e29-div note"><div class="e29-div">Nested</div></div>' ), 'nested e29_div / e29_div1', $native );
check( 0 === preg_match( '#</div>\s*(<p>|<br)#', $native ), 'no stray <p>/<br> between columns', $native );

echo "\nConversion (wp e29-columns convert)\n";
$legacy_re = '#\[/?(one_|two_|three_|four_|five_|full_width|ezcol_|wpcol_|ezdiv|wpdiv)#';
foreach ( $converted as $name => $page ) {
	if ( '_' === $name[0] ) {
		continue;
	}
	$content = (string) $page['post_content'];
	check( 0 === preg_match( $legacy_re, $content ), "$name: no legacy tags left", $content );
	check( false !== strpos( (string) $page['html'], 'e29-row' ), "$name: renders e29 rows" );
	check( 0 === preg_match( '#<p>\s*<div class="e29-row|e29-row[^>]*>.*?</div></div>\s*<br#s', (string) $page['html'] ), "$name: rows not wrapped in <p>/<br>", (string) $page['html'] );
	check( $page['revisions'] >= 1, "$name: a revision was saved", 'revisions: ' . $page['revisions'] );
}
check( false !== strpos( (string) $converted['kses-check']['post_content'], '<iframe' ), 'kses-check: iframe survived the save' );
check( 0 === strpos( (string) $converted['_meta'], '[e29_row]' ), 'post meta converted', (string) $converted['_meta'] );
check( 0 === strpos( (string) $converted['_widget'], '[e29_row]' ), 'text widget converted', (string) $converted['_widget'] );

check( 0 === $converted['_leftover_posts'], 'scan query finds no posts with legacy tags left', 'left: ' . $converted['_leftover_posts'] );

echo "\nLegacy stylesheets follow what the content uses\n";
$usage_before = json_decode( (string) @file_get_contents( "$dir/usage-before.json" ), true );
$after        = json_decode( (string) @file_get_contents( "$dir/after-convert.json" ), true );
check( is_array( $usage_before ) && array( 'column-shortcodes', 'easy-columns' ) === $usage_before, 'scan detects both plugins in the content', wp_json( $usage_before ) );
check( is_array( $after ) && array() === $after['usage'], 'after convert, neither is in use', wp_json( $after['usage'] ?? null ) );
check( false === strpos( (string) ( $after['head'] ?? 'x' ), 'cpsh-shortcodes' ), 'converted site: no Column Shortcodes CSS' );
check( false === strpos( (string) ( $after['head'] ?? 'x' ), 'easy-columns' ), 'converted site: no Easy Columns CSS' );
check( true === ( $after['late_queued'] ?? null ), 'a legacy tag added later still gets its CSS (footer)' );
check( array( 'easy-columns' ) === ( $after['late_usage'] ?? null ), 'and the set is remembered for later pages', wp_json( $after['late_usage'] ?? null ) );

echo "\nTheme check\n";
check( 0 === ( $after['theme_hits'] ?? null ), 'default theme (' . ( $after['theme'] ?? '?' ) . ') has no legacy selectors', wp_json( $after['theme_hits'] ?? null ) );
$coupled = array_map(
	static function ( $h ) {
		return $h['file'] . ':' . $h['line'] . ' ' . $h['selector'];
	},
	(array) ( $after['coupled_hits'] ?? array() )
);
check( array( 'e29-coupled/style.css:5 .content-column', 'e29-coupled/style.css:5 .last_column', 'Customizer: Additional CSS:1 .ezcol-one-half' ) === $coupled, 'finds theme and Customizer rules for the old classes', implode( ', ', $coupled ) );

echo "\n$passes passed, $failures failed\n";
exit( $failures ? 1 : 0 );
