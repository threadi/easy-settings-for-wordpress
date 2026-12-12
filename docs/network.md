# Network settings (multisite)

Settings can be configured for the whole network of a multisite instead of for each site. They are then shown in the
network admin and saved once for all sites.

## Enable it

Mark the settings object as network settings **before** `init()`:

```
$settings_object = new Settings( __FILE__ );
$settings_object->set_network( true );
// add pages, tabs, sections and settings ...
$settings_object->init();
```

Or in the JSON configuration: `"network": true`.

Without a multisite this has no effect: the settings are handled as normal settings of the site. So a plugin, which
supports both, does not need any check of its own.

## What changes

| | Settings of a site | Network settings |
|---|---|---|
| Menu | `admin_menu`, default parent `options-general.php` | `network_admin_menu`, default parent `settings.php` (Settings in the network admin) |
| Capability (default) | `manage_options` | `manage_network_options` |
| Storage | method `simple`, `one` or `own_table` | method `network`: each setting as site option (table `sitemeta`) |
| Classic view saves via | `options.php` | `edit.php?action=<slug>_network_settings` of the network admin |
| DataView saves via | `/wp/v2/settings` | `/<slug>/v1/network-settings` |
| Settings link in the plugin list | list of plugins of the site | list of plugins in the network admin |

An explicitly set capability (`set_capability()`) or parent menu (`set_menu_parent_slug()`) is kept.

The settings are **not** part of the settings endpoint of WordPress (`/wp/v2/settings`) and not of `options.php`: both
only handle options of a single site and could be used by the administrators of every site. Our own REST endpoint
requires the capability of the settings object (`manage_network_options` by default).

## Reading values

Read them as before via `get_option( 'my_setting' )`. This works on every site of the network: the package passes the
call to the site option. `get_site_option( 'my_setting' )` works, too, but without default value, type check and read
callback of the setting.

Saving via `update_option( 'my_setting', $value )` is also passed to the site option, including the sanitize callback of
the field and the save callback of the setting. `update_option()` returns `false` in this case, as nothing is saved in the
options of the site. Use `get_site_option()` or `get_option()` afterwards to check the saved value.

The filters `option_<name>` and `pre_update_option_<name>` of other plugins are not used for network settings.

## Move existing settings to the network

If your plugin had settings for each site before, move them during the update of your plugin:

```
$settings_object->set_network( true );
// add your settings ...
$settings_object->init();
$settings_object->migrate_method( 'simple' ); // the method used before
```

This copies the values of the actual site (e.g. the main site, if the update runs in the network admin) to the network
and deletes them in the options of this site. It runs only once: if network values already exist, nothing happens.
Values of other sites are not touched.

## Hints

* `set_network()` must be called before `init()`, as menu, hooks and storage method depend on it.
* The settings page is only shown if your plugin is loaded in the network admin, which is usually the case if it is network-activated.
* The method `network` could not be chosen via `set_method()`; it is used automatically for network settings.
