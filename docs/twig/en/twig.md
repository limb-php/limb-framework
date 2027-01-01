# TWIG package

The TWIG package provides integration of the [Twig](https://twig.symfony.com/) template engine with Limb.

## Twig extension. The lmbTwigExtension class

**lmbTwigExtension** is a Twig extension that adds Limb-specific functions and filters.

### Functions

| Function | Purpose |
|----------|---------|
| route_url | generate a URL from a route |
| render | render a view fragment |
| render_controller | call a controller and render the result |
| form_datasource | access a form datasource |
| form_errors | access a form error list |
| pager_url | pagination URL |
| current_uri | current URI (with parameter replacement) |
| is_allowed | ACL permission check |
| env_get | read an environment variable |
| copy_year | copyright year range |
| file_exists | check file existence |
| callback / controller | call a callback function |

### Filters

| Filter | Purpose |
|--------|---------|
| number_format | format a number |
| format_bytes | format a byte size |
| decode_ip | decode an IP address |
| i18n | translate a string |
| str_slice | truncate a string |
| odd_or_even | parity detection |

## The wysiwyg tag

The package adds a custom **{{wysiwyg}}** tag (the `Wysiwyg\TokenParser` and `Wysiwyg\Node` classes) for embedding a WYSIWYG editor.

## Usage

The extension is automatically registered by the **lmbTwigView** view (VIEW package), so no additional setup is required.
