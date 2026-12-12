<?php
/**
 * File for an object to handle basic methods tasks.
 *
 * The methods should use the default get_option() and update_option() for each setting.
 *
 * @package easy-settings-for-wordpress
 */

declare(strict_types=1);

namespace easySettingsForWordPress;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use WP_REST_Request;
use WP_REST_Server;

/**
 * Object to handle basic methods tasks.
 */
class Method_Base {
	/**
	 * Set settings object.
	 *
	 * @var Settings
	 */
	protected Settings $settings_obj;

	/**
	 * The internal name of this method.
	 *
	 * @var string
	 */
	protected string $name = '';

	/**
	 * Return the settings object to use.
	 *
	 * @return Settings
	 */
	public function get_settings_obj(): Settings {
		return $this->settings_obj;
	}

	/**
	 * Initialize this object.
	 *
	 * @return void
	 */
	public function init(): void {
		// register settings.
		add_action( 'admin_init', array( $this, 'register_settings_for_admin' ) );
		add_action( 'rest_api_init', array( $this, 'register_settings_for_rest' ) );

		// support the classic error handler.
		add_filter( 'rest_pre_dispatch', array( $this, 'load_settings_api_helpers' ), 10, 3 );
		add_filter( 'rest_request_after_callbacks', array( $this, 'attach_settings_errors_to_response' ), 10, 3 );

		// register the settings during WP CLI run.
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			add_action( 'init', array( $this, 'register_settings' ), 200 );
		}

		// register only the callbacks of the settings during WP Cron run.
		// The Settings API and the REST schema are not used there, but the read and save callbacks (e.g. to decrypt values) are.
		if ( wp_doing_cron() ) {
			add_action( 'init', array( $this, 'register_callbacks' ), 200 );
		}
	}

	/**
	 * Run these tasks during activation of the plugin.
	 *
	 * @return void
	 */
	public function activation(): void {}

	/**
	 * Delete all settings.
	 *
	 * @return void
	 */
	public function delete_settings(): void {}

	/**
	 * Register the handling of get_option() and update_option() for each setting field,
	 * which should be read and write from the global settings field.
	 *
	 * @return void
	 */
	public function register_settings(): void {}

	/**
	 * Register only the callbacks of the settings for reading and saving them, without the Settings API and the REST schema.
	 *
	 * Used in requests which do not show or save the settings, e.g. WP Cron or REST requests to other endpoints.
	 * Registering every setting with its schema there costs a lot of memory on websites with many settings.
	 *
	 * Methods which do not support this register the settings completely.
	 *
	 * @return void
	 */
	public function register_callbacks(): void {
		$this->register_settings();
	}

	/**
	 * Register the settings during a backend request.
	 *
	 * Only the settings of the tabs, which are shown or saved in this request, are registered completely.
	 * All other settings get only their callbacks. See Settings::get_tabs_for_complete_registration().
	 *
	 * @return void
	 */
	public function register_settings_for_admin(): void {
		// get the tabs to register completely.
		$tabs = $this->get_settings_obj()->get_tabs_for_complete_registration();

		// register all settings completely, if requested.
		if ( null === $tabs ) {
			$this->register_settings();
			return;
		}

		// register only the settings of these tabs completely.
		$this->register_settings_for_tabs( $tabs );
	}

	/**
	 * Register the settings of the given tabs completely and only the callbacks of all other settings.
	 *
	 * Methods which do not support this register the settings completely.
	 *
	 * @param array<int,Tab> $tabs The tabs whose settings should be registered completely.
	 *
	 * @return void
	 */
	public function register_settings_for_tabs( array $tabs ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		$this->register_settings();
	}

	/**
	 * Register the settings during a REST request.
	 *
	 * The settings are registered completely only for the settings endpoint (and batch requests, which could contain it),
	 * as only there they are shown and saved. Other endpoints get only the callbacks.
	 *
	 * @return void
	 */
	public function register_settings_for_rest(): void {
		if ( $this->is_settings_rest_request() ) {
			$this->register_settings();
			return;
		}

		$this->register_callbacks();
	}

	/**
	 * Return whether the actual REST request could use the settings endpoint.
	 *
	 * @return bool
	 */
	protected function is_settings_rest_request(): bool {
		// get the requested route.
		$route = isset( $GLOBALS['wp']->query_vars['rest_route'] ) ? (string) $GLOBALS['wp']->query_vars['rest_route'] : '';

		// register everything if the route is unknown, e.g. for internal REST requests outside a REST request.
		if ( '' === $route ) {
			return true;
		}

		// return whether this is the settings endpoint or a batch request.
		return str_starts_with( $route, '/wp/v2/settings' ) || str_starts_with( $route, '/batch/v1' );
	}

	/**
	 * Sanitize our own option values before output.
	 *
	 * @param mixed  $value The value.
	 * @param string $option The option-name.
	 *
	 * @return mixed
	 */
	public function sanitize_option( mixed $value, string $option ): mixed {
		// get field settings.
		$field_settings = $this->get_settings_obj()->get_setting( $option );

		// bail if setting could not be found.
		if ( ! $field_settings ) {
			return $value;
		}

		// bail if no type is set.
		if ( empty( $field_settings->get_type() ) ) {
			return $value;
		}

		// bail if given type is not supported.
		if ( ! Helper::is_setting_type_valid( $field_settings->get_type() ) ) {
			return $value;
		}

		// if type is a string, secure for string.
		if ( 'string' === $field_settings->get_type() ) {
			return (string) $value;
		}

		// if type is a boolean, secure for boolean.
		if ( 'boolean' === $field_settings->get_type() ) {
			return (bool) $value;
		}

		// if type is an object, secure for the object.
		if ( 'object' === $field_settings->get_type() ) {
			return (object) $value;
		}

		// if type is array, secure for an array.
		if ( 'array' === $field_settings->get_type() ) {
			// if it is an array, use it 1:1.
			if ( is_array( $value ) ) {
				return array_is_list( $value ) ? array_values( $value ) : $value; // @phpstan-ignore arrayValues.list
			}

			// secure the value.
			return (array) $value;
		}

		// if type is int, secure value for an integer (keep the sign, absint() would turn -5 into 5).
		if ( 'integer' === $field_settings->get_type() ) {
			return is_numeric( $value ) ? (int) $value : 0;
		}

		// if type is number, secure value for a number (keep the sign and decimals).
		if ( 'number' === $field_settings->get_type() ) {
			return is_numeric( $value ) ? $value + 0 : 0;
		}

		// return the value.
		return $value;
	}

	/**
	 * Return the internal name of this method.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return $this->name;
	}

	/**
	 * Return the value of a single setting as it is stored by this method.
	 *
	 * Used e.g., during migration to read data from the method we are migrating away from.
	 *
	 * @param string $setting_name The internal name of the setting.
	 *
	 * @return mixed
	 */
	public function get_setting_value( string $setting_name ): mixed {
		// Read directly from wp_options so migration still works when another
		// method (one / own_table) has already attached pre_option_* filters.
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Migration must bypass option filters.
		$row = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1",
				$setting_name
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( null === $row ) {
			return false;
		}

		return maybe_unserialize( $row );
	}

	/**
	 * Return whether this method already has settings data saved.
	 *
	 * Used to prevent running the migration more than once.
	 *
	 * @return bool
	 */
	public function has_data(): bool {
		return false;
	}

	/**
	 * Migrate existing settings to this method.
	 *
	 * @param Method_Base $old_method Object of the old method.
	 *
	 * @return void
	 */
	public function migrate( Method_Base $old_method ): void {}

	/**
	 * Ensure the classic Settings-API helper functions are available during REST
	 * requests to the settings endpoint.
	 *
	 * The functions add_settings_error(), get_settings_errors() and settings_errors() live in
	 * wp-admin/includes/template.php, which is not loaded during a REST request.
	 * Sanitize/validation callbacks that rely on them would otherwise trigger a
	 * fatal error (HTTP 500) when settings are saved through the DataView.
	 *
	 * Hooked on rest_pre_dispatch so the file is loaded before the route callback
	 * (and thus before any sanitized callback) runs.
	 *
	 * @param mixed           $result  The pre-dispatch result. Passed through unchanged.
	 * @param WP_REST_Server  $server  The REST server instance.
	 * @param WP_REST_Request $request The current REST request.
	 *
	 * @return mixed
	 * @noinspection PhpUnusedParameterInspection
	 */
	public function load_settings_api_helpers( mixed $result, WP_REST_Server $server, WP_REST_Request $request ): mixed {
		// bail if the helpers are already available.
		if ( function_exists( 'add_settings_error' ) ) {
			return $result;
		}

		// bail if this is not a request to the settings endpoint.
		if ( ! str_starts_with( $request->get_route(), $this->get_settings_obj()->get_rest_settings_route() ) ) {
			return $result;
		}

		// embed the API helper.
		self::ensure_settings_api_helpers();

		// return resulting object.
		return $result;
	}

	/**
	 * Attach any add_settings_error() messages raised while saving settings via the
	 * REST API to the response, so the DataView (React) can show them to the user.
	 *
	 * Without this, a sanitize_callback that rejects a value and calls
	 * add_settings_error() (e.g. to revert an invalid entry back to its previous
	 * value) fails silently in the DataView: the classic settings_errors() markup
	 * is only ever rendered on the old wp-admin options.php page, never here. The
	 * value visibly "resets" with no explanation of why.
	 *
	 * @param mixed                        $response The response, prior to serving.
	 * @param callable|array<string,mixed> $handler  The matched route handler.
	 * @param WP_REST_Request              $request  The request that was used to match the route.
	 *
	 * @return mixed
	 * @noinspection PhpUnusedParameterInspection
	 */
	public function attach_settings_errors_to_response( mixed $response, callable|array $handler, WP_REST_Request $request ): mixed {
		// bail if this is not a request to the settings endpoint.
		if ( ! str_starts_with( $request->get_route(), $this->get_settings_obj()->get_rest_settings_route() ) ) {
			return $response;
		}

		// bail if response is not an array.
		if ( ! is_array( $response ) ) {
			return $response;
		}

		// bail if the helper functions were never loaded (nothing could have called add_settings_error()).
		if ( ! function_exists( 'get_settings_errors' ) ) {
			return $response;
		}

		// only take the errors that were added while handling this request.
		$errors = array_slice( get_settings_errors(), 0 );

		// bail if there is nothing new to report.
		if ( empty( $errors ) ) {
			return $response;
		}

		// get the settings object.
		$settings_obj = $this->get_settings_obj();

		// add the errors to the response data so the DataView can display them.
		$response['esfw_settings_errors'] = array_map(
			static function ( array $error ) use ( $settings_obj ): array {
				// get the setting.
				$setting_obj = $settings_obj->get_setting( $error['setting'] );

				// bail if setting could not be loaded.
				if ( ! $setting_obj instanceof Setting ) {
					return array();
				}

				// return the error-array.
				return array(
					'code'    => $error['code'],
					'message' => ( $setting_obj->get_field() instanceof Field_Base ? $setting_obj->get_field()->get_title() . '[' . $setting_obj->get_name() . ']: ' : '' ) . $error['message'],
					'type'    => ! empty( $error['type'] ) ? $error['type'] : 'error',
				);
			},
			$errors
		);

		return $response;
	}


	/**
	 * Ensure to load the API helpers.
	 *
	 * @return void
	 */
	public static function ensure_settings_api_helpers(): void {
		// load the file that defines add_settings_error(), get_settings_errors(), etc.
		require_once ABSPATH . 'wp-admin/includes/template.php';
	}

	/**
	 * Add new or missing settings to the database.
	 *
	 * @return void
	 */
	public function update_settings(): void {}

	/**
	 * Register the filters for a setting.
	 *
	 * @param Setting $setting The setting.
	 *
	 * @return void
	 */
	public function register_setting_value_filters( Setting $setting ): void {}
}
