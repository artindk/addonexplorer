# NVDA Add-on Explorer

NVDA Add-on Explorer is a standalone, Dutch-language PHP web application for browsing add-ons published in the official NV Access Add-on Store.

The application was developed for the **NVDA-NL Add-onverkenner**, available at [https://addons.nvdanl.org](https://addons.nvdanl.org).

This is an independent project. It is not an official NV Access product and is not affiliated with or endorsed by NV Access.

## Features

- Browse add-ons from the Stable, Beta and Development release channels, individually or together.
- Search add-ons by name, publisher or description.
- Filter results by NVDA version.
- Sort results by name, add-on version, release channel, minimum NVDA version, last-tested NVDA version or publisher.
- Open a detail page for an individual add-on release.
- View download, source-code and homepage links, description, publisher, version, channel, license, compatibility metadata and SHA-256 checksum when supplied by the Store.
- Use the latest stable NVDA release as the default compatibility filter.
- Retain previously retrieved data when an upstream source is temporarily unavailable.

The interface and most user-facing text are currently in Dutch. The application also contains NVDA-NL-specific links and branding. These are not yet configurable; making language and branding configurable is outside the scope of the current version.

## Requirements

- PHP 8.1 or later.
- The PHP JSON, OpenSSL and mbstring extensions.
- PHP stream access to external HTTPS URLs.
- `allow_url_fopen` enabled in the PHP configuration.
- An Apache HTTP Server installation for the supplied `.htaccess` access-control rules.
- A cache directory writable by the PHP process.

The supplied `.htaccess` file uses Apache rewrite and authorization directives. Apache must allow the relevant directives in `.htaccess` files (for example, through an appropriate `AllowOverride` setting). If you use another web server, configure equivalent HTTPS redirection and access restrictions yourself. The supplied `.htaccess` files are not interpreted by the PHP built-in development server.

## Installation

1. Copy the application files to a directory served by Apache.
2. Create the local configuration file by copying `config.sample.php` to `config.php`.
3. Review the settings in `config.php`. In particular, check the cache directory and the external endpoint URLs.
4. Ensure that the PHP process can create and update files in the cache directory.
5. Ensure that the supplied `.htaccess` files are present. The root file protects internal paths and files; `cache/.htaccess` denies direct HTTP access to cached data.
6. Open the application through your web server over HTTPS.

Do not overwrite your local `config.php` when updating the application. It is intentionally excluded from version control; use the sample configuration as a reference when new settings are introduced.

For a quick local development preview, PHP's built-in server can be started from the application directory:

```sh
php -S localhost:8000
```

Then open [http://localhost:8000](http://localhost:8000). The built-in server does not process `.htaccess`; do not use this preview as a substitute for checking Apache access restrictions.

## Configuration

The application loads `config.php` from its root directory. Start with `config.sample.php` and adjust the constants as needed.

| Setting | Purpose | Default |
| --- | --- | --- |
| `APP_TITLE` | Title displayed by the application | `NVDA-NL Add-onverkenner` |
| `CACHE_DIR` | Directory used for cached API and NVDA release data | `cache/` under the application directory |
| `CACHE_TTL` | Cache lifetime for each Add-on Store channel, in seconds | `21600` (6 hours) |
| `NVDA_RELEASES_CACHE_TTL` | Cache lifetime for the stable NVDA release list, in seconds | `86400` (24 hours) |
| `API_TIMEOUT` | Timeout for external HTTP requests, in seconds | `12` |
| `NVDA_RELEASES_URL` | URL of the NVDA release directory listing | Official NVDA download archive |
| `API_ENDPOINTS` | Add-on Store JSON endpoint for each release channel | Dutch (`nl`) Stable, Beta and Development endpoints |

Changing `APP_TITLE` changes the displayed application title, but does not translate the interface or remove the NVDA-NL-specific branding and links. Those elements are currently part of the application code.

## Data sources and refresh behaviour

The application retrieves add-on metadata from the NV Access Add-on Store JSON endpoints configured in `API_ENDPOINTS`. The sample configuration uses the Dutch (`nl`) endpoints for Stable, Beta and Development.

Each channel is cached separately in `cache/stable.json`, `cache/beta.json` or `cache/dev.json`. The default cache lifetime is six hours. The application validates the response structure, channel identity and the data types of important fields before replacing a cache file. Invalid or incomplete responses do not replace the existing cache. If an upstream request fails, previously cached data is used when available, and the interface displays a notice.

When all channels are selected, the application combines the three channel results. It removes duplicate records using the add-on ID, channel, release name and release version.

The available stable NVDA versions are retrieved separately from the directory listing at the configured `NVDA_RELEASES_URL`. The application reads the stable directory entry to identify the current stable release and extracts regular version directory names in the `YYYY.MINOR[.PATCH]` format. This source is HTML rather than a documented JSON API, so changes to the directory listing's markup may affect version detection. The result is cached separately in `cache/nvda-releases.json` for 24 hours by default.

The default request timeout for both data sources is 12 seconds.

## Compatibility information

The minimum NVDA version is taken from the Store's `minNVDAVersion` metadata. The last-tested version is taken from `lastTestedVersion`.

The overview displays the annual compatibility boundary derived from a complete, valid `lastTestedVersion` value, for example `NVDA 2026.x`. The compatibility filter compares the minimum version with the selected NVDA version and compares the annual major series of the last-tested version with the selected series.

This information is based on metadata supplied by add-on developers through the Store. It is not an independent compatibility test and does not guarantee that an add-on works correctly with every NVDA release in the displayed range. Missing or invalid metadata is treated as unknown.

## Project structure

- `index.php` — search, filtering, sorting and the add-on overview.
- `addon.php` — detail page for an individual add-on release.
- `config.php` — local configuration file; create it from `config.sample.php`.
- `config.sample.php` — example configuration distributed with the project.
- `includes/functions.php` — API requests, response validation, caching and shared presentation functions.
- `assets/style.css` — responsive layout and focus styling.
- `cache/` — runtime cache files; direct HTTP access is denied by its `.htaccess` file.
- `tests/run.php` — automated checks for selected validation and compatibility functions.
- `.htaccess` — Apache rewrite and access-control rules.

## Known limitations and deployment notes

- The interface is currently Dutch-only.
- The application includes NVDA-NL-specific branding, footer links and a link to the NVDA-NL add-on translation request form.
- Branding, language and organization-specific links are not yet configurable.
- The NVDA release list is extracted from an HTML directory listing. Changes to its markup may require an update to the parser.
- Add-on metadata and compatibility declarations originate from the Add-on Store and are not independently verified by this application.
- Availability and freshness of displayed data depend on the upstream NV Access services and the local cache.
- The supplied access-control rules are for Apache. A different web server needs equivalent rules to protect internal files and the cache directory.
- The root `.htaccess` currently contains an HTTPS redirect configured for the original deployment hostname. Review that redirect before deploying the application under another hostname.
- The application does not require a database or user accounts. The web server may still keep its normal access and error logs.

## Tests

The repository includes a small PHP test script. Run it from the application directory with:

```sh
php tests/run.php
```

These checks cover selected response-validation and version-formatting behaviour. They do not test live upstream services, Apache configuration, deployment permissions, browser behaviour or screen-reader accessibility.

## License

This project is licensed under the GNU General Public License, version 3.0 only. See [LICENSE](LICENSE) for the complete license text.
