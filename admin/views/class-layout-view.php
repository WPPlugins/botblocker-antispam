<?php
/**
 * Admin layout renderer.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Layout view.
 */
final class BotBlocker_Layout_View {

	/**
	 * Render a page inside the shell.
	 *
	 * @param string $page Page id.
	 * @param array  $data View model.
	 */
	public static function render( $page, $data ) {
		$sprite = require BOTBLOCKER_PLUGIN_DIR . 'admin/templates/shared/icons-sprite.php';
		$sprite();

		$settings_layout = 'settings' === $page;
		?>
		<div class="bbas-app">
			<?php
			include_once BOTBLOCKER_PLUGIN_DIR . 'admin/templates/shared/header.php';
			botblocker_render_header();
			?>
			<div class="bbas-content<?php echo $settings_layout ? ' bbas-content--settings' : ''; ?>">
				<div class="bbas-wrap<?php echo $settings_layout ? ' bbas-wrap--settings' : ''; ?>">
					<section class="bbas-page" data-page="<?php echo esc_attr( $page ); ?>">
						<?php
						$template = BOTBLOCKER_PLUGIN_DIR . 'admin/templates/' . $page . '.php';
						if ( file_exists( $template ) ) {
							include_once $template;
							$renderer = 'botblocker_render_' . str_replace( '-', '_', $page );
							if ( function_exists( $renderer ) ) {
								$renderer( $data );
							}
						}
						?>
					</section>
				</div>
			</div>
			<?php include BOTBLOCKER_PLUGIN_DIR . 'admin/templates/shared/command-palette.php'; ?>
		</div>
		<?php
		include BOTBLOCKER_PLUGIN_DIR . 'admin/templates/shared/modals.php';
	}
}
