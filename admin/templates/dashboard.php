<?php
/**
 * Dashboard page.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the dashboard template.
 *
 * @param array $data View model.
 *
 * @package BotBlocker_AntiSpam
 */
function botblocker_render_dashboard( $data ) {

$antispam_enabled   = ! empty( $data['enabled'] );
$antispam_health    = $data['health'];
$antispam_stats     = $data['stats'];
$antispam_range_key = $data['range']['key'];
?>
<div class="bbas-pagehead">
	<?php
	BotBlocker_UI::render_pagehead_title(
		array(
			'title' => __( 'Dashboard', 'botblocker-antispam' ),
			'sub'   => __( 'What Antispam analyzed and blocked', 'botblocker-antispam' ),
			'doc'   => 'dashboard',
		)
	);
	?>
	<div class="bbas-pagehead-actions">
		<?php BotBlocker_UI::render_button_link( BotBlocker_Nav::page_url( 'logs' ), __( 'Open logs', 'botblocker-antispam' ), 'list', 'pri' ); ?>
		<?php BotBlocker_UI::render_button_link( BotBlocker_Nav::page_url( 'settings' ), __( 'Settings', 'botblocker-antispam' ), 'gear' ); ?>
		<?php if ( BotBlocker_Settings_Schema::ai_ui_enabled() && empty( $data['settings']['ai_enabled'] ) && '' === trim( (string) $data['settings']['ai_url'] ) ) : ?>
			<?php BotBlocker_UI::render_button_link( BotBlocker_Nav::url( 'ai_enabled' ), __( 'Set up AI', 'botblocker-antispam' ), 'cpu' ); ?>
		<?php endif; ?>
	</div>
</div>
<div class="bbas-row bbas-row--between bbas-mb-3h bbas-rangebar">
	<div class="bbas-seg" role="group" aria-label="<?php esc_attr_e( 'Dashboard period', 'botblocker-antispam' ); ?>">
		<?php foreach ( $data['range']['options'] as $antispam_range_days ) : ?>
			<a
				class="bbas-seg-opt<?php echo (int) $antispam_range_days === (int) $data['range']['days'] ? ' is-active' : ''; ?>"
				href="<?php echo esc_url( BotBlocker_Nav::page_url( 'dashboard', array( 'range' => $antispam_range_days . 'd' ) ) ); ?>"
				data-bbas-range="<?php echo esc_attr( (string) $antispam_range_days ); ?>d"
				role="button"
				aria-pressed="<?php echo (int) $antispam_range_days === (int) $data['range']['days'] ? 'true' : 'false'; ?>"
			><?php echo esc_html( sprintf( /* translators: %d: number of days */ _n( '%d day', '%d days', (int) $antispam_range_days, 'botblocker-antispam' ), (int) $antispam_range_days ) ); ?></a>
		<?php endforeach; ?>
	</div>
	<div class="bbas-fs-xs bbas-muted" data-bbas-range-status aria-live="polite"></div>
</div>


<div class="bbas-home">
	<div class="bbas-fill">

		<div class="bbas-card bbas-hero bbas-mb-3h">
			<div class="bbas-hero-main">
				<span class="<?php echo $antispam_enabled ? 'bbas-tx-green' : 'bbas-tx-amber'; ?>" data-bbas-state-icon>
					<?php BotBlocker_UI::render_icon( $antispam_enabled ? 'shieldCheck' : 'shield', 'bbas-ico--lg' ); ?>
				</span>
				<div class="bbas-fill">
					<div class="bbas-hero-title" data-bbas-state-title><?php echo esc_html( $antispam_enabled ? __( 'Protection is active', 'botblocker-antispam' ) : __( 'Protection is paused', 'botblocker-antispam' ) ); ?></div>
					<div class="bbas-hero-sub"><?php echo esc_html( $data['summary'] ); ?></div>
				</div>
				<div class="bbas-hero-toggle">
					<span class="bbas-fs-xs bbas-fw-semibold"><?php esc_html_e( 'Master switch', 'botblocker-antispam' ); ?></span>
					<?php BotBlocker_UI::render_toggle( 'enabled', $antispam_enabled, 'bbas-hero-enabled', '', __( 'Master switch', 'botblocker-antispam' ) ); ?>
				</div>
			</div>
			<div class="bbas-hero-actions">
				<?php BotBlocker_UI::render_button_link( BotBlocker_Nav::page_url( 'settings' ), __( 'Open settings', 'botblocker-antispam' ), 'gear', 'pri' ); ?>
				<?php BotBlocker_UI::render_button_link( BotBlocker_Nav::page_url( 'logs' ), __( 'Review logs', 'botblocker-antispam' ), 'list' ); ?>
			</div>
		</div>

		<?php if ( ! $antispam_enabled ) : ?>
			<div class="bbas-alert bbas-alert--warning bbas-mb-3h" role="status"><?php esc_html_e( 'Protection is off. Submissions are not analyzed and no logs are written.', 'botblocker-antispam' ); ?></div>
		<?php endif; ?>

		<div class="bbas-grid bbas-grid--4 bbas-mb-3h">
			<a class="bbas-card bbas-kpi" href="<?php echo esc_url( BotBlocker_Nav::page_url( 'logs' ) ); ?>" style="text-decoration:none;">
				<div class="bbas-kpi-label"><?php esc_html_e( 'Analyzed', 'botblocker-antispam' ); ?></div>
				<div class="bbas-kpi-n"><span class="bbas-stat" data-bbas-kpi="total"><?php echo esc_html( number_format_i18n( (int) $antispam_stats['total'] ) ); ?></span></div>
				<div class="bbas-kpi-sub" data-bbas-kpi-sub="total"><?php echo esc_html( sprintf( /* translators: 1: number of days, 2: total number of submissions */ __( '%1$d days · all time: %2$s', 'botblocker-antispam' ), (int) $data['range']['days'], number_format_i18n( $data['total_all'] ) ) ); ?></div>
			</a>
			<a class="bbas-card bbas-kpi" href="<?php echo esc_url( BotBlocker_Nav::logs_url( array( 'status' => 'spam' ) ) ); ?>" style="text-decoration:none;">
				<div class="bbas-kpi-label"><?php esc_html_e( 'Spam blocked', 'botblocker-antispam' ); ?></div>
				<div class="bbas-kpi-n"><span class="bbas-stat bbas-tx-red" data-bbas-kpi="spam"><?php echo esc_html( number_format_i18n( (int) $antispam_stats['spam_count'] ) ); ?></span></div>
				<div class="bbas-kpi-sub" data-bbas-kpi-sub="rate"><?php echo esc_html( sprintf( /* translators: %s: percentage of spam submissions */ __( '%s%% of submissions', 'botblocker-antispam' ), number_format_i18n( (float) $antispam_stats['block_rate'], 1 ) ) ); ?></div>
			</a>
			<a class="bbas-card bbas-kpi" href="<?php echo esc_url( BotBlocker_Nav::logs_url( array( 'status' => 'legit' ) ) ); ?>" style="text-decoration:none;">
				<div class="bbas-kpi-label"><?php esc_html_e( 'Legitimate', 'botblocker-antispam' ); ?></div>
				<div class="bbas-kpi-n"><span class="bbas-stat bbas-tx-green" data-bbas-kpi="legit"><?php echo esc_html( number_format_i18n( (int) $antispam_stats['legit_count'] ) ); ?></span></div>
				<div class="bbas-kpi-sub" data-bbas-kpi-sub="legit"><?php echo esc_html( sprintf( /* translators: %d: number of days */ _n( '%d day', '%d days', (int) $data['range']['days'], 'botblocker-antispam' ), (int) $data['range']['days'] ) ); ?></div>
			</a>
			<a class="bbas-card bbas-kpi" href="<?php echo esc_url( BotBlocker_Nav::page_url( 'tools', array( 'section' => 'diagnostics' ), 'diagnostics' ) ); ?>" style="text-decoration:none;">
				<div class="bbas-kpi-label"><?php esc_html_e( 'Protection score', 'botblocker-antispam' ); ?></div>
				<div class="bbas-kpi-n"><span class="bbas-stat bbas-tx-violet"><?php echo esc_html( (string) $antispam_health['score'] ); ?>%</span></div>
				<div class="bbas-kpi-sub"><?php echo esc_html( $antispam_health['label'] ); ?></div>
			</a>
		</div>

		<?php if ( (int) $antispam_stats['total'] > 0 ) : ?>
		<div class="bbas-grid bbas-grid--2 bbas-mb-3h">
			<div class="bbas-card bbas-card-pad">
				<div class="bbas-section-head">
					<div class="bbas-fill">
						<h2 class="bbas-section-title"><?php esc_html_e( 'Spam vs legitimate', 'botblocker-antispam' ); ?></h2>
						<div class="bbas-fs-sm bbas-muted bbas-mt-xs" data-bbas-chart-sub="activity"><?php echo esc_html( sprintf( /* translators: %d: number of days */ __( 'Submissions over the last %d days', 'botblocker-antispam' ), (int) $data['range']['days'] ) ); ?></div>
					</div>
				</div>
				<div class="bbas-chart-state" data-bbas-chart-loading="activity" role="status" hidden><?php esc_html_e( 'Loading chart data…', 'botblocker-antispam' ); ?></div>
				<div class="bbas-chart-state bbas-chart-state--error" data-bbas-chart-error="activity" role="alert" hidden>
					<span><?php esc_html_e( 'Chart data could not be loaded.', 'botblocker-antispam' ); ?></span>
					<button type="button" class="bbas-btn bbas-btn--ghost bbas-btn--sm" data-bbas-chart-retry="activity"><?php esc_html_e( 'Retry', 'botblocker-antispam' ); ?></button>
				</div>
				<div class="bbas-chart-box" data-bbas-chart-box="activity">
					<canvas id="bbas-chart-activity" width="640" height="260" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: number of days */ __( 'Spam and legitimate submissions over the last %d days', 'botblocker-antispam' ), (int) $data['range']['days'] ) ); ?>" data-bbas-chart="<?php echo esc_attr( (string) wp_json_encode( array( 'type' => 'line', 'labels' => $data['chart']['labels'], 'datasets' => array(
						array( 'label' => __( 'Spam', 'botblocker-antispam' ), 'data' => $data['chart']['spam'], 'color' => 'var(--bbas-red)' ),
						array( 'label' => __( 'Legitimate', 'botblocker-antispam' ), 'data' => $data['chart']['legit'], 'color' => 'var(--bbas-green)' ),
					) ) ) ); ?>"></canvas>
				</div>
				<div class="bbas-chart-state" data-bbas-chart-empty="activity" hidden><?php esc_html_e( 'No submissions in this period.', 'botblocker-antispam' ); ?></div>
				<div class="bbas-fs-xs bbas-muted bbas-mt-2" data-bbas-chart-note="activity" <?php echo $data['one_day'] ? '' : 'hidden'; ?>><?php esc_html_e( 'Only one day has data in this period.', 'botblocker-antispam' ); ?></div>
				<table class="bbas-sr-only" data-bbas-chart-sr="activity">
					<caption><?php esc_html_e( 'Spam and legitimate submissions by day', 'botblocker-antispam' ); ?></caption>
					<thead><tr><th scope="col"><?php esc_html_e( 'Day', 'botblocker-antispam' ); ?></th><th scope="col"><?php esc_html_e( 'Spam', 'botblocker-antispam' ); ?></th><th scope="col"><?php esc_html_e( 'Legitimate', 'botblocker-antispam' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $data['chart']['sr']['activity'] as $antispam_day ) : ?>
						<tr><th scope="row"><?php echo esc_html( $antispam_day['date'] ); ?></th><td><?php echo esc_html( number_format_i18n( $antispam_day['spam'] ) ); ?></td><td><?php echo esc_html( number_format_i18n( $antispam_day['legit'] ) ); ?></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<div class="bbas-card bbas-card-pad">
				<div class="bbas-section-head">
					<div class="bbas-fill">
						<h2 class="bbas-section-title"><?php esc_html_e( 'Detection methods', 'botblocker-antispam' ); ?></h2>
						<div class="bbas-fs-sm bbas-muted bbas-mt-xs"><?php esc_html_e( 'Share of spam events', 'botblocker-antispam' ); ?></div>
					</div>
				</div>
				<div class="bbas-chart-state" data-bbas-chart-loading="methods" role="status" hidden><?php esc_html_e( 'Loading chart data…', 'botblocker-antispam' ); ?></div>
				<div class="bbas-chart-state bbas-chart-state--error" data-bbas-chart-error="methods" role="alert" hidden>
					<span><?php esc_html_e( 'Chart data could not be loaded.', 'botblocker-antispam' ); ?></span>
					<button type="button" class="bbas-btn bbas-btn--ghost bbas-btn--sm" data-bbas-chart-retry="methods"><?php esc_html_e( 'Retry', 'botblocker-antispam' ); ?></button>
				</div>
				<div class="bbas-chart-box bbas-chart-box--donut" data-bbas-chart-box="methods">
					<canvas id="bbas-chart-methods" width="320" height="260" role="img" aria-label="<?php esc_attr_e( 'Detection methods share of spam events', 'botblocker-antispam' ); ?>" data-bbas-chart="<?php echo esc_attr( (string) wp_json_encode( array( 'type' => 'doughnut', 'labels' => wp_list_pluck( $data['chart']['methods'], 'label' ), 'datasets' => array( array( 'label' => __( 'Spam events', 'botblocker-antispam' ), 'data' => wp_list_pluck( $data['chart']['methods'], 'value' ) ) ) ) ) ); ?>"></canvas>
				</div>
				<div class="bbas-chart-state" data-bbas-chart-empty="methods" hidden><?php esc_html_e( 'No spam events in this period.', 'botblocker-antispam' ); ?></div>
				<div class="bbas-fs-xs bbas-muted bbas-mt-2" data-bbas-chart-note="methods" <?php echo $data['one_day'] ? '' : 'hidden'; ?>><?php esc_html_e( 'Only one day has data in this period.', 'botblocker-antispam' ); ?></div>
				<table class="bbas-sr-only" data-bbas-chart-sr="methods">
					<caption><?php esc_html_e( 'Detection methods share of spam events', 'botblocker-antispam' ); ?></caption>
					<thead><tr><th scope="col"><?php esc_html_e( 'Method', 'botblocker-antispam' ); ?></th><th scope="col"><?php esc_html_e( 'Events', 'botblocker-antispam' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $data['chart']['sr']['methods'] as $antispam_method ) : ?>
						<tr><th scope="row"><?php echo esc_html( $antispam_method['label'] ); ?></th><td><?php echo esc_html( number_format_i18n( $antispam_method['value'] ) ); ?></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="bbas-grid bbas-grid--2 bbas-mb-3h">
			<div class="bbas-card bbas-card-pad">
				<div class="bbas-section-head">
					<div class="bbas-fill">
						<h2 class="bbas-section-title"><?php esc_html_e( 'Top form types', 'botblocker-antispam' ); ?></h2>
						<div class="bbas-fs-sm bbas-muted bbas-mt-xs"><?php esc_html_e( 'Submissions by form', 'botblocker-antispam' ); ?></div>
					</div>
					<a class="bbas-link bbas-fs-xs" href="<?php echo esc_url( BotBlocker_Nav::page_url( 'logs' ) ); ?>"><?php esc_html_e( 'Open logs', 'botblocker-antispam' ); ?></a>
				</div>
				<div class="bbas-chart-state" data-bbas-chart-loading="forms" role="status" hidden><?php esc_html_e( 'Loading chart data…', 'botblocker-antispam' ); ?></div>
				<div class="bbas-chart-state bbas-chart-state--error" data-bbas-chart-error="forms" role="alert" hidden>
					<span><?php esc_html_e( 'Chart data could not be loaded.', 'botblocker-antispam' ); ?></span>
					<button type="button" class="bbas-btn bbas-btn--ghost bbas-btn--sm" data-bbas-chart-retry="forms"><?php esc_html_e( 'Retry', 'botblocker-antispam' ); ?></button>
				</div>
				<div class="bbas-chart-box" data-bbas-chart-box="forms">
					<canvas id="bbas-chart-forms" width="640" height="260" role="img" aria-label="<?php esc_attr_e( 'Submissions by form type', 'botblocker-antispam' ); ?>" data-bbas-chart="<?php echo esc_attr( (string) wp_json_encode( array( 'type' => 'bar', 'options' => array( 'indexAxis' => 'y' ), 'labels' => wp_list_pluck( $data['chart']['forms'], 'label' ), 'datasets' => array(
						array( 'label' => __( 'Total', 'botblocker-antispam' ), 'data' => wp_list_pluck( $data['chart']['forms'], 'count' ), 'color' => 'var(--bbas-blue)' ),
						array( 'label' => __( 'Spam', 'botblocker-antispam' ), 'data' => wp_list_pluck( $data['chart']['forms'], 'spam' ), 'color' => 'var(--bbas-red)' ),
					) ) ) ); ?>"></canvas>
				</div>
				<div class="bbas-chart-state" data-bbas-chart-empty="forms" hidden><?php esc_html_e( 'No form submissions in this period.', 'botblocker-antispam' ); ?></div>
				<div class="bbas-fs-xs bbas-muted bbas-mt-2" data-bbas-chart-note="forms" <?php echo $data['one_day'] ? '' : 'hidden'; ?>><?php esc_html_e( 'Only one day has data in this period.', 'botblocker-antispam' ); ?></div>
				<table class="bbas-sr-only" data-bbas-chart-sr="forms">
					<caption><?php esc_html_e( 'Submissions by form type', 'botblocker-antispam' ); ?></caption>
					<thead><tr><th scope="col"><?php esc_html_e( 'Form', 'botblocker-antispam' ); ?></th><th scope="col"><?php esc_html_e( 'Total', 'botblocker-antispam' ); ?></th><th scope="col"><?php esc_html_e( 'Spam', 'botblocker-antispam' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $data['chart']['forms'] as $antispam_form ) : ?>
						<tr><th scope="row"><?php echo esc_html( $antispam_form['label'] ); ?></th><td><?php echo esc_html( number_format_i18n( $antispam_form['count'] ) ); ?></td><td><?php echo esc_html( number_format_i18n( $antispam_form['spam'] ) ); ?></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<div class="bbas-card bbas-card-pad">
				<div class="bbas-section-head">
					<div class="bbas-fill">
						<h2 class="bbas-section-title"><?php esc_html_e( 'Spam score distribution', 'botblocker-antispam' ); ?></h2>
						<div class="bbas-fs-sm bbas-muted bbas-mt-xs"><?php esc_html_e( 'Blocked spam by confidence bucket', 'botblocker-antispam' ); ?></div>
					</div>
				</div>
				<div class="bbas-chart-state" data-bbas-chart-loading="scores" role="status" hidden><?php esc_html_e( 'Loading chart data…', 'botblocker-antispam' ); ?></div>
				<div class="bbas-chart-state bbas-chart-state--error" data-bbas-chart-error="scores" role="alert" hidden>
					<span><?php esc_html_e( 'Chart data could not be loaded.', 'botblocker-antispam' ); ?></span>
					<button type="button" class="bbas-btn bbas-btn--ghost bbas-btn--sm" data-bbas-chart-retry="scores"><?php esc_html_e( 'Retry', 'botblocker-antispam' ); ?></button>
				</div>
				<div class="bbas-chart-box" data-bbas-chart-box="scores">
					<canvas id="bbas-chart-scores" width="640" height="260" role="img" aria-label="<?php esc_attr_e( 'Spam score distribution across five buckets', 'botblocker-antispam' ); ?>" data-bbas-chart="<?php echo esc_attr( (string) wp_json_encode( array( 'type' => 'bar', 'labels' => wp_list_pluck( $data['chart']['scores'], 'bucket' ), 'datasets' => array(
						array( 'label' => __( 'Spam events', 'botblocker-antispam' ), 'data' => wp_list_pluck( $data['chart']['scores'], 'count' ), 'color' => 'var(--bbas-violet)' ),
					) ) ) ); ?>"></canvas>
				</div>
				<div class="bbas-chart-state" data-bbas-chart-empty="scores" hidden><?php esc_html_e( 'No spam events in this period.', 'botblocker-antispam' ); ?></div>
				<div class="bbas-fs-xs bbas-muted bbas-mt-2" data-bbas-chart-note="scores" <?php echo $data['one_day'] ? '' : 'hidden'; ?>><?php esc_html_e( 'Only one day has data in this period.', 'botblocker-antispam' ); ?></div>
				<table class="bbas-sr-only" data-bbas-chart-sr="scores">
					<caption><?php esc_html_e( 'Spam score distribution across five buckets', 'botblocker-antispam' ); ?></caption>
					<thead><tr><th scope="col"><?php esc_html_e( 'Score bucket', 'botblocker-antispam' ); ?></th><th scope="col"><?php esc_html_e( 'Spam events', 'botblocker-antispam' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $data['chart']['sr']['scores'] as $antispam_score ) : ?>
						<tr><th scope="row"><?php echo esc_html( $antispam_score['bucket'] ); ?></th><td><?php echo esc_html( number_format_i18n( $antispam_score['count'] ) ); ?></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<?php else : ?>
			<div class="bbas-card bbas-card-pad bbas-mb-3h">
				<?php BotBlocker_UI::render_empty_state( __( 'No submissions in the selected period. Events appear after the first submission.', 'botblocker-antispam' ), 'chart', 'md' ); ?>
				<div class="bbas-ta-center bbas-mt-3">
					<?php BotBlocker_UI::render_button_link( BotBlocker_Nav::tab_url( 'surfaces' ), __( 'Check protected forms', 'botblocker-antispam' ), 'plug' ); ?>
				</div>
			</div>
		<?php endif; ?>

		<div class="bbas-grid bbas-grid--3 bbas-mb-3h">
			<?php
			BotBlocker_UI::render_quick_link( array( 'title' => __( 'Settings', 'botblocker-antispam' ), 'sub' => __( 'Detection, forms, thresholds', 'botblocker-antispam' ), 'icon' => 'gear', 'accent' => 'green', 'url' => BotBlocker_Nav::page_url( 'settings' ) ) );
			BotBlocker_UI::render_quick_link( array( 'title' => __( 'Logs', 'botblocker-antispam' ), 'sub' => __( 'Review and train the allowlist', 'botblocker-antispam' ), 'icon' => 'list', 'accent' => 'blue', 'url' => BotBlocker_Nav::page_url( 'logs' ) ) );
			BotBlocker_UI::render_quick_link( array( 'title' => __( 'Allow and block lists', 'botblocker-antispam' ), 'sub' => __( 'IPs, emails, domains, keywords', 'botblocker-antispam' ), 'icon' => 'ban', 'accent' => 'red', 'url' => BotBlocker_Nav::url( 'allowlist' ) ) );
			if ( BotBlocker_Settings_Schema::ai_ui_enabled() ) {
				BotBlocker_UI::render_quick_link( array( 'title' => __( 'AI service', 'botblocker-antispam' ), 'sub' => __( 'Connection, fallback, circuit breaker', 'botblocker-antispam' ), 'icon' => 'cpu', 'accent' => 'violet', 'url' => BotBlocker_Nav::url( 'ai_enabled' ) ) );
			}
			BotBlocker_UI::render_quick_link( array( 'title' => __( 'Tools', 'botblocker-antispam' ), 'sub' => __( 'Diagnostics and maintenance', 'botblocker-antispam' ), 'icon' => 'sliders', 'accent' => 'green', 'url' => BotBlocker_Nav::page_url( 'tools' ) ) );
			$antispam_docs = defined( 'BOTBLOCKER_URL_DOCS' ) && '' !== BOTBLOCKER_URL_DOCS ? BOTBLOCKER_URL_DOCS : 'https://wordpress.org/support/plugin/botblocker-antispam/';
			BotBlocker_UI::render_quick_link( array( 'title' => __( 'Documentation', 'botblocker-antispam' ), 'sub' => __( 'Guides and support', 'botblocker-antispam' ), 'icon' => 'book', 'accent' => 'blue', 'url' => $antispam_docs ) );
			?>
		</div>

		<div class="bbas-card bbas-card-pad" id="bbas-health">
			<div class="bbas-status-head">
				<div class="bbas-status-main">
					<?php BotBlocker_UI::render_gauge( (int) $antispam_health['score'], $antispam_health['label'] ); ?>
					<div class="bbas-fill">
						<h2 class="bbas-section-title bbas-fs-xl"><?php esc_html_e( 'Protection status', 'botblocker-antispam' ); ?></h2>
						<div class="bbas-muted bbas-mt-2 bbas-fs-sm bbas-max-desc"><?php esc_html_e( 'The score uses weighted checks.', 'botblocker-antispam' ); ?></div>
						<a class="bbas-link bbas-fs-sm bbas-mt-2" href="<?php echo esc_url( BotBlocker_Nav::page_url( 'tools', array( 'section' => 'diagnostics' ), 'diagnostics' ) ); ?>"><?php esc_html_e( 'How the score is calculated', 'botblocker-antispam' ); ?> <?php BotBlocker_UI::render_icon( 'arrowR', 'bbas-ico--xs' ); ?></a>
					</div>
				</div>
				<div class="bbas-status-stats">
					<div class="status-stat"><div class="bbas-stat bbas-stat--sm bbas-tx-green"><?php echo esc_html( (string) $antispam_health['active'] ); ?></div><div class="bbas-dim bbas-fs-xs bbas-mt-1"><?php esc_html_e( 'Active', 'botblocker-antispam' ); ?></div></div>
					<div class="status-stat"><div class="bbas-stat bbas-stat--sm"><?php echo esc_html( (string) $antispam_health['disabled'] ); ?></div><div class="bbas-dim bbas-fs-xs bbas-mt-1"><?php esc_html_e( 'Disabled', 'botblocker-antispam' ); ?></div></div>
					<div class="status-stat"><div class="bbas-stat bbas-stat--sm bbas-tx-amber"><?php echo esc_html( (string) $antispam_health['attention'] ); ?></div><div class="bbas-dim bbas-fs-xs bbas-mt-1"><?php esc_html_e( 'Attention', 'botblocker-antispam' ); ?></div></div>
				</div>
			</div>
			<div class="bbas-divider bbas-mt-4h"></div>
			<div class="bbas-statusgrid bbas-mt-4h">
				<?php foreach ( $antispam_health['groups'] as $antispam_group ) : ?>
					<div class="bbas-col bbas-g-1">
						<div class="bbas-fw-semibold bbas-fs-xs bbas-tx2 bbas-mb-2"><?php echo esc_html( $antispam_group['title'] ); ?></div>
						<?php foreach ( $antispam_group['items'] as $antispam_item ) : ?>
							<?php BotBlocker_UI::render_checklist_item( $antispam_item ); ?>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<?php if ( ! empty( $antispam_health['optional_groups'] ) ) : ?>
				<div class="bbas-divider bbas-mt-4h"></div>
				<div class="bbas-statusgrid bbas-mt-4h">
					<?php foreach ( $antispam_health['optional_groups'] as $antispam_group ) : ?>
						<div class="bbas-col bbas-g-1">
							<div class="bbas-fw-semibold bbas-fs-xs bbas-tx2 bbas-mb-2"><?php echo esc_html( $antispam_group['title'] ); ?></div>
							<?php foreach ( $antispam_group['items'] as $antispam_item ) : ?>
								<?php BotBlocker_UI::render_checklist_item( $antispam_item ); ?>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

	</div>

	<?php
	include_once BOTBLOCKER_PLUGIN_DIR . 'admin/templates/shared/sidebar.php';
	botblocker_render_sidebar();
	?>
</div>
<?php }
