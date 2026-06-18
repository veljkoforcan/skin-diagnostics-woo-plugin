<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MASD_Recommendation_Cache {
	public function get( array $answer_ids, array $questionnaire ) {
		$key = $this->key( $answer_ids, $questionnaire );
		$ids = get_transient( $key );

		return is_array( $ids ) ? array_map( 'absint', $ids ) : false;
	}

	public function set( array $answer_ids, array $questionnaire, array $product_ids ) {
		set_transient( $this->key( $answer_ids, $questionnaire ), array_map( 'absint', $product_ids ), HOUR_IN_SECONDS );
	}

	private function key( array $answer_ids, array $questionnaire ) {
		sort( $answer_ids );
		$updated_at = isset( $questionnaire['updated_at'] ) ? absint( $questionnaire['updated_at'] ) : 0;

		return 'masd_rec_' . md5( wp_json_encode( $answer_ids ) . '|' . $updated_at . '|' . get_locale() );
	}
}
