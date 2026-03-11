<?php

if (! defined('ABSPATH')) {
	exit;
}

if (! class_exists('ACF_To_REST_API_Donation')) {

	/**
	 * Handles donation notice display and dismissal in the WordPress admin.
	 */
	class ACF_To_REST_API_Donation
	{

		/**
		 * External donation link used in plugin notices and settings.
		 *
		 * @var string
		 */
		const DONATION_URL = 'https://www.paypal.com/donate?hosted_button_id=P4DVDKW4ZV7GE&source=url';

		/**
		 * User meta key used to track dismissed version.
		 *
		 * @var string
		 */
		private static $version_meta = 'acf_to_rest_api_donation_version';

		/**
		 * Nonce action for AJAX dismissal endpoint.
		 *
		 * @var string
		 */
		private static $action_nonce = 'acf-to-rest-api-ajax-nonce';

		/**
		 * Initialize hooks for donation notice behavior.
		 *
		 * @return void
		 */
		public static function init()
		{
			self::hooks();
		}

		/**
		 * Register admin hooks and AJAX handlers.
		 *
		 * @return void
		 */
		private static function hooks()
		{
			if (self::show()) {
				add_action('admin_notices', [__CLASS__, 'donation_notice']);
				add_action('admin_enqueue_scripts', [__CLASS__, 'admin_enqueue_scripts']);
				add_action('wp_ajax_acf_to_rest_api_dismiss_notice', [__CLASS__, 'dismiss_notice']);
			}
			add_action('admin_enqueue_scripts', [__CLASS__, 'admin_enqueue_styles']);
		}

		/**
		 * Enqueue admin styles for the donation notice.
		 *
		 * @return void
		 */
		public static function admin_enqueue_styles()
		{
			wp_enqueue_style('acf_to_rest_api_donation', plugins_url('assets/css/acf-to-rest-api-donation.css', dirname(__FILE__) . '/../../../../'), [], ACF_To_REST_API::VERSION);
		}

		/**
		 * Enqueue admin scripts and localize AJAX settings.
		 *
		 * @return void
		 */
		public static function admin_enqueue_scripts()
		{
			wp_enqueue_script('acf_to_rest_api_donation', plugins_url('assets/js/acf-to-rest-api-donation.js', dirname(__FILE__) . '/../../../../'), ['jquery'], ACF_To_REST_API::VERSION, true);
			wp_localize_script('acf_to_rest_api_donation', 'acf_to_rest_api_donation', [
				'ajax_url' => admin_url('admin-ajax.php'),
				'nonce'    => wp_create_nonce(self::$action_nonce),
			]);
		}

		/**
		 * Render the donation notice markup.
		 *
		 * @return void
		 */
		public static function donation_notice()
		{
			include dirname(__FILE__) . '/../views/html-notice-donation.php';
		}

		/**
		 * AJAX handler for dismissing the donation notice for the current user.
		 *
		 * @return void
		 */
		public static function dismiss_notice()
		{
			if (! is_user_logged_in()) {
				wp_die();
			}

			check_ajax_referer(self::$action_nonce, 'nonce');

			$user_id = get_current_user_id();
			if ($user_id) {
				update_user_meta($user_id, self::$version_meta, ACF_To_REST_API::VERSION);
			}

			exit;
		}

		/**
		 * Determine whether the donation notice should be shown.
		 *
		 * @return bool
		 */
		private static function show()
		{
			$version = null;
			$user_id = get_current_user_id();

			if ($user_id) {
				$version = get_user_meta($user_id, self::$version_meta, true);
			}

			return is_admin() && $version !== ACF_To_REST_API::VERSION;
		}
	}

	add_action('admin_init', ['ACF_To_REST_API_Donation', 'init']);
}
