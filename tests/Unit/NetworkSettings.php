<?php
/**
 * Tests for network settings of a multisite (Settings::set_network()).
 *
 * Most tests require a multisite: run them with "WP_MULTISITE=1 composer test".
 *
 * @package easy-settings-for-wordpress
 */

namespace easySettingsForWordPress\Tests\Unit;

use easySettingsForWordPress\Fields\Checkbox;
use easySettingsForWordPress\Fields\Number;
use easySettingsForWordPress\Fields\Password;
use easySettingsForWordPress\Fields\Text;
use easySettingsForWordPress\Json\Parser;
use easySettingsForWordPress\Json\Serializer;
use easySettingsForWordPress\Methods\Network;
use easySettingsForWordPress\Settings;
use easySettingsForWordPress\Tests\easySettingsForWordPressTest;
use UnexpectedValueException;
use WP_REST_Request;
use WPDieException;

/**
 * Object to test network settings.
 */
class NetworkSettings extends easySettingsForWordPressTest {
	/**
	 * The slug of the test settings.
	 *
	 * @var string
	 */
	private const SLUG = 'esfw-network-test';

	/**
	 * The name of the tab used as "option_page".
	 *
	 * @var string
	 */
	private const TAB = 'esfw_network_tab';

	/**
	 * The settings object.
	 *
	 * @var Settings
	 */
	private Settings $settings_obj;

	/**
	 * Create the network settings with some fields.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();

		// use a fresh REST server for every test, so our route is registered on it.
		$GLOBALS['wp_rest_server'] = null;

		// start without messages of other tests.
		$GLOBALS['wp_settings_errors'] = array();

		$this->settings_obj = new Settings( self::$plugin_handle );
		$this->settings_obj->set_slug( self::SLUG );
		$this->settings_obj->set_network( true );
		$this->settings_obj->set_menu_slug( 'esfw-network-test-settings' );

		$page    = $this->settings_obj->add_page( 'esfw-network-test-settings' );
		$tab     = $page->add_tab( self::TAB, 10 );
		$section = $tab->add_section( 'esfw_network_section', 10 );

		// a text field.
		$setting = $this->settings_obj->add_setting( 'esfw_net_text' );
		$setting->set_section( $section );
		$setting->set_type( 'string' );
		$setting->set_default( 'default text' );
		$setting->set_field( new Text( $this->settings_obj ) );

		// a checkbox with an enabled default.
		$setting = $this->settings_obj->add_setting( 'esfw_net_checkbox' );
		$setting->set_section( $section );
		$setting->set_type( 'integer' );
		$setting->set_default( 1 );
		$setting->set_field( new Checkbox( $this->settings_obj ) );

		// a number.
		$setting = $this->settings_obj->add_setting( 'esfw_net_number' );
		$setting->set_section( $section );
		$setting->set_type( 'integer' );
		$setting->set_default( 5 );
		$setting->set_field( new Number( $this->settings_obj ) );

		// a password.
		$setting = $this->settings_obj->add_setting( 'esfw_net_password' );
		$setting->set_section( $section );
		$setting->set_type( 'string' );
		$setting->set_field( new Password( $this->settings_obj ) );

		// a boolean without field, enabled by default.
		$setting = $this->settings_obj->add_setting( 'esfw_net_bool' );
		$setting->set_section( $section );
		$setting->set_type( 'boolean' );
		$setting->set_default( true );

		$this->settings_obj->init();
	}

	/**
	 * Clean up.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		foreach ( array( 'esfw_net_text', 'esfw_net_checkbox', 'esfw_net_number', 'esfw_net_password', 'esfw_net_bool' ) as $name ) {
			delete_site_option( $name );
			delete_option( $name );
		}
		$_POST                     = array();
		$_REQUEST                  = array();
		$GLOBALS['wp_rest_server'] = null;
		parent::tear_down();
	}

	/**
	 * Skip the test without a multisite.
	 *
	 * @return void
	 */
	private function require_multisite(): void {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Requires a multisite (WP_MULTISITE=1).' );
		}
	}

	/**
	 * Return whether a row for the given option exists in the options table of the actual site.
	 *
	 * @param string $name The option name.
	 *
	 * @return bool
	 */
	private function has_site_row( string $name ): bool {
		global $wpdb;
		return null !== $wpdb->get_var( $wpdb->prepare( "SELECT option_id FROM {$wpdb->options} WHERE option_name = %s", $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Log in a super admin.
	 *
	 * @return int
	 */
	private function login_super_admin(): int {
		$user_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		grant_super_admin( $user_id );
		wp_set_current_user( $user_id );
		return $user_id;
	}

	/**
	 * Without a multisite the settings are handled as settings of the site.
	 *
	 * @return void
	 */
	public function test_without_multisite_settings_of_the_site_are_used(): void {
		if ( is_multisite() ) {
			$this->markTestSkipped( 'Only without a multisite.' );
		}

		$this->assertTrue( $this->settings_obj->is_network_set() );
		$this->assertFalse( $this->settings_obj->is_network() );
		$this->assertEquals( 'simple', $this->settings_obj->get_methods()->get_method()->get_name() );
		$this->assertEquals( 'manage_options', $this->settings_obj->get_capability() );
		$this->assertEquals( 'options-general.php', $this->settings_obj->get_menu_parent_slug() );
		$this->assertEquals( '/wp/v2/settings', $this->settings_obj->get_rest_settings_route() );
		$this->assertStringEndsWith( '/wp-admin/options.php', $this->settings_obj->get_form_action_url() );
	}

	/**
	 * The method "network" could not be chosen without network settings.
	 *
	 * @return void
	 */
	public function test_method_network_requires_network_settings(): void {
		$settings_obj = new Settings( self::$plugin_handle );
		$settings_obj->set_method( 'network' );
		$this->assertEquals( 'simple', $settings_obj->get_methods()->get_method()->get_name() );
	}

	/**
	 * Network settings use their method, capability, menu and URLs in the network admin.
	 *
	 * @return void
	 */
	public function test_defaults_of_network_settings(): void {
		$this->require_multisite();

		$this->assertTrue( $this->settings_obj->is_network() );
		$this->assertInstanceOf( Network::class, $this->settings_obj->get_methods()->get_method() );
		$this->assertEquals( 'manage_network_options', $this->settings_obj->get_capability() );
		$this->assertEquals( 'settings.php', $this->settings_obj->get_menu_parent_slug() );
		$this->assertEquals( '/' . self::SLUG . '/v1/network-settings', $this->settings_obj->get_rest_settings_route() );
		$this->assertEquals( network_admin_url( 'edit.php?action=esfw-network-test_network_settings' ), $this->settings_obj->get_form_action_url() );
		$this->assertEquals( network_admin_url( 'settings.php?page=esfw-network-test-settings' ), $this->settings_obj->get_settings_link() );
		$this->assertNotFalse( has_action( 'network_admin_menu', array( $this->settings_obj, 'add_menu' ) ) );
		$this->assertFalse( has_action( 'admin_menu', array( $this->settings_obj, 'add_menu' ) ) );
	}

	/**
	 * The menu is added below "Settings" in the network admin.
	 *
	 * @return void
	 */
	public function test_menu_in_network_admin(): void {
		$this->require_multisite();

		global $submenu;
		$this->login_super_admin();
		set_current_screen( 'dashboard-network' );

		$this->settings_obj->add_menu();

		$entries = wp_list_pluck( $submenu['settings.php'] ?? array(), 1, 2 );
		$this->assertArrayHasKey( 'esfw-network-test-settings', $entries );
		$this->assertEquals( 'manage_network_options', $entries['esfw-network-test-settings'] );
		$this->assertTrue( $this->settings_obj->enqueue_styles_and_scripts( 'settings_page_esfw-network-test-settings-network' ) );

		set_current_screen( 'front' );
	}

	/**
	 * An explicit capability and parent menu are kept.
	 *
	 * @return void
	 */
	public function test_explicit_capability_and_parent_are_kept(): void {
		$this->require_multisite();

		$this->settings_obj->set_capability( 'manage_sites' );
		$this->settings_obj->set_menu_parent_slug( 'admin.php' );
		$this->assertEquals( 'manage_sites', $this->settings_obj->get_capability() );
		$this->assertEquals( 'admin.php', $this->settings_obj->get_menu_parent_slug() );
	}

	/**
	 * Values are saved for the whole network and could be read via get_option() on every site.
	 *
	 * @return void
	 */
	public function test_get_and_update_option_use_site_options(): void {
		$this->require_multisite();

		// the default is returned if nothing is saved.
		$this->assertEquals( 'default text', get_option( 'esfw_net_text' ) );
		$this->assertEquals( 'explicit', get_option( 'esfw_net_text', 'explicit' ) );

		// save via update_option(): it is saved as site option, not in the options of the site.
		update_option( 'esfw_net_text', 'network value' );
		$this->assertEquals( 'network value', get_site_option( 'esfw_net_text' ) );
		$this->assertFalse( $this->has_site_row( 'esfw_net_text' ) );
		$this->assertEquals( 'network value', get_option( 'esfw_net_text' ) );

		// the value is the same on another site of the network.
		$blog_id = self::factory()->blog->create();
		switch_to_blog( $blog_id );
		$this->assertEquals( 'network value', get_option( 'esfw_net_text' ) );
		update_option( 'esfw_net_text', 'changed on another site' );
		restore_current_blog();

		$this->assertEquals( 'changed on another site', get_option( 'esfw_net_text' ) );
	}

	/**
	 * A saved "false" value is returned instead of the default of the setting.
	 *
	 * @return void
	 */
	public function test_false_value_is_not_replaced_by_default(): void {
		$this->require_multisite();

		$this->assertTrue( get_option( 'esfw_net_bool' ) );

		update_option( 'esfw_net_bool', false );
		$this->assertFalse( get_option( 'esfw_net_bool' ) );

		// also if an old entry exists in the options of the site.
		add_option( 'esfw_net_bool', '1' );
		$this->assertFalse( get_option( 'esfw_net_bool' ) );

		// a disabled checkbox (0) is kept, too.
		update_option( 'esfw_net_checkbox', 0 );
		$this->assertSame( 0, get_option( 'esfw_net_checkbox' ) );
	}

	/**
	 * The sanitize callback of the field and the read and save callbacks of the setting are used.
	 *
	 * @return void
	 */
	public function test_callbacks_are_used(): void {
		$this->require_multisite();

		// the field sanitizes the value.
		update_option( 'esfw_net_text', '<b>bold</b> text' );
		$this->assertEquals( 'bold text', get_site_option( 'esfw_net_text' ) );

		// save and read callback.
		$setting = $this->settings_obj->get_setting( 'esfw_net_text' );
		$setting->set_save_callback(
			static function ( $value ) {
				return 'saved:' . $value;
			}
		);
		$setting->set_read_callback(
			static function ( $value ) {
				return 'read:' . $value;
			}
		);
		update_option( 'esfw_net_text', 'abc' );
		$this->assertEquals( 'saved:abc', get_site_option( 'esfw_net_text' ) );
		$this->assertEquals( 'read:saved:abc', get_option( 'esfw_net_text' ) );
	}

	/**
	 * A setting added after init() is handled as network setting, too.
	 *
	 * @return void
	 */
	public function test_late_setting(): void {
		$this->require_multisite();

		$setting = $this->settings_obj->add_setting( 'esfw_net_late' );
		$setting->set_type( 'string' );
		$setting->set_field( new Text( $this->settings_obj ) );

		update_option( 'esfw_net_late', 'late' );
		$this->assertEquals( 'late', get_site_option( 'esfw_net_late' ) );
		$this->assertFalse( $this->has_site_row( 'esfw_net_late' ) );
		delete_site_option( 'esfw_net_late' );
	}

	/**
	 * Deleting the settings removes the site options.
	 *
	 * @return void
	 */
	public function test_delete_settings(): void {
		$this->require_multisite();

		update_option( 'esfw_net_text', 'value' );
		update_option( 'esfw_net_number', 7 );

		$this->settings_obj->get_setting( 'esfw_net_number' )->delete();
		$this->assertFalse( get_site_option( 'esfw_net_number' ) );

		$this->settings_obj->delete_settings();
		$this->assertFalse( get_site_option( 'esfw_net_text' ) );
	}

	/**
	 * The activation saves the defaults for the network.
	 *
	 * @return void
	 */
	public function test_activation_saves_defaults(): void {
		$this->require_multisite();

		$this->settings_obj->activation();
		$this->assertEquals( 'default text', get_site_option( 'esfw_net_text' ) );
		$this->assertEquals( 5, get_site_option( 'esfw_net_number' ) );
		$this->assertFalse( get_site_option( 'esfw_net_password' ) );
	}

	/**
	 * Settings of the site could be migrated to the network.
	 *
	 * @return void
	 */
	public function test_migrate_from_settings_of_the_site(): void {
		$this->require_multisite();

		// save values like the method "simple" did.
		global $wpdb;
		$wpdb->insert( $wpdb->options, array( 'option_name' => 'esfw_net_text', 'option_value' => 'from site', 'autoload' => 'off' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_cache_flush();

		$this->settings_obj->migrate_method( 'simple' );

		$this->assertEquals( 'from site', get_site_option( 'esfw_net_text' ) );
		$this->assertFalse( $this->has_site_row( 'esfw_net_text' ) );

		// settings without saved value keep their default.
		$this->assertFalse( get_site_option( 'esfw_net_number' ) );
		$this->assertEquals( 5, get_option( 'esfw_net_number' ) );
	}

	/**
	 * Only users with the capability for network settings could use the REST endpoint.
	 *
	 * @return void
	 */
	public function test_rest_endpoint_requires_capability(): void {
		$this->require_multisite();

		$route = $this->settings_obj->get_rest_settings_route();

		// a logged-out user.
		$response = rest_get_server()->dispatch( new WP_REST_Request( 'GET', $route ) );
		$this->assertEquals( 401, $response->get_status() );

		// an administrator of a site, but not of the network.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$response = rest_get_server()->dispatch( new WP_REST_Request( 'GET', $route ) );
		$this->assertEquals( 403, $response->get_status() );

		$request = new WP_REST_Request( 'POST', $route );
		$request->set_body_params( array( 'esfw_net_text' => 'hacked' ) );
		$response = rest_get_server()->dispatch( $request );
		$this->assertEquals( 403, $response->get_status() );
		$this->assertFalse( get_site_option( 'esfw_net_text' ) );
	}

	/**
	 * Network settings are not part of the settings endpoint of WordPress.
	 *
	 * @return void
	 */
	public function test_settings_are_not_in_settings_endpoint_of_the_site(): void {
		$this->require_multisite();

		$this->login_super_admin();
		$response = rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/wp/v2/settings' ) );
		$this->assertArrayNotHasKey( 'esfw_net_text', $response->get_data() );
	}

	/**
	 * The REST endpoint returns, validates and saves the values.
	 *
	 * @return void
	 */
	public function test_rest_endpoint_reads_and_saves(): void {
		$this->require_multisite();

		$this->login_super_admin();
		$route = $this->settings_obj->get_rest_settings_route();

		// the schema for the DataView contains our fields with the slug marker.
		$response = rest_get_server()->dispatch( new WP_REST_Request( 'OPTIONS', $route ) );
		$schema   = $response->get_data()['schema']['properties'];
		$this->assertTrue( $schema['esfw_net_text'][ self::SLUG ] );
		$this->assertFalse( $schema['esfw_net_bool'][ self::SLUG ] );

		// read the values, a stored password is hidden.
		update_option( 'esfw_net_password', 'secret' );
		$response = rest_get_server()->dispatch( new WP_REST_Request( 'GET', $route ) );
		$this->assertEquals( 200, $response->get_status() );
		$data = $response->get_data();
		$this->assertEquals( 'default text', $data['esfw_net_text'] );
		$this->assertEquals( 5, $data['esfw_net_number'] );
		$this->assertEquals( '', $data['esfw_net_password'] );

		// save values.
		$request = new WP_REST_Request( 'POST', $route );
		$request->set_body_params(
			array(
				'esfw_net_text'   => '<i>new</i> text',
				'esfw_net_number' => 9,
			)
		);
		$response = rest_get_server()->dispatch( $request );
		$this->assertEquals( 200, $response->get_status() );
		$this->assertEquals( 'new text', $response->get_data()['esfw_net_text'] );
		$this->assertEquals( 'new text', get_site_option( 'esfw_net_text' ) );
		$this->assertEquals( 9, get_site_option( 'esfw_net_number' ) );

		// an invalid value is rejected without saving anything.
		$request = new WP_REST_Request( 'POST', $route );
		$request->set_body_params(
			array(
				'esfw_net_text'   => 'not saved',
				'esfw_net_number' => 'abc',
			)
		);
		$response = rest_get_server()->dispatch( $request );
		$this->assertEquals( 400, $response->get_status() );
		$this->assertEquals( 'rest_invalid_param', $response->get_data()['code'] );
		$this->assertEquals( 'new text', get_site_option( 'esfw_net_text' ) );
	}

	/**
	 * Prepare a classic form request to edit.php of the network admin.
	 *
	 * @param array<string,mixed> $values The posted values.
	 *
	 * @return void
	 */
	private function prepare_form_request( array $values ): void {
		$nonce    = wp_create_nonce( self::TAB . '-options' );
		$_POST    = array_merge(
			array(
				'option_page'      => self::TAB,
				'action'           => 'update',
				'_wpnonce'         => $nonce,
				'_wp_http_referer' => '/wp-admin/network/settings.php?page=esfw-network-test-settings',
			),
			$values
		);
		$_REQUEST = $_POST;
	}

	/**
	 * Run the save of the classic form and return the redirect location.
	 *
	 * @return string
	 */
	private function run_form_save(): string {
		// stop the redirect before exit.
		$stop = static function ( string $location ) {
			throw new UnexpectedValueException( $location ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		};
		add_filter( 'wp_redirect', $stop );

		try {
			do_action( 'network_admin_edit_' . $this->settings_obj->get_network_edit_action() );
		} catch ( UnexpectedValueException $e ) {
			return $e->getMessage();
		} finally {
			remove_filter( 'wp_redirect', $stop );
		}

		return '';
	}

	/**
	 * The classic form is saved via edit.php of the network admin.
	 *
	 * @return void
	 */
	public function test_classic_form_save(): void {
		$this->require_multisite();

		$this->login_super_admin();
		update_option( 'esfw_net_password', 'secret' );

		// the checkbox is not sent (disabled), the password is empty (keeps the stored one).
		$this->prepare_form_request(
			array(
				'esfw_net_text'     => ' form <b>value</b> ',
				'esfw_net_number'   => '12',
				'esfw_net_password' => '',
			)
		);
		$location = $this->run_form_save();
		$this->assertEquals( 'settings_updated', get_settings_errors()[0]['code'] ?? '' );
		$this->assertStringContainsString( 'settings.php?page=esfw-network-test-settings', $location );
		$this->assertStringContainsString( 'settings-updated=true', $location );
		$this->assertEquals( 'form value', get_site_option( 'esfw_net_text' ) );
		$this->assertEquals( 12, get_site_option( 'esfw_net_number' ) );
		$this->assertSame( 0, get_option( 'esfw_net_checkbox' ) );
		$this->assertEquals( 'secret', get_site_option( 'esfw_net_password' ) );
		$this->assertFalse( $this->has_site_row( 'esfw_net_text' ) );

		// the message for settings_errors() after the redirect.
		$messages = get_transient( 'settings_errors' );
		$this->assertEquals( 'settings_updated', $messages[0]['code'] );
	}

	/**
	 * The classic form could only be saved with the capability and a valid nonce.
	 *
	 * @return void
	 */
	public function test_classic_form_save_requires_capability_and_nonce(): void {
		$this->require_multisite();

		// an administrator of a site, but not of the network.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->prepare_form_request( array( 'esfw_net_text' => 'hacked' ) );
		try {
			$this->run_form_save();
			$this->fail( 'Saving without capability must stop.' );
		} catch ( WPDieException $e ) {
			$this->assertFalse( get_site_option( 'esfw_net_text' ) );
		}

		// a super admin without valid nonce.
		$this->login_super_admin();
		$this->prepare_form_request( array( 'esfw_net_text' => 'hacked' ) );
		$_POST['_wpnonce']    = 'invalid';
		$_REQUEST['_wpnonce'] = 'invalid';
		try {
			$this->run_form_save();
			$this->fail( 'Saving without valid nonce must stop.' );
		} catch ( WPDieException $e ) {
			$this->assertFalse( get_site_option( 'esfw_net_text' ) );
		}
	}

	/**
	 * A form of a tab, which does not belong to these settings, is not saved.
	 *
	 * @return void
	 */
	public function test_classic_form_save_unknown_tab(): void {
		$this->require_multisite();

		$this->login_super_admin();
		$_POST    = array(
			'option_page' => 'general',
			'_wpnonce'    => wp_create_nonce( 'general-options' ),
			'blogname'    => 'changed',
		);
		$_REQUEST = $_POST;

		$this->expectException( WPDieException::class );
		$this->run_form_save();
	}

	/**
	 * The JSON configuration supports network settings.
	 *
	 * @return void
	 */
	public function test_json(): void {
		$settings_obj = new Settings( self::$plugin_handle );
		Parser::apply(
			$settings_obj,
			array(
				'slug'      => 'esfw-network-json',
				'menu_slug' => 'esfw-network-json',
				'network'   => true,
				'tabs'      => array(),
			)
		);

		$this->assertTrue( $settings_obj->is_network_set() );
		$this->assertTrue( Serializer::to_config( $settings_obj )['network'] );
	}
}
