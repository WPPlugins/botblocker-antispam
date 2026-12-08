<?php
/**
 * BotBlocker AntiSpam - Privacy integration.
 *
 * Registers WordPress personal-data exporters/erasers, policy text and
 * retention behaviour.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotBlocker_Privacy {

	private static $instance = null;
	private $logger;

	/**
	 * Singleton.
	 *
	 * @return BotBlocker_Privacy
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->logger = BotBlocker_Logger::instance();

		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_eraser' ) );
		add_action( 'admin_init', array( $this, 'add_policy_content' ) );
	}

	/**
	 * Register the exporter.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public function register_exporter( $exporters ) {
		$exporters['botblocker-antispam'] = array(
			'exporter_friendly_name' => __( 'BotBlocker AntiSpam logs', 'botblocker-antispam' ),
			'callback'               => array( $this, 'export_personal_data' ),
		);
		return $exporters;
	}

	/**
	 * Register the eraser.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public function register_eraser( $erasers ) {
		$erasers['botblocker-antispam'] = array(
			'eraser_friendly_name' => __( 'BotBlocker AntiSpam logs', 'botblocker-antispam' ),
			'callback'             => array( $this, 'erase_personal_data' ),
		);
		return $erasers;
	}

	/**
	 * Export logs for an email address.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page.
	 * @return array
	 */
	public function export_personal_data( $email, $page = 1 ) {
		$rows = $this->logger->get_rows_by_email( $email, $page );

		$data = array();
		foreach ( (array) $rows as $row ) {
			$data[] = array(
				'group_id'    => 'botblocker-antispam',
				'group_label' => __( 'BotBlocker AntiSpam', 'botblocker-antispam' ),
				'item_id'     => 'log-' . $row->id,
				'data'        => array(
					array( 'name' => __( 'Date', 'botblocker-antispam' ), 'value' => $row->created_at ),
					array( 'name' => __( 'Form', 'botblocker-antispam' ), 'value' => $row->form_type ),
					array( 'name' => __( 'Status', 'botblocker-antispam' ), 'value' => $row->is_spam ? __( 'Spam', 'botblocker-antispam' ) : __( 'Legitimate', 'botblocker-antispam' ) ),
					array( 'name' => __( 'Score', 'botblocker-antispam' ), 'value' => (string) $row->spam_score ),
					array( 'name' => __( 'IP address', 'botblocker-antispam' ), 'value' => $row->ip_address ),
					array( 'name' => __( 'Content', 'botblocker-antispam' ), 'value' => $row->content ),
				),
			);
		}

		return array(
			'data' => $data,
			'done' => count( $data ) < 100,
		);
	}

	/**
	 * Erase logs for an email address.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page.
	 * @return array
	 */
	public function erase_personal_data( $email, $page = 1 ) {
		$count = $this->logger->anonymize_by_email( $email );

		if ( 0 === $count ) {
			return array(
				'items_removed'  => false,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			);
		}

		return array(
			'items_removed'  => true,
			'items_retained' => false,
			'messages'       => array( __( 'BotBlocker log entries were anonymised.', 'botblocker-antispam' ) ),
			// Processed rows no longer match the email, so the next page
			// continues with the same LIMIT until nothing is left.
			'done'           => $count < 100,
		);
	}

	/**
	 * Add privacy policy suggestions.
	 */
	public function add_policy_content() {
		$content = '<p>' . esc_html__( 'BotBlocker AntiSpam stores the content, name, email address, IP address and user agent of form submissions in order to detect spam. Log entries are removed automatically after the configured retention period. Administrators can anonymise IP addresses and disable content logging in the BotBlocker settings.', 'botblocker-antispam' ) . '</p>';

		wp_add_privacy_policy_content( 'BotBlocker AntiSpam', $content );
	}
}
