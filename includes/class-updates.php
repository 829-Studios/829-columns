<?php
/**
 * Self-updates from 829 Studios' GitHub releases, with stable / beta / branch channels.
 *
 * Same channels as wordpress-tools. The repository is private, so a site
 * needs a read-only token (E29_COLUMNS_GITHUB_TOKEN) to see releases.
 *
 * @package E29\Columns
 */

namespace E29\Columns;

use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

defined( 'ABSPATH' ) || exit;

/**
 * Update checker setup.
 */
final class Updates {

	/** GitHub repository the plugin updates from. */
	const REPOSITORY_URL = 'https://github.com/829-Studios/829-columns/';

	/** Released (non-prerelease) versions only. */
	const CHANNEL_STABLE = 'stable';

	/** Newest version, pre-releases included. */
	const CHANNEL_BETA = 'beta';

	/** Prefix that pins a site to pre-releases from one branch. */
	const CHANNEL_BRANCH_PREFIX = 'branch:';

	/** Number of recent releases the channel filters look at. */
	const FILTER_WINDOW = 20;

	/**
	 * Build the update checker and apply the site's channel.
	 *
	 * @param string $plugin_file Main plugin file.
	 * @return object|null Update checker, or null when the library or token is missing.
	 */
	public static function init( $plugin_file ) {
		if ( ! class_exists( PucFactory::class ) ) {
			return null;
		}

		$token = self::get_token();

		// Without a token the private repo answers 404 on every check; skip the requests.
		if ( '' === $token ) {
			return null;
		}

		$update_checker = PucFactory::buildUpdateChecker(
			self::REPOSITORY_URL,
			$plugin_file,
			'829-columns'
		);

		$update_checker->setAuthentication( $token );
		self::apply_channel( $update_checker );

		return $update_checker;
	}

	/**
	 * The GitHub token from wp-config.php, filterable.
	 *
	 * @return string
	 */
	public static function get_token() {
		$token = defined( 'E29_COLUMNS_GITHUB_TOKEN' ) ? E29_COLUMNS_GITHUB_TOKEN : '';
		$token = apply_filters( 'e29_columns_github_token', $token );

		return is_string( $token ) ? trim( $token ) : '';
	}

	/**
	 * Apply the site's update channel to the update checker.
	 *
	 * @param object $update_checker Plugin update checker instance.
	 * @return void
	 */
	public static function apply_channel( $update_checker ) {
		$api = $update_checker->getVcsApi();

		$api->enableReleaseAssets();

		$channel = self::get_channel();

		if ( self::CHANNEL_STABLE === $channel ) {
			return;
		}

		// Read off the instance so a PUC version bump doesn't break a hardcoded namespace.
		$release_filter_all = constant( get_class( $api ) . '::RELEASE_FILTER_ALL' );

		if ( self::CHANNEL_BETA === $channel ) {
			$api->setReleaseFilter( '__return_true', $release_filter_all, self::FILTER_WINDOW );
			return;
		}

		$slug = self::get_channel_branch( $channel );

		if ( '' === $slug ) {
			return;
		}

		$api->setReleaseVersionFilter( self::branch_version_pattern( $slug ), $release_filter_all, self::FILTER_WINDOW );
	}

	/**
	 * The resolved update channel from the wp-config.php constant, filterable.
	 *
	 * @return string
	 */
	public static function get_channel() {
		$channel = defined( 'E29_COLUMNS_UPDATE_CHANNEL' ) ? E29_COLUMNS_UPDATE_CHANNEL : self::CHANNEL_STABLE;
		$channel = apply_filters( 'e29_columns_update_channel', $channel );

		return self::sanitize_channel( $channel );
	}

	/**
	 * Normalize a channel value, falling back to stable when unrecognized.
	 *
	 * @param mixed $channel Raw channel value.
	 * @return string
	 */
	public static function sanitize_channel( $channel ) {
		// Lowercased so a miscased constant doesn't silently fall back to stable.
		$channel = is_string( $channel ) ? strtolower( trim( $channel ) ) : '';

		if ( self::CHANNEL_BETA === $channel ) {
			return self::CHANNEL_BETA;
		}

		$slug = self::branch_slug( self::get_channel_branch( $channel ) );

		if ( '' !== $slug ) {
			return self::CHANNEL_BRANCH_PREFIX . $slug;
		}

		return self::CHANNEL_STABLE;
	}

	/**
	 * The branch part of a `branch:<slug>` channel.
	 *
	 * @param string $channel Channel value.
	 * @return string Branch slug, or '' for other channels.
	 */
	public static function get_channel_branch( $channel ) {
		if ( ! is_string( $channel ) || 0 !== strpos( $channel, self::CHANNEL_BRANCH_PREFIX ) ) {
			return '';
		}

		return substr( $channel, strlen( self::CHANNEL_BRANCH_PREFIX ) );
	}

	/**
	 * Convert a branch name to a version-safe slug.
	 *
	 * Must stay in sync with npm-scripts/branch-slug.js, which builds the
	 * pre-release versions this is matched against.
	 *
	 * @param string $branch Branch name.
	 * @return string
	 */
	public static function branch_slug( $branch ) {
		if ( ! is_string( $branch ) ) {
			return '';
		}

		$slug = preg_replace( '/[^a-z0-9]+/', '-', strtolower( $branch ) );

		return trim( (string) $slug, '-' );
	}

	/**
	 * Pattern matching pre-releases from one branch (`<base>-beta.<run>.<slug>`).
	 *
	 * Anchored at both ends so `updates` doesn't match `mcp-updates`.
	 *
	 * @param string $slug Branch slug.
	 * @return string
	 */
	public static function branch_version_pattern( $slug ) {
		return '/^\d+\.\d+\.\d+-beta\.\d+\.' . preg_quote( $slug, '/' ) . '$/';
	}
}
