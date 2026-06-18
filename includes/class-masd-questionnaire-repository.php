<?php
/**
 * Questionnaire option storage.
 *
 * @package MultiactivSkinDiagnostics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes the questionnaire data structure.
 */
class MASD_Questionnaire_Repository {
	/**
	 * Default questionnaire data.
	 *
	 * @return array
	 */
	public function get_defaults() {
		return array(
			'schema_version' => 1,
			'updated_at'     => 0,
			'settings'       => array(
				'intro_title'          => __( 'ONLINE TEST', 'multiactiv-skin-diagnostics' ),
				'intro_description'    => __( 'Odgovorite na nekoliko kratkih pitanja i dobijte personalizovane preporuke proizvoda za vašu kožu.', 'multiactiv-skin-diagnostics' ),
				'intro_button_text'    => __( 'Start', 'multiactiv-skin-diagnostics' ),
				'products_limit'       => 12,
				'candidate_pool_limit' => 150,
				'fallback_enabled'     => true,
				'result_page_url'      => '',
				'result_title'         => __( 'Vaši preporučeni proizvodi', 'multiactiv-skin-diagnostics' ),
				'empty_result_message' => __( 'Trenutno nema proizvoda za izabrane odgovore.', 'multiactiv-skin-diagnostics' ),
				'show_price'           => true,
				'show_add_to_cart'     => false,
			),
			'questions'      => array(),
		);
	}

	/**
	 * Get stored questionnaire merged with defaults.
	 *
	 * @return array
	 */
	public function get_questionnaire() {
		$data = get_option( MASD_OPTION_KEY, array() );

		if ( ! is_array( $data ) ) {
			$data = array();
		}

		return $this->merge_defaults( $data );
	}

	/**
	 * Save questionnaire data.
	 *
	 * @param array $data Questionnaire data.
	 * @return bool
	 */
	public function save_questionnaire( array $data ) {
		$data['updated_at'] = time();

		return update_option( MASD_OPTION_KEY, $data, false );
	}

	/**
	 * Find an enabled answer by ID.
	 *
	 * @param string $answer_id Answer ID.
	 * @param array  $questionnaire Questionnaire data.
	 * @return array|null
	 */
	public function find_answer( $answer_id, array $questionnaire = array() ) {
		if ( empty( $questionnaire ) ) {
			$questionnaire = $this->get_questionnaire();
		}

		foreach ( $questionnaire['questions'] as $question ) {
			if ( empty( $question['enabled'] ) || empty( $question['answers'] ) ) {
				continue;
			}

			foreach ( $question['answers'] as $answer ) {
				if ( ! empty( $answer['enabled'] ) && isset( $answer['id'] ) && $answer_id === $answer['id'] ) {
					$answer['_question_id']   = isset( $question['id'] ) ? $question['id'] : '';
					$answer['_question_type'] = isset( $question['type'] ) ? $question['type'] : 'single';
					return $answer;
				}
			}
		}

		return null;
	}

	/**
	 * Merge top-level defaults.
	 *
	 * @param array $data Stored data.
	 * @return array
	 */
	private function merge_defaults( array $data ) {
		$defaults = $this->get_defaults();
		$data     = wp_parse_args( $data, $defaults );

		if ( ! isset( $data['settings'] ) || ! is_array( $data['settings'] ) ) {
			$data['settings'] = array();
		}

		$data['settings'] = wp_parse_args( $data['settings'], $defaults['settings'] );

		if ( ! isset( $data['questions'] ) || ! is_array( $data['questions'] ) ) {
			$data['questions'] = array();
		}

		return $data;
	}
}
