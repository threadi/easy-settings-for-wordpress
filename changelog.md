# Changelog

## [3.12.3] - 27.12.2026

### Fixed

- Fixed the collapse state of sections saved per user: if several sections were toggled, only the last one was saved. In the classic view only the state of toggled sections is saved now, all others keep their default
- Fixed collapsible sections being assigned via their title in the classic view: sections with the same title were collapsed together, even if they are in different tabs
- Fixed the search in the classic view not showing matches in collapsed sections. The section of a highlighted setting is opened
- Fixed vertical tabs using the CSS class of the main tab for its sub-tabs, so sub-tabs could not be hidden via "hidden"
- Fixed vertical tabs showing neither the sub-tabs nor the content of the default tab, if no tab is given in the URL
- Fixed separators of hidden sub-tabs being visible with horizontal tabs

## [3.12.2] - 26.12.2026

### Fixed

- Fixed missing descriptions of Checkboxes fields in the DataView: the description of the field and those of its options are now shown as in the classic view

## [3.12.1] - 24.12.2026

### Changed

- Styling for Drag&Drop settings

### Fixed

- Fixed DataView losing the active sub-tab in the URL after loading the page, so a reload (e.g. after saving) opened the first sub-tab instead of the saved one

## [3.12.0] - 12.12.2026

### Added

- Added network settings for multisites (opt-in via Settings::set_network( true ) or "network" in JSON, #162): shown in the network admin via network_admin_menu (below "Settings", capability "manage_network_options" by default) and saved once for the whole network
- New storage method "network", which saves each setting as site option and passes get_option() and update_option() to it, so plugins read network settings via get_option() on every site as before
- The classic view saves network settings via edit.php?action=<slug>_network_settings of the network admin, the DataView via the new REST endpoint /<slug>/v1/network-settings, which requires the capability of the settings
- Settings of a site could be moved to the network via migrate_method()
- Tests run on a multisite, too

### Changed

- Links to tabs, the search results, the export and the settings link in the plugin list use the network admin for network settings
- Without a multisite, network settings are handled as normal settings of the site

### Fixed

- Fixed PHPStan errors with newer WordPress stubs (empty menu slugs are no longer passed to the menu functions, unnecessary type checks in method "own_table")

## [3.11.1] - 04.12.2026

### Fixed

- Wrong release version number

## [3.11.0] - 04.12.2026

### Added

- New filter <slug>_settings_tabs_for_complete_registration to choose the tabs whose settings are registered completely in a backend request (return null to register all settings completely as before)

### Changed

- Backend requests register only the settings of the tabs they show or save completely (register_setting() with REST schema and add_settings_field()): the active tab and sub-tab on the settings page, the tab of the form on options.php and the page "permalink" on the permalink page; all other settings get only their callbacks, as already in WP Cron and REST requests outside the settings endpoint
- AJAX requests, admin-post.php and actions via admin.php still register all settings completely, as their handlers could save settings

### Fixed

- Fixed high memory usage on every backend page of plugins with many settings (e.g. "Allowed memory size exhausted" on the settings page or on pages of other plugins)

## [3.10.0] - 15.11.2026

### Added

- Added optional search in the settings (opt-in via Settings::set_search( true ) or "search" in JSON): the classic view filters the settings of the actual tab and lists matches in other tabs, the DataView shows the matching settings of all tabs on one page
- The search finds settings by title, description, help, options, titles of tab and section, name and additional search terms (Setting::set_search_keywords(), Tab::set_search_keywords() or "search_keywords" in JSON)
- Added optional search for settings in the command palette of WordPress (opt-in via Settings::set_search_in_command_palette( true ) or "search_in_command_palette" in JSON)
- Added Search::get_results() and Search::get_result_url() for plugins with an own command palette
- Added field Range: a slider with two handles to choose a minimum and a maximum value, saved as array( 'min' => …, 'max' => … ), with optional decimal steps and minimal gap, usable in classic view, DataView, JSON and inside MultiField and FieldTable

### Changed

- Show actual changes in release notes in GitHub

### Fixed

- Fixed annotations for Radio field to match phpstan-requirements for the dependent Cards field
- Fixed remount of custom controls inside MultiField and FieldTable in the DataView on every change (the Edit component is now resolved once per field descriptor)

## [3.9.2] - 07.11.2026

### Fixed

- Fixed missing reloading of password fields in DataView

## [3.9.1] - 06.11.2026

### Changed

- Set default_option_xy during single registering

## [3.9.0] - 27.10.2026

### Added

- A settings page with only one tab is shown without tab navigation (classic view and DataView); use Settings::set_show_single_tab( true ) or "show_single_tab" in JSON to show it anyway
- New filter <slug>_settings_show_tab_navigation to decide whether the tab navigation is shown
- New field "Cards": choice of one option like Radio, where each option is shown as card with label, description (HTML), icon, badge and optional disabled state; same look in classic view and DataView

### Fixed

- Fixed usage of wp_kses_post() in Button
- Tabs with the class "hidden" (Tab::set_tab_class()) are now also hidden in the DataView, like in the classic view

## [3.8.4] - 24.10.2026

### Fixed

- Fixed the style for custom DataView tabs

## [3.8.3] - 24.10.2026

### Changed

- Updated dependencies for DataView to be compatible with WordPress 7.2

## [3.8.2] - 19.10.2026

### Fixed

- Fixed missing dependencies

## [3.8.1] - 19.10.2026

### Changed

- Optimized styling for tabs with custom content
- Optimized a11y usage
- Extend the translations

### Fixed

- Show readonly Text and Textarea fields in DataView
- Fixed a high memory limit usage in REST API for endpoints we do no use

## [3.8.0] - 12.10.2026

### Changed

- Password fields no longer output the stored value and keep it on empty submit
- Password fields can show an optional checkbox to delete the stored value (set_delete_option() / "delete_option")
- DataView: own control for Password fields with masked placeholder, hint for a stored value, "show value" only for a newly entered value and the optional delete checkbox
- Password fields are hidden in GET /wp/v2/settings and are not exported by default (use prevent_export( false ) to export them)
- Dependency threadi/easy-dialog-for-wordpress is now constrained to ^2.0
- Import and export use actions and nonces containing the slug (esfw_import_file_{slug}, esfw_settings_export_{slug}), so multiple plugins using this package no longer handle the import or export of each other
- Export shows an error instead of an empty page if the user is not allowed to export

### Fixed

- Only add a new page if it does not exist
- Files field: saving the classic settings form no longer deletes all selected files
- Password field: sanitizing no longer changes passwords with special characters like % or <
- Method OwnTable: table could not be created for slugs with characters like "-", values were silently lost
- Method OwnTable: failed table creation and failed writes are now reported and not cached as saved
- DataView: auto_save "change" no longer saves endlessly after the first edit
- Example tab was shown as first tab if init() is called before the settings are added (regression of "Only add a new page if it does not exist")
- Page::delete_tab() now also resets the default tab, if it has been deleted
- Removed unused import of a Jetpack function in Settings.php
- Radio: options with numeric keys were never shown as selected and the value was lost on save
- Radio and Select: values in the DataView are compared as strings, labels of Radio options with description are shown correctly
- Number: negative values and limits were shown without sign; the read filter for the types integer and number no longer removes the sign or decimals
- MultiField: inner fields of all types (Number, Select, MultiSelect, Checkbox, Textarea, Color, File and others) now show the stored entries
- MultiField: unchecked checkboxes no longer move the following entries to another position

## [3.7.0] - 07.10.2026

### Added

- Added new fields Date, DateTime and Time for Classic and DataView
- Added Setting::move_after_setting() to place a setting directly after another one

### Fixed

- Fixed Setting::move_before_setting(), which placed the setting after instead of before the target
- Fixed that moving a setting which is not part of the settings removed the first setting

## [3.6.4] - 03.10.2026

### Fixed

- Fixed visibility of the callback for TextInfo fields in DataView

## [3.6.3] - 03.10.2026

### Changed

- TextInfo now has a callback to use instead of description to output any text
- Optimized check for values of readonly fields against manipulation
- Some new PHP Unit Tests

### Fixed

- Fixed missing sorting of tabs in classic view
- Fixed wrong return value for Tab::has_tabs()
- Fixed duplicate form on subtabs in classic view
- Fixed to not import excluded settings

## [3.6.2] - 25.09.2026

### Changed

- Optimized handling of files via File field in Classic and DataView
- Do not load Classic view scripts for DataView and DataView scripts for Classic view

### Fixed

- Fixed a deprecation warning using method One without any settings

## [3.6.1] - 23.09.2026

### Changed

- Do not use superglobal in DataView requests

### Fixed

- Fixed that soft reload makes invisible tabs visible in DataView

## [3.6.0] - 22.09.2026

### Added

- Added new method "Own Table" to save all settings in a database table separated from WordPress

### Changed

- Optimized memory usage
- Optimized migration ways for method switches
- Extended support for detection of skills via "composer.json"
- Now using PHP strict for each file
- Extended the skills support
- Updated the documentation for migration from one method to another

## [3.5.1] - 19.09.2026

### Added

- Add the method to use in DataView
- Added skills for developers of these package and for plugin-developer who will be using this package with their AI

### Changed

- Optimization of style for MultiField in DataView

### Fixed

- Fixed missing loading and saving of values from method "one"

## [3.5.0] - 15.09.2026

### Added

- Added soft-reload for DataView, which just loads the DataView with the actual configuration without page reload

### Changed

- Show field-specific classes in DataView for each field
- Support readonly for any fields in DataView

### Fixed

- Fixed missing output of description for PermalinkSlug field in classic view
- Fixed missing output of error messages in developer mode

## [3.4.0] - 09.09.2026

### Added

- Added Color as new field to select a color for a setting

### Fixed

- Fixed the save process for settings in "One" method
- Fixed the save process in DataView if some fields has never been saved in the database
- Fix to not set settings in REST API if explicit false is set

## [3.3.1] - 25.08.2026

### Fixed

- Fixed release number

## [3.3.0] - 25.08.2026

### Added

- Added option to save collapsed sections in user meta

### Changed

- Allow Value as nested field for FieldTable

### Fixed

- Fixed to hide save for tabs with sub-tabs in classic view
- Fixed handling of default sub-tabs and their ordering in DataView

## [3.2.1] - 24.08.2026

### Fixed

- Fixed missing values on Checkboxes

## [3.2.0] - 24.08.2026

### Added

- Added support to read and show errors from the classic "get_settings_errors()" in DataView
- Added support for MultiField and FieldTable for DataView
- Added visible hints for developers on any error if developer modus is enabled in WordPress
- Added loading-spinner in DataView as long as the settings are loading

### Changed

- Switch the DataView to script-based config for big configurations
- Hide hidden sections in DataView
- Optimized the usage of MultiField
- Use identical styling for legends on each field in DataView
- Extended the support for WP_List_Table in DataView
- Optimized error handling for faulty JSON configurations
- Optimized styling of tables in the classic view
- Set styling for the file upload fields in DataView depending on the actual color scheme in the backend

### Fixed

- Fixed a wrong used schema for File and SelectPostTypeObject, which prevents the save of their values in DataView

## [3.1.2] - 15.08.2026

### Changed

- Re-release to add the DataView scripts in the release

## [3.1.1] - 15.08.2026

### Changed

- Re-release to add the DataView scripts in the release

## [3.1.0] - 15.08.2026

### Added

- Added automatic handling for new settings during the plugin lifecycle
- Added option to reload or redirect DataView on saving single settings
- Added to lock the form on save for both supported views
- Added option to collapse sections in both supported views

### Changed

- Show only tabs of the requested page in the settings page in DataView
- Use the tab position in DataView
- Allow secured HTML for help texts in DataView
- Recognize the usage of the classic function add_settings_error() and get_settings_errors() in DataView
- Use JS-events in callbacks in DataView
- Use subtab links for subtabs
- Extended the PHP Unit Tests
- Updated dependencies

### Fixed

- Fixed some errors with the field MultiSelect in DataView
- Fixed missing usage of section callbacks in DataView
- Fixed the missing usage of the label for field Button in DataView
- Fixed security of values in "One" method
- Fixed the key

## [3.0.2] - 02.08.2026

### Fixed

- Do not use Methods as Singleton
- Accept null as a value for some fields via REST API

## [3.0.1] - 02.08.2026

### Added

- Added handling for different views the settings can be viewed in the backend
- Added a new view "DataView" to use WordPress-own DataViews to manage settings (requires WordPress 7.0 or newer)
- Added handling for different methods the settings can be saved in WordPress
- Added the simple method to save all configured settings in one single option-entry
- Added autosave-mode (every change, tab change or off), default is "off".
- Added method get_errors() to get any errors, which have occurred during using the settings
- Added demo settings if the object is not configured
- Added new hooks

### Changed

- New minimum requirement: PHP 8.2
- Optimized styling for description of checkboxes
- Optimized sanitizing of some fields
- Optimized check for allowed Number values
- Updated the documentation to use this package
- Extended PHP Unit Tests to check for XSS and other possible attacks
- TextInfo and Value are now automatically configured as "do not register"-fields
- Updated dialog lib to 2.0.2

### Fixed

- Fixed missing capability check in export tool
- Fixed spelling of the internal name for MultiSelect from "Multiselect" to "MultiSelect"
- Fixed handling of dependent Radio fields

## [2.2.2] - 27.06.2026

### Changed

- Changed internal names for AJAX-endpoints for better compatibility with other WordPress plugins
- Changed JS-function name settings_import_file() to esefw_settings_import_file()

### Fixed

- Fixed wrong URL usage for Easy Dialog for WordPress script

## [2.2.1] - 07.05.2026

### Changed

- Removed bin-directory from releases

## [2.2.0] - 03.05.2026

### Added

- Added PHP Unit Tests

### Changed

- Return list of all fields, e.g., for the usage to add a field via array instead of objects
- Use the label attribute for each setting
- Check for capability on import of settings
- Renamed sanitize_callback to default_sanitize_callback and added doing-it-wrong hint if it is used without sanitation
- FieldTable now requires columns to be displayed
- Updated all fields to use default_sanitize_callback for individual default sanitation

### Fixed

- Fixed potential error of Files field is used without files
- Fixed potential error if MultiField field will be initiated without a field

## [2.1.5] - 21.04.2026

### Added

- Added support for classes on sub-tabs

## [2.1.4] - 21.04.2026

### Changed

- Optimized deletion of settings

## [2.1.3] - 18.04.2026

### Fixed

- Fixed wrong path for dialog library

## [2.1.2] - 18.04.2026

### Fixed

- Removed usage of InstalledVersions as it is not compatible with multiple WordPress plugins using composer

## [2.1.1] - 15.04.2026

### Fixed

- Prevent a potential error on loading the lib version if other composer packages are used in the project

## [2.1.0] - 11.04.2026

### Added

- Added support for array-type settings in REST API

## [2.0.3] - 09.04.2026

### Fixed

- Fixed handling of the value in the Value field

## [2.0.2] - 08.04.2026

### Fixed

- Fixed missing output of the settings link in plugin actions

## [2.0.1] - 08.04.2026

### Changed

- Optimized the Value field

## [2.0.0] - 29.03.2026

### Added

- Revamped the structure
- Requires new embedding of this package in WordPress plugins
- Tabs now could have descriptions
- Added expendable objects for different styling for the settings: horizontal and vertical tab view

### Changed

- Checkboxes and Radio fields can now also be dependent from other fields
- Optimized check for allowed JSON settings during import
- Now also valid regarding WordPress Coding Standards and PHPStan Level 8
- Minimum value for Number field is now 0 (previous it was 1)a

### Fixed

- Fixed a wrong usage of settings for MultiSelect if it is set to readonly
- Fixed missing description on PermalinkSlug field

## [1.18.1] - 27.02.2026

### Fixed

- Missing restriction for file selection on single file field

## [1.18.0] - 22.02.2026

### Added

- Added option to restrict file selection from the media library by mime type

### Changed

- Surround TextInfo descriptions with a paragraph for clean formatting, if not already set.
- Extend MultiSelect to be readonly

### Fixed

- Fixed missing usage of settings REST API url
- Fixed missing save of the chosen file in File field

## [1.17.5] - 27.12.2025

### Changed

- Trigger save callbacks on activation of the plugin

## [1.17.4] - 12.12.2025

### Changed

- Dependent handling now also works on radio fields
- value of select fields now stay present if field is readonly

## [1.17.3] - 29.11.2025

### Fixed

- Fixed missing parenthesis

## [1.17.2] - 27.11.2025

### Fixed

- Fixed wrong name for Checkboxes readonly fields

## [1.17.1] - 26.11.2025

### Added

- Added class on every settings field to allow custom styling of the field

### Changed

- Checkbox, Checkboxes and Radio label and descriptions can now also contain HTML codes

## [1.17.0] - 23.11.2025

### Added

- Added new field Password

### Fixed

- Fixed to preserve field values of they are set to readonly.

## [1.16.1] - 14.11.2025

### Added

- Added option to show a label on the text field

## [1.16.0] - 03.11.2025

### Added

- Added a new field FieldTable to display a table with settings
- Added a new option for the field Checkbox to show the label with the checkbox
- Added option to hide a section in output

## [1.15.4] - 29.10.2025

### Changed

- Run settings registering also on WP CLI

## [1.15.3] - 29.10.2025

### Removed

- Removed the package version from "composer.json" as suggested here: https://blog.packagist.com/tagged-a-new-release-for-composer-and-it-wont-show-up-on-packagist/

## [1.15.2] - 29.10.2025

### Changed

- Run settings registering also on cron tasks

## [1.15.1] - 26.10.2025

### Changed

- Small optimizations for WCS

## [1.15.0] - 22.10.2025

### Added

- Added support for description in Radio and Checkboxes fields

## [1.14.1] - 22.09.2025

### Fixed

- Fixed wrong hook name for export settings

### Removed

- Removed possibility to import settings via request

## [1.14.0] - 18.09.2025

### Added

- New hooks in export and import

## [1.13.0] - 16.09.2025

### Added

- Added possibility to translate all texts in this package

### Changed

- Optimized for WordPress Coding Standards

## [1.12.5] - 16.08.2025

### Changed

- Changed attributes for save the callback from 2 to 3

## [1.12.4] - 12.08.2025

### Changed

- Embed media library for file chooser

## [1.12.3] - 04.08.2025

### Changed

- Extended field Button to return its custom attributes as array

### Fixed

- Fixed usage of easy dialog for WordPress script dependency

## [1.12.2] - 24.07.2025

### Fixed

- Do not show double error or success on options page

## [1.12.1] - 23.07.2025

### Fixed

- Fixed active marker for subtab navigation

## [1.12.0] - 21.07.2025

### Added

- Added sortable option for MultiSelect field
- Added hide animation for settings if they are dependent

### Changed

- Moved easy dialog support to import/export

## [1.11.2] - 20.07.2025

### Fixed

- Fixed usage of easy dialog for WordPress script dependency

## [1.11.1] - 01.07.2025

### Fixed

- Fixed missing execution of dirty.js

## [1.11.0] - 30.06.2025

### Added

- Added warning if settings form is leaved without saving it

## [1.10.6] - 30.06.2025

### Fixed

- Fixed missing REST nonce

## [1.10.5] - 28.05.2025

### Fixed

- Fixed usage of widefat on MultiSelect fields

## [1.10.4] - 24.05.2025

### Added

- Added readonly-attribute for select field
- Added default WordPress backend class "widefat" on some fields

## [1.10.3] - 24.05.2025

### Fixed

- Fixed version number

## [1.10.2] - 23.05.2025

### Added

- Added error output

## Fixed

- Revert the change for support for "Easy Dialog for WordPress"

## [1.10.1] - 23.06.2025

### Added

- Added function to delete a setting from DB

### Changed

- Use next free index in each array if the target index is already used

### Fixed

- Fixed missing import of setting tab in File field
- Fixed support for "Easy Dialog for WordPress"

## [1.10.0] - 19.06.2025

### Added

- Added possibility for sub-tabs
- Added output of sub-tabs in settings page

## [1.9.1] - 15.06.2025

### Changed

- Field PermalinkSlug now also used a title for its list

## [1.9.0] - 15.06.2025

### Added

- Added new fields File and Files to select single or multiple files
- Added new field MultiField to show one field type multiple times for one setting
- Added new field SelectPostTypeObject, which allows to search for any post type and let choose them for a setting
- Added function `is_settings_page()` to check if a settings page is called
- Added option to prevent registering of a setting, it will only be used as field

### Changed

- Number fields now using the default value for initial input value

### Fixed

- Fixed missing usage of data attributes on Button field

## [1.8.0] - 14.06.2025

### Added

- Added positions for sections
- Added option to move settings before other ones
- Added option to add complete settings on one rush
- Added new field PermalinkSlug for using a permalink field with URL-part-selection

### Changed

- Hooks for filter sections got new name
- Moved JS in subfolder
- Multiple new hooks

## [1.7.0] - 14.06.2025

### Added

- New Page object for pages where settings can be placed

### Changed

- Tabs are now assigned to Page and not to the main Settings object
- Changed `get_depend()` from protected to public

## [1.6.1] - 13.06.2025

### Changed

- version number fixed

## [1.6.0] - 13.06.2025

### Added

- Assign tabs and sections to pages

### Changed

- Display only tabs and settings for requested page

## [1.5.0] - 12.06.2025

### Added

- Added new field TextInfo to output just a text info
- Added new field Textarea for multiline text fields
- Added option to delete an existing tab from settings

### Changed

- Button field can now also use data-attributes

## [1.4.1] - 11.06.2025

### Changed

- all get_options() for fields are now public

## [1.4.0] - 11.06.2025

### Added

- Added custom vars on settings

### Changed

- Placeholder now also in "Field_Base"

## [1.3.2] - 10.06.2025

### Fixed

- Fixed missing version number update

## [1.3.1] - 10.06.2025

### Added

- Added custom position for tabs

### Changed

- Optimized each field for loading its own properties

### Fixed

- Fixed invalid HTML-code for Text and Checkbox fields
- Fixed missing embedding of own JS-file

## [1.3.0] - 10.06.2025

### Added

- Added option for menu position
- Added support for cpt-own menu entries
- Added new fields: Radio and Checkboxes (plural)
- Added read callback for settings
- Added option to depend on the fields from each other in settings form

### Changed

- Text fields are now using widefat class

## [1.2.2] - 14.05.2025

### Changed

- Change some texts

## [1.2.1] - 27.04.2025

### Changed

- Optimized Number field for min, max and steps

### Fixed

- Fixed visibility of settings link in plugin list

## [1.2.0] - 27.04.2025

### Added

- Added output of generated settings link
- Added option to show settings link in plugin list

### Changed

- Allow functions as callback

## [1.1.1] - 21.04.2025

### Changed

- Optimized handling of adding tab, section and settings

## [1.1.0] - 18.04.2025

### Added

- Added setting for used URL
- Added dependency for Easy Dialog for WordPress

### Changed

- Changed usage of import script

## [1.0.2] - 18.04.2025

### Fixed

- Fixed missing version number update

## [1.0.1] - 18.04.2025

### Fixed

- Removed external dependencies

## [1.0.0] - 18.04.2025

### Added

- Initial release
