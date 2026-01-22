<?php
/**
 * Server-Side Image Processing with Focal Point
 * 
 * Handles dynamic image resizing with intelligent focal point cropping
 * 
 * @package Dynamic_Image_Resize
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class for server-side image processing
 */
class DIR_Image_Processor {
    
    /**
     * Cache directory
     */
    private static $cache_dir = null;
    
    /**
     * Initialize
     */
    public static function init() {
        // Hook into WordPress image processing
        add_filter('wp_get_attachment_url', [__CLASS__, 'process_image_url'], 10, 2);
        
        // Handle direct image requests
        add_action('template_redirect', [__CLASS__, 'handle_image_request'], 1);
        
        // Set up cache directory
        self::setup_cache_dir();
    }
    
    /**
     * Set up cache directory
     */
    private static function setup_cache_dir() {
        $upload_dir = wp_upload_dir();
        self::$cache_dir = $upload_dir['basedir'] . '/dynamic-image-cache';
        
        if (!file_exists(self::$cache_dir)) {
            wp_mkdir_p(self::$cache_dir);
            
            // Add .htaccess for protection
            $htaccess = self::$cache_dir . '/.htaccess';
            if (!file_exists($htaccess)) {
                file_put_contents($htaccess, "# Prevent direct access to cache\n<Files *>\n    Order Deny,Allow\n    Allow from all\n</Files>");
            }
        }
    }
    
    /**
     * Process image URL - check if we need to generate a resized version
     */
    public static function process_image_url($url, $attachment_id) {
        // Only process if query parameters are present
        if (strpos($url, '?') === false) {
            return $url;
        }
        
        // Parse parameters
        $parts = parse_url($url);
        if (!isset($parts['query'])) {
            return $url;
        }
        
        parse_str($parts['query'], $params);
        
        // Check if we have resize parameters
        if (!isset($params['width']) || !isset($params['height'])) {
            return $url;
        }
        
        // Generate cached version
        $cached_url = self::get_or_create_cached_image($attachment_id, $params);
        
        return $cached_url ? $cached_url : $url;
    }
    
    /**
     * Handle direct image requests with parameters
     */
    public static function handle_image_request() {
        // Check if this is an image request with parameters
        $request_uri = $_SERVER['REQUEST_URI'];
        
        // Debug logging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('DIR: Checking request: ' . $request_uri);
        }
        
        // Only process image requests with query parameters
        if (strpos($request_uri, '?') === false) {
            return;
        }
        
        // Check if it's an image file
        if (!preg_match('/\.(jpe?g|png|gif|webp)(\?|$)/i', $request_uri)) {
            return;
        }
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('DIR: Image request detected: ' . $request_uri);
        }
        
        // Parse URL
        $parsed = parse_url($request_uri);
        if (!isset($parsed['query'])) {
            return;
        }
        
        parse_str($parsed['query'], $params);
        
        // Check if we have resize parameters
        if (!isset($params['width']) || !isset($params['height'])) {
            return;
        }
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('DIR: Has width/height params, processing...');
        }
        
        // Get the file path
        $upload_dir = wp_upload_dir();
        $file_path = str_replace('?' . $parsed['query'], '', $request_uri);
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('DIR: File path: ' . $file_path);
            error_log('DIR: Base URL: ' . $upload_dir['baseurl']);
        }
        
        // Find attachment ID from URL
        $full_url = $upload_dir['baseurl'] . $file_path;
        $attachment_id = attachment_url_to_postid($full_url);
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('DIR: Full URL: ' . $full_url);
            error_log('DIR: Attachment ID: ' . $attachment_id);
        }
        
        if (!$attachment_id) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('DIR: Could not find attachment ID, exiting');
            }
            return;
        }
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('DIR: Generating cached image...');
        }
        
        // Generate and serve the image
        $cached_file = self::generate_cached_image($attachment_id, $params);
        
        if ($cached_file && file_exists($cached_file)) {
            self::serve_image($cached_file);
            exit;
        }
    }
    
    /**
     * Get or create cached image
     */
    private static function get_or_create_cached_image($attachment_id, $params) {
        $width = absint($params['width']);
        $height = absint($params['height']);
        $focal_x = isset($params['focal_x']) ? floatval($params['focal_x']) : 50;
        $focal_y = isset($params['focal_y']) ? floatval($params['focal_y']) : 50;
        
        // Generate cache key
        $cache_key = self::generate_cache_key($attachment_id, $width, $height, $focal_x, $focal_y);
        
        // Check if cached version exists
        $cached_file = self::$cache_dir . '/' . $cache_key;
        
        if (file_exists($cached_file)) {
            // Return cached URL
            $upload_dir = wp_upload_dir();
            return str_replace($upload_dir['basedir'], $upload_dir['baseurl'], $cached_file);
        }
        
        // Generate new cached image
        $cached_file = self::generate_cached_image($attachment_id, $params);
        
        if ($cached_file) {
            $upload_dir = wp_upload_dir();
            return str_replace($upload_dir['basedir'], $upload_dir['baseurl'], $cached_file);
        }
        
        return false;
    }
    
    /**
     * Generate cached image
     */
    private static function generate_cached_image($attachment_id, $params) {
        $width = absint($params['width']);
        $height = absint($params['height']);
        $focal_x = isset($params['focal_x']) ? floatval($params['focal_x']) : 50;
        $focal_y = isset($params['focal_y']) ? floatval($params['focal_y']) : 50;
        
        // Get original file path
        $original_file = get_attached_file($attachment_id);
        
        if (!$original_file || !file_exists($original_file)) {
            return false;
        }
        
        // Generate cache key and path
        $cache_key = self::generate_cache_key($attachment_id, $width, $height, $focal_x, $focal_y);
        $cached_file = self::$cache_dir . '/' . $cache_key;
        
        // Check if already exists
        if (file_exists($cached_file)) {
            return $cached_file;
        }
        
        // Generate the resized image with focal point
        $result = self::resize_image_with_focal_point(
            $original_file,
            $cached_file,
            $width,
            $height,
            $focal_x,
            $focal_y
        );
        
        if ($result) {
            return $cached_file;
        }
        
        return false;
    }
    
    /**
     * Resize image with focal point using GD or Imagick
     */
    private static function resize_image_with_focal_point($source_file, $dest_file, $width, $height, $focal_x, $focal_y) {
        // Try Imagick first (better quality)
        if (extension_loaded('imagick')) {
            return self::resize_with_imagick($source_file, $dest_file, $width, $height, $focal_x, $focal_y);
        }
        
        // Fall back to GD
        if (extension_loaded('gd')) {
            return self::resize_with_gd($source_file, $dest_file, $width, $height, $focal_x, $focal_y);
        }
        
        return false;
    }
    
    /**
     * Resize with Imagick (better quality)
     */
    private static function resize_with_imagick($source_file, $dest_file, $width, $height, $focal_x, $focal_y) {
        try {
            $image = new Imagick($source_file);
            
            // Get original dimensions
            $orig_width = $image->getImageWidth();
            $orig_height = $image->getImageHeight();
            
            // Calculate crop position based on focal point
            $crop_info = self::calculate_crop_position(
                $orig_width,
                $orig_height,
                $width,
                $height,
                $focal_x,
                $focal_y
            );
            
            // Resize to fit the larger dimension first
            if ($crop_info['scale_width'] != $orig_width || $crop_info['scale_height'] != $orig_height) {
                $image->resizeImage(
                    $crop_info['scale_width'],
                    $crop_info['scale_height'],
                    Imagick::FILTER_LANCZOS,
                    1
                );
            }
            
            // Crop to final size
            $image->cropImage(
                $width,
                $height,
                $crop_info['crop_x'],
                $crop_info['crop_y']
            );
            
            // Set quality
            $image->setImageCompressionQuality(85);
            
            // Save
            $image->writeImage($dest_file);
            $image->clear();
            $image->destroy();
            
            return true;
            
        } catch (Exception $e) {
            error_log('DIR: Imagick error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Resize with GD
     */
    private static function resize_with_gd($source_file, $dest_file, $width, $height, $focal_x, $focal_y) {
        // Get image info
        $info = getimagesize($source_file);
        if (!$info) {
            return false;
        }
        
        list($orig_width, $orig_height, $type) = $info;
        
        // Create source image
        switch ($type) {
            case IMAGETYPE_JPEG:
                $source_image = imagecreatefromjpeg($source_file);
                break;
            case IMAGETYPE_PNG:
                $source_image = imagecreatefrompng($source_file);
                break;
            case IMAGETYPE_GIF:
                $source_image = imagecreatefromgif($source_file);
                break;
            case IMAGETYPE_WEBP:
                if (function_exists('imagecreatefromwebp')) {
                    $source_image = imagecreatefromwebp($source_file);
                } else {
                    return false;
                }
                break;
            default:
                return false;
        }
        
        if (!$source_image) {
            return false;
        }
        
        // Calculate crop position
        $crop_info = self::calculate_crop_position(
            $orig_width,
            $orig_height,
            $width,
            $height,
            $focal_x,
            $focal_y
        );
        
        // Create destination image
        $dest_image = imagecreatetruecolor($width, $height);
        
        // Preserve transparency for PNG/GIF
        if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_GIF) {
            imagealphablending($dest_image, false);
            imagesavealpha($dest_image, true);
            $transparent = imagecolorallocatealpha($dest_image, 255, 255, 255, 127);
            imagefilledrectangle($dest_image, 0, 0, $width, $height, $transparent);
        }
        
        // Resize and crop
        imagecopyresampled(
            $dest_image,
            $source_image,
            0, 0,
            $crop_info['crop_x'], $crop_info['crop_y'],
            $width, $height,
            $crop_info['crop_width'], $crop_info['crop_height']
        );
        
        // Save
        $result = false;
        switch ($type) {
            case IMAGETYPE_JPEG:
                $result = imagejpeg($dest_image, $dest_file, 85);
                break;
            case IMAGETYPE_PNG:
                $result = imagepng($dest_image, $dest_file, 8);
                break;
            case IMAGETYPE_GIF:
                $result = imagegif($dest_image, $dest_file);
                break;
            case IMAGETYPE_WEBP:
                if (function_exists('imagewebp')) {
                    $result = imagewebp($dest_image, $dest_file, 85);
                }
                break;
        }
        
        // Clean up
        imagedestroy($source_image);
        imagedestroy($dest_image);
        
        return $result;
    }
    
    /**
     * Calculate crop position based on focal point
     * 
     * This is the MAGIC that makes focal point work!
     */
    private static function calculate_crop_position($orig_width, $orig_height, $target_width, $target_height, $focal_x, $focal_y) {
        // Calculate aspect ratios
        $orig_ratio = $orig_width / $orig_height;
        $target_ratio = $target_width / $target_height;
        
        // Determine scale to cover the target size
        if ($orig_ratio > $target_ratio) {
            // Image is wider - scale by height
            $scale_height = $target_height;
            $scale_width = round($target_height * $orig_ratio);
        } else {
            // Image is taller - scale by width
            $scale_width = $target_width;
            $scale_height = round($target_width / $orig_ratio);
        }
        
        // Calculate focal point position in scaled image
        $focal_point_x = ($focal_x / 100) * $scale_width;
        $focal_point_y = ($focal_y / 100) * $scale_height;
        
        // Calculate crop position to center the focal point
        $crop_x = $focal_point_x - ($target_width / 2);
        $crop_y = $focal_point_y - ($target_height / 2);
        
        // Ensure crop doesn't go outside image bounds
        $crop_x = max(0, min($crop_x, $scale_width - $target_width));
        $crop_y = max(0, min($crop_y, $scale_height - $target_height));
        
        return [
            'scale_width' => $scale_width,
            'scale_height' => $scale_height,
            'crop_x' => round($crop_x),
            'crop_y' => round($crop_y),
            'crop_width' => $target_width,
            'crop_height' => $target_height
        ];
    }
    
    /**
     * Generate cache key
     */
    private static function generate_cache_key($attachment_id, $width, $height, $focal_x, $focal_y) {
        $original_file = get_attached_file($attachment_id);
        $file_time = file_exists($original_file) ? filemtime($original_file) : 0;
        
        $key = sprintf(
            '%d-%dx%d-f%d-%d-%d',
            $attachment_id,
            $width,
            $height,
            round($focal_x),
            round($focal_y),
            $file_time
        );
        
        $ext = pathinfo($original_file, PATHINFO_EXTENSION);
        
        return $key . '.' . $ext;
    }
    
    /**
     * Serve image file
     */
    private static function serve_image($file_path) {
        $info = getimagesize($file_path);
        if (!$info) {
            return;
        }
        
        $mime_type = $info['mime'];
        
        // Set headers
        header('Content-Type: ' . $mime_type);
        header('Content-Length: ' . filesize($file_path));
        header('Cache-Control: public, max-age=31536000');
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 31536000) . ' GMT');
        if (defined('WP_DEBUG') && WP_DEBUG) {
            header('X-DIR-Processed: image-processor');
            header('X-DIR-Cache: file');
        }
        
        // Output file
        readfile($file_path);
    }
    
    /**
     * Clear cache
     */
    public static function clear_cache($attachment_id = null) {
        if ($attachment_id) {
            // Clear specific image cache
            $pattern = self::$cache_dir . '/' . $attachment_id . '-*';
            $files = glob($pattern);
            
            foreach ($files as $file) {
                if (file_exists($file)) {
                    unlink($file);
                }
            }
        } else {
            // Clear entire cache
            $files = glob(self::$cache_dir . '/*');
            
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
        
        return true;
    }
}

// Initialize
DIR_Image_Processor::init();