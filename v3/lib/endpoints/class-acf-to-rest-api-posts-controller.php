<?php

/**
 * v3 posts endpoint controller.
 */

if (! defined('ABSPATH')) {
	exit;
}

if (! class_exists('ACF_To_REST_API_Posts_Controller')) {
	/**
	 * Handles ACF endpoint integration for post types.
	 */
	class ACF_To_REST_API_Posts_Controller extends ACF_To_REST_API_Controller
	{
		/**
		 * Initialize controller using post type details.
		 *
		 * @param WP_Post_Type $type Post type object.
		 */
		public function __construct($type)
		{
			$this->type      = $type->name;
			$this->rest_base = ! empty($type->rest_base) ? $type->rest_base : $type->name;
			parent::__construct($type);
		}

		/**
		 * Get post items through the core REST posts controller.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return WP_REST_Response|WP_Error
		 */
		public function get_items($request)
		{
			$this->controller = new WP_REST_Posts_Controller($this->type);
			return parent::get_items($request);
		}
	}
}
