<?php
/**
 * Class to import SEO meta from other SEO plugins.
 *
 * One-way copy of per-post titles and descriptions from Yoast, AIOSEO,
 * Rank Math and SEOPress into this plugin's meta. Source keys are never
 * modified or deleted, and existing values are never overwritten unless
 * the user explicitly asks for it.
 *
 * @since 2.4.0
 * @package Simple_SEO_Improvements
 * @subpackage Importer
 * @category Core
 */

require_once __DIR__ . '/class-iworks-simple-seo-improvements-base-abstract.php';

class iworks_simple_seo_improvements_importer extends iworks_simple_seo_improvements_base_abstract {

	/**
	 * Known source plugins: slug => meta keys.
	 *
	 * @since 2.4.0
	 * @var array
	 */
	private $sources = array(
		'yoast' => array(
			'label'       => 'Yoast SEO',
			'title'       => '_yoast_wpseo_title',
			'description' => '_yoast_wpseo_metadesc',
		),
		'aioseo' => array(
			'label'       => 'All in One SEO',
			'title'       => '_aioseo_title',
			'description' => '_aioseo_description',
		),
		'rank-math' => array(
			'label'       => 'Rank Math',
			'title'       => 'rank_math_title',
			'description' => 'rank_math_description',
		),
		'seopress' => array(
			'label'       => 'SEOPress',
			'title'       => '_seopress_titles_title',
			'description' => '_seopress_titles_desc',
		),
	);

	/**
	 * Page hook suffix.
	 *
	 * @since 2.4.0
	 * @var string
	 */
	private $page_hook = '';

	/**
	 * Class constructor.
	 *
	 * @since 2.4.0
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_post_iworks_ssi_import', array( $this, 'handle_import' ) );
	}

	/**
	 * Register the Tools subpage.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function admin_menu() {
		$this->page_hook = add_management_page(
			__( 'Simple SEO Improvements - Import', 'simple-seo-improvements' ),
			__( 'SEO Import', 'simple-seo-improvements' ),
			'manage_options',
			'iworks-ssi-import',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Count posts having a given meta key set.
	 *
	 * @since 2.4.0
	 * @param string $meta_key Source meta key.
	 * @return int Number of posts.
	 */
	private function count_source_posts( $meta_key ) {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key = %s",
				$meta_key
			)
		);
	}

	/**
	 * Detect which sources are present.
	 *
	 * @since 2.4.0
	 * @return array slug => array( label, count ).
	 */
	public function detect_sources() {
		$found = array();
		foreach ( $this->sources as $slug => $source ) {
			$count = $this->count_source_posts( $source['title'] );
			if ( 0 < $count ) {
				$found[ $slug ] = array(
					'label' => $source['label'],
					'count' => $count,
				);
			}
		}
		return $found;
	}

	/**
	 * Render the admin page.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'simple-seo-improvements' ) );
		}
		$sources = $this->detect_sources();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Simple SEO Improvements - Import', 'simple-seo-improvements' ); ?></h1>
			<?php settings_errors( 'iworks-ssi-import' ); ?>
		<?php if ( empty( $sources ) ) : ?>
			<p><?php esc_html_e( 'No data from other SEO plugins was found. Nothing to import.', 'simple-seo-improvements' ); ?></p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'iworks_ssi_import', 'iworks_ssi_import_nonce' ); ?>
				<input type="hidden" name="action" value="iworks_ssi_import" />
				<p><?php esc_html_e( 'Titles and descriptions found in other SEO plugins will be copied into Simple SEO Improvements. Source data is never modified or deleted.', 'simple-seo-improvements' ); ?></p>
				<table class="widefat striped" style="max-width:600px">
					<tbody>
					<?php foreach ( $sources as $slug => $data ) : ?>
						<tr>
							<td>
								<label>
									<input type="radio" name="source" value="<?php echo esc_attr( $slug ); ?>" />
									<?php echo esc_html( $data['label'] ); ?>
								</label>
							</td>
							<td>
								<?php
								printf(
									/* translators: %d number of entries */
									esc_html( _n( '%d entry', '%d entries', $data['count'], 'simple-seo-improvements' ) ),
									(int) $data['count']
								);
								?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p>
					<label>
						<input type="checkbox" name="overwrite" value="1" />
						<?php esc_html_e( 'Overwrite existing values set by Simple SEO Improvements (default: only fill empty fields).', 'simple-seo-improvements' ); ?>
					</label>
				</p>
				<?php submit_button( __( 'Import', 'simple-seo-improvements' ) ); ?>
			</form>
		<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Handle the import submission.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function handle_import() {
		check_admin_referer( 'iworks_ssi_import', 'iworks_ssi_import_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'simple-seo-improvements' ) );
		}
		$source_slug = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : '';
		if ( ! isset( $this->sources[ $source_slug ] ) ) {
			add_settings_error( 'iworks-ssi-import', 'source', __( 'Unknown source selected.', 'simple-seo-improvements' ) );
			set_transient( 'settings_errors', get_settings_errors(), 30 );
			wp_safe_redirect( add_query_arg( 'settings-updated', 'true', admin_url( 'tools.php?page=iworks-ssi-import' ) ) );
			exit;
		}
		$overwrite = ! empty( $_POST['overwrite'] );
		$imported  = $this->import_source( $source_slug, $overwrite );
		add_settings_error(
			'iworks-ssi-import',
			'imported',
			sprintf(
				/* translators: %d number of entries */
				_n( 'Imported %d entry.', 'Imported %d entries.', $imported, 'simple-seo-improvements' ),
				(int) $imported
			),
			'updated'
		);
		set_transient( 'settings_errors', get_settings_errors(), 30 );
		wp_safe_redirect( add_query_arg( 'settings-updated', 'true', admin_url( 'tools.php?page=iworks-ssi-import' ) ) );
		exit;
	}

	/**
	 * Import meta for all posts of one source.
	 *
	 * @since 2.4.0
	 * @param string $source_slug Source slug (allowlisted).
	 * @param bool   $overwrite   Overwrite non-empty target values.
	 * @return int Number of imported entries.
	 */
	public function import_source( $source_slug, $overwrite = false ) {
		if ( ! isset( $this->sources[ $source_slug ] ) ) {
			return 0;
		}
		$source  = $this->sources[ $source_slug ];
		$imported = 0;
		$offset   = 0;
		$limit    = 100;
		while ( true ) {
			$posts = get_posts(
				array(
					'post_type'      => $this->get_viewable_post_types(),
					'post_status'    => 'publish',
					'posts_per_page' => $limit,
					'offset'         => $offset,
					'meta_query'     => array(
						array(
							'key' => $source['title'],
						),
					),
					'fields'         => 'ids',
				)
			);
			if ( empty( $posts ) ) {
				break;
			}
			foreach ( $posts as $post_id ) {
				if ( $this->import_one( $post_id, $source, $overwrite ) ) {
					$imported++;
				}
			}
			$offset += $limit;
		}
		return $imported;
	}

	/**
	 * Import meta for one post.
	 *
	 * @since 2.4.0
	 * @param int    $post_id   Post ID.
	 * @param array  $source    Source definition (title/description keys).
	 * @param bool   $overwrite Overwrite non-empty target values.
	 * @return bool True when the entry was updated.
	 */
	public function import_one( $post_id, $source, $overwrite = false ) {
		$post_id = intval( $post_id );
		if ( 0 === $post_id || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return false;
		}
		if ( ! $this->is_post_type_viewable_on_front_end( get_post_type( $post_id ) ) ) {
			return false;
		}
		$data = wp_parse_args(
			get_post_meta( $post_id, $this->field_name, true ),
			array(
				'title'       => '',
				'description' => '',
				'robots'      => array(),
			)
		);
		$changed = false;
		$title   = get_post_meta( $post_id, $source['title'], true );
		if ( is_string( $title ) && '' !== trim( $title ) ) {
			$title = wp_strip_all_tags( $title );
			if ( $overwrite || '' === trim( (string) $data['title'] ) ) {
				$data['title'] = $title;
				$changed       = true;
			}
		}
		$description = get_post_meta( $post_id, $source['description'], true );
		if ( is_string( $description ) && '' !== trim( $description ) ) {
			$description = wp_strip_all_tags( $description );
			if ( $overwrite || '' === trim( (string) $data['description'] ) ) {
				$data['description'] = $description;
				$changed             = true;
			}
		}
		if ( ! $changed ) {
			return false;
		}
		$this->update_single_post_meta( $post_id, $this->field_name, $data );
		return true;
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
