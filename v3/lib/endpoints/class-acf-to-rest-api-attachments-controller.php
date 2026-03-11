<?php

/**
 * v3 attachments endpoint controller.
 */

if (! defined('ABSPATH')) {
	exit;
}

if (! class_exists('ACF_To_REST_API_Attachments_Controller')) {
	/**
	 * Handles ACF endpoint integration for media attachments.
	 */
	class ACF_To_REST_API_Attachments_Controller extends ACF_To_REST_API_Controller
	{
		/**
		 * Initialize controller using attachment post type details.
		 *
		 * @param WP_Post_Type $type Attachment post type object.
		 */
		public function __construct($type)
		{
			$this->type      = $type->name;
			$this->rest_base = ! empty($type->rest_base) ? $type->rest_base : $type->name;
			parent::__construct($type);
		}

		/**
		 * Get attachment items through the core REST attachments controller.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return WP_REST_Response|WP_Error
		 */
		public function get_items($request)
		{
			$this->controller = new WP_REST_Attachments_Controller($this->type);
			return parent::get_items($request);
		}
	}
}
