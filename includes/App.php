<?php
/**
 * Application bootstrap — wires all plugin subsystems.
 *
 * @package Nhrsmm\SmartMediaManager
 */

namespace Nhrsmm\SmartMediaManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the taxonomy, enqueue hooks, admin pages, REST routes and attachment callbacks.
 */
class App {

	/**
	 * Initialises the plugin on the current request.
	 *
	 * @return void
	 */
	public static function init() {
		$self = new self();
		$self->register_taxonomy();
		$self->boot();
	}

	/**
	 * Schedules taxonomy registration on the init hook.
	 *
	 * @return void
	 */
	private function register_taxonomy() {
		add_action( 'init', [ $this, 'register_media_folder_taxonomy' ] );
	}

	/**
	 * Instantiates and wires all plugin subsystems.
	 *
	 * @return void
	 */
	private function boot() {
		( new Assets() )->register_hooks();
		( new Admin\MediaPage() )->register_hooks();
		( new Admin\Settings() )->register_hooks();
		( new Admin\NativeLibrary() )->register_hooks();
		( new Block() )->register_hooks();
		( new Abilities() )->register_hooks();

		add_filter( 'plugin_action_links_' . plugin_basename( NHRSMM_FILE ), [ $this, 'action_links' ] );
		add_action( 'rest_api_init', [ $this, 'register_rest_routes' ] );
		add_action( 'add_attachment', [ $this, 'on_attachment_add' ] );
		add_action( 'delete_attachment', [ $this, 'on_attachment_delete' ] );
		add_action( 'nhrsmm_auto_alt', [ $this, 'run_auto_alt' ] );

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'nhrsmm', Cli::class );
		}
	}

	/**
	 * Adds Settings and Smart Library links to the plugins list.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function action_links( array $links ): array {
		// The settings screen's address under whichever menu it was registered in, so that menu item is highlighted.
		$settings     = menu_page_url( 'nhrsmm-settings', false );
		$plugin_links = [
			'<a href="' . esc_url( '' !== $settings ? $settings : admin_url( 'admin.php?page=nhrsmm-settings' ) ) . '">' . esc_html__( 'Settings', 'nhrrob-smart-media-manager' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'upload.php?page=nhrsmm-media-library' ) ) . '">' . esc_html__( 'Smart Library', 'nhrrob-smart-media-manager' ) . '</a>',
		];
		return array_merge( $links, $plugin_links );
	}

	/**
	 * Registers the nhrsmm_media_folder hierarchical taxonomy on attachments.
	 *
	 * @return void
	 */
	public function register_media_folder_taxonomy() {
		register_taxonomy(
			'nhrsmm_media_folder',
			'attachment',
			[
				'labels'                => [
					'name'          => __( 'Media Folders', 'nhrrob-smart-media-manager' ),
					'singular_name' => __( 'Media Folder', 'nhrrob-smart-media-manager' ),
				],
				'public'                => false,
				'show_ui'               => false,
				'show_in_rest'          => false,
				'hierarchical'          => true,
				'rewrite'               => false,
				'query_var'             => false,
				'update_count_callback' => '_update_generic_term_count',
			]
		);
	}

	/**
	 * Registers all REST API routes.
	 *
	 * @return void
	 */
	public function register_rest_routes() {
		( new Api\RestFolders() )->register_routes();
		( new Api\RestMedia() )->register_routes();
		( new Api\RestAi() )->register_routes();
		( new Api\RestSettings() )->register_routes();
	}

	/**
	 * Puts a newly added attachment into the folder chosen in the uploader (or the default
	 * upload folder) and queues AI alt text when that setting is on.
	 *
	 * @param int $attachment_id Attachment post ID.
	 * @return void
	 */
	public function on_attachment_add( $attachment_id ) {
		$settings = Core\Options::get();

		// Sent by this plugin's uploaders through async-upload.php, which verifies the media-form nonce.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$folder = isset( $_REQUEST['nhrsmm_folder'] ) ? absint( wp_unslash( $_REQUEST['nhrsmm_folder'] ) ) : 0;
		if ( ! $folder ) {
			$folder = absint( $settings['default_upload_folder'] );
		}
		if ( $folder && term_exists( $folder, 'nhrsmm_media_folder' ) ) {
			wp_set_object_terms( $attachment_id, $folder, 'nhrsmm_media_folder' );
		}

		if ( ! empty( $settings['auto_alt'] ) && wp_attachment_is_image( $attachment_id ) && Core\Ai::is_available() ) {
			wp_schedule_single_event( time() + 10, 'nhrsmm_auto_alt', [ (int) $attachment_id ] );
		}
	}

	/**
	 * Cron callback for automatic alt text on upload.
	 *
	 * @param int $attachment_id Attachment post ID.
	 * @return void
	 */
	public function run_auto_alt( $attachment_id ) {
		( new Core\Ai() )->auto_alt( $attachment_id );
	}

	/**
	 * Removes folder taxonomy relationships when an attachment is deleted.
	 *
	 * @param int $attachment_id Attachment post ID.
	 * @return void
	 */
	public function on_attachment_delete( $attachment_id ) {
		wp_delete_object_term_relationships( $attachment_id, 'nhrsmm_media_folder' );
	}
}
