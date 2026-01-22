<?php
/**
 * Helper Functions
 *
 * @package Dynamic_Image_Resize
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get a resized image URL
 *
 * @param string $url     Original image URL
 * @param int    $width   Desired width
 * @param int    $height  Desired height
 * @param float  $focal_x Focal point X (0-100, default 50 = center)
 * @param float  $focal_y Focal point Y (0-100, default 50 = center)
 * @return string Resized image URL
 */
function dir_get_resized_image_url($url, $width, $height, $focal_x = null, $focal_y = null) {
    if (empty($url) || $width <= 0 || $height <= 0) {
        return $url;
    }

    $args = [
        'width' => absint($width),
        'height' => absint($height)
    ];
    
    // Always add focal point (default to center if not specified)
    $args['focal_x'] = $focal_x !== null ? min(100, max(0, (float) $focal_x)) : 50;
    $args['focal_y'] = $focal_y !== null ? min(100, max(0, (float) $focal_y)) : 50;

    return add_query_arg($args, $url);
}

/**
 * Get a resized attachment image URL
 *
 * @param int   $attachment_id Attachment ID
 * @param int   $width         Desired width
 * @param int   $height        Desired height
 * @param float $focal_x       Focal point X (0-100, default from meta or 50)
 * @param float $focal_y       Focal point Y (0-100, default from meta or 50)
 * @return string|false Resized image URL or false on failure
 */
function dir_get_attachment_image_url($attachment_id, $width, $height, $focal_x = null, $focal_y = null) {
    $url = wp_get_attachment_url($attachment_id);
    
    if (!$url) {
        return false;
    }
    
    // Get focal point from attachment meta if not specified
    if ($focal_x === null || $focal_y === null) {
        $focal_point = get_post_meta($attachment_id, '_focal_point', true);
        if ($focal_point && is_array($focal_point)) {
            $focal_x = $focal_x ?? ($focal_point['x'] ?? null);
            $focal_y = $focal_y ?? ($focal_point['y'] ?? null);
        }
    }

    return dir_get_resized_image_url($url, $width, $height, $focal_x, $focal_y);
}

/**
 * Display a resized attachment image
 *
 * @param int    $attachment_id Attachment ID
 * @param int    $width         Desired width
 * @param int    $height        Desired height
 * @param array  $attr          Additional image attributes
 * @param float  $focal_x       Focal point X (0-100, optional)
 * @param float  $focal_y       Focal point Y (0-100, optional)
 * @return string Image HTML
 */
function dir_get_attachment_image($attachment_id, $width, $height, $attr = [], $focal_x = null, $focal_y = null) {
    $url = dir_get_attachment_image_url($attachment_id, $width, $height, $focal_x, $focal_y);
    
    if (!$url) {
        return '';
    }

    $default_attr = [
        'src' => $url,
        'width' => $width,
        'height' => $height,
        'alt' => trim(strip_tags(get_post_meta($attachment_id, '_wp_attachment_image_alt', true))),
    ];

    $attr = wp_parse_args($attr, $default_attr);
    
    $html = '<img';
    foreach ($attr as $name => $value) {
        $html .= sprintf(' %s="%s"', $name, esc_attr($value));
    }
    $html .= '>';

    return $html;
}

/**
 * Echo a resized attachment image
 *
 * @param int   $attachment_id Attachment ID
 * @param int   $width         Desired width
 * @param int   $height        Desired height
 * @param array $attr          Additional image attributes
 * @param float $focal_x       Focal point X (0-100, optional)
 * @param float $focal_y       Focal point Y (0-100, optional)
 */
function dir_the_attachment_image($attachment_id, $width, $height, $attr = [], $focal_x = null, $focal_y = null) {
    echo dir_get_attachment_image($attachment_id, $width, $height, $attr, $focal_x, $focal_y);
}

/**
 * Get responsive image srcset for an attachment
 *
 * @param int   $attachment_id Attachment ID
 * @param array $sizes         Array of sizes [width => height]
 * @return string Srcset attribute value
 */
function dir_get_responsive_srcset($attachment_id, $sizes = []) {
    $url = wp_get_attachment_url($attachment_id);
    
    if (!$url || empty($sizes)) {
        return '';
    }

    $srcset = [];
    foreach ($sizes as $width => $height) {
        $resized_url = dir_get_resized_image_url($url, $width, $height);
        $srcset[] = sprintf('%s %dw', esc_url($resized_url), $width);
    }

    return implode(', ', $srcset);
}

/**
 * Get a picture element with responsive sources
 *
 * @param int   $attachment_id Attachment ID
 * @param array $sources       Array of sources with media queries
 *                             Example: [
 *                                 ['media' => '(min-width: 1200px)', 'width' => 1200, 'height' => 800],
 *                                 ['media' => '(min-width: 768px)', 'width' => 800, 'height' => 600],
 *                             ]
 * @param int   $fallback_width  Fallback image width
 * @param int   $fallback_height Fallback image height
 * @param array $img_attr        Additional image attributes
 * @return string Picture element HTML
 */
function dir_get_picture_element($attachment_id, $sources = [], $fallback_width = 400, $fallback_height = 300, $img_attr = []) {
    $url = wp_get_attachment_url($attachment_id);
    
    if (!$url) {
        return '';
    }

    $html = '<picture>';
    
    // Add source elements
    foreach ($sources as $source) {
        if (!isset($source['media'], $source['width'], $source['height'])) {
            continue;
        }
        
        $srcset = dir_get_resized_image_url($url, $source['width'], $source['height']);
        $html .= sprintf(
            '<source media="%s" srcset="%s">',
            esc_attr($source['media']),
            esc_url($srcset)
        );
    }
    
    // Add fallback img
    $html .= dir_get_attachment_image($attachment_id, $fallback_width, $fallback_height, $img_attr);
    $html .= '</picture>';

    return $html;
}

/**
 * Clear all cached resized images
 *
 * @return int Number of cached images deleted
 */
function dir_clear_cache() {
    global $wpdb;
    
    $deleted = $wpdb->query(
        "DELETE FROM {$wpdb->options} 
         WHERE option_name LIKE '_transient_dir_%' 
         OR option_name LIKE '_transient_timeout_dir_%'"
    );

    return $deleted;
}

/**
 * Get cache statistics
 *
 * @return array Cache stats
 */
function dir_get_cache_stats() {
    global $wpdb;
    
    $count = $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->options} 
         WHERE option_name LIKE '_transient_dir_%'"
    );

    $size = $wpdb->get_var(
        "SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} 
         WHERE option_name LIKE '_transient_dir_%'"
    );

    return [
        'count' => (int) $count,
        'size' => (int) $size,
        'size_formatted' => size_format($size),
    ];
}

/**
 * Set focal point for an attachment
 *
 * @param int   $attachment_id Attachment ID
 * @param float $focal_x       Focal point X (0-100)
 * @param float $focal_y       Focal point Y (0-100)
 * @return bool True on success, false on failure
 */
function dir_set_focal_point($attachment_id, $focal_x, $focal_y) {
    $focal_x = min(100, max(0, (float) $focal_x));
    $focal_y = min(100, max(0, (float) $focal_y));
    
    $result = update_post_meta($attachment_id, '_focal_point', [
        'x' => $focal_x,
        'y' => $focal_y
    ]);
    
    // Clear all cached images for this attachment
    if ($result) {
        dir_clear_attachment_cache($attachment_id);
    }
    
    return $result;
}

/**
 * Clear all cached images for an attachment
 *
 * @param int $attachment_id Attachment ID
 */
function dir_clear_attachment_cache($attachment_id) {
    global $wpdb;
    
    // Get the attachment file path
    $file_path = get_attached_file($attachment_id);
    if (!$file_path) {
        return;
    }
    
    // Delete all transients that start with 'dir_' and contain this file's hash
    // Since we can't easily query transients, we'll use a wildcard delete
    $file_hash = md5($file_path);
    
    // Delete transients (WordPress stores them with _transient_ prefix)
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} 
             WHERE option_name LIKE %s",
            '_transient_dir_%' . $file_hash . '%'
        )
    );
    
    // Also clear object cache if available
    if (function_exists('wp_cache_delete')) {
        // Try to clear any cached versions
        wp_cache_flush();
    }
}

/**
 * Get focal point for an attachment
 *
 * @param int $attachment_id Attachment ID
 * @return array|false Array with 'x' and 'y' keys, or false if not set
 */
function dir_get_focal_point($attachment_id) {
    $focal_point = get_post_meta($attachment_id, '_focal_point', true);
    
    if ($focal_point && is_array($focal_point) && isset($focal_point['x'], $focal_point['y'])) {
        return $focal_point;
    }
    
    return false;
}

/**
 * Delete focal point for an attachment
 *
 * @param int $attachment_id Attachment ID
 * @return bool True on success, false on failure
 */
function dir_delete_focal_point($attachment_id) {
    return delete_post_meta($attachment_id, '_focal_point');
}
