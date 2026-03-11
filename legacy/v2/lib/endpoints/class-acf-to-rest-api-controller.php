<?php

if (! defined('ABSPATH')) {
	exit;
}

if (! class_exists('ACF_To_REST_API_Controller')) {
	/**
	 * Legacy v2 controller for exposing ACF fields through REST endpoints.
	 */
	class ACF_To_REST_API_Controller extends WP_REST_Controller
	{

		/**
		 * Resource type handled by this controller.
		 *
		 * @var string
		 */
		protected $type;

		/**
		 * Current object identifier used by ACF operations.
		 *
		 * @var int|string|false
		 */
		protected $id;

		/**
		 * Create a controller instance for a resource type.
		 *
		 * @param string $type Resource type.
		 */
		public function __construct($type)
		{
			$this->type = apply_filters('acf/rest_api/type', $type);
			$this->namespace = 'acf/v2';
			$this->rest_base = $this->get_rest_base($this->type);
		}

		/**
		 * Register prepare and insert hooks for the resource type.
		 *
		 * @return void
		 */
		public function register_hooks()
		{
			if ($this->type) {
				add_filter('rest_prepare_' . $this->type, [$this, 'rest_prepare'], 10, 3);
				add_action('rest_insert_' . $this->type, [$this, 'rest_insert'], 10, 3);
			}
		}

		/**
		 * Register item routes for read and update operations.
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
		}

		/**
		 * Resolve the REST base for a resource type.
		 *
		 * @param string $type Resource type.
		 * @return string
		 */
		protected function get_rest_base($type)
		{
			global $wp_post_types;

			$default = apply_filters('acf/rest_api/default_rest_base', ! in_array($type, ['post', 'page']), $type);

			if ($default && isset($wp_post_types[$type]) && isset($wp_post_types[$type]->rest_base)) {
				return $wp_post_types[$type]->rest_base;
			}

			return $type;
		}

		/**
		 * Get ACF field data for a single item.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return array|WP_REST_Response
		 */
		public function get_item($request)
		{
			return $this->get_fields($request);
		}

		/**
		 * Check read permissions for a single item.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return bool
		 */
		public function get_item_permissions_check($request)
		{
			return apply_filters('acf/rest_api/item_permissions/get', true, $request, $this->type);
		}

		/**
		 * Inject ACF data into prepared REST responses.
		 *
		 * @param WP_REST_Response $response Response object.
		 * @param WP_Post|WP_Comment|WP_Term|WP_User $post Prepared object.
		 * @param WP_REST_Request $request Request object.
		 * @return WP_REST_Response|array
		 */
		public function rest_prepare($response, $post, $request)
		{
			return $this->get_fields($request, $response, $post);
		}

		/**
		 * Check update permissions for a single item.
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
		 * Build the matching core REST controller for permission checks.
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
				case 'term':
					$taxonomy = null;
					if ($request instanceof WP_REST_Request) {
						$taxonomy = $request->get_param('taxonomy');
					}

					if ($taxonomy && taxonomy_exists($taxonomy)) {
						return new WP_REST_Terms_Controller($taxonomy);
					}
					break;
				default:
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
		 * Update ACF field values for a single item.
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
						if (function_exists('acf_update_value')) {
							acf_update_value($value, $item['id'], $field);
						} elseif (function_exists('update_field')) {
							update_field($field['key'], $value, $item['id']);
						} else {
							do_action('acf/update_value', $value, $item['id'], $field);
						}
					}
				}

				return new WP_REST_Response($this->get_fields($request), 200);
			}

			return new WP_Error('cant_update_item', __('Cannot update item', 'acf-to-rest-api'), ['status' => 500]);
		}

		/**
		 * Handle REST insert hook by normalizing request id and updating ACF.
		 *
		 * @param mixed $object Inserted object.
		 * @param WP_REST_Request $request Request object.
		 * @param bool $creating Whether the object is being created.
		 * @return WP_REST_Response|WP_Error
		 */
		public function rest_insert($object, $request, $creating)
		{
			if ($request instanceof WP_REST_Request && ! $this->get_id($request) && $this->get_id($object)) {
				$request->set_param('id', $this->id);
			}

			return $this->update_item($request);
		}

		/**
		 * Prepare update payload for ACF field persistence.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return array|false
		 */
		public function prepare_item_for_database($request)
		{
			$item = false;

			if ($request instanceof WP_REST_Request) {
				$key  = apply_filters('acf/rest_api/key', 'fields', $request, $this->type);

				if (is_string($key) && ! empty($key)) {
					$data  = $request->get_param($key);
					$field = $request->get_param('field');

					$this->format_id($request);

					if ($this->id && is_array($data)) {
						$fields = $this->get_field_objects($this->id);

						if (is_array($fields) && ! empty($fields)) {
							if ($field && isset($data[$field])) {
								$data = [$field => $data[$field]];
							}

							$item = [
								'id'     => $this->id,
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
		 * Extract a numeric id from various object types and formats for ACF operations.
		 *
		 * @param mixed $object Object, response, request, or array containing an id.
		 * @return int|false
		 */
		protected function get_id($object)
		{
			$this->id = false;

			if (is_numeric($object)) {
				$this->id = $object;
			} elseif (is_array($object)) {
				$object = array_change_key_case($object, CASE_UPPER);
				if (array_key_exists('ID', $object)) {
					$this->id = $object['ID'];
				}
			} elseif (is_object($object)) {
				if ($object instanceof WP_REST_Response) {
					return $this->get_id($object->get_data());
				} elseif ($object instanceof WP_REST_Request) {
					$this->id = $object->get_param('id');
				} elseif (isset($object->ID)) {
					$this->id = $object->ID;
				} elseif (isset($object->comment_ID)) {
					$this->id = $object->comment_ID;
				} elseif (isset($object->term_id)) {
					$this->id = $object->term_id;
				}
			}

			$this->id = absint($this->id);

			return $this->id;
		}

		/**
		 * Convert a numeric id to the ACF object id format.
		 *
		 * @param mixed $object Source object used to determine id and taxonomy.
		 * @return string|int|false
		 */
		protected function format_id($object)
		{
			$this->get_id($object);

			switch ($this->type) {
				case 'comment':
					$this->id = 'comment_' . $this->id;
					break;
				case 'user':
					$this->id = 'user_' . $this->id;
					break;
				case 'term':
					if ($object instanceof WP_Term) {
						$taxonomy = $object->taxonomy;
					} elseif ($object instanceof WP_REST_Request) {
						$taxonomy = $object->get_param('taxonomy');
					}
					$this->id = $taxonomy . '_' . $this->id;
					break;
				case 'option':
					$this->id = 'options';
					break;
			}

			$this->id = apply_filters('acf/rest_api/id', $this->id);

			return $this->id;
		}

		/**
		 * Retrieve ACF fields for a request/object and optionally merge into response.
		 *
		 * @param WP_REST_Request|null $request Request object.
		 * @param WP_REST_Response|null $response Existing response.
		 * @param mixed $object Source object.
		 * @return WP_REST_Response|array
		 */
		protected function get_fields($request, $response = null, $object = null)
		{
			$data  = [];
			$field = null;
			$swap  = $response instanceof WP_REST_Response;

			if ($request instanceof WP_REST_Request) {
				$field = $request->get_param('field');
			}

			if ($swap) {
				$data = $response->get_data();
			}

			if (empty($object)) {
				if (! empty($request)) {
					$object = $request;
				} elseif (! empty($data)) {
					$object = $response;
				}
			}

			$this->format_id($object);

			if ($this->id) {
				if ($field) {
					$data = [$field => get_field($field, $this->id)];
				} else {
					$data['acf'] = get_fields($this->id);
				}
			} else {
				$data['acf'] = [];
			}

			if ($swap) {
				$response->data = $data;
				$data = $response;
			}

			return apply_filters('acf/rest_api/' . $this->type . '/get_fields', $data, $request, $response, $object);
		}

		/**
		 * Get registered ACF field definitions for an ACF object id.
		 *
		 * @param string|int $id ACF object id.
		 * @return array|false
		 */
		protected function get_field_objects($id)
		{
			if (empty($id)) {
				return false;
			}

			$fields     = [];
			$fields_tmp = [];

			if (function_exists('acf_get_field_groups') && function_exists('acf_get_fields') && function_exists('acf_extract_var')) {
				$field_groups = acf_get_field_groups(['post_id' => $id]);

				if (is_array($field_groups) && ! empty($field_groups)) {
					foreach ($field_groups as $field_group) {
						$field_group_fields = acf_get_fields($field_group);
						if (is_array($field_group_fields) && ! empty($field_group_fields)) {
							foreach (array_keys($field_group_fields) as $i) {
								$fields_tmp[] = acf_extract_var($field_group_fields, $i);
							}
						}
					}
				}
			} else {
				if (strpos($id, 'user_') !== false) {
					$filter = ['ef_user' => str_replace('user_', '', $id)];
				} elseif (strpos($id, 'taxonomy_') !== false) {
					$filter = ['ef_taxonomy' => str_replace('taxonomy_', '', $id)];
				} else {
					$filter = ['post_id' => $id];
				}

				$field_groups = apply_filters('acf/location/match_field_groups', [], $filter);
				$acfs = apply_filters('acf/get_field_groups', []);

				if (is_array($acfs) && ! empty($acfs) && is_array($field_groups) && ! empty($field_groups)) {
					foreach ($acfs as $acf) {
						if (in_array($acf['id'], $field_groups)) {
							$fields_tmp = array_merge($fields_tmp, apply_filters('acf/field_group/get_fields', [], $acf['id']));
						}
					}
				}
			}

			if (is_array($fields_tmp) && ! empty($fields_tmp)) {
				foreach ($fields_tmp as $field) {
					if (is_array($field) && isset($field['name'])) {
						$fields[$field['name']] = $field;
					}
				}
			}

			return $fields;
		}
	}
}
