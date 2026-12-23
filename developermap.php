<?php
/**
 * Plugin Name: DeveloperMap
 * Description: Interactive image plans with polygon areas, property details, status colors and tooltips. No geographic maps or API keys required.
 * Version: 1.3.3
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Stevedesign
 * Author URI: https://stevedesign.com.pl/
 * Text Domain: developermap
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('ABSPATH') || exit;
define('DEVELOPERMAP_FREE_FILE', __FILE__);

// Load after standalone Pro so both editions can be installed safely.
add_action('plugins_loaded', 'stevedesign_developermap_free_boot', 30);
function stevedesign_developermap_free_boot() {
    if (class_exists('Plan_Lokali', false)) {
        return;
    }

    require_once __DIR__ . '/includes/class-developermap-storage.php';
    require_once __DIR__ . '/includes/class-developermap-free.php';
    require_once __DIR__ . '/includes/class-developermap-free-info.php';
    Stevedesign_DeveloperMap_Free::boot();
    Stevedesign_DeveloperMap_Free_Info::boot();
}
