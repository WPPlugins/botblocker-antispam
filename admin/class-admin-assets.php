<?php
/**
 * Per-page admin assets.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin assets.
 */
final class BotBlocker_Admin_Assets {

	/**
	 * Singleton.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Instance.
	 *
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Current plugin page id or empty string.
	 *
	 * @return string
	 */
	public static function current_page() {
		$page = BotBlocker_Request::admin_page();
		$map  = array_flip( BotBlocker_Nav::pages() );

		return isset( $map[ $page ] ) ? $map[ $page ] : '';
	}

	/**
	 * Whether this is a plugin screen.
	 *
	 * @param string $hook Admin hook.
	 * @return bool
	 */
	public static function is_plugin_screen( $hook ) {
		return '' !== self::current_page() || false !== strpos( (string) $hook, 'botblocker-antispam' );
	}

	/**
	 * Enqueue.
	 *
	 * @param string $hook Current hook.
	 */
	public function enqueue( $hook ) {
		if ( ! self::is_plugin_screen( $hook ) ) {
			return;
		}

		$page = self::current_page();
		$base = BOTBLOCKER_PLUGIN_URL;
		$dir  = BOTBLOCKER_PLUGIN_DIR;

		$assets = array(
			'tokens' => 'admin/css/bbas-tokens.css',
			'main'   => 'admin/css/bbas.css',
			'local'  => 'admin/css/bbas-local.css',
			'toast'  => 'admin/css/toastify/toastify.min.css',
			'admin'  => 'admin/js/bbas-admin.js',
			'charts' => 'admin/js/bbas-charts.js',
			'toastj' => 'admin/js/toastify/toastify.min.js',
			'chart'  => 'admin/js/chartjs/chart.umd.min.js',
		);

		$version = array();
		foreach ( $assets as $path ) {
			$version[] = file_exists( $dir . $path ) ? (string) filemtime( $dir . $path ) : '0';
		}
		$asset_version = BOTBLOCKER_VERSION . '.' . max( $version );

		wp_enqueue_style( 'bbas-tokens', $base . 'admin/css/bbas-tokens.css', array(), $asset_version );
		wp_enqueue_style( 'bbas-main', $base . 'admin/css/bbas.css', array( 'bbas-tokens' ), $asset_version );
		wp_enqueue_style( 'bbas-local', $base . 'admin/css/bbas-local.css', array( 'bbas-main' ), $asset_version );
		wp_enqueue_style( 'bbas-toastify', $base . 'admin/css/toastify/toastify.min.css', array(), $asset_version );

		wp_enqueue_script( 'bbas-toastify', $base . 'admin/js/toastify/toastify.min.js', array(), $asset_version, array( 'in_footer' => true, 'strategy' => 'defer' ) );

		if ( 'dashboard' === $page ) {
			wp_enqueue_script( 'bbas-chartjs', $base . 'admin/js/chartjs/chart.umd.min.js', array(), $asset_version, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		}

		wp_enqueue_script( 'bbas-admin', $base . 'admin/js/bbas-admin.js', array( 'bbas-toastify' ), $asset_version, array( 'in_footer' => true, 'strategy' => 'defer' ) );

		if ( 'dashboard' === $page ) {
			wp_enqueue_script( 'bbas-charts', $base . 'admin/js/bbas-charts.js', array( 'bbas-chartjs', 'bbas-admin' ), $asset_version, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		}

		$palette = array(
			'var(--bbas-blue)',
			'var(--bbas-green)',
			'var(--bbas-violet)',
			'var(--bbas-amber)',
			'var(--bbas-red)',
			'var(--bbas-tx3)',
			'var(--bbas-line2)',
			'var(--bbas-menu-hover)',
			'var(--bbas-amber-d)',
			'var(--bbas-wp-blue-d)',
		);

		wp_localize_script(
			'bbas-admin',
			'bbasData',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'bbas_admin' ),
				'page'        => $page,
				'settingsUrl' => BotBlocker_Nav::page_url( 'settings' ),
				'logsUrl'     => BotBlocker_Nav::page_url( 'logs' ),
				'toolsUrl'    => BotBlocker_Nav::page_url( 'tools' ),
				'searchIndex' => BotBlocker_Search_Index::items(),
				'chartPalette'=> $palette,
				'i18n'        => array(
					'confirm_title' => __( 'Please confirm', 'botblocker-antispam' ),
					'cancel'        => __( 'Cancel', 'botblocker-antispam' ),
					'confirm'       => __( 'Confirm', 'botblocker-antispam' ),
					'close'         => __( 'Close', 'botblocker-antispam' ),
					'copied'        => __( 'Copied to clipboard.', 'botblocker-antispam' ),
					'error'         => __( 'Request failed. Please try again.', 'botblocker-antispam' ),
					'enabled'       => __( 'Setting enabled.', 'botblocker-antispam' ),
					'disabled'      => __( 'Setting disabled.', 'botblocker-antispam' ),
					'saved'         => __( 'Settings saved.', 'botblocker-antispam' ),
					'discard'       => __( 'Discard unsaved changes?', 'botblocker-antispam' ),
					'no_results'    => __( 'Nothing found.', 'botblocker-antispam' ),
					'select_rows'   => __( 'Select at least one row.', 'botblocker-antispam' ),
					'bulk_confirm'  => __( 'Apply this action to the selected rows?', 'botblocker-antispam' ),
					'not_spam'      => __( 'Mark as legitimate and add the author email and IP to the allowlist?', 'botblocker-antispam' ),
					'delete_confirm'=> __( 'Delete the selected rows? This cannot be undone.', 'botblocker-antispam' ),
					'clear_confirm' => __( 'Delete logs? This cannot be undone.', 'botblocker-antispam' ),
					'checking'      => __( 'Checking…', 'botblocker-antispam' ),
					'clearing'      => __( 'Clearing…', 'botblocker-antispam' ),
					'training'      => __( 'Retraining…', 'botblocker-antispam' ),
					'marked_read'   => __( 'All notifications marked as read.', 'botblocker-antispam' ),
					'unread'        => /* translators: %d: number of unread notifications */ __( '%d unread', 'botblocker-antispam' ),
					'rows'          => __( 'rows', 'botblocker-antispam' ),
					'table_search'  => __( 'Search', 'botblocker-antispam' ),
					'not_available' => __( 'Not available', 'botblocker-antispam' ),
					'copied_report' => __( 'Diagnostics report copied.', 'botblocker-antispam' ),
					'spam'          => __( 'Spam', 'botblocker-antispam' ),
					'legitimate'    => __( 'Legitimate', 'botblocker-antispam' ),
					'total'         => __( 'Total', 'botblocker-antispam' ),
					'spam_events'   => __( 'Spam events', 'botblocker-antispam' ),
					'day'           => __( 'Day', 'botblocker-antispam' ),
					'method'        => __( 'Method', 'botblocker-antispam' ),
					'events'        => __( 'Events', 'botblocker-antispam' ),
					'form'          => __( 'Form', 'botblocker-antispam' ),
					'score_bucket'  => __( 'Score bucket', 'botblocker-antispam' ),
				),
			)
		);

		$toasts = BotBlocker_Notifications::collect_toasts();
		if ( $toasts ) {
			$js = '';
			foreach ( $toasts as $toast ) {
				$js .= 'window.bbasToast(' . wp_json_encode( $toast['type'] ) . ',' . wp_json_encode( $toast['message'] ) . ');';
			}
			wp_add_inline_script( 'bbas-admin', $js );
		}

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'bbas-admin', 'botblocker-antispam', BOTBLOCKER_PLUGIN_DIR . 'languages' );
		}
	}
}
