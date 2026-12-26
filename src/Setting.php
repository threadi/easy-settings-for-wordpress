<?php
/**
 * This file represents a single setting in the plugin settings.
 *
 * @package easy-settings-for-wordpress
 */

declare(strict_types=1);

namespace easySettingsForWordPress;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use easySettingsForWordPress\Fields\Button;
use easySettingsForWordPress\Fields\Cards;
use easySettingsForWordPress\Fields\Checkboxes;
use easySettingsForWordPress\Fields\FieldTable;
use easySettingsForWordPress\Fields\File;
use easySettingsForWordPress\Fields\Files;
use easySettingsForWordPress\Fields\MultiField;
use easySettingsForWordPress\Fields\MultiSelect;
use easySettingsForWordPress\Fields\Password;
use easySettingsForWordPress\Fields\PermalinkSlug;
use easySettingsForWordPress\Fields\Radio;
use easySettingsForWordPress\Fields\Range;
use easySettingsForWordPress\Fields\Select;
use easySettingsForWordPress\Fields\SelectPostTypeObject;
use easySettingsForWordPress\Fields\TextInfo;
use easySettingsForWordPress\Fields\Value;

/**
 * Object to hold single setting.
 */
class Setting extends Base_Object {
	/**
	 * The section this setting belongs to.
	 *
	 * @var ?Section
	 */
	private ?Section $section = null;

	/**
	 * The field object.
	 *
	 * @var ?Field_Base
	 */
	private ?Field_Base $field = null;

	/**
	 * The type.
	 *
	 * @var string
	 */
	private string $type = 'string';

	/**
	 * The default value.
	 *
	 * @var mixed
	 */
	private mixed $default = null;

	/**
	 * Whether this setting is shown in the REST API.
	 *
	 * Null means "not configured" and defaults to true, as the settings UI relies on it.
	 * Set it to false explicitly to keep a setting out of the REST API.
	 *
	 * @var array<string,mixed>|bool|null
	 */
	private array|bool|null $show_in_rest = null;

	/**
	 * Read callback.
	 *
	 * @var callable
	 */
	private $read_callback;

	/**
	 * The callback for save the setting.
	 *
	 * @var callable
	 */
	private $save_callback;

	/**
	 * Export prevent marker.
	 *
	 * Null means "not set explicitly": then settings with a Password field are not exported.
	 *
	 * @var bool|null
	 */
	private ?bool $prevent_export = null;

	/**
	 * Autoload.
	 *
	 * @var bool
	 */
	private bool $autoload = true;

	/**
	 * Help text for this setting.
	 *
	 * @var string
	 */
	private string $help = '';

	/**
	 * The custom vars.
	 *
	 * @var array<string,mixed>
	 */
	private array $vars = array();

	/**
	 * Do not register.
	 *
	 * @var bool
	 */
	private bool $do_not_register = false;

	/**
	 * Whether to force a full page reload after this setting was saved with a changed value.
	 *
	 * @var bool
	 */
	private bool $reload_on_save = false;

	/**
	 * Soft-reload the DataView after this setting was saved with a changed value
	 * (re-fetch config, no full page reload). Also triggers on field change in the UI.
	 *
	 * @var bool
	 */
	private bool $soft_reload_on_save = false;

	/**
	 * Optional URL to redirect to after this setting was saved with a changed value.
	 * Takes precedence over reload_on_save.
	 *
	 * @var string
	 */
	private string $redirect_on_save = '';

	/**
	 * Additional search terms for the search in the settings.
	 *
	 * @var array<int,string>
	 */
	private array $search_keywords = array();

	/**
	 * Constructor.
	 *
	 * @param Settings $settings_obj The settings object.
	 */
	public function __construct( Settings $settings_obj ) {
		$this->settings_obj = $settings_obj;
	}

	/**
	 * Return the field object.
	 *
	 * @return Field_Base|null
	 */
	public function get_field(): ?Field_Base {
		return $this->field;
	}

	/**
	 * Set the field to this setting.
	 *
	 * If $field is an array it should contain:
	 * - type => one of: Checkbox, MultiSelect, Number, Select (required)
	 * - title => the title to use
	 * - description => the description to show
	 *
	 * @param array<string,mixed>|Field_Base $field The field to use or its configuration as array.
	 *
	 * @return false|Field_Base
	 */
	public function set_field( array|Field_Base $field ): false|Field_Base {
		// initialize the field object value.
		$field_obj = false;

		// if value is an array, create the field object first.
		if ( is_array( $field ) ) {
			// bail if array does not contain a type setting.
			if ( empty( $field['type'] ) ) {
				// log this as error.
				$this->get_settings_obj()->add_error(
					'field_type_not_given',
					'Field type not given.',
				);

				return false;
			}

			// get the object for the given field type.
			$field_obj = Helper::get_field_by_type_name( $field['type'], $this->get_settings_obj() );

			// bail if no object could be found.
			if ( ! $field_obj instanceof Field_Base ) {
				// prepare the message.
				$message = sprintf(
					'A field with the name "%s" is unknown.',
					$field['type']
				);

				// log this as error.
				$this->get_settings_obj()->add_error(
					'field_type_unknown',
					$message
				);

				// do nothing more.
				return false;
			}

			// set configuration.
			$field_obj->set_title( ! empty( $field['title'] ) ? $field['title'] : '' );
			$field_obj->set_description( ! empty( $field['description'] ) ? $field['description'] : '' );
		}

		// if value is a "Field_Base" object, use it.
		if ( $field instanceof Field_Base ) {
			$field_obj = $field;
		}

		// get the active view.
		$view = $this->get_settings_obj()->get_views()->get_view();

		if ( $view instanceof View_Base && 'dataview' === $view->get_name() && $field_obj->should_not_be_registered() ) {
			$this->do_not_register( true );
		}

		// assign this setting to the field.
		$field_obj->set_setting( $this );

		// add the field to this setting.
		$this->field = $field_obj;

		// return the field object.
		return $field_obj;
	}

	/**
	 * Return the section.
	 *
	 * @return Section|null
	 */
	public function get_section(): Section|null {
		return $this->section;
	}

	/**
	 * Set the section this setting will be assigned to.
	 *
	 * @param Section $section_obj The section this setting will be assigned to.
	 *
	 * @return void
	 */
	public function set_section( Section $section_obj ): void {
		$this->section = $section_obj;
	}

	/**
	 * Return the default value for this setting.
	 *
	 * @return mixed
	 */
	public function get_default(): mixed {
		return $this->default;
	}

	/**
	 * Set the default value for this setting.
	 *
	 * @param mixed $default_value The default value.
	 *
	 * @return void
	 */
	public function set_default( mixed $default_value ): void {
		$this->default = $default_value;
	}

	/**
	 * Return the settings type (e.g., "boolean" or "string").
	 *
	 * @return string
	 */
	public function get_type(): string {
		return $this->type;
	}

	/**
	 * Set the type. One of:
	 * - boolean
	 * - integer
	 * - string
	 * - number
	 * - array
	 * - object.
	 *
	 * @see https://developer.wordpress.org/reference/functions/register_setting/
	 *
	 * @param string $type The type.
	 *
	 * @return void
	 */
	public function set_type( string $type ): void {
		// bail if given type is not supported.
		if ( ! Helper::is_setting_type_valid( $type ) ) {
			return;
		}

		// set the type.
		$this->type = $type;
	}

	/**
	 * Return whether to show this setting in REST API.
	 *
	 * @return array<string,mixed>|bool
	 */
	public function get_show_in_rest(): array|bool {
		// use the default if it has never been configured.
		if ( is_null( $this->show_in_rest ) ) {
			return true;
		}

		return $this->show_in_rest;
	}

	/**
	 * Return whether to show this setting in REST API.
	 *
	 * @depreacted 2.1.0
	 * @return bool
	 * @noinspection PhpUnused
	 */
	public function is_show_in_rest(): bool {
		return false !== $this->get_show_in_rest();
	}

	/**
	 * Set the REST API setting for this setting.
	 *
	 * @param array<string,mixed>|bool $show_in_rest True to show in rest, array for array-types.
	 *
	 * @return void
	 */
	public function set_show_in_rest( array|bool $show_in_rest ): void {
		$this->show_in_rest = $show_in_rest;
	}

	/**
	 * Return whether this setting has a callback, which should be run before saving it.
	 *
	 * @return bool
	 */
	public function has_read_callback(): bool {
		return null !== $this->read_callback;
	}

	/**
	 * Return the save-callback.
	 *
	 * @return callable
	 */
	public function get_read_callback(): callable {
		return $this->read_callback;
	}

	/**
	 * Set the read callback.
	 *
	 * @param callable $read_callback The callback.
	 *
	 * @return void
	 */
	public function set_read_callback( callable $read_callback ): void {
		$this->read_callback = $read_callback;
	}

	/**
	 * Return whether this setting has a callback, which should be run before saving it.
	 *
	 * @return bool
	 */
	public function has_save_callback(): bool {
		return null !== $this->save_callback;
	}

	/**
	 * Return the save-callback.
	 *
	 * @return callable
	 */
	public function get_save_callback(): callable {
		return $this->save_callback;
	}

	/**
	 * Set the save-callback.
	 *
	 * @param callable $save_callback The save-callback.
	 *
	 * @return void
	 */
	public function set_save_callback( callable $save_callback ): void {
		$this->save_callback = $save_callback;
	}

	/**
	 * Return whether a default value is set.
	 *
	 * @return bool
	 */
	public function is_default_set(): bool {
		return $this->get_default() !== null;
	}

	/**
	 * Return the value of this setting.
	 *
	 * @return mixed
	 */
	public function get_value(): mixed {
		return get_option( $this->get_name() );
	}

	/**
	 * Return whether to prevent the export of this setting.
	 *
	 * @return bool
	 */
	public function is_export_prevented(): bool {
		// use the explicit configuration, if set.
		if ( ! is_null( $this->prevent_export ) ) {
			return $this->prevent_export;
		}

		// do not export secrets by default.
		return $this->get_field() instanceof Password;
	}

	/**
	 * Set prevent the export of this setting.
	 *
	 * @param bool $prevent_export True to prevent the export.
	 *
	 * @return void
	 */
	public function prevent_export( bool $prevent_export ): void {
		$this->prevent_export = $prevent_export;
	}

	/**
	 * Return whether this setting has a help text.
	 *
	 * @return bool
	 * @noinspection PhpUnused
	 */
	public function has_help(): bool {
		return ! empty( $this->help );
	}

	/**
	 * Return the help text for this setting.
	 *
	 * @return string
	 */
	public function get_help(): string {
		return $this->help;
	}

	/**
	 * Set the help text.
	 *
	 * @param string $help The help text.
	 *
	 * @return void
	 */
	public function set_help( string $help ): void {
		$this->help = $help;
	}

	/**
	 * Return whether to autoload this setting.
	 *
	 * @return bool
	 */
	public function is_autoloaded(): bool {
		return $this->autoload;
	}

	/**
	 * Set if this setting should be autoloaded (true) or not (false).
	 *
	 * @param bool $autoload The new autoload value.
	 *
	 * @return void
	 */
	public function set_autoload( bool $autoload ): void {
		$this->autoload = $autoload;
	}

	/**
	 * Return the custom var for this setting.
	 *
	 * @param string $key The key.
	 *
	 * @return mixed
	 */
	public function get_custom_var( string $key ): mixed {
		// bail if key does not exist on an object.
		if ( ! isset( $this->vars[ $key ] ) ) {
			return false;
		}

		// return the value assigned to the key.
		return $this->vars[ $key ];
	}

	/**
	 * Add a custom var to this setting.
	 *
	 * @param string $key The key.
	 * @param mixed  $value The value.
	 *
	 * @return void
	 */
	public function add_custom_var( string $key, mixed $value ): void {
		$this->vars[ $key ] = $value;
	}

	/**
	 * Return whether a custom var with the given key has been set (also if its value is null or false).
	 *
	 * @param string $key The key.
	 *
	 * @return bool
	 */
	public function has_custom_var( string $key ): bool {
		return array_key_exists( $key, $this->vars );
	}

	/**
	 * Move this setting directly before another one.
	 *
	 * @param Setting $target_setting The setting this setting should be placed before.
	 *
	 * @return void
	 * @noinspection PhpUnused
	 */
	public function move_before_setting( Setting $target_setting ): void {
		$this->move_to_setting( $target_setting, false );
	}

	/**
	 * Move this setting directly after another one.
	 *
	 * @param Setting $target_setting The setting this setting should be placed after.
	 *
	 * @return void
	 * @noinspection PhpUnused
	 */
	public function move_after_setting( Setting $target_setting ): void {
		$this->move_to_setting( $target_setting, true );
	}

	/**
	 * Move this setting directly before or after another one.
	 *
	 * Both settings must have been added to the settings object. If one of
	 * them is missing (e.g. an object returned by add_setting() for a name
	 * which was already in use), the order of the settings is not changed.
	 *
	 * @param Setting $target_setting The setting this setting should be placed next to.
	 * @param bool    $after True to place it after the target, false to place it before.
	 *
	 * @return void
	 */
	private function move_to_setting( Setting $target_setting, bool $after ): void {
		// bail if the setting should be moved next to itself.
		if ( $target_setting === $this ) {
			return;
		}

		// get all settings without the actual one.
		$settings = array();
		$found    = false;
		foreach ( $this->get_settings_obj()->get_settings() as $setting ) {
			if ( $setting === $this ) {
				$found = true;
				continue;
			}
			$settings[] = $setting;
		}

		// bail if the actual setting is not part of the settings.
		if ( ! $found ) {
			return;
		}

		// get the position of the target setting.
		$target_position = false;
		foreach ( $settings as $index => $setting ) {
			if ( $setting === $target_setting ) {
				$target_position = $index;
				break;
			}
		}

		// bail if the target setting is not part of the settings.
		if ( false === $target_position ) {
			return;
		}

		// add the setting on the new position.
		array_splice( $settings, $after ? $target_position + 1 : $target_position, 0, array( $this ) );

		// save the new settings.
		$this->get_settings_obj()->set_settings( $settings );
	}

	/**
	 * Return whether this setting should not be registered. It will only be used as field.
	 *
	 * @return bool
	 */
	public function should_not_be_registered(): bool {
		return $this->do_not_register;
	}

	/**
	 * Mark setting to not register it. It will only be used as field.
	 *
	 * @param bool $do_not_register True if setting should not be registered.
	 *
	 * @return void
	 */
	public function do_not_register( bool $do_not_register ): void {
		$this->do_not_register = $do_not_register;
		$this->prevent_export( $do_not_register );
	}

	/**
	 * Delete this setting from WP-own table.
	 *
	 * @return void
	 */
	public function delete(): void {
		// network settings are saved for the whole network.
		if ( $this->get_settings_obj()->is_network() ) {
			delete_site_option( $this->get_name() );
			return;
		}

		delete_option( $this->get_name() );
	}

	/**
	 * Return the additional search terms of this setting for the search in the settings.
	 *
	 * @since 3.10.0 Available since 3.10.0.
	 *
	 * @return array<int,string>
	 */
	public function get_search_keywords(): array {
		return $this->search_keywords;
	}

	/**
	 * Set additional search terms for this setting, which are used by the search in the settings
	 * (see Settings::set_search()), e.g. other names of the same thing.
	 *
	 * @since 3.10.0 Available since 3.10.0.
	 *
	 * @param array<int,string>|string $keywords List of search terms or a string with search terms separated by commas.
	 *
	 * @return void
	 */
	public function set_search_keywords( array|string $keywords ): void {
		// convert a string to a list.
		if ( is_string( $keywords ) ) {
			$keywords = explode( ',', $keywords );
		}

		// save the trimmed, non-empty terms.
		$this->search_keywords = array_values( array_filter( array_map( 'trim', array_map( 'strval', $keywords ) ) ) );
	}

	/**
	 * Return the dataview configuration for this field.
	 *
	 * @return array<string,mixed>
	 */
	public function get_dataview(): array {
		// bail if no field is configured.
		if ( null === $this->get_field() ) {
			return array();
		}

		// build the descriptor for this setting's own field.
		$configuration = $this->build_field_descriptor( $this->get_field(), $this->get_name() );

		// set reload setting.
		if ( $this->should_reload_on_save() ) {
			$configuration['reload_on_save'] = true;
		}

		if ( $this->should_soft_reload_on_save() ) {
			$configuration['soft_reload_on_save'] = true;
		}

		// set redirect setting.
		if ( ! empty( $this->get_redirect_on_save() ) ) {
			$configuration['redirect_on_save'] = $this->get_redirect_on_save();
		}

		// return the configuration for this setting to use in dataview.
		return $configuration;
	}

	/**
	 * Build the DataView descriptor (type plus type-specific settings) for a
	 * single field.
	 *
	 * This is used for a setting's own field and, reused, for the fields nested
	 * inside a MultiField (its repeated template) and a FieldTable (its cells),
	 * so every field type produces the same descriptor regardless of where it
	 * appears.
	 *
	 * @param Field_Base $field The field to describe.
	 * @param string     $id    The DataView field id (the setting name). Empty for nested template fields that have no own option.
	 *
	 * @return array<string,mixed>
	 */
	private function build_field_descriptor( Field_Base $field, string $id = '' ): array {
		// prepare the basic data.
		$configuration = array(
			'label'       => $field->get_title(),
			'description' => wp_kses_post( $field->get_description() ),
			'depend'      => $field->get_depend_as_array(),
			'type'        => 'text',
			'readOnly'    => $field->is_readonly(),
		);

		// add the id only when this field maps to an own option.
		if ( '' !== $id ) {
			$configuration = array( 'id' => $id ) + $configuration;
		}

		// add type specific settings.
		switch ( $field->get_type_name() ) {
			case 'Button':
				$configuration['type'] = 'esfw-button';
				if ( $field instanceof Button ) {
					$configuration['button_title']   = $field->get_button_title();
					$configuration['button_url']     = $field->get_button_url();
					$configuration['button_classes'] = $field->get_classes_as_array();
					$configuration['button_data']    = $field->get_data_as_array();
				}
				break;
			case 'Cards':
				$configuration['type'] = 'esfw-cards';
				if ( $field instanceof Cards ) {
					$cards = array();
					foreach ( $field->get_cards() as $card ) {
						// the description could contain HTML, which is output as it is in the DataView.
						$card['description'] = wp_kses_post( $card['description'] );
						$card['icon']        = esc_url_raw( $card['icon'] );
						$cards[]             = $card;
					}
					$configuration['options'] = $cards;
					$configuration['columns'] = $field->get_columns();
				}
				break;
			case 'Checkbox':
				$configuration['type'] = 'boolean';
				break;
			case 'Checkboxes':
				$configuration['type'] = 'esfw-checkboxes';
				if ( $field instanceof Checkboxes ) {
					$options = array();
					foreach ( $field->get_options() as $key => $label ) {
						$option = array(
							'value' => $key,
							'label' => is_array( $label ) ? $label['label'] : $label,
						);
						// the description could contain HTML, which is output as it is in the DataView.
						if ( is_array( $label ) && ! empty( $label['description'] ) ) {
							$option['description'] = wp_kses_post( $label['description'] );
						}
						$options[] = $option;
					}
					$configuration['options'] = $options;
				}
				break;
			case 'Color':
				$configuration['type']         = 'esfw-color';
				$configuration['choose_label'] = $this->get_settings_obj()->get_translations()['color_choose'];
				break;
			case 'Date':
			case 'DateTime':
			case 'Time':
				$configuration['type'] = 'esfw-datetime';
				if ( $field instanceof Date_Time_Field_Base ) {
					$configuration['input_type'] = $field->get_input_type();
					$configuration['min']        = $field->get_min();
					$configuration['max']        = $field->get_max();
					$configuration['step']       = $field->get_step();
				}
				break;
			case 'FieldTable':
				$configuration['type'] = 'esfw-field-table';
				if ( $field instanceof FieldTable ) {
					$configuration['columns'] = array_values( $field->get_columns() );

					$rows      = array();
					$row_count = $field->get_row_count();
					$col_keys  = array_keys( $field->get_columns() );

					for ( $r = 0; $r < $row_count; $r++ ) {
						$columns = array();
						foreach ( $col_keys as $c ) {
							$cells = array();
							foreach ( $field->get_cell_settings( $r, (int) $c ) as $cell_setting ) {
								$cell_field = $cell_setting->get_field();
								if ( ! $cell_field instanceof Field_Base ) {
									continue;
								}
								// only expose supported cell field types to the DataView.
								if ( ! self::is_allowed_nested_field( $cell_field->get_type_name() ) ) {
									continue;
								}
								// each cell is its own-registered setting, so it keeps its own id.
								$cells[] = $cell_setting->build_field_descriptor( $cell_field, $cell_setting->get_name() );
							}
							$columns[] = $cells;
						}
						$rows[] = $columns;
					}

					$configuration['rows'] = $rows;
				}
				break;
			case 'File':
				$configuration['type']        = 'media';
				$configuration['multiple']    = false;
				$configuration['placeholder'] = $this->get_settings_obj()->get_translations()['file_choose_file'];
				if ( $field instanceof File ) {
					$configuration['allowed_types']      = Helper::get_media_library_types( $field->get_file_types() );
					$configuration['allowed_extensions'] = Helper::get_media_file_extensions( $field->get_file_types() );
				}
				break;
			case 'Files':
				$configuration['type']        = 'media';
				$configuration['multiple']    = true;
				$configuration['placeholder'] = $this->get_settings_obj()->get_translations()['file_choose_file'];
				if ( $field instanceof Files ) {
					$configuration['allowed_types']      = Helper::get_media_library_types( $field->get_file_types() );
					$configuration['allowed_extensions'] = Helper::get_media_file_extensions( $field->get_file_types() );
				}
				break;
			case 'MultiField':
				$configuration['type'] = 'esfw-multifield';
				if ( $field instanceof MultiField ) {
					$inner = $field->get_field();
					// only expose supported inner field types to the DataView.
					if ( $inner instanceof Field_Base && self::is_allowed_nested_field( $inner->get_type_name() ) ) {
						$configuration['field']    = $this->build_field_descriptor( $inner );
						$configuration['quantity'] = $field->get_quantity();
					}
				}
				break;
			case 'MultiSelect':
				$configuration['type'] = 'esfw-multiselect';
				if ( $field instanceof MultiSelect ) {
					$options = array();
					foreach ( $field->get_options() as $key => $label ) {
						$options[] = array(
							'value' => (string) $key,
							'label' => $label,
						);
					}
					$configuration['options']  = $options;
					$configuration['sortable'] = $field->is_sortable();
				}
				break;
			case 'Number':
				$configuration['type'] = 'integer';
				break;
			case 'Password':
				// nested inside MultiField / FieldTable: the value is part of the parent setting and visible, use the native control.
				if ( '' === $id || ! $field instanceof Password ) {
					$configuration['type'] = 'text';
					$configuration['Edit'] = 'password';
					break;
				}

				// own control: the stored value is not sent via REST (see Password::mask_rest_value()).
				$stored       = get_option( $id, '' );
				$translations = $this->get_settings_obj()->get_translations();

				$configuration['type']          = 'esfw-password';
				$configuration['has_value']     = is_string( $stored ) && '' !== $stored;
				$configuration['placeholder']   = '' !== $field->get_placeholder() ? $field->get_placeholder() : '••••••••';
				$configuration['stored_hint']   = $translations['password_stored_hint'];
				$configuration['delete_option'] = $field->has_delete_option() && ! $field->is_readonly();
				$configuration['delete_label']  = $field->get_delete_option_label();
				$configuration['delete_hint']   = $translations['password_delete_on_save'];
				$configuration['delete_token']  = Password::DELETE_TOKEN;
				$configuration['show_label']    = $translations['password_show'];
				$configuration['hide_label']    = $translations['password_hide'];
				break;
			case 'PermalinkSlug':
				$configuration['type'] = 'esfw-permalink-slug';
				if ( $field instanceof PermalinkSlug ) {
					$options = array();
					foreach ( $field->get_options() as $key => $label ) {
						$options[] = array(
							'placeholder' => '%' . $key . '%',
							'label'       => $label,
						);
					}
					$configuration['options']    = $options;
					$configuration['list_title'] = $field->get_list_title();
				}
				break;
			case 'Range':
				$configuration['type'] = 'esfw-range';
				if ( $field instanceof Range ) {
					list( $min, $max )          = $field->get_bounds();
					$translations               = $this->get_settings_obj()->get_translations();
					$configuration['min']       = $min;
					$configuration['max']       = $max;
					$configuration['step']      = $field->get_step();
					$configuration['min_gap']   = $field->get_min_gap();
					$configuration['precision'] = $field->get_precision();
					$configuration['fallback']  = $field->get_fallback_value( '' !== $id ? $this->get_default() : null );
					$configuration['min_label'] = $translations['range_minimum'];
					$configuration['max_label'] = $translations['range_maximum'];
				}
				break;
			case 'Radio':
				$configuration['type'] = 'text';
				$configuration['Edit'] = 'radio';
				$options               = array();
				if ( $field instanceof Radio ) {
					foreach ( $field->get_options() as $key => $label ) {
						// values are stored as string (see validate_against_options()), so compare them as string.
						$options[] = array(
							'value' => (string) $key,
							'label' => is_array( $label ) ? (string) ( $label['label'] ?? '' ) : $label,
						);
					}
				}
				$configuration['elements'] = $options;
				break;
			case 'Select':
				$configuration['type'] = 'text';
				$configuration['Edit'] = 'select';
				$options               = array();
				if ( $field instanceof Select ) {
					foreach ( $field->get_options() as $key => $label ) {
						// values are stored as string (see validate_against_options()), so compare them as string.
						$options[] = array(
							'value' => (string) $key,
							'label' => $label,
						);
					}
				}
				$configuration['elements'] = $options;
				break;
			case 'SelectPostTypeObject':
				$configuration['type'] = 'esfw-post-select';
				if ( $field instanceof SelectPostTypeObject ) {
					$configuration['endpoint']    = $field->get_endpoint();
					$configuration['limit']       = $field->get_limit();
					$configuration['placeholder'] = $field->get_placeholder();
				}
				break;
			case 'Table':
				$configuration['type'] = 'esfw-table';
				break;
			case 'Textarea':
				$configuration['type'] = 'text';
				$configuration['Edit'] = 'textarea';
				break;
			case 'TextInfo':
				$configuration['type']      = 'esfw-display';
				$configuration['is_static'] = true;
				$text                       = $field->get_description();
				if ( $field instanceof TextInfo ) {
					$text = $field->get_callback_output() . $text;
				}
				$configuration['text'] = wp_kses_post( $text );
				break;
			case 'Value':
				$configuration['type']      = 'esfw-display';
				$configuration['is_static'] = true;
				if ( $field instanceof Value ) {
					$configuration['text'] = wp_kses_post( (string) $field->get_the_value( $this->get_value() ) );
				}
				break;
		}

		// return the descriptor for this field.
		return $configuration;
	}

	/**
	 * Return whether a field type may be used nested inside a MultiField or a
	 * FieldTable cell in the DataView.
	 *
	 * Layout / action / display-only fields (Button, TextInfo, Value, Table,
	 * FieldTable) and a nested MultiField are intentionally excluded.
	 *
	 * @param string $type_name The field type name.
	 *
	 * @return bool
	 */
	private static function is_allowed_nested_field( string $type_name ): bool {
		return in_array(
			$type_name,
			array(
				'Text',
				'Textarea',
				'Number',
				'Password',
				'Select',
				'Radio',
				'Range',
				'Checkbox',
				'Date',
				'DateTime',
				'Time',
				'MultiSelect',
				'File',
				'Files',
				'SelectPostTypeObject',
				'PermalinkSlug',
				'Value',
			),
			true
		);
	}

	/**
	 * Force a full page reload after saving a changed value of this setting.
	 *
	 * @param bool $reload Whether to reload.
	 * @return void
	 */
	public function set_reload_on_save( bool $reload ): void {
		$this->reload_on_save = $reload;
	}

	/**
	 * Redirect to a URL after saving a changed value of this setting.
	 *
	 * @param string $url Absolute or relative URL.
	 *
	 * @return void
	 * @noinspection PhpUnused
	 **/
	public function set_redirect_on_save( string $url ): void {
		$this->redirect_on_save = $url;
	}

	/**
	 * Return whether we should reload on save.
	 *
	 * @return bool
	 */
	public function should_reload_on_save(): bool {
		return $this->reload_on_save;
	}

	/**
	 * Return the redirect target on save.
	 *
	 * @return string
	 */
	public function get_redirect_on_save(): string {
		return $this->redirect_on_save;
	}

	/**
	 * Soft-reload the DataView after saving a changed value of this setting.
	 *
	 * @param bool $reload Whether to soft-reload.
	 * @return void
	 */
	public function set_soft_reload_on_save( bool $reload ): void {
		$this->soft_reload_on_save = $reload;
	}

	/**
	 * Return whether we should soft-reload on save / change.
	 *
	 * @return bool
	 */
	public function should_soft_reload_on_save(): bool {
		return $this->soft_reload_on_save;
	}
}
