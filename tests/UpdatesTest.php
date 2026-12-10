<?php
/**
 * Update channel tests. The slug rules must match npm-scripts/branch-slug.js.
 *
 * @package E29\Columns
 */

use E29\Columns\Updates;
use PHPUnit\Framework\TestCase;

final class UpdatesTest extends TestCase {

	public function test_channels_normalize(): void {
		$this->assertSame( 'stable', Updates::sanitize_channel( 'stable' ) );
		$this->assertSame( 'stable', Updates::sanitize_channel( 'nonsense' ) );
		$this->assertSame( 'stable', Updates::sanitize_channel( null ) );
		$this->assertSame( 'stable', Updates::sanitize_channel( 'branch:' ) );
		$this->assertSame( 'beta', Updates::sanitize_channel( ' BETA ' ) );
		$this->assertSame( 'branch:feature-new-grid', Updates::sanitize_channel( 'branch:Feature/New_Grid' ) );
	}

	public function test_branch_slug_matches_the_js_script(): void {
		foreach ( array( 'main', 'matt/fix-gap', 'Feature/New_Grid', '--x--', 'release/1.2.0' ) as $branch ) {
			$js = shell_exec( 'node ' . escapeshellarg( dirname( __DIR__ ) . '/npm-scripts/branch-slug.js' ) . ' ' . escapeshellarg( $branch ) );
			$this->assertSame( $js, Updates::branch_slug( $branch ), $branch );
		}
	}

	public function test_branch_pattern_is_anchored(): void {
		$pattern = Updates::branch_version_pattern( 'updates' );
		$this->assertSame( 1, preg_match( $pattern, '1.0.1-beta.12.updates' ) );
		$this->assertSame( 0, preg_match( $pattern, '1.0.1-beta.12.mcp-updates' ) );
		$this->assertSame( 0, preg_match( $pattern, '1.0.1' ) );
	}
}
