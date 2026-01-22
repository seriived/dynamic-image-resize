<?php
/**
 * Gutenberg Focal Point Picker Integration
 * 
 * Adds visual focal point picker to Image blocks in Gutenberg
 * 
 * @package Dynamic_Image_Resize
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class for Gutenberg integration
 */
class DIR_Gutenberg_Integration {
    
    /**
     * Initialize
     */
    public static function init() {
        // Enqueue editor assets
        add_action('enqueue_block_editor_assets', [__CLASS__, 'enqueue_editor_assets']);
        // Enqueue styles into both front-end and editor iframe
        add_action('enqueue_block_assets', [__CLASS__, 'enqueue_block_assets_styles']);
        
        // AJAX endpoints
        add_action('wp_ajax_dir_save_focal_point', [__CLASS__, 'ajax_save_focal_point']);
        add_action('wp_ajax_dir_get_focal_point', [__CLASS__, 'ajax_get_focal_point']);
        
        // Add debug logging
        add_action('admin_footer', [__CLASS__, 'debug_output']);
    }
    
    /**
     * Enqueue block editor assets
     */
    public static function enqueue_editor_assets() {
        // Only on block editor screen
        if (!function_exists('get_current_screen')) {
            error_log('DIR: get_current_screen not available');
            return;
        }
        
        $screen = get_current_screen();
        if (!$screen || !$screen->is_block_editor()) {
            error_log('DIR: Not block editor screen');
            return;
        }
        
        error_log('DIR: Enqueueing scripts on block editor');
        
        // Enqueue JavaScript
        wp_enqueue_script(
            'dir-gutenberg-focal-point',
            DIR_PLUGIN_URL . 'assets/js/gutenberg-focal-point.js',
            [
                'wp-dom-ready',
                'wp-blocks',
                'wp-element', 
                'wp-components',
                'wp-block-editor',
                'wp-editor',
                'wp-compose',
                'wp-data',
                'wp-hooks',
                'wp-i18n'
            ],
            DIR_VERSION . '-' . time(), // Force reload during development
            true  // Load in footer to ensure editor is fully booted
        );
        
        error_log('DIR: Script enqueued: ' . DIR_PLUGIN_URL . 'assets/js/gutenberg-focal-point.js');
        
        // Pass data to JavaScript IMMEDIATELY AFTER enqueue
        wp_localize_script('dir-gutenberg-focal-point', 'dirGutenberg', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dir_focal_point_nonce'),
            'pluginUrl' => DIR_PLUGIN_URL,
            'debug' => WP_DEBUG,
            'version' => DIR_VERSION,
            'i18n' => [
                'title' => __('Focal Point', 'dynamic-image-resize'),
                'description' => __('Set where the important part of the image is located', 'dynamic-image-resize'),
                'reset' => __('Reset to Center', 'dynamic-image-resize'),
                'save' => __('Save Focal Point', 'dynamic-image-resize'),
                'saved' => __('Focal point saved!', 'dynamic-image-resize'),
                'error' => __('Error saving focal point', 'dynamic-image-resize'),
                'loading' => __('Loading...', 'dynamic-image-resize'),
            ]
        ]);
        
        error_log('DIR: Localized script data');
        
        // Add inline script to ensure dirGutenberg is available
        wp_add_inline_script(
            'dir-gutenberg-focal-point',
            'console.log("🔧 DIR: Inline script loaded");
            if (typeof dirGutenberg === "undefined") {
                console.error("❌ DIR: dirGutenberg still not defined after inline script!");
            } else {
                console.log("✅ DIR: dirGutenberg is available:", dirGutenberg);
            }',
            'before'
        );
        
        // Styles are enqueued via enqueue_block_assets so they load into the editor iframe correctly
    }

    /**
     * Enqueue styles for both front-end and editor (iframe-safe)
     */
    public static function enqueue_block_assets_styles() {
        wp_enqueue_style(
            'dir-gutenberg-focal-point',
            DIR_PLUGIN_URL . 'assets/css/gutenberg-focal-point.css',
            [],
            DIR_VERSION . '-' . time()
        );
    }
    
    /**
     * Debug output in admin footer
     */
    public static function debug_output() {
        if (!function_exists('get_current_screen')) {
            return;
        }
        
        $screen = get_current_screen();
        if (!$screen || !$screen->is_block_editor()) {
            return;
        }
        
        ?>
        <script>
        console.log('=== 🎯 DIR Plugin Debug Info ===');
        console.log('Plugin loaded:', typeof dirGutenberg !== 'undefined');
        console.log('WordPress:', typeof window.wp !== 'undefined');
        console.log('wp.hooks:', (typeof window.wp !== 'undefined' && typeof window.wp.hooks !== 'undefined'));
        console.log('wp.compose:', (typeof window.wp !== 'undefined' && typeof window.wp.compose !== 'undefined'));
        console.log('wp.components:', (typeof window.wp !== 'undefined' && typeof window.wp.components !== 'undefined'));
        console.log('wp.blockEditor:', (typeof window.wp !== 'undefined' && typeof window.wp.blockEditor !== 'undefined'));
        console.log('wp.element:', (typeof window.wp !== 'undefined' && typeof window.wp.element !== 'undefined'));
        
        if (typeof dirGutenberg !== 'undefined') {
            console.log('AJAX URL:', dirGutenberg.ajaxUrl);
            console.log('Nonce:', dirGutenberg.nonce);
            console.log('Version:', dirGutenberg.version);
        } else {
            console.error('❌ dirGutenberg not defined! Script not loaded properly.');
        }
        
        if (typeof window.wp !== 'undefined' && window.wp.hooks) {
            console.log('Checking for registered filters...');
            setTimeout(function() {
                try {
                    var hooks = window.wp.hooks;
                    if (hooks.filters && hooks.filters['editor.BlockEdit']) {
                        console.log('✅ editor.BlockEdit filters found:', hooks.filters['editor.BlockEdit'].length, 'filters registered');
                        
                        // Check if our specific filter is there
                        var allFilters = hooks.filters['editor.BlockEdit'];
                        var foundOurs = false;
                        for (var i = 0; i < allFilters.length; i++) {
                            if (allFilters[i] && allFilters[i].namespace === 'dir/with-focal-point-control') {
                                foundOurs = true;
                                console.log('✅ Our filter IS registered!', allFilters[i]);
                                break;
                            }
                        }
                        
                        if (!foundOurs) {
                            console.warn('⚠️ Our filter NOT found in registered filters');
                        }
                    } else {
                        console.error('❌ No editor.BlockEdit filters registered');
                    }
                } catch (error) {
                    console.error('❌ Error checking filters:', error);
                }
            }, 1000);
        }
        console.log('=== End Debug Info ===');
        </script>
        <?php
    }
    
    /**
     * AJAX handler to save focal point
     */
    public static function ajax_save_focal_point() {
        error_log('=== DIR: Save Focal Point AJAX Called ===');
        error_log('POST data: ' . print_r($_POST, true));
        
        check_ajax_referer('dir_focal_point_nonce', 'nonce');
        
        if (!current_user_can('upload_files')) {
            error_log('DIR: Permission denied');
            wp_send_json_error('Insufficient permissions');
        }
        
        $attachment_id = isset($_POST['attachment_id']) ? absint($_POST['attachment_id']) : 0;
        $focal_x = isset($_POST['focal_x']) ? min(100, max(0, floatval($_POST['focal_x']))) : 50;
        $focal_y = isset($_POST['focal_y']) ? min(100, max(0, floatval($_POST['focal_y']))) : 50;
        
        error_log("DIR: Attachment ID: $attachment_id, Focal: $focal_x, $focal_y");
        
        if (!$attachment_id) {
            error_log('DIR: Invalid attachment ID');
            wp_send_json_error('Invalid attachment ID');
        }
        
        // Save focal point
        $result = dir_set_focal_point($attachment_id, $focal_x, $focal_y);
        
        error_log("DIR: Save result: " . ($result ? 'SUCCESS' : 'FAILED'));
        
        if ($result) {
            // Verify it was saved
            $saved = get_post_meta($attachment_id, '_focal_point', true);
            error_log("DIR: Verified saved value: " . print_r($saved, true));
            
            wp_send_json_success([
                'focal_x' => $focal_x,
                'focal_y' => $focal_y,
                'message' => __('Focal point saved successfully', 'dynamic-image-resize')
            ]);
        } else {
            error_log('DIR: Failed to save focal point');
            wp_send_json_error('Failed to save focal point');
        }
    }
    
    /**
     * AJAX handler to get focal point
     */
    public static function ajax_get_focal_point() {
        check_ajax_referer('dir_focal_point_nonce', 'nonce');
        
        if (!current_user_can('upload_files')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $attachment_id = isset($_GET['attachment_id']) ? absint($_GET['attachment_id']) : 0;
        
        if (!$attachment_id) {
            wp_send_json_error('Invalid attachment ID');
        }
        
        // Get focal point
        $focal_point = dir_get_focal_point($attachment_id);
        
        if ($focal_point) {
            wp_send_json_success($focal_point);
        } else {
            wp_send_json_success(['x' => 50, 'y' => 50]); // Default to center
        }
    }
}

// Initialize
DIR_Gutenberg_Integration::init();
