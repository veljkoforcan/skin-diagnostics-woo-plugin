<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MASD_Product_Scorer {
	public function score_products( array $product_ids, array $criteria ) {
		$scored = array();

		foreach ( $product_ids as $product_id ) {
			$product_id = absint( $product_id );
			$score      = 0;
			$matches    = 0;
			$tax_hits   = array();

			foreach ( $criteria['taxonomies'] as $taxonomy => $weighted_terms ) {
				$product_terms = wp_get_post_terms( $product_id, $taxonomy, array( 'fields' => 'ids' ) );

				if ( is_wp_error( $product_terms ) || empty( $product_terms ) ) {
					continue;
				}

				foreach ( $weighted_terms as $term_id => $weight ) {
					if ( in_array( absint( $term_id ), array_map( 'absint', $product_terms ), true ) ) {
						$score += absint( $weight );
						$matches++;
						$tax_hits[ $taxonomy ] = true;
					}
				}
			}

			if ( $score > 0 ) {
				$scored[] = array(
					'id'                 => $product_id,
					'score'              => $score,
					'matches'            => $matches,
					'matched_taxonomies' => count( $tax_hits ),
					'menu_order'         => absint( get_post_field( 'menu_order', $product_id ) ),
					'date'               => get_post_time( 'U', true, $product_id ),
				);
			}
		}

		usort( $scored, array( $this, 'sort_scored_products' ) );

		return $scored;
	}

	private function sort_scored_products( $a, $b ) {
		foreach ( array( 'score', 'matches', 'matched_taxonomies' ) as $key ) {
			if ( $a[ $key ] !== $b[ $key ] ) {
				return $b[ $key ] - $a[ $key ];
			}
		}

		if ( $a['menu_order'] !== $b['menu_order'] ) {
			return $a['menu_order'] - $b['menu_order'];
		}

		return $b['date'] - $a['date'];
	}
}
