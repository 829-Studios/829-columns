<?php
/**
 * WP-CLI: wp e29-columns scan | convert | theme-check
 *
 * @package E29\Columns
 */

namespace E29\Columns;

use WP_CLI;
use WP_CLI\Utils;

defined( 'ABSPATH' ) || exit;

/**
 * Find and convert Column Shortcodes / Easy Columns content.
 */
final class Cli {

	/** Widget options that can hold shortcode text. */
	const WIDGET_OPTIONS = array( 'widget_text', 'widget_custom_html', 'widget_block' );

	/**
	 * Loose SQL prefilter; PHP does the exact matching afterwards.
	 */
	const SQL_REGEXP = '\\[/?(one_|two_|three_|four_|five_|full_width|ezcol_|wpcol_|ezdiv|wpdiv)';

	/**
	 * Report every place a legacy column tag is used.
	 *
	 * Looks in post content (all post types and statuses except revisions,
	 * auto-drafts and trash), post meta (e.g. ACF WYSIWYG fields) and
	 * widgets.
	 *
	 * ## OPTIONS
	 *
	 * [--post_type=<types>]
	 * : Comma-separated post types to limit the post scan to.
	 *
	 * [--format=<format>]
	 * : table, csv, json or count.
	 * ---
	 * default: table
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp e29-columns scan
	 *     wp e29-columns scan --format=csv > columns-usage.csv
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Flags.
	 */
	public function scan( $args, $assoc_args ): void {
		$converter = new Converter( Legacy::column_shortcodes_prefix() );
		$rows      = array();
		$totals    = array();

		foreach ( $this->items( $assoc_args ) as $item ) {
			$counts = $converter->count( $item['value'] );
			if ( ! $counts ) {
				continue;
			}
			foreach ( $counts as $tag => $n ) {
				$totals[ $tag ] = ( $totals[ $tag ] ?? 0 ) + $n;
			}
			$rows[] = array(
				'source' => $item['source'],
				'id'     => $item['id'],
				'title'  => $item['title'],
				'status' => $item['status'],
				'tags'   => self::format_counts( $counts ),
			);
		}

		// Keep the stylesheet decision in step with what's in the content now.
		Usage::detect();

		$format = Utils\get_flag_value( $assoc_args, 'format', 'table' );
		if ( 'count' === $format ) {
			WP_CLI::line( (string) count( $rows ) );
			return;
		}
		if ( ! $rows ) {
			WP_CLI::success( 'No Column Shortcodes or Easy Columns tags found.' );
			return;
		}

		Utils\format_items( $format, $rows, array( 'source', 'id', 'title', 'status', 'tags' ) );

		if ( 'table' === $format ) {
			WP_CLI::line( '' );
			WP_CLI::line( sprintf( '%d item(s) use legacy tags. Totals: %s', count( $rows ), self::format_counts( $totals ) ) );
			self::warn_theme( ThemeCheck::run() );
			$unknown = array_filter(
				array_keys( $totals ),
				static function ( $tag ) {
					return 0 === strpos( $tag, 'unknown:' );
				}
			);
			if ( $unknown ) {
				WP_CLI::warning( 'Unrecognized Easy Columns-style tags: ' . implode( ', ', $unknown ) . '. The converter will leave these alone.' );
			}
		}
	}

	/**
	 * Rewrite legacy column tags as [e29_row]/[e29_col]/[e29_div].
	 *
	 * Posts are saved with wp_update_post(), so post types with revisions
	 * get a restorable revision. Items the converter can't map safely are
	 * skipped and listed for manual review.
	 *
	 * ## OPTIONS
	 *
	 * [--dry-run]
	 * : Show what would change without saving anything.
	 *
	 * [--diff]
	 * : Print the before/after content of each changed item.
	 *
	 * [--post_id=<ids>]
	 * : Comma-separated post IDs to convert (skips meta and widgets).
	 *
	 * [--post_type=<types>]
	 * : Comma-separated post types to limit the post scan to.
	 *
	 * [--skip-meta]
	 * : Leave post meta alone.
	 *
	 * [--skip-widgets]
	 * : Leave widgets alone.
	 *
	 * [--force]
	 * : Convert even though the active theme styles the old column classes.
	 *
	 * [--format=<format>]
	 * : table, csv or json.
	 * ---
	 * default: table
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp e29-columns convert --dry-run --diff
	 *     wp e29-columns convert --post_id=42,57
	 *     wp e29-columns convert
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Flags.
	 */
	public function convert( $args, $assoc_args ): void {
		$dry_run   = (bool) Utils\get_flag_value( $assoc_args, 'dry-run', false );
		$show_diff = (bool) Utils\get_flag_value( $assoc_args, 'diff', false );
		$force     = (bool) Utils\get_flag_value( $assoc_args, 'force', false );
		$converter = new Converter( Legacy::column_shortcodes_prefix() );
		$rows      = array();
		$counts    = array(
			'converted' => 0,
			'manual'    => 0,
		);

		// Checked before anything is saved: converting under a theme that
		// styles the old classes changes how pages look.
		$theme_hits = ThemeCheck::run();
		if ( $theme_hits && ! $dry_run && ! $force ) {
			WP_CLI::error(
				'The active theme styles the old column classes (' . ThemeCheck::summary( $theme_hits ) . '). '
				. 'Converting will change how these pages look. Keep the legacy layer on for this site, '
				. 'or update the theme CSS and re-run with --force. Details: wp e29-columns theme-check'
			);
		}

		// CLI runs as no user, so kses would strip iframes, scripts and
		// other markup editors were allowed to save. Content is only being
		// rewritten, not authored, so keep it intact.
		if ( ! $dry_run ) {
			kses_remove_filters();
		}

		foreach ( $this->items( $assoc_args ) as $item ) {
			if ( ! $converter->has_legacy( $item['value'] ) ) {
				continue;
			}

			$result = $converter->convert( $item['value'] );
			$status = '';

			if ( isset( $item['meta_id'] ) && is_serialized( $item['value'] ) ) {
				$result['error'] = 'Serialized meta value (e.g. a page-builder field); convert by hand.';
			}

			if ( '' !== $result['error'] ) {
				$status = 'manual review';
				++$counts['manual'];
			} elseif ( $result['changed'] ) {
				$status = $dry_run ? 'would convert' : 'converted';
				if ( ! $dry_run ) {
					$saved = $this->save( $item, $result['content'] );
					if ( true !== $saved ) {
						$status = 'error: ' . $saved;
					}
				}
				++$counts['converted'];
			} else {
				continue;
			}

			$rows[] = array(
				'source' => $item['source'],
				'id'     => $item['id'],
				'title'  => $item['title'],
				'result' => $status,
				'notes'  => '' !== $result['error'] ? $result['error'] : implode( ' ', $result['warnings'] ),
			);

			if ( $show_diff && $result['changed'] ) {
				WP_CLI::line( WP_CLI::colorize( "%Y== {$item['source']} {$item['id']}: {$item['title']}%n" ) );
				WP_CLI::line( WP_CLI::colorize( '%R- ' . str_replace( "\n", "\n- ", $item['value'] ) . '%n' ) );
				WP_CLI::line( WP_CLI::colorize( '%G+ ' . str_replace( "\n", "\n+ ", $result['content'] ) . '%n' ) );
				WP_CLI::line( '' );
			}
		}

		if ( ! $rows ) {
			WP_CLI::success( 'Nothing to convert.' );
			return;
		}

		Utils\format_items( Utils\get_flag_value( $assoc_args, 'format', 'table' ), $rows, array( 'source', 'id', 'title', 'result', 'notes' ) );

		$verb = $dry_run ? 'Would convert' : 'Converted';
		WP_CLI::success( sprintf( '%s %d item(s). %d need manual review.', $verb, $counts['converted'], $counts['manual'] ) );
		if ( $dry_run ) {
			self::warn_theme( $theme_hits );
		}
		if ( ! $dry_run ) {
			// Converted content no longer needs the legacy stylesheets.
			Usage::detect();
		}
		if ( ! $dry_run && $counts['converted'] ) {
			WP_CLI::line( 'Purge the page cache, then re-run `wp e29-columns scan` to confirm nothing is left.' );
		}
	}

	/**
	 * List theme CSS that targets Column Shortcodes / Easy Columns classes.
	 *
	 * Checks the active theme, its parent and the Customizer's Additional
	 * CSS. Any result means converting content will change how pages look,
	 * because those rules stop matching; `convert` refuses without --force.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : table, csv, json or count.
	 * ---
	 * default: table
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp e29-columns theme-check
	 *
	 * @subcommand theme-check
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Flags.
	 */
	public function theme_check( $args, $assoc_args ): void {
		$hits   = ThemeCheck::run();
		$format = Utils\get_flag_value( $assoc_args, 'format', 'table' );

		if ( 'count' === $format ) {
			WP_CLI::line( (string) count( $hits ) );
			return;
		}
		if ( ! $hits ) {
			WP_CLI::success( 'The active theme doesn\'t style the old column classes. Converting content is safe for the theme.' );
			return;
		}

		Utils\format_items( $format, $hits, array( 'file', 'line', 'selector' ) );
		if ( 'table' === $format ) {
			self::warn_theme( $hits );
		}
	}

	/**
	 * Warn that the theme depends on the old classes, if it does.
	 *
	 * @param array<int,array{file:string,line:int,selector:string}> $hits ThemeCheck::run() results.
	 */
	private static function warn_theme( array $hits ): void {
		if ( $hits ) {
			WP_CLI::warning( 'The active theme styles the old column classes (' . ThemeCheck::summary( $hits ) . '). Converting will change how pages look; keep the legacy layer on, or update the theme CSS first.' );
		}
	}

	/**
	 * Every scannable item: posts, then post meta, then widgets.
	 *
	 * @param array $assoc_args Flags.
	 * @return \Generator<array{source:string,id:int|string,title:string,status:string,value:string,meta_id?:int,option?:string}>
	 */
	private function items( array $assoc_args ): \Generator {
		global $wpdb;

		$post_ids   = self::csv( Utils\get_flag_value( $assoc_args, 'post_id', '' ) );
		$post_types = self::csv( Utils\get_flag_value( $assoc_args, 'post_type', '' ) );

		// Posts.
		$where  = "post_type <> 'revision' AND post_status NOT IN ('auto-draft','trash') AND post_content REGEXP %s";
		$params = array( self::SQL_REGEXP );
		if ( $post_ids ) {
			$where .= ' AND ID IN (' . implode( ',', array_fill( 0, count( $post_ids ), '%d' ) ) . ')';
			$params = array_merge( $params, array_map( 'intval', $post_ids ) );
		}
		if ( $post_types ) {
			$where .= ' AND post_type IN (' . implode( ',', array_fill( 0, count( $post_types ), '%s' ) ) . ')';
			$params = array_merge( $params, $post_types );
		}
		// A one-off CLI scan, so no caching. $where holds only placeholders.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$posts = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_type, post_status, post_title, post_content FROM {$wpdb->posts} WHERE {$where} ORDER BY ID", $params ) );
		foreach ( $posts as $post ) {
			yield array(
				'source' => 'post:' . $post->post_type,
				'id'     => (int) $post->ID,
				'title'  => $post->post_title,
				'status' => $post->post_status,
				'value'  => $post->post_content,
			);
		}

		if ( $post_ids ) {
			return;
		}

		// Post meta (plain strings only; serialized arrays are reported, not converted).
		if ( ! Utils\get_flag_value( $assoc_args, 'skip-meta', false ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-off CLI scan.
			$meta = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT m.meta_id, m.post_id, m.meta_key, m.meta_value, p.post_status, p.post_type
					FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id
					WHERE p.post_type <> 'revision' AND p.post_status NOT IN ('auto-draft','trash') AND m.meta_value REGEXP %s
					ORDER BY m.meta_id",
					self::SQL_REGEXP
				)
			);
			foreach ( $meta as $row ) {
				yield array(
					'source'  => 'meta:' . $row->meta_key,
					'id'      => (int) $row->post_id,
					'title'   => get_the_title( (int) $row->post_id ),
					'status'  => $row->post_status,
					'value'   => (string) $row->meta_value,
					'meta_id' => (int) $row->meta_id,
				);
			}
		}

		// Widgets.
		if ( ! Utils\get_flag_value( $assoc_args, 'skip-widgets', false ) ) {
			foreach ( self::WIDGET_OPTIONS as $option ) {
				$widgets = get_option( $option );
				if ( ! is_array( $widgets ) ) {
					continue;
				}
				foreach ( $widgets as $number => $widget ) {
					if ( ! is_array( $widget ) ) {
						continue;
					}
					foreach ( array( 'text', 'content' ) as $field ) {
						if ( isset( $widget[ $field ] ) && is_string( $widget[ $field ] ) ) {
							yield array(
								'source' => 'widget:' . $option,
								'id'     => $number . ':' . $field,
								'title'  => isset( $widget['title'] ) ? (string) $widget['title'] : '',
								'status' => '',
								'value'  => $widget[ $field ],
								'option' => $option,
							);
						}
					}
				}
			}
		}
	}

	/**
	 * Save converted content back where it came from.
	 *
	 * @param array  $item    Item from items().
	 * @param string $content Converted content.
	 * @return true|string True, or an error message.
	 */
	private function save( array $item, string $content ) {
		if ( 0 === strpos( $item['source'], 'post:' ) ) {
			$saved = wp_update_post(
				wp_slash(
					array(
						'ID'           => $item['id'],
						'post_content' => $content,
					)
				),
				true
			);
			return is_wp_error( $saved ) ? $saved->get_error_message() : true;
		}

		if ( isset( $item['meta_id'] ) ) {
			if ( is_serialized( $item['value'] ) ) {
				return 'serialized meta value, convert by hand';
			}
			return update_metadata_by_mid( 'post', $item['meta_id'], $content ) ? true : 'meta update failed';
		}

		if ( isset( $item['option'] ) ) {
			list( $number, $field ) = explode( ':', (string) $item['id'] );
			$widgets                = get_option( $item['option'] );
			if ( ! isset( $widgets[ $number ][ $field ] ) ) {
				return 'widget not found';
			}
			$widgets[ $number ][ $field ] = $content;
			update_option( $item['option'], $widgets );
			return true;
		}

		return 'unknown source';
	}

	/**
	 * "a,b , c" => ['a','b','c'].
	 *
	 * @param mixed $value Flag value.
	 * @return string[]
	 */
	private static function csv( $value ): array {
		return array_values( array_filter( array_map( 'trim', explode( ',', (string) $value ) ) ) );
	}

	/**
	 * ['one_half' => 2, 'ezdiv' => 1] => "one_half×2 ezdiv×1".
	 *
	 * @param array<string,int> $counts Tag counts.
	 */
	private static function format_counts( array $counts ): string {
		$parts = array();
		foreach ( $counts as $tag => $n ) {
			$parts[] = $tag . '×' . $n;
		}
		return implode( ' ', $parts );
	}
}
