<?php
/**
 * Uninstall Script
 *
 * @package Dynamic_Image_Resize
 */

// Exit if accessed directly or if uninstall not called from WordPress
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete plugin options
delete_option('dir_settings');

// Clean up all cached images
global $wpdb;
$wpdb->query(
    "DELETE FROM {$wpdb->options} 
     WHERE option_name LIKE '_transient_dir_%' 
     OR option_name LIKE '_transient_timeout_dir_%'"
);

// Optional: Clear any other plugin data
// If you want to keep settings and cache on uninstall, comment out the above code
