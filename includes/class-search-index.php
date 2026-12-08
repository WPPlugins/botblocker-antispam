<?php
/**
 * Flat search index for the command palette and settings sidebar.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Search index.
 */
final class BotBlocker_Search_Index {

	/**
	 * All palette items.
	 *
	 * @return array
	 */
	public static function items() {
		$items = array();

		$pages = array(
			'dashboard' => __( 'Dashboard', 'botblocker-antispam' ),
			'logs'      => __( 'Logs', 'botblocker-antispam' ),
			'settings'  => __( 'Protection Settings', 'botblocker-antispam' ),
			'tools'     => __( 'Tools', 'botblocker-antispam' ),
			'about'     => __( 'About', 'botblocker-antispam' ),
		);

		foreach ( $pages as $page => $label ) {
			$items[] = array(
				't' => $label,
				'g' => __( 'Pages', 'botblocker-antispam' ),
				'u' => BotBlocker_Nav::page_url( $page ),
				'i' => 'dashboard' === $page ? 'grid' : ( 'logs' === $page ? 'list' : ( 'settings' === $page ? 'sliders' : ( 'tools' === $page ? 'gear' : 'info' ) ) ),
				'k' => $page,
			);
		}

		foreach ( BotBlocker_Nav::groups() as $group ) {
			if ( ! BotBlocker_Settings_Schema::ai_ui_enabled() && 'ai' === $group['id'] ) {
				continue;
			}
			foreach ( $group['items'] as $tab ) {
				$items[] = array(
					't' => $tab['label'],
					'g' => __( 'Settings', 'botblocker-antispam' ) . ' · ' . $group['title'],
					'u' => BotBlocker_Nav::tab_url( $tab['id'] ),
					'i' => $tab['icon'],
					'k' => $tab['id'] . ' ' . $group['title'],
				);
			}
		}

		foreach ( BotBlocker_Settings_Schema::fields() as $key => $field ) {
			if ( 'secret' === $field['type'] ) {
				continue;
			}
			if ( ! BotBlocker_Settings_Schema::ai_ui_enabled() && BotBlocker_Settings_Schema::is_ai_key( $key ) ) {
				continue;
			}

			$tabs     = BotBlocker_Nav::tabs();
			$tab_data = isset( $tabs[ $field['tab'] ] ) ? $tabs[ $field['tab'] ] : array( 'label' => $field['tab'] );
			$items[]  = array(
				't' => $field['label'],
				'g' => __( 'Settings', 'botblocker-antispam' ) . ' · ' . $tab_data['label'],
				'u' => BotBlocker_Nav::url( $key ),
				'i' => 'sliders',
				'k' => $key . ' ' . wp_strip_all_tags( (string) $field['help'] ),
			);
		}

		$actions = array(
			array( 't' => __( 'Clear logs', 'botblocker-antispam' ), 'u' => BotBlocker_Nav::page_url( 'logs' ), 'i' => 'trash', 'k' => 'delete logs clear' ),
			array( 't' => __( 'Export logs as CSV', 'botblocker-antispam' ), 'u' => BotBlocker_Nav::page_url( 'logs' ), 'i' => 'download', 'k' => 'csv export download' ),
			array( 't' => __( 'Retrain classifier', 'botblocker-antispam' ), 'u' => BotBlocker_Nav::page_url( 'tools', array( 'section' => 'maintenance' ), 'maintenance' ), 'i' => 'refresh', 'k' => 'train model classifier' ),
			array( 't' => __( 'System diagnostics', 'botblocker-antispam' ), 'u' => BotBlocker_Nav::page_url( 'tools', array( 'section' => 'diagnostics' ), 'diagnostics' ), 'i' => 'gauge', 'k' => 'diagnostics system info' ),
		);

		foreach ( $actions as $action ) {
			$action['g'] = __( 'Actions', 'botblocker-antispam' );
			$items[]     = $action;
		}

		return $items;
	}

	/**
	 * Items matched by a query.
	 *
	 * @param string $query Query.
	 * @param int    $limit Limit.
	 * @return array
	 */
	public static function search( $query, $limit = 50 ) {
		$needle = strtolower( trim( (string) $query ) );
		$out    = array();

		foreach ( self::items() as $item ) {
			if ( '' === $needle || false !== strpos( strtolower( $item['t'] . ' ' . $item['g'] . ' ' . $item['k'] ), $needle ) ) {
				$out[] = $item;
			}
			if ( count( $out ) >= $limit ) {
				break;
			}
		}

		return $out;
	}
}
