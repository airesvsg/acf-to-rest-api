<?php

/**
 * v3 users endpoint controller.
 */

if (! defined('ABSPATH')) {
	exit;
}

if (! class_exists('ACF_To_REST_API_Users_Controller')) {
	/**
	 * Handles ACF endpoint integration for users.
	 */
	class ACF_To_REST_API_Users_Controller extends ACF_To_REST_API_Controller
	{
		/**
		 * Initialize users endpoint metadata.
		 */
		public function __construct()
		{
			$this->type      = 'user';
			$this->rest_base = 'users';
			parent::__construct();
		}

		/**
		 * Get user items through the core REST users controller.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return WP_REST_Response|WP_Error
		 */
		public function get_items($request)
		{
			$this->controller = new WP_REST_Users_Controller;
			return parent::get_items($request);
		}
	}
}
