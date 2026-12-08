<?php
/**
 * Settings view model.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings data.
 */
final class BotBlocker_Settings_Data {

	/**
	 * Build settings data.
	 *
	 * @return array
	 */
	public static function build() {
		$settings = BotBlocker_Settings::instance()->get_all();
		$simple   = BotBlocker_Nav::simple_ids();

		$query = BotBlocker_Request::settings_view();
		$section = $query['section'];
		$focus   = $query['focus'];

		$groups = BotBlocker_Nav::groups();
		if ( ! BotBlocker_Settings_Schema::ai_ui_enabled() ) {
			$groups = array_values(
				array_filter(
					$groups,
					static function ( $group ) {
						return 'ai' !== $group['id'];
					}
				)
			);
			$focus = $focus && ! BotBlocker_Settings_Schema::is_ai_key( $focus ) ? $focus : '';
		}

		$visible_tabs = array();
		foreach ( $groups as $group ) {
			foreach ( $group['items'] as $tab ) {
				$visible_tabs[ $tab['id'] ] = $tab;
			}
		}

		if ( ! isset( $visible_tabs[ $section ] ) ) {
			$section = ! empty( $simple ) && isset( $visible_tabs[ $simple[0] ] ) ? $simple[0] : (string) key( $visible_tabs );
		}

		foreach ( $groups as &$group ) {
			foreach ( $group['items'] as &$tab ) {
				$tab['active'] = ( $tab['id'] === $section );
			}
			unset( $tab );
		}
		unset( $group );

		return array(
			'settings'   => $settings,
			'groups'     => $groups,
			'tabs'       => $visible_tabs,
			'simple'     => $simple,
			'active'     => $section,
			'focus'      => $focus,
			'active_tab' => isset( $visible_tabs[ $section ] ) ? $visible_tabs[ $section ] : null,
			'wp_debug'   => defined( 'WP_DEBUG' ) && WP_DEBUG,
		);
	}
}
