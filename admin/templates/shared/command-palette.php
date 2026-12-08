<?php
/**
 * Command palette.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div id="bbas-palette" class="bbas-pal-overlay" hidden>
	<div class="bbas-card bbas-pal" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Settings search', 'botblocker-antispam' ); ?>">
		<div class="bbas-pal-top">
			<?php BotBlocker_UI::render_icon( 'search' ); ?>
			<input id="bbas-pal-input" class="bbas-pal-input" placeholder="<?php esc_attr_e( 'Find a setting or action…', 'botblocker-antispam' ); ?>" autocomplete="off" aria-label="<?php esc_attr_e( 'Search settings and actions', 'botblocker-antispam' ); ?>" role="combobox" aria-expanded="true" aria-controls="bbas-pal-list" aria-autocomplete="list" />
			<button type="button" id="bbas-pal-close" class="bbas-pal-close" aria-label="<?php esc_attr_e( 'Close', 'botblocker-antispam' ); ?>"><?php BotBlocker_UI::render_icon( 'x' ); ?></button>
		</div>
		<div class="bbas-pal-list" id="bbas-pal-list" role="listbox"></div>
		<div class="bbas-pal-foot">
			<span><b class="bbas-mono">&uarr;&darr;</b> <?php esc_html_e( 'navigate', 'botblocker-antispam' ); ?></span>
			<span><b class="bbas-mono">&crarr;</b> <?php esc_html_e( 'open', 'botblocker-antispam' ); ?></span>
			<span><b class="bbas-mono">esc</b> <?php esc_html_e( 'close', 'botblocker-antispam' ); ?></span>
		</div>
	</div>
</div>
