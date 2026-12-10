<?php
/**
 * Find theme CSS that styles Column Shortcodes / Easy Columns markup.
 *
 * Converted content renders e29 markup, so theme rules written for the old
 * classes stop applying. A hit means converting will change how pages look;
 * the legacy layer keeps them identical.
 *
 * @package E29\Columns
 */

namespace E29\Columns;

defined( 'ABSPATH' ) || exit;

/**
 * Theme CSS scanner.
 */
final class ThemeCheck {

	/**
	 * Class selectors the two old plugins print. `full_width` is left out on
	 * purpose: themes use it for unrelated things, and a theme that styles
	 * Column Shortcodes' full_width also styles `.content-column`.
	 */
	const SELECTOR = '/\.(content-column|last_column|clear_column|(?:one|two|three|four|five)_(?:half|third|fourth|fifth|sixth)(?:_last)?|ezcol(?:-[a-z0-9-]+)?)(?![\w-])/i';

	/** Stylesheet source extensions to read. */
	const EXTENSIONS = array( 'css', 'scss', 'sass', 'less' );

	/** Folders that hold dependencies, not the theme's own styles. */
	const SKIP_DIRS = array( 'node_modules', 'vendor', 'bower_components', '.git' );

	/** Larger files are skipped (bytes). */
	const MAX_BYTES = 5242880;

	/**
	 * Check the active theme (and its parent) plus Customizer CSS.
	 *
	 * @return array<int,array{file:string,line:int,selector:string}>
	 */
	public static function run(): array {
		$hits = array();
		$dirs = array_unique( array( get_stylesheet_directory(), get_template_directory() ) );

		foreach ( $dirs as $dir ) {
			$root = dirname( $dir ) . '/';
			foreach ( self::files( $dir ) as $path ) {
				$label = str_replace( $root, '', $path );
				$css   = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
				foreach ( self::find( $css ) as $hit ) {
					$hits[] = array( 'file' => $label ) + $hit;
				}
			}
		}

		foreach ( self::find( (string) wp_get_custom_css() ) as $hit ) {
			$hits[] = array( 'file' => 'Customizer: Additional CSS' ) + $hit;
		}

		return $hits;
	}

	/**
	 * Every stylesheet source file under $dir.
	 *
	 * @param string $dir Theme directory.
	 * @return string[]
	 */
	public static function files( string $dir ): array {
		if ( ! is_dir( $dir ) ) {
			return array();
		}

		$dir_iterator = new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS );
		$filter       = new \RecursiveCallbackFilterIterator(
			$dir_iterator,
			static function ( \SplFileInfo $file ) {
				if ( $file->isDir() ) {
					return ! in_array( $file->getFilename(), self::SKIP_DIRS, true );
				}
				return in_array( strtolower( $file->getExtension() ), self::EXTENSIONS, true ) && $file->getSize() <= self::MAX_BYTES;
			}
		);

		$files = array();
		foreach ( new \RecursiveIteratorIterator( $filter ) as $file ) {
			$files[] = $file->getPathname();
		}
		sort( $files );

		return $files;
	}

	/**
	 * Legacy class selectors in a stylesheet, with line numbers.
	 *
	 * Comments are blanked first (keeping line breaks) so a note that
	 * mentions a class doesn't count.
	 *
	 * @param string $css Stylesheet source.
	 * @return array<int,array{line:int,selector:string}>
	 */
	public static function find( string $css ): array {
		$css = (string) preg_replace_callback(
			'#/\*.*?\*/#s',
			static function ( $m ) {
				return str_repeat( "\n", substr_count( $m[0], "\n" ) );
			},
			$css
		);
		$css = (string) preg_replace( '#^\s*//.*$#m', '', $css );

		$hits = array();
		foreach ( explode( "\n", $css ) as $i => $line ) {
			if ( ! preg_match_all( self::SELECTOR, $line, $m ) ) {
				continue;
			}
			foreach ( array_unique( $m[0] ) as $selector ) {
				$hits[] = array(
					'line'     => $i + 1,
					'selector' => $selector,
				);
			}
		}

		return $hits;
	}

	/**
	 * One-line summary: how many rules in how many files, and which classes.
	 *
	 * @param array<int,array{file:string,line:int,selector:string}> $hits Results of run().
	 * @return string
	 */
	public static function summary( array $hits ): string {
		$files     = array_unique( array_column( $hits, 'file' ) );
		$selectors = array_unique( array_map( 'strtolower', array_column( $hits, 'selector' ) ) );
		sort( $selectors );

		return sprintf(
			'%d reference(s) in %d file(s): %s',
			count( $hits ),
			count( $files ),
			implode( ' ', $selectors )
		);
	}
}
