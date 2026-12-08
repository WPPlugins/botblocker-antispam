<?php
/**
 * Navigation and deep links for the admin shell.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Navigation helper.
 */
final class BotBlocker_Nav {

	/**
	 * Menu slug.
	 *
	 * @return string
	 */
	public static function slug() {
		return 'botblocker-antispam';
	}

	/**
	 * Page slugs.
	 *
	 * @return array
	 */
	public static function pages() {
		return array(
			'dashboard' => self::slug(),
			'logs'      => self::slug() . '-logs',
			'settings'  => self::slug() . '-settings',
			'tools'     => self::slug() . '-tools',
			'about'     => self::slug() . '-about',
		);
	}

	/**
	 * URL to an admin page.
	 *
	 * @param string $page Page id.
	 * @param array  $args Extra query args.
	 * @param string $hash Optional fragment.
	 * @return string
	 */
	public static function page_url( $page, $args = array(), $hash = '' ) {
		$pages = self::pages();
		$slug  = isset( $pages[ $page ] ) ? $pages[ $page ] : $pages['dashboard'];
		$args  = array_merge( array( 'page' => $slug ), $args );
		$url   = add_query_arg( $args, admin_url( 'admin.php' ) );

		return '' !== $hash ? $url . '#' . rawurlencode( $hash ) : $url;
	}

	/**
	 * Groups used by the settings sidebar.
	 *
	 * @return array
	 */
	public static function groups() {
		return BotBlocker_Settings_Schema::groups();
	}

	/**
	 * Tabs: id to label/icon/simple.
	 *
	 * @return array
	 */
	public static function tabs() {
		$tabs = array();
		foreach ( self::groups() as $group ) {
			foreach ( $group['items'] as $tab ) {
				$tabs[ $tab['id'] ] = array(
					'id'     => $tab['id'],
					'label'  => $tab['label'],
					'icon'   => $tab['icon'],
					'simple' => ! empty( $tab['simple'] ),
					'group'  => $group['title'],
				);
			}
		}

		return $tabs;
	}

	/**
	 * Tabs visible in simple mode.
	 *
	 * @return array
	 */
	public static function simple_ids() {
		$ids = array();
		foreach ( self::tabs() as $id => $tab ) {
			if ( $tab['simple'] ) {
				$ids[] = $id;
			}
		}

		return $ids;
	}

	/**
	 * Setting key lookup: key => tab, label, page.
	 *
	 * @return array
	 */
	public static function setting_index() {
		$index = array();
		foreach ( BotBlocker_Settings_Schema::fields() as $key => $field ) {
			$index[ $key ] = array(
				'tab'   => $field['tab'],
				'label' => $field['label'],
				'page'  => 'settings',
			);
		}

		return $index;
	}

	/**
	 * Is a tab id valid?
	 *
	 * @param string $tab Tab id.
	 * @return bool
	 */
	public static function is_tab( $tab ) {
		$tabs = self::tabs();
		return isset( $tabs[ $tab ] );
	}

	/**
	 * Deep link to a setting.
	 *
	 * @param string $key   Setting key.
	 * @param bool   $focus Whether to highlight the field.
	 * @return string
	 */
	public static function url( $key, $focus = true ) {
		$index = self::setting_index();
		if ( ! isset( $index[ $key ] ) ) {
			return self::page_url( 'settings' );
		}

		$tab  = $index[ $key ]['tab'];
		$args = array( 'section' => $tab );
		if ( $focus ) {
			$args['focus'] = $key;
		}

		return self::page_url( 'settings', $args, $tab );
	}

	/**
	 * Deep link to a settings tab.
	 *
	 * @param string $tab Tab id.
	 * @return string
	 */
	public static function tab_url( $tab ) {
		return self::page_url( 'settings', array( 'section' => $tab ), self::is_tab( $tab ) ? $tab : '' );
	}

	/**
	 * URL to logs with filters.
	 *
	 * @param array $args Filters.
	 * @return string
	 */
	public static function logs_url( $args = array() ) {
		$args = array_filter(
			$args,
			static function ( $value ) {
				return '' !== $value && null !== $value;
			}
		);
		return self::page_url( 'logs', $args, 'log' );
	}
}
