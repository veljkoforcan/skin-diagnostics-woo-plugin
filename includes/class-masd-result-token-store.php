<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MASD_Result_Token_Store {
	public function create( array $answer_ids, array $product_ids, array $questionnaire ) {
		$token = wp_generate_password( 32, false, false );

		set_transient(
			$this->key( $token ),
			array(
				'answer_ids'   => array_values( $answer_ids ),
				'product_ids'  => array_map( 'absint', $product_ids ),
				'created_at'   => time(),
				'updated_at'   => isset( $questionnaire['updated_at'] ) ? absint( $questionnaire['updated_at'] ) : 0,
				'settings'     => isset( $questionnaire['settings'] ) ? $questionnaire['settings'] : array(),
			),
			2 * HOUR_IN_SECONDS
		);

		return $token;
	}

	public function get( $token ) {
		$token = sanitize_text_field( $token );

		if ( '' === $token ) {
			return false;
		}

		$result = get_transient( $this->key( $token ) );

		return is_array( $result ) ? $result : false;
	}

	private function key( $token ) {
		return 'masd_result_' . hash( 'sha256', $token );
	}
}
