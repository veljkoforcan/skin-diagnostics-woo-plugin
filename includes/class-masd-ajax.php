<?php
/**
 * AJAX handlers.
 *
 * @package MultiactivSkinDiagnostics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MASD_Ajax {
	private $repository;
	private $engine;
	private $token_store;

	public function __construct( MASD_Questionnaire_Repository $repository, MASD_Recommendation_Engine $engine, MASD_Result_Token_Store $token_store ) {
		$this->repository  = $repository;
		$this->engine      = $engine;
		$this->token_store = $token_store;
	}

	public function register() {
		add_action( 'wp_ajax_masd_submit_answers', array( $this, 'submit_answers' ) );
		add_action( 'wp_ajax_nopriv_masd_submit_answers', array( $this, 'submit_answers' ) );
	}

	public function submit_answers() {
		check_ajax_referer( 'masd_submit_answers', 'nonce' );

		$answer_ids = isset( $_POST['answers'] ) && is_array( $_POST['answers'] ) ? $_POST['answers'] : array();
		$answer_ids = array_values( array_unique( array_map( 'sanitize_text_field', wp_unslash( $answer_ids ) ) ) );

		if ( empty( $answer_ids ) ) {
			wp_send_json_error( array( 'message' => __( 'Nisu izabrani odgovori.', 'multiactiv-skin-diagnostics' ) ), 400 );
		}

		$questionnaire = $this->repository->get_questionnaire();
		$answer_ids     = $this->validate_answer_ids( $answer_ids, $questionnaire );

		if ( empty( $answer_ids ) ) {
			wp_send_json_error( array( 'message' => __( 'Izabrani odgovori nisu validni.', 'multiactiv-skin-diagnostics' ) ), 400 );
		}

		$product_ids   = $this->engine->recommend( $answer_ids, $questionnaire );
		$token         = $this->token_store->create( $answer_ids, $product_ids, $questionnaire );
		$result_url    = $this->build_result_url( $token, $questionnaire );

		wp_send_json_success(
			array(
				'resultUrl' => $result_url,
			)
		);
	}

	private function build_result_url( $token, array $questionnaire ) {
		$url = isset( $questionnaire['settings']['result_page_url'] ) ? $questionnaire['settings']['result_page_url'] : '';

		if ( empty( $url ) ) {
			$url = home_url( '/diagnostika-koze/rezultati/' );
		}

		return add_query_arg( 'sd_result', rawurlencode( $token ), $url );
	}

	/**
	 * Validate selected answer IDs against the stored questionnaire.
	 *
	 * @param array $answer_ids Answer IDs from the request.
	 * @param array $questionnaire Questionnaire data.
	 * @return array
	 */
	private function validate_answer_ids( array $answer_ids, array $questionnaire ) {
		$requested = array_fill_keys( $answer_ids, true );
		$valid     = array();

		foreach ( $questionnaire['questions'] as $question ) {
			if ( empty( $question['enabled'] ) || empty( $question['answers'] ) ) {
				continue;
			}

			$question_answer_ids = array();

			foreach ( $question['answers'] as $answer ) {
				if ( empty( $answer['enabled'] ) || empty( $answer['id'] ) || ! isset( $requested[ $answer['id'] ] ) ) {
					continue;
				}

				$question_answer_ids[] = $answer['id'];
			}

			if ( empty( $question_answer_ids ) ) {
				continue;
			}

			if ( isset( $question['type'] ) && 'multiple' === $question['type'] ) {
				$valid = array_merge( $valid, $question_answer_ids );
			} else {
				$valid[] = reset( $question_answer_ids );
			}
		}

		return array_values( array_unique( $valid ) );
	}
}
