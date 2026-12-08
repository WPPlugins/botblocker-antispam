<?php
/**
 * Shared plughead.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the header template.
 *
 * @package BotBlocker_AntiSpam
 */
function botblocker_render_header() {

$antispam_feed   = BotBlocker_Notifications::feed();
$antispam_unread = BotBlocker_Notifications::unread_count( $antispam_feed );
$antispam_items  = array_slice( $antispam_feed, 0, 4 );
?>
<header class="bbas-plughead">
	<div class="bbas-plughead-left">
		<a class="bbas-logo" href="<?php echo esc_url( BotBlocker_Nav::page_url( 'dashboard' ) ); ?>" aria-label="<?php echo esc_attr( BOTBLOCKER_PLUGIN_NAME ); ?>">
			<img class="bbas-logo-mark" src="<?php echo esc_url( BOTBLOCKER_PLUGIN_URL . 'admin/img/logo.png' ); ?>" width="32" height="32" alt="" aria-hidden="true" />
			<span class="bbas-logo-lock">
				<span class="bbas-logo-word"><?php echo esc_html( BOTBLOCKER_SHORT_NAME ); ?></span>
				<span class="bbas-logo-by"><?php esc_html_e( 'by BotBlocker', 'botblocker-antispam' ); ?></span>
			</span>
		</a>
		<span class="bbas-chip bbas-chip--kbd">v<?php echo esc_html( BOTBLOCKER_VERSION ); ?></span>
	</div>

	<button type="button" class="bbas-search" id="bbas-search" aria-label="<?php esc_attr_e( 'Open settings search', 'botblocker-antispam' ); ?>">
		<?php BotBlocker_UI::render_icon( 'search' ); ?>
		<span class="bbas-search-label"><?php esc_html_e( 'Find a setting or action…', 'botblocker-antispam' ); ?></span>
		<span class="bbas-chip bbas-chip--kbd">Ctrl K</span>
	</button>

	<div class="bbas-plughead-right">
		<?php if ( defined( 'BOTBLOCKER_URL_DOCS' ) && '' !== BOTBLOCKER_URL_DOCS ) : ?>
			<a class="bbas-btn bbas-btn--ghost bbas-btn--icon" href="<?php echo esc_url( BOTBLOCKER_URL_DOCS ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'Documentation', 'botblocker-antispam' ); ?>">
				<?php BotBlocker_UI::render_icon( 'book', 'bbas-ico--md' ); ?>
			</a>
		<?php endif; ?>

		<div class="bbas-drop" id="bbas-bell">
			<button class="bbas-btn bbas-btn--ghost bbas-btn--icon bbas-drop-trigger" aria-expanded="false" type="button" aria-label="<?php echo esc_attr( $antispam_unread > 0 ? sprintf( /* translators: %d: number of unread notifications */ __( 'Notifications, %d unread', 'botblocker-antispam' ), $antispam_unread ) : __( 'Notifications', 'botblocker-antispam' ) ); ?>">
				<?php BotBlocker_UI::render_icon( 'bell', 'bbas-ico--md' ); ?>
				<?php if ( $antispam_unread > 0 ) : ?>
					<span class="bbas-badge" data-bbas-unread-badge><?php echo esc_html( (string) $antispam_unread ); ?></span>
				<?php endif; ?>
			</button>
			<div class="bbas-drop-menu bbas-drop-menu--wide" role="menu" hidden>
				<div class="bbas-row bbas-row--between bbas-px-2 bbas-py-1h">
					<b class="bbas-fs-xs"><?php esc_html_e( 'Notifications', 'botblocker-antispam' ); ?></b>
					<button type="button" class="bbas-link bbas-fs-2xs" data-bbas-mark-read><?php esc_html_e( 'Mark all read', 'botblocker-antispam' ); ?></button>
				</div>
				<?php if ( empty( $antispam_items ) ) : ?>
					<div class="bbas-drop-item" role="menuitem">
						<div class="bbas-dim bbas-fs-xs"><?php esc_html_e( 'No notifications', 'botblocker-antispam' ); ?></div>
					</div>
				<?php else : ?>
					<?php foreach ( $antispam_items as $antispam_item ) : ?>
						<a class="bbas-drop-item" role="menuitem" href="<?php echo esc_url( $antispam_item['link'] ); ?>">
							<span class="bbas-notif-ico"><?php BotBlocker_UI::render_icon( BotBlocker_Notifications::icon_for_type( $antispam_item['type'] ), 'bbas-ico--md' ); ?></span>
							<div class="bbas-fill">
								<div class="bbas-fw-semibold bbas-fs-xs"><?php echo esc_html( $antispam_item['title'] ); ?></div>
								<div class="bbas-dim bbas-fs-2xs"><?php echo esc_html( $antispam_item['message'] ); ?></div>
							</div>
						</a>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</div>

		<a class="bbas-btn bbas-btn--ghost bbas-btn--icon" href="https://wordpress.org/support/plugin/botblocker-antispam/" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'Support', 'botblocker-antispam' ); ?>">
			<?php BotBlocker_UI::render_icon( 'headset', 'bbas-ico--md' ); ?>
		</a>

		<button type="button" class="bbas-btn bbas-btn--ghost bbas-btn--icon bbas-search-mob" id="bbas-search-mob" aria-label="<?php esc_attr_e( 'Search', 'botblocker-antispam' ); ?>">
			<?php BotBlocker_UI::render_icon( 'search', 'bbas-ico--md' ); ?>
		</button>
	</div>
</header>
<?php }
