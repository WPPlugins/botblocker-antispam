<?php
/**
 * Single source of truth for settings groups, fields, sanitizing and search.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings schema.
 */
final class BotBlocker_Settings_Schema {

	/**
	 * Cached groups.
	 *
	 * @var array|null
	 */
	private static $groups = null;

	/**
	 * All settings defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return BotBlocker_Settings::instance()->get_defaults();
	}

	/**
	 * Group/tab/field tree.
	 *
	 * @return array
	 */
	public static function groups() {
		if ( null !== self::$groups ) {
			return self::$groups;
		}

		self::$groups = array(
			array(
				'id'    => 'protection',
				'title' => __( 'Protection', 'botblocker-antispam' ),
				'icon'  => 'shield',
				'items' => array(
					array(
						'id'    => 'layers',
						'label' => __( 'Layers', 'botblocker-antispam' ),
						'icon'  => 'shieldCheck',
						'simple'=> true,
						'info'  => array(
							'icon'        => 'settings-protection-layers.svg',
							'description' => __( 'Local detection layers form the first line of defence. Every layer adds evidence, while hard blocks always win.', 'botblocker-antispam' ),
							'notes'       => array(
								array( 'type' => 'warning', 'text' => __( 'Turning the master switch off stops analysis and logging completely.', 'botblocker-antispam' ) ),
							),
							'doc'         => 'layers',
						),
						'sections' => array(
							array(
								'title'  => __( 'Master', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'enabled', __( 'Protection enabled', 'botblocker-antispam' ), __( 'Master switch for detection and logging.', 'botblocker-antispam' ) ),
								),
							),
							array(
								'title'  => __( 'Bot traps', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'honeypot_enabled', __( 'Honeypot field', 'botblocker-antispam' ), __( 'Adds a hidden field that only bots fill in.', 'botblocker-antispam' ) ),
									self::toggle( 'timing_enabled', __( 'Submission timing', 'botblocker-antispam' ), __( 'Rejects submissions sent faster than a human can type.', 'botblocker-antispam' ) ),
									self::number( 'timing_threshold', __( 'Minimum time', 'botblocker-antispam' ), 1, 30, 0.1, __( 'sec', 'botblocker-antispam' ), __( 'A form filled faster than this is treated as suspicious.', 'botblocker-antispam' ), array( 'timing_enabled' => true ) ),
									self::toggle( 'js_check_enabled', __( 'JavaScript check', 'botblocker-antispam' ), __( 'Bots that do not execute JavaScript fail this check.', 'botblocker-antispam' ) ),
									self::toggle( 'token_required', __( 'Require signed token', 'botblocker-antispam' ), __( 'Rejects form submissions without a valid signed token. Trackbacks, XML-RPC and REST API requests are not affected. Custom themes must render the token field.', 'botblocker-antispam' ) ),
									self::toggle( 'challenge_enabled', __( 'Proof of work', 'botblocker-antispam' ), __( 'Adds a small local computation challenge before submission.', 'botblocker-antispam' ) ),
									self::number( 'challenge_difficulty', __( 'Challenge difficulty', 'botblocker-antispam' ), 1, 5, 1, __( 'level', 'botblocker-antispam' ), __( 'Higher levels need more client work and slow bots down.', 'botblocker-antispam' ), array( 'challenge_enabled' => true ) ),
								),
							),
							array(
								'title'  => __( 'Content analysis', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'heuristic_enabled', __( 'Heuristics', 'botblocker-antispam' ), __( 'Scores links, keywords, repeated content and other spam signals.', 'botblocker-antispam' ) ),
									self::number( 'heuristic_threshold', __( 'Heuristic threshold', 'botblocker-antispam' ), 0.05, 1, 0.05, '', __( 'Submissions at or above this score are classified as spam.', 'botblocker-antispam' ), array( 'heuristic_enabled' => true ) ),
								),
							),
						),
					),
					array(
						'id'    => 'thresholds',
						'label' => __( 'Thresholds', 'botblocker-antispam' ),
						'icon'  => 'sliders',
						'simple'=> false,
						'info'  => array(
							'icon'        => 'settings-thresholds.svg',
							'description' => __( 'Per-form score thresholds. Higher values are stricter. An empty per-form value inherits the global threshold where the integration supports it.', 'botblocker-antispam' ),
							'notes'       => array(
								array( 'type' => 'info', 'text' => __( 'The global threshold lives on the Layers tab and is not duplicated here.', 'botblocker-antispam' ) ),
							),
							'doc'         => 'thresholds',
						),
						'sections' => array(
							array(
								'title'  => __( 'Per form', 'botblocker-antispam' ),
								'fields' => array(
									self::inheritable( self::number( 'threshold_comment', __( 'Comments', 'botblocker-antispam' ), 0.05, 1, 0.05, '', __( 'Lower catches more but may hold legitimate messages.', 'botblocker-antispam' ) ) ),
									self::inheritable( self::number( 'threshold_registration', __( 'Registration', 'botblocker-antispam' ), 0.05, 1, 0.05, '', __( 'Account sign-ups are usually high value; keep this fairly strict.', 'botblocker-antispam' ) ) ),
									self::inheritable( self::number( 'threshold_cf7', __( 'Contact Form 7', 'botblocker-antispam' ), 0.05, 1, 0.05, '', __( 'Applies to all Contact Form 7 forms.', 'botblocker-antispam' ) ) ),
									self::inheritable( self::number( 'threshold_wpforms', __( 'WPForms', 'botblocker-antispam' ), 0.05, 1, 0.05, '', __( 'Applies to all WPForms forms.', 'botblocker-antispam' ) ) ),
									self::inheritable( self::number( 'threshold_external', __( 'Other integrations', 'botblocker-antispam' ), 0.05, 1, 0.05, '', __( 'Elementor, Gravity Forms, Ninja Forms, Fluent Forms, Forminator and custom forms.', 'botblocker-antispam' ) ) ),
								),
							),
						),
					),
				),
			),
			array(
				'id'    => 'forms',
				'title' => __( 'Forms', 'botblocker-antispam' ),
				'icon'  => 'plug',
				'items' => array(
					array(
						'id'    => 'surfaces',
						'label' => __( 'Protected forms', 'botblocker-antispam' ),
						'icon'  => 'plug',
						'simple'=> true,
						'info'  => array(
							'icon'        => 'settings-forms.svg',
							'description' => __( 'Choose which submission surfaces are analyzed. Disabled surfaces are invisible to the plugin.', 'botblocker-antispam' ),
							'notes'       => array(),
							'doc'         => 'surfaces',
						),
						'sections' => array(
							array(
								'title'  => __( 'WordPress', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'protect_comments', __( 'Comments', 'botblocker-antispam' ), __( 'Checks comment submissions before they are stored.', 'botblocker-antispam' ) ),
									self::toggle( 'protect_registration', __( 'User registration', 'botblocker-antispam' ), __( 'Checks new account registrations.', 'botblocker-antispam' ) ),
									self::toggle( 'protect_rest', __( 'REST comments', 'botblocker-antispam' ), __( 'Covers block editor and REST API comment submissions.', 'botblocker-antispam' ) ),
									self::toggle( 'protect_xmlrpc', __( 'XML-RPC comments', 'botblocker-antispam' ), __( 'Covers legacy XML-RPC comment endpoints.', 'botblocker-antispam' ) ),
									self::toggle( 'protect_trackback', __( 'Trackbacks and pingbacks', 'botblocker-antispam' ), __( 'Blocks automated trackback and pingback spam.', 'botblocker-antispam' ) ),
								),
							),
							array(
								'title'  => __( 'Form plugins', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'protect_cf7', __( 'Contact Form 7', 'botblocker-antispam' ), __( 'Hooks into Contact Form 7 submissions.', 'botblocker-antispam' ) ),
									self::toggle( 'protect_wpforms', __( 'WPForms', 'botblocker-antispam' ), __( 'Hooks into WPForms submissions.', 'botblocker-antispam' ) ),
									self::toggle( 'protect_elementor', __( 'Elementor Forms', 'botblocker-antispam' ), __( 'Hooks into Elementor Pro form submissions.', 'botblocker-antispam' ) ),
									self::toggle( 'protect_gravity', __( 'Gravity Forms', 'botblocker-antispam' ), __( 'Hooks into Gravity Forms submissions.', 'botblocker-antispam' ) ),
									self::toggle( 'protect_ninja', __( 'Ninja Forms', 'botblocker-antispam' ), __( 'Hooks into Ninja Forms submissions.', 'botblocker-antispam' ) ),
									self::toggle( 'protect_fluent', __( 'Fluent Forms', 'botblocker-antispam' ), __( 'Hooks into Fluent Forms submissions.', 'botblocker-antispam' ) ),
									self::toggle( 'protect_forminator', __( 'Forminator', 'botblocker-antispam' ), __( 'Hooks into Forminator submissions.', 'botblocker-antispam' ) ),
								),
							),
							array(
								'title'  => __( 'Commerce and community', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'protect_woocommerce', __( 'WooCommerce checkout', 'botblocker-antispam' ), __( 'Checks classic and block checkout orders.', 'botblocker-antispam' ) ),
									self::toggle( 'protect_bbpress', __( 'bbPress', 'botblocker-antispam' ), __( 'Checks bbPress topics and replies.', 'botblocker-antispam' ) ),
									self::toggle( 'protect_buddypress', __( 'BuddyPress', 'botblocker-antispam' ), __( 'Checks BuddyPress activity and messages.', 'botblocker-antispam' ) ),
									self::toggle( 'protect_newsletter', __( 'Newsletter', 'botblocker-antispam' ), __( 'Checks Newsletter plugin sign-ups.', 'botblocker-antispam' ) ),
								),
							),
							array(
								'title'  => __( 'Custom forms', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'custom_form_enabled', __( 'Custom form API', 'botblocker-antispam' ), __( 'Enables the filter_custom_form integration for your own forms.', 'botblocker-antispam' ) ),
								),
							),
						),
					),
					array(
						'id'    => 'actions',
						'label' => __( 'Spam actions', 'botblocker-antispam' ),
						'icon'  => 'ban',
						'simple'=> true,
						'info'  => array(
							'icon'        => 'settings-actions.svg',
							'description' => __( 'What happens after a submission is classified as spam.', 'botblocker-antispam' ),
							'notes'       => array(
								array( 'type' => 'info', 'text' => __( 'Discard silently hides the error from the bot. Hold keeps the submission for manual review.', 'botblocker-antispam' ) ),
							),
							'doc'         => 'actions',
						),
						'sections' => array(
							array(
								'title'  => __( 'Global', 'botblocker-antispam' ),
								'fields' => array(
									self::select( 'spam_action', __( 'Default action', 'botblocker-antispam' ), array( 'spam' => __( 'Mark as spam', 'botblocker-antispam' ), 'discard' => __( 'Silently discard', 'botblocker-antispam' ) ), __( 'Used by integrations that do not define their own action.', 'botblocker-antispam' ) ),
								),
							),
							array(
								'title'  => __( 'Per form', 'botblocker-antispam' ),
								'fields' => array(
									self::action_select( 'action_comment', __( 'Comments', 'botblocker-antispam' ) ),
									self::action_select( 'action_registration', __( 'Registration', 'botblocker-antispam' ), __( 'Registration has no pending state, so it is always blocked.', 'botblocker-antispam' ) ),
									self::action_select( 'action_cf7', __( 'Contact Form 7', 'botblocker-antispam' ), __( 'There is no moderation queue here, so Hold blocks the submission.', 'botblocker-antispam' ) ),
									self::action_select( 'action_wpforms', __( 'WPForms', 'botblocker-antispam' ), __( 'There is no moderation queue here, so Hold blocks the submission.', 'botblocker-antispam' ) ),
									self::action_select( 'action_external', __( 'Other integrations', 'botblocker-antispam' ), __( 'There is no moderation queue here, so Hold blocks the submission.', 'botblocker-antispam' ) ),
								),
							),
						),
					),
				),
			),
			array(
				'id'    => 'traffic',
				'title' => __( 'Traffic', 'botblocker-antispam' ),
				'icon'  => 'traffic',
				'items' => array(
					array(
						'id'    => 'rate-limit',
						'label' => __( 'Rate limiting', 'botblocker-antispam' ),
						'icon'  => 'traffic',
						'simple'=> true,
						'info'  => array(
							'icon'        => 'settings-rate-limit.svg',
							'description' => __( 'Limits submissions per form, IP address, email and request fingerprint.', 'botblocker-antispam' ),
							'notes'       => array(),
							'doc'         => 'rate-limit',
						),
						'sections' => array(
							array(
								'title'  => __( 'Limits', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'rate_limit_enabled', __( 'Rate limiting enabled', 'botblocker-antispam' ), __( 'Rejects repeated submissions inside the window.', 'botblocker-antispam' ) ),
									self::toggle( 'rate_limit_bypass_logged_in', __( 'Skip logged-in users', 'botblocker-antispam' ), __( 'Trusted logged-in visitors are not rate limited.', 'botblocker-antispam' ) ),
								),
							),
							array(
								'title'  => __( 'Window', 'botblocker-antispam' ),
								'fields' => array(
									self::number( 'rate_limit_attempts', __( 'Allowed attempts', 'botblocker-antispam' ), 1, 1000, 1, '', __( 'Number of submissions allowed inside the window.', 'botblocker-antispam' ) ),
									self::number( 'rate_limit_window', __( 'Window length', 'botblocker-antispam' ), 60, 86400, 60, __( 'sec', 'botblocker-antispam' ), __( 'The counting period for each visitor.', 'botblocker-antispam' ) ),
									self::number( 'rate_limit_block', __( 'Block duration', 'botblocker-antispam' ), 60, 86400, 60, __( 'sec', 'botblocker-antispam' ), __( 'How long a visitor is blocked after exceeding the limit.', 'botblocker-antispam' ) ),
								),
							),
						),
					),
				),
			),
			array(
				'id'    => 'rules',
				'title' => __( 'Rules', 'botblocker-antispam' ),
				'icon'  => 'list',
				'items' => array(
					array(
						'id'    => 'lists',
						'label' => __( 'Allow and block lists', 'botblocker-antispam' ),
						'icon'  => 'list',
						'simple'=> false,
						'info'  => array(
							'icon'        => 'settings-lists.svg',
							'description' => __( 'Hard decisions. The allowlist wins over the blocklist where a matcher supports both.', 'botblocker-antispam' ),
							'notes'       => array(
								array( 'type' => 'warning', 'text' => __( 'DNSBL lookups send the visitor IP to third-party DNS servers. They fail open when a resolver is unavailable.', 'botblocker-antispam' ) ),
							),
							'doc'         => 'lists',
						),
						'sections' => array(
							array(
								'title'  => __( 'Allowlist', 'botblocker-antispam' ),
								'fields' => array(
									self::textarea( 'allowlist', __( 'Always allow', 'botblocker-antispam' ), __( 'One entry per line: IP address, email, domain or exact author name.', 'botblocker-antispam' ), 'list' ),
								),
							),
							array(
								'title'  => __( 'Blocklist', 'botblocker-antispam' ),
								'fields' => array(
									self::textarea( 'blocklist', __( 'Always block', 'botblocker-antispam' ), __( 'One entry per line: IP address, email, domain, exact author name or whole word in the comment.', 'botblocker-antispam' ), 'list' ),
								),
							),
							array(
								'title'  => __( 'Content rules', 'botblocker-antispam' ),
								'fields' => array(
									self::textarea( 'spam_keywords', __( 'Spam keywords', 'botblocker-antispam' ), __( 'One keyword or phrase per line. Matching is case-insensitive.', 'botblocker-antispam' ), 'list' ),
									self::textarea( 'spam_domains', __( 'Spam domains', 'botblocker-antispam' ), __( 'One domain per line. Links to these domains add spam evidence.', 'botblocker-antispam' ), 'list' ),
								),
							),
							array(
								'title'  => __( 'DNS blocklists', 'botblocker-antispam' ),
								'fields' => array(
									self::textarea( 'dnsbl_zones', __( 'DNSBL zones', 'botblocker-antispam' ), __( 'One zone per line, for example zen.spamhaus.org.', 'botblocker-antispam' ), 'list', __( 'zen.spamhaus.org', 'botblocker-antispam' ) ),
									self::number( 'dnsbl_cache_ttl', __( 'DNSBL cache lifetime', 'botblocker-antispam' ), 60, 86400, 60, __( 'sec', 'botblocker-antispam' ), __( 'Cached lookup results avoid repeated DNS queries.', 'botblocker-antispam' ) ),
								),
							),
						),
					),
					array(
						'id'    => 'content',
						'label' => __( 'Content analysis', 'botblocker-antispam' ),
						'icon'  => 'cpu',
						'simple'=> false,
						'info'  => array(
							'icon'        => 'settings-content.svg',
							'description' => __( 'Heuristics beyond keywords: duplicate content, disposable email and the local classifier.', 'botblocker-antispam' ),
							'notes'       => array(
								array( 'type' => 'info', 'text' => __( 'The classifier learns from reviewed logs. It adds score but never replaces a hard block.', 'botblocker-antispam' ) ),
							),
							'doc'         => 'content',
						),
						'sections' => array(
							array(
								'title'  => __( 'Email and duplicates', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'disposable_email_enabled', __( 'Disposable email domains', 'botblocker-antispam' ), __( 'Blocks known throwaway mailbox providers.', 'botblocker-antispam' ) ),
									self::toggle( 'duplicate_content_enabled', __( 'Duplicate submissions', 'botblocker-antispam' ), __( 'Flags identical content sent repeatedly.', 'botblocker-antispam' ) ),
									self::number( 'duplicate_threshold', __( 'Duplicate limit', 'botblocker-antispam' ), 2, 100, 1, '', __( 'Number of identical submissions before the content is treated as spam.', 'botblocker-antispam' ), array( 'duplicate_content_enabled' => true ) ),
									self::number( 'duplicate_window', __( 'Duplicate window', 'botblocker-antispam' ), 60, 86400, 60, __( 'sec', 'botblocker-antispam' ), __( 'How far back identical content is compared.', 'botblocker-antispam' ), array( 'duplicate_content_enabled' => true ) ),
								),
							),
							array(
								'title'  => __( 'Local classifier', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'classifier_enabled', __( 'Classifier enabled', 'botblocker-antispam' ), __( 'Uses a locally trained model from reviewed logs.', 'botblocker-antispam' ) ),
									self::number( 'classifier_min_samples', __( 'Minimum training samples', 'botblocker-antispam' ), 5, 500, 1, '', __( 'The classifier stays idle until this many reviewed rows are available.', 'botblocker-antispam' ), array( 'classifier_enabled' => true ) ),
								),
							),
						),
					),
				),
			),
			array(
				'id'    => 'ai',
				'title' => __( 'AI', 'botblocker-antispam' ),
				'icon'  => 'cpu',
				'items' => array(
					array(
						'id'    => 'ai-connection',
						'label' => __( 'Connection', 'botblocker-antispam' ),
						'icon'  => 'cpu',
						'simple'=> false,
						'info'  => array(
							'icon'        => 'settings-ai-connection.svg',
							'description' => __( 'Optional HTTPS analysis service. Local layers keep working when AI is disabled or unreachable.', 'botblocker-antispam' ),
							'notes'       => array(
								array( 'type' => 'info', 'text' => __( 'The API key is encrypted at rest and is never exported or shown again.', 'botblocker-antispam' ) ),
							),
							'doc'         => 'ai-connection',
						),
						'sections' => array(
							array(
								'title'  => __( 'Service', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'ai_enabled', __( 'AI analysis enabled', 'botblocker-antispam' ), __( 'Sends ambiguous submissions to the external service.', 'botblocker-antispam' ) ),
									self::url( 'ai_url', __( 'API endpoint', 'botblocker-antispam' ), __( 'Must be HTTPS in production.', 'botblocker-antispam' ), 'https://ai.example.com/analyze' ),
									self::secret( 'ai_key', __( 'API key', 'botblocker-antispam' ), __( 'Leave blank to keep the current key.', 'botblocker-antispam' ) ),
								),
							),
							array(
								'title'  => __( 'Development', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'ai_stub_mode', __( 'Stub mode', 'botblocker-antispam' ), __( 'Returns deterministic local answers instead of calling the service.', 'botblocker-antispam' ) ),
									self::toggle( 'ai_allow_local', __( 'Allow local endpoints', 'botblocker-antispam' ), __( 'Permits plain HTTP and private addresses. Never enable this in production.', 'botblocker-antispam' ) ),
								),
							),
						),
					),
					array(
						'id'    => 'ai-behavior',
						'label' => __( 'Behaviour and security', 'botblocker-antispam' ),
						'icon'  => 'lock',
						'simple'=> false,
						'info'  => array(
							'icon'        => 'settings-ai-behavior.svg',
							'description' => __( 'How AI failures and responses are handled.', 'botblocker-antispam' ),
							'notes'       => array(),
							'doc'         => 'ai-behavior',
						),
						'sections' => array(
							array(
								'title'  => __( 'Resilience', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'ai_fallback', __( 'Fall back to local analysis', 'botblocker-antispam' ), __( 'When the service is unavailable, local layers make the decision.', 'botblocker-antispam' ) ),
									self::number( 'ai_timeout', __( 'Request timeout', 'botblocker-antispam' ), 0.5, 5, 0.1, __( 'sec', 'botblocker-antispam' ), __( 'Shorter timeouts keep pages fast but may abandon slow answers.', 'botblocker-antispam' ) ),
									self::number( 'ai_failures_before_open', __( 'Failures before circuit opens', 'botblocker-antispam' ), 1, 20, 1, '', __( 'Consecutive failures before the service is bypassed temporarily.', 'botblocker-antispam' ) ),
									self::number( 'ai_circuit_cooldown', __( 'Circuit cooldown', 'botblocker-antispam' ), 60, 3600, 60, __( 'sec', 'botblocker-antispam' ), __( 'How long the service is skipped after the circuit opens.', 'botblocker-antispam' ) ),
								),
							),
							array(
								'title'  => __( 'Response trust', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'ai_verify_signature', __( 'Verify response signature', 'botblocker-antispam' ), __( 'Rejects responses without a valid signature.', 'botblocker-antispam' ) ),
									self::toggle( 'ai_require_timestamp', __( 'Require fresh timestamp', 'botblocker-antispam' ), __( 'Rejects replayed or stale responses.', 'botblocker-antispam' ) ),
									self::toggle( 'ai_redact_pii', __( 'Redact personal data', 'botblocker-antispam' ), __( 'Removes emails and phone numbers before sending content.', 'botblocker-antispam' ) ),
								),
							),
						),
					),
				),
			),
			array(
				'id'    => 'data',
				'title' => __( 'Data', 'botblocker-antispam' ),
				'icon'  => 'database',
				'items' => array(
					array(
						'id'    => 'privacy',
						'label' => __( 'Privacy and retention', 'botblocker-antispam' ),
						'icon'  => 'lock',
						'simple'=> true,
						'info'  => array(
							'icon'        => 'settings-privacy.svg',
							'description' => __( 'What is stored and for how long.', 'botblocker-antispam' ),
							'notes'       => array(
								array( 'type' => 'warning', 'text' => __( 'Storing submission content can capture personal data. Keep retention short unless you need it.', 'botblocker-antispam' ) ),
							),
							'doc'         => 'privacy',
						),
						'sections' => array(
							array(
								'title'  => __( 'Retention', 'botblocker-antispam' ),
								'fields' => array(
									self::number( 'retention_days', __( 'Keep logs for', 'botblocker-antispam' ), 0, 3650, 1, __( 'days', 'botblocker-antispam' ), __( 'Zero keeps logs forever.', 'botblocker-antispam' ) ),
								),
							),
							array(
								'title'  => __( 'Storage', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'anonymize_ip', __( 'Anonymize IP addresses', 'botblocker-antispam' ), __( 'Masks the host part of every stored IP address.', 'botblocker-antispam' ) ),
									self::toggle( 'log_content', __( 'Store submission content', 'botblocker-antispam' ), __( 'Required for content review. Disable to store metadata only.', 'botblocker-antispam' ) ),
								),
							),
							array(
								'title'  => __( 'Danger zone', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'delete_data_on_uninstall', __( 'Delete all data on uninstall', 'botblocker-antispam' ), __( 'Removes settings, logs and the log table when the plugin is deleted. This cannot be undone.', 'botblocker-antispam' ) ),
								),
							),
						),
					),
					array(
						'id'    => 'reports',
						'label' => __( 'Reports', 'botblocker-antispam' ),
						'icon'  => 'mail',
						'simple'=> false,
						'info'  => array(
							'icon'        => 'settings-reports.svg',
							'description' => __( 'A weekly email summary of protection activity.', 'botblocker-antispam' ),
							'notes'       => array(),
							'doc'         => 'reports',
						),
						'sections' => array(
							array(
								'title'  => __( 'Email', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'email_reports', __( 'Weekly email reports', 'botblocker-antispam' ), __( 'Sends one summary every week.', 'botblocker-antispam' ) ),
									self::email( 'email_report_email', __( 'Recipient', 'botblocker-antispam' ), __( 'Defaults to the site administrator when left empty.', 'botblocker-antispam' ) ),
								),
							),
						),
					),
					array(
						'id'    => 'display',
						'label' => __( 'Counter and badge', 'botblocker-antispam' ),
						'icon'  => 'chart',
						'simple'=> false,
						'info'  => array(
							'icon'        => 'settings-display.svg',
							'description' => __( 'Public-facing trust signals.', 'botblocker-antispam' ),
							'notes'       => array(),
							'doc'         => 'display',
						),
						'sections' => array(
							array(
								'title'  => __( 'Counter', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'counter_enabled', __( 'Enable shortcode', 'botblocker-antispam' ), __( 'Renders [botblocker_counter] where you place it.', 'botblocker-antispam' ) ),
									self::text( 'counter_label', __( 'Counter label', 'botblocker-antispam' ), __( 'Shown after the number.', 'botblocker-antispam' ), 80 ),
								),
							),
							array(
								'title'  => __( 'Badge', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'show_badge', __( 'Show protection badge', 'botblocker-antispam' ), __( 'Adds a small badge to the public site.', 'botblocker-antispam' ) ),
									self::select( 'badge_position', __( 'Badge position', 'botblocker-antispam' ), array(
										'bottom-right' => __( 'Bottom right', 'botblocker-antispam' ),
										'bottom-left'  => __( 'Bottom left', 'botblocker-antispam' ),
										'top-right'    => __( 'Top right', 'botblocker-antispam' ),
										'top-left'     => __( 'Top left', 'botblocker-antispam' ),
									), __( 'Position on the public site.', 'botblocker-antispam' ) ),
									self::url( 'badge_link', __( 'Badge link', 'botblocker-antispam' ), __( 'Where the badge points. Leave empty for plain text.', 'botblocker-antispam' ) ),
								),
							),
						),
					),
				),
			),
			array(
				'id'    => 'system',
				'title' => __( 'System', 'botblocker-antispam' ),
				'icon'  => 'gear',
				'items' => array(
					array(
						'id'    => 'workflow',
						'label' => __( 'Workflow and trust', 'botblocker-antispam' ),
						'icon'  => 'user',
						'simple'=> false,
						'info'  => array(
							'icon'        => 'settings-workflow.svg',
							'description' => __( 'Who bypasses checks and which proxies are trusted.', 'botblocker-antispam' ),
							'notes'       => array(
								array( 'type' => 'warning', 'text' => __( 'Proxy headers are ignored unless the connecting peer is listed here.', 'botblocker-antispam' ) ),
							),
							'doc'         => 'workflow',
						),
						'sections' => array(
							array(
								'title'  => __( 'Trusted users', 'botblocker-antispam' ),
								'fields' => array(
									self::toggle( 'trusted_roles_bypass', __( 'Trusted roles bypass checks', 'botblocker-antispam' ), __( 'Administrators, editors and other trusted roles skip detection.', 'botblocker-antispam' ) ),
									self::toggle( 'bypass_logging', __( 'Log bypassed submissions', 'botblocker-antispam' ), __( 'Stores an event even when a trusted user bypasses checks.', 'botblocker-antispam' ) ),
								),
							),
							array(
								'title'  => __( 'Proxy', 'botblocker-antispam' ),
								'fields' => array(
									self::textarea( 'trusted_proxies', __( 'Trusted proxies', 'botblocker-antispam' ), __( 'One IP address or CIDR range per line.', 'botblocker-antispam' ), 'list' ),
								),
							),
						),
					),
					array(
						'id'    => 'performance',
						'label' => __( 'Performance', 'botblocker-antispam' ),
						'icon'  => 'bolt',
						'simple'=> false,
						'info'  => array(
							'icon'        => 'settings-performance.svg',
							'description' => __( 'Caching and storage behaviour.', 'botblocker-antispam' ),
							'notes'       => array(),
							'doc'         => 'performance',
						),
						'sections' => array(
							array(
								'title'  => __( 'Statistics', 'botblocker-antispam' ),
								'fields' => array(
									self::number( 'stats_cache_ttl', __( 'Statistics cache lifetime', 'botblocker-antispam' ), 60, 3600, 60, __( 'sec', 'botblocker-antispam' ), __( 'Longer caching reduces database load on busy sites.', 'botblocker-antispam' ) ),
								),
							),
						),
					),
				),
			),
		);

		return self::$groups;
	}

	/**
	 * Flattened field map.
	 *
	 * @return array
	 */
	public static function fields() {
		static $fields = null;
		if ( null !== $fields ) {
			return $fields;
		}

		$fields = array();
		foreach ( self::groups() as $group ) {
			foreach ( $group['items'] as $tab ) {
				foreach ( $tab['sections'] as $section ) {
					foreach ( $section['fields'] as $field ) {
						$field['tab']     = $tab['id'];
						$field['section'] = $section['title'];
						$fields[ $field['key'] ] = $field;
					}
				}
			}
		}

		return $fields;
	}

	/**
	 * A single field definition.
	 *
	 * @param string $key Setting key.
	 * @return array|null
	 */
	public static function field( $key ) {
		$fields = self::fields();
		return isset( $fields[ $key ] ) ? $fields[ $key ] : null;
	}

	/**
	 * Whether the optional external-analysis UI is visible.
	 *
	 * Hidden by default after 2.0.0; the engine and stored values stay intact.
	 *
	 * @return bool
	 */
	public static function ai_ui_enabled() {
		return (bool) apply_filters( 'botblocker_show_ai_ui', false );
	}

	/**
	 * Whether a setting belongs to the hidden external-analysis group.
	 *
	 * @param string $key Setting key.
	 * @return bool
	 */
	public static function is_ai_key( $key ) {
		return 0 === strpos( (string) $key, 'ai_' );
	}

	/**
	 * Sanitize input against the schema.
	 *
	 * Unknown keys are preserved from the current settings so third-party
	 * filters and future keys are never dropped.
	 *
	 * @param array $input   Raw input.
	 * @param array $current Current settings.
	 * @return array
	 */
	public static function sanitize( $input, $current ) {
		$clean = is_array( $current ) ? $current : array();

		foreach ( self::fields() as $key => $field ) {
			$type = isset( $field['type'] ) ? $field['type'] : 'text';

			if ( 'secret' === $type ) {
				continue;
			}

			$has = is_array( $input ) && array_key_exists( $key, $input );

			if ( ! $has && ! self::ai_ui_enabled() && self::is_ai_key( $key ) ) {
				continue;
			}

			switch ( $type ) {
				case 'toggle':
					$clean[ $key ] = $has && ! empty( $input[ $key ] );
					break;

				case 'number':
					if ( ! $has ) {
						$clean[ $key ] = isset( $clean[ $key ] ) ? $clean[ $key ] : ( isset( $field['default'] ) ? $field['default'] : 0 );
						break;
					}
					if ( ! empty( $field['inherit'] ) && '' === trim( (string) $input[ $key ] ) ) {
						$clean[ $key ] = '';
						break;
					}
					$value = (float) $input[ $key ];
					if ( isset( $field['min'] ) ) {
						$value = max( (float) $field['min'], $value );
					}
					if ( isset( $field['max'] ) ) {
						$value = min( (float) $field['max'], $value );
					}
					$integer = ! isset( $field['step'] ) || (float) $field['step'] >= 1;
					$clean[ $key ] = $integer ? (int) round( $value ) : round( $value, 2 );
					break;

				case 'url':
					$clean[ $key ] = $has ? esc_url_raw( trim( (string) $input[ $key ] ) ) : '';
					break;

				case 'email':
					$clean[ $key ] = $has ? sanitize_email( trim( (string) $input[ $key ] ) ) : '';
					break;

				case 'textarea':
				case 'list':
					$clean[ $key ] = $has ? sanitize_textarea_field( (string) $input[ $key ] ) : '';
					break;

				case 'select':
					$value = $has ? sanitize_key( (string) $input[ $key ] ) : '';
					$clean[ $key ] = isset( $field['options'][ $value ] ) ? $value : '';
					break;

				case 'text':
				default:
					$clean[ $key ] = $has ? sanitize_text_field( (string) $input[ $key ] ) : '';
					if ( isset( $field['maxlength'] ) ) {
						$clean[ $key ] = mb_substr( $clean[ $key ], 0, (int) $field['maxlength'] );
					}
					break;
			}
		}

		if ( ! isset( $clean['spam_action'] ) || ! in_array( $clean['spam_action'], array( 'spam', 'discard' ), true ) ) {
			$clean['spam_action'] = 'spam';
		}

		if ( ! isset( $clean['badge_position'] ) || ! in_array( $clean['badge_position'], array( 'bottom-right', 'bottom-left', 'top-right', 'top-left' ), true ) ) {
			$clean['badge_position'] = 'bottom-right';
		}

		return $clean;
	}

	/**
	 * Toggle field.
	 *
	 * @param string $key   Key.
	 * @param string $label Label.
	 * @param string $help  Help.
	 * @return array
	 */
	private static function toggle( $key, $label, $help ) {
		return array( 'key' => $key, 'type' => 'toggle', 'label' => $label, 'help' => $help );
	}

	/**
	 * Mark a number field as allowed to be empty, meaning "use the global value".
	 *
	 * @param array $field Field.
	 * @return array
	 */
	private static function inheritable( $field ) {
		$field['inherit']     = true;
		$field['placeholder'] = __( 'Global', 'botblocker-antispam' );
		return $field;
	}

	/**
	 * Number field.
	 *
	 * @param string $key   Key.
	 * @param string $label Label.
	 * @param float  $min   Min.
	 * @param float  $max   Max.
	 * @param float  $step  Step.
	 * @param string $unit  Unit.
	 * @param string $help  Help.
	 * @param array  $cond  Condition.
	 * @return array
	 */
	private static function number( $key, $label, $min, $max, $step, $unit, $help, $cond = array() ) {
		return array( 'key' => $key, 'type' => 'number', 'label' => $label, 'min' => $min, 'max' => $max, 'step' => $step, 'unit' => $unit, 'help' => $help, 'condition' => $cond );
	}

	/**
	 * Text field.
	 *
	 * @param string $key       Key.
	 * @param string $label     Label.
	 * @param string $help      Help.
	 * @param int    $maxlength Max length.
	 * @return array
	 */
	private static function text( $key, $label, $help, $maxlength = 0 ) {
		return array( 'key' => $key, 'type' => 'text', 'label' => $label, 'help' => $help, 'maxlength' => $maxlength );
	}

	/**
	 * URL field.
	 *
	 * @param string $key         Key.
	 * @param string $label       Label.
	 * @param string $help        Help.
	 * @param string $placeholder Placeholder.
	 * @return array
	 */
	private static function url( $key, $label, $help, $placeholder = '' ) {
		return array( 'key' => $key, 'type' => 'url', 'label' => $label, 'help' => $help, 'placeholder' => $placeholder );
	}

	/**
	 * Email field.
	 *
	 * @param string $key   Key.
	 * @param string $label Label.
	 * @param string $help  Help.
	 * @return array
	 */
	private static function email( $key, $label, $help ) {
		return array( 'key' => $key, 'type' => 'email', 'label' => $label, 'help' => $help );
	}

	/**
	 * Secret field.
	 *
	 * @param string $key   Key.
	 * @param string $label Label.
	 * @param string $help  Help.
	 * @return array
	 */
	private static function secret( $key, $label, $help ) {
		return array( 'key' => $key, 'type' => 'secret', 'label' => $label, 'help' => $help );
	}

	/**
	 * Select field.
	 *
	 * @param string $key     Key.
	 * @param string $label   Label.
	 * @param array  $options Options.
	 * @param string $help    Help.
	 * @return array
	 */
	private static function select( $key, $label, $options, $help ) {
		return array( 'key' => $key, 'type' => 'select', 'label' => $label, 'options' => $options, 'help' => $help );
	}

	/**
	 * Textarea or list field.
	 *
	 * @param string $key         Key.
	 * @param string $label       Label.
	 * @param string $help        Help.
	 * @param string $type        textarea|list.
	 * @param string $placeholder Placeholder.
	 * @return array
	 */
	private static function textarea( $key, $label, $help, $type = 'textarea', $placeholder = '' ) {
		return array( 'key' => $key, 'type' => $type, 'label' => $label, 'help' => $help, 'placeholder' => $placeholder );
	}

	/**
	 * Per-form action select.
	 *
	 * @param string $key   Key.
	 * @param string $label Label.
	 * @param string $help  Help.
	 * @return array
	 */
	private static function action_select( $key, $label, $help = '' ) {
		return array(
			'key'     => $key,
			'type'    => 'select',
			'label'   => $label,
			'help'    => $help,
			'options' => array(
				''        => __( 'Inherit global action', 'botblocker-antispam' ),
				'spam'    => __( 'Mark as spam', 'botblocker-antispam' ),
				'hold'    => __( 'Hold for moderation', 'botblocker-antispam' ),
				'discard' => __( 'Silently discard', 'botblocker-antispam' ),
			),
		);
	}
}
