<?php
/**
 * BotBlocker AntiSpam - Local classifier.
 *
 * A small multinomial Naive Bayes model trained on reviewed log rows. It never
 * replaces hard blocks: it only adds a bounded score when both classes have
 * enough reviewed samples.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotBlocker_Classifier {

	const MODEL_OPTION = 'botblocker_classifier_model';
	const MAX_ROWS     = 5000;
	const MAX_TOKENS   = 5000;
	const MAX_TOKEN_LENGTH = 40;

	private static $instance = null;
	private $settings;

	/**
	 * Singleton.
	 *
	 * @return BotBlocker_Classifier
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->settings = BotBlocker_Settings::instance();
	}

	/**
	 * Train the model from reviewed logs.
	 *
	 * @return bool True when a usable model was stored.
	 */
	public function train() {
		$min  = max( 5, (int) $this->settings->get( 'classifier_min_samples', 40 ) );
		$rows = BotBlocker_Logger::instance()->get_training_rows( self::MAX_ROWS );

		$spam_counts  = array();
		$legit_counts = array();
		$spam_total   = 0;
		$legit_total  = 0;
		$spam_docs    = 0;
		$legit_docs   = 0;

		foreach ( (array) $rows as $row ) {
			$tokens = $this->tokenize( isset( $row->content ) ? $row->content : '' );
			if ( empty( $tokens ) ) {
				continue;
			}

			if ( ! empty( $row->is_spam ) ) {
				$spam_docs++;
				foreach ( $tokens as $token => $count ) {
					$spam_counts[ $token ] = ( isset( $spam_counts[ $token ] ) ? $spam_counts[ $token ] : 0 ) + $count;
					$spam_total           += $count;
				}
			} else {
				$legit_docs++;
				foreach ( $tokens as $token => $count ) {
					$legit_counts[ $token ] = ( isset( $legit_counts[ $token ] ) ? $legit_counts[ $token ] : 0 ) + $count;
					$legit_total           += $count;
				}
			}
		}

		if ( $spam_docs < $min || $legit_docs < $min ) {
			delete_option( self::MODEL_OPTION );
			return false;
		}

		$vocabulary = array_unique( array_merge( array_keys( $spam_counts ), array_keys( $legit_counts ) ) );
		if ( count( $vocabulary ) > self::MAX_TOKENS ) {
			$weights = array();
			foreach ( $vocabulary as $token ) {
				$weights[ $token ] = ( isset( $spam_counts[ $token ] ) ? $spam_counts[ $token ] : 0 )
					+ ( isset( $legit_counts[ $token ] ) ? $legit_counts[ $token ] : 0 );
			}
			arsort( $weights );
			$vocabulary = array_slice( array_keys( $weights ), 0, self::MAX_TOKENS );
		}

		$model = array(
			'version'     => 2,
			'trained_at'  => time(),
			'vocab_size'  => count( $vocabulary ),
			'spam_docs'   => $spam_docs,
			'legit_docs'  => $legit_docs,
			'spam_total'  => $spam_total,
			'legit_total' => $legit_total,
			'spam'        => array(),
			'legit'       => array(),
		);

		foreach ( $vocabulary as $token ) {
			$model['spam'][ $token ]  = isset( $spam_counts[ $token ] ) ? (int) $spam_counts[ $token ] : 0;
			$model['legit'][ $token ] = isset( $legit_counts[ $token ] ) ? (int) $legit_counts[ $token ] : 0;
		}

		update_option( self::MODEL_OPTION, $model, false );

		return true;
	}

	/**
	 * Whether a trained model exists.
	 *
	 * @return bool
	 */
	public function is_ready() {
		$model = $this->model();
		return ! empty( $model['spam_docs'] ) && ! empty( $model['legit_docs'] ) && ! empty( $model['vocab_size'] );
	}

	/**
	 * Spam probability for content.
	 *
	 * @param string $content Content.
	 * @return float|null Probability in [0,1] or null when no model is ready.
	 */
	public function score( $content ) {
		$model = $this->model();
		if ( empty( $model['spam_docs'] ) || empty( $model['legit_docs'] ) || empty( $model['vocab_size'] ) ) {
			return null;
		}

		$tokens = $this->tokenize( $content );
		if ( empty( $tokens ) ) {
			return null;
		}

		$vocab       = max( 1, (int) $model['vocab_size'] );
		$spam_total  = max( 1, (int) $model['spam_total'] );
		$legit_total = max( 1, (int) $model['legit_total'] );

		$prior = log( ( (int) $model['spam_docs'] + 1 ) / ( ( (int) $model['spam_docs'] + (int) $model['legit_docs'] ) + 2 ) );
		$odds  = $prior;

		foreach ( $tokens as $token => $count ) {
			$spam_count  = isset( $model['spam'][ $token ] ) ? (int) $model['spam'][ $token ] : 0;
			$legit_count = isset( $model['legit'][ $token ] ) ? (int) $model['legit'][ $token ] : 0;

			// Unknown tokens are neutral.
			if ( 0 === $spam_count && 0 === $legit_count ) {
				continue;
			}

			$p_spam  = ( $spam_count + 1 ) / ( $spam_total + $vocab );
			$p_legit = ( $legit_count + 1 ) / ( $legit_total + $vocab );
			$odds   += $count * log( $p_spam / $p_legit );
		}

		// Clamp to avoid overflow before the sigmoid.
		$odds = max( -60, min( 60, $odds ) );

		return 1 / ( 1 + exp( -$odds ) );
	}

	/**
	 * Retrain when the daily maintenance runs.
	 */
	public function maybe_train() {
		if ( $this->settings->get( 'classifier_enabled' ) ) {
			$this->train();
		}
	}

	/**
	 * Delete the model (used on uninstall/reset).
	 */
	public function reset() {
		delete_option( self::MODEL_OPTION );
	}

	/**
	 * Stored model.
	 *
	 * @return array
	 */
	private function model() {
		$model = get_option( self::MODEL_OPTION, array() );
		return is_array( $model ) ? $model : array();
	}

	/**
	 * Tokenise content into a term-frequency map.
	 *
	 * @param string $content Content.
	 * @return array
	 */
	private function tokenize( $content ) {
		$content = mb_strtolower( (string) $content, 'UTF-8' );
		$content = (string) preg_replace( '/https?:\/\/\S+/iu', ' urltoken ', $content );

		$words = preg_split( '/[^\p{L}\p{N}]+/u', $content, -1, PREG_SPLIT_NO_EMPTY );

		$tokens = array();
		foreach ( $words as $word ) {
			$word = mb_substr( $word, 0, self::MAX_TOKEN_LENGTH );
			if ( mb_strlen( $word ) < 2 ) {
				continue;
			}
			$tokens[ $word ] = ( isset( $tokens[ $word ] ) ? $tokens[ $word ] : 0 ) + 1;
		}

		return $tokens;
	}
}
