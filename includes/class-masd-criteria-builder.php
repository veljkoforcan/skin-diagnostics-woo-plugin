<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MASD_Criteria_Builder {
	public function build( array $answer_ids, array $questionnaire, MASD_Questionnaire_Repository $repository ) {
		$criteria = array(
			'answers'    => array(),
			'taxonomies' => array(),
			'rule_map'   => array(),
		);

		foreach ( $answer_ids as $answer_id ) {
			$answer = $repository->find_answer( $answer_id, $questionnaire );

			if ( ! $answer ) {
				continue;
			}

			$criteria['answers'][ $answer['id'] ] = $answer;
			$weight = isset( $answer['weight'] ) ? absint( $answer['weight'] ) : 1;

			if ( ! empty( $answer['rules']['product_cat'] ) ) {
				foreach ( $answer['rules']['product_cat'] as $term_id ) {
					$this->add_rule( $criteria, 'product_cat', absint( $term_id ), $weight );
				}
			}

			if ( ! empty( $answer['rules']['attributes'] ) ) {
				foreach ( $answer['rules']['attributes'] as $taxonomy => $term_ids ) {
					foreach ( $term_ids as $term_id ) {
						$this->add_rule( $criteria, sanitize_key( $taxonomy ), absint( $term_id ), $weight );
					}
				}
			}
		}

		return $criteria;
	}

	private function add_rule( array &$criteria, $taxonomy, $term_id, $weight ) {
		if ( ! $term_id || ! taxonomy_exists( $taxonomy ) ) {
			return;
		}

		if ( ! isset( $criteria['taxonomies'][ $taxonomy ] ) ) {
			$criteria['taxonomies'][ $taxonomy ] = array();
		}

		if ( ! isset( $criteria['taxonomies'][ $taxonomy ][ $term_id ] ) ) {
			$criteria['taxonomies'][ $taxonomy ][ $term_id ] = 0;
		}

		$criteria['taxonomies'][ $taxonomy ][ $term_id ] += $weight;
		$criteria['rule_map'][ $taxonomy . ':' . $term_id ] = $criteria['taxonomies'][ $taxonomy ][ $term_id ];
	}
}
