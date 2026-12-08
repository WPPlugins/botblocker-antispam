<?php
/**
 * Cross-promo card for the BotBlocker Security plugin.
 *
 * Used below the settings navigation and in the dashboard rail.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the promo template.
 *
 * @package BotBlocker_AntiSpam
 */
function botblocker_render_promo() {

$antispam_promo_url  = 'https://wordpress.org/plugins/botblocker-security/';
$antispam_promo_logo = BOTBLOCKER_PLUGIN_URL . 'admin/img/bbcs-logo.webp';
?>
<div class="bbas-promo">
	<div class="bbas-promo-eyebrow"><?php esc_html_e( 'Also from BotBlocker', 'botblocker-antispam' ); ?></div>
	<a class="bbas-promo-logo" href="<?php echo esc_url( $antispam_promo_url ); ?>" target="_blank" rel="noopener noreferrer">
		<img src="<?php echo esc_url( $antispam_promo_logo ); ?>" width="360" height="100" alt="<?php esc_attr_e( 'BotBlocker Security', 'botblocker-antispam' ); ?>" loading="lazy" decoding="async" />
	</a>
	<p class="bbas-promo-text"><?php esc_html_e( 'Complete security platform for WordPress.', 'botblocker-antispam' ); ?></p>
	<a class="bbas-btn bbas-btn--pri bbas-btn--block bbas-promo-cta" href="<?php echo esc_url( $antispam_promo_url ); ?>" target="_blank" rel="noopener noreferrer">
		<?php BotBlocker_UI::render_icon( 'shieldCheck' ); ?>
		<span><?php esc_html_e( 'Get BotBlocker Security', 'botblocker-antispam' ); ?></span>
	</a>
	<div class="bbas-promo-meta"><?php esc_html_e( 'Free on WordPress.org', 'botblocker-antispam' ); ?></div>
</div>
<?php }
