<?php

/**
 * v3 comments endpoint controller.
 */

if (! defined('ABSPATH')) {
	exit;
}

if (! class_exists('ACF_To_REST_API_Comments_Controller')) {
	/**
	 * Handles ACF endpoint integration for comments.
	 */
	class ACF_To_REST_API_Comments_Controller extends ACF_To_REST_API_Controller
	{
		/**
		 * Initialize comments endpoint metadata.
		 */
		public function __construct()
		{
			$this->type      = 'comment';
			$this->rest_base = 'comments';
			parent::__construct();
		}

		/**
		 * Get comment items through the core REST comments controller.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return WP_REST_Response|WP_Error
		 */
		public function get_items($request)
		{
			$this->controller = new WP_REST_Comments_Controller;
			return parent::get_items($request);
		}
	}
}
