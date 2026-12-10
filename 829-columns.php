<?php
/**
 * Plugin Name:       829 Columns
 * Plugin URI:        https://github.com/829-Studios/829-columns
 * Description:       Column layout shortcodes ([e29_row], [e29_col], [e29_div]) with a compatibility layer that replaces the retired Column Shortcodes and Easy Columns plugins.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            829 Studios
 * Author URI:        https://www.829studios.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       829-columns
 * Update URI:        https://github.com/829-Studios/829-columns
 *
 * Legacy markup and CSS are adapted from Column Shortcodes by Codepress (GPLv2)
 * and Easy Columns by Pat Friedl (GPLv2 or later).
 *
 * @package E29\Columns
 */

defined( 'ABSPATH' ) || exit;

define( 'E29_COLUMNS_VERSION', '1.0.0' );
define( 'E29_COLUMNS_FILE', __FILE__ );
define( 'E29_COLUMNS_DIR', plugin_dir_path( __FILE__ ) );
define( 'E29_COLUMNS_URL', plugin_dir_url( __FILE__ ) );

require_once E29_COLUMNS_DIR . 'includes/class-html.php';
require_once E29_COLUMNS_DIR . 'includes/class-shortcodes.php';
require_once E29_COLUMNS_DIR . 'includes/class-legacy.php';
require_once E29_COLUMNS_DIR . 'includes/class-usage.php';
require_once E29_COLUMNS_DIR . 'includes/class-converter.php';
require_once E29_COLUMNS_DIR . 'includes/class-plugin.php';
require_once E29_COLUMNS_DIR . 'includes/class-updates.php';

E29\Columns\Plugin::boot();

// Record which legacy plugin's tags the content uses, so only that CSS loads.
register_activation_hook( __FILE__, array( E29\Columns\Usage::class, 'detect' ) );

// Updates come from 829 Studios' GitHub releases. A Composer (Bedrock) install
// has no vendor folder here and updates through Composer instead.
if ( file_exists( E29_COLUMNS_DIR . 'vendor/yahnis-elsts/plugin-update-checker/plugin-update-checker.php' ) ) {
	require_once E29_COLUMNS_DIR . 'vendor/yahnis-elsts/plugin-update-checker/plugin-update-checker.php';
	E29\Columns\Updates::init( __FILE__ );
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once E29_COLUMNS_DIR . 'includes/class-theme-check.php';
	require_once E29_COLUMNS_DIR . 'includes/class-cli.php';
	WP_CLI::add_command( 'e29-columns', E29\Columns\Cli::class );
}
