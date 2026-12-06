<?php
/**
 * Unit tests for the publicly_queryable guard on front-end SEO output.
 *
 * Post types registered with publicly_queryable = false must not receive
 * front-end robots meta output.
 *
 * @package simple-seo-improvements
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../../includes/iworks/simple-seo-improvements/class-iworks-simple-seo-improvements-posttypes.php';
require_once __DIR__ . '/stubs/class-iworks-simple-seo-improvements-posttypes-robots.php';

/**
 * Stubs for WordPress query functions not provided by bootstrap.php.
 */
if ( ! function_exists( 'get_post_type_object' ) ) {
	/**
	 * In-memory registry driven by tests.
	 */
	function get_post_type_object( $name ) {
		if ( isset( $GLOBALS['test_post_type_objects'][ $name ] ) ) {
			return $GLOBALS['test_post_type_objects'][ $name ];
		}
		return null;
	}
}
if ( ! function_exists( 'is_singular' ) ) {
	function is_singular( $post_types = '' ) {
		return ! empty( $GLOBALS['test_is_singular'] );
	}
}
if ( ! function_exists( 'is_home' ) ) {
	function is_home() {
		return ! empty( $GLOBALS['test_is_home'] );
	}
}
if ( ! function_exists( 'get_post_type' ) ) {
	function get_post_type( $post = null ) {
		return $GLOBALS['test_current_post_type'];
	}
}
if ( ! function_exists( 'get_the_ID' ) ) {
	function get_the_ID() {
		// Compatible with both stub conventions: our test_get_the_ID and
		// LocalBusinessTest's test_current_post_id.
		if ( isset( $GLOBALS['test_get_the_ID'] ) ) {
			return $GLOBALS['test_get_the_ID'];
		}
		return isset( $GLOBALS['test_current_post_id'] ) ? $GLOBALS['test_current_post_id'] : 0;
	}
}
if ( ! function_exists( 'get_the_excerpt' ) ) {
	function get_the_excerpt( $post = null ) {
		return '';
	}
}
if ( ! function_exists( 'get_post_status' ) ) {
	function get_post_status( $post = null ) {
		return 'publish';
	}
}
if ( ! function_exists( 'get_iworks_simple_seo_improvements_options' ) ) {
	function get_iworks_simple_seo_improvements_options() {
		return new FakeRobotsOptions();
	}
}

/**
 * Test double exposing the protected helper.
 */
class PubliclyQueryableExposed extends iworks_simple_seo_improvements_base_abstract {
	public function expose( $post_type = null ) {
		return $this->is_post_type_viewable_on_front_end( $post_type );
	}
}

final class PubliclyQueryableTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['test_post_type_objects'] = array();
		$GLOBALS['test_is_singular']       = false;
		$GLOBALS['test_is_home']           = false;
		$GLOBALS['test_current_post_type'] = '';
		$GLOBALS['test_get_the_ID']        = 0;
		$GLOBALS['test_post_meta']         = array();
		$GLOBALS['test_options_values']    = array(
			'robots_googlebot'      => '1',
			'robots_googlebot_news' => '1',
			'post_types'            => 'per_type',
		);
	}

	private function make_posttypes() {
		$pt = new iworks_simple_seo_improvements_posttypes_robots();
		$pt->set_fake_options( new FakeRobotsOptions() );
		$pt->set_robots_list( array( 'noindex', 'nofollow' ) );
		return $pt;
	}

	public function test_helper_true_when_publicly_queryable() {
		$GLOBALS['test_post_type_objects']['book'] = (object) array(
			'name'               => 'book',
			'publicly_queryable' => true,
		);
		$e                                         = new PubliclyQueryableExposed();
		$this->assertTrue( $e->expose( 'book' ) );
	}

	public function test_helper_false_when_not_publicly_queryable() {
		$GLOBALS['test_post_type_objects']['map']  = (object) array(
			'name'               => 'map',
			'publicly_queryable' => false,
		);
		$e                                         = new PubliclyQueryableExposed();
		$this->assertFalse( $e->expose( 'map' ) );
	}

	public function test_helper_false_for_unknown_post_type() {
		$e = new PubliclyQueryableExposed();
		$this->assertFalse( $e->expose( 'ghost' ) );
	}

	public function test_helper_true_for_builtin_page_despite_publicly_queryable_false() {
		// WP core registers "page" with publicly_queryable = false but public = true.
		$GLOBALS['test_post_type_objects']['page'] = (object) array(
			'name'               => 'page',
			'public'             => true,
			'_builtin'           => true,
			'publicly_queryable' => false,
		);
		$e                                         = new PubliclyQueryableExposed();
		$this->assertTrue( $e->expose( 'page' ) );
	}

	public function test_filter_add_robots_skips_not_publicly_queryable() {
		$GLOBALS['test_post_type_objects']['map']  = (object) array(
			'name'               => 'map',
			'public'             => true,
			'_builtin'           => false,
			'publicly_queryable' => false,
		);
		$GLOBALS['test_is_singular']               = true;
		$GLOBALS['test_current_post_type']         = 'map';
		$pt                                        = $this->make_posttypes();
		$this->assertSame( '', $pt->do_filter_add_robots( '' ) );
	}

	public function test_filter_add_robots_still_works_for_queryable() {
		$GLOBALS['test_post_type_objects']['book'] = (object) array(
			'name'               => 'book',
			'public'             => true,
			'_builtin'           => false,
			'publicly_queryable' => true,
		);
		$GLOBALS['test_is_singular']               = true;
		$GLOBALS['test_current_post_type']         = 'book';
		$GLOBALS['test_get_the_ID']                = 1;
		$GLOBALS['test_post_meta']                 = array(
			1 => array(
				'iworks_simple_seo_improvements' => array(
					'robots'      => array( 'noindex' => 1 ),
					'title'       => '',
					'description' => '',
				),
			),
		);
		$GLOBALS['test_options_values']['book_mode'] = 'allow';
		$pt                                          = $this->make_posttypes();
		$out                                         = $pt->do_filter_add_robots( '' );
		$this->assertStringContainsString( 'name="robots"', $out );
		$this->assertStringContainsString( 'noindex', $out );
	}
}
