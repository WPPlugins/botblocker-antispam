<?php
/**
 * Logs page.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the logs template.
 *
 * @param array $data View model.
 *
 * @package BotBlocker_AntiSpam
 */
function botblocker_render_logs( $data ) {

?>
<div class="bbas-pagehead">
	<?php
	BotBlocker_UI::render_pagehead_title(
		array(
			'title' => __( 'Logs', 'botblocker-antispam' ),
			'sub'   => __( 'Review what Antispam analyzed and train the allowlist', 'botblocker-antispam' ),
			'doc'   => 'logs',
			'badge' => $data['held'] > 0 ? array( sprintf( /* translators: %s: number of held submissions */ __( '%s held', 'botblocker-antispam' ), number_format_i18n( $data['held'] ) ), 'amber' ) : null,
		)
	);
	?>
	<div class="bbas-pagehead-actions">
		<?php BotBlocker_UI::render_button_link( $data['export_url'], __( 'Export CSV', 'botblocker-antispam' ), 'download' ); ?>
		<button type="button" class="bbas-btn" data-bbas-retrain><?php BotBlocker_UI::render_icon( 'refresh' ); ?><span><?php esc_html_e( 'Retrain classifier', 'botblocker-antispam' ); ?></span></button>
		<button type="button" class="bbas-btn bbas-btn--danger" data-bbas-open-clear><?php BotBlocker_UI::render_icon( 'trash' ); ?><span><?php esc_html_e( 'Clear logs', 'botblocker-antispam' ); ?></span></button>
	</div>
</div>

<div class="bbas-grid bbas-grid--4 bbas-mb-3h">
	<div class="bbas-card bbas-kpi"><div class="bbas-kpi-label"><?php esc_html_e( 'Spam (30d)', 'botblocker-antispam' ); ?></div><div class="bbas-kpi-n"><span class="bbas-stat bbas-tx-red"><?php echo esc_html( number_format_i18n( (int) $data['stats']['spam_count'] ) ); ?></span></div></div>
	<div class="bbas-card bbas-kpi"><div class="bbas-kpi-label"><?php esc_html_e( 'Legitimate (30d)', 'botblocker-antispam' ); ?></div><div class="bbas-kpi-n"><span class="bbas-stat bbas-tx-green"><?php echo esc_html( number_format_i18n( (int) $data['stats']['legit_count'] ) ); ?></span></div></div>
	<div class="bbas-card bbas-kpi"><div class="bbas-kpi-label"><?php esc_html_e( 'Held now', 'botblocker-antispam' ); ?></div><div class="bbas-kpi-n"><span class="bbas-stat bbas-tx-amber"><?php echo esc_html( number_format_i18n( $data['held'] ) ); ?></span></div></div>
	<div class="bbas-card bbas-kpi"><div class="bbas-kpi-label"><?php esc_html_e( 'Block rate (30d)', 'botblocker-antispam' ); ?></div><div class="bbas-kpi-n"><span class="bbas-stat bbas-tx-violet"><?php echo esc_html( number_format_i18n( (float) $data['stats']['block_rate'], 1 ) ); ?>%</span></div></div>
</div>

<form class="bbas-card bbas-card-pad bbas-mb-3h" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
	<input type="hidden" name="page" value="<?php echo esc_attr( BotBlocker_Nav::slug() . '-logs' ); ?>" />
	<input type="hidden" name="status" value="<?php echo esc_attr( $data['filters']['status'] ); ?>" data-bbas-status-input />
	<div class="bbas-row bbas-row--between bbas-row--wrap bbas-g-3 bbas-mb-3">
		<div class="bbas-seg" role="group" aria-label="<?php esc_attr_e( 'Status filter', 'botblocker-antispam' ); ?>">
			<?php
			$antispam_segments = array(
				'all'   => __( 'All', 'botblocker-antispam' ),
				'spam'  => __( 'Spam', 'botblocker-antispam' ),
				'legit' => __( 'Legitimate', 'botblocker-antispam' ),
				'held'  => __( 'Held', 'botblocker-antispam' ),
			);
			foreach ( $antispam_segments as $antispam_value => $antispam_label ) :
				?>
				<button type="button" class="bbas-seg-opt<?php echo $data['filters']['status'] === $antispam_value ? ' is-active' : ''; ?>" data-bbas-seg="<?php echo esc_attr( $antispam_value ); ?>"><?php echo esc_html( $antispam_label ); ?></button>
			<?php endforeach; ?>
		</div>
		<div class="bbas-row bbas-g-2 bbas-row--wrap">
			<label class="bbas-field bbas-m-0">
				<span class="bbas-field-label"><span><?php esc_html_e( 'Rows', 'botblocker-antispam' ); ?></span></span>
				<select class="bbas-input" name="per_page">
					<?php foreach ( array( 20, 50, 100 ) as $antispam_size ) : ?>
						<option value="<?php echo esc_attr( (string) $antispam_size ); ?>"<?php selected( $data['per_page'], $antispam_size ); ?>><?php echo esc_html( (string) $antispam_size ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<button type="submit" class="bbas-btn bbas-btn--pri"><?php BotBlocker_UI::render_icon( 'filter' ); ?><span><?php esc_html_e( 'Apply', 'botblocker-antispam' ); ?></span></button>
			<?php if ( $data['has_filters'] ) : ?>
				<a class="bbas-btn bbas-btn--ghost" href="<?php echo esc_url( BotBlocker_Nav::page_url( 'logs' ) ); ?>"><?php esc_html_e( 'Reset', 'botblocker-antispam' ); ?></a>
			<?php endif; ?>
		</div>
	</div>

	<div class="bbas-filter-grid">
		<label class="bbas-field bbas-m-0">
			<span class="bbas-field-label"><span><?php esc_html_e( 'Form', 'botblocker-antispam' ); ?></span></span>
			<select class="bbas-input" name="form">
				<option value=""><?php esc_html_e( 'All forms', 'botblocker-antispam' ); ?></option>
				<?php foreach ( $data['form_types'] as $antispam_type => $antispam_label ) : ?>
					<option value="<?php echo esc_attr( $antispam_type ); ?>"<?php selected( $data['filters']['form'], $antispam_type ); ?>><?php echo esc_html( $antispam_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label class="bbas-field bbas-m-0">
			<span class="bbas-field-label"><span><?php esc_html_e( 'Search', 'botblocker-antispam' ); ?></span></span>
			<input class="bbas-input" type="search" name="s" value="<?php echo esc_attr( $data['filters']['s'] ); ?>" placeholder="<?php esc_attr_e( 'Content, name, email or IP', 'botblocker-antispam' ); ?>" />
		</label>
		<label class="bbas-field bbas-m-0">
			<span class="bbas-field-label"><span><?php esc_html_e( 'From', 'botblocker-antispam' ); ?></span></span>
			<input class="bbas-input" type="date" name="from" value="<?php echo esc_attr( $data['filters']['from'] ); ?>" />
		</label>
		<label class="bbas-field bbas-m-0">
			<span class="bbas-field-label"><span><?php esc_html_e( 'To', 'botblocker-antispam' ); ?></span></span>
			<input class="bbas-input" type="date" name="to" value="<?php echo esc_attr( $data['filters']['to'] ); ?>" />
		</label>
	</div>
</form>

<?php if ( empty( $data['rows'] ) ) : ?>
	<div class="bbas-card bbas-card-pad">
		<?php if ( $data['has_filters'] ) : ?>
			<?php BotBlocker_UI::render_empty_state( __( 'No events match these filters.', 'botblocker-antispam' ), 'filter', 'md' ); ?>
			<div class="bbas-ta-center bbas-mt-3"><a class="bbas-btn" href="<?php echo esc_url( BotBlocker_Nav::page_url( 'logs' ) ); ?>"><?php esc_html_e( 'Reset filters', 'botblocker-antispam' ); ?></a></div>
		<?php else : ?>
			<?php BotBlocker_UI::render_empty_state( __( 'No submissions yet. Protection is active; events appear after the first submission.', 'botblocker-antispam' ), 'list', 'md' ); ?>
			<div class="bbas-ta-center bbas-mt-3"><?php BotBlocker_UI::render_button_link( BotBlocker_Nav::tab_url( 'surfaces' ), __( 'Check protected forms', 'botblocker-antispam' ), 'plug' ); ?></div>
		<?php endif; ?>
	</div>
<?php else : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="bbas-bulk-form">
		<input type="hidden" name="action" value="bbas_logs_bulk" />
		<input type="hidden" name="return_url" value="<?php echo esc_attr( ( is_ssl() ? 'https://' : 'http://' ) . ( isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '' ) . ( isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '' ) ); ?>" />
		<?php wp_nonce_field( 'bbas_logs_bulk', 'bbas_logs_nonce' ); ?>

		<div class="bbas-card bbas-card-pad bbas-bulkbar bbas-mb-2" hidden data-bbas-bulkbar>
			<div class="bbas-row bbas-row--between bbas-row--wrap bbas-g-2">
				<span><b data-bbas-selected-count>0</b> <?php esc_html_e( 'selected', 'botblocker-antispam' ); ?></span>
				<div class="bbas-row bbas-g-2 bbas-row--wrap">
					<select class="bbas-input" name="bulk_action" style="width:auto;">
						<option value="mark_spam"><?php esc_html_e( 'Mark spam', 'botblocker-antispam' ); ?></option>
						<option value="mark_legit"><?php esc_html_e( 'Mark legit and add to allowlist', 'botblocker-antispam' ); ?></option>
						<option value="delete"><?php esc_html_e( 'Delete', 'botblocker-antispam' ); ?></option>
					</select>
					<button type="submit" class="bbas-btn bbas-btn--pri" data-bbas-bulk-apply><?php esc_html_e( 'Apply', 'botblocker-antispam' ); ?></button>
					<button type="button" class="bbas-btn bbas-btn--ghost" data-bbas-clear-selection><?php esc_html_e( 'Clear selection', 'botblocker-antispam' ); ?></button>
				</div>
			</div>
		</div>

		<div class="bbas-card bbas-table-wrap">
			<table class="bbas-table bbas-table--logs">
				<caption class="screen-reader-text"><?php esc_html_e( 'Submission log', 'botblocker-antispam' ); ?></caption>
				<thead>
					<tr>
						<th scope="col" style="width:38px;"><input type="checkbox" data-bbas-select-all aria-label="<?php esc_attr_e( 'Select all rows on this page', 'botblocker-antispam' ); ?>" /></th>
						<th scope="col"><?php esc_html_e( 'Date', 'botblocker-antispam' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'botblocker-antispam' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Form', 'botblocker-antispam' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Author', 'botblocker-antispam' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Score', 'botblocker-antispam' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Method', 'botblocker-antispam' ); ?></th>
						<th scope="col"><?php esc_html_e( 'IP', 'botblocker-antispam' ); ?></th>
						<th scope="col" class="bbas-ta-right"><?php esc_html_e( 'Actions', 'botblocker-antispam' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $data['rows'] as $antispam_row ) : ?>
						<tr data-bbas-log-row="<?php echo esc_attr( (string) $antispam_row['id'] ); ?>">
							<td data-label="<?php esc_attr_e( 'Select', 'botblocker-antispam' ); ?>"><input type="checkbox" name="log_ids[]" value="<?php echo esc_attr( (string) $antispam_row['id'] ); ?>" data-bbas-row-check aria-label="<?php esc_attr_e( 'Select row', 'botblocker-antispam' ); ?>" /></td>
							<td data-label="<?php esc_attr_e( 'Date', 'botblocker-antispam' ); ?>"><time datetime="<?php echo esc_attr( $antispam_row['iso'] ); ?>"><?php echo esc_html( $antispam_row['date'] ); ?></time></td>
							<td data-label="<?php esc_attr_e( 'Status', 'botblocker-antispam' ); ?>">
								<?php BotBlocker_UI::render_chip( $antispam_row['is_spam'] ? __( 'Spam', 'botblocker-antispam' ) : __( 'Legit', 'botblocker-antispam' ), $antispam_row['is_spam'] ? 'red' : 'green' ); ?>
								<?php if ( $antispam_row['reviewed'] ) : ?><span class="bbas-dim bbas-fs-2xs"><?php esc_html_e( 'Reviewed', 'botblocker-antispam' ); ?></span><?php endif; ?>
								<?php if ( $antispam_row['held'] ) : ?><span class="bbas-dim bbas-fs-2xs"><?php esc_html_e( 'Held', 'botblocker-antispam' ); ?></span><?php endif; ?>
							</td>
							<td data-label="<?php esc_attr_e( 'Form', 'botblocker-antispam' ); ?>"><?php BotBlocker_UI::render_chip( $antispam_row['form'], 'blue' ); ?></td>
							<td data-label="<?php esc_attr_e( 'Author', 'botblocker-antispam' ); ?>">
								<div><?php echo esc_html( '' !== $antispam_row['author'] ? $antispam_row['author'] : __( 'Unknown', 'botblocker-antispam' ) ); ?></div>
								<div class="bbas-dim bbas-fs-2xs"><?php echo esc_html( $antispam_row['email'] ); ?></div>
							</td>
							<td data-label="<?php esc_attr_e( 'Score', 'botblocker-antispam' ); ?>">
								<div class="bbas-row bbas-g-2"><span class="bbas-mono bbas-fs-xs"><?php echo esc_html( (string) (int) round( $antispam_row['score'] * 100 ) ); ?></span><span class="bbas-progress bbas-fill"><span class="bbas-progress-bar" style="width:<?php echo esc_attr( (string) min( 100, max( 0, (int) round( $antispam_row['score'] * 100 ) ) ) ); ?>%;"></span></span></div>
							</td>
							<td data-label="<?php esc_attr_e( 'Method', 'botblocker-antispam' ); ?>"><?php BotBlocker_UI::render_chip( $antispam_row['method'], 'violet' ); ?></td>
							<td data-label="<?php esc_attr_e( 'IP', 'botblocker-antispam' ); ?>"><code class="bbas-mono bbas-fs-2xs"><?php echo esc_html( $antispam_row['ip'] ); ?></code> <?php BotBlocker_UI::render_copy_button( $antispam_row['ip'], __( 'Copy IP address', 'botblocker-antispam' ) ); ?></td>
							<td data-label="<?php esc_attr_e( 'Actions', 'botblocker-antispam' ); ?>" class="bbas-ta-right">
								<div class="bbas-row bbas-g-1" style="justify-content:flex-end;">
									<button type="button" class="bbas-btn bbas-btn--ghost bbas-btn--icon" data-bbas-details="<?php echo esc_attr( (string) $antispam_row['id'] ); ?>" aria-label="<?php esc_attr_e( 'Details', 'botblocker-antispam' ); ?>"><?php BotBlocker_UI::render_icon( 'eye' ); ?></button>
									<button type="button" class="bbas-btn bbas-btn--ghost bbas-btn--icon" data-bbas-review="<?php echo esc_attr( (string) $antispam_row['id'] ); ?>" data-verdict="legit" aria-label="<?php esc_attr_e( 'Not spam', 'botblocker-antispam' ); ?>"><?php BotBlocker_UI::render_icon( 'check', 'bbas-ico--sm bbas-tx-green' ); ?></button>
									<button type="button" class="bbas-btn bbas-btn--ghost bbas-btn--icon" data-bbas-review="<?php echo esc_attr( (string) $antispam_row['id'] ); ?>" data-verdict="spam" aria-label="<?php esc_attr_e( 'Mark spam', 'botblocker-antispam' ); ?>"><?php BotBlocker_UI::render_icon( 'ban', 'bbas-ico--sm bbas-tx-red' ); ?></button>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<div class="bbas-row bbas-row--between bbas-row--wrap bbas-mt-3">
			<span class="bbas-dim bbas-fs-xs"><?php echo esc_html( sprintf( /* translators: 1: shown rows, 2: total rows */ __( 'Showing %1$s of %2$s events', 'botblocker-antispam' ), number_format_i18n( count( $data['rows'] ) ), number_format_i18n( $data['total'] ) ) ); ?></span>
			<?php if ( $data['pages'] > 1 ) : ?>
				<nav class="bbas-pager" aria-label="<?php esc_attr_e( 'Log pagination', 'botblocker-antispam' ); ?>">
					<?php
					foreach ( $data['window'] as $antispam_page ) :
						if ( '...' === $antispam_page ) :
							?>
							<span class="bbas-dim">&hellip;</span>
							<?php
						else :
							$antispam_url = BotBlocker_Nav::page_url( 'logs', array_merge( array_filter( $data['filter_args'] ), array( 'paged' => $antispam_page ) ) );
							?>
							<a class="bbas-btn bbas-btn--sm<?php echo (int) $antispam_page === (int) $data['paged'] ? ' bbas-btn--pri' : ' bbas-btn--ghost'; ?>" href="<?php echo esc_url( $antispam_url ); ?>"<?php echo (int) $antispam_page === (int) $data['paged'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( (string) $antispam_page ); ?></a>
							<?php
						endif;
					endforeach;
					?>
				</nav>
			<?php endif; ?>
		</div>
	</form>
<?php endif; ?>

<div class="bbas-modal-overlay" id="bbas-log-modal" hidden>
	<div class="bbas-modal" role="dialog" aria-modal="true" aria-labelledby="bbas-log-modal-title" style="max-width:780px;">
		<div class="bbas-modal-header">
			<h2 class="bbas-modal-title" id="bbas-log-modal-title"><?php esc_html_e( 'Log details', 'botblocker-antispam' ); ?></h2>
			<button type="button" class="bbas-modal-close" data-bbas-close aria-label="<?php esc_attr_e( 'Close', 'botblocker-antispam' ); ?>"><?php BotBlocker_UI::render_icon( 'x' ); ?></button>
		</div>
		<div class="bbas-modal-body" id="bbas-log-modal-body">
			<p class="bbas-dim"><?php esc_html_e( 'Loading…', 'botblocker-antispam' ); ?></p>
		</div>
		<div class="bbas-modal-footer">
			<button type="button" class="bbas-btn" data-bbas-close><?php esc_html_e( 'Close', 'botblocker-antispam' ); ?></button>
			<button type="button" class="bbas-btn" data-bbas-modal-review="legit"><?php esc_html_e( 'Not spam', 'botblocker-antispam' ); ?></button>
			<button type="button" class="bbas-btn bbas-btn--danger" data-bbas-modal-review="spam"><?php esc_html_e( 'Spam', 'botblocker-antispam' ); ?></button>
		</div>
	</div>
</div>

<div class="bbas-modal-overlay" id="bbas-clear-modal" hidden>
	<div class="bbas-modal bbas-modal--sm" role="dialog" aria-modal="true" aria-labelledby="bbas-clear-title">
		<div class="bbas-modal-header">
			<h2 class="bbas-modal-title" id="bbas-clear-title"><?php esc_html_e( 'Clear logs', 'botblocker-antispam' ); ?></h2>
			<button type="button" class="bbas-modal-close" data-bbas-close aria-label="<?php esc_attr_e( 'Close', 'botblocker-antispam' ); ?>"><?php BotBlocker_UI::render_icon( 'x' ); ?></button>
		</div>
		<div class="bbas-modal-body">
			<label class="bbas-check"><input type="radio" name="bbas_clear_mode" value="older" checked /> <?php esc_html_e( 'Older than', 'botblocker-antispam' ); ?> <input class="bbas-input" type="number" min="1" max="3650" value="90" data-bbas-clear-days style="width:90px;" /> <?php esc_html_e( 'days', 'botblocker-antispam' ); ?></label>
			<label class="bbas-check"><input type="radio" name="bbas_clear_mode" value="all" /> <?php esc_html_e( 'All logs', 'botblocker-antispam' ); ?></label>
			<p class="bbas-alert bbas-alert--danger bbas-mt-3"><?php esc_html_e( 'This cannot be undone. Settings and allowlists are kept.', 'botblocker-antispam' ); ?></p>
		</div>
		<div class="bbas-modal-footer">
			<button type="button" class="bbas-btn bbas-btn--ghost" data-bbas-close><?php esc_html_e( 'Cancel', 'botblocker-antispam' ); ?></button>
			<button type="button" class="bbas-btn bbas-btn--danger" data-bbas-clear-submit><?php esc_html_e( 'Delete logs', 'botblocker-antispam' ); ?></button>
		</div>
	</div>
</div>
<?php }
