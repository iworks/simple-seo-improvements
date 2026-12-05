<?php
/**
 * Test double: exposes filter_add_robots() without running the real
 * constructor (no hook registration in unit tests).
 *
 * @package simple-seo-improvements
 */

if ( ! class_exists( 'iworks_simple_seo_improvements_posttypes_robots' ) ) {
	class iworks_simple_seo_improvements_posttypes_robots extends iworks_simple_seo_improvements_posttypes {
		public function __construct() {
			// Skip real constructor (hooks, iworks object) - unit test.
		}
		public function do_filter_add_robots( $content ) {
			return $this->filter_add_robots( $content );
		}
		public function set_robots_list( array $keys ) {
			$this->robots_options = $keys;
		}
		public function set_fake_options( $options ) {
			$this->options = $options;
		}
	}
}

/**
 * Fake options object used by the robots filter tests.
 */
class FakeRobotsOptions {
	public function get_option( $name, $group = 'index', $default = null, $force = false ) {
		$values = $GLOBALS['test_options_values'] ?? array();
		return isset( $values[ $name ] ) ? $values[ $name ] : '';
	}
	public function get_group( $option_group = null ) {
		return array(
			'robots' => array( 'noindex', 'nofollow' ),
		);
	}
}
