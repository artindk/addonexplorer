# NVDA Add-on Explorer

**Copyright (C) 2026 Artin Dekker**

NVDA Add-on Explorer is a standalone PHP web application for browsing add-ons published in the official NV Access Add-on Store. The current application interface is in Dutch.

The application was developed for the **NVDA-NL Add-onverkenner**, available at [https://addons.nvdanl.org](https://addons.nvdanl.org).

This is an independent project. It is not an official NV Access product and is not affiliated with or endorsed by NV Access.

## Features

- Browse the Stable, Beta and Development release channels individually or together.
- Search add-ons by name, publisher or description.
- Filter add-ons by NVDA version.
- Sort results by name, add-on version, release channel, minimum NVDA version, last-tested NVDA version or publisher.
- Open a detail page for an individual add-on release.
- View download, source-code and homepage links, description, publisher, version, channel, license, compatibility metadata and SHA-256 checksum when supplied by the Store.
- Use the latest stable NVDA release as the default compatibility filter when the release list is available.
- Use previously cached channel data when an upstream request fails and a valid cache is available.

The interface and user-facing text are currently in Dutch. The application also contains NVDA-NL-specific branding, footer links and a link to the NVDA-NL add-on translation request form. These elements are not configurable in this version. Making the language, branding and organization-specific links configurable is outside the scope of the current version.

## Requirements

- PHP 8.1 or later.
- The PHP `mbstring` and `openssl` extensions. JSON support is also required and is included in supported PHP versions.
- PHP stream access to external HTTPS URLs.
- `allow_url_fopen` enabled in the PHP configuration.
- Apache HTTP Server 2.4 or later for the supplied `.htaccess` access-control rules.
- A cache directory writable by the PHP process.

The supplied `.htaccess` files use Apache's rewrite and authorization directives. Apache must allow these directives in `.htaccess` files (for example, through an appropriate `AllowOverride` setting). The root `.htaccess` includes an HTTPS redirect. Review and adapt the redirect to match the canonical hostname configured for your Apache virtual host. If you use another web server, configure equivalent HTTPS redirection and access restrictions yourself. The supplied `.htaccess` files are not interpreted by PHP's built-in development server.

## Installation

1. Copy the application files to a directory served by Apache.
2. Create the local configuration file by copying `config.sample.php` to `config.php`.
3. Review the settings in `config.php`, especially the cache directory and external endpoint URLs.
4. Ensure that the PHP process can create and update files in the cache directory.
5. Keep both supplied `.htaccess` files in place. The root file protects internal paths and files; `cache/.htaccess` denies direct HTTP access to cached data.
6. Review the HTTPS redirect in the root `.htaccess` and ensure it matches the canonical hostname configured for your Apache virtual host, then open the application through your web server over HTTPS.

Do not overwrite your local `config.php` when updating the application. It is intentionally excluded from version control. Use `config.sample.php` as a reference if new settings are introduced in a later version.

For a quick local development preview, start PHP's built-in server from the application directory:

```sh
php -S localhost:8000
```

Then open [http://localhost:8000](http://localhost:8000). The built-in server does not process `.htaccess`; this preview does not check Apache access restrictions or HTTPS redirection.

## Configuration

The application loads `config.php` from its root directory. Create it from `config.sample.php` and adjust the constants as needed.

| Setting | Purpose | Default in the sample configuration |
| --- | --- | --- |
| `APP_TITLE` | Title displayed by the application | `NVDA-NL Add-onverkenner` |
| `CACHE_DIR` | Directory used for cached Add-on Store and NVDA release data | `cache/` under the application directory |
| `CACHE_TTL` | Cache lifetime for each Add-on Store channel, in seconds | `21600` (6 hours) |
| `NVDA_RELEASES_CACHE_TTL` | Cache lifetime for the stable NVDA release list, in seconds | `86400` (24 hours) |
| `API_TIMEOUT` | Timeout for external HTTP requests, in seconds | `12` |
| `NVDA_RELEASES_URL` | URL of the NVDA release directory listing | `https://download.nvaccess.org/releases/` |
| `API_ENDPOINTS` | Add-on Store JSON endpoint for each release channel | Dutch (`nl`) Stable, Beta and Development endpoints |

Changing `APP_TITLE` changes the displayed application title only. It does not translate the interface or remove the NVDA-NL-specific branding and links, which are currently part of the application code.

## Data sources and refresh behaviour

The application retrieves add-on metadata from the NV Access Add-on Store JSON endpoints configured in `API_ENDPOINTS`. The sample configuration uses the Dutch (`nl`) endpoints for Stable, Beta and Development:

- `https://addonstore.nvaccess.org/nl/stable/latest.json`
- `https://addonstore.nvaccess.org/nl/beta/latest.json`
- `https://addonstore.nvaccess.org/nl/dev/latest.json`

Each channel is cached separately in `cache/stable.json`, `cache/beta.json` or `cache/dev.json`. The default cache lifetime is six hours. Before replacing a cache file, the application validates the response as a JSON list and checks the channel identity and data types of required and optional fields. An invalid or unexpected response does not replace the existing cache. If an upstream request fails or returns invalid data, previously cached data is used when available and the interface displays a notice.

When all channels are selected, the application combines the three channel results. It removes duplicate records using the add-on ID, channel, release name and release version.

The available stable NVDA versions are retrieved separately from the directory listing at `NVDA_RELEASES_URL`. The application reads the `stable` directory entry to identify the current stable release and extracts regular version directory names in the `YYYY.MINOR` or `YYYY.MINOR.PATCH` format. This source is an HTML directory listing, not a documented JSON API. Changes to its markup may therefore affect version detection. The result is cached separately in `cache/nvda-releases.json` for 24 hours by default.

The default request timeout for both data sources is 12 seconds.

## Compatibility information

The minimum NVDA version is taken from the Store's `minNVDAVersion` metadata. The last-tested version is taken from `lastTestedVersion`.

The overview displays an annual compatibility boundary derived from a complete, valid `lastTestedVersion` value, for example `NVDA 2026.x`. This is a presentation of Store metadata, not the result of an independent compatibility test.

The compatibility filter uses both metadata fields. The minimum NVDA version must be equal to or lower than the selected version, and the year in the last-tested version must be equal to or higher than the selected version's year. Records with missing or invalid values for either field are excluded while a specific NVDA version is selected. Selecting **All versions** disables this compatibility filter. The displayed metadata does not guarantee that an add-on works correctly with every NVDA release in the indicated range.

## Project structure

- `index.php` — search, filtering, sorting and the add-on overview.
- `addon.php` — detail page for an individual add-on release.
- `config.php` — local configuration file; create it from `config.sample.php`.
- `config.sample.php` — example configuration distributed with the project.
- `includes/functions.php` — API requests, response validation, caching and shared presentation functions.
- `assets/style.css` — responsive layout and focus styling.
- `cache/` — runtime cache directory; direct HTTP access is denied by its `.htaccess` file.
- `tests/run.php` — automated checks for selected validation and compatibility functions.
- `.htaccess` — Apache rewrite and access-control rules.
- `SECURITY.md` — instructions for privately reporting suspected security vulnerabilities.

## Known limitations and deployment notes

- The interface is currently Dutch-only.
- The application includes NVDA-NL-specific branding, footer links and a link to the NVDA-NL add-on translation request form.
- Branding, language and organization-specific links are not configurable in this version.
- The NVDA release list is extracted from an HTML directory listing. Changes to its markup may require an update to the parser.
- Add-on metadata and compatibility declarations originate from the Add-on Store and are not independently verified by this application.
- Availability and freshness of displayed data depend on the upstream NV Access services and the local cache.
- The supplied access-control rules are for Apache 2.4 or later. A different web server needs equivalent rules to protect internal files and the cache directory.
- The HTTPS redirect in the root `.htaccess` must match the canonical hostname configured for your Apache virtual host.
- The application does not require a database or user accounts. The web server may still keep its normal access and error logs.

## Security

To report a suspected security vulnerability, follow the instructions in [SECURITY.md](SECURITY.md).

## Tests

The repository includes a small PHP test script. Create `config.php` from `config.sample.php` before running it, then run the following command from the application directory:

```sh
php tests/run.php
```

These checks cover selected response-validation and version-formatting behaviour. They do not test live upstream services, Apache configuration, deployment permissions, browser behaviour or screen-reader accessibility.

## License

This project is licensed under the **GNU General Public License, version 3.0 only** (GPL-3.0-only). See [LICENSE](LICENSE) for the complete license text.
