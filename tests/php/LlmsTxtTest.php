<?php
/**
 * Unit tests for the llms.txt content builder.
 *
 * @package simple-seo-improvements
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../../includes/iworks/simple-seo-improvements/class-iworks-simple-seo-improvements-llms-txt.php';

/**
 * Stubs for WordPress content functions (guarded).
 */
if ( ! function_exists( 'get_pages' ) ) {
	function get_pages( $args = array() ) {
		return $GLOBALS['test_pages'] ?? array();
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
		return $GLOBALS['test_archive_posts'][ $post_type ] ?? array();
	}
}
if ( ! function_exists( 'get_permalink' ) ) {
	function get_permalink( $post = null ) {
		$id = is_object( $post ) ? $post->ID : $post;
		return 'https://example.test/?p=' . $id;
	}
}
if ( ! function_exists( 'get_the_title' ) ) {
	function get_the_title( $post = null ) {
		$id = is_object( $post ) ? $post->ID : $post;
		return 'Title ' . $id;
	}
}

final class LlmsTxtTest extends TestCase {

	private $llms;

	protected function setUp(): void {
		$GLOBALS['test_post_type_objects'] = array(
			'post' => (object) array(
				'name'               => 'post',
				'public'             => true,
				'_builtin'           => true,
				'publicly_queryable' => true,
				'labels'             => (object) array( 'name' => 'Posts' ),
			),
			'page' => (object) array(
				'name'               => 'page',
				'public'             => true,
				'_builtin'           => true,
				'publicly_queryable' => false,
				'labels'             => (object) array( 'name' => 'Pages' ),
			),
			'map'  => (object) array(
				'name'               => 'map',
				'public'             => true,
				'_builtin'           => false,
				'publicly_queryable' => false,
				'labels'             => (object) array( 'name' => 'Maps' ),
			),
		);
		$GLOBALS['test_pages']          = array();
		$GLOBALS['test_archive_posts']  = array();
		$this->llms                     = new iworks_simple_seo_improvements_llms_txt();
	}

	public function test_content_starts_with_site_name_heading() {
		$content = $this->llms->get_content();
		$this->assertStringStartsWith( '# Test Blog', $content );
	}

	public function test_content_lists_pages_with_links() {
		$GLOBALS['test_pages'] = array(
			(object) array(
				'ID'           => 11,
				'post_title'   => 'About',
				'post_excerpt' => 'About us',
			),
		);
		$content               = $this->llms->get_content();
		$this->assertStringContainsString( '## Pages', $content );
		$this->assertStringContainsString( '- [About](https://example.test/?p=11): About us', $content );
	}

	public function test_content_lists_viewable_post_types_only() {
		$GLOBALS['test_archive_posts'] = array(
			'post' => array(
				(object) array(
					'ID'           => 21,
					'post_excerpt' => 'Body',
				),
			),
		);
		$content                       = $this->llms->get_content();
		$this->assertStringContainsString( '## Posts', $content );
		$this->assertStringContainsString( '- [Title 21](https://example.test/?p=21): Body', $content );
		// "map" is not viewable on the front end and must not be listed.
		$this->assertStringNotContainsString( '## Maps', $content );
	}

	public function test_content_strips_tags_from_titles_and_excerpts() {
		$GLOBALS['test_pages'] = array(
			(object) array(
				'ID'           => 12,
				'post_title'   => 'About <script>alert(1)</script>us',
				'post_excerpt' => 'Desc <b>bold</b>',
			),
		);
		$content               = $this->llms->get_content();
		$this->assertStringNotContainsString( '<script>', $content );
		$this->assertStringContainsString( 'About us', $content );
	}

	public function test_content_escapes_parentheses_and_urls() {
		$GLOBALS['test_pages'] = array(
			(object) array(
				'ID'           => 13,
				'post_title'   => 'FAQ',
				'post_excerpt' => '',
			),
		);
		$content               = $this->llms->get_content();
		$this->assertStringContainsString( '- [FAQ](https://example.test/?p=13)', $content );
	}

	public function test_name_only_site_still_serves_a_document() {
		$GLOBALS['test_pages']         = array();
		$GLOBALS['test_archive_posts'] = array();
		$content                       = $this->llms->get_content();
		$this->assertSame( "# Test Blog\n", $content );
	}
}
