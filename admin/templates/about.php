<?php
/**
 * About page.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the about template.
 *
 * @param array $data View model.
 *
 * @package BotBlocker_AntiSpam
 */
function botblocker_render_about( $data ) {

	?>
<div class="bbas-pagehead">
	<?php
	BotBlocker_UI::render_pagehead_title(
		array(
			'title' => __( 'About Antispam by BotBlocker', 'botblocker-antispam' ),
			'sub'   => __( 'Multi-layer spam protection for WordPress forms', 'botblocker-antispam' ),
			'doc'   => 'about',
		)
	);
	?>
	<div class="bbas-pagehead-actions">
		<?php BotBlocker_UI::render_button_link( BotBlocker_Nav::page_url( 'tools', array( 'section' => 'diagnostics' ), 'diagnostics' ), __( 'System diagnostics', 'botblocker-antispam' ), 'gauge' ); ?>
	</div>
</div>

<div class="bbas-card bbas-hero bbas-mb-3h">
	<div class="bbas-hero-main">
		<span class="bbas-tx-green"><?php BotBlocker_UI::render_icon( 'shieldCheck', 'bbas-ico--lg' ); ?></span>
		<div class="bbas-fill">
			<div class="bbas-hero-title"><?php esc_html_e( 'Quiet, local-first spam protection', 'botblocker-antispam' ); ?></div>
			<div class="bbas-hero-sub"><?php esc_html_e( 'Honeypot, timing, signed tokens, proof of work, heuristics, rate limiting and lists. Detection works locally, without external services.', 'botblocker-antispam' ); ?></div>
		</div>
	</div>
	<div class="bbas-hero-actions">
		<?php BotBlocker_UI::render_button_link( $data['urls']['product'], __( 'Product page', 'botblocker-antispam' ), 'external', 'pri', true ); ?>
	</div>
</div>

<h2 class="bbas-section-title bbas-fs-lg bbas-mb-3"><?php esc_html_e( 'Protection layers', 'botblocker-antispam' ); ?></h2>
<div class="bbas-grid bbas-grid--4 bbas-mb-4h">
	<?php
	$antispam_layers = array(
		array( __( 'Honeypot', 'botblocker-antispam' ), __( 'Hidden field that only bots fill in.', 'botblocker-antispam' ), 'eye' ),
		array( __( 'Timing', 'botblocker-antispam' ), __( 'Rejects submissions faster than a human can type.', 'botblocker-antispam' ), 'clock' ),
		array( __( 'Signed tokens', 'botblocker-antispam' ), __( 'Binds a submission to the page that rendered it.', 'botblocker-antispam' ), 'key' ),
		array( __( 'Proof of work', 'botblocker-antispam' ), __( 'Small local computation that costs bots time.', 'botblocker-antispam' ), 'bolt' ),
		array( __( 'Heuristics', 'botblocker-antispam' ), __( 'Links, keywords, duplicates and disposable email.', 'botblocker-antispam' ), 'chart' ),
		array( __( 'Rate limiting', 'botblocker-antispam' ), __( 'Limits repeated submissions per visitor and form.', 'botblocker-antispam' ), 'traffic' ),
		array( __( 'Allow and block lists', 'botblocker-antispam' ), __( 'Hard decisions for IPs, emails, domains and keywords.', 'botblocker-antispam' ), 'ban' ),
	);
	if ( BotBlocker_Settings_Schema::ai_ui_enabled() ) {
		$antispam_layers[] = array( __( 'AI service (optional)', 'botblocker-antispam' ), __( 'External analysis for ambiguous submissions only.', 'botblocker-antispam' ), 'cpu' );
	}
	foreach ( $antispam_layers as $antispam_layer ) :
		?>
		<div class="bbas-card bbas-card-pad">
			<span class="bbas-ql-ic bbas-acc-blue"><?php BotBlocker_UI::render_icon( $antispam_layer[2], 'bbas-ico--md' ); ?></span>
			<div class="bbas-fw-bold bbas-mt-2"><?php echo esc_html( $antispam_layer[0] ); ?></div>
			<div class="bbas-dim bbas-fs-xs bbas-mt-1"><?php echo esc_html( $antispam_layer[1] ); ?></div>
		</div>
	<?php endforeach; ?>
</div>

<div class="bbas-grid bbas-grid--2 bbas-mb-3h">
	<div class="bbas-card bbas-card-pad">
		<h2 class="bbas-section-title bbas-fs-md bbas-tx bbas-mb-3"><?php esc_html_e( 'Integrations', 'botblocker-antispam' ); ?></h2>
		<p class="bbas-dim bbas-fs-sm bbas-mb-3"><?php esc_html_e( 'Detected plugins are shown for information only. Nothing is enabled automatically.', 'botblocker-antispam' ); ?></p>
		<div class="bbas-col bbas-g-2">
			<?php foreach ( $data['integrations'] as $antispam_integration ) : ?>
				<div class="bbas-row bbas-row--between">
					<span class="bbas-fs-sm"><?php echo esc_html( $antispam_integration['name'] ); ?></span>
					<?php BotBlocker_UI::render_chip( $antispam_integration['detected'] ? __( 'Detected', 'botblocker-antispam' ) : __( 'Not detected', 'botblocker-antispam' ), $antispam_integration['detected'] ? 'green' : 'blue' ); ?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="bbas-card bbas-card-pad">
		<h2 class="bbas-section-title bbas-fs-md bbas-tx bbas-mb-3"><?php esc_html_e( 'Support', 'botblocker-antispam' ); ?></h2>
		<div class="bbas-col bbas-g-2">
			<a class="bbas-ql bbas-card" href="<?php echo esc_url( $data['urls']['support'] ); ?>" target="_blank" rel="noopener noreferrer">
				<span class="bbas-ql-ic bbas-acc-blue"><?php BotBlocker_UI::render_icon( 'headset', 'bbas-ico--md' ); ?></span>
				<span class="bbas-ql-body"><span class="bbas-ql-title"><?php esc_html_e( 'WordPress.org support', 'botblocker-antispam' ); ?></span><span class="bbas-ql-sub"><?php esc_html_e( 'Ask a question or report a problem', 'botblocker-antispam' ); ?></span></span>
			</a>
			<a class="bbas-ql bbas-card" href="<?php echo esc_url( $data['urls']['review'] ); ?>" target="_blank" rel="noopener noreferrer">
				<span class="bbas-ql-ic bbas-acc-amber"><?php BotBlocker_UI::render_icon( 'star', 'bbas-ico--md' ); ?></span>
				<span class="bbas-ql-body"><span class="bbas-ql-title"><?php esc_html_e( 'Leave a review', 'botblocker-antispam' ); ?></span><span class="bbas-ql-sub"><?php esc_html_e( 'Only if the plugin earned it', 'botblocker-antispam' ); ?></span></span>
			</a>
			<a class="bbas-ql bbas-card" href="<?php echo esc_url( $data['urls']['product'] ); ?>" target="_blank" rel="noopener noreferrer">
				<span class="bbas-ql-ic bbas-acc-violet"><?php BotBlocker_UI::render_icon( 'external', 'bbas-ico--md' ); ?></span>
				<span class="bbas-ql-body"><span class="bbas-ql-title"><?php esc_html_e( 'GLOBUS.studio', 'botblocker-antispam' ); ?></span><span class="bbas-ql-sub"><?php esc_html_e( 'Studio and product information', 'botblocker-antispam' ); ?></span></span>
			</a>
		</div>
		<div class="bbas-divider bbas-mt-3h"></div>
		<div class="bbas-kv bbas-mt-2"><span class="bbas-muted"><?php esc_html_e( 'Plugin version', 'botblocker-antispam' ); ?></span><b class="bbas-mono"><?php echo esc_html( $data['version'] ); ?></b></div>
		<div class="bbas-mt-2"><a class="bbas-link bbas-fs-xs" href="<?php echo esc_url( BotBlocker_Nav::page_url( 'tools', array( 'section' => 'diagnostics' ), 'diagnostics' ) ); ?>"><?php esc_html_e( 'Environment details live in Tools → Diagnostics', 'botblocker-antispam' ); ?> <?php BotBlocker_UI::render_icon( 'arrowR', 'bbas-ico--xs' ); ?></a></div>
	</div>
</div>

<div class="bbas-card bbas-card-pad">
	<h2 class="bbas-section-title bbas-fs-md bbas-tx bbas-mb-3"><?php esc_html_e( 'Credits and licenses', 'botblocker-antispam' ); ?></h2>
	<p class="bbas-dim bbas-fs-sm"><?php esc_html_e( 'Bundled libraries are loaded locally, never from a CDN: Chart.js (MIT), Toastify JS (MIT). Interface icons are original stroke icons. The wordmark uses the OFL-licensed Manrope typeface converted to outlines.', 'botblocker-antispam' ); ?></p>
	<p class="bbas-dim bbas-fs-xs bbas-mt-2"><?php esc_html_e( 'Antispam by BotBlocker is licensed under GPL v3.', 'botblocker-antispam' ); ?></p>
</div>
<?php }
