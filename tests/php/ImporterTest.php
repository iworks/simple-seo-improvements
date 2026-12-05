<?php
/**
 * Unit tests for the SEO meta importer mapping, sanitization and
 * no-overwrite behavior.
 *
 * @package simple-seo-improvements
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../../includes/iworks/simple-seo-improvements/class-iworks-simple-seo-improvements-posttypes.php';
require_once __DIR__ . '/../../includes/iworks/simple-seo-improvements/class-iworks-simple-seo-improvements-importer.php';

/**
 * Stubs for WordPress query functions not provided by bootstrap.php or
 * other test files (guarded so the first definition wins).
 */
if ( ! function_exists( 'get_post_type_object' ) ) {
	function get_post_type_object( $name ) {
		if ( isset( $GLOBALS['test_post_type_objects'][ $name ] ) ) {
			return $GLOBALS['test_post_type_objects'][ $name ];
		}
		return null;
	}
}
if ( ! function_exists( 'get_post_type' ) ) {
	function get_post_type( $post = null ) {
		return $GLOBALS['test_current_post_type'] ?? '';
	}
}
if ( ! function_exists( 'get_post_types' ) ) {
	function get_post_types( $args = array(), $output = 'names' ) {
		$types = array( 'post' );
		foreach ( $GLOBALS['test_post_type_objects'] ?? array() as $name => $obj ) {
			if ( ! empty( $obj->public ) ) { $types[] = $name; }
		}
		return array_unique( $types );
	}
}
if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( $args = array() ) {
		$post_type = $args['post_type'] ?? '';
		// Array post_type = importer query; string = llms.txt per-type query.
		if ( is_array( $post_type ) ) {
			$offset = $args['offset'] ?? 0;
			if ( 0 === $offset && ! empty( $GLOBALS['test_importer_post_ids'] ) ) {
				return $GLOBALS['test_importer_post_ids'];
			}
			return array();
		}
		return $GLOBALS['test_archive_posts'][ $post_type ] ?? array();
	}
}

final class ImporterTest extends TestCase {

	private $importer;

	protected function setUp(): void {
		$GLOBALS['test_post_meta']         = array();
		$GLOBALS['test_is_revision']       = false;
		$GLOBALS['test_is_autosave']       = false;
		$GLOBALS['test_importer_post_ids'] = array();
		$GLOBALS['test_post_type_objects'] = array(
			'post' => (object) array(
				'name'               => 'post',
				'public'             => true,
				'_builtin'           => true,
				'publicly_queryable' => true,
			),
		);
		$GLOBALS['test_current_post_type'] = 'post';
		$this->importer                    = new iworks_simple_seo_improvements_importer();
	}

	private function yoast_source() {
		return array(
			'label'       => 'Yoast SEO',
			'title'       => '_yoast_wpseo_title',
			'description' => '_yoast_wpseo_metadesc',
		);
	}

	public function test_import_one_copies_title_and_description() {
		$GLOBALS['test_post_meta'][1]['_yoast_wpseo_title']    = 'Old <b>Title</b>';
		$GLOBALS['test_post_meta'][1]['_yoast_wpseo_metadesc'] = 'Old <i>desc</i>';
		$this->assertTrue( $this->importer->import_one( 1, $this->yoast_source() ) );
		$data = $GLOBALS['test_post_meta'][1]['iworks_simple_seo_improvements'];
		$this->assertSame( 'Old Title', $data['title'] );
		$this->assertSame( 'Old desc', $data['description'] );
	}

	public function test_import_one_does_not_overwrite_existing_target() {
		$GLOBALS['test_post_meta'][1]['iworks_simple_seo_improvements'] = array(
			'title'       => 'Existing title',
			'description' => '',
		);
		$GLOBALS['test_post_meta'][1]['_yoast_wpseo_title']    = 'Incoming title';
		$GLOBALS['test_post_meta'][1]['_yoast_wpseo_metadesc'] = 'Incoming desc';
		$this->assertTrue( $this->importer->import_one( 1, $this->yoast_source() ) );
		$data = $GLOBALS['test_post_meta'][1]['iworks_simple_seo_improvements'];
		$this->assertSame( 'Existing title', $data['title'] );
		$this->assertSame( 'Incoming desc', $data['description'] );
	}

	public function test_import_one_skips_when_all_targets_filled() {
		$GLOBALS['test_post_meta'][1]['iworks_simple_seo_improvements'] = array(
			'title'       => 'Existing title',
			'description' => 'Existing desc',
		);
		$GLOBALS['test_post_meta'][1]['_yoast_wpseo_title']    = 'Incoming title';
		$GLOBALS['test_post_meta'][1]['_yoast_wpseo_metadesc'] = 'Incoming desc';
		$this->assertFalse( $this->importer->import_one( 1, $this->yoast_source() ) );
		$data = $GLOBALS['test_post_meta'][1]['iworks_simple_seo_improvements'];
		$this->assertSame( 'Existing title', $data['title'] );
		$this->assertSame( 'Existing desc', $data['description'] );
	}

	public function test_import_one_overwrite_flag_replaces_values() {
		$GLOBALS['test_post_meta'][1]['iworks_simple_seo_improvements'] = array(
			'title'       => 'Existing title',
			'description' => 'Existing desc',
		);
		$GLOBALS['test_post_meta'][1]['_yoast_wpseo_title']    = 'Incoming title';
		$GLOBALS['test_post_meta'][1]['_yoast_wpseo_metadesc'] = 'Incoming desc';
		$this->assertTrue( $this->importer->import_one( 1, $this->yoast_source(), true ) );
		$data = $GLOBALS['test_post_meta'][1]['iworks_simple_seo_improvements'];
		$this->assertSame( 'Incoming title', $data['title'] );
		$this->assertSame( 'Incoming desc', $data['description'] );
	}

	public function test_import_one_keeps_source_keys_intact() {
		$GLOBALS['test_post_meta'][1]['_yoast_wpseo_title'] = 'Old Title';
		$this->importer->import_one( 1, $this->yoast_source() );
		// Source key is never modified or deleted (one-way copy).
		$this->assertSame( 'Old Title', $GLOBALS['test_post_meta'][1]['_yoast_wpseo_title'] );
	}

	public function test_import_one_skips_revisions() {
		$GLOBALS['test_is_revision'] = true;
		$GLOBALS['test_post_meta'][1]['_yoast_wpseo_title'] = 'Rev title';
		$this->assertFalse( $this->importer->import_one( 1, $this->yoast_source() ) );
		$this->assertArrayNotHasKey( 'iworks_simple_seo_improvements', $GLOBALS['test_post_meta'][1] ?? array() );
	}

	public function test_import_one_skips_non_viewable_post_types() {
		$GLOBALS['test_post_type_objects']['map']  = (object) array(
			'name'               => 'map',
			'public'             => true,
			'_builtin'           => false,
			'publicly_queryable' => false,
		);
		$GLOBALS['test_current_post_type']         = 'map';
		$GLOBALS['test_post_meta'][1]['_yoast_wpseo_title'] = 'Map title';
		$this->assertFalse( $this->importer->import_one( 1, $this->yoast_source() ) );
		$this->assertArrayNotHasKey( 'iworks_simple_seo_improvements', $GLOBALS['test_post_meta'][1] ?? array() );
	}

	public function test_import_one_skips_empty_source() {
		$this->assertFalse( $this->importer->import_one( 1, $this->yoast_source() ) );
		$this->assertArrayNotHasKey( 'iworks_simple_seo_improvements', $GLOBALS['test_post_meta'][1] ?? array() );
	}

	public function test_import_source_processes_all_posts() {
		$GLOBALS['test_importer_post_ids'] = array( 1, 2 );
		foreach ( array( 1, 2 ) as $id ) {
			$GLOBALS['test_post_meta'][ $id ]['_yoast_wpseo_title']    = 'Title ' . $id;
			$GLOBALS['test_post_meta'][ $id ]['_yoast_wpseo_metadesc'] = 'Desc ' . $id;
		}
		$count = $this->importer->import_source( 'yoast' );
		$this->assertSame( 2, $count );
		$this->assertSame( 'Title 1', $GLOBALS['test_post_meta'][1]['iworks_simple_seo_improvements']['title'] );
		$this->assertSame( 'Title 2', $GLOBALS['test_post_meta'][2]['iworks_simple_seo_improvements']['title'] );
	}
}
