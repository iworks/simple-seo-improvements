<?php
/**
 * Unit tests for the LocalBusiness JSON-LD fields added in issue #3:
 * priceRange and image (media picker).
 *
 * @package simple-seo-improvements
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../../includes/iworks/simple-seo-improvements/class-iworks-simple-seo-improvements-json-ld.php';

/**
 * Stubs (guarded; first definition wins across the suite).
 */
if ( ! function_exists( 'get_the_ID' ) ) {
	function get_the_ID() {
		// Compatible with both stub conventions: LocalBusinessTest's
		// test_current_post_id and PubliclyQueryableTest's test_get_the_ID.
		if ( isset( $GLOBALS['test_current_post_id'] ) ) {
			return $GLOBALS['test_current_post_id'];
		}
		return isset( $GLOBALS['test_get_the_ID'] ) ? $GLOBALS['test_get_the_ID'] : 0;
	}
}
if ( ! function_exists( 'get_permalink' ) ) {
	function get_permalink( $post = null ) {
		return 'https://example.test/?p=' . ( isset( $GLOBALS['test_current_post_id'] ) ? $GLOBALS['test_current_post_id'] : 0 );
	}
}
if ( ! function_exists( 'wp_get_attachment_image_src' ) ) {
	function wp_get_attachment_image_src( $attachment_id, $size = 'thumbnail' ) {
		if ( empty( $GLOBALS['test_attachments'][ $attachment_id ] ) ) {
			return false;
		}
		$a = $GLOBALS['test_attachments'][ $attachment_id ];
		return array( $a['url'], $a['width'] ?? 0, $a['height'] ?? 0 );
	}
}
if ( ! function_exists( 'wp_get_attachment_caption' ) ) {
	function wp_get_attachment_caption( $attachment_id ) {
		return isset( $GLOBALS['test_attachments'][ $attachment_id ]['caption'] ) ? $GLOBALS['test_attachments'][ $attachment_id ]['caption'] : '';
	}
}

/**
 * Options stand-in (mirrors ExliFakeOptions; separate class name).
 */
class LocalBusinessFakeOptions extends iworks_options {
	public $values = array();
	public function __construct() {
		// Skip the heavy parent constructor -- unit test stand-in.
	}
	public function get_option( $option_name, $option_group = 'index', $default_value = null, $forece_default = false ) {
		return isset( $this->values[ $option_name ] ) ? $this->values[ $option_name ] : '';
	}
	public function get_option_name( $name, $hidden = false ) {
		return $hidden ? '_' . $name : $name;
	}
}

/**
 * Test double skipping the constructor and exposing private methods.
 */
class LocalBusinessExposed extends iworks_simple_seo_improvements_json_ld {
	public function __construct( $iworks = null ) {
		// Skip real constructor (hooks) -- unit test.
	}
	public function set_options( $options ) {
		$this->options = $options;
	}
	public function expose_get_part_local_business() {
		$method = new ReflectionMethod( $this, 'get_part_local_business' );
		return $method->invoke( $this );
	}
	public function expose_save( $post_id, $post, $update ) {
		return $this->action_save_post_local_business_fields( $post_id, $post, $update );
	}
}

final class LocalBusinessTest extends TestCase {

	private $exposed;

	protected function setUp(): void {
		$GLOBALS['test_post_meta']         = array();
		$GLOBALS['test_attachments']       = array();
		$GLOBALS['test_current_post_id']   = 1;
		$GLOBALS['test_valid_nonce']       = true;
		$GLOBALS['test_is_revision']       = false;
		$GLOBALS['test_is_autosave']       = false;
		$_POST                             = array();
		$this->exposed                     = new LocalBusinessExposed();
		$options                           = new LocalBusinessFakeOptions();
		$options->values['json_org_lb']    = 1;
		$this->exposed->set_options( $options );
	}

	private function set_saved_value( $value ) {
		$GLOBALS['test_post_meta'][1]['_ssi_local_business'] = $value;
	}

	private function saved_value() {
		return $GLOBALS['test_post_meta'][1]['_ssi_local_business'];
	}

	public function test_price_range_is_emitted() {
		$this->set_saved_value(
			array(
				'type'       => 'Restaurant',
				'priceRange' => '$$',
			)
		);
		$data = $this->exposed->expose_get_part_local_business();
		$this->assertSame( '$$', $data['priceRange'] );
	}

	public function test_image_is_emitted_as_image_object() {
		$GLOBALS['test_attachments'][55] = array(
			'url'    => 'https://example.test/img.jpg',
			'width'  => 800,
			'height' => 600,
		);
		$this->set_saved_value(
			array(
				'type'  => 'Restaurant',
				'image' => 55,
			)
		);
		$data = $this->exposed->expose_get_part_local_business();
		$this->assertSame( 'ImageObject', $data['image']['@type'] );
		$this->assertSame( 'https://example.test/img.jpg', $data['image']['url'] );
		$this->assertSame( 800, $data['image']['width'] );
	}

	public function test_missing_image_id_is_not_emitted() {
		$this->set_saved_value(
			array(
				'type'  => 'Restaurant',
				'image' => 999,
			)
		);
		$data = $this->exposed->expose_get_part_local_business();
		$this->assertArrayNotHasKey( 'image', $data );
	}

	public function test_xss_price_range_is_stripped() {
		$this->set_saved_value(
			array(
				'type'       => 'Restaurant',
				'priceRange' => '$$<script>alert(1)</script>',
			)
		);
		$data = $this->exposed->expose_get_part_local_business();
		$this->assertStringNotContainsString( '<', $data['priceRange'] );
	}

	public function test_save_sanitizes_price_range_and_image() {
		$_POST['local_business_nonce_name'] = 'nonce';
		$_POST['_ssi_local_business']       = array(
			'type'       => array( 'Restaurant' ),
			'priceRange' => ' $10-30 <b>rich</b> ',
			'image'      => '77abc',
		);
		$post                               = (object) array( 'ID' => 1 );
		$this->exposed->expose_save( 1, $post, true );
		$saved = $this->saved_value();
		$this->assertSame( '$10-30 rich', $saved['priceRange'] );
		$this->assertSame( 77, $saved['image'] );
	}

	public function test_save_drops_invalid_image_id() {
		$_POST['local_business_nonce_name'] = 'nonce';
		$_POST['_ssi_local_business']       = array(
			'type'  => array( 'Restaurant' ),
			'image' => 'abc',
		);
		$post                               = (object) array( 'ID' => 1 );
		$this->exposed->expose_save( 1, $post, true );
		// Nothing meaningful was provided, so nothing is stored at all.
		$this->assertArrayNotHasKey( '_ssi_local_business', $GLOBALS['test_post_meta'][1] ?? array() );
	}

	public function test_save_skipped_without_nonce() {
		$GLOBALS['test_valid_nonce'] = false;
		$_POST['local_business_nonce_name'] = 'nonce';
		$_POST['_ssi_local_business']       = array(
			'type'       => array( 'Restaurant' ),
			'priceRange' => '$$',
		);
		$post                               = (object) array( 'ID' => 1 );
		$this->exposed->expose_save( 1, $post, true );
		$this->assertArrayNotHasKey( '_ssi_local_business', $GLOBALS['test_post_meta'][1] ?? array() );
	}
}
