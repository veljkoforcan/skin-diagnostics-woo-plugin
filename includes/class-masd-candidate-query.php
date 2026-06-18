<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MASD_Candidate_Query {
	public function get_candidate_ids( array $criteria, array $settings ) {
		if ( empty( $criteria['taxonomies'] ) ) {
			return array();
		}

		$criteria_tax_query = array( 'relation' => 'OR' );

		foreach ( $criteria['taxonomies'] as $taxonomy => $weighted_terms ) {
			$term_ids = array_map( 'absint', array_keys( $weighted_terms ) );

			if ( empty( $term_ids ) ) {
				continue;
			}

			$criteria_tax_query[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'term_id',
				'terms'    => $term_ids,
				'operator' => 'IN',
			);
		}

		if ( count( $criteria_tax_query ) < 2 ) {
			return array();
		}

		$tax_query = array(
			'relation' => 'AND',
			$criteria_tax_query,
		);

		if ( function_exists( 'wc_get_product_visibility_term_ids' ) ) {
			$visibility_terms = wc_get_product_visibility_term_ids();

			if ( ! empty( $visibility_terms['exclude-from-catalog'] ) ) {
				$tax_query[] = array(
					'taxonomy' => 'product_visibility',
					'field'    => 'term_taxonomy_id',
					'terms'    => array( absint( $visibility_terms['exclude-from-catalog'] ) ),
					'operator' => 'NOT IN',
				);
			}
		}

		$limit = isset( $settings['candidate_pool_limit'] ) ? absint( $settings['candidate_pool_limit'] ) : 150;

		$query = new WP_Query(
			array(
				'post_type'              => 'product',
				'post_status'            => 'publish',
				'fields'                 => 'ids',
				'posts_per_page'         => $limit,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => true,
				'tax_query'              => $tax_query,
			)
		);

		return array_map( 'absint', $query->posts );
	}
}
