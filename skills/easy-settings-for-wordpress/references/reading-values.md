# Reading setting values

## Contract

Always use:

```php
get_option( 'my_setting_name' );
```

Do **not** read the internal merged option key used by storage method `one`
directly. Both `simple` and `one` are designed so consumer code uses the
same `get_option( $setting_name )` API.

## Method `simple`

Each setting is a real row in `wp_options`. `get_option()` works like any
normal WordPress option once the setting has been registered and saved.

## Method `one`

There is **no** individual `wp_options` row for each setting name. Values
live in one serialized array. `get_option( $setting_name )` only works
because the package attaches a `pre_option_{$setting_name}` filter that
intercepts the call and reads from the merged array.

If that filter is not attached yet (setup order wrong, or setup not run on
this request), `get_option()` silently returns `false` / WordPress default —
not an exception.

## Network settings (multisite)

With `set_network( true )` each setting is a site option (table
`sitemeta`), not a row in `wp_options`. `get_option( $setting_name )` still
works on every site because the package passes it to the site option via
`pre_option_{$setting_name}`; `update_option()` is passed on the same way
(with the field's sanitize callback) and returns `false`. Filters
`option_{$name}` / `pre_update_option_{$name}` of other code do not apply.

## Request types

The same `get_option()` call works on frontend, admin, REST, WP-CLI, and
cron **as long as** the settings setup (including `init()`) has run on that
request before the read. Typical pattern: register on `init` (or earlier)
and read later in the same request or on subsequent requests after options
were saved.

## Registration per request

Not every request registers all settings completely (`register_setting()`
with REST schema and `add_settings_field()`), as this costs a lot of memory
with many settings. Completely registered are:

- on the settings page: the settings of the active tab and its active sub-tab,
- on `options.php` (saving a form): the settings of the tab of this form,
- on the permalink page: the settings of the page `permalink`,
- in AJAX requests, `admin-post.php` and actions via `admin.php`, in the REST
  settings endpoint and in WP-CLI: all settings.

All other requests (other backend pages, WP Cron, other REST endpoints) get
only the callbacks of the settings: default value, type check on reading,
read and save callbacks. `get_option( $setting_name )` returns the same value
in every request. The `sanitize_callback` of a field runs on `update_option()`
only where the setting is registered completely, so validate values yourself
before saving them programmatically on other pages.

Return `null` in the filter `<slug>_settings_tabs_for_complete_registration`
to register all settings completely in every backend request, or return a
list of `Tab` objects to choose them yourself.

## Fields with array values

Some fields save an array, e.g. `Range` (`array( 'min' => …, 'max' => … )`),
`MultiSelect`, `Checkboxes`, `Files` or `MultiField`. Set the type of the
setting to `array` (otherwise the value is converted to a string on read), read
them with the same `get_option( $setting_name )` call and set an array as
default, so the value has its shape even before the settings were saved:

```php
$setting->set_type( 'array' );
$setting->set_default( array( 'min' => 0, 'max' => 100 ) );
$range = get_option( 'my_range' ); // array( 'min' => 0, 'max' => 100 )
```

The values of a `Range` field are integers if its bounds and step are whole
numbers, otherwise floats.
