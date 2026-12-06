<?php
/**
 * Plugin settings admin page.
 *
 * @package Nhrsmm\SmartMediaManager
 */

namespace Nhrsmm\SmartMediaManager\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the NHR Smart Media settings page under Settings.
 */
class Settings {

	/**
	 * Registers WordPress hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', [ $this, 'register_menu' ] );
	}

	/**
	 * Adds the settings page under the Settings menu, or the menu the shared filter names.
	 *
	 * @return void
	 */
	public function register_menu(): void {
		/**
		 * Filters the menu this screen sits under: '' keeps it under Settings, a
		 * parent menu's slug moves it there (one menu for several plugins).
		 *
		 * @param string $parent Parent menu slug, or ''.
		 */
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- shared by every NHR plugin, so it can't carry this one's prefix.
		$parent = (string) apply_filters( 'nhr_admin_parent_menu', '' );

		add_submenu_page(
			'' === $parent ? 'options-general.php' : $parent,
			__( 'NHR Smart Media', 'nhrrob-smart-media-manager' ),
			__( 'NHR Smart Media', 'nhrrob-smart-media-manager' ),
			'manage_options',
			'nhrsmm-settings',
			[ $this, 'render_page' ]
		);
	}

	/**
	 * Renders the React app mount point for the settings page.
	 *
	 * @return void
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'nhrrob-smart-media-manager' ) );
		}
		echo '<div class="wrap">'
			. '<h1 class="screen-reader-text">' . esc_html__( 'NHR Smart Media Settings', 'nhrrob-smart-media-manager' ) . '</h1>'
			. '<hr class="wp-header-end">'
			. '<div class="nhrsmm-settings" id="nhrsmm-settings-app"></div>'
			. '</div>';
	}
}
