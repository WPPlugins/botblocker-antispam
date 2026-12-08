<?php
/**
 * Dashboard rail.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the sidebar template.
 *
 * @package BotBlocker_AntiSpam
 */
function botblocker_render_sidebar() {

$antispam_settings = BotBlocker_Settings::instance();
$antispam_feed     = BotBlocker_Notifications::feed();
$antispam_unread   = BotBlocker_Notifications::unread_count( $antispam_feed );
$antispam_total    = count( $antispam_feed );
$antispam_enabled  = (bool) $antispam_settings->get( 'enabled' );
$antispam_health   = BotBlocker_Health::summary();
$antispam_stats    = BotBlocker_Logger::instance()->get_stats( 30 );
?>
<aside class="bbas-rail">

	<?php if ( $antispam_total > 0 ) : ?>
	<div class="bbas-card bbas-notif" id="bbas-notif">
		<div class="bbas-row bbas-row--between bbas-notif-head">
			<span class="bbas-row bbas-g-1h bbas-rail-title">
				<?php BotBlocker_UI::render_icon( 'bell', 'bbas-ico--md bbas-notif-bell' ); ?>
				<?php esc_html_e( 'Notifications', 'botblocker-antispam' ); ?>
			</span>
			<span class="bbas-notif-count"><?php echo esc_html( (string) $antispam_total ); ?></span>
		</div>
		<div class="bbas-notif-list">
			<?php foreach ( $antispam_feed as $antispam_index => $antispam_item ) : ?>
				<div class="bbas-notif-row<?php echo $antispam_index >= 3 ? ' bbas-notif-row--extra' : ''; ?>"<?php echo $antispam_index >= 3 ? ' hidden' : ''; ?>>
					<span class="bbas-notif-ico"><?php BotBlocker_UI::render_icon( BotBlocker_Notifications::icon_for_type( $antispam_item['type'] ), 'bbas-ico--md' ); ?></span>
					<span class="bbas-notif-body">
						<span class="bbas-notif-line"><b class="bbas-fs-xs bbas-notif-title"><?php echo esc_html( $antispam_item['title'] ); ?></b></span>
						<span class="bbas-dim bbas-fs-2xs bbas-notif-msg"><?php echo esc_html( $antispam_item['message'] ); ?></span>
					</span>
					<a class="bbas-notif-link bbas-fs-2xs" href="<?php echo esc_url( $antispam_item['link'] ); ?>"><?php echo esc_html( $antispam_item['link_text'] ); ?> <?php BotBlocker_UI::render_icon( 'arrowR', 'bbas-ico--xs' ); ?></a>
				</div>
			<?php endforeach; ?>
		</div>
		<?php if ( $antispam_total > 3 ) : ?>
			<button type="button" class="bbas-btn bbas-btn--ghost bbas-notif-toggle" id="bbas-notif-toggle" aria-expanded="false"
				data-more="<?php echo esc_attr( sprintf( /* translators: %d: number of notifications */ __( 'Show all (%d)', 'botblocker-antispam' ), $antispam_total ) ); ?>"
				data-less="<?php esc_attr_e( 'Show less', 'botblocker-antispam' ); ?>"><?php echo esc_html( sprintf( /* translators: %d: number of notifications */ __( 'Show all (%d)', 'botblocker-antispam' ), $antispam_total ) ); ?></button>
		<?php endif; ?>
		<div class="bbas-row bbas-row--between bbas-mt-2h">
			<span class="bbas-dim bbas-fs-2xs" data-bbas-unread-label data-count="<?php echo esc_attr( (string) $antispam_unread ); ?>"><?php echo esc_html( sprintf( /* translators: %d: number of unread notifications */ __( '%d unread', 'botblocker-antispam' ), $antispam_unread ) ); ?></span>
			<button type="button" class="bbas-link bbas-fs-2xs" data-bbas-mark-read><?php esc_html_e( 'Mark all read', 'botblocker-antispam' ); ?></button>
		</div>
	</div>
	<?php endif; ?>

	<div class="bbas-card bbas-rail-card">
		<div class="bbas-row bbas-row--between bbas-mb-3h">
			<span class="bbas-rail-title"><?php esc_html_e( 'Protection status', 'botblocker-antispam' ); ?></span>
			<a class="bbas-dim" href="<?php echo esc_url( BotBlocker_Nav::tab_url( 'layers' ) ); ?>" aria-label="<?php esc_attr_e( 'Protection settings', 'botblocker-antispam' ); ?>">
				<?php BotBlocker_UI::render_icon( 'gear' ); ?>
			</a>
		</div>

		<div class="bbas-row bbas-g-2h bbas-mb-2h">
			<span class="<?php echo $antispam_enabled ? 'bbas-tx-green' : 'bbas-tx-amber'; ?>" data-bbas-state-icon>
				<?php BotBlocker_UI::render_icon( $antispam_enabled ? 'shieldCheck' : 'shield', 'bbas-ico--lg' ); ?>
			</span>
			<span class="bbas-fw-bold bbas-fs-md" data-bbas-state-short><?php echo esc_html( $antispam_enabled ? __( 'Protection active', 'botblocker-antispam' ) : __( 'Protection paused', 'botblocker-antispam' ) ); ?></span>
		</div>

		<div class="bbas-col">
			<?php BotBlocker_UI::render_toggle_row( 'enabled', $antispam_enabled, __( 'Master switch', 'botblocker-antispam' ), __( 'Stops all analysis and logging when disabled.', 'botblocker-antispam' ) ); ?>
			<?php BotBlocker_UI::render_toggle_row( 'honeypot_enabled', (bool) $antispam_settings->get( 'honeypot_enabled' ), __( 'Honeypot', 'botblocker-antispam' ), __( 'Hidden field trap for bots.', 'botblocker-antispam' ) ); ?>
			<?php BotBlocker_UI::render_toggle_row( 'heuristic_enabled', (bool) $antispam_settings->get( 'heuristic_enabled' ), __( 'Heuristics', 'botblocker-antispam' ), __( 'Content and link scoring.', 'botblocker-antispam' ) ); ?>
			<?php BotBlocker_UI::render_toggle_row( 'rate_limit_enabled', (bool) $antispam_settings->get( 'rate_limit_enabled' ), __( 'Rate limiting', 'botblocker-antispam' ), __( 'Limits repeated submissions.', 'botblocker-antispam' ) ); ?>
		</div>

		<div class="bbas-divider bbas-col bbas-g-1">
			<div class="bbas-kv"><span class="bbas-muted"><?php esc_html_e( 'Blocked (30d)', 'botblocker-antispam' ); ?></span><b class="bbas-mono"><?php echo esc_html( number_format_i18n( (int) $antispam_stats['spam_count'] ) ); ?></b></div>
			<div class="bbas-kv"><span class="bbas-muted"><?php esc_html_e( 'Held now', 'botblocker-antispam' ); ?></span><b class="bbas-mono"><?php echo esc_html( number_format_i18n( BotBlocker_Logger::instance()->count_held() ) ); ?></b></div>
			<div class="bbas-kv"><span class="bbas-muted"><?php esc_html_e( 'Health score', 'botblocker-antispam' ); ?></span><b class="bbas-mono"><?php echo esc_html( (string) $antispam_health['score'] ); ?>%</b></div>
		</div>
	</div>

	<?php if ( defined( 'BOTBLOCKER_PROMO_ENABLED' ) && BOTBLOCKER_PROMO_ENABLED ) : ?>
		<?php
		include_once BOTBLOCKER_PLUGIN_DIR . 'admin/templates/shared/promo.php';
		botblocker_render_promo();
		?>
	<?php endif; ?>

	<div class="bbas-card bbas-rail-card">
		<div class="bbas-rail-title bbas-mb-2h"><?php esc_html_e( 'Need help?', 'botblocker-antispam' ); ?></div>
		<p class="bbas-dim bbas-fs-xs bbas-mb-3"><?php esc_html_e( 'Read the guides or open a support topic. There is no fake rating or install count here.', 'botblocker-antispam' ); ?></p>
		<?php if ( defined( 'BOTBLOCKER_URL_DOCS' ) && '' !== BOTBLOCKER_URL_DOCS ) : ?>
			<a class="bbas-btn bbas-btn--surface bbas-btn--block bbas-mb-2" href="<?php echo esc_url( BOTBLOCKER_URL_DOCS ); ?>" target="_blank" rel="noopener noreferrer"><?php BotBlocker_UI::render_icon( 'book' ); ?><span><?php esc_html_e( 'Documentation', 'botblocker-antispam' ); ?></span></a>
		<?php endif; ?>
		<a class="bbas-btn bbas-btn--ghost bbas-btn--block" href="https://wordpress.org/support/plugin/botblocker-antispam/" target="_blank" rel="noopener noreferrer"><?php BotBlocker_UI::render_icon( 'headset' ); ?><span><?php esc_html_e( 'Support forum', 'botblocker-antispam' ); ?></span></a>
	</div>

	<div class="bbas-card bbas-rail-card">
		<div class="bbas-rail-title bbas-mb-2h"><?php esc_html_e( 'Environment', 'botblocker-antispam' ); ?></div>
		<div class="bbas-col bbas-g-1">
			<div class="bbas-kv"><span class="bbas-muted"><?php esc_html_e( 'PHP', 'botblocker-antispam' ); ?></span><b class="bbas-mono"><?php echo esc_html( PHP_VERSION ); ?></b></div>
			<div class="bbas-kv"><span class="bbas-muted"><?php esc_html_e( 'WordPress', 'botblocker-antispam' ); ?></span><b class="bbas-mono"><?php echo esc_html( get_bloginfo( 'version' ) ); ?></b></div>
			<div class="bbas-kv"><span class="bbas-muted"><?php esc_html_e( 'Log table', 'botblocker-antispam' ); ?></span><b><?php echo BotBlocker_Logger::instance()->table_exists() ? esc_html__( 'Ready', 'botblocker-antispam' ) : esc_html__( 'Missing', 'botblocker-antispam' ); ?></b></div>
		</div>
	</div>

</aside>
<?php }
