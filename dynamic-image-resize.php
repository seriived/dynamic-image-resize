<?php
/**
 * Plugin Name: Dynamic Image Resize
 * Plugin URI: https://example.com/dynamic-image-resize
 * Description: Smart image optimization built for Full Site Editing. Automatically handles featured images, aspect ratios, and focal points with server-side processing. Perfect for Twenty Twenty-Five and modern block themes!
 * Version: 1.2.0
 * Author: Seriived
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: dynamic-image-resize
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('DIR_VERSION', '1.2.0');
define('DIR_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('DIR_PLUGIN_URL', plugin_dir_url(__FILE__));
define('DIR_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('DIR_PLUGIN_FILE', __FILE__);

// Include helper functions
require_once DIR_PLUGIN_DIR . 'includes/functions.php';

// Include .htaccess manager (auto-configures server)
require_once DIR_PLUGIN_DIR . 'includes/htaccess-manager.php';

// Include server-side image processor
require_once DIR_PLUGIN_DIR . 'includes/image-processor.php';

// Include WordPress native function integration
require_once DIR_PLUGIN_DIR . 'includes/wordpress-integration.php';

// Include Gutenberg focal point picker (in admin/editor only)
if (is_admin()) {
    require_once DIR_PLUGIN_DIR . 'includes/gutenberg-integration.php';
    require_once DIR_PLUGIN_DIR . 'includes/media-library-integration.php';
}

// Include admin settings
if (is_admin()) {
    require_once DIR_PLUGIN_DIR . 'includes/class-admin-settings.php';
}

/**
 * Main Plugin Class
 */
class Dynamic_Image_Resize {

    /**
     * Instance of this class
     *
     * @var Dynamic_Image_Resize
     */
    private static $instance = null;

    /**
     * Default image quality
     *
     * @var int
     */
    private $image_quality;

    /**
     * Maximum allowed dimensions
     *
     * @var array
     */
    private $max_dimensions;

    /**
     * Cache duration in seconds
     *
     * @var int
     */
    private $cache_duration;

    /**
     * Get instance of the class
     *
     * @return Dynamic_Image_Resize
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->load_settings();
        $this->init_hooks();
        $this->load_textdomain();
    }
    
    /**
     * Load plugin textdomain for translations
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'dynamic-image-resize',
            false,
            dirname(DIR_PLUGIN_BASENAME) . '/languages'
        );
    }

    /**
     * Load settings
     */
    private function load_settings() {
        $defaults = [
            'image_quality' => 100,
            'max_width' => 4000,
            'max_height' => 4000,
            'cache_duration' => 30,
        ];
        
        $settings = get_option('dir_settings', $defaults);
        $settings = wp_parse_args($settings, $defaults);
        
        $this->image_quality = (int) $settings['image_quality'];
        $this->max_dimensions = [
            'width' => (int) $settings['max_width'],
            'height' => (int) $settings['max_height']
        ];
        $this->cache_duration = (int) $settings['cache_duration'] * DAY_IN_SECONDS;
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Handle image resizing - use 'init' hook with high priority
        add_action('init', [$this, 'handle_image_resize'], 1);
        
        // Set image quality
        add_filter('jpeg_quality', [$this, 'set_jpeg_quality']);
        add_filter('wp_editor_set_quality', [$this, 'set_editor_quality']);
        
        // Set preferred image editors
        add_filter('wp_image_editors', [$this, 'set_image_editors']);
        
        // Add settings link on plugins page
        add_filter('plugin_action_links_' . DIR_PLUGIN_BASENAME, [$this, 'add_settings_link']);
    }

    /**
     * Handle image resize request
     */
    public function handle_image_resize() {
        // Check if width and height parameters are present
        if (!isset($_GET['width']) || !isset($_GET['height'])) {
            return;
        }

        // Get the request URI
        $request_uri = $_SERVER['REQUEST_URI'];
        
        // Only process upload directory requests
        if (strpos($request_uri, 'wp-content/uploads') === false) {
            return;
        }
        
        // Check if this is an image file
        $path = parse_url($request_uri, PHP_URL_PATH);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $valid_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array($ext, $valid_extensions)) {
            return;
        }

        $width = (int) $_GET['width'];
        $height = (int) $_GET['height'];

        // Validate dimensions
        if ($width <= 0 || $height <= 0) {
            return;
        }

        // Check maximum dimensions
        if ($width > $this->max_dimensions['width'] || $height > $this->max_dimensions['height']) {
            wp_die(
                sprintf(
                    __('Requested dimensions exceed maximum allowed size (%dx%d)', 'dynamic-image-resize'),
                    $this->max_dimensions['width'],
                    $this->max_dimensions['height']
                ),
                400
            );
        }

        // Get focal point if provided (values between 0-100)
        $focal_x = isset($_GET['focal_x']) ? min(100, max(0, (float) $_GET['focal_x'])) : 50;
        $focal_y = isset($_GET['focal_y']) ? min(100, max(0, (float) $_GET['focal_y'])) : 50;

        $this->serve_dynamic_image($request_uri, $width, $height, $focal_x, $focal_y);
    }

    /**
     * Serve dynamically resized image
     *
     * @param string $request_uri Request URI
     * @param int    $width       Desired width
     * @param int    $height      Desired height
     * @param float  $focal_x     Focal point X (0-100, default 50 = center)
     * @param float  $focal_y     Focal point Y (0-100, default 50 = center)
     */
    private function serve_dynamic_image($request_uri, $width, $height, $focal_x = 50, $focal_y = 50) {
        $upload_dir = wp_get_upload_dir();
        
        // Parse the image path
        $image_path = $upload_dir['basedir'] . str_replace('wp-content/uploads', '', $request_uri);
        $image_path = strtok($image_path, "?");
        
        // Security: Prevent directory traversal
        $real_path = realpath($image_path);
        $real_upload_dir = realpath($upload_dir['basedir']);
        
        if ($real_path === false || strpos($real_path, $real_upload_dir) !== 0) {
            wp_die(__('Invalid image path', 'dynamic-image-resize'), 403);
        }

        // Check if file exists
        if (!file_exists($real_path)) {
            status_header(404);
            wp_die(__('Image not found', 'dynamic-image-resize'), 404);
        }

        // Verify it's an image file
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $mime_type = mime_content_type($real_path);
        
        if (!in_array($mime_type, $allowed_types)) {
            wp_die(__('Invalid file type', 'dynamic-image-resize'), 400);
        }

        // Generate cache key including focal point
        $cache_key = $this->get_cache_key($real_path, $width, $height, $focal_x, $focal_y);
        
        // Try to get cached image
        $cached_image = $this->get_cached_image($cache_key);
        
        if ($cached_image !== false) {
            $this->output_image($cached_image, $mime_type);
            exit;
        }

        // Create image editor
        $editor = wp_get_image_editor($real_path);
        
        if (is_wp_error($editor)) {
            wp_die(
                __('Error processing image: ', 'dynamic-image-resize') . $editor->get_error_message(),
                500
            );
        }

        // Get original image size
        $original_size = $editor->get_size();
        
        // Apply focal point crop
        $crop_result = $this->apply_focal_point_crop($editor, $original_size, $width, $height, $focal_x, $focal_y);
        
        if (is_wp_error($crop_result)) {
            wp_die(
                __('Error resizing image: ', 'dynamic-image-resize') . $crop_result->get_error_message(),
                500
            );
        }

        // Set quality
        $editor->set_quality($this->image_quality);

        // Get the resized image data
        ob_start();
        $stream_result = $editor->stream($mime_type);
        $image_data = ob_get_clean();

        if (is_wp_error($stream_result)) {
            wp_die(
                __('Error generating image: ', 'dynamic-image-resize') . $stream_result->get_error_message(),
                500
            );
        }

        // Cache the image
        $this->cache_image($cache_key, $image_data);

        // Output the image
        $this->output_image($image_data, $mime_type);
        exit;
    }

    /**
     * Apply focal point crop
     *
     * @param WP_Image_Editor $editor        Image editor instance
     * @param array          $original_size Original image dimensions
     * @param int            $width         Target width
     * @param int            $height        Target height
     * @param float          $focal_x       Focal point X (0-100)
     * @param float          $focal_y       Focal point Y (0-100)
     * @return bool|WP_Error
     */
    private function apply_focal_point_crop($editor, $original_size, $width, $height, $focal_x, $focal_y) {
        $orig_width = $original_size['width'];
        $orig_height = $original_size['height'];
        
        // Debug logging (disable in production)
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log(sprintf(
                'DIR: Focal point crop - Original: %dx%d, Target: %dx%d, Focal: %.1f,%.1f',
                $orig_width, $orig_height, $width, $height, $focal_x, $focal_y
            ));
        }
        
        // Calculate aspect ratios
        $target_ratio = $width / $height;
        $orig_ratio = $orig_width / $orig_height;
        
        // Determine crop dimensions
        if ($orig_ratio > $target_ratio) {
            // Image is wider - crop width
            $crop_height = $orig_height;
            $crop_width = $orig_height * $target_ratio;
        } else {
            // Image is taller - crop height
            $crop_width = $orig_width;
            $crop_height = $orig_width / $target_ratio;
        }
        
        // Calculate focal point position in pixels
        $focal_x_px = ($focal_x / 100) * $orig_width;
        $focal_y_px = ($focal_y / 100) * $orig_height;
        
        // Debug logging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('=== DIR: FOCAL POINT CROP DEBUG ===');
            error_log("Original image: {$orig_width}x{$orig_height}");
            error_log("Target size: {$width}x{$height}");
            error_log("Focal point: {$focal_x}%, {$focal_y}%");
            error_log("Focal point pixels: {$focal_x_px}px, {$focal_y_px}px");
            error_log("Crop dimensions: {$crop_width}x{$crop_height}");
        }
        
        // Calculate crop position centered on focal point
        $crop_x = $focal_x_px - ($crop_width / 2);
        $crop_y = $focal_y_px - ($crop_height / 2);
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log("Crop position BEFORE clamping: X={$crop_x}, Y={$crop_y}");
        }
        
        // Ensure crop stays within image boundaries
        if ($crop_x < 0) {
            $crop_x = 0;
        } elseif ($crop_x + $crop_width > $orig_width) {
            $crop_x = $orig_width - $crop_width;
        }
        
        if ($crop_y < 0) {
            $crop_y = 0;
        } elseif ($crop_y + $crop_height > $orig_height) {
            $crop_y = $orig_height - $crop_height;
        }
        
        // Debug logging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log("Crop position AFTER clamping: X={$crop_x}, Y={$crop_y}");
            error_log(sprintf(
                'DIR: Final crop region - X: %.0f, Y: %.0f, W: %.0f, H: %.0f',
                $crop_x, $crop_y, $crop_width, $crop_height
            ));
            error_log('=================================');
        }
        
        // Crop the image
        $crop_result = $editor->crop(
            round($crop_x),
            round($crop_y),
            round($crop_width),
            round($crop_height),
            $width,
            $height
        );
        
        return $crop_result;
    }

    /**
     * Output image with proper headers
     *
     * @param string $image_data Image binary data
     * @param string $mime_type  MIME type
     */
    private function output_image($image_data, $mime_type) {
        // Set caching headers
        $expires = 60 * 60 * 24 * 30; // 30 days
        header('Content-Type: ' . $mime_type);
        header('Cache-Control: public, max-age=' . $expires);
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + $expires) . ' GMT');
        header('Content-Length: ' . strlen($image_data));
        
        // Debug header to verify dynamic processing path in browser devtools
        if (defined('WP_DEBUG') && WP_DEBUG) {
            header('X-DIR-Processed: dynamic-image-resize');
        }
        
        echo $image_data;
    }

    /**
     * Generate cache key
     *
     * @param string $path    Image path
     * @param int    $width   Width
     * @param int    $height  Height
     * @param float  $focal_x Focal point X
     * @param float  $focal_y Focal point Y
     * @return string
     */
    private function get_cache_key($path, $width, $height, $focal_x = 50, $focal_y = 50) {
        return 'dir_' . md5($path . $width . $height . $focal_x . $focal_y . filemtime($path));
    }

    /**
     * Get cached image
     *
     * @param string $key Cache key
     * @return string|false
     */
    private function get_cached_image($key) {
        return get_transient($key);
    }

    /**
     * Cache image data
     *
     * @param string $key  Cache key
     * @param string $data Image data
     */
    private function cache_image($key, $data) {
        set_transient($key, $data, $this->cache_duration);
    }

    /**
     * Set JPEG quality
     *
     * @return int
     */
    public function set_jpeg_quality() {
        return $this->image_quality;
    }

    /**
     * Set editor quality
     *
     * @return int
     */
    public function set_editor_quality() {
        return $this->image_quality;
    }

    /**
     * Set preferred image editors
     *
     * @param array $editors Available editors
     * @return array
     */
    public function set_image_editors($editors) {
        // Prefer ImageMagick over GD for better quality
        return ['WP_Image_Editor_Imagick', 'WP_Image_Editor_GD'];
    }

    /**
     * Add settings link on plugins page
     *
     * @param array $links Existing links
     * @return array
     */
    public function add_settings_link($links) {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            admin_url('options-general.php?page=dynamic-image-resize'),
            __('Settings', 'dynamic-image-resize')
        );
        array_unshift($links, $settings_link);
        return $links;
    }
}

/**
 * Initialize the plugin
 */
function dynamic_image_resize_init() {
    return Dynamic_Image_Resize::get_instance();
}

// Start the plugin
add_action('plugins_loaded', 'dynamic_image_resize_init');

/**
 * Activation hook
 */
register_activation_hook(__FILE__, function() {
    // Add rewrite rules for image processing
    add_rewrite_rule(
        '^wp-content/uploads/(.+)\.(jpg|jpeg|png|gif|webp)$',
        'index.php?dir_image=$matches[1].$matches[2]',
        'top'
    );
    
    // Flush rewrite rules
    flush_rewrite_rules();
    
    // Try to update .htaccess for Apache servers
    dir_maybe_update_htaccess();
});

/**
 * Maybe update .htaccess with image processing rules
 */
function dir_maybe_update_htaccess() {
    if (!function_exists('insert_with_markers')) {
        require_once ABSPATH . 'wp-admin/includes/misc.php';
    }
    
    $htaccess_file = ABSPATH . '.htaccess';
    
    // Only for Apache servers with writable .htaccess
    if (!file_exists($htaccess_file) || !is_writable($htaccess_file)) {
        return;
    }
    
    $rules = [
        '<IfModule mod_rewrite.c>',
        'RewriteEngine On',
        'RewriteBase /',
        '',
        '# Dynamic Image Resize - intercept image requests with query parameters',
        'RewriteCond %{REQUEST_URI} ^/wp-content/uploads/.*\.(jpg|jpeg|png|gif|webp)$ [NC]',
        'RewriteCond %{QUERY_STRING} width=[0-9]+',
        'RewriteCond %{QUERY_STRING} height=[0-9]+',
        'RewriteRule .* /index.php?dir_intercept=1 [QSA,L]',
        '</IfModule>',
    ];
    
    insert_with_markers($htaccess_file, 'Dynamic Image Resize', $rules);
}

/**
 * Deactivation hook
 */
register_deactivation_hook(__FILE__, function() {
    // Clean up transients
    global $wpdb;
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_dir_%'");
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_dir_%'");
    
    // Remove .htaccess rules
    if (!function_exists('insert_with_markers')) {
        require_once ABSPATH . 'wp-admin/includes/misc.php';
    }
    
    $htaccess_file = ABSPATH . '.htaccess';
    if (file_exists($htaccess_file) && is_writable($htaccess_file)) {
        insert_with_markers($htaccess_file, 'Dynamic Image Resize', []);
    }
    
    flush_rewrite_rules();
});
