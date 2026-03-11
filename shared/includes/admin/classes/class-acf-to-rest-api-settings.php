<?php

if (! defined('ABSPATH')) {
	exit;
}

if (! class_exists('ACF_To_REST_API_Settings')) {

	/**
	 * Registers and persists plugin settings in the admin area.
	 */
	class ACF_To_REST_API_Settings
	{

		/**
		 * Project GitHub URL displayed in plugin metadata.
		 *
		 * @var string
		 */
		private static $github_url   = 'http://github.com/airesvsg/acf-to-rest-api';

		/**
		 * Initialize hooks and setting persistence.
		 *
		 * @return void
		 */
		public static function init()
		{
			self::hooks();
			self::save();
		}

		/**
		 * Register admin hooks and plugin metadata filters.
		 *
		 * @return void
		 */
		private static function hooks()
		{
			if (ACF_To_REST_API::is_plugin_active('all')) {
				if (current_user_can('manage_options') && ! defined('ACF_TO_REST_API_REQUEST_VERSION')) {
					add_action('admin_init', [__CLASS__, 'acf_admin_setting']);
					add_filter('plugin_action_links_acf-to-rest-api/class-acf-to-rest-api.php', [__CLASS__, 'plugin_action_links']);
				}

				add_filter('plugin_row_meta', [__CLASS__, 'plugin_row_meta'], 10, 3);
			}
		}

		/**
		 * Render settings section description.
		 *
		 * @return void
		 */
		public static function add_settings_section()
		{
			include_once dirname(__FILE__) . '/../views/html-settings-section.php';
		}

		/**
		 * Render settings field markup.
		 *
		 * @param array $args Field arguments.
		 * @return void
		 */
		public static function add_settings_field($args)
		{
			$request_version = ACF_To_REST_API::handle_request_version();

			include_once dirname(__FILE__) . '/../views/html-settings-field.php';
		}

		/**
		 * Add a Settings link to plugin action links.
		 *
		 * @param array $actions Existing action links.
		 * @return array
		 */
		public static function plugin_action_links($actions)
		{
			if (! empty($actions)) {
				$new_actions = [
					'acf_to_rest_api_settings' => sprintf('<a href="%s">%s</a>', admin_url('options-permalink.php#acf-to-rest-api-settings'), esc_html__('Settings', 'acf-to-rest-api')),
				];

				$new_actions += $actions;

				return $new_actions;
			}

			return $actions;
		}

		/**
		 * Add extra metadata links on the plugins screen.
		 *
		 * @param array $plugin_meta Existing plugin metadata links.
		 * @param string $plugin_file Plugin file path.
		 * @param array $plugin_data Plugin header data.
		 * @return array
		 */
		public static function plugin_row_meta($plugin_meta, $plugin_file, $plugin_data)
		{
			if (isset($plugin_data['slug']) && 'acf-to-rest-api' == $plugin_data['slug']) {
				$plugin_meta['acf-to-rest-api-github'] = sprintf('<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>', esc_url(self::$github_url), esc_html__('Fork me on GitHub'));
				$plugin_meta['acf_to_rest_api_donation'] = sprintf('<a href="%s" target="_blank" rel="noopener noreferrer" class="acf-to-rest-api-donation-button"><span class="dashicons dashicons-heart"></span> %s</a>', esc_url(ACF_To_REST_API_Donation::DONATION_URL), esc_html__('Make a donation', 'acf-to-rest-api'));
			}

			return $plugin_meta;
		}

		/**
		 * Register settings section and field on the Permalink settings screen.
		 *
		 * @return void
		 */
		public static function acf_admin_setting()
		{
			add_settings_section(
				'acf_to_rest_api_settings_section',
				__('ACF to REST API', 'acf-to-rest-api'),
				[__CLASS__, 'add_settings_section'],
				'permalink'
			);

			add_settings_field(
				'acf_to_rest_api_request_version',
				__('Request Version', 'acf-to-rest-api'),
				[__CLASS__, 'add_settings_field'],
				'permalink',
				'acf_to_rest_api_settings_section'
			);
		}

		/**
		 * Persist posted settings after capability and nonce checks.
		 *
		 * @return void
		 */
		private static function save()
		{
			if (! is_admin()) {
				return;
			}

			if (! isset($_POST['acf_to_rest_api_settings'])) {
				return;
			}

			if (! current_user_can('manage_options')) {
				return;
			}

			if (! isset($_POST['acf_to_rest_api_settings_nonce'])) {
				return;
			}

			if (! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['acf_to_rest_api_settings_nonce'])), 'acf_to_rest_api_settings_save')) {
				return;
			}

			$settings = wp_unslash($_POST['acf_to_rest_api_settings']);
			if (is_array($settings) && array_key_exists('request_version', $settings)) {
				update_option('acf_to_rest_api_request_version', absint($settings['request_version']));
			}
		}
	}

	ACF_To_REST_API_Settings::init();
}
