<?php

/**
 * Base v3 endpoint controller for ACF REST integration.
 */

if (! defined('ABSPATH')) {
	exit;
}

if (! class_exists('ACF_To_REST_API_Controller')) {
	/**
	 * Base controller for v3 ACF REST endpoints.
	 */
	class ACF_To_REST_API_Controller extends WP_REST_Controller
	{
		/**
		 * ACF API adapter instance.
		 *
		 * @var ACF_To_REST_API_ACF_API|null
		 */
		protected $acf        = null;

		/**
		 * Resource type handled by this controller.
		 *
		 * @var string|null
		 */
		protected $type       = null;

		/**
		 * Core REST controller used for list requests.
		 *
		 * @var WP_REST_Controller|null
		 */
		protected $controller = null;

		/**
		 * Default pagination/query parameters for list requests.
		 *
		 * @var array
		 */
		protected static $default_params = [
			'page'     => 1,
			'per_page' => 10,
			'orderby'  => 'id',
		];

		/**
		 * Create base controller and ACF API adapter.
		 *
		 * @param mixed $type Optional type metadata.
		 */
		public function __construct($type = null)
		{
			$this->namespace = 'acf/v3';
			$this->acf = new ACF_To_REST_API_ACF_API($this->type, get_class($this));
		}

		/**
		 * Register REST insert hook.
		 *
		 * @return void
		 */
		public function register_hooks()
		{
			add_action('rest_insert_' . $this->type, [$this, 'rest_insert'], 10, 3);
		}

		/**
		 * Register single-item and collection routes.
		 *
		 * @return void
		 */
		public function register_routes()
		{
			register_rest_route($this->namespace, '/' . $this->rest_base . '/(?P<id>[\d]+)/?(?P<field>[\w\-\_]+)?', [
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

			register_rest_route($this->namespace, '/' . $this->rest_base, [
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [$this, 'get_items'],
					'permission_callback' => [$this, 'get_items_permissions_check'],
				],
			]);
		}

		/**
		 * Register the `acf` field on the resource type.
		 *
		 * @return void
		 */
		public function register_field()
		{
			register_rest_field($this->type, 'acf', [
				'get_callback' => [$this, 'register_field_callback'],
				'schema' => [
					'description' => __('Expose advanced custom fields.', 'acf-to-rest-api'),
					'type'        => 'object',
				],
			]);
		}

		/**
		 * REST field callback for `acf` data.
		 *
		 * @param array $data Resource payload.
		 * @return array
		 */
		public function register_field_callback($data)
		{
			$fields = $this->acf->get_fields($data);
			return $fields['acf'];
		}

		/**
		 * Register all routes, hooks, and fields.
		 *
		 * @return void
		 */
		public function register()
		{
			$this->register_routes();
			$this->register_hooks();
			$this->register_field();
		}

		/**
		 * Read a single resource ACF payload.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return WP_REST_Response
		 */
		public function get_item($request)
		{
			$fields = $this->acf->get_fields($request);
			return rest_ensure_response($fields);
		}

		/**
		 * Permission check for reading a single item.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return bool
		 */
		public function get_item_permissions_check($request)
		{
			return apply_filters('acf/rest_api/item_permissions/get', true, $request, $this->type);
		}

		/**
		 * Read a collection of items with reduced ACF payloads.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return WP_REST_Response|WP_Error
		 */
		public function get_items($request)
		{
			if (! method_exists($this->controller, 'get_items')) {
				return new WP_Error('cant_get_items', __('Cannot get items', 'acf-to-rest-api'), ['status' => 500]);
			}

			$this->set_default_parameters($request);
			$data = $this->controller->get_items($request)->get_data();

			$response = [];
			if (! empty($data)) {
				foreach ($data as $v) {
					if (isset($v['acf'])) {
						$response[] = [
							'id'  => $v['id'],
							'acf' => $v['acf'],
						];
					}
				}
			}

			return apply_filters('acf/rest_api/' . $this->type . '/get_items', rest_ensure_response($response), rest_ensure_request($request));
		}

		/**
		 * Permission check for reading item collections.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return bool
		 */
		public function get_items_permissions_check($request)
		{
			return apply_filters('acf/rest_api/items_permissions/get', true, $request, $this->type);
		}

		/**
		 * Permission check for updating an item.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return bool
		 */
		public function update_item_permissions_check($request)
		{
			if ('option' === $this->type) {
				$permission = current_user_can('manage_options');
			} else {
				$permission = current_user_can('edit_posts');
				$controller = $this->get_native_controller($request);
				if ($controller && method_exists($controller, 'update_item_permissions_check')) {
					$permission = $controller->update_item_permissions_check($request);
				}
			}

			return apply_filters('acf/rest_api/item_permissions/update', $permission, $request, $this->type);
		}

		/**
		 * Resolve matching core REST controller for permission delegation.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return WP_REST_Controller|null
		 */
		protected function get_native_controller($request)
		{
			switch ($this->type) {
				case 'comment':
					return new WP_REST_Comments_Controller;
				case 'user':
					return new WP_REST_Users_Controller;
				default:
					if (taxonomy_exists($this->type)) {
						return new WP_REST_Terms_Controller($this->type);
					}

					if (post_type_exists($this->type)) {
						if ('attachment' === $this->type) {
							return new WP_REST_Attachments_Controller($this->type);
						}

						return new WP_REST_Posts_Controller($this->type);
					}
					break;
			}

			return null;
		}

		/**
		 * Persist ACF values for an item update request.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return WP_REST_Response|WP_Error
		 */
		public function update_item($request)
		{
			$item = $this->prepare_item_for_database($request);
			if (is_array($item) && count($item) > 0) {
				foreach ($item['data'] as $key => $value) {
					if (isset($item['fields'][$key]['key'])) {
						$field = $item['fields'][$key];
						$edit  = $this->acf->edit_in_rest($field);
						if ($edit) {
							if (function_exists('acf_update_value')) {
								acf_update_value($value, $item['id'], $field);
							} elseif (function_exists('update_field')) {
								update_field($field['key'], $value, $item['id']);
							} else {
								do_action('acf/update_value', $value, $item['id'], $field);
							}
						}
					}
				}

				return new WP_REST_Response($this->acf->get_fields($request), 200);
			}

			return new WP_Error('cant_update_item', __('Cannot update item', 'acf-to-rest-api'), ['status' => 500]);
		}

		/**
		 * Handle REST insert hook by setting id and updating ACF values.
		 *
		 * @param mixed $object Inserted object.
		 * @param WP_REST_Request $request Request object.
		 * @param bool $creating Whether this is a create operation.
		 * @return WP_REST_Response|WP_Error
		 */
		public function rest_insert($object, $request, $creating)
		{
			if ($request instanceof WP_REST_Request) {
				$id = $this->acf->get_id($object);
				if (! $id) {
					$id = $this->acf->get_id($request);
				}
				$request->set_param('id', $id);
			}

			return $this->update_item($request);
		}

		/**
		 * Build update payload from request and available ACF fields.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return array|false
		 */
		public function prepare_item_for_database($request)
		{
			$item = false;
			if ($request instanceof WP_REST_Request) {
				$key = apply_filters('acf/rest_api/key', 'fields', $request, $this->type);
				if (is_string($key) && ! empty($key)) {
					$data  = $request->get_param($key);
					$field = $request->get_param('field');
					$id    = $this->acf->get_id($request);
					if ($id && is_array($data)) {
						$fields = $this->acf->get_field_objects($id);
						if (is_array($fields) && ! empty($fields)) {
							if ($field && isset($data[$field])) {
								$data = [$field => $data[$field]];
							}
							$item = [
								'id'     => $id,
								'fields' => $fields,
								'data'   => $data,
							];
						}
					}
				}
			}
			return apply_filters('acf/rest_api/' . $this->type . '/prepare_item', $item, $request);
		}

		/**
		 * Apply default list query params when absent.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return void
		 */
		protected function set_default_parameters(&$request)
		{
			if ($request instanceof WP_REST_Request) {
				$params = $request->get_params();
				foreach (self::$default_params as $k => $v) {
					if (! isset($params[$k])) {
						$request->set_param($k, $v);
					}
				}
			}
		}
	}
}
