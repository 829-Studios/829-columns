<?php
/**
 * Build a side-by-side visual check: each fixture rendered by the original
 * plugins (with their CSS) next to its converted e29 version (with the e29
 * CSS). Open the result in a browser.
 *
 * Usage: php preview.php <output-dir>   (writes <output-dir>/preview.html)
 *
 * @package E29\Columns
 */

$dir       = rtrim( $argv[1] ?? '', '/' );
$root      = dirname( __DIR__, 2 );
$original  = json_decode( (string) file_get_contents( "$dir/original.json" ), true );
$converted = json_decode( (string) file_get_contents( "$dir/converted.json" ), true );

$base = 'body{font:15px/1.5 -apple-system,Helvetica,Arial,sans-serif;margin:16px;color:#222}'
	. 'img{max-width:100%;height:auto}h2,h3{margin:.4em 0}'
	. '.content-column,.ezcol,.e29-col{background:rgba(70,130,220,.12);outline:1px dashed rgba(70,130,220,.6)}'
	. '.e29-col__inner,.content-column>div[style]{outline:1px dotted #c66}';

$legacy_css = file_get_contents( "$root/assets/css/legacy/column-shortcodes.css" ) . file_get_contents( "$root/assets/css/legacy/easy-columns.css" );
$e29_css    = file_get_contents( "$root/assets/css/e29-columns.css" );

$doc = function ( string $css, string $html ) use ( $base ): string {
	return htmlspecialchars( "<!DOCTYPE html><html><head><style>$base$css</style></head><body>$html</body></html>", ENT_QUOTES );
};

$rows = '';
foreach ( $converted as $name => $page ) {
	if ( '_' === $name[0] || ! isset( $original[ $name ] ) || false !== strpos( $name, 'hostile' ) ) {
		continue;
	}
	$rows .= '<h2>' . htmlspecialchars( $name ) . '</h2><div class="pair">'
		. '<figure><figcaption>Original plugins</figcaption><iframe srcdoc="' . $doc( $legacy_css, $original[ $name ] ) . '"></iframe></figure>'
		. '<figure><figcaption>Converted to e29</figcaption><iframe srcdoc="' . $doc( $e29_css, $page['html'] ) . '"></iframe></figure>'
		. '</div>';
}

$page = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>829 Columns: visual check</title><style>'
	. 'body{font:14px -apple-system,Helvetica,Arial,sans-serif;margin:24px;background:#f4f4f4}'
	. '.pair{display:flex;flex-direction:column;gap:12px}figure{margin:0}figcaption{font-weight:600;margin-bottom:4px}'
	. 'iframe{width:1100px;height:300px;border:1px solid #ccc;background:#fff}</style>'
	. '<script>addEventListener("load",()=>document.querySelectorAll("iframe").forEach(f=>{f.style.height=(f.contentDocument.body.scrollHeight+40)+"px"}))</script>'
	. '</head><body><h1>829 Columns: original vs converted</h1>' . $rows . '</body></html>';

file_put_contents( "$dir/preview.html", $page );
echo "$dir/preview.html\n";
