<?php
/**
 * Questionnaire sanitization.
 *
 * @package MultiactivSkinDiagnostics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitizes and validates questionnaire input.
 */
class MASD_Questionnaire_Sanitizer {
	/**
	 * Sanitize a questionnaire payload.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public function sanitize( array $input ) {
		$data = array(
			'schema_version' => 1,
			'updated_at'     => isset( $input['updated_at'] ) ? absint( $input['updated_at'] ) : 0,
			'settings'       => $this->sanitize_settings( isset( $input['settings'] ) && is_array( $input['settings'] ) ? $input['settings'] : array() ),
			'questions'      => array(),
		);

		$questions = isset( $input['questions'] ) && is_array( $input['questions'] ) ? $input['questions'] : array();

		foreach ( $questions as $question ) {
			if ( ! is_array( $question ) ) {
				continue;
			}

			$sanitized_question = $this->sanitize_question( $question );

			if ( '' === $sanitized_question['text'] && empty( $sanitized_question['answers'] ) ) {
				continue;
			}

			$data['questions'][] = $sanitized_question;
		}

		return $data;
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array $settings Raw settings.
	 * @return array
	 */
	private function sanitize_settings( array $settings ) {
		return array(
			'intro_title'          => isset( $settings['intro_title'] ) ? sanitize_text_field( wp_unslash( $settings['intro_title'] ) ) : '',
			'intro_description'    => isset( $settings['intro_description'] ) ? sanitize_textarea_field( wp_unslash( $settings['intro_description'] ) ) : '',
			'intro_button_text'    => isset( $settings['intro_button_text'] ) ? sanitize_text_field( wp_unslash( $settings['intro_button_text'] ) ) : '',
			'products_limit'       => $this->bounded_int( isset( $settings['products_limit'] ) ? $settings['products_limit'] : 12, 1, 48 ),
			'candidate_pool_limit' => $this->bounded_int( isset( $settings['candidate_pool_limit'] ) ? $settings['candidate_pool_limit'] : 150, 20, 500 ),
			'fallback_enabled'     => ! empty( $settings['fallback_enabled'] ),
			'result_page_url'      => isset( $settings['result_page_url'] ) ? esc_url_raw( $settings['result_page_url'] ) : '',
			'result_title'         => isset( $settings['result_title'] ) ? sanitize_text_field( wp_unslash( $settings['result_title'] ) ) : '',
			'empty_result_message' => isset( $settings['empty_result_message'] ) ? sanitize_text_field( wp_unslash( $settings['empty_result_message'] ) ) : '',
			'show_price'           => ! empty( $settings['show_price'] ),
			'show_add_to_cart'     => ! empty( $settings['show_add_to_cart'] ),
		);
	}

	/**
	 * Sanitize one question.
	 *
	 * @param array $question Raw question.
	 * @return array
	 */
	private function sanitize_question( array $question ) {
		$type = isset( $question['type'] ) && 'multiple' === $question['type'] ? 'multiple' : 'single';

		$data = array(
			'id'          => $this->sanitize_id( isset( $question['id'] ) ? $question['id'] : '' ),
			'text'        => isset( $question['text'] ) ? sanitize_text_field( wp_unslash( $question['text'] ) ) : '',
			'description' => isset( $question['description'] ) ? sanitize_textarea_field( wp_unslash( $question['description'] ) ) : '',
			'type'        => $type,
			'enabled'     => ! empty( $question['enabled'] ),
			'answers'     => array(),
		);

		if ( '' === $data['id'] ) {
			$data['id'] = $this->generate_id( 'q' );
		}

		$answers = isset( $question['answers'] ) && is_array( $question['answers'] ) ? $question['answers'] : array();

		foreach ( $answers as $answer ) {
			if ( ! is_array( $answer ) ) {
				continue;
			}

			$sanitized_answer = $this->sanitize_answer( $answer );

			if ( '' === $sanitized_answer['text'] && empty( $sanitized_answer['rules']['product_cat'] ) && empty( $sanitized_answer['rules']['attributes'] ) ) {
				continue;
			}

			$data['answers'][] = $sanitized_answer;
		}

		return $data;
	}

	/**
	 * Sanitize one answer.
	 *
	 * @param array $answer Raw answer.
	 * @return array
	 */
	private function sanitize_answer( array $answer ) {
		$data = array(
			'id'      => $this->sanitize_id( isset( $answer['id'] ) ? $answer['id'] : '' ),
			'text'    => isset( $answer['text'] ) ? sanitize_text_field( wp_unslash( $answer['text'] ) ) : '',
			'enabled' => ! empty( $answer['enabled'] ),
			'weight'  => $this->bounded_int( isset( $answer['weight'] ) ? $answer['weight'] : 1, 0, 100 ),
			'rules'   => array(
				'product_cat' => array(),
				'attributes'  => array(),
			),
		);

		if ( '' === $data['id'] ) {
			$data['id'] = $this->generate_id( 'a' );
		}

		$rules = isset( $answer['rules'] ) && is_array( $answer['rules'] ) ? $answer['rules'] : array();

		if ( isset( $rules['product_cat'] ) ) {
			$data['rules']['product_cat'] = $this->sanitize_term_ids( $rules['product_cat'], 'product_cat' );
		}

		if ( isset( $rules['attributes'] ) && is_array( $rules['attributes'] ) ) {
			foreach ( $rules['attributes'] as $taxonomy => $term_ids ) {
				$taxonomy = sanitize_key( $taxonomy );

				if ( 0 !== strpos( $taxonomy, 'pa_' ) || ! taxonomy_exists( $taxonomy ) ) {
					continue;
				}

				$ids = $this->sanitize_term_ids( $term_ids, $taxonomy );

				if ( ! empty( $ids ) ) {
					$data['rules']['attributes'][ $taxonomy ] = $ids;
				}
			}
		}

		return $data;
	}

	/**
	 * Sanitize term IDs and ensure they exist.
	 *
	 * @param mixed  $term_ids Term IDs.
	 * @param string $taxonomy Taxonomy.
	 * @return array
	 */
	private function sanitize_term_ids( $term_ids, $taxonomy ) {
		$ids = array();
		$term_ids = is_array( $term_ids ) ? $term_ids : array( $term_ids );

		foreach ( $term_ids as $term_id ) {
			$term_id = absint( $term_id );

			if ( $term_id && term_exists( $term_id, $taxonomy ) ) {
				$ids[] = $term_id;
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Sanitize a stable internal ID.
	 *
	 * @param string $id ID.
	 * @return string
	 */
	private function sanitize_id( $id ) {
		return preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $id );
	}

	/**
	 * Generate an ID.
	 *
	 * @param string $prefix Prefix.
	 * @return string
	 */
	private function generate_id( $prefix ) {
		return $prefix . '_' . wp_generate_password( 12, false, false );
	}

	/**
	 * Bound an integer.
	 *
	 * @param mixed $value Value.
	 * @param int   $min Minimum.
	 * @param int   $max Maximum.
	 * @return int
	 */
	private function bounded_int( $value, $min, $max ) {
		$value = absint( $value );

		if ( $value < $min ) {
			return $min;
		}

		if ( $value > $max ) {
			return $max;
		}

		return $value;
	}
}
