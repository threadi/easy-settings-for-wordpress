<?php
/**
 * Tests for the field "Checkboxes".
 *
 * @package easy-settings-for-wordpress
 */

namespace easySettingsForWordPress\Tests\Unit;

use easySettingsForWordPress\Fields\Checkboxes;
use easySettingsForWordPress\Settings;
use easySettingsForWordPress\Tests\easySettingsForWordPressTest;

/**
 * Object to test the field "Checkboxes".
 */
class CheckboxesField extends easySettingsForWordPressTest {
	/**
	 * The DataView gets the descriptions of the field and of its options.
	 *
	 * @return void
	 */
	public function test_dataview_descriptions(): void {
		$settings_obj = new Settings( self::$plugin_handle );
		$settings_obj->set_slug( 'checkboxes-test' );
		$field = new Checkboxes( $settings_obj );
		$field->set_title( 'Actions' );
		$field->set_description( 'Choose the actions.' );
		$field->set_options(
			array(
				'simple' => 'Simple',
				'share'  => array(
					'label'       => 'Share',
					'description' => 'Share it with <strong onclick="alert(1)">others</strong>.',
				),
			)
		);
		$setting = $settings_obj->add_setting( 'checkboxes_test' );
		$setting->set_type( 'array' );
		$setting->set_field( $field );

		$configuration = $setting->get_dataview();
		$this->assertSame( 'Choose the actions.', $configuration['description'] );
		$this->assertSame(
			array(
				array(
					'value' => 'simple',
					'label' => 'Simple',
				),
				array(
					'value'       => 'share',
					'label'       => 'Share',
					'description' => 'Share it with <strong>others</strong>.',
				),
			),
			$configuration['options']
		);
	}
}
