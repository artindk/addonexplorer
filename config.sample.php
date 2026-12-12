<?php
declare(strict_types=1);

/*
 * Example configuration for NVDA Add-on Explorer.
 *
 * Copy this file to config.php and adjust the values for your installation.
 * Do not commit your local config.php file.
 */

const APP_TITLE = 'NVDA-NL Add-onverkenner';

/*
 * Directory used for cached Add-on Store responses and the NVDA release list.
 * The PHP process must be able to create and write files in this directory.
 */
const CACHE_DIR = __DIR__ . '/cache';

/* Add-on Store channel cache lifetime: 6 hours. */
const CACHE_TTL = 21600;

/* Stable NVDA release list cache lifetime: 24 hours. */
const NVDA_RELEASES_CACHE_TTL = 86400;

/* Timeout for external HTTPS requests, in seconds. */
const API_TIMEOUT = 12;

/* Official NVDA download archive directory listing. */
const NVDA_RELEASES_URL = 'https://download.nvaccess.org/releases/';

/*
 * Official NV Access Add-on Store JSON endpoints.
 * The supplied endpoints return the Dutch-language Store data.
 */
const API_ENDPOINTS = [
    'stable' => 'https://addonstore.nvaccess.org/nl/stable/latest.json',
    'beta' => 'https://addonstore.nvaccess.org/nl/beta/latest.json',
    'dev' => 'https://addonstore.nvaccess.org/nl/dev/latest.json',
];
