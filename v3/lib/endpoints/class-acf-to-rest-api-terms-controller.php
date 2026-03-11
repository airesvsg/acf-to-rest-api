<?php

/**
 * v3 terms endpoint controller.
 */

if (! defined('ABSPATH')) {
	exit;
}

if (! class_exists('ACF_To_REST_API_Terms_Controller')) {
	/**
	 * Handles ACF endpoint integration for taxonomies.
	 */
	class ACF_To_REST_API_Terms_Controller extends ACF_To_REST_API_Controller
	{
		/**
		 * Initialize controller using taxonomy details.
		 *
		 * @param WP_Taxonomy $type Taxonomy object.
		 */
		public function __construct($type)
		{
			$this->type      = $type->name;
			$this->rest_base = ! empty($type->rest_base) ? $type->rest_base : $type->name;
			parent::__construct($type);
		}

		/**
		 * Get taxonomy terms through the core REST terms controller.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return WP_REST_Response|WP_Error
		 */
		public function get_items($request)
		{
			$this->controller = new WP_REST_Terms_Controller($this->type);
			return parent::get_items($request);
		}
	}
}
