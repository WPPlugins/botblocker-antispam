<?php
/**
 * Settings page.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the settings template.
 *
 * @param array $data View model.
 *
 * @package BotBlocker_AntiSpam
 */
function botblocker_render_settings( $data ) {

$antispam_active    = ! empty( $data['active'] ) ? $data['active'] : 'layers';
$antispam_simple    = in_array( $antispam_active, $data['simple'], true );
$antispam_nav_class = 'bbas-snav' . ( $antispam_simple ? ' is-simple-mode' : '' );
?>
<div class="bbas-pagehead">
	<?php
	BotBlocker_UI::render_pagehead_title(
		array(
			'title' => __( 'Protection Settings', 'botblocker-antispam' ),
			'sub'   => __( 'What Antispam analyzes and how it reacts', 'botblocker-antispam' ),
			'doc'   => 'settings',
		)
	);
	?>
	<div class="bbas-pagehead-actions">
		<?php BotBlocker_UI::render_button_link( BotBlocker_Nav::tab_url( $antispam_active ), __( 'Reset', 'botblocker-antispam' ), 'refresh', '', false, array( 'data-bbas-reset' => null ) ); ?>
		<button type="submit" class="bbas-btn bbas-btn--pri" form="bbas-settings-form"><?php BotBlocker_UI::render_icon( 'check' ); ?><span><?php esc_html_e( 'Save changes', 'botblocker-antispam' ); ?></span></button>
	</div>
</div>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="bbas-settings-form" data-bbas-settings-form>
	<input type="hidden" name="action" value="bbas_save_settings" />
	<input type="hidden" name="bbas_active_tab" value="<?php echo esc_attr( $antispam_active ); ?>" data-bbas-active-tab />
	<input type="hidden" name="bbas_focus" value="<?php echo esc_attr( $data['focus'] ); ?>" data-bbas-focus />
	<?php wp_nonce_field( 'bbas_save_settings', 'bbas_settings_nonce' ); ?>

	<?php /* translators: %s: active settings tab */ $antispam_toggle_format = __( 'Toggle navigation: %s', 'botblocker-antispam' ); ?>
	<div class="bbas-settings-layout">
		<div class="bbas-settings-side<?php echo ( defined( 'BOTBLOCKER_PROMO_ENABLED' ) && BOTBLOCKER_PROMO_ENABLED ) ? ' bbas-settings-side--promo' : ''; ?>">
		<nav id="bbas-snav" class="<?php echo esc_attr( $antispam_nav_class ); ?>" aria-label="<?php esc_attr_e( 'Settings sections', 'botblocker-antispam' ); ?>" data-active="<?php echo esc_attr( $antispam_active ); ?>">
			<button type="button" class="bbas-snav-toggle" aria-expanded="false" aria-controls="bbas-snav-search bbas-snav-groups" data-label-format="<?php echo esc_attr( $antispam_toggle_format ); ?>" aria-label="<?php echo esc_attr( sprintf( $antispam_toggle_format, isset( $data['active_tab']['label'] ) ? $data['active_tab']['label'] : __( 'Settings', 'botblocker-antispam' ) ) ); ?>">
				<?php BotBlocker_UI::render_icon( 'gear' ); ?>
				<span class="bbas-snav-toggle-label"><?php echo esc_html( isset( $data['active_tab']['label'] ) ? $data['active_tab']['label'] : __( 'Settings', 'botblocker-antispam' ) ); ?></span>
				<?php BotBlocker_UI::render_icon( 'chevron', 'bbas-ico--sm bbas-snav-toggle-chevron' ); ?>
			</button>
			<div class="bbas-snav-header">
				<div class="bbas-snav-search" id="bbas-snav-search">
					<div class="bbas-snav-search-field">
						<?php BotBlocker_UI::render_icon( 'search', 'bbas-ico--sm bbas-snav-search-icon' ); ?>
						<input type="text" class="bbas-snav-search-input" placeholder="<?php esc_attr_e( 'Find setting…', 'botblocker-antispam' ); ?>" aria-label="<?php esc_attr_e( 'Find setting', 'botblocker-antispam' ); ?>" autocomplete="off" />
						<button type="button" class="bbas-snav-search-clear" title="<?php esc_attr_e( 'Clear search', 'botblocker-antispam' ); ?>" aria-label="<?php esc_attr_e( 'Clear search', 'botblocker-antispam' ); ?>"><?php BotBlocker_UI::render_icon( 'x', 'bbas-ico--xs' ); ?></button>
					</div>
					<p class="bbas-snav-empty" role="status" data-empty="<?php esc_attr_e( 'No settings match your search.', 'botblocker-antispam' ); ?>" data-empty-advanced="<?php esc_attr_e( 'No match in simple mode. Turn on advanced settings to see more.', 'botblocker-antispam' ); ?>"></p>
				</div>
				<div class="bbas-snav-mode">
					<label class="bbas-snav-mode-toggle">
						<span class="bbas-snav-mode-label"><?php esc_html_e( 'Show advanced settings', 'botblocker-antispam' ); ?></span>
						<input type="checkbox" class="bbas-snav-mode-checkbox" data-bbas-simple-toggle <?php checked( ! $antispam_simple ); ?> />
						<span class="bbas-snav-mode-slider" aria-hidden="true"></span>
					</label>
				</div>
			</div>
			<div class="bbas-snav-groups" id="bbas-snav-groups" role="tablist" aria-orientation="vertical">
				<?php foreach ( $data['groups'] as $antispam_group ) : ?>
					<div class="bbas-snav-group" role="presentation">
						<div class="bbas-snav-group-head" role="presentation">
							<?php BotBlocker_UI::render_icon( $antispam_group['icon'] ); ?>
							<span><?php echo esc_html( $antispam_group['title'] ); ?></span>
						</div>
						<?php foreach ( $antispam_group['items'] as $antispam_tab ) : ?>
							<?php
							$antispam_tab_fields = array();
							foreach ( $antispam_tab['sections'] as $antispam_section ) {
								foreach ( $antispam_section['fields'] as $antispam_field ) {
									$antispam_tab_fields[] = $antispam_field;
								}
							}
							?>
							<button type="button" class="bbas-snav-item<?php echo $antispam_tab['active'] ? ' is-active' : ''; ?><?php echo empty( $antispam_tab['simple'] ) ? ' is-advanced' : ''; ?>"
								data-snav-tab="<?php echo esc_attr( $antispam_tab['id'] ); ?>"
								data-simple="<?php echo empty( $antispam_tab['simple'] ) ? '0' : '1'; ?>"
								data-snav-label="<?php echo esc_attr( $antispam_tab['label'] ); ?>"
								role="tab"
								id="bbas-tab-<?php echo esc_attr( $antispam_tab['id'] ); ?>"
								aria-controls="<?php echo esc_attr( $antispam_tab['id'] ); ?>"
								aria-selected="<?php echo $antispam_tab['active'] ? 'true' : 'false'; ?>"
								aria-current="<?php echo $antispam_tab['active'] ? 'true' : 'false'; ?>">
								<?php BotBlocker_UI::render_icon( $antispam_tab['icon'] ); ?>
								<span class="bbas-snav-label"><?php echo esc_html( $antispam_tab['label'] ); ?></span>
							</button>
							<div class="bbas-snav-subitems" role="presentation">
								<?php foreach ( $antispam_tab_fields as $antispam_field ) : ?>
									<button type="button" class="bbas-snav-subitem" data-snav-subitem="<?php echo esc_attr( $antispam_field['key'] ); ?>" data-snav-key="<?php echo esc_attr( $antispam_field['key'] ); ?>" data-snav-tab="<?php echo esc_attr( $antispam_tab['id'] ); ?>" role="tab" aria-selected="false" aria-controls="<?php echo esc_attr( $antispam_tab['id'] ); ?>">
										<?php echo esc_html( $antispam_field['label'] ); ?>
									</button>
								<?php endforeach; ?>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="bbas-snav-foot bbas-dim bbas-fs-2xs">
				<span class="bbas-snav-foot-label">
					<?php BotBlocker_UI::render_icon( 'search', 'bbas-ico--xs' ); ?>
					<?php esc_html_e( 'Quick search', 'botblocker-antispam' ); ?>
				</span>
				<span class="bbas-chip bbas-chip--kbd">Ctrl K</span>
			</div>
		</nav>
		<?php if ( defined( 'BOTBLOCKER_PROMO_ENABLED' ) && BOTBLOCKER_PROMO_ENABLED ) : ?>
			<div class="bbas-settings-promo">
				<?php
				include_once BOTBLOCKER_PLUGIN_DIR . 'admin/templates/shared/promo.php';
				botblocker_render_promo();
				?>
			</div>
		<?php endif; ?>
		</div>

		<div class="bbas-settings-content">
			<?php if ( BotBlocker_Request::settings_saved() ) : ?>
				<?php BotBlocker_UI::render_alert( __( 'Settings saved.', 'botblocker-antispam' ), 'success' ); ?>
			<?php endif; ?>

			<div class="bbas-card bbas-card-pad bbas-settings-panel bbas-mb-5h">
			<?php foreach ( $data['groups'] as $antispam_group ) : ?>
				<?php foreach ( $antispam_group['items'] as $antispam_tab ) : ?>
					<?php
					$antispam_is_active = ( $antispam_tab['id'] === $antispam_active );
					$antispam_info      = $antispam_tab['info'];
					$antispam_info['title'] = $antispam_tab['label'];
					?>
					<div class="bbas-tabpanel bbas-protect-layout" role="tabpanel" id="<?php echo esc_attr( $antispam_tab['id'] ); ?>" aria-labelledby="bbas-tab-<?php echo esc_attr( $antispam_tab['id'] ); ?>" tabindex="0" data-tabpanel="<?php echo esc_attr( $antispam_tab['id'] ); ?>"<?php echo $antispam_is_active ? '' : ' hidden'; ?>>
						<?php BotBlocker_UI::render_info_column( $antispam_info ); ?>
						<div>
							<?php foreach ( $antispam_tab['sections'] as $antispam_section ) : ?>
								<?php $antispam_dev_hidden = 'ai-connection' === $antispam_tab['id'] && 'Development' === $antispam_section['title'] && ! $data['wp_debug']; ?>
								<section class="bbas-setgroup">
									<h2 class="bbas-setgroup-head"><?php echo esc_html( $antispam_dev_hidden ? __( 'Development', 'botblocker-antispam' ) : $antispam_section['title'] ); ?></h2>
									<?php if ( $antispam_dev_hidden ) : ?>
										<?php BotBlocker_UI::render_alert( __( 'Development options are available only when WP_DEBUG is enabled. Stored values are preserved.', 'botblocker-antispam' ), 'info' ); ?>
										<input type="hidden" name="bbas[ai_stub_mode]" value="<?php echo esc_attr( ! empty( $data['settings']['ai_stub_mode'] ) ? '1' : '0' ); ?>" />
										<input type="hidden" name="bbas[ai_allow_local]" value="<?php echo esc_attr( ! empty( $data['settings']['ai_allow_local'] ) ? '1' : '0' ); ?>" />
									<?php else : ?>
										<?php
										$buffer = array();
										foreach ( $antispam_section['fields'] as $field ) {
											if ( 'toggle' === $field['type'] || 'secret' === $field['type'] ) {
												if ( $buffer ) {
													BotBlocker_UI::render_field_pair( $buffer, $data['settings'] );
													$buffer = array();
												}
												BotBlocker_UI::render_field( $field, $data['settings'] );
												continue;
											}

											$buffer[] = $field;
											if ( 2 === count( $buffer ) ) {
												BotBlocker_UI::render_field_pair( $buffer, $data['settings'] );
												$buffer = array();
											}
										}
										if ( $buffer ) {
											BotBlocker_UI::render_field( $buffer[0], $data['settings'] );
										}
										?>
									<?php endif; ?>
								</section>
							<?php endforeach; ?>

							<?php
							if ( 'ai-connection' === $antispam_tab['id'] ) {
								printf( '<section class="bbas-setgroup"><h2 class="bbas-setgroup-head">%s</h2><p class="bbas-dim bbas-fs-sm bbas-mb-3">%s</p><div class="bbas-row bbas-g-2 bbas-row--wrap"><button type="button" class="bbas-btn" data-bbas-ai-check>', esc_html__( 'Connection test', 'botblocker-antispam' ), esc_html__( 'Save the endpoint and key first, then check the service. The request runs only when you click the button.', 'botblocker-antispam' ) );
								BotBlocker_UI::render_icon( 'cpu' );
								printf( '<span>%s</span></button><span data-bbas-ai-status></span></div></section>', esc_html__( 'Check connection', 'botblocker-antispam' ) );
							}

							if ( 'content' === $antispam_tab['id'] ) {
								printf( '<section class="bbas-setgroup"><h2 class="bbas-setgroup-head">%s</h2><p class="bbas-dim bbas-fs-sm bbas-mb-3">%s</p><div class="bbas-row bbas-g-2 bbas-row--wrap">', esc_html__( 'Training', 'botblocker-antispam' ), esc_html__( 'The classifier learns from reviewed log rows. Retrain it from Tools after reviewing new events.', 'botblocker-antispam' ) );
								BotBlocker_UI::render_button_link( BotBlocker_Nav::page_url( 'logs' ), __( 'Open logs', 'botblocker-antispam' ), 'list' );
								BotBlocker_UI::render_button_link( BotBlocker_Nav::page_url( 'tools', array( 'section' => 'maintenance' ), 'maintenance' ), __( 'Retrain classifier', 'botblocker-antispam' ), 'refresh' );
								echo '</div></section>';
							}
							?>
						</div>
					</div>
				<?php endforeach; ?>
			<?php endforeach; ?>
			</div>

			<div class="bbas-settings-actions">
				<span class="bbas-dim bbas-fs-xs"><?php esc_html_e( 'Every field is stored in a single option and sanitized against the settings schema.', 'botblocker-antispam' ); ?></span>
				<button type="submit" class="bbas-btn bbas-btn--pri"><?php BotBlocker_UI::render_icon( 'check' ); ?><span><?php esc_html_e( 'Save changes', 'botblocker-antispam' ); ?></span></button>
			</div>
		</div>
	</div>
</form>
<?php }
