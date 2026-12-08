<?php
/**
 * Tools page.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the tools template.
 *
 * @param array $data View model.
 *
 * @package BotBlocker_AntiSpam
 */
function botblocker_render_tools( $data ) {

$antispam_system = $data['system'];
$antispam_ai     = $antispam_system['ai'];

?>
<div class="bbas-pagehead">
	<?php
	BotBlocker_UI::render_pagehead_title(
		array(
			'title' => __( 'Tools', 'botblocker-antispam' ),
			'sub'   => __( 'Inspect protection, database and environment', 'botblocker-antispam' ),
			'doc'   => 'tools',
		)
	);
	?>
	<div class="bbas-pagehead-actions">
		<button type="button" class="bbas-btn" data-bbas-copy-report><?php BotBlocker_UI::render_icon( 'copy' ); ?><span><?php esc_html_e( 'Copy report', 'botblocker-antispam' ); ?></span></button>
		<?php if ( BotBlocker_Settings_Schema::ai_ui_enabled() && ! empty( $data['settings']['ai_enabled'] ) ) : ?>
			<button type="button" class="bbas-btn" data-bbas-ai-check><?php BotBlocker_UI::render_icon( 'cpu' ); ?><span><?php esc_html_e( 'Check AI connection', 'botblocker-antispam' ); ?></span></button>
		<?php endif; ?>
	</div>
</div>

<div class="bbas-settings-layout">
	<nav class="bbas-snav" id="bbas-tools-snav" aria-label="<?php esc_attr_e( 'Tools sections', 'botblocker-antispam' ); ?>" data-active="<?php echo esc_attr( $data['section'] ); ?>">
		<div class="bbas-snav-groups" role="tablist" aria-orientation="vertical">
			<div class="bbas-snav-group">
				<div class="bbas-snav-group-head"><?php BotBlocker_UI::render_icon( 'gauge' ); ?><span><?php esc_html_e( 'Tools', 'botblocker-antispam' ); ?></span></div>
				<button type="button" class="bbas-snav-item<?php echo 'diagnostics' === $data['section'] ? ' is-active' : ''; ?>" data-snav-tab="diagnostics" role="tab" id="bbas-tools-tab-diagnostics" aria-controls="bbas-tools-panel-diagnostics" aria-selected="<?php echo 'diagnostics' === $data['section'] ? 'true' : 'false'; ?>" data-bbas-tools-tab="<?php echo esc_url( BotBlocker_Nav::page_url( 'tools', array( 'section' => 'diagnostics' ), 'diagnostics' ) ); ?>">
					<?php BotBlocker_UI::render_icon( 'gauge' ); ?><span class="bbas-snav-label"><?php esc_html_e( 'Diagnostics', 'botblocker-antispam' ); ?></span>
				</button>
				<button type="button" class="bbas-snav-item<?php echo 'maintenance' === $data['section'] ? ' is-active' : ''; ?>" data-snav-tab="maintenance" role="tab" id="bbas-tools-tab-maintenance" aria-controls="bbas-tools-panel-maintenance" aria-selected="<?php echo 'maintenance' === $data['section'] ? 'true' : 'false'; ?>" data-bbas-tools-tab="<?php echo esc_url( BotBlocker_Nav::page_url( 'tools', array( 'section' => 'maintenance' ), 'maintenance' ) ); ?>">
					<?php BotBlocker_UI::render_icon( 'refresh' ); ?><span class="bbas-snav-label"><?php esc_html_e( 'Maintenance', 'botblocker-antispam' ); ?></span>
				</button>
				<button type="button" class="bbas-snav-item<?php echo 'data' === $data['section'] ? ' is-active' : ''; ?>" data-snav-tab="data" role="tab" id="bbas-tools-tab-data" aria-controls="bbas-tools-panel-data" aria-selected="<?php echo 'data' === $data['section'] ? 'true' : 'false'; ?>" data-bbas-tools-tab="<?php echo esc_url( BotBlocker_Nav::page_url( 'tools', array( 'section' => 'data' ), 'data' ) ); ?>">
					<?php BotBlocker_UI::render_icon( 'database' ); ?><span class="bbas-snav-label"><?php esc_html_e( 'Data', 'botblocker-antispam' ); ?></span>
				</button>
			</div>
		</div>
		<div class="bbas-snav-foot bbas-dim bbas-fs-2xs"><?php BotBlocker_UI::render_icon( 'copy', 'bbas-ico--xs' ); ?><?php esc_html_e( 'Diagnostics report is plain text', 'botblocker-antispam' ); ?></div>
	</nav>

	<div class="bbas-settings-content">
		<div class="bbas-tabpanel" role="tabpanel" id="bbas-tools-panel-diagnostics" aria-labelledby="bbas-tools-tab-diagnostics" tabindex="0" data-tabpanel="diagnostics"<?php echo 'diagnostics' === $data['section'] ? '' : ' hidden'; ?>>
			<div class="bbas-card bbas-card-pad bbas-mb-3h">
				<div class="bbas-status-head">
					<div class="bbas-status-main">
						<?php BotBlocker_UI::render_gauge( (int) $data['health']['score'], $data['health']['label'] ); ?>
						<div class="bbas-fill">
							<h2 class="bbas-section-title bbas-fs-xl"><?php esc_html_e( 'Protection status', 'botblocker-antispam' ); ?></h2>
							<div class="bbas-muted bbas-mt-2 bbas-fs-sm"><?php esc_html_e( 'Full checklist including optional services. Optional items are shown but do not affect the score.', 'botblocker-antispam' ); ?></div>
						</div>
					</div>
					<div class="bbas-status-stats">
						<div class="status-stat"><div class="bbas-stat bbas-stat--sm bbas-tx-green"><?php echo esc_html( (string) $data['health']['active'] ); ?></div><div class="bbas-dim bbas-fs-xs bbas-mt-1"><?php esc_html_e( 'Active', 'botblocker-antispam' ); ?></div></div>
						<div class="status-stat"><div class="bbas-stat bbas-stat--sm"><?php echo esc_html( (string) $data['health']['disabled'] ); ?></div><div class="bbas-dim bbas-fs-xs bbas-mt-1"><?php esc_html_e( 'Disabled', 'botblocker-antispam' ); ?></div></div>
						<div class="status-stat"><div class="bbas-stat bbas-stat--sm bbas-tx-amber"><?php echo esc_html( (string) $data['health']['attention'] ); ?></div><div class="bbas-dim bbas-fs-xs bbas-mt-1"><?php esc_html_e( 'Attention', 'botblocker-antispam' ); ?></div></div>
					</div>
				</div>
				<div class="bbas-divider bbas-mt-4h"></div>
				<div class="bbas-statusgrid bbas-mt-4h">
					<?php foreach ( $data['health']['groups'] as $antispam_group ) : ?>
						<div class="bbas-col bbas-g-1">
							<div class="bbas-fw-semibold bbas-fs-xs bbas-tx2 bbas-mb-2"><?php echo esc_html( $antispam_group['title'] ); ?></div>
							<?php foreach ( $antispam_group['items'] as $antispam_item ) : ?>
								<?php BotBlocker_UI::render_checklist_item( $antispam_item ); ?>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
				</div>
				<?php if ( ! empty( $data['health']['optional_groups'] ) ) : ?>
					<?php foreach ( $data['health']['optional_groups'] as $antispam_group ) : ?>
						<div class="bbas-divider bbas-mt-4h"></div>
						<div class="bbas-mt-3">
							<?php foreach ( $antispam_group['items'] as $antispam_item ) : ?>
								<?php BotBlocker_UI::render_checklist_item( $antispam_item ); ?>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>

			<div class="bbas-card bbas-card-pad">
				<h2 class="bbas-section-title bbas-fs-md bbas-tx bbas-mb-3"><?php esc_html_e( 'System information', 'botblocker-antispam' ); ?></h2>
				<div class="bbas-grid bbas-grid--2">
					<div class="bbas-col bbas-g-1">
						<div class="bbas-kv"><span class="bbas-muted"><?php esc_html_e( 'Plugin version', 'botblocker-antispam' ); ?></span><b class="bbas-mono"><?php echo esc_html( $antispam_system['plugin_version'] ); ?></b></div>
						<div class="bbas-kv"><span class="bbas-muted"><?php esc_html_e( 'Database version', 'botblocker-antispam' ); ?></span><b class="bbas-mono"><?php echo esc_html( $antispam_system['db_version'] ); ?></b></div>
						<div class="bbas-kv"><span class="bbas-muted"><?php esc_html_e( 'PHP', 'botblocker-antispam' ); ?></span><b class="bbas-mono"><?php echo esc_html( $antispam_system['php_version'] ); ?></b></div>
						<div class="bbas-kv"><span class="bbas-muted"><?php esc_html_e( 'WordPress', 'botblocker-antispam' ); ?></span><b class="bbas-mono"><?php echo esc_html( $antispam_system['wp_version'] ); ?></b></div>
						<div class="bbas-kv"><span class="bbas-muted"><?php esc_html_e( 'Object cache', 'botblocker-antispam' ); ?></span><b><?php echo $antispam_system['object_cache'] ? esc_html__( 'External', 'botblocker-antispam' ) : esc_html__( 'None', 'botblocker-antispam' ); ?></b></div>
					</div>
					<div class="bbas-col bbas-g-1">
						<div class="bbas-kv"><span class="bbas-muted"><?php esc_html_e( 'Log table', 'botblocker-antispam' ); ?></span><b class="bbas-mono"><?php echo esc_html( $antispam_system['table'] ); ?></b></div>
						<div class="bbas-kv"><span class="bbas-muted"><?php esc_html_e( 'Table status', 'botblocker-antispam' ); ?></span><b><?php echo $antispam_system['table_exists'] ? esc_html__( 'Ready', 'botblocker-antispam' ) : esc_html__( 'Missing', 'botblocker-antispam' ); ?></b></div>
						<div class="bbas-kv"><span class="bbas-muted"><?php esc_html_e( 'Rows', 'botblocker-antispam' ); ?></span><b class="bbas-mono"><?php echo esc_html( number_format_i18n( $antispam_system['rows'] ) ); ?></b></div>
						<div class="bbas-kv"><span class="bbas-muted"><?php esc_html_e( 'Daily cron', 'botblocker-antispam' ); ?></span><b><?php echo $antispam_system['daily_cron'] ? esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $antispam_system['daily_cron'] ) ) : esc_html__( 'Not scheduled', 'botblocker-antispam' ); ?></b></div>
						<div class="bbas-kv"><span class="bbas-muted"><?php esc_html_e( 'Weekly report cron', 'botblocker-antispam' ); ?></span><b><?php echo $antispam_system['weekly_cron'] ? esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $antispam_system['weekly_cron'] ) ) : esc_html__( 'Not scheduled', 'botblocker-antispam' ); ?></b></div>
					</div>
				</div>
				<?php if ( BotBlocker_Settings_Schema::ai_ui_enabled() ) : ?>
				<div class="bbas-divider bbas-mt-3h"></div>
				<div class="bbas-row bbas-row--between bbas-row--wrap bbas-g-2 bbas-mt-3">
					<div><b><?php esc_html_e( 'AI service', 'botblocker-antispam' ); ?></b><div class="bbas-dim bbas-fs-xs"><?php echo esc_html( isset( $antispam_ai['message'] ) ? $antispam_ai['message'] : '' ); ?></div></div>
					<span data-bbas-ai-status><?php BotBlocker_UI::render_chip( isset( $antispam_ai['status'] ) ? $antispam_ai['status'] : 'disabled', isset( $antispam_ai['status'] ) && 'connected' === $antispam_ai['status'] ? 'green' : ( isset( $antispam_ai['status'] ) && 'unreachable' === $antispam_ai['status'] ? 'red' : 'blue' ) ); ?></span>
				</div>
				<?php if ( ! empty( $antispam_ai['last_error'] ) ) : ?>
					<div class="bbas-alert bbas-alert--danger bbas-mt-2"><?php echo esc_html( $antispam_ai['last_error'] ); ?></div>
				<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>

		<div class="bbas-tabpanel" role="tabpanel" id="bbas-tools-panel-maintenance" aria-labelledby="bbas-tools-tab-maintenance" tabindex="0" data-tabpanel="maintenance"<?php echo 'maintenance' === $data['section'] ? '' : ' hidden'; ?>>
			<div class="bbas-card bbas-card-pad bbas-mb-3h">
				<h2 class="bbas-section-title bbas-fs-md bbas-tx bbas-mb-3"><?php esc_html_e( 'Logs', 'botblocker-antispam' ); ?></h2>
				<div class="bbas-row bbas-row--between bbas-row--wrap bbas-g-3">
					<div class="bbas-fill"><b><?php esc_html_e( 'Clear old logs', 'botblocker-antispam' ); ?></b><div class="bbas-dim bbas-fs-xs"><?php esc_html_e( 'Delete rows older than the selected number of days.', 'botblocker-antispam' ); ?></div></div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bbas-row bbas-g-2" data-bbas-confirm-form="<?php esc_attr_e( 'Delete old log rows? This cannot be undone.', 'botblocker-antispam' ); ?>">
						<input type="hidden" name="action" value="bbas_clear_logs_form" />
						<input type="hidden" name="mode" value="older" />
						<?php wp_nonce_field( 'bbas_clear_logs_form', 'bbas_clear_nonce' ); ?>
						<input class="bbas-input" type="number" name="days" min="1" max="3650" value="90" style="width:100px;" />
						<button type="submit" class="bbas-btn"><?php esc_html_e( 'Delete older', 'botblocker-antispam' ); ?></button>
					</form>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-bbas-confirm-form="<?php esc_attr_e( 'Delete every log row? This cannot be undone.', 'botblocker-antispam' ); ?>">
						<input type="hidden" name="action" value="bbas_clear_logs_form" />
						<input type="hidden" name="mode" value="all" />
						<?php wp_nonce_field( 'bbas_clear_logs_form', 'bbas_clear_nonce' ); ?>
						<button type="submit" class="bbas-btn bbas-btn--danger"><?php esc_html_e( 'Clear all logs', 'botblocker-antispam' ); ?></button>
					</form>
					<a class="bbas-btn" href="<?php echo esc_url( $data['actions']['export_logs'] ); ?>"><?php BotBlocker_UI::render_icon( 'download' ); ?><span><?php esc_html_e( 'Export CSV', 'botblocker-antispam' ); ?></span></a>
				</div>
			</div>

			<div class="bbas-card bbas-card-pad bbas-mb-3h">
				<h2 class="bbas-section-title bbas-fs-md bbas-tx bbas-mb-3"><?php esc_html_e( 'Classifier', 'botblocker-antispam' ); ?></h2>
				<div class="bbas-row bbas-row--between bbas-row--wrap bbas-g-3 bbas-mb-3">
					<div>
						<span data-bbas-classifier-state><?php BotBlocker_UI::render_chip( $data['classifier']['ready'] ? __( 'Ready', 'botblocker-antispam' ) : __( 'Idle', 'botblocker-antispam' ), $data['classifier']['ready'] ? 'green' : 'amber' ); ?></span>
						<div class="bbas-dim bbas-fs-xs bbas-mt-1"><?php echo esc_html( sprintf( /* translators: 1: spam samples, 2: legitimate samples, 3: vocabulary size */ __( '%1$s spam / %2$s legitimate samples · vocabulary %3$s', 'botblocker-antispam' ), number_format_i18n( $data['classifier']['spam_docs'] ), number_format_i18n( $data['classifier']['legit_docs'] ), number_format_i18n( $data['classifier']['vocab_size'] ) ) ); ?></div>
					</div>
					<div class="bbas-row bbas-g-2 bbas-row--wrap">
						<button type="button" class="bbas-btn bbas-btn--pri" data-bbas-retrain><?php BotBlocker_UI::render_icon( 'refresh' ); ?><span><?php esc_html_e( 'Retrain now', 'botblocker-antispam' ); ?></span></button>
						<a class="bbas-btn bbas-btn--danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bbas_reset_classifier' ), 'bbas_reset_classifier' ) ); ?>" data-bbas-confirm="<?php esc_attr_e( 'Reset the classifier model? Reviewed samples stay in the log.', 'botblocker-antispam' ); ?>"><?php BotBlocker_UI::render_icon( 'trash' ); ?><span><?php esc_html_e( 'Reset model', 'botblocker-antispam' ); ?></span></a>
					</div>
				</div>
				<div class="bbas-dim bbas-fs-xs"><?php echo esc_html( sprintf( /* translators: %s: minimum number of reviewed samples */ __( 'Training needs at least %s reviewed samples of each class.', 'botblocker-antispam' ), number_format_i18n( $data['classifier']['min_samples'] ) ) ); ?></div>
			</div>

			<div class="bbas-card bbas-card-pad bbas-mb-3h">
				<h2 class="bbas-section-title bbas-fs-md bbas-tx bbas-mb-3"><?php esc_html_e( 'Database and caches', 'botblocker-antispam' ); ?></h2>
				<div class="bbas-row bbas-row--between bbas-row--wrap bbas-g-3 bbas-mb-3">
					<div><b><?php esc_html_e( 'Log table', 'botblocker-antispam' ); ?></b><div class="bbas-dim bbas-fs-xs"><?php echo esc_html( $antispam_system['table'] ); ?></div></div>
					<a class="bbas-btn" href="<?php echo esc_url( $data['actions']['repair_url'] ); ?>" data-bbas-confirm="<?php esc_attr_e( 'Repair the log table with dbDelta?', 'botblocker-antispam' ); ?>"><?php BotBlocker_UI::render_icon( 'database' ); ?><span><?php esc_html_e( 'Repair table', 'botblocker-antispam' ); ?></span></a>
				</div>
				<div class="bbas-row bbas-row--between bbas-row--wrap bbas-g-3">
					<div><b><?php esc_html_e( 'Statistics cache', 'botblocker-antispam' ); ?></b><div class="bbas-dim bbas-fs-xs"><?php esc_html_e( 'Safe to clear at any time.', 'botblocker-antispam' ); ?></div></div>
					<button type="button" class="bbas-btn" data-bbas-clear-cache><?php BotBlocker_UI::render_icon( 'refresh' ); ?><span><?php esc_html_e( 'Clear caches', 'botblocker-antispam' ); ?></span></button>
				</div>
			</div>

			<?php if ( BotBlocker_Settings_Schema::ai_ui_enabled() ) : ?>
			<div class="bbas-card bbas-card-pad">
				<h2 class="bbas-section-title bbas-fs-md bbas-tx bbas-mb-3"><?php esc_html_e( 'AI circuit breaker', 'botblocker-antispam' ); ?></h2>
				<div class="bbas-row bbas-row--between bbas-row--wrap bbas-g-3">
					<div><b><?php esc_html_e( 'Reset failures', 'botblocker-antispam' ); ?></b><div class="bbas-dim bbas-fs-xs"><?php esc_html_e( 'Use after fixing the AI endpoint.', 'botblocker-antispam' ); ?></div></div>
					<a class="bbas-btn" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bbas_reset_circuit' ), 'bbas_reset_circuit' ) ); ?>"><?php BotBlocker_UI::render_icon( 'refresh' ); ?><span><?php esc_html_e( 'Reset circuit', 'botblocker-antispam' ); ?></span></a>
				</div>
			</div>
			<?php endif; ?>
		</div>

		<div class="bbas-tabpanel" role="tabpanel" id="bbas-tools-panel-data" aria-labelledby="bbas-tools-tab-data" tabindex="0" data-tabpanel="data"<?php echo 'data' === $data['section'] ? '' : ' hidden'; ?>>
			<div class="bbas-card bbas-card-pad bbas-mb-3h">
				<h2 class="bbas-section-title bbas-fs-md bbas-tx bbas-mb-3"><?php esc_html_e( 'Export settings', 'botblocker-antispam' ); ?></h2>
				<p class="bbas-dim bbas-fs-sm bbas-mb-3"><?php esc_html_e( 'Downloads JSON without stored secrets.', 'botblocker-antispam' ); ?></p>
				<a class="bbas-btn bbas-btn--pri" href="<?php echo esc_url( $data['actions']['export_settings'] ); ?>"><?php BotBlocker_UI::render_icon( 'download' ); ?><span><?php esc_html_e( 'Export settings', 'botblocker-antispam' ); ?></span></a>
			</div>

			<div class="bbas-card bbas-card-pad bbas-mb-3h">
				<h2 class="bbas-section-title bbas-fs-md bbas-tx bbas-mb-3"><?php esc_html_e( 'Import settings', 'botblocker-antispam' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" data-bbas-confirm-form="<?php esc_attr_e( 'Import these settings and overwrite the current configuration?', 'botblocker-antispam' ); ?>">
					<input type="hidden" name="action" value="bbas_import_settings" />
					<?php wp_nonce_field( 'bbas_import_settings', 'bbas_import_nonce' ); ?>
					<label class="bbas-field"><span class="bbas-field-label"><span><?php esc_html_e( 'JSON file', 'botblocker-antispam' ); ?></span></span><input class="bbas-input" type="file" name="settings_file" accept="application/json,.json" /></label>
					<label class="bbas-field"><span class="bbas-field-label"><span><?php esc_html_e( 'Or paste JSON', 'botblocker-antispam' ); ?></span></span><span class="bbas-field-box bbas-field-box--textarea"><textarea class="bbas-input bbas-input--textarea bbas-input--mono" name="settings_json" rows="6"></textarea></span></label>
					<div class="bbas-alert bbas-alert--warning bbas-mb-3"><?php esc_html_e( 'Stored secrets in the file are ignored and the current secrets are kept.', 'botblocker-antispam' ); ?></div>
					<button type="submit" class="bbas-btn bbas-btn--pri"><?php BotBlocker_UI::render_icon( 'upload' ); ?><span><?php esc_html_e( 'Import settings', 'botblocker-antispam' ); ?></span></button>
				</form>
			</div>

			<div class="bbas-card bbas-card-pad">
				<h2 class="bbas-section-title bbas-fs-md bbas-tx bbas-mb-3"><?php esc_html_e( 'Privacy', 'botblocker-antispam' ); ?></h2>
				<p class="bbas-dim bbas-fs-sm bbas-mb-3"><?php esc_html_e( 'Stored data is described in the Privacy and retention tab. The WordPress privacy exporter can include plugin logs through the registered privacy hooks.', 'botblocker-antispam' ); ?></p>
				<div class="bbas-row bbas-g-2 bbas-row--wrap">
					<?php BotBlocker_UI::render_button_link( BotBlocker_Nav::tab_url( 'privacy' ), __( 'Privacy and retention', 'botblocker-antispam' ), 'lock' ); ?>
					<?php BotBlocker_UI::render_button_link( admin_url( 'options-privacy.php' ), __( 'Privacy settings', 'botblocker-antispam' ), 'gear' ); ?>
				</div>
			</div>
		</div>
	</div>
</div>
<?php }
