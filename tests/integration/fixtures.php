<?php
/**
 * Post content used by the integration runs. Each entry is rendered through
 * the_content with the original plugins and again with 829 Columns.
 *
 * @package E29\Columns
 */

return array(
	'cs-pair'            => "[one_half]Left[/one_half]\n[one_half_last]Right[/one_half_last]",
	'cs-all-widths'      => "[one_third]a[/one_third][two_third_last]b[/two_third_last]\n[one_fourth]c[/one_fourth][three_fourth_last]d[/three_fourth_last]\n[one_fifth]e[/one_fifth][four_fifth_last]f[/four_fifth_last]\n[two_fifth]g[/two_fifth][three_fifth_last]h[/three_fifth_last]\n[one_sixth]i[/one_sixth][five_sixth_last]j[/five_sixth_last]\n[full_width]k[/full_width]",
	'cs-attrs'           => "[one_half id=\"intro\" class=\"lead\" padding=\"10px 0 5px 0\"]\n<h3>Title</h3>\nBody text.\n[/one_half]\n[one_half_last padding=\"20px\"]\nSecond\n[/one_half_last]",
	'cs-self-closing'    => '[one_half /][one_half_last /]',
	'ec-pair'            => "[ezcol_1half]Left[/ezcol_1half]\n[ezcol_1half_end]Right[/ezcol_1half_end]",
	'ec-all-widths'      => "[ezcol_1third]a[/ezcol_1third][ezcol_2third_end]b[/ezcol_2third_end]\n[ezcol_1quarter]c[/ezcol_1quarter][ezcol_3quarter_end]d[/ezcol_3quarter_end]\n[ezcol_1fifth]e[/ezcol_1fifth][ezcol_4fifth_end]f[/ezcol_4fifth_end]\n[ezcol_2fifth]g[/ezcol_2fifth][ezcol_3fifth_end]h[/ezcol_3fifth_end]",
	'ec-old-wpcol'       => "[wpcol_1half]Left[/wpcol_1half][wpcol_1half_end]Right[/wpcol_1half_end][wpcol_divider][wpdiv class=\"x\"]div[/wpdiv]",
	'ec-attrs-and-divs'  => "[ezcol_1half id=\"a\" class=\"box\" style=\"background:#eee\"]\n[ezdiv class=\"inner\"][ezdiv1 style=\"color:red\"]Nested[/ezdiv1][/ezdiv]\n[/ezcol_1half]\n[ezcol_1half_end]B[/ezcol_1half_end]\n[ezcol_divider]\n[ezcol_1third]x[/ezcol_1third][ezcol_end_left][ezcol_end_right][ezcol_end_both]",
	'mixed-plugins'      => "<h2>Programs</h2>\n[one_third]A[/one_third][one_third]B[/one_third][one_third_last]C[/one_third_last]\n<h2>Staff</h2>\n[ezcol_1half]D[/ezcol_1half][ezcol_1half_end]E[/ezcol_1half_end]",
	'fixture-page'       => (string) file_get_contents( dirname( __DIR__ ) . '/fixtures/legacy-page.html' ),
	'e29-native'         => "[e29_row gap=\"lg\" stack=\"sm\" align=\"center\" class=\"feature\"]\n[e29_col width=\"1/3\" padding=\"0 20px\"]\nA\n[/e29_col]\n[e29_col width=\"2/3\" class=\"main\" style=\"background:#fafafa\"]\n[e29_div class=\"note\"][e29_div1]Nested[/e29_div1][/e29_div]\n[/e29_col]\n[/e29_row]",
	'e29-hostile'        => "[e29_row class='x\" onmouseover=\"alert(1)' gap=\"huge\"][e29_col width=\"7/8\" id='y\"><script>alert(1)</script>' style=\"background:url(javascript:alert(1))\"]z[/e29_col][/e29_row]",
	'cs-hostile'         => '[one_half padding="0;position:fixed;top:0"]a[/one_half][one_half_last padding="10px;position:fixed"]b[/one_half_last]',
	'e29-hostile-pad'    => '[e29_row][e29_col padding="0;position:fixed;inset:0;z-index:9999"]z[/e29_col][/e29_row]',
	'ec-hostile-css'     => '[ezcol_1half_end style="position:fixed;top:0;background:url(javascript:alert(1))"]z[/ezcol_1half_end]',
	'ec-hostile'         => "[ezcol_1half_end class='x\" onmouseover=\"alert(1)' style='\"><script>alert(1)</script>']z[/ezcol_1half_end]",
);
