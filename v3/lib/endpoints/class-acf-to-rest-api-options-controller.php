<?php

/**
 * v3 options endpoint controller.
 */

if (! defined('ABSPATH')) {
	exit;
}

if (! class_exists('ACF_To_REST_API_Options_Controller')) {
	/**
	 * Handles ACF endpoint integration for options pages.
	 */
	class ACF_To_REST_API_Options_Controller extends ACF_To_REST_API_Controller
	{
		/**
		 * Initialize options endpoint metadata.
		 */
		public function __construct()
		{
			$this->type      = 'option';
			$this->rest_base = 'options';
			parent::__construct();
		}

		/**
		 * Register options routes with string identifiers.
		 *
		 * @return void
		 */
		public function register_routes()
		{
			register_rest_route($this->namespace, '/' . $this->rest_base . '/(?P<id>[\w\-\_]+)/?(?P<field>[\w\-\_]+)?', [
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [$this, 'get_item'],
					'permission_callback' => [$this, 'get_item_permissions_check'],
				],
				[
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => [$this, 'update_item'],
					'permission_callback' => [$this, 'update_item_permissions_check'],
				],
			]);
		}
	}
}
