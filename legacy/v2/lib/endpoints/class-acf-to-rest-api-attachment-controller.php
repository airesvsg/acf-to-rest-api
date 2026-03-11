<?php

/**
 * Legacy v2 attachment endpoint controller.
 */

if (! defined('ABSPATH')) {
	exit;
}

if (! class_exists('ACF_To_REST_API_Attachment_Controller')) {
	/**
	 * Legacy controller for media attachment endpoints.
	 */
	class ACF_To_REST_API_Attachment_Controller extends ACF_To_REST_API_Controller
	{
		/**
		 * Force attachment type before registering hooks.
		 *
		 * @return void
		 */
		public function register_hooks()
		{
			$this->type = 'attachment';
			parent::register_hooks();
		}
	}
}
