<?php

/**
 * Adds and manages ACF field REST-related settings.
 */

if (! defined('ABSPATH')) {
	exit;
}

if (! class_exists('ACF_To_REST_API_ACF_Field_Settings')) {
	/**
	 * Registers extra ACF field settings used by the REST integration.
	 */
	class ACF_To_REST_API_ACF_Field_Settings
	{
		/**
		 * Block direct instantiation.
		 */
		private function __construct()
		{
		}

		public static function hooks()
		{
			/**
			 * Register ACF hooks for field setting rendering.
			 *
			 * @return void
			 */
			if (function_exists('acf_render_field_setting')) {
				add_action('acf/render_field_settings', [__CLASS__, 'render_field_settings']);
			} else {
				add_action('acf/create_field_options', [__CLASS__, 'render_field_settings']);
			}
		}

		/**
		 * Render REST-related field settings for an ACF field.
		 *
		 * @param array $field ACF field definition.
		 * @return void
		 */
		public static function render_field_settings($field)
		{
			if (apply_filters('acf/rest_api/field_settings/show_in_rest', false)) {
				self::show_in_rest($field);
			}

			if (apply_filters('acf/rest_api/field_settings/edit_in_rest', false)) {
				self::edit_in_rest($field);
			}
		}

		/**
		 * Render the edit_in_rest setting.
		 *
		 * @param array $field ACF field definition.
		 * @return void
		 */
		private static function edit_in_rest($field)
		{
			if (function_exists('acf_render_field_setting')) {
				acf_render_field_setting($field, [
					'label'         => __('Edit in REST API?', 'acf-to-rest-api'),
					'instructions'  => '',
					'type'          => 'true_false',
					'name'          => 'edit_in_rest',
					'ui'            => 1,
					'class'         => 'field-edit_in_rest',
					'default_value' => 0,
				], true);
			} else { ?>
				<tr>
					<td class="label">
						<label><?php esc_html_e('Edit in REST API?', 'acf-to-rest-api'); ?></label>
					</td>
					<td>
						<?php
						if (! isset($field['edit_in_rest'])) {
							$field['edit_in_rest'] = 0;
						}
						do_action('acf/create_field', [
							'type'          => 'radio',
							'name'          => 'fields[' . $field['name'] . '][edit_in_rest]',
							'value'         => $field['edit_in_rest'],
							'layout'        => 'horizontal',
							'choices'       => [
								1 => __('Yes', 'acf-to-rest-api'),
								0 => __('No', 'acf-to-rest-api'),
							],
						]); ?>
					</td>
				</tr>
				<?php
			}
		}

		/**
		 * Render the show_in_rest setting.
		 *
		 * @param array $field ACF field definition.
		 * @return void
		 */
		private static function show_in_rest($field)
		{
			if (function_exists('acf_render_field_setting')) {
				acf_render_field_setting($field, [
					'label'         => __('Show in REST API?', 'acf-to-rest-api'),
					'instructions'  => '',
					'type'          => 'true_false',
					'name'          => 'show_in_rest',
					'ui'            => 1,
					'class'         => 'field-show_in_rest',
					'default_value' => 0,
				], true);
			} else { ?>
				<tr>
					<td class="label">
						<label><?php esc_html_e('Show in REST API?', 'acf-to-rest-api'); ?></label>
					</td>
					<td>
						<?php
						if (! isset($field['show_in_rest'])) {
							$field['show_in_rest'] = 0;
						}
						do_action('acf/create_field', [
							'type'          => 'radio',
							'name'          => 'fields[' . $field['name'] . '][show_in_rest]',
							'value'         => $field['show_in_rest'],
							'layout'        => 'horizontal',
							'choices'       => [
								1 => __('Yes', 'acf-to-rest-api'),
								0 => __('No', 'acf-to-rest-api'),
							],
						]); ?>
					</td>
				</tr>
				<?php
			}
		}
	}
}
