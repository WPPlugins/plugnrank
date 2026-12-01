<?php

/**
 * Plugin Name:       PlugnRank
 * Plugin URI:        https://plugnrank.com
 * Description:       Mostra se o blog está conectado ao PlugnRank, encontra problemas na configuração e explica como corrigi-los.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            PlugnRank
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       plugnrank
 * Domain Path:       /languages
 */

declare(strict_types=1);

namespace PlugnRank;

if (! defined('ABSPATH')) {
    exit;
}

const VERSION = '0.1.0';
const PLUGIN_FILE = __FILE__;

require_once __DIR__ . '/includes/class-plugin.php';

Plugin::boot();
