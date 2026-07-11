<?php
/**
 * Checks class for the VerCheck API plugin.
 *
 * Provides methods for retrieving version and update status
 * for WordPress core, themes, and plugins.
 *
 * @package VerCheckAPI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data retrieval class.
 *
 * Encapsulates all logic for fetching version information
 * from the WordPress update API.
 */
class VERCHECK_API_Checks {

	/**
	 * Returns the current WordPress core version and update status.
	 *
	 * @return array{current_version: string, new_version: string|null, is_outdated: bool}
	 */
	public function get_core_status() {
		global $wp_version;
		$core_update = get_core_updates();

		return array(
			'current_version' => $wp_version,
			'new_version'     => isset( $core_update[0]->version ) ? $core_update[0]->version : null,
			'is_outdated'     => isset( $core_update[0] ) && version_compare( $wp_version, $core_update[0]->version, '<' ),
		);
	}

	/**
	 * Returns a list of active themes that have available updates.
	 *
	 * @return array<int, array{name: string, current_version: string, new_version: string}>
	 */
	public function get_outdated_themes() {
		$themes        = wp_get_themes();
		$theme_updates = get_site_transient( 'update_themes' );
		$outdated      = array();

		foreach ( $themes as $slug => $theme ) {
			if ( isset( $theme_updates->response[ $slug ] ) ) {
				$update     = $theme_updates->response[ $slug ];
				$outdated[] = array(
					'name'            => $theme->get( 'Name' ),
					'current_version' => $theme->get( 'Version' ),
					'new_version'     => $update['new_version'],
				);
			}
		}

		return $outdated;
	}

	/**
	 * Returns a list of active plugins that have available updates.
	 *
	 * @return array<int, array{name: string, current_version: string, new_version: string}>
	 */
	public function get_outdated_plugins() {
		$plugin_updates = get_site_transient( 'update_plugins' );
		$plugins        = get_plugins();
		$outdated       = array();

		foreach ( $plugins as $file => $plugin ) {
			if ( isset( $plugin_updates->response[ $file ] ) ) {
				$update     = $plugin_updates->response[ $file ];
				$outdated[] = array(
					'name'            => $plugin['Name'],
					'current_version' => $plugin['Version'],
					'new_version'     => $update->new_version,
				);
			}
		}

		return $outdated;
	}

	/**
	 * Returns all installed themes with their version and update status.
	 *
	 * @return array<int, array{name: string, slug: string, current_version: string, new_version: string|null, is_outdated: bool, is_active: bool}>
	 */
	public function get_all_themes() {
		$themes        = wp_get_themes();
		$theme_updates = get_site_transient( 'update_themes' );
		$active_theme  = get_stylesheet();
		$all           = array();

		foreach ( $themes as $slug => $theme ) {
			$has_update  = isset( $theme_updates->response[ $slug ] );
			$new_version = $has_update ? $theme_updates->response[ $slug ]['new_version'] : null;

			$all[] = array(
				'name'            => $theme->get( 'Name' ),
				'slug'            => $slug,
				'current_version' => $theme->get( 'Version' ),
				'new_version'     => $new_version,
				'is_outdated'     => $has_update,
				'is_active'       => ( $slug === $active_theme ),
			);
		}

		return $all;
	}

	/**
	 * Returns all installed plugins with their version and update status.
	 *
	 * @return array<int, array{name: string, slug: string, current_version: string, new_version: string|null, is_outdated: bool, is_active: bool}>
	 */
	public function get_all_plugins() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugins        = get_plugins();
		$plugin_updates = get_site_transient( 'update_plugins' );
		$active_plugins = get_option( 'active_plugins', array() );
		$all            = array();

		foreach ( $plugins as $file => $plugin ) {
			$has_update  = isset( $plugin_updates->response[ $file ] );
			$new_version = $has_update ? $plugin_updates->response[ $file ]->new_version : null;

			$all[] = array(
				'name'            => $plugin['Name'],
				'slug'            => $file,
				'current_version' => $plugin['Version'],
				'new_version'     => $new_version,
				'is_outdated'     => $has_update,
				'is_active'       => in_array( $file, $active_plugins, true ),
			);
		}

		return $all;
	}

	/**
	 * Returns the current server environment version info.
	 *
	 * @return array{php: string, mysql: string, WordPress: string, vercheck_api: string}
	 */
	public function get_environment_info() {
		global $wpdb;
		global $wp_version;

		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugin_data = get_plugin_data( VERCHECK_API_FILE );

		return array(
			'php'          => phpversion(),
			'mysql'        => $wpdb->db_version(),
			'wordpress'    => $wp_version,
			'vercheck_api' => $plugin_data['Version'],
		);
	}
}
