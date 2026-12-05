<?php
/**
 * Class to handle llms.txt generation for the Simple SEO Improvements plugin.
 *
 * Serves an llms.txt document describing the website for AI assistants,
 * following the llms.txt convention: an H1 with the site name, a blockquote
 * with the site description, and sections listing published content.
 *
 * @since 2.4.0
 * @package Simple_SEO_Improvements
 * @subpackage LLMS_Txt
 * @category Core
 */

require_once __DIR__ . '/class-iworks-simple-seo-improvements-base-abstract.php';

class iworks_simple_seo_improvements_llms_txt extends iworks_simple_seo_improvements_base_abstract {

	/**
	 * Class constructor.
	 *
	 * @since 2.4.0
	 */
	public function __construct() {
		add_action( 'parse_request', array( $this, 'parse_request' ) );
	}

	/**
	 * Parse the current request and serve llms.txt when requested.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function parse_request() {
		if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		$uri = remove_query_arg( array_keys( $_GET ), esc_url( wp_unslash( $_SERVER['REQUEST_URI'] ) ) );
		if ( '/llms.txt' !== $uri ) {
			return;
		}
		$content = $this->get_content();
		if ( empty( $content ) ) {
			return;
		}
		header( 'Content-Type: text/plain; charset=' . get_option( 'blog_charset' ) );
		echo $content;
		exit;
	}

	/**
	 * Build the llms.txt content.
	 *
	 * @since 2.4.0
	 * @return string The document content, empty when there is nothing to list.
	 */
	public function get_content() {
		$lines = array();
		$name  = get_bloginfo( 'name' );
		if ( empty( $name ) ) {
			return '';
		}
		$lines[] = sprintf( '# %s', $name );
		/**
		 * optional blockquote with the site description
		 */
		$description = get_bloginfo( 'description' );
		if ( ! empty( $description ) ) {
			$lines[] = '';
			$lines[] = sprintf( '> %s', $description );
		}
		/**
		 * pages
		 */
		$lines = $this->add_section( $lines, __( 'Pages', 'simple-seo-improvements' ), $this->get_pages_list() );
		/**
		 * public post types
		 */
		foreach ( $this->get_viewable_post_types() as $post_type ) {
			if ( 'page' === $post_type || 'attachment' === $post_type ) {
				continue;
			}
			$entries = $this->get_post_type_list( $post_type );
			$object  = get_post_type_object( $post_type );
			if ( empty( $entries ) || ! is_object( $object ) ) {
				continue;
			}
			$lines = $this->add_section( $lines, $object->labels->name, $entries );
		}
		return implode( PHP_EOL, $lines ) . PHP_EOL;
	}

	/**
	 * Append a markdown section with entries.
	 *
	 * @since 2.4.0
	 * @param array  $lines   Current lines.
	 * @param string $title   Section title.
	 * @param array  $entries List of "- [title](url): description" strings.
	 * @return array Updated lines.
	 */
	private function add_section( $lines, $title, $entries ) {
		if ( empty( $entries ) ) {
			return $lines;
		}
		$lines[] = '';
		$lines[] = sprintf( '## %s', $title );
		foreach ( $entries as $entry ) {
			$lines[] = $entry;
		}
		return $lines;
	}

	/**
	 * Build one markdown list entry.
	 *
	 * @since 2.4.0
	 * @param string $title       Entry title.
	 * @param string $url         Entry URL.
	 * @param string $description Optional entry description.
	 * @return string Markdown list entry.
	 */
	private function build_entry( $title, $url, $description = '' ) {
		$title  = wp_strip_all_tags( $title );
		$entry  = sprintf( '- [%s](%s)', $title, esc_url( $url ) );
		$description = wp_strip_all_tags( $description );
		if ( ! empty( $description ) ) {
			$entry .= ': ' . $description;
		}
		return $entry;
	}

	/**
	 * List published pages.
	 *
	 * @since 2.4.0
	 * @return array Markdown entries.
	 */
	private function get_pages_list() {
		$entries = array();
		foreach ( get_pages( array( 'sort_column' => 'menu_order' ) ) as $page ) {
			$entries[] = $this->build_entry( $page->post_title, get_permalink( $page ), $page->post_excerpt );
		}
		return $entries;
	}

	/**
	 * List published entries of one post type.
	 *
	 * @since 2.4.0
	 * @param string $post_type Post type name.
	 * @return array Markdown entries.
	 */
	private function get_post_type_list( $post_type ) {
		$entries = array();
		$posts   = get_posts(
			array(
				'post_type'        => $post_type,
				'post_status'      => 'publish',
				'numberposts'      => 100,
				'suppress_filters' => false,
			)
		);
		foreach ( $posts as $post ) {
			$entries[] = $this->build_entry( get_the_title( $post ), get_permalink( $post ), $post->post_excerpt );
		}
		return $entries;
	}

	/**
	 * Get post types viewable on the front end.
	 *
	 * @since 2.4.0
	 * @return array Post type names.
	 */
	private function get_viewable_post_types() {
		$post_types = array();
		foreach ( get_post_types( array( 'public' => true ) ) as $post_type ) {
			if ( $this->is_post_type_viewable_on_front_end( $post_type ) ) {
				$post_types[] = $post_type;
			}
		}
		return $post_types;
	}
}
