<?php
/**
 * File for the method "Network" to handle settings.
 *
 * Network means:
 * Every setting will be saved in its own entry for the whole network of a multisite (as site option in the table
 * "sitemeta"). The settings are edited in the network admin.
 *
 * Reading and saving them via get_option() and update_option() is passed to get_site_option() and
 * update_site_option(), so plugins could read the settings on every site of the network as before.
 *
 * This method is only used by settings marked as network settings, see Settings::set_network().
 *
 * @package easy-settings-for-wordpress
 */

declare(strict_types=1);

namespace easySettingsForWordPress\Methods;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use easySettingsForWordPress\Field_Base;
use easySettingsForWordPress\Fields\FieldTable;
use easySettingsForWordPress\Method_Base;
use easySettingsForWordPress\Section;
use easySettingsForWordPress\Setting;
use easySettingsForWordPress\Settings;
use easySettingsForWordPress\Tab;
use stdClass;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

/**
 * Object to handle the method "Network" to handle settings.
 */
class Network extends Method_Base {
	/**
	 * The internal name of this method.
	 *
	 * @var string
	 */
	protected string $name = 'network';

	/**
	 * Marker for a site option which does not exist.
	 *
	 * @var stdClass|null
	 */
	private ?stdClass $not_found = null;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings_obj The settings object.
	 */
	public function __construct( Settings $settings_obj ) {
		$this->settings_obj = $settings_obj;
	}

	/**
	 * Initialize this object.
	 *
	 * The Settings API and the settings endpoint of WordPress are not used for network settings:
	 * both only handle options of a single site and are available for administrators of every site.
	 *
	 * @return void
	 */
	public function init(): void {
		// pass get_option() and update_option() for our settings to the site options, on every site and in every request.
		$this->register_callbacks();

		// check for updates of the settings in the backend.
		add_action( 'admin_init', array( $this->get_settings_obj(), 'maybe_update' ) );

		// save the classic settings forms via edit.php of the network admin.
		add_action( 'network_admin_edit_' . $this->get_settings_obj()->get_network_edit_action(), array( $this, 'save_form' ) );

		// add our own REST endpoint for the DataView.
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );

		// support the classic error handler in our REST endpoint.
		add_filter( 'rest_pre_dispatch', array( $this, 'load_settings_api_helpers' ), 10, 3 );
		add_filter( 'rest_request_after_callbacks', array( $this, 'attach_settings_errors_to_response' ), 10, 3 );
	}

	/**
	 * Run these tasks during activation of the plugin.
	 *
	 * @return void
	 */
	public function activation(): void {
		foreach ( $this->get_settings_obj()->get_settings() as $setting ) {
			// bail if default value is empty.
			if ( ! $setting->is_default_set() ) {
				continue;
			}

			// bail if this setting is already saved.
			if ( $this->has_value( $setting->get_name() ) ) {
				continue;
			}

			// save the default value to trigger the callbacks.
			$this->save_value( $setting->get_name(), $setting->get_default() );
		}
	}

	/**
	 * Delete all settings.
	 *
	 * @return void
	 */
	public function delete_settings(): void {
		foreach ( $this->get_settings_obj()->get_settings() as $setting ) {
			delete_site_option( $setting->get_name() );
		}
	}

	/**
	 * Register the handling of get_option() and update_option() for all settings.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		$this->register_callbacks();
	}

	/**
	 * Register the handling of get_option() and update_option() for all settings.
	 *
	 * @return void
	 */
	public function register_callbacks(): void {
		foreach ( $this->get_settings_obj()->get_settings() as $setting ) {
			$this->register_setting_value_filters( $setting );
		}
	}

	/**
	 * Register the filters for a single setting.
	 *
	 * Also used for settings, which are added after init(). Adding a filter twice has no effect.
	 *
	 * @param Setting $setting The setting.
	 *
	 * @return void
	 */
	public function register_setting_value_filters( Setting $setting ): void {
		// bail if this setting should not be registered.
		if ( $setting->should_not_be_registered() ) {
			return;
		}

		// get the name.
		$name = $setting->get_name();

		// bail if no name is set.
		if ( '' === $name ) {
			return;
		}

		// read the value from the site options.
		add_filter( 'pre_option_' . $name, array( $this, 'pre_get_option' ), 10, 3 );

		// get_option() goes on if the pre-filter returns false (e.g. for a disabled checkbox): return the value of the site option there, too.
		add_filter( 'option_' . $name, array( $this, 'get_option_fallback' ), PHP_INT_MAX, 2 );
		add_filter( 'default_option_' . $name, array( $this, 'get_option_fallback' ), PHP_INT_MAX, 3 );

		// save the value in the site options.
		add_filter( 'pre_update_option_' . $name, array( $this, 'pre_update_option' ), 10, 3 );
	}

	/**
	 * Return the value of the site option for get_option().
	 *
	 * @param mixed  $pre           The value to return instead of the option value.
	 * @param string $option        The name of the option.
	 * @param mixed  $default_value The default value given to get_option(), false if none is given.
	 *
	 * @return mixed
	 */
	public function pre_get_option( mixed $pre, string $option, mixed $default_value = false ): mixed {
		return $this->get_value( $option, false === $default_value ? null : $default_value );
	}

	/**
	 * Return the value of the site option, if get_option() goes on after our pre-filter.
	 *
	 * This happens only if the value of the site option is false, as returning false in the pre-filter
	 * does not stop get_option().
	 *
	 * @param mixed  $value          The value of the option or the default value.
	 * @param string $option         The name of the option.
	 * @param bool   $passed_default Whether get_option() was called with an explicit default.
	 *
	 * @return mixed
	 */
	public function get_option_fallback( mixed $value, string $option, bool $passed_default = false ): mixed {
		return $this->get_value( $option, $passed_default ? $value : null );
	}

	/**
	 * Save the value via update_option() in the site option.
	 *
	 * Returns the old value, so update_option() does not save anything in the options of the site.
	 * Therefore, update_option() returns false for network settings.
	 *
	 * @param mixed  $value     The new value.
	 * @param mixed  $old_value The old value.
	 * @param string $option    The name of the option.
	 *
	 * @return mixed
	 */
	public function pre_update_option( mixed $value, mixed $old_value, string $option ): mixed {
		// save the value.
		$this->save_value( $option, $value );

		// prevent the save in the options of the site.
		return $old_value;
	}

	/**
	 * Return the value of a setting for the whole network.
	 *
	 * Like get_option() for settings of a site: if nothing is saved, the given default or the default of the
	 * setting is returned, otherwise the saved value after the type check and the read callback of the setting.
	 *
	 * @param string $setting_name  The name of the setting.
	 * @param mixed  $default_value The default value to use, null for the default of the setting.
	 *
	 * @return mixed
	 */
	public function get_value( string $setting_name, mixed $default_value = null ): mixed {
		// get the saved value.
		$value = get_site_option( $setting_name, $this->get_not_found_marker() );

		// return the default if nothing is saved.
		if ( $this->get_not_found_marker() === $value ) {
			// use the given default.
			if ( null !== $default_value ) {
				return $default_value;
			}

			// use the default of the setting.
			$setting = $this->get_settings_obj()->get_setting( $setting_name );
			if ( $setting instanceof Setting && $setting->is_default_set() ) {
				return $setting->get_default();
			}

			// return false like get_option().
			return false;
		}

		// secure the type of the value.
		$value = $this->sanitize_option( $value, $setting_name );

		// run the custom callback after reading the value.
		$setting = $this->get_settings_obj()->get_setting( $setting_name );
		if ( $setting instanceof Setting && $setting->has_read_callback() ) {
			$value = call_user_func( $setting->get_read_callback(), $value );
		}

		// return the value.
		return $value;
	}

	/**
	 * Return whether a value is saved for the given setting.
	 *
	 * @param string $setting_name The name of the setting.
	 *
	 * @return bool
	 */
	public function has_value( string $setting_name ): bool {
		return get_site_option( $setting_name, $this->get_not_found_marker() ) !== $this->get_not_found_marker();
	}

	/**
	 * Sanitize and save the value of a setting for the whole network.
	 *
	 * Runs the sanitize callback of its field (like register_setting() does for settings of a site)
	 * and the save callback of the setting.
	 *
	 * @param string $setting_name The name of the setting.
	 * @param mixed  $value        The value to save.
	 *
	 * @return bool True if the value has been changed.
	 */
	public function save_value( string $setting_name, mixed $value ): bool {
		// sanitize callbacks could use add_settings_error(), which is only available in the backend.
		if ( ! function_exists( 'add_settings_error' ) ) {
			self::ensure_settings_api_helpers();
		}

		// get the old value for the save callback.
		$old_value = $this->get_value( $setting_name );

		// sanitize the value via the field.
		$value = $this->sanitize_value( $value, $setting_name );

		// run the custom callback before saving the value (with the arguments of "pre_update_option_{$option}").
		$setting = $this->get_settings_obj()->get_setting( $setting_name );
		if ( $setting instanceof Setting && $setting->has_save_callback() ) {
			$value = call_user_func( $setting->get_save_callback(), $value, $old_value, $setting_name );
		}

		// add the value if nothing is saved yet: update_site_option() would not save "false" in this case.
		if ( ! $this->has_value( $setting_name ) ) {
			return add_site_option( $setting_name, $value );
		}

		// save the value.
		return update_site_option( $setting_name, $value );
	}

	/**
	 * Sanitize the value of a setting via the sanitize callback of its field.
	 *
	 * Falls back to the type check of Method_Base::sanitize_option(), if the setting has no field.
	 *
	 * @param mixed  $value        The value to sanitize.
	 * @param string $setting_name The name of the setting.
	 *
	 * @return mixed
	 */
	private function sanitize_value( mixed $value, string $setting_name ): mixed {
		// get the setting.
		$setting = $this->get_settings_obj()->get_setting( $setting_name );

		// use the type check if no setting or field is given.
		if ( ! $setting instanceof Setting || ! $setting->get_field() instanceof Field_Base ) {
			return $this->sanitize_option( $value, $setting_name );
		}

		// run the sanitize callback of the field.
		return call_user_func( $setting->get_field()->get_sanitize_callback(), $value );
	}

	/**
	 * Save a classic settings form, which has been sent to edit.php of the network admin.
	 *
	 * Does what options.php does for settings of a site: checks nonce and capability, saves every
	 * setting of the tab of this form and redirects back with the messages for settings_errors().
	 *
	 * @return void
	 */
	public function save_form(): void {
		// load the Settings API helpers for the messages.
		self::ensure_settings_api_helpers();

		// get the tab of this form.
		$option_page = isset( $_POST['option_page'] ) ? sanitize_text_field( wp_unslash( $_POST['option_page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce is verified directly below with this value.

		// check the nonce of settings_fields().
		check_admin_referer( $option_page . '-options' );

		// check the capability.
		if ( ! current_user_can( $this->get_settings_obj()->get_capability() ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage options for this site.' ), 403 ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- uses the WordPress core translation.
		}

		// get the settings of this tab.
		$settings = $this->get_settings_of_tab( $option_page );

		// bail if this tab does not belong to these settings.
		if ( empty( $settings ) ) {
			wp_die( esc_html__( 'Error: The options page was not found in the allowed options list.' ), 403 ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- uses the WordPress core translation.
		}

		// save every setting of this tab, like options.php: missing values (e.g. disabled checkboxes) are saved as null.
		foreach ( $settings as $setting ) {
			// get the name.
			$setting_name = $setting->get_name();

			// get the raw posted value (arrays included), sanitizing is done by the field in save_value().
			$value = null;
			if ( isset( $_POST[ $setting_name ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
				$value = wp_unslash( $_POST[ $setting_name ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- verified above, sanitized via the field.

				// trim only real scalars – arrays/objects are the field's own responsibility to interpret.
				if ( is_string( $value ) ) {
					$value = trim( $value );
				}
			}

			// save the value.
			$this->save_value( $setting_name, $value );
		}

		// add the success message, if no other message has been added (like options.php).
		if ( ! count( get_settings_errors() ) ) {
			add_settings_error( 'general', 'settings_updated', __( 'Settings saved.' ), 'success' ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- uses the WordPress core translation.
		}

		// keep the messages for settings_errors() after the redirect.
		set_transient( 'settings_errors', get_settings_errors(), 30 );

		// redirect back to the settings page.
		$referer = wp_get_referer();
		wp_safe_redirect( add_query_arg( 'settings-updated', 'true', $referer ? $referer : $this->get_settings_obj()->get_settings_link() ) );
		exit;
	}

	/**
	 * Return the settings, which are saved via the form of the given tab.
	 *
	 * These are the settings of the sections of this tab and the cells of their field tables.
	 *
	 * @param string $tab_name The name of the tab.
	 *
	 * @return array<int,Setting>
	 */
	private function get_settings_of_tab( string $tab_name ): array {
		// bail if no tab is given.
		if ( '' === $tab_name ) {
			return array();
		}

		// collect the settings.
		$list = array();
		foreach ( $this->get_settings_obj()->get_settings() as $setting ) {
			// bail if this setting should not be registered.
			if ( $setting->should_not_be_registered() ) {
				continue;
			}

			// get the tab of this setting.
			$section = $setting->get_section();
			$tab     = $section instanceof Section ? $section->get_tab() : false;

			// bail if this setting is not on the requested tab.
			if ( ! $tab instanceof Tab || $tab->get_name() !== $tab_name ) {
				continue;
			}

			// add the setting.
			$list[ $setting->get_name() ] = $setting;

			// add the cells of a field table, they have no section of their own.
			$field_obj = $setting->get_field();
			if ( $field_obj instanceof FieldTable ) {
				foreach ( $field_obj->get_cell_settings_flat() as $cell_setting ) {
					if ( $cell_setting->should_not_be_registered() ) {
						continue;
					}
					$list[ $cell_setting->get_name() ] = $cell_setting;
				}
			}
		}

		// return the list.
		return array_values( $list );
	}

	/**
	 * Register our own REST endpoint for the DataView.
	 *
	 * It works like the settings endpoint of WordPress (GET to read, POST to save, OPTIONS for the schema),
	 * but for the site options and only for users with the capability for these settings.
	 *
	 * @return void
	 */
	public function register_rest_routes(): void {
		// register the route "/<slug>/v1/network-settings" (see Settings::get_rest_settings_route()).
		register_rest_route(
			$this->get_settings_obj()->get_slug() . '/v1',
			'/network-settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'rest_get_settings' ),
					'permission_callback' => array( $this, 'rest_permission_check' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'rest_update_settings' ),
					'permission_callback' => array( $this, 'rest_permission_check' ),
				),
				'schema' => array( $this, 'get_rest_schema' ),
			)
		);
	}

	/**
	 * Return whether the actual user is allowed to use our REST endpoint.
	 *
	 * @return bool
	 */
	public function rest_permission_check(): bool {
		return is_multisite() && current_user_can( $this->get_settings_obj()->get_capability() );
	}

	/**
	 * Return the values of all settings for our REST endpoint.
	 *
	 * Like the settings endpoint of WordPress, the filter "rest_pre_get_setting" is used (e.g. to hide
	 * stored passwords) and values, which do not match their schema, are returned as null.
	 *
	 * @return array<string,mixed>
	 */
	public function rest_get_settings(): array {
		$response = array();
		foreach ( $this->get_rest_settings() as $name => $schema ) {
			// get the arguments like they are used in the settings endpoint of WordPress.
			$args = $this->get_rest_setting_args( $name, $schema );

			/**
			 * Filter the value of a setting in the REST API (filter of WordPress).
			 *
			 * @param mixed               $result The value to return, null to use the saved value.
			 * @param string              $name   The name of the setting.
			 * @param array<string,mixed> $args   The arguments of the setting.
			 */
			$value = apply_filters( 'rest_pre_get_setting', null, $name, $args ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filter of WordPress.

			// use the saved value.
			if ( null === $value ) {
				$value = $this->get_value( $name );
			}

			// return the value only, if it matches its schema.
			$response[ $name ] = is_wp_error( rest_validate_value_from_schema( $value, $schema, $name ) ) ? null : rest_sanitize_value_from_schema( $value, $schema, $name );
		}

		// return the values.
		return $response;
	}

	/**
	 * Save the given values via our REST endpoint.
	 *
	 * Like the settings endpoint of WordPress, the values are validated against their schema first,
	 * null deletes the saved value and the filter "rest_pre_update_setting" is used.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return array<string,mixed>|WP_Error
	 */
	public function rest_update_settings( WP_REST_Request $request ): array|WP_Error {
		// get the parameters.
		$params = $request->get_params();

		// get the settings.
		$settings = $this->get_rest_settings();

		// validate the given values against their schema, before anything is saved.
		$invalid = array();
		$details = array();
		foreach ( $settings as $name => $schema ) {
			// bail if no value for this setting is given or it should be deleted.
			if ( ! array_key_exists( $name, $params ) || is_null( $params[ $name ] ) ) {
				continue;
			}

			// validate it.
			$result = rest_validate_value_from_schema( $params[ $name ], $schema, $name );

			// bail if it is valid.
			if ( ! is_wp_error( $result ) ) {
				continue;
			}

			// collect the error.
			$invalid[ $name ] = implode( ' ', $result->get_error_messages() );
			$details[ $name ] = rest_convert_error_to_response( $result )->get_data();
		}

		// return the errors.
		if ( ! empty( $invalid ) ) {
			return new WP_Error(
				'rest_invalid_param',
				/* translators: %s: List of invalid parameters. */
				sprintf( __( 'Invalid parameter(s): %s' ), implode( ', ', array_keys( $invalid ) ) ), // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- uses the WordPress core translation.
				array(
					'status'  => 400,
					'params'  => $invalid,
					'details' => $details,
				)
			);
		}

		// save the values.
		foreach ( $settings as $name => $schema ) {
			// bail if no value for this setting is given.
			if ( ! array_key_exists( $name, $params ) ) {
				continue;
			}

			// get the arguments like they are used in the settings endpoint of WordPress.
			$args = $this->get_rest_setting_args( $name, $schema );

			/**
			 * Filter whether to save a setting in the REST API (filter of WordPress).
			 *
			 * @param bool                $result Whether the setting has been saved by the filter.
			 * @param string              $name   The name of the setting.
			 * @param mixed               $value  The value.
			 * @param array<string,mixed> $args   The arguments of the setting.
			 */
			if ( apply_filters( 'rest_pre_update_setting', false, $name, $params[ $name ], $args ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filter of WordPress.
				continue;
			}

			// null deletes the saved value.
			if ( is_null( $params[ $name ] ) ) {
				delete_site_option( $name );
				continue;
			}

			// save the value.
			$this->save_value( $name, rest_sanitize_value_from_schema( $params[ $name ], $schema, $name ) );
		}

		// return the actual values.
		return $this->rest_get_settings();
	}

	/**
	 * Return the schema of our REST endpoint.
	 *
	 * It is used for OPTIONS requests, which the DataView uses to find its fields.
	 *
	 * @return array<string,mixed>
	 */
	public function get_rest_schema(): array {
		return array(
			'$schema'    => 'http://json-schema.org/draft-04/schema#',
			'title'      => 'network-settings',
			'type'       => 'object',
			'properties' => $this->get_rest_settings(),
		);
	}

	/**
	 * Return the settings for our REST endpoint with their schema.
	 *
	 * Uses the same schema as the other methods for the settings endpoint of WordPress.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	private function get_rest_settings(): array {
		$list = array();
		foreach ( $this->get_settings_obj()->get_settings() as $setting ) {
			// bail if this setting should not be registered.
			if ( $setting->should_not_be_registered() ) {
				continue;
			}

			// bail if it should not be used in the REST API.
			if ( ! $setting->is_show_in_rest() ) {
				continue;
			}

			// bail if no name is set.
			if ( '' === $setting->get_name() ) {
				continue;
			}

			// add it with its schema.
			$list[ $setting->get_name() ] = $this->get_rest_schema_for_setting( $setting );
		}

		// return the list.
		return $list;
	}

	/**
	 * Return the REST schema of a single setting.
	 *
	 * @param Setting $setting The setting.
	 *
	 * @return array<string,mixed>
	 */
	private function get_rest_schema_for_setting( Setting $setting ): array {
		// get the field.
		$field_obj = $setting->get_field();

		// start with the type of the setting ...
		$schema = array( 'type' => $setting->get_type() );

		// ... let the field refine it (e.g. object shape for Checkboxes) ...
		if ( $field_obj instanceof Field_Base ) {
			$schema = array_merge( $schema, $field_obj->get_rest_schema() );
		}

		// ... and let an explicit show_in_rest schema from the developer win.
		$show_in_rest = $setting->get_show_in_rest();
		if ( is_array( $show_in_rest ) && isset( $show_in_rest['schema'] ) && is_array( $show_in_rest['schema'] ) ) {
			$schema = array_merge( $schema, $show_in_rest['schema'] );
		}

		// require an item schema for arrays and a property schema for objects, as WordPress does.
		if ( isset( $schema['type'] ) && 'array' === $schema['type'] && ! isset( $schema['items'] ) ) {
			$schema['items'] = array();
		}
		if ( isset( $schema['type'] ) && 'object' === $schema['type'] && ! isset( $schema['properties'] ) && ! isset( $schema['additionalProperties'] ) ) {
			$schema['additionalProperties'] = true;
		}

		// add the default.
		if ( $setting->is_default_set() ) {
			$schema['default'] = $setting->get_default();
		}

		// add the slug marker the DataView JS uses to discover its fields.
		$schema[ $this->get_settings_obj()->get_slug() ] = $field_obj instanceof Field_Base;

		// return the schema.
		return $schema;
	}

	/**
	 * Return the arguments of a setting like the settings endpoint of WordPress uses them in its filters.
	 *
	 * @param string              $name   The name of the setting.
	 * @param array<string,mixed> $schema The schema of the setting.
	 *
	 * @return array<string,mixed>
	 */
	private function get_rest_setting_args( string $name, array $schema ): array {
		return array(
			'name'        => $name,
			'option_name' => $name,
			'schema'      => $schema,
		);
	}

	/**
	 * Return the value of a single setting as it is stored by this method.
	 *
	 * Used during migration.
	 *
	 * @param string $setting_name The internal name of the setting.
	 *
	 * @return mixed
	 */
	public function get_setting_value( string $setting_name ): mixed {
		return get_site_option( $setting_name, false );
	}

	/**
	 * Return whether this method already has settings data saved.
	 *
	 * @return bool
	 */
	public function has_data(): bool {
		foreach ( $this->get_settings_obj()->get_settings() as $setting ) {
			if ( $this->has_value( $setting->get_name() ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Migrate existing settings to this method.
	 *
	 * E.g. from the settings of the actual site, if a plugin moves its settings to the network admin.
	 * Settings without a saved value keep their default.
	 *
	 * @param Method_Base $old_method Object of the old method.
	 *
	 * @return void
	 */
	public function migrate( Method_Base $old_method ): void {
		foreach ( $this->get_settings_obj()->get_settings() as $setting ) {
			// get the name.
			$setting_name = $setting->get_name();

			// read the value using the OLD method's own logic.
			$value = $old_method->get_setting_value( $setting_name );

			// bail if no value is saved.
			if ( false === $value ) {
				continue;
			}

			// save it for the whole network (without the sanitize callback of the field, the value has already been sanitized).
			$value = $this->sanitize_option( $value, $setting_name );
			if ( ! add_site_option( $setting_name, $value ) ) {
				update_site_option( $setting_name, $value );
			}
		}
	}

	/**
	 * Add new or missing settings to the database.
	 *
	 * @return void
	 */
	public function update_settings(): void {
		$this->activation();
	}

	/**
	 * Return the marker for a site option which does not exist.
	 *
	 * @return stdClass
	 */
	private function get_not_found_marker(): stdClass {
		if ( ! $this->not_found instanceof stdClass ) {
			$this->not_found = new stdClass();
		}
		return $this->not_found;
	}
}
