<?php
/**
 * Shared static modals.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="bbas-modal-overlay" id="bbas-modal-info" hidden>
	<div class="bbas-modal bbas-modal--sm" role="dialog" aria-modal="true" aria-labelledby="bbas-modal-info-title">
		<div class="bbas-modal-header">
			<h2 class="bbas-modal-title" id="bbas-modal-info-title"><?php esc_html_e( 'About this screen', 'botblocker-antispam' ); ?></h2>
			<button type="button" class="bbas-modal-close" data-bbas-close aria-label="<?php esc_attr_e( 'Close', 'botblocker-antispam' ); ?>"><?php BotBlocker_UI::render_icon( 'x' ); ?></button>
		</div>
		<div class="bbas-modal-body">
			<p><?php esc_html_e( 'This interface uses the BotBlocker admin design system. All data comes from the live plugin configuration and log table.', 'botblocker-antispam' ); ?></p>
		</div>
		<div class="bbas-modal-footer">
			<button type="button" class="bbas-btn bbas-btn--pri" data-bbas-close><?php esc_html_e( 'Close', 'botblocker-antispam' ); ?></button>
		</div>
	</div>
</div>
