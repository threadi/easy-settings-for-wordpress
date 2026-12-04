<?php
/**
 * File for the simple method to handle settings.
 *
 * Simple means:
 * Every setting will be saved in its own option entry.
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

/**
 * Object to handle the simple method to handle settings.
 */
class Simple extends Method_Base {
	/**
	 * The internal name of this method.
	 *
	 * @var string
	 */
	protected string $name = 'simple';

	/**
	 * Constructor.
	 *
	 * @param Settings $settings_obj The settings object.
	 */
	public function __construct( Settings $settings_obj ) {
		$this->settings_obj = $settings_obj;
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

			// bail if option is already set.
			if ( false !== get_option( $setting->get_name(), false ) ) {
				continue;
			}

			// add the option.
			add_option( $setting->get_name(), $setting->get_default(), '', $setting->is_autoloaded() );

			// update the option to trigger callbacks.
			update_option( $setting->get_name(), $setting->get_default() );
		}
	}

	/**
	 * Delete all settings.
	 *
	 * @return void
	 */
	public function delete_settings(): void {
		foreach ( $this->get_settings_obj()->get_settings() as $setting ) {
			// remove our filter.
			remove_filter( 'option_' . $setting->get_name(), array( $this, 'sanitize_option' ) );
			remove_filter( 'default_option_' . $setting->get_name(), array( $this, 'get_default_option' ) );
			if ( $setting->has_read_callback() ) {
				remove_filter( 'option_' . $setting->get_name(), $setting->get_read_callback() );
			}

			// get the section of this setting.
			$section = $setting->get_section();

			// if a section is set, get its tab to unregister the setting.
			if ( $section instanceof Section ) {
				// get the tab of this section.
				$tab = $section->get_tab();

				// use the tab to unregister this setting.
				if ( $tab instanceof Tab ) {
					// unregister this setting.
					unregister_setting( $tab->get_name(), $setting->get_name() );
				}
			}

			// delete the option.
			delete_option( $setting->get_name() );
		}
	}

	/**
	 * Register settings of all tabs configured within this settings object.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		$this->register_settings_completely( null );
	}

	/**
	 * Register the settings of the given tabs completely and only the callbacks of all other settings.
	 *
	 * @param array<int,Tab> $tabs The tabs whose settings should be registered completely.
	 *
	 * @return void
	 */
	public function register_settings_for_tabs( array $tabs ): void {
		$this->register_settings_completely( $tabs );
	}

	/**
	 * Register the settings for the Settings API and the REST API.
	 *
	 * @param array<int,Tab>|null $tabs The tabs whose settings should be registered completely, null for all tabs.
	 *                                  Settings of other tabs get only their callbacks.
	 *
	 * @return void
	 */
	private function register_settings_completely( ?array $tabs ): void {
		// bail if no settings are set.
		if ( ! $this->get_settings_obj()->has_settings() ) {
			return;
		}

		// Field-table cells have no section of their own (they live inside the
		// table, not in the section list), so the main loop below would treat
		// them as misconfigured. Register them here for the REST API - using
		// their owning table's tab - so the DataView can load and save them.
		// Collect their names so the main loop skips them.
		$handled_cells = array();
		foreach ( $this->get_settings_obj()->get_settings() as $setting ) {
			// get the field object.
			$field_obj = $setting->get_field();

			// bail if we do not have a FieldTable field.
			if ( ! $field_obj instanceof FieldTable ) {
				continue;
			}

			// get the section this setting is assigned to.
			$section = $setting->get_section();

			// bail if no section is given.
			if ( ! $section instanceof Section ) {
				continue;
			}

			// get the tab of this section.
			$tab = $section->get_tab();

			// bail if no tab is given.
			if ( ! $tab instanceof Tab ) {
				continue;
			}

			// check whether the tab of this table is used in this request.
			$register_completely = null === $tabs || in_array( $tab, $tabs, true );

			// register every cell of this table under the table's tab.
			foreach ( $field_obj->get_cell_settings_flat() as $cell_setting ) {
				// bail if this setting should not be registered.
				if ( $cell_setting->should_not_be_registered() ) {
					continue;
				}

				// register the single setting, or only its callbacks if its tab is not used in this request.
				if ( $register_completely ) {
					$this->register_single_setting( $cell_setting, $tab );
				} else {
					$this->register_single_callbacks( $cell_setting );
				}

				// add it to the list of cells.
				$handled_cells[ $cell_setting->get_name() ] = true;
			}
		}

		// loop through the settings.
		foreach ( $this->get_settings_obj()->get_settings() as $setting ) {
			// bail if setting should not be registered.
			if ( $setting->should_not_be_registered() ) {
				continue;
			}

			// skip field-table cells already registered above.
			if ( isset( $handled_cells[ $setting->get_name() ] ) ) {
				continue;
			}

			// get the section.
			$section = $setting->get_section();

			// bail if section could not be read.
			if ( ! $section instanceof Section ) {
				// a field-table cell without a resolvable tab: skip silently,
				// it was already attempted above.
				if ( true === $setting->get_custom_var( 'esfw_field_table_cell' ) ) {
					continue;
				}

				// log this as error.
				$this->get_settings_obj()->add_error(
					'setting_missing_section',
					'A section is missing for a setting.',
					array(
						'setting' => $setting->get_name(),
					)
				);

				// do nothing more.
				continue;
			}

			// get the tab.
			$tab = $section->get_tab();

			// bail if tab could not be read.
			if ( ! $tab instanceof Tab ) {
				// log this as error.
				$this->get_settings_obj()->add_error(
					'setting_missing_tab',
					'A tab is missing for a setting.',
					array(
						'setting' => $setting->get_name(),
					)
				);

				// do nothing more.
				continue;
			}

			// register only the callbacks if the tab of this setting is not used in this request.
			if ( null !== $tabs && ! in_array( $tab, $tabs, true ) ) {
				$this->register_single_callbacks( $setting );
				continue;
			}

			// register the setting.
			$this->register_single_setting( $setting, $tab );
		}

		// check for any updates to the settings.
		$this->get_settings_obj()->maybe_update();
	}

	/**
	 * Register a single setting for the Settings API and the REST API.
	 *
	 * Extracted so both regular (section-bound) settings and FieldTable cells -
	 * which have no section of their own - go through the exact same
	 * registration, schema building and callback wiring.
	 *
	 * @param Setting $setting The setting to register.
	 * @param Tab     $tab     The tab (settings group) to register it under.
	 *
	 * @return void
	 */
	private function register_single_setting( Setting $setting, Tab $tab ): void {
		// collect arguments.
		$args = array(
			'type'         => $setting->get_type(),
			'default'      => $setting->get_default(),
			'show_in_rest' => $setting->get_show_in_rest(),
		);

		// if field is set, add its sanitizing callback.
		$field_obj = $setting->get_field();
		if ( $field_obj instanceof Field_Base ) {
			$args['sanitize_callback'] = $field_obj->get_sanitize_callback();
		}

		// determine the type, refined by the field if it has one.
		$schema = array( 'type' => $setting->get_type() );

		// ... let the field refine it (e.g. object shape for Checkboxes) ...
		if ( $field_obj instanceof Field_Base ) {
			$schema = array_merge( $schema, $field_obj->get_rest_schema() );
		}

		// keep register_setting's own type in sync with the REST schema type.
		if ( isset( $schema['type'] ) ) {
			$args['type'] = $schema['type'];
		}

		// build the REST schema, unless the developer opted out of the REST API.
		if ( $setting->is_show_in_rest() ) {
			// ... and let an explicit show_in_rest schema from the developer win.
			if ( is_array( $args['show_in_rest'] ) && isset( $args['show_in_rest']['schema'] ) ) {
				$schema = array_merge( $schema, $args['show_in_rest']['schema'] );
			}

			// WordPress requires an item schema for arrays and a property schema for objects.
			if ( isset( $schema['type'] ) && 'array' === $schema['type'] && ! isset( $schema['items'] ) ) {
				$schema['items'] = array();
			}
			if ( isset( $schema['type'] ) && 'object' === $schema['type'] && ! isset( $schema['properties'] ) && ! isset( $schema['additionalProperties'] ) ) {
				$schema['additionalProperties'] = true;
			}

			// add the slug marker the DataView JS uses to discover its fields.
			$schema[ $this->get_settings_obj()->get_slug() ] = $field_obj instanceof Field_Base;

			// preserve a developer-provided show_in_rest array (name, prepare_callback, …).
			$show_in_rest = is_array( $args['show_in_rest'] ) ? $args['show_in_rest'] : array();

			// put the schema back, preserving any other show_in_rest keys.
			$show_in_rest['schema'] = $schema;
			$args['show_in_rest']   = $show_in_rest;
		} else {
			$args['show_in_rest'] = false;
		}

		// register the setting.
		register_setting(
			$tab->get_name(),
			$setting->get_name(),
			$args
		);

		// add the callbacks for reading and saving.
		$this->register_single_callbacks( $setting );
	}

	/**
	 * Register only the callbacks of all settings for reading and saving them, without the Settings API and the REST schema.
	 *
	 * @return void
	 */
	public function register_callbacks(): void {
		// bail if no settings are set.
		if ( ! $this->get_settings_obj()->has_settings() ) {
			return;
		}

		// loop through the settings, field-table cells are part of this list, too.
		foreach ( $this->get_settings_obj()->get_settings() as $setting ) {
			// bail if setting should not be registered.
			if ( $setting->should_not_be_registered() ) {
				continue;
			}

			// add its callbacks.
			$this->register_single_callbacks( $setting );
		}

		// check for any updates to the settings.
		$this->get_settings_obj()->maybe_update();
	}

	/**
	 * Register the callbacks of a single setting for reading and saving it.
	 *
	 * @param Setting $setting The setting.
	 *
	 * @return void
	 */
	private function register_single_callbacks( Setting $setting ): void {
		// sanitize the option before any output.
		add_filter( 'option_' . $setting->get_name(), array( $this, 'sanitize_option' ), 10, 2 );

		// return the default value of the setting if the option does not exist in the database yet,
		// as register_setting() would do (which is not called in this lightweight registration).
		if ( $setting->is_default_set() ) {
			add_filter( 'default_option_' . $setting->get_name(), array( $this, 'get_default_option' ), 10, 3 );
		}

		// run the custom callback after reading an option.
		if ( $setting->has_read_callback() ) {
			add_filter( 'option_' . $setting->get_name(), $setting->get_read_callback() );
		}

		// run the custom callback before updating an option.
		if ( $setting->has_save_callback() ) {
			add_filter( 'pre_update_option_' . $setting->get_name(), $setting->get_save_callback(), 10, 3 );
		}
	}

	/**
	 * Return the default value of a setting, if its option does not exist in the database.
	 *
	 * Mirrors filter_default_option() of WordPress: a default passed explicitly to get_option() wins.
	 *
	 * @param mixed  $default_value  The default value given to get_option().
	 * @param string $option         The name of the option.
	 * @param bool   $passed_default Whether get_option() was called with an explicit default.
	 *
	 * @return mixed
	 */
	public function get_default_option( mixed $default_value, string $option, bool $passed_default ): mixed {
		// bail if the caller has given its own default.
		if ( $passed_default ) {
			return $default_value;
		}

		// get the setting.
		$setting = $this->get_settings_obj()->get_setting( $option );

		// bail if the setting is unknown or has no default.
		if ( ! $setting instanceof Setting || ! $setting->is_default_set() ) {
			return $default_value;
		}

		// return the default of this setting.
		return $setting->get_default();
	}

	/**
	 * Return whether this method already has settings data saved.
	 *
	 * @return bool
	 */
	public function has_data(): bool {
		foreach ( $this->get_settings_obj()->get_settings() as $setting ) {
			if ( false !== $this->get_setting_value( $setting->get_name() ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Migrate existing settings to this method.
	 *
	 * @param Method_Base $old_method Object of the old method.
	 *
	 * @return void
	 */
	public function migrate( Method_Base $old_method ): void {
		foreach ( $this->get_settings_obj()->get_settings() as $setting ) {
			$settings_name = $setting->get_name();

			// read the value using the OLD method's own logic.
			$value = $old_method->get_setting_value( $settings_name );

			// save it as its own option entry.
			update_option( $settings_name, $this->sanitize_option( $value, $settings_name ) );
		}
	}

	/**
	 * Add new or missing settings to the database.
	 *
	 * @return void
	 */
	public function update_settings(): void {
		foreach ( $this->get_settings_obj()->get_settings() as $setting ) {
			if ( ! $setting->is_default_set() ) {
				continue;
			}

			// add any new option.
			$added = add_option( $setting->get_name(), $setting->get_default(), '', $setting->is_autoloaded() );

			// if a new option was added, update it to trigger callbacks.
			if ( $added ) {
				update_option(
					$setting->get_name(),
					$setting->get_default()
				);
			}
		}
	}
}
