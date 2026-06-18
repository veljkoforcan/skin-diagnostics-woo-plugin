<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MASD_Recommendation_Engine {
	private $repository;
	private $criteria_builder;
	private $candidate_query;
	private $scorer;
	private $cache;

	public function __construct( MASD_Questionnaire_Repository $repository ) {
		$this->repository       = $repository;
		$this->criteria_builder = new MASD_Criteria_Builder();
		$this->candidate_query  = new MASD_Candidate_Query();
		$this->scorer           = new MASD_Product_Scorer();
		$this->cache            = new MASD_Recommendation_Cache();
	}

	public function recommend( array $answer_ids, array $questionnaire ) {
		$cached = $this->cache->get( $answer_ids, $questionnaire );

		if ( false !== $cached ) {
			return $cached;
		}

		$criteria = $this->criteria_builder->build( $answer_ids, $questionnaire, $this->repository );
		$settings = isset( $questionnaire['settings'] ) ? $questionnaire['settings'] : array();
		$limit    = isset( $settings['products_limit'] ) ? absint( $settings['products_limit'] ) : 12;

		$candidate_ids = $this->candidate_query->get_candidate_ids( $criteria, $settings );
		$scored        = $this->scorer->score_products( $candidate_ids, $criteria );
		$product_ids   = array_slice( wp_list_pluck( $scored, 'id' ), 0, $limit );

		$product_ids = apply_filters( 'masd_final_product_ids', $product_ids, $answer_ids, $criteria, $questionnaire );

		$this->cache->set( $answer_ids, $questionnaire, $product_ids );

		return $product_ids;
	}
}
