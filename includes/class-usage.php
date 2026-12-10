<?php
/**
 * Which legacy plugin's tags this site's content actually uses.
 *
 * Decides whether each legacy stylesheet loads, so a site that only ever
 * had Column Shortcodes doesn't also load Easy Columns CSS (and the
 * reverse), and a fully converted site loads neither.
 *
 * @package E29\Columns
 */

namespace E29\Columns;

defined( 'ABSPATH' ) || exit;

/**
 * Legacy usage detection.
 */
final class Usage {

	/** Option holding the sets found in content; missing means "not checked yet". */
	const OPTION = 'e29_columns_legacy_in_use';

	/**
	 * Hook detection into wp-admin for installs that skipped activation.
	 */
	public static function boot(): void {
		add_action( 'admin_init', array( self::class, 'detect_if_unknown' ) );
	}

	/**
	 * Detect once, the first time an admin page loads without a result.
	 */
	public static function detect_if_unknown(): void {
		if ( false === get_option( self::OPTION ) ) {
			self::detect();
		}
	}

	/**
	 * Search posts, post meta and options for each set's tags and store the result.
	 *
	 * Runs on activation, from `wp e29-columns scan` and after `convert`.
	 *
	 * @return string[] Sets in use.
	 */
	public static function detect(): array {
		$sets = array();

		foreach ( self::patterns() as $set => $pattern ) {
			if ( self::content_matches( $pattern ) ) {
				$sets[] = $set;
			}
		}

		update_option( self::OPTION, $sets, true );

		return $sets;
	}

	/**
	 * Whether a set's stylesheet should load. Unknown (never detected) counts
	 * as in use, so nothing loses its styles before detection has run.
	 *
	 * @param string $set Legacy::SET_* constant.
	 * @return bool
	 */
	public static function in_use( string $set ): bool {
		$sets = get_option( self::OPTION );

		return ! is_array( $sets ) || in_array( $set, $sets, true );
	}

	/**
	 * Record that a set rendered on this site. Called when a legacy tag
	 * renders but detection said the set was unused (content added later).
	 *
	 * @param string $set Legacy::SET_* constant.
	 */
	public static function mark( string $set ): void {
		$sets = get_option( self::OPTION );

		if ( is_array( $sets ) && ! in_array( $set, $sets, true ) ) {
			$sets[] = $set;
			update_option( self::OPTION, $sets, true );
		}
	}

	/**
	 * MySQL regular expressions for each set's opening tags.
	 *
	 * @return array<string,string>
	 */
	public static function patterns(): array {
		$prefix = preg_quote( Legacy::column_shortcodes_prefix(), '/' );

		return array(
			Legacy::SET_COLUMN_SHORTCODES => '\\[' . $prefix . '((one|two|three|four|five)_(half|third|fourth|fifth|sixth)|full_width)',
			Legacy::SET_EASY_COLUMNS      => '\\[(ezcol_|wpcol_|ezdiv|wpdiv)',
		);
	}

	/**
	 * Whether any post, post meta value or option contains $pattern.
	 *
	 * @param string $pattern MySQL regular expression.
	 * @return bool
	 */
	private static function content_matches( string $pattern ): bool {
		global $wpdb;

		// One-off checks on activation or from WP-CLI, so no caching.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT 1 FROM {$wpdb->posts} WHERE post_type <> 'revision' AND post_status NOT IN ('auto-draft','trash') AND post_content REGEXP %s LIMIT 1",
				$pattern
			)
		);
		if ( ! $found ) {
			$found = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT 1 FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_type <> 'revision' AND p.post_status NOT IN ('auto-draft','trash') AND m.meta_value REGEXP %s LIMIT 1",
					$pattern
				)
			);
		}
		if ( ! $found ) {
			// Widgets and options pages (ACF options, theme settings).
			$found = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT 1 FROM {$wpdb->options} WHERE option_name NOT LIKE %s AND option_name NOT LIKE %s AND option_value REGEXP %s LIMIT 1",
					$wpdb->esc_like( '_transient' ) . '%',
					$wpdb->esc_like( '_site_transient' ) . '%',
					$pattern
				)
			);
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery

		return (bool) $found;
	}
}
