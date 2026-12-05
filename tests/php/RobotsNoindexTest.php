<?php
/**
 * Unit tests for noindex output on search results and empty archives.
 *
 * @package simple-seo-improvements
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../../includes/iworks/class-simple-seo-improvements-base.php';
require_once __DIR__ . '/../../includes/iworks/class-simple-seo-improvements.php';

/**
 * Stubs for query state functions (guarded).
 */
if ( ! function_exists( 'is_search' ) ) {
	function is_search() {
		return ! empty( $GLOBALS['test_is_search'] );
	}
}
if ( ! function_exists( 'is_archive' ) ) {
	function is_archive() {
		return ! empty( $GLOBALS['test_is_archive'] );
	}
}
if ( ! function_exists( 'have_posts' ) ) {
	function have_posts() {
		return ! empty( $GLOBALS['test_have_posts'] );
	}
}
if ( ! function_exists( 'is_home' ) ) {
	function is_home() {
		return false;
	}
}
if ( ! function_exists( 'is_front_page' ) ) {
	function is_front_page() {
		return false;
	}
}
if ( ! function_exists( 'is_singular' ) ) {
	function is_singular( $post_types = '' ) {
		return false;
	}
}

/**
 * Options stand-in (mirrors ExliFakeOptions; separate class name).
 */
class RobotsNoindexFakeOptions extends iworks_options {
	public $values = array();
	public function __construct() {
		// Skip the heavy parent constructor -- unit test stand-in.
	}
	public function get_option( $option_name, $option_group = 'index', $default_value = null, $forece_default = false ) {
		return isset( $this->values[ $option_name ] ) ? $this->values[ $option_name ] : '';
	}
}

/**
 * Test double skipping the main class constructor.
 */
class RobotsNoindexExposed extends iworks_simple_seo_improvements {
	public function __construct() {
		// Skip real constructor (hooks, requires) -- unit test.
	}
	public function set_options( $options ) {
		$this->options = $options;
	}
	public function do_add_robots() {
		$this->add_robots();
	}
}

final class RobotsNoindexTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['test_is_search']   = false;
		$GLOBALS['test_is_archive']  = false;
		$GLOBALS['test_have_posts']  = true;
		$GLOBALS['test_is_singular'] = false;
	}

	private function make( $values ) {
		$exposed = new RobotsNoindexExposed();
		$options = new RobotsNoindexFakeOptions();
		$options->values = $values;
		$exposed->set_options( $options );
		return $exposed;
	}

	private function capture( $exposed ) {
		ob_start();
		$exposed->do_add_robots();
		return (string) ob_get_clean();
	}

	public function test_search_prints_noindex_when_enabled() {
		$GLOBALS['test_is_search'] = true;
		$out                       = $this->capture( $this->make( array( 'robots_search_noindex' => 1 ) ) );
		$this->assertStringContainsString( 'name="robots"', $out );
		$this->assertStringContainsString( 'noindex, follow', $out );
	}

	public function test_search_prints_nothing_when_disabled() {
		$GLOBALS['test_is_search'] = true;
		$this->assertSame( '', $this->capture( $this->make( array( 'robots_search_noindex' => 0 ) ) ) );
	}

	public function test_search_prints_nothing_when_option_missing() {
		$GLOBALS['test_is_search'] = true;
		$this->assertSame( '', $this->capture( $this->make( array() ) ) );
	}

	public function test_empty_archive_prints_noindex_when_enabled() {
		$GLOBALS['test_is_archive'] = true;
		$GLOBALS['test_have_posts'] = false;
		$this->assertStringContainsString( 'noindex, follow', $this->capture( $this->make( array( 'robots_empty_archives_noindex' => 1 ) ) ) );
	}

	public function test_empty_archive_prints_nothing_when_disabled() {
		$GLOBALS['test_is_archive'] = true;
		$GLOBALS['test_have_posts'] = false;
		$this->assertSame( '', $this->capture( $this->make( array( 'robots_empty_archives_noindex' => 0 ) ) ) );
	}

	public function test_non_empty_archive_skips_special_noindex() {
		$GLOBALS['test_is_archive'] = true;
		$GLOBALS['test_have_posts'] = true;
		// Non-empty archives fall through to the per-type archive options.
		$this->assertSame( '', $this->capture( $this->make( array( 'robots_empty_archives_noindex' => 1 ) ) ) );
	}
}
