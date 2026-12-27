<?php
/**
 * This file holds the setting functions for this plugin.
 *
 * @package easy-settings-for-wordpress
 */

declare(strict_types=1);

namespace easySettingsForWordPress;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use easySettingsForWordPress\Fields\TextInfo;
use easySettingsForWordPress\Json\Parser;
use easySettingsForWordPress\Json\Serializer;
use Exception;
use WP_Error;

/**
 * Initialize the settings object.
 */
class Settings {
	/**
	 * The slug.
	 *
	 * @var string
	 */
	private string $slug = 'easy-settings-for-wordpress';

	/**
	 * The plugin slug.
	 *
	 * @var string
	 */
	private string $plugin_slug = '';

	/**
	 * List of pages.
	 *
	 * @var array<int,Page>
	 */
	private array $pages = array();

	/**
	 * List of tabs.
	 *
	 * @var array<int,Tab>
	 */
	private array $tabs = array();

	/**
	 * List of settings.
	 *
	 * @var array<int,Setting>
	 */
	private array $settings = array();

	/**
	 * Set the default tab.
	 *
	 * @var Tab|null
	 */
	private ?Tab $default_tab = null;

	/**
	 * The menu title.
	 *
	 * @var string
	 */
	private string $menu_title = 'Easy Settings for WordPress';

	/**
	 * The menu position.
	 *
	 * @var int
	 */
	private int $menu_position = 10;

	/**
	 * The title.
	 *
	 * @var string
	 */
	private string $title = 'Easy Settings for WordPress';

	/**
	 * The menu slug.
	 *
	 * @var string
	 */
	private string $menu_slug = 'easy-settings-for-wordpress-settings';

	/**
	 * The parent menu slug.
	 *
	 * @var string
	 */
	private string $menu_parent_slug = 'options-general.php';

	/**
	 * The menu icon.
	 *
	 * @var string
	 */
	private string $menu_icon = '';

	/**
	 * The capability to show and edit settings.
	 *
	 * @var string
	 */
	private string $capability = 'manage_options';

	/**
	 * The callback for the menu.
	 *
	 * @var callable
	 */
	private $callback;

	/**
	 * The used URL of this composer package.
	 *
	 * @var string
	 */
	private string $url = '';

	/**
	 * The used path of this composer package.
	 *
	 * @var string
	 */
	private string $path = '';

	/**
	 * The path of the plugin that is using this instance.
	 *
	 * @var string
	 */
	private string $plugin_path;

	/**
	 * Show the settings link in the list of plugins.
	 *
	 * @var bool
	 */
	private bool $show_settings_link_in_plugin_list = false;

	/**
	 * List of translations.
	 *
	 * @var array<string,string>
	 */
	private array $translations = array();

	/**
	 * Auto-save mode for the DataView.
	 *
	 * - 'off': settings are only saved via the Save button (default).
	 * - 'change': settings are saved automatically (debounced) after every field change.
	 * - 'tab_change': settings are saved automatically whenever the user switches to another tab.
	 *
	 * @var string
	 */
	private string $auto_save = 'off';

	/**
	 * Current plugin version.
	 *
	 * @var string
	 */
	private string $plugin_version = '';

	/**
	 * The internal name for the version field in options.
	 *
	 * @var string
	 */
	private string $version_option_name = '';

	/**
	 * The help in case of an error in views.
	 *
	 * @var string
	 */
	private string $error_help = '';

	/**
	 * Whether to lock the form UI while settings are being saved (DataView).
	 *
	 * @var bool
	 */
	private bool $lock_form_on_save = true;

	/**
	 * Whether the tab navigation is shown even if there is only one tab.
	 *
	 * @var bool
	 */
	private bool $show_single_tab = false;

	/**
	 * Whether the section collapse should be persisted in user meta.
	 *
	 * @var bool
	 */
	private bool $persist_section_collapse = false;

	/**
	 * List of settings by name.
	 *
	 * @var array<string,mixed>
	 */
	private array $settings_by_name = array();

	/**
	 * List of errors.
	 *
	 * @var WP_Error|null
	 */
	protected ?WP_Error $errors = null;

	/**
	 * The import object.
	 *
	 * @var Import
	 */
	private Import $import_obj;

	/**
	 * The export object.
	 *
	 * @var Export
	 */
	private Export $export_obj;

	/**
	 * The object for the methods.
	 *
	 * @var Methods
	 */
	private Methods $methods;

	/**
	 * The views object.
	 *
	 * @var Views
	 */
	private Views $views;

	/**
	 * The search object.
	 *
	 * @var Search
	 */
	private Search $search;

	/**
	 * Whether the search in the settings is enabled (opt-in).
	 *
	 * @var bool
	 */
	private bool $search_enabled = false;

	/**
	 * Whether the settings could be found via the command palette of WordPress (opt-in, requires the search).
	 *
	 * @var bool
	 */
	private bool $search_in_command_palette = false;

	/**
	 * Whether these settings are network-wide settings of a multisite (opt-in).
	 *
	 * @var bool
	 */
	private bool $network = false;

	/**
	 * Marker for initialized settings.
	 *
	 * @var bool
	 */
	private bool $initialized = false;

	/**
	 * The tabs whose settings are registered completely in the actual request, null for all tabs.
	 *
	 * @var array<int,Tab>|null
	 */
	private ?array $complete_registration_tabs = null;

	/**
	 * Marker whether the tabs for the complete registration have been determined in the actual request.
	 *
	 * @var bool
	 */
	private bool $complete_registration_tabs_resolved = false;

	/**
	 * The page which holds the example tab, if the example has been added.
	 *
	 * @var Page|null
	 */
	private ?Page $example_page = null;

	/**
	 * The example tab, if it has been added.
	 *
	 * @var Tab|null
	 */
	private ?Tab $example_tab = null;

	/**
	 * The default tab of the page before the example tab has been set as default.
	 *
	 * @var Tab|null
	 */
	private ?Tab $example_previous_default_tab = null;

	/**
	 * Constructor, not used as this a Singleton object.
	 *
	 * @param string $plugin_path The plugin path (use __FILE__ for it).
	 */
	public function __construct( string $plugin_path ) {
		try {
			$this->plugin_path         = $plugin_path;
			$this->path                = trailingslashit( dirname( $plugin_path ) ) . 'vendor/threadi/easy-settings-for-wordpress/';
			$this->url                 = trailingslashit( plugins_url( '', $this->path ) ) . 'easy-settings-for-wordpress/';
			$this->version_option_name = 'esfw_plugin_version_' . md5( dirname( $plugin_path ) );

			// get import and export object.
			$this->import_obj = new Import( $this );
			$this->export_obj = new Export( $this );

			// prepare the methods.
			$this->methods = new Methods( $this );

			// prepare the views.
			$this->views = new Views( $this );

			// prepare the search.
			$this->search = new Search( $this );
		} catch ( Exception $e ) {
			// log this error.
			$this->add_error( 'constructor_error', $e->getMessage() );
		}
	}

	/**
	 * Initialize the settings.
	 *
	 * @return void
	 */
	public function init(): void {
		// run activation of settings during the plugin activation.
		register_activation_hook( $this->get_plugin_path(), array( $this, 'activation' ) );

		// if we have no settings, create demo settings.
		// They are removed again as soon as a real setting is added (e.g. by a later hook), see remove_example().
		if ( ! $this->has_settings() ) {
			$page = $this->add_page( $this->get_menu_slug() );

			// remember the actual default tab of this page (it could be an existing page of the plugin).
			$this->example_previous_default_tab = $page->get_default_tab();

			$tab = $page->add_tab( 'easy-settings-for-wordpress_example_tab', 10 );
			$tab->set_title( 'Easy Settings for WordPress Example Tab' );
			$tab->set_description( '<p>This is just an example for a tab. Configure your own settings to remove this.</p>' );
			$tab->set_hide_save( true );
			$page->set_default_tab( $tab );
			$section = $tab->add_section( 'easy-settings-for-wordpress_example_section', 10 );
			$section->set_title( 'Example Section' );
			$setting = $this->add_setting( 'easy_settings_for_wordpress_example_setting' );
			$setting->set_section( $section );
			$setting->prevent_export( true );
			$field = new TextInfo( $this );
			$field->set_title( 'Example Field' );
			$field->set_description( 'This is just an example for a setting. Configure your own settings to remove this.' );
			$setting->set_field( $field );

			// remember the example to remove it later.
			$this->example_page = $page;
			$this->example_tab  = $tab;
		}

		// get the method to use and run their initialization tasks.
		$base_method = $this->get_methods()->get_method();

		// bail if no method is set.
		if ( ! $base_method instanceof Method_Base ) {
			return;
		}

		// run the initialization tasks on the method we use.
		$base_method->init();
		$this->initialized = true;

		// initiate import and export.
		$this->get_import_obj()->init();
		$this->get_export_obj()->init();

		// initiate the search (it is only used, if it is enabled).
		$this->get_search()->init();

		// register the meta fields.
		$this->register_meta_fields();

		// use hooks: network settings are shown in the network admin, all others in the admin of the site.
		add_action( $this->is_network() ? 'network_admin_menu' : 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_fields' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'add_dialog' ) );

		// use our own hooks.
		add_filter( $this->get_slug() . '_settings_tab_sections', array( $this, 'sort' ), PHP_INT_MAX );

		// show settings link in plugin list (in the network admin for network settings).
		add_filter( ( $this->is_network() ? 'network_admin_' : '' ) . 'plugin_action_links_' . plugin_basename( $this->get_plugin_path() ), array( $this, 'add_setting_link' ) );
	}

	/**
	 * Mark these settings as network-wide settings of a multisite (disabled by default).
	 *
	 * Network settings are shown in the network admin and saved once for the whole network
	 * (as site options in the table "sitemeta"). Reading them via get_option() still works
	 * on every site of the network, so the plugin does not have to change how it reads them.
	 *
	 * Must be called before init(). Without a multisite this has no effect: the settings are
	 * handled as normal settings of the site.
	 *
	 * @since 3.12.0 Available since 3.12.0.
	 *
	 * @param bool $network True for network settings.
	 *
	 * @return void
	 */
	public function set_network( bool $network ): void {
		// log an error if this is changed after the initialization: menu and method are already set.
		if ( $this->initialized && $network !== $this->network ) {
			$this->add_error( 'network_after_init', 'Settings::set_network() must be called before Settings::init().' );
		}

		$this->network = $network;
	}

	/**
	 * Return whether these settings are network-wide settings of a multisite.
	 *
	 * Always false without a multisite.
	 *
	 * @since 3.12.0 Available since 3.12.0.
	 *
	 * @return bool
	 */
	public function is_network(): bool {
		return $this->network && is_multisite();
	}

	/**
	 * Return whether these settings have been marked as network settings, also without a multisite.
	 *
	 * Use is_network() to check whether they are handled as network settings.
	 *
	 * @since 3.12.0 Available since 3.12.0.
	 *
	 * @return bool
	 */
	public function is_network_set(): bool {
		return $this->network;
	}

	/**
	 * Return the URL of the admin where these settings are shown, with a trailing slash.
	 *
	 * This is the network admin for network settings, otherwise the admin of the actual site.
	 *
	 * @since 3.12.0 Available since 3.12.0.
	 *
	 * @return string
	 */
	public function get_admin_base_url(): string {
		return $this->is_network() ? network_admin_url() : get_admin_url();
	}

	/**
	 * Return the URL the classic settings forms are sent to.
	 *
	 * This is "options.php" for settings of a site. Network settings are sent to
	 * "edit.php?action=…" of the network admin, as options.php only saves options of a site.
	 *
	 * @since 3.12.0 Available since 3.12.0.
	 *
	 * @return string
	 */
	public function get_form_action_url(): string {
		// return options.php for settings of a site.
		if ( ! $this->is_network() ) {
			return get_admin_url() . 'options.php';
		}

		// return the network handler.
		return add_query_arg( array( 'action' => $this->get_network_edit_action() ), network_admin_url( 'edit.php' ) );
	}

	/**
	 * Return the name of the action used to save network settings via the network admin (edit.php?action=…).
	 *
	 * @since 3.12.0 Available since 3.12.0.
	 *
	 * @return string
	 */
	public function get_network_edit_action(): string {
		return sanitize_key( $this->get_slug() ) . '_network_settings';
	}

	/**
	 * Return the REST route which is used to read and save the settings in the DataView.
	 *
	 * This is the settings endpoint of WordPress for settings of a site. Network settings use
	 * an own endpoint, which requires the capability for network settings, as the settings
	 * endpoint of WordPress is available for administrators of every single site.
	 *
	 * @since 3.12.0 Available since 3.12.0.
	 *
	 * @return string
	 */
	public function get_rest_settings_route(): string {
		// return the settings endpoint of WordPress for settings of a site.
		if ( ! $this->is_network() ) {
			return '/wp/v2/settings';
		}

		// return our own endpoint.
		return '/' . $this->get_slug() . '/v1/network-settings';
	}

	/**
	 * Remove the example tab and setting, which init() adds if no settings exist at this time.
	 *
	 * This happens if init() is called before the settings are added (e.g. settings are added
	 * by a later hook). Without it, the example tab would be shown as first tab on the page.
	 *
	 * @return void
	 */
	private function remove_example(): void {
		// bail if no example has been added.
		if ( ! $this->example_tab instanceof Tab || ! $this->example_page instanceof Page ) {
			return;
		}

		// remove the example tab and restore the previous default tab.
		$this->example_page->delete_tab( $this->example_tab );
		if ( $this->example_previous_default_tab instanceof Tab ) {
			$this->example_page->set_default_tab( $this->example_previous_default_tab );
		}

		// remove the example setting.
		$example_setting_name = 'easy_settings_for_wordpress_example_setting';
		foreach ( $this->settings as $index => $setting ) {
			if ( $setting->get_name() === $example_setting_name ) {
				unset( $this->settings[ $index ] );
			}
		}
		$this->settings = array_values( $this->settings );
		unset( $this->settings_by_name[ $example_setting_name ] );

		// mark as removed.
		$this->example_page                 = null;
		$this->example_tab                  = null;
		$this->example_previous_default_tab = null;
	}

	/**
	 * Return the slug used for these settings.
	 *
	 * @return string
	 */
	public function get_slug(): string {
		return $this->slug;
	}

	/**
	 * Set settings-slug. This is e.g. used for custom filters.
	 *
	 * @param string $slug The settings slug.
	 *
	 * @return void
	 */
	public function set_slug( string $slug ): void {
		$this->slug = $slug;
	}

	/**
	 * Return the plugin slug used for these settings.
	 *
	 * @return string
	 */
	public function get_plugin_slug(): string {
		return $this->plugin_slug;
	}

	/**
	 * Set the plugin slug.
	 *
	 * @param string $plugin_slug The given plugin slug.
	 *
	 * @return void
	 */
	public function set_plugin_slug( string $plugin_slug ): void {
		$this->plugin_slug = $plugin_slug;
	}

	/**
	 * Configure this settings object (slug, menu, tabs, sections, settings, fields)
	 * from a JSON string instead of building it up in PHP.
	 *
	 * The JSON must follow settings.schema.json (JSON Schema Draft 2020-12), which
	 * is a 1:1 mapping of the PHP object graph (Settings -> Page -> Tab -> Section ->
	 * Setting -> Field_Base). See "Json_Config_Parser" for the exact mapping.
	 *
	 * @param string $json The JSON configuration as string.
	 *
	 * @return bool True on success, false if any error occurred (check get_errors()).
	 */
	public function set_json( string $json ): bool {
		// decode the JSON.
		$config = json_decode( $json, true );

		// bail if the JSON could not be decoded into an array.
		if ( ! is_array( $config ) ) {
			$this->add_error(
				'json_invalid',
				sprintf( 'The given JSON could not be decoded: %s', json_last_error_msg() )
			);
			return false;
		}

		// hand the decoded configuration over to the parser.
		return Parser::apply( $this, $config );
	}

	/**
	 * Set the path to the JSON with the configuration for settings.
	 *
	 * @param string $file_path The file path.
	 *
	 * @return bool
	 * @noinspection PhpUnused
	 */
	public function set_json_by_path( string $file_path ): bool {
		// get the WP Filesystem handler.
		$wp_filesystem = Helper::get_wp_filesystem();

		// bail if the path is not readable.
		if ( ! $wp_filesystem->exists( $file_path ) ) {
			// log this as error.
			$this->add_error(
				'json_not_readable',
				'The given JSON is not readable.'
			);

			// do nothing more.
			return false;
		}

		// get the JSON.
		$config = $wp_filesystem->get_contents( $file_path );

		// bail if no content could be read.
		if ( empty( $config ) ) {
			// log this as error.
			$this->add_error(
				'json_empty',
				'The given JSON is empty.'
			);

			// do nothing more.
			return false;
		}

		// apply it.
		return $this->set_json( $config );
	}

	/**
	 * Return list of tabs.
	 *
	 * @return array<int,Tab>
	 */
	public function get_tabs(): array {
		$tabs = $this->tabs;

		$instance = $this;
		/**
		 * Filter the list of setting tabs.
		 *
		 * @since 2.0.0 Available since 2.0.0.
		 * @param array<int,Tab> $tabs List of tabs.
		 * @param Settings $instance The settings-object.
		 */
		$tabs = apply_filters( $this->get_slug() . '_settings_tabs', $tabs, $instance );

		// sort by position (= array key).
		ksort( $tabs );

		// return the resulting tabs.
		return $tabs;
	}

	/**
	 * Add a tab with its settings for this setting object.
	 *
	 * @deprcated Will be removed in future updates.
	 *
	 * @param string|Tab $tab The tab object or its internal name.
	 *
	 * @return Tab The object of the resulting Tab.
	 */
	public function add_tab( string|Tab $tab ): Tab {
		// log error as this should not be used.
		$this->add_error(
			'tab_do_not_use',
			'Do not use Settings::add_tab(), use Page::add_tab() instead.'
		);

		// set the tab object.
		$tab_obj = $tab;

		// if value is a string, create the tab object first.
		if ( ! $tab_obj instanceof Tab ) {
			$tab_obj = new Tab( $this );
			$tab_obj->set_name( is_string( $tab ) ? $tab : '' );
		}

		// check for a duplicate name among this tab's sub-tabs.
		$name = $tab_obj->get_name();
		if ( '' !== $name && $this->has_sub_tab_with_name( $name ) ) {
			// prepare the message.
			$message = sprintf(
				'A sub-tab with the name "%s" has already been added to this tab.',
				$name
			);

			// log this error.
			$this->add_error( 'double_tab_name', $message, array( 'name' => $name ) );

			// return the tab object.
			return $tab_obj;
		}

		// add the tab to the list of tabs of these settings.
		$this->tabs[] = $tab_obj;

		// return the tab object.
		return $tab_obj;
	}

	/**
	 * Delete the given tab.
	 *
	 * @deprcated Will be removed in future updates.
	 *
	 * @param Tab $tab_to_delete The tab to delete.
	 *
	 * @return void
	 */
	public function delete_tab( Tab $tab_to_delete ): void {
		// log error as this should not be used.
		$this->add_error(
			'tab_do_not_use',
			'Do not use Settings::delete_tab(), use Page::delete_tab() instead.'
		);

		foreach ( $this->get_tabs() as $index => $tab ) {
			// bail if tab does not match.
			if ( $tab->get_name() !== $tab_to_delete->get_name() ) {
				continue;
			}

			// remove tab from list.
			unset( $this->tabs[ $index ] );
		}
	}

	/**
	 * Return the title.
	 *
	 * @return string
	 */
	public function get_title(): string {
		$title = $this->title;

		$instance = $this;
		/**
		 * Filter the title of settings object.
		 *
		 * @since 2.0.0 Available since 2.0.0.
		 * @param string $title The title.
		 * @param Settings $instance The settings-object.
		 */
		return apply_filters( $this->get_slug() . '_settings_title', $title, $instance );
	}

	/**
	 * Set the title.
	 *
	 * @param string $title The title.
	 *
	 * @return void
	 */
	public function set_title( string $title ): void {
		$this->title = $title;
	}

	/**
	 * Return the menu title.
	 *
	 * @return string
	 */
	public function get_menu_title(): string {
		$menu_title = $this->menu_title;

		$instance = $this;
		/**
		 * Filter the menu title of settings object.
		 *
		 * @since 2.0.0 Available since 2.0.0.
		 * @param string $menu_title The menu title.
		 * @param Settings $instance The settings-object.
		 */
		return apply_filters( $this->get_slug() . '_settings_menu_title', $menu_title, $instance );
	}

	/**
	 * Set the menu title.
	 *
	 * @param string $menu_title The menu title.
	 *
	 * @return void
	 */
	public function set_menu_title( string $menu_title ): void {
		$this->menu_title = $menu_title;
	}

	/**
	 * Return the slug.
	 *
	 * @return string
	 */
	public function get_menu_slug(): string {
		$menu_slug = $this->menu_slug;

		$instance = $this;
		/**
		 * Filter the menu slug of settings object.
		 *
		 * @since 2.0.0 Available since 2.0.0.
		 * @param string $menu_slug The menu slug.
		 * @param Settings $instance The settings-object.
		 */
		return apply_filters( $this->get_slug() . '_settings_menu_slug', $menu_slug, $instance );
	}

	/**
	 * Set the slug.
	 *
	 * @param string $menu_slug The slug.
	 *
	 * @return void
	 */
	public function set_menu_slug( string $menu_slug ): void {
		$this->menu_slug = $menu_slug;

		// add this as page, if it does not exist yet.
		if ( ! $this->has_page_with_name( $menu_slug ) ) {
			$this->add_page( $menu_slug );
		}
	}

	/**
	 * Add the menu in the backend where the settings will be shown.
	 *
	 * @return void
	 */
	public function add_menu(): void {
		global $submenu;

		// get the menu slug.
		$menu_slug = $this->get_menu_slug();

		// bail if no menu slug is set: WordPress requires one.
		if ( empty( $menu_slug ) ) {
			$this->add_error( 'menu_slug_missing', 'The menu slug must not be empty.' );
			return;
		}

		// decide how to add the menu depending on given parent slug.
		switch ( $this->get_menu_parent_slug() ) {
			case 'options-general.php':
				add_options_page(
					$this->get_title(),
					$this->get_menu_title(),
					$this->get_capability(),
					$menu_slug,
					$this->get_callback(),
					$this->get_menu_position()
				);
				break;
			case 'admin.php':
				add_menu_page(
					$this->get_title(),
					$this->get_menu_title(),
					$this->get_capability(),
					$menu_slug,
					$this->get_callback(),
					$this->get_menu_icon(),
					$this->get_menu_position()
				);

				// check tabs for this setting whether they should be visible in the menu.
				foreach ( $this->get_tabs() as $tab ) {
					// bail if tab should not be visible in the menu.
					if ( ! $tab->is_show_in_menu() ) {
						continue;
					}

					// get the name of the tab, which is used as slug of its menu item.
					$tab_name = $tab->get_name();

					// bail if the tab has no name.
					if ( empty( $tab_name ) ) {
						continue;
					}

					// add the menu item.
					add_submenu_page(
						$menu_slug,
						$tab->get_title(),
						$tab->get_title(),
						$this->get_capability(),
						$tab_name,
						$tab->get_callback(),
						6 // TODO make it dynamic.
					);

					// change link in menu if it is an external URL.
					if ( ! empty( $tab->get_url() ) ) {
						foreach ( $submenu as $main_slug => $main_menu ) {
							// bail if main slug is not our settings slug.
							if ( $main_slug !== $menu_slug ) {
								continue;
							}

							foreach ( $main_menu as $index => $menu ) {
								// bail if this is not our menu.
								if ( $tab_name !== $menu[2] ) {
									continue;
								}

								$submenu[ $main_slug ][ $index ][2] = $tab->get_url();
							}
						}
					}
				}
				break;
			default:
				add_submenu_page(
					$this->get_menu_parent_slug(),
					$this->get_title(),
					$this->get_menu_title(),
					$this->get_capability(),
					$menu_slug,
					$this->get_callback(),
					$this->get_menu_position()
				);
				break;
		}
	}

	/**
	 * Return the views object.
	 *
	 * @return Views
	 */
	public function get_views(): Views {
		return $this->views;
	}

	/**
	 * Return the search object.
	 *
	 * @since 3.10.0 Available since 3.10.0.
	 *
	 * @return Search
	 */
	public function get_search(): Search {
		return $this->search;
	}

	/**
	 * Enable or disable the search in the settings (disabled by default).
	 *
	 * The search shows a field above the settings, which filters the settings of the actual tab and lists the matches
	 * in other tabs. It is useful for plugins with many settings.
	 *
	 * @since 3.10.0 Available since 3.10.0.
	 *
	 * @param bool $enabled True to enable the search.
	 *
	 * @return void
	 */
	public function set_search( bool $enabled ): void {
		$this->search_enabled = $enabled;
	}

	/**
	 * Return whether the search in the settings is enabled.
	 *
	 * @since 3.10.0 Available since 3.10.0.
	 *
	 * @return bool
	 */
	public function is_search_enabled(): bool {
		$enabled  = $this->search_enabled;
		$instance = $this;
		/**
		 * Filter whether the search in the settings is enabled.
		 *
		 * @since 3.10.0 Available since 3.10.0.
		 * @param bool     $enabled  True if the search is enabled.
		 * @param Settings $instance The settings object.
		 */
		return (bool) apply_filters( $this->get_slug() . '_settings_search_enabled', $enabled, $instance );
	}

	/**
	 * Enable or disable the search for settings in the command palette of WordPress (disabled by default).
	 *
	 * Requires the enabled search (see set_search()). Plugins with an own command palette could use
	 * Search::get_results() instead.
	 *
	 * @since 3.10.0 Available since 3.10.0.
	 *
	 * @param bool $enabled True to enable the search in the command palette.
	 *
	 * @return void
	 */
	public function set_search_in_command_palette( bool $enabled ): void {
		$this->search_in_command_palette = $enabled;
	}

	/**
	 * Return whether the settings could be found via the command palette of WordPress.
	 *
	 * @since 3.10.0 Available since 3.10.0.
	 *
	 * @return bool
	 */
	public function is_search_in_command_palette_enabled(): bool {
		return $this->search_in_command_palette && $this->is_search_enabled();
	}

	/**
	 * Show the navigation of settings.
	 *
	 * @return void
	 */
	public function display(): void {
		$this->get_views()->display();
	}

	/**
	 * Return the Methods object.
	 *
	 * @return Methods
	 */
	public function get_methods(): Methods {
		return $this->methods;
	}

	/**
	 * Return the capability to show and change settings.
	 *
	 * @return string
	 */
	public function get_capability(): string {
		// network settings require the capability for network settings, if no other capability is set.
		if ( 'manage_options' === $this->capability && $this->is_network() ) {
			return 'manage_network_options';
		}

		return $this->capability;
	}

	/**
	 * Set the capability to show and change settings.
	 *
	 * @param string $capability The capability.
	 *
	 * @return void
	 */
	public function set_capability( string $capability ): void {
		$this->capability = $capability;
	}

	/**
	 * Return the default tab.
	 *
	 * @return ?Tab
	 */
	public function get_default_tab(): ?Tab {
		return $this->default_tab;
	}

	/**
	 * Set the default tab.
	 *
	 * @param Tab $tab The tab for set as default tab.
	 *
	 * @return void
	 */
	public function set_default_tab( Tab $tab ): void {
		$this->default_tab = $tab;
	}

	/**
	 * Register the fields with its sections, visible in the backend.
	 *
	 * @return void
	 */
	public function register_fields(): void {
		// get the pages.
		$pages = $this->get_pages();

		// loop through the pages and register their settings from their tabs.
		$page_count = count( $pages );
		for ( $p = 0;$p < $page_count; $p++ ) {
			// get the page array entry.
			$page = $pages[ $p ];

			// get the tabs.
			$tabs = $page->get_tabs();

			// loop through the tabs and register their sections and settings.
			// Only tabs which are shown or saved in this request are registered, see get_tabs_for_complete_registration().
			foreach ( $tabs as $tab ) {
				foreach ( $tab->get_tabs() as $sub_tab ) {
					// bail if this sub-tab is not used in this request.
					if ( ! $this->is_tab_registered_completely( $sub_tab ) ) {
						continue;
					}

					$this->register_tab( $sub_tab );
				}

				// bail if this tab is not used in this request.
				if ( ! $this->is_tab_registered_completely( $tab ) ) {
					continue;
				}

				$this->register_tab( $tab );
			}
		}
	}

	/**
	 * Register tab with its sub-tabs, sections and fields.
	 *
	 * @param Tab $tab The tab to use.
	 *
	 * @return void
	 */
	private function register_tab( Tab $tab ): void {
		// get the sections of this tab.
		$sections = $tab->get_sections();

		if ( function_exists( 'add_settings_section' ) ) {
			// loop through the sections of this tab.
			foreach ( $sections as $section ) {
				// do not show hidden sections.
				if ( $section->is_hidden() ) {
					continue;
				}

				// wrap the section for the search, so it could be hidden if none of its settings matches.
				$args = array();
				if ( $this->is_search_enabled() ) {
					$args = array(
						'before_section' => '<div class="esfw-search-section">',
						'after_section'  => '</div>',
					);
				}

				// add the section.
				add_settings_section(
					$section->get_name(),
					$section->get_title(),
					array( $section, 'render' ),
					$tab->get_name(),
					$args
				);
			}
		}

		// get the settings for this tab.
		$settings = $this->get_settings_for_tab( $tab );

		// loop through the settings.
		$settings_count = count( $settings );
		for ( $set = 0; $set < $settings_count; $set++ ) {
			// get the settings array entry.
			$setting = $settings[ $set ];

			// get the field object.
			$field = $setting->get_field();

			if ( $field instanceof Field_Base && function_exists( 'add_settings_field' ) && $setting->get_section() instanceof Section ) {
				// add the field for this setting.
				add_settings_field(
					$setting->get_name(),
					$field->get_title(),
					$field->get_callback(),
					$tab->get_name(),
					$setting->get_section()->get_name(),
					array(
						'setting'   => $setting,
						'class'     => sanitize_title( $setting->get_name() ),
						'label_for' => $setting->get_name(),
					)
				);
			}
		}
	}

	/**
	 * Return menu icon.
	 *
	 * @return string
	 */
	public function get_menu_icon(): string {
		$menu_icon = $this->menu_icon;

		$instance = $this;
		/**
		 * Filter the menu slug of settings object.
		 *
		 * @since 2.0.0 Available since 2.0.0.
		 * @param string $menu_icon The menu icon.
		 * @param Settings $instance The settings-object.
		 */
		return apply_filters( $this->get_slug() . '_settings_menu_icon', $menu_icon, $instance );
	}

	/**
	 * Set menu icon.
	 *
	 * @param string $menu_icon The menu icon. URL-path to file or "dashicon"-slug.
	 *
	 * @return void
	 * @noinspection PhpUnused
	 */
	public function set_menu_icon( string $menu_icon ): void {
		$this->menu_icon = $menu_icon;
	}

	/**
	 * Return menu parent slug.
	 *
	 * @return string
	 */
	public function get_menu_parent_slug(): string {
		$parent_menu_slug = $this->menu_parent_slug;

		// network settings are shown below "Settings" in the network admin, if no other parent is set.
		if ( 'options-general.php' === $parent_menu_slug && $this->is_network() ) {
			$parent_menu_slug = 'settings.php';
		}

		$instance = $this;
		/**
		 * Filter the menu slug of settings object.
		 *
		 * @since 2.0.0 Available since 2.0.0.
		 * @param string $parent_menu_slug The parent menu slug.
		 * @param Settings $instance The settings-object.
		 */
		return apply_filters( $this->get_slug() . '_settings_parent_menu_slug', $parent_menu_slug, $instance );
	}

	/**
	 * Set the menu parent slug.
	 *
	 * @param string $menu_parent_slug The parent menu slug.
	 *
	 * @return void
	 */
	public function set_menu_parent_slug( string $menu_parent_slug ): void {
		$this->menu_parent_slug = $menu_parent_slug;
	}

	/**
	 * Return the callback for the settings menu.
	 *
	 * @return callable
	 */
	private function get_callback(): callable {
		// if callback is empty use our default callback.
		if ( null === $this->callback ) {
			return array( $this, 'display' );
		}

		// return the configured callback.
		return $this->callback;
	}

	/**
	 * Set the callback for the settings menu.
	 *
	 * @param callable $callback The callback.
	 *
	 * @return void
	 */
	public function set_callback( callable $callback ): void {
		$this->callback = $callback;
	}

	/**
	 * Return the setting object for given setting by name.
	 *
	 * @param string $option The settings internal name.
	 *
	 * @return false|Setting
	 */
	public function get_setting( string $option ): false|Setting {
		return ! empty( $this->settings_by_name[ $option ] ) ? $this->settings_by_name[ $option ] : false;
	}

	/**
	 * Return the actual settings.
	 *
	 * @return array<int,Setting>
	 */
	public function get_settings(): array {
		return $this->settings;
	}

	/**
	 * Run this during activation of the plugin.
	 *
	 * @return void
	 */
	public function activation(): void {
		// get the default method.
		$method = $this->get_methods()->get_method();

		// bail if method could not be loaded.
		if ( ! $method instanceof Method_Base ) {
			return;
		}

		// delete the settings saved by this method.
		$method->activation();
	}

	/**
	 * Delete all settings.
	 *
	 * @return void
	 */
	public function delete_settings(): void {
		// get the default method.
		$method = $this->get_methods()->get_method();

		// bail if method could not be loaded.
		if ( ! $method instanceof Method_Base ) {
			return;
		}

		// delete the settings saved by this method.
		$method->delete_settings();

		// delete the plugin version marker.
		if ( $this->is_network() ) {
			delete_site_option( $this->version_option_name );
		} else {
			delete_option( $this->version_option_name );
		}

		// delete user settings.
		$this->delete_section_collapse_usermeta();
	}

	/**
	 * Add a single setting.
	 *
	 * @param string|Setting $setting The settings object or its internal name.
	 *
	 * @return Setting Return the resulting Settings object.
	 */
	public function add_setting( string|Setting $setting ): Setting {
		// set the setting object.
		$setting_obj = $setting;

		// if value is a string, create the tab object first.
		if ( ! $setting_obj instanceof Setting ) {
			$setting_obj = new Setting( $this );
			$setting_obj->set_name( is_string( $setting ) ? $setting : '' );
		}

		// check for a duplicate name across all already added settings.
		$name = $setting_obj->get_name();
		if ( '' !== $name && $this->has_setting_with_name( $name ) ) {
			$message = sprintf(
				'A setting with the name "%s" has already been added. Setting names must be unique across settings object',
				$name
			);

			// log this error.
			$this->add_error(
				'double_setting_name',
				$message
			);

			// return the setting object.
			return $setting_obj;
		}

		// add the setting to the list of settings of this tab.
		$this->settings[] = $setting_obj;
		if ( '' !== $name ) {
			$this->settings_by_name[ $name ] = $setting_obj;
		}

		// remove the example, if a real setting is added after init().
		if ( 'easy_settings_for_wordpress_example_setting' !== $name ) {
			$this->remove_example();
		}

		// If this setting is added AFTER the init() loop (e.g., by
		// an add-on that submits its own settings via a later hook), we wire
		// it ourselves immediately—instead of waiting for another global sweep, which
		// might not even run in this request anymore due to the WP_Hook iteration.
		if ( $this->initialized ) {
			$method = $this->get_methods()->get_method();
			if ( $method instanceof Method_Base ) {
				$method->register_setting_value_filters( $setting_obj );
			}
		}

		// return the settings object.
		return $setting_obj;
	}

	/**
	 * Check whether a setting with the given name has already been added.
	 *
	 * @param string $name The setting name to check.
	 *
	 * @return bool
	 */
	private function has_setting_with_name( string $name ): bool {
		return isset( $this->settings_by_name[ $name ] );
	}

	/**
	 * Return settings for given tab.
	 *
	 * @param Tab $tab The tab as object.
	 *
	 * @return array<int,Setting>
	 */
	private function get_settings_for_tab( Tab $tab ): array {
		// list of settings for this tab.
		$tab_settings = array();

		// loop through the settings.
		foreach ( $this->get_settings() as $setting ) {
			// get the section.
			$section = $setting->get_section();

			// bail if section could not be loaded.
			if ( ! $section instanceof Section ) {
				continue;
			}

			// get the tab.
			$settings_tab = $section->get_tab();

			// bail if tab could not be loaded.
			if ( ! $settings_tab instanceof Tab ) {
				continue;
			}

			// bail if setting is not assigned to this tab.
			if ( $settings_tab->get_name() !== $tab->get_name() ) {
				continue;
			}

			// add this setting to the list.
			$tab_settings[] = $setting;
		}

		// return resulting list.
		return $tab_settings;
	}

	/**
	 * Return the tabs whose settings are registered completely in the actual backend request.
	 *
	 * Completely means for the Settings API (register_setting() and add_settings_field()) with their REST schema.
	 * The settings of all other tabs get only their callbacks for reading and saving, see
	 * Method_Base::register_callbacks(). Most backend pages neither show nor save the settings, so this saves
	 * a lot of memory and time on websites with many settings.
	 *
	 * - Settings page of this object: the active tab and its active sub-tab.
	 * - Saving a settings form via options.php: the tab of this form.
	 * - Permalink page: the tabs of the page "permalink".
	 * - AJAX, admin-post.php and actions via admin.php: all tabs, as their handlers could save settings.
	 * - Every other backend page: no tab.
	 *
	 * @return array<int,Tab>|null List of tabs or null for all tabs.
	 */
	public function get_tabs_for_complete_registration(): ?array {
		// return the already determined tabs.
		if ( $this->complete_registration_tabs_resolved ) {
			return $this->complete_registration_tabs;
		}

		// determine the tabs.
		$tabs = $this->resolve_tabs_for_complete_registration();

		$instance = $this;
		/**
		 * Filter the tabs whose settings are registered completely in the actual backend request.
		 *
		 * Return null to register all settings completely (as before 3.11.0).
		 *
		 * @since 3.11.0 Available since 3.11.0.
		 * @param array<int,Tab>|null $tabs     List of tabs or null for all tabs.
		 * @param Settings            $instance The settings-object.
		 */
		$tabs = apply_filters( $this->get_slug() . '_settings_tabs_for_complete_registration', $tabs, $instance );

		// save the result for this request.
		$this->complete_registration_tabs          = is_array( $tabs ) ? array_values( $tabs ) : null;
		$this->complete_registration_tabs_resolved = true;

		// return the tabs.
		return $this->complete_registration_tabs;
	}

	/**
	 * Return whether the settings of the given tab are registered completely in the actual backend request.
	 *
	 * @param Tab $tab The tab to check.
	 *
	 * @return bool
	 */
	public function is_tab_registered_completely( Tab $tab ): bool {
		// get the tabs.
		$tabs = $this->get_tabs_for_complete_registration();

		// null means: all tabs.
		if ( null === $tabs ) {
			return true;
		}

		// return whether the tab is in the list.
		return in_array( $tab, $tabs, true );
	}

	/**
	 * Determine the tabs whose settings are registered completely in the actual backend request.
	 *
	 * @return array<int,Tab>|null List of tabs or null for all tabs.
	 */
	private function resolve_tabs_for_complete_registration(): ?array {
		// register all settings outside the backend (e.g. WP CLI) and during AJAX requests.
		if ( ! is_admin() || wp_doing_ajax() ) {
			return null;
		}

		// get the called file in backend.
		$pagenow = isset( $GLOBALS['pagenow'] ) && is_string( $GLOBALS['pagenow'] ) ? $GLOBALS['pagenow'] : '';

		// get the requested page.
		$page_name = $this->get_request_value( 'page' );

		// register all settings for actions via admin-post.php or admin.php, as their handlers could save settings.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only a check, the handler verifies the nonce.
		if ( 'admin-post.php' === $pagenow || ( 'admin.php' === $pagenow && '' === $page_name && isset( $_REQUEST['action'] ) ) ) {
			return null;
		}

		// saving a settings form: register the tab of this form (network settings are saved via edit.php of the network admin).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only a check, the handler verifies the nonce.
		if ( 'options.php' === $pagenow || ( 'edit.php' === $pagenow && $this->is_network() && $this->get_network_edit_action() === $this->get_request_value( 'action' ) ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- only a check, options.php verifies the nonce.
			$option_page = isset( $_POST['option_page'] ) ? sanitize_text_field( wp_unslash( $_POST['option_page'] ) ) : '';
			return $this->get_tabs_by_name( $option_page );
		}

		// the permalink page of WordPress: register the tabs of our page "permalink".
		if ( 'options-permalink.php' === $pagenow ) {
			foreach ( $this->get_pages() as $page_obj ) {
				if ( 'permalink' === $page_obj->get_name() ) {
					return $this->get_all_tabs_of_page( $page_obj );
				}
			}
			return array();
		}

		// bail if no page is requested: this is a backend page which does not use our settings.
		if ( '' === $page_name ) {
			return array();
		}

		// our settings page: register the active tab and its active sub-tab.
		foreach ( $this->get_pages() as $page_obj ) {
			if ( $page_obj->get_name() === $page_name ) {
				return $this->get_active_tabs_of_page( $page_obj );
			}
		}

		// a tab shown as own menu item: register this tab with its sub-tabs.
		$result = array();
		foreach ( $this->get_tabs_by_name( $page_name ) as $tab ) {
			$result[] = $tab;
			foreach ( $tab->get_tabs() as $sub_tab ) {
				$result[] = $sub_tab;
			}
		}
		return $result;
	}

	/**
	 * Return the tabs and sub-tabs of all pages with the given name.
	 *
	 * @param string $tab_name The name of the tab.
	 *
	 * @return array<int,Tab>
	 */
	private function get_tabs_by_name( string $tab_name ): array {
		// bail if no name is given.
		if ( '' === $tab_name ) {
			return array();
		}

		// collect the tabs.
		$result = array();
		foreach ( $this->get_pages() as $page_obj ) {
			foreach ( $this->get_all_tabs_of_page( $page_obj ) as $tab ) {
				if ( $tab->get_name() === $tab_name ) {
					$result[] = $tab;
				}
			}
		}

		// return the resulting list.
		return $result;
	}

	/**
	 * Return all tabs with their sub-tabs of the given page.
	 *
	 * @param Page $page_obj The page.
	 *
	 * @return array<int,Tab>
	 */
	private function get_all_tabs_of_page( Page $page_obj ): array {
		$result = array();
		foreach ( $page_obj->get_tabs() as $tab ) {
			$result[] = $tab;
			foreach ( $tab->get_tabs() as $sub_tab ) {
				$result[] = $sub_tab;
			}
		}
		return $result;
	}

	/**
	 * Return the active tab and its active sub-tab of the given page in the actual request.
	 *
	 * Uses the same rules as the navigation of the classic view (see Views\Classic\Styles\Horizontal_Tabs::show_nav()).
	 * If the active tab or sub-tab could not be determined, all tabs or sub-tabs are returned, so nothing is missing.
	 *
	 * @param Page $page_obj The page.
	 *
	 * @return array<int,Tab>
	 */
	private function get_active_tabs_of_page( Page $page_obj ): array {
		// get the tabs of this page.
		$tabs = $page_obj->get_tabs();

		// get the requested tab (null if none is requested).
		$tab_name = filter_input( INPUT_GET, 'tab', FILTER_SANITIZE_FULL_SPECIAL_CHARS );

		// determine the active main tab.
		$main_tab = null;
		if ( ! $this->is_tab_navigation_visible( $tabs ) ) {
			// without navigation the single visible tab is the active tab.
			$visible_tabs = $this->get_visible_tabs( $tabs );
			$main_tab     = $visible_tabs[0] ?? null;
		} else {
			foreach ( $tabs as $tab ) {
				// tabs shown as menu item are not part of this page.
				if ( $tab->is_show_in_menu() ) {
					continue;
				}

				// the requested tab or, if none is requested, the default tab.
				if ( ( is_string( $tab_name ) && $tab->get_name() === $tab_name ) || ( is_null( $tab_name ) && $tab === $page_obj->get_default_tab() ) ) {
					$main_tab = $tab;
					break;
				}
			}
		}

		// use all tabs of this page if the active tab could not be determined.
		if ( ! $main_tab instanceof Tab ) {
			return $this->get_all_tabs_of_page( $page_obj );
		}

		// get the sub-tabs of the active tab.
		$sub_tabs = $main_tab->get_tabs();

		// bail if it has no sub-tabs.
		if ( empty( $sub_tabs ) ) {
			return array( $main_tab );
		}

		// get the requested sub-tab (null if none is requested).
		$sub_tab_name = filter_input( INPUT_GET, 'subtab', FILTER_SANITIZE_FULL_SPECIAL_CHARS );

		// search the active sub-tab: the requested one or, if none is requested, the default sub-tab.
		foreach ( $sub_tabs as $sub_tab ) {
			if ( ( is_string( $sub_tab_name ) && $sub_tab->get_name() === $sub_tab_name ) || ( is_null( $sub_tab_name ) && $sub_tab === $main_tab->get_default_tab() ) ) {
				return array( $main_tab, $sub_tab );
			}
		}

		// use all sub-tabs if the active sub-tab could not be determined.
		return array_merge( array( $main_tab ), array_values( $sub_tabs ) );
	}

	/**
	 * Return a value from the GET parameters of the actual request as string.
	 *
	 * @param string $name The name of the parameter.
	 *
	 * @return string
	 */
	private function get_request_value( string $name ): string {
		$value = filter_input( INPUT_GET, $name, FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		return is_string( $value ) ? $value : '';
	}

	/**
	 * Return whether settings are available.
	 *
	 * @internal Only used for internal tasks.
	 * @return bool
	 */
	public function has_settings(): bool {
		return ! empty( $this->get_settings() );
	}

	/**
	 * Return tab object by its name.
	 *
	 * @param string $tab_name The tab name.
	 *
	 * @return false|Tab
	 */
	public function get_tab( string $tab_name ): false|Tab {
		foreach ( $this->get_tabs() as $tab_obj ) {
			// bail if name does not match.
			if ( $tab_obj->get_name() !== $tab_name ) {
				continue;
			}

			return $tab_obj;
		}

		// return false if not object could be found.
		return false;
	}

	/**
	 * Return section object by its name.
	 *
	 * @param string $section_name The section name.
	 *
	 * @return false|Section
	 */
	public function get_section( string $section_name ): false|Section {
		foreach ( $this->get_pages() as $page_obj ) {
			foreach ( $page_obj->get_tabs() as $tab_obj ) {
				foreach ( $tab_obj->get_sections() as $section_obj ) {
					// bail if names does not match.
					if ( $section_obj->get_name() !== $section_name ) {
						continue;
					}

					return $section_obj;
				}
			}
		}

		// return false if not object could be found.
		return false;
	}

	/**
	 * Return the used URL for this composer package.
	 *
	 * @return string
	 */
	public function get_url(): string {
		return $this->url;
	}

	/**
	 * Set the URL used.
	 *
	 * @param string $url The used URL.
	 * @return void
	 */
	public function set_url( string $url ): void {
		$this->url = $url;
	}

	/**
	 * Show settings link in plugin list.
	 *
	 * @return bool
	 */
	public function is_show_settings_link_in_plugin_list(): bool {
		return $this->show_settings_link_in_plugin_list;
	}

	/**
	 * Show settings link in plugin list.
	 *
	 * @param bool $show True to show the link.
	 *
	 * @return void
	 */
	public function show_settings_link_in_plugin_list( bool $show ): void {
		$this->show_settings_link_in_plugin_list = $show;
	}

	/**
	 * Add a link to plugin-settings in plugin-list.
	 *
	 * @param array<int,string> $links List of links.
	 * @return array<int,string>
	 */
	public function add_setting_link( array $links ): array {
		// bail if link should not be displayed in plugin list.
		if ( ! $this->is_show_settings_link_in_plugin_list() ) {
			return $links;
		}

		// get the translations.
		$translations = $this->get_translations();

		// add a link.
		$links[] = '<a href="' . esc_url( $this->get_settings_link() ) . '">' . $translations['plugin_settings_title'] . '</a>';

		// return resulting list of links.
		return $links;
	}

	/**
	 * Get URL for settings page.
	 *
	 * @return string
	 */
	public function get_settings_link(): string {
		// get the parent slug.
		$parent_slug = $this->get_menu_parent_slug();

		// return the URL for the supported parents.
		if ( in_array( $parent_slug, array( 'options-general.php', 'themes.php', 'settings.php' ), true ) ) {
			return add_query_arg(
				array(
					'page' => $this->get_menu_slug(),
				),
				$this->get_admin_base_url() . $parent_slug
			);
		}

		// return empty string.
		return '#';
	}

	/**
	 * Return the menu position.
	 *
	 * @return int
	 */
	public function get_menu_position(): int {
		return $this->menu_position;
	}

	/**
	 * Set the menu position.
	 *
	 * @param int $menu_position The menu position.
	 *
	 * @return void
	 */
	public function set_menu_position( int $menu_position ): void {
		$this->menu_position = $menu_position;
	}

	/**
	 * Return the path to this composer package.
	 *
	 * It has a trailing flash.
	 *
	 * @return string
	 */
	public function get_path(): string {
		return trailingslashit( $this->path );
	}

	/**
	 * Set the path to use.
	 *
	 * @param string $path The path.
	 *
	 * @return void
	 */
	public function set_path( string $path ): void {
		$this->path = $path;
	}

	/**
	 * Sort an array by its given keys.
	 *
	 * @param array<int,mixed> $array_to_sort The array to sort.
	 *
	 * @return array<int,mixed>
	 */
	public function sort( array $array_to_sort ): array {
		// sort the array by its keys.
		ksort( $array_to_sort );

		// return resulting sorted array.
		return $array_to_sort;
	}

	/**
	 * Add a page to the settings.
	 *
	 * @param string|Page $page The page.
	 *
	 * @return Page
	 */
	public function add_page( string|Page $page ): Page {
		// get the name of the requested page.
		$name = $page instanceof Page ? $page->get_name() : $page;

		// return the existing page, if a page with this name has already been added.
		if ( '' !== $name ) {
			foreach ( $this->pages as $existing_page ) {
				// bail if the name does not match.
				if ( $existing_page->get_name() !== $name ) {
					continue;
				}

				// log an error only if a different page object with the same name should be added.
				if ( $page instanceof Page && $page !== $existing_page ) {
					$this->add_error( 'double_page_name', sprintf( 'A page with the name "%s" has already been added.', $name ), array( 'name' => $name ) );
				}

				// return the existing page.
				return $existing_page;
			}
		}

		// get the object.
		$page_obj = $page;

		// create the object, if it is a string.
		if ( ! $page_obj instanceof Page ) {
			$page_obj = new Page( $this );
			$page_obj->set_name( is_string( $page ) ? $page : '' );
		}

		// check for a duplicate name among this tab's sub-tabs.
		$name = $page_obj->get_name();
		if ( '' !== $name && $this->has_page_with_name( $name ) ) {
			$message = sprintf(
				'A page with the name "%s" has already been added.',
				$name
			);

			// log this error.
			$this->add_error( 'double_page_name', $message, array( 'name' => $name ) );

			// return the page object.
			return $page_obj;
		}

		// add to the list.
		$this->pages[] = $page_obj;

		// return the page object.
		return $page_obj;
	}

	/**
	 * Return the requested page object.
	 *
	 * @param string $page_name The page name.
	 *
	 * @return false|Page
	 */
	public function get_page( string $page_name ): false|Page {
		foreach ( $this->get_pages() as $page_obj ) {
			// bail if names does not match.
			if ( $page_obj->get_name() !== $page_name ) {
				continue;
			}

			return $page_obj;
		}

		// check if given name is a generic WordPress page.
		if ( 'permalink' === $page_name ) {
			// create the object for this page.
			$page_obj = new Page( $this );
			$page_obj->set_name( $page_name );

			// and return it.
			return $page_obj;
		}

		// if requested page name is the slug, create the page.
		if ( $page_name === $this->get_menu_slug() && ! $this->has_settings() ) {
			return $this->add_page( $page_name );
		}

		// return false if not object could be found.
		return false;
	}

	/**
	 * Return list of pages.
	 *
	 * @return array<int,Page>
	 */
	public function get_pages(): array {
		$pages = $this->pages;

		$instance = $this;
		/**
		 * Filter the list of setting tabs.
		 *
		 * @since 1.7.0 Available since 1.7.0.
		 *
		 * @param array<int,Page> $pages List of pages.
		 * @param Settings $instance The settings-object.
		 */
		return apply_filters( $this->get_slug() . '_settings_pages', $pages, $instance );
	}

	/**
	 * Set the given array as settings.
	 *
	 * @param array<int,Setting> $settings List of settings.
	 *
	 * @return void
	 */
	public function set_settings( array $settings ): void {
		$this->settings = $settings;

		$this->settings_by_name = array();
		foreach ( $settings as $setting ) {
			$name = $setting->get_name();
			if ( '' === $name ) {
				continue;
			}
			$this->settings_by_name[ $name ] = $setting;
		}
	}

	/**
	 * Return whether a specific settings page is called.
	 *
	 * @param string $settings_page The requested settings page.
	 *
	 * @return bool
	 */
	public static function is_settings_page( string $settings_page ): bool {
		$tab = filter_input( INPUT_GET, 'tab', FILTER_SANITIZE_FULL_SPECIAL_CHARS );

		// bail if no value is set.
		if ( is_null( $tab ) ) {
			return false;
		}

		// compare the values.
		return $tab === $settings_page;
	}

	/**
	 * Return the list of translations.
	 *
	 * @return array<string,string>
	 */
	public function get_translations(): array {
		// set the translations.
		$translations = array(
			'title_settings_import_file_missing' => 'A required file is missing',
			'text_settings_import_file_missing'  => 'Please choose a JSON-file with settings to import.',
			'lbl_ok'                             => 'OK',
			'lbl_cancel'                         => 'Cancel',
			'import_title'                       => 'Import',
			'dialog_import_error_title'          => 'Error during import',
			'dialog_import_error_text'           => 'The file could not be imported!',
			'dialog_import_error_no_file'        => 'No file was uploaded.',
			'dialog_import_error_no_size'        => 'The uploaded file is no size.',
			'dialog_import_error_no_json'        => 'The uploaded file is not a valid JSON-file.',
			'dialog_import_error_no_json_ext'    => 'The uploaded file does not have the file extension <i>.json</i>.',
			'dialog_import_error_not_saved'      => 'The uploaded file could not be saved. Contact your hoster about this problem.',
			'dialog_import_error_not_our_json'   => 'The uploaded file is not a valid JSON-file with settings for this plugin.',
			'dialog_import_success_title'        => 'Settings have been imported',
			'dialog_import_success_text'         => 'Import has been run successfully.',
			'dialog_import_success_text_2'       => 'The new settings are now active. Click on the button below to reload the page and see the settings.',
			'dialog_export_text'                 => 'Click on the button below to export the actual settings.',
			'dialog_export_text_2'               => 'You can import this JSON-file in other projects using this WordPress plugin or theme.',
			'table_options'                      => 'Options',
			'table_entry'                        => 'Entry',
			'table_no_entries'                   => 'No entries found.',
			'plugin_settings_title'              => 'Settings',
			'file_add_file'                      => 'Add file',
			'file_choose_file'                   => 'Choose file',
			'file_choose_image'                  => 'Upload or choose image',
			'drag_n_drop'                        => 'Hold to drag & drop',
			'settings_saved'                     => 'Settings saved.',
			'settings_saved_redirect'            => 'Settings saved. You will be redirected.',
			'settings_saved_reload'              => 'Settings saved. Page will reload.',
			'settings_save_error'                => 'Settings could not be saved.',
			'settings_save_error_details'        => 'Details:',
			'save_title'                         => 'Save',
			'dataview_config_failure'            => 'DataView configuration error:',
			'dataview_config_error'              => 'DataView configuration error: JSON encoding failed.',
			'password_stored_hint'               => 'A value is stored. Leave the field empty to keep it.',
			'password_delete_option'             => 'Delete stored value',
			'password_delete_on_save'            => 'The stored value will be deleted when saving.',
			'password_show'                      => 'Show value',
			'password_hide'                      => 'Hide value',
			'color_choose'                       => 'Choose color',
			'range_minimum'                      => 'Minimum',
			'range_maximum'                      => 'Maximum',
			'file_remove'                        => 'Remove file',
			'move_up'                            => 'Move up',
			'move_down'                          => 'Move down',
			'search_placeholder'                 => 'Search settings',
			'search_label'                       => 'Search settings',
			'search_no_results'                  => 'No setting found.',
			'search_no_results_tab'              => 'No matches in this tab.',
			/* translators: %1$d will be replaced by a number. */
			'search_other_results'               => 'Matches in other tabs (%1$d)',
			/* translators: %1$d will be replaced by a number. */
			'search_results'                     => 'Search results (%1$d)',
			/* translators: %1$s will be replaced by the title of a setting. */
			'search_depends'                     => 'Only visible if "%1$s" is set accordingly.',
			/* translators: %1$s will be replaced by the title of a setting. */
			'search_depends_enabled'             => 'Only visible if "%1$s" is enabled.',
			/* translators: %1$s will be replaced by the title of a setting. */
			'search_go_to'                       => 'Go to "%1$s"',
			'search_open_tab'                    => 'Open tab',
			/* translators: %1$s will be replaced by the title of a setting. */
			'search_command_label'               => 'Settings: %1$s',
		);

		// return combined list of translations.
		return array_merge( $translations, $this->translations );
	}

	/**
	 * Set the list of custom translations.
	 *
	 * @param array<string,string> $translations The translations.
	 *
	 * @return void
	 */
	public function set_translations( array $translations ): void {
		$this->translations = $translations;
	}

	/**
	 * Add the dialog script.
	 *
	 * @return void
	 */
	public function add_dialog(): void {
		// get the path to the easy dialog for WordPress package.
		$path = __DIR__ . '/../../easy-dialog-for-wordpress/';

		// bail if path does not exist.
		if ( ! file_exists( $path ) ) {
			return;
		}

		// get the URL.
		$url = trailingslashit( $this->get_url() ) . '../../../vendor/threadi/easy-dialog-for-wordpress/';

		// get assets path.
		$script_asset_path = $path . 'build/index.asset.php';

		// bail if assets does not exist.
		if ( ! file_exists( $script_asset_path ) ) {
			return;
		}

		// embed the dialog-components JS-script.
		$script_asset = require $script_asset_path;
		wp_enqueue_script(
			'easy-dialog-for-wordpress',
			$url . 'build/index.js',
			$script_asset['dependencies'],
			$script_asset['version'],
			true
		);

		// embed the dialog-components CSS-script.
		$admin_css      = $url . 'build/style-index.css';
		$admin_css_path = $path . 'build/style-index.css';
		wp_enqueue_style(
			'easy-dialog-for-wordpress',
			$admin_css,
			array( 'wp-components' ),
			Helper::get_file_version( $admin_css_path, $this )
		);
	}

	/**
	 * Return the import object.
	 *
	 * @return Import
	 * @noinspection PhpUnused
	 */
	public function get_import_obj(): Import {
		return $this->import_obj;
	}

	/**
	 * Return the export object.
	 *
	 * @return Export
	 */
	public function get_export_obj(): Export {
		return $this->export_obj;
	}

	/**
	 * Return whether styles and scripts of the settings handler should be enqueued.
	 *
	 * @param string $hook The used hook.
	 * @return bool
	 */
	public function enqueue_styles_and_scripts( string $hook ): bool {
		// get result.
		$result = ! empty( $this->get_menu_slug() ) && in_array( $hook, array( 'settings_page_' . $this->get_menu_slug(), 'settings_page_' . $this->get_menu_slug() . '-network' ), true );

		/**
		 * Filter whether styles and script of the settings handler should be enqueued.
		 *
		 * @since 2.0.0 Available since 2.0.0.
		 * @param bool $result The result.
		 * @param string $hook The hook to use.
		 */
		return apply_filters( $this->get_slug() . '_enqueue_styles_and_scripts', $result, $hook );
	}

	/**
	 * Return the plugin path.
	 *
	 * @internal Only used for internal tasks.
	 * @return string
	 */
	public function get_plugin_path(): string {
		return $this->plugin_path;
	}

	/**
	 * Return the used settings for debug purposes.
	 *
	 * @return array<string,mixed>
	 */
	public function debug(): array {
		// get the method.
		$method      = $this->get_methods()->get_method();
		$method_name = '';
		if ( $method instanceof Method_Base ) {
			$method_name = $method->get_name();
		}

		// get the view.
		$view      = $this->views->get_view();
		$view_name = '';
		if ( $view instanceof View_Base ) {
			$view_name = $view->get_name();
		}

		// return the settings.
		return array(
			'plugin_path' => $this->get_plugin_path(),
			'method'      => $method_name,
			'view'        => $view_name,
			'settings'    => $this->get_settings(),
		);
	}

	/**
	 * Migrate the settings from one method to another.
	 *
	 * Hint:
	 * This method has to be called by the plugin, which uses this package for their settings
	 * and want to change the way settings will be saved on an appropriate place.
	 * E.g., during the plugin update.
	 *
	 * @param string $old_method_name The name of the previous method.
	 *
	 * @return void
	 * @noinspection PhpUnused
	 */
	public function migrate_method( string $old_method_name ): void {
		$this->get_methods()->migrate_method( $old_method_name );
	}

	/**
	 * Set the method to use.
	 *
	 * @param string $method_name The method name.
	 *
	 * @return void
	 */
	public function set_method( string $method_name ): void {
		$this->get_methods()->set_method( $method_name );
	}

	/**
	 * Set the view to use.
	 *
	 * @param string $view_name The method name.
	 *
	 * @return void
	 */
	public function set_view( string $view_name ): void {
		$this->views->set_view( $view_name );
	}

	/**
	 * Return the configured auto-save mode.
	 *
	 * @return string
	 */
	public function get_auto_save(): string {
		return $this->auto_save;
	}

	/**
	 * Set the auto-save mode.
	 *
	 * @param string $auto_save One of 'off', 'change', 'tab_change'.
	 *
	 * @return void
	 */
	public function set_auto_save( string $auto_save ): void {
		if ( ! in_array( $auto_save, array( 'off', 'change', 'tab_change' ), true ) ) {
			// prepare the message.
			$message = sprintf(
				'Invalid auto-save mode "%s" given. Use "off", "change" or "tab_change".',
				$auto_save
			);

			// log this as error.
			$this->add_error(
				'auto_save_unknown',
				$message
			);

			// do nothing more.
			return;
		}
		$this->auto_save = $auto_save;
	}

	/**
	 * Add an error to the list.
	 *
	 * @param string              $code The error code.
	 * @param string              $message The error message.
	 * @param array<string,mixed> $data The error data.
	 *
	 * @return void
	 */
	public function add_error( string $code, string $message, array $data = array() ): void {
		// create a new error object, if not already set.
		if ( null === $this->errors ) {
			$this->errors = new WP_Error();
		}

		// add the error to the list.
		$this->errors->add(
			$code,
			$message,
			$data
		);

		/**
		 * Run tasks if an error is added to the list.
		 *
		 * @since 2.0.0 Available since 2.0.0.
		 *
		 * @param string $code The error code.
		 * @param string $message The message.
		 * @param array $data Data for the error.
		 */
		do_action( $this->get_slug() . '_error', $code, $message, $data );
	}

	/**
	 * Return errors.
	 *
	 * @return WP_Error|null
	 */
	public function get_errors(): ?WP_Error {
		return $this->errors;
	}

	/**
	 * Return whether errors have been occurred.
	 *
	 * @return bool
	 */
	public function has_errors(): bool {
		return $this->errors instanceof WP_Error
				&& $this->errors->has_errors();
	}

	/**
	 * Reset the list of errors.
	 *
	 * @return void
	 * @noinspection PhpUnused
	 * @noinspection PhpUnused
	 */
	public function clear_errors(): void {
		$this->errors = null;
	}

	/**
	 * Check whether a page with the given name has already been added.
	 *
	 * @param string $name The page name to check.
	 *
	 * @return bool
	 */
	public function has_page_with_name( string $name ): bool {
		foreach ( $this->pages as $existing_page ) {
			if ( $existing_page->get_name() === $name ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Check whether a sub-tab with the given name has already been added.
	 *
	 * @param string $name The tab name to check.
	 *
	 * @return bool
	 */
	public function has_sub_tab_with_name( string $name ): bool {
		foreach ( $this->tabs as $existing_tab ) {
			if ( $existing_tab->get_name() === $name ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Serialize this settings object back into a configuration array.
	 *
	 * @return array<string,mixed>
	 */
	public function to_config(): array {
		return Serializer::to_config( $this );
	}

	/**
	 * Check whether the plugin was updated.
	 *
	 * @return void
	 */
	public function maybe_update(): void {
		// bail if no settings are set.
		if ( ! $this->has_settings() ) {
			return;
		}

		// bail if no plugin version is configured.
		if ( '' === $this->plugin_version ) {
			return;
		}

		// get the version stored in the database.
		// network settings save their version marker for the whole network.
		$db_version = (string) ( $this->is_network() ? get_site_option( $this->version_option_name, '0.0.0' ) : get_option( $this->version_option_name, '0.0.0' ) );

		// bail if the database already contains the current version.
		if ( version_compare( $this->plugin_version, $db_version, '<=' ) ) {
			return;
		}

		// get the active method.
		$method = $this->get_methods()->get_method();

		// bail if method could not be read.
		if ( ! $method instanceof Method_Base ) {
			return;
		}

		// load required API helper.
		Method_Base::ensure_settings_api_helpers();

		// run the settings update.
		$method->update_settings();

		// store the new version.
		if ( $this->is_network() ) {
			update_site_option( $this->version_option_name, $this->plugin_version );
			return;
		}
		update_option(
			$this->version_option_name,
			$this->plugin_version
		);
	}

	/**
	 * Set the plugin version used for settings updates.
	 *
	 * @param string $version     Current active plugin version.
	 *
	 * @return void
	 */
	public function set_update_version( string $version ): void {
		$this->plugin_version = $version;
	}


	/**
	 * Return help in case of error on loading of setup.
	 *
	 * @return string
	 */
	public function get_error_help(): string {
		return $this->error_help;
	}

	/**
	 * Set the error help.
	 *
	 * @param string $error_help The text for the error help.
	 *
	 * @return void
	 */
	public function set_error_help( string $error_help ): void {
		$this->error_help = $error_help;
	}

	/**
	 * Set lock for form on save.
	 *
	 * @param bool $lock True to lock the form.
	 *
	 * @return void
	 */
	public function set_lock_form_on_save( bool $lock ): void {
		$this->lock_form_on_save = $lock;
	}

	/**
	 * Return whether we should lock the form on save.
	 *
	 * @return bool
	 */
	public function should_lock_form_on_save(): bool {
		return $this->lock_form_on_save;
	}

	/**
	 * Show the tab navigation even if there is only one tab.
	 *
	 * By default, the tab navigation is not shown if a page has only one tab (without sub-tabs):
	 * its settings are then shown without a tab.
	 *
	 * @param bool $show True to show the tab navigation also for a single tab.
	 *
	 * @return void
	 */
	public function set_show_single_tab( bool $show ): void {
		$this->show_single_tab = $show;
	}

	/**
	 * Return whether the tab navigation is shown even if there is only one tab.
	 *
	 * @return bool
	 */
	public function is_show_single_tab(): bool {
		return $this->show_single_tab;
	}

	/**
	 * Return whether the navigation for the given (top-level) tabs should be shown.
	 *
	 * It is not shown if only one tab would be visible, this tab has no sub-tabs and the
	 * navigation is not forced via set_show_single_tab( true ). Tabs shown as menu item and
	 * tabs with the class "hidden" are not visible in the navigation.
	 *
	 * @param array<int,Tab> $tabs The top-level tabs.
	 *
	 * @return bool
	 */
	public function is_tab_navigation_visible( array $tabs ): bool {
		// get the tabs which would be visible in the navigation.
		$visible_tabs = $this->get_visible_tabs( $tabs );

		// show the navigation if forced, for more than one tab or for a tab with sub-tabs.
		$show = $this->is_show_single_tab() || 1 !== count( $visible_tabs ) || $visible_tabs[0]->has_tabs();

		/**
		 * Filter whether the tab navigation is shown.
		 *
		 * @since 3.9.0 Available since 3.9.0.
		 * @param bool           $show Whether to show the tab navigation.
		 * @param array<int,Tab> $tabs The top-level tabs.
		 */
		return (bool) apply_filters( $this->get_slug() . '_settings_show_tab_navigation', $show, $tabs );
	}

	/**
	 * Return the tabs of the given list which would be visible in the navigation.
	 *
	 * @param array<int,Tab> $tabs The tabs.
	 *
	 * @return array<int,Tab>
	 */
	public function get_visible_tabs( array $tabs ): array {
		$visible_tabs = array();
		foreach ( $tabs as $tab ) {
			// tabs shown as menu item are not part of the navigation.
			if ( $tab->is_show_in_menu() ) {
				continue;
			}

			// tabs with the class "hidden" are not visible.
			if ( in_array( 'hidden', explode( ' ', $tab->get_tab_class() ), true ) ) {
				continue;
			}

			$visible_tabs[] = $tab;
		}

		return $visible_tabs;
	}

	/**
	 * Enable or disable persisting collapsible section state in user meta.
	 *
	 * When enabled, each user's open/closed state for collapsible sections is
	 * stored in usermeta and restored on the next page load. Disabled by default
	 * (opt-in for plugin developers).
	 *
	 * @param bool $persist True to persist section collapse state per user.
	 * @return void
	 */
	public function set_persist_section_collapse( bool $persist ): void {
		$this->persist_section_collapse = $persist;
	}

	/**
	 * Return whether section collapse state is persisted per user.
	 *
	 * @return bool
	 */
	public function should_persist_section_collapse(): bool {
		return $this->persist_section_collapse;
	}

	/**
	 * Meta key used to store section collapse state for the current settings object.
	 *
	 * @return string
	 */
	public function get_section_collapse_meta_key(): string {
		return $this->get_slug() . '_section_collapse';
	}

	/**
	 * Return the current user's saved section collapse map (section name => collapsed).
	 *
	 * @return array<string,bool>
	 */
	public function get_section_collapse_state(): array {
		// bail if user is not logged in or feature is not used.
		if ( ! $this->should_persist_section_collapse() || ! is_user_logged_in() ) {
			return array();
		}

		// get the user meta for collapsed sections.
		$state = get_user_meta( get_current_user_id(), $this->get_section_collapse_meta_key(), true );
		if ( ! is_array( $state ) ) {
			return array();
		}

		// normalize the list.
		$normalized = array();
		foreach ( $state as $section_name => $collapsed ) {
			if ( is_string( $section_name ) && '' !== $section_name ) {
				$normalized[ $section_name ] = (bool) $collapsed;
			}
		}

		// return the resulting list.
		return $normalized;
	}

	/**
	 * Persist whether a single section is collapsed for the current user.
	 *
	 * @param string $section_name The section internal name.
	 * @param bool   $collapsed    True if collapsed.
	 * @return void
	 */
	public function set_section_collapse_state( string $section_name, bool $collapsed ): void {
		if ( ! $this->should_persist_section_collapse() || ! is_user_logged_in() || '' === $section_name ) {
			return;
		}

		$state                  = $this->get_section_collapse_state();
		$state[ $section_name ] = $collapsed;
		update_user_meta( get_current_user_id(), $this->get_section_collapse_meta_key(), $state );
	}

	/**
	 * Effective collapsed flag for a section: user preference if set, else section default.
	 *
	 * @param Section $section The section.
	 * @return bool
	 */
	public function get_effective_section_collapsed( Section $section ): bool {
		// use the user setting, if persist is enabled.
		if ( $this->should_persist_section_collapse() ) {
			$state = $this->get_section_collapse_state();
			$name  = $section->get_name();
			if ( array_key_exists( $name, $state ) ) {
				return $state[ $name ];
			}
		}

		// return the setting for the given section.
		return $section->is_collapsed();
	}

	/**
	 * Delete section-collapse usermeta for all users (uninstall / delete_settings).
	 *
	 * @return void
	 */
	public function delete_section_collapse_usermeta(): void {
		delete_metadata( 'user', 0, $this->get_section_collapse_meta_key(), '', true );
	}

	/**
	 * Register meta fields we use.
	 *
	 * @return void
	 */
	private function register_meta_fields(): void {
		$settings_obj = $this;

		// register our user meta field for the collapse state of each section.
		register_meta(
			'user',
			$settings_obj->get_section_collapse_meta_key(),
			array(
				'type'          => 'object',
				'single'        => true,
				'default'       => array(),
				'show_in_rest'  => array(
					'schema' => array(
						'type'                 => 'object',
						'additionalProperties' => array(
							'type' => 'boolean',
						),
					),
				),
				'auth_callback' => static function () use ( $settings_obj ) {
					return current_user_can( $settings_obj->get_capability() );
				},
			)
		);
	}
}
