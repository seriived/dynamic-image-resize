<?php
/**
 * WordPress Native Image Functions Integration
 * 
 * Add to: includes/wordpress-integration.php
 * 
 * This integrates dynamic image resize with WordPress native functions like:
 * - wp_get_attachment_image()
 * - wp_get_attachment_image_src()
 * - get_the_post_thumbnail()
 * - the_post_thumbnail()
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Filter image src to add dynamic resize parameters
 * 
 * This makes wp_get_attachment_image_src() use our dynamic resize
 */
add_filter('wp_get_attachment_image_src', 'dir_filter_attachment_image_src', 10, 4);

function dir_filter_attachment_image_src($image, $attachment_id, $size, $icon) {
    // Don't process if no image
    if (!$image) {
        return $image;
    }
    
    // Don't process icons
    if ($icon) {
        return $image;
    }
    
    // Get dimensions from size
    $dimensions = dir_get_size_dimensions($size);
    
    // If we can't determine dimensions, return original
    if (!$dimensions) {
        return $image;
    }
    
    list($width, $height) = $dimensions;
    
    // Get focal point from meta
    $focal_point = get_post_meta($attachment_id, '_focal_point', true);
    $focal_x = isset($focal_point['x']) ? $focal_point['x'] : null;
    $focal_y = isset($focal_point['y']) ? $focal_point['y'] : null;
    
    // Always base on the ORIGINAL full-size image URL to avoid re-cropping
    // already-generated intermediate sizes (which would ignore the focal point)
    $original_url = wp_get_attachment_url($attachment_id);
    if (!$original_url) {
        // Fallback to whatever WP provided
        $original_url = $image[0];
    }
    
    $args = [
        'width' => $width,
        'height' => $height
    ];
    
    // Add focal point if set
    if ($focal_x !== null && $focal_y !== null) {
        $args['focal_x'] = $focal_x;
        $args['focal_y'] = $focal_y;
    }
    
    $dynamic_url = add_query_arg($args, $original_url);
    
    // Return modified image array
    return [
        $dynamic_url,  // URL
        $width,        // Width
        $height,       // Height
        true          // Is resized
    ];
}

/**
 * Filter image attributes to add dynamic resize parameters
 * 
 * This makes wp_get_attachment_image() use our dynamic resize
 */
// Filter for WordPress image attributes
add_filter('wp_get_attachment_image_attributes', 'dir_filter_attachment_image_attributes', 10, 3);

// Filter for Gutenberg image block rendering
add_filter('render_block', 'dir_filter_image_block', 999, 2);

/**
 * Add focal point parameters to srcset URLs
 * This runs BEFORE srcset is added to HTML
 */
add_filter('wp_calculate_image_srcset', 'dir_add_focal_to_srcset', 10, 5);

function dir_add_focal_to_srcset($sources, $size_array, $image_src, $image_meta, $attachment_id) {
    if (empty($sources) || !$attachment_id) {
        return $sources;
    }
    
    // Get focal point for this image
    $focal_point = get_post_meta($attachment_id, '_focal_point', true);
    
    if (!$focal_point || !is_array($focal_point)) {
        return $sources;
    }
    
    $focal_x = round(floatval($focal_point['x']));
    $focal_y = round(floatval($focal_point['y']));
    
    // Add focal point to each srcset URL
    foreach ($sources as $width => $source) {
        $url = $source['url'];
        
        // Parse the URL to get dimensions from filename if possible
        // e.g., image-400x300.jpg -> width=400, height=300
        if (preg_match('/-(\d+)x(\d+)\.(jpg|jpeg|png|gif|webp)$/i', $url, $matches)) {
            $img_width = $matches[1];
            $img_height = $matches[2];
            
            // Add query parameters
            $separator = (strpos($url, '?') !== false) ? '&' : '?';
            $sources[$width]['url'] = $url . $separator . http_build_query([
                'width' => $img_width,
                'height' => $img_height,
                'focal_x' => $focal_x,
                'focal_y' => $focal_y
            ]);
        }
    }
    
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('DIR: Modified srcset for attachment ' . $attachment_id . ' with focal point ' . $focal_x . ',' . $focal_y);
    }
    
    return $sources;
}

function dir_filter_image_block($block_content, $block) {
    // ADD VISIBLE MARKER TO OUTPUT TO CONFIRM FILTER RUNS
    error_log('##################################################');
    error_log('### DIR FILTER EXECUTING NOW ###');
    error_log('##################################################');
    
    // Process both image and post-featured-image blocks
    if (!in_array($block['blockName'], ['core/image', 'core/post-featured-image'])) {
        error_log('Skipping block: ' . $block['blockName']);
        return $block_content;
    }
    
    // Debug: Mark that filter is running
    error_log('!!! DIR FILTER IS RUNNING !!! Block: ' . $block['blockName']);
    error_log('Block attributes: ' . print_r($block['attrs'], true));
    error_log('Block content length: ' . strlen($block_content));
    error_log('Block content preview: ' . substr($block_content, 0, 200));
    
    // Get attachment ID
    $attachment_id = null;
    
    if ($block['blockName'] === 'core/image') {
        // Regular image block
        if (empty($block['attrs']['id'])) {
            return $block_content;
        }
        $attachment_id = $block['attrs']['id'];
    } else if ($block['blockName'] === 'core/post-featured-image') {
        // Post featured image - get from current post
        $post_id = get_the_ID();
        if (!$post_id) {
            return $block_content;
        }
        $attachment_id = get_post_thumbnail_id($post_id);
        if (!$attachment_id) {
            return $block_content;
        }
    }
    
    if (!$attachment_id) {
        return $block_content;
    }
    
    // Get width/height from block attributes
    $width = isset($block['attrs']['width']) ? $block['attrs']['width'] : null;
    $height = isset($block['attrs']['height']) ? $block['attrs']['height'] : null;
    
    error_log('Step 1 - Block attributes width: ' . var_export($width, true));
    error_log('Step 1 - Block attributes height: ' . var_export($height, true));
    
    // Convert CSS values like "800px" to integers
    if ($width && is_string($width)) {
        $width = intval(preg_replace('/[^0-9]/', '', $width));
    }
    if ($height && is_string($height)) {
        $height = intval(preg_replace('/[^0-9]/', '', $height));
    }
    
    error_log('Step 2 - After conversion width: ' . var_export($width, true));
    error_log('Step 2 - After conversion height: ' . var_export($height, true));
    
    // Ensure they're numeric
    if ($width && !is_numeric($width)) {
        $width = null;
    }
    if ($height && !is_numeric($height)) {
        $height = null;
    }
    
    error_log('Step 3 - After numeric check width: ' . var_export($width, true));
    error_log('Step 3 - After numeric check height: ' . var_export($height, true));
    
    // Handle aspectRatio (used by Twenty Twenty-Five theme)
    if (!$width || !$height) {
        if (isset($block['attrs']['aspectRatio'])) {
            $dimensions = dir_calculate_dimensions_from_aspect_ratio(
                $block['attrs']['aspectRatio'],
                $block_content,
                $attachment_id
            );
            if ($dimensions) {
                list($width, $height) = $dimensions;
            }
        }
    }
    
    // If no dimensions, check if they're in the content
    // IMPORTANT: Only do this if block attributes didn't provide dimensions
    if (!$width || !$height) {
        error_log('Step 4 - Need to extract from content, width=' . var_export($width, true) . ' height=' . var_export($height, true));
        
        // First try to extract from FIGURE or CONTAINER style (target dimensions)
        // Look for figure style="width:800px;height:600px;"
        if (preg_match('/<figure[^>]+style=["\']([^"\']*)["\']/', $block_content, $figure_match)) {
            error_log('Step 4a - Found figure style: ' . $figure_match[1]);
            $style = $figure_match[1];
            if (preg_match('/width:\s*(\d+)px/', $style, $style_width)) {
                $width = $style_width[1];
                error_log('Step 4a - Extracted width from figure: ' . $width);
            }
            if (preg_match('/height:\s*(\d+)px/', $style, $style_height)) {
                $height = $style_height[1];
                error_log('Step 4a - Extracted height from figure: ' . $height);
            }
        } else {
            error_log('Step 4a - No figure style found');
        }
        
        // If still no dimensions from figure, try img style (less priority)
        if ((!$width || !$height) && preg_match('/<img[^>]+style=["\']([^"\']*)["\']/', $block_content, $img_style_match)) {
            $style = $img_style_match[1];
            if (!$width && preg_match('/width:\s*(\d+)px/', $style, $style_width)) {
                $width = $style_width[1];
            }
            if (!$height && preg_match('/height:\s*(\d+)px/', $style, $style_height)) {
                $height = $style_height[1];
            }
        }
        
        // LAST RESORT: Extract from img tag attributes (but these are often ORIGINAL dimensions - not target!)
        // Only use if nothing else worked
        if (!$width || !$height) {
            error_log('Step 4c - Still need dimensions, trying img attributes');
            if (preg_match('/width=["\'](\d+)["\']/', $block_content, $width_match)) {
                $width = $width_match[1];
                error_log('Step 4c - Extracted width from img: ' . $width);
            }
            if (preg_match('/height=["\'](\d+)["\']/', $block_content, $height_match)) {
                $height = $height_match[1];
                error_log('Step 4c - Extracted height from img: ' . $height);
            }
        }
    }
    
    error_log('Step 5 - Final extracted dimensions: ' . $width . 'x' . $height);
    
    // If still no dimensions, return unchanged
    if (!$width || !$height) {
        return $block_content;
    }
    
    // Ensure width and height are clean integers
    $width = absint($width);
    $height = absint($height);
    
    // Get focal point
    $focal_point = get_post_meta($attachment_id, '_focal_point', true);
    
    // Build query args with clean integers
    $args = [
        'width' => $width,
        'height' => $height
    ];
    
    if ($focal_point && is_array($focal_point)) {
        // Ensure focal point values are in 0-100 range
        // Use round() not absint() to preserve decimal values before rounding
        $args['focal_x'] = round(floatval($focal_point['x']));
        $args['focal_y'] = round(floatval($focal_point['y']));
    }
    
    // Debug logging
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('=== DIR Block Filter Debug ===');
        error_log('Block name: ' . $block['blockName']);
        error_log('Target dimensions: ' . $width . 'x' . $height);
        error_log('Args for URL: ' . print_r($args, true));
    }
    
    // Build the query string we want to add
    $query_parts = [];
    foreach ($args as $key => $value) {
        $query_parts[] = urlencode($key) . '=' . urlencode(intval($value));
    }
    $query_string = implode('&', $query_parts);
    
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('Query string to add: ' . $query_string);
    }
    
    // Prepare original full-size URL for replacement
    $original_full_url = wp_get_attachment_url($attachment_id);
    
    // Precompute srcset if missing using WP core (so front-end always has candidates)
    $image_meta = wp_get_attachment_metadata($attachment_id);
    $original_full_url = wp_get_attachment_url($attachment_id);
    $computed_srcset = '';
    if ($image_meta && $original_full_url && $width && $height) {
        // Try core API to compute srcset string
        $raw_srcset = wp_get_attachment_image_srcset($attachment_id, [$width, $height]);
        
        // We will rewrite each candidate to point to the ORIGINAL file + query args
        // so our dynamic handler always performs the crop using focal point.
        if (!empty($raw_srcset) && is_string($raw_srcset)) {
            $orig_w  = isset($image_meta['width']) ? (int)$image_meta['width'] : 0;
            $orig_h  = isset($image_meta['height']) ? (int)$image_meta['height'] : 0;
            $orig_ar = ($orig_w > 0 && $orig_h > 0) ? ($orig_h / $orig_w) : ($height / max(1, $width));
            
            $entries = array_map('trim', explode(',', $raw_srcset));
            $rebuilt = [];
            foreach ($entries as $entry) {
                // Expect "url 400w" or "url 2x" (handle w first, ignore x for now)
                if (preg_match('/\s(\d+)w$/', $entry, $m)) {
                    $candidate_w = (int)$m[1];
                    $candidate_h = (int) round($candidate_w * $orig_ar);
                    
                    $params = [
                        'width'   => $candidate_w,
                        'height'  => $candidate_h
                    ];
                    
                    // Append focal if present in our args string
                    if (preg_match('/focal_x=(\d+)/', $query_string, $fx) && preg_match('/focal_y=(\d+)/', $query_string, $fy)) {
                        $params['focal_x'] = (int)$fx[1];
                        $params['focal_y'] = (int)$fy[1];
                    }
                    
                    $rebuilt_url = add_query_arg($params, $original_full_url);
                    $rebuilt[] = $rebuilt_url . ' ' . $candidate_w . 'w';
                }
            }
            
            if (!empty($rebuilt)) {
                $computed_srcset = implode(', ', $rebuilt);
            }
        }
        
        // Fallback: build a responsive srcset if core returned nothing
        if (empty($computed_srcset)) {
            $orig_w  = isset($image_meta['width']) ? (int)$image_meta['width'] : 0;
            $orig_h  = isset($image_meta['height']) ? (int)$image_meta['height'] : 0;
            $ratio   = ($height && $width) ? ($height / max(1, $width)) : (($orig_w && $orig_h) ? ($orig_h / $orig_w) : 1);
            
            // Generate candidate widths around requested width
            $candidates = array_unique(array_filter([
                (int) round($width * 0.5),
                (int) $width,
                (int) min($width * 1.5, $orig_w ?: $width * 1.5),
                (int) min($width * 2.0, $orig_w ?: $width * 2.0),
            ], function($v){ return $v >= 160; }));
            sort($candidates, SORT_NUMERIC);
            
            $parts = [];
            foreach ($candidates as $cw) {
                $ch = (int) round($cw * $ratio);
                $params = ['width' => $cw, 'height' => $ch];
                // Add focal from $args if present
                if (isset($args['focal_x'])) $params['focal_x'] = $args['focal_x'];
                if (isset($args['focal_y'])) $params['focal_y'] = $args['focal_y'];
                $parts[] = add_query_arg($params, $original_full_url) . ' ' . $cw . 'w';
            }
            if (!empty($parts)) {
                $computed_srcset = implode(', ', $parts);
            }
        }
    }
    
    // Process the img tag - extract all parts and rebuild cleanly
    $block_content = preg_replace_callback(
        '/<img([^>]*)>/i',
        function($matches) use ($query_string, $width, $height, $original_full_url, $computed_srcset) {
            $original_tag = $matches[0];
            $attrs_string = $matches[1];
            
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Processing img tag: ' . $original_tag);
            }
            
            // Extract individual attributes
            $attrs = [];
            
            // Force src to original full-size URL with our query params
            if ($original_full_url) {
                $separator = (strpos($original_full_url, '?') !== false) ? '&' : '?';
                $attrs['src'] = $original_full_url . $separator . $query_string;
            } else {
                // Fallback: try to modify existing src if present
                if (preg_match('/src=["\']([^"\']+)["\']/i', $attrs_string, $src_match)) {
                    $src = $src_match[1];
                    $separator = (strpos($src, '?') !== false) ? '&' : '?';
                    $attrs['src'] = $src . $separator . $query_string;
                } else {
                    return $original_tag;
                }
            }
            
            // Extract other attributes we want to keep
            if (preg_match('/class=["\']([^"\']+)["\']/i', $attrs_string, $class_match)) {
                $attrs['class'] = $class_match[1];
            }
            if (preg_match('/alt=["\']([^"\']*)["\']/i', $attrs_string, $alt_match)) {
                $attrs['alt'] = $alt_match[1];
            }
            if (preg_match('/decoding=["\']([^"\']+)["\']/i', $attrs_string, $decoding_match)) {
                $attrs['decoding'] = $decoding_match[1];
            }
            if (preg_match('/fetchpriority=["\']([^"\']+)["\']/i', $attrs_string, $fetch_match)) {
                $attrs['fetchpriority'] = $fetch_match[1];
            }
            if (preg_match('/loading=["\']([^"\']+)["\']/i', $attrs_string, $loading_match)) {
                $attrs['loading'] = $loading_match[1];
            }
            
            // Extract and process srcset if present
            if (preg_match('/srcset=["\']([^"\']+)["\']/i', $attrs_string, $srcset_match)) {
                $srcset = $srcset_match[1];
                
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('DIR: Found srcset: ' . substr($srcset, 0, 200));
                }
                
                // Process each URL in srcset
                // srcset format: "url1 100w, url2 200w, url3 300w"
                $srcset_parts = explode(',', $srcset);
                $new_srcset_parts = [];
                
                foreach ($srcset_parts as $part) {
                    $part = trim($part);
                    // Split URL from descriptor (like "100w")
                    if (preg_match('/^(.+?)\s+(\d+[wx])$/i', $part, $part_match)) {
                        $url = $part_match[1];
                        $descriptor = $part_match[2];
                        
                        // Check if focal parameters already exist (added by wp_calculate_image_srcset filter)
                        if (strpos($url, 'focal_x=') === false && strpos($url, 'focal_y=') === false) {
                            // Add focal point params to this URL only if not already present
                            $separator = (strpos($url, '?') !== false) ? '&' : '?';
                            $url = $url . $separator . $query_string;
                        } else {
                            if (defined('WP_DEBUG') && WP_DEBUG) {
                                error_log('DIR: Skipping srcset URL that already has focal params: ' . $url);
                            }
                        }
                        
                        $new_srcset_parts[] = $url . ' ' . $descriptor;
                    } else {
                        // Keep original if format doesn't match
                        $new_srcset_parts[] = $part;
                    }
                }
                
                $attrs['srcset'] = implode(', ', $new_srcset_parts);
            } elseif (!empty($computed_srcset)) {
                // If no srcset attribute existed, add a computed one
                $attrs['srcset'] = $computed_srcset;
                // Also add a sensible sizes attribute when missing
                $attrs['sizes'] = '(max-width: ' . intval($width) . 'px) 100vw, ' . intval($width) . 'px';
            }
            
            // Set our dimensions
            $attrs['width'] = intval($width);
            $attrs['height'] = intval($height);
            
            // Build new tag
            $new_tag = '<img';
            foreach ($attrs as $key => $value) {
                if ($key === 'width' || $key === 'height') {
                    $new_tag .= ' ' . $key . '="' . $value . '"';
                } else {
                    $new_tag .= ' ' . $key . '="' . esc_attr($value) . '"';
                }
            }
            $new_tag .= '>';
            
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('New img tag: ' . $new_tag);
            }
            
            return $new_tag;
        },
        $block_content
    );
    
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('Final block_content: ' . substr($block_content, 0, 500));
        error_log('=== End DIR Block Filter ===');
    }
    
    return $block_content;
}

/**
 * Calculate dimensions from aspect ratio
 * 
 * @param string $aspect_ratio Aspect ratio like "16/9", "3/2", "1/1"
 * @param string $block_content Block HTML content
 * @param int $attachment_id Image attachment ID
 * @return array|false [width, height] or false
 */
function dir_calculate_dimensions_from_aspect_ratio($aspect_ratio, $block_content, $attachment_id) {
    // Parse aspect ratio (e.g., "16/9", "3/2", "1/1")
    if (preg_match('/^(\d+)\/(\d+)$/', $aspect_ratio, $matches)) {
        $ratio_width = intval($matches[1]);
        $ratio_height = intval($matches[2]);
    } else {
        return false;
    }
    
    // Try to get actual rendered width from HTML
    // Look for width in style or class
    $rendered_width = null;
    
    // Check for explicit width in style
    if (preg_match('/width:\s*(\d+)px/', $block_content, $width_match)) {
        $rendered_width = intval($width_match[1]);
    }
    
    // Check for width attribute
    if (!$rendered_width && preg_match('/width=["\'](\d+)["\']/', $block_content, $width_match)) {
        $rendered_width = intval($width_match[1]);
    }
    
    // If still no width, use image's natural width or a sensible default
    if (!$rendered_width) {
        $image_meta = wp_get_attachment_metadata($attachment_id);
        if ($image_meta && isset($image_meta['width'])) {
            $rendered_width = $image_meta['width'];
            
            // Cap at reasonable size (most themes use max 1200px)
            if ($rendered_width > 1200) {
                $rendered_width = 1200;
            }
        } else {
            // Default to common content width
            $rendered_width = 800;
        }
    }
    
    // Calculate height based on aspect ratio
    $rendered_height = round($rendered_width * ($ratio_height / $ratio_width));
    
    return [$rendered_width, $rendered_height];
}

function dir_filter_attachment_image_attributes($attr, $attachment, $size) {
    // Get dimensions from size first
    $dimensions = dir_get_size_dimensions($size);
    
    // If no dimensions from size, try to get from attributes
    if (!$dimensions && isset($attr['width']) && isset($attr['height'])) {
        $dimensions = [absint($attr['width']), absint($attr['height'])];
    }
    
    // If still no dimensions, return unmodified
    if (!$dimensions) {
        return $attr;
    }
    
    list($width, $height) = $dimensions;
    
    // Get focal point from meta
    $attachment_id = $attachment->ID;
    $focal_point = get_post_meta($attachment_id, '_focal_point', true);
    
    // Always base on ORIGINAL URL to ensure focal crop is applied
    $original_url = wp_get_attachment_url($attachment_id);
    if (!$original_url) {
        $original_url = $attr['src'];
    }
    
    $args = [
        'width' => $width,
        'height' => $height
    ];
    
    // Add focal point if set
    if ($focal_point && is_array($focal_point)) {
        $args['focal_x'] = $focal_point['x'];
        $args['focal_y'] = $focal_point['y'];
    }
    
    $attr['src'] = add_query_arg($args, $original_url);
    
    // Ensure srcset exists and includes focal params for each candidate
    $raw_srcset = wp_get_attachment_image_srcset($attachment_id, [$width, $height]);
    if ($raw_srcset && is_string($raw_srcset)) {
        // Rebuild each candidate from original file with our params
        $image_meta = wp_get_attachment_metadata($attachment_id);
        $orig_w  = isset($image_meta['width']) ? (int)$image_meta['width'] : 0;
        $orig_h  = isset($image_meta['height']) ? (int)$image_meta['height'] : 0;
        $orig_ar = ($orig_w > 0 && $orig_h > 0) ? ($orig_h / $orig_w) : ($height / max(1, $width));
        
        $entries = array_map('trim', explode(',', $raw_srcset));
        $rebuilt = [];
        foreach ($entries as $entry) {
            if (preg_match('/\s(\d+)w$/', $entry, $m)) {
                $candidate_w = (int)$m[1];
                $candidate_h = (int) round($candidate_w * $orig_ar);
                $params = [
                    'width'  => $candidate_w,
                    'height' => $candidate_h
                ];
                if ($focal_point && is_array($focal_point)) {
                    $params['focal_x'] = round(floatval($focal_point['x']));
                    $params['focal_y'] = round(floatval($focal_point['y']));
                }
                $rebuilt[] = add_query_arg($params, $original_url) . ' ' . $candidate_w . 'w';
            }
        }
        if (!empty($rebuilt)) {
            $attr['srcset'] = implode(', ', $rebuilt);
            if (empty($attr['sizes'])) {
                $attr['sizes'] = '(max-width: ' . intval($width) . 'px) 100vw, ' . intval($width) . 'px';
            }
        }
    } else {
        // Fallback if core returns nothing
        $image_meta = wp_get_attachment_metadata($attachment_id);
        $orig_w  = isset($image_meta['width']) ? (int)$image_meta['width'] : 0;
        $orig_h  = isset($image_meta['height']) ? (int)$image_meta['height'] : 0;
        $ratio   = ($height && $width) ? ($height / max(1, $width)) : (($orig_w && $orig_h) ? ($orig_h / $orig_w) : 1);
        
        $candidates = array_unique(array_filter([
            (int) round($width * 0.5),
            (int) $width,
            (int) min($width * 1.5, $orig_w ?: $width * 1.5),
            (int) min($width * 2.0, $orig_w ?: $width * 2.0),
        ], function($v){ return $v >= 160; }));
        sort($candidates, SORT_NUMERIC);
        
        $parts = [];
        foreach ($candidates as $cw) {
            $ch = (int) round($cw * $ratio);
            $params = [
                'width'  => $cw,
                'height' => $ch
            ];
            if ($focal_point && is_array($focal_point)) {
                $params['focal_x'] = round(floatval($focal_point['x']));
                $params['focal_y'] = round(floatval($focal_point['y']));
            }
            $parts[] = add_query_arg($params, $original_url) . ' ' . $cw . 'w';
        }
        if (!empty($parts)) {
            $attr['srcset'] = implode(', ', $parts);
            if (empty($attr['sizes'])) {
                $attr['sizes'] = '(max-width: ' . intval($width) . 'px) 100vw, ' . intval($width) . 'px';
            }
        }
    }
    
    return $attr;
}

/**
 * Get dimensions from image size
 * 
 * @param string|array $size Image size name or array [width, height]
 * @return array|false [width, height] or false
 */
function dir_get_size_dimensions($size) {
    // If array, use it directly
    if (is_array($size)) {
        return $size;
    }
    
    // If numeric, it's a width/height
    if (is_numeric($size)) {
        return [$size, $size];
    }
    
    // Get registered image sizes
    global $_wp_additional_image_sizes;
    
    // Check default WordPress sizes
    $default_sizes = [
        'thumbnail' => [
            get_option('thumbnail_size_w'),
            get_option('thumbnail_size_h')
        ],
        'medium' => [
            get_option('medium_size_w'),
            get_option('medium_size_h')
        ],
        'medium_large' => [
            get_option('medium_large_size_w'),
            get_option('medium_large_size_h')
        ],
        'large' => [
            get_option('large_size_w'),
            get_option('large_size_h')
        ],
    ];
    
    if (isset($default_sizes[$size])) {
        return $default_sizes[$size];
    }
    
    // Check custom sizes
    if (isset($_wp_additional_image_sizes[$size])) {
        return [
            $_wp_additional_image_sizes[$size]['width'],
            $_wp_additional_image_sizes[$size]['height']
        ];
    }
    
    // Check for custom size format like 'my-size-800x600'
    if (preg_match('/(\d+)x(\d+)/', $size, $matches)) {
        return [(int)$matches[1], (int)$matches[2]];
    }
    
    return false;
}

/**
 * Add custom image size format support
 * 
 * Allows using sizes like: [800, 600] or 'custom-800x600'
 */
add_filter('image_size_names_choose', 'dir_add_custom_sizes', 999);

function dir_add_custom_sizes($sizes) {
    // Add some common dynamic sizes
    $custom_sizes = [
        'hero-wide' => __('Hero Wide (1920x600)', 'dynamic-image-resize'),
        'hero-mobile' => __('Hero Mobile (800x1000)', 'dynamic-image-resize'),
        'card-square' => __('Card Square (400x400)', 'dynamic-image-resize'),
        'card-landscape' => __('Card Landscape (600x400)', 'dynamic-image-resize'),
    ];
    
    return array_merge($sizes, $custom_sizes);
}

/**
 * Register custom image sizes with dimensions
 */
add_action('after_setup_theme', 'dir_register_custom_sizes');

function dir_register_custom_sizes() {
    // Register custom sizes
    add_image_size('hero-wide', 1920, 600, true);
    add_image_size('hero-mobile', 800, 1000, true);
    add_image_size('card-square', 400, 400, true);
    add_image_size('card-landscape', 600, 400, true);
}

/**
 * Alternative: Use custom attribute for focal point
 * 
 * This allows setting focal point per-use instead of per-attachment
 */
add_filter('wp_get_attachment_image', 'dir_parse_focal_point_attribute', 10, 5);

function dir_parse_focal_point_attribute($html, $attachment_id, $size, $icon, $attr) {
    // Check if focal point was passed in attr
    if (isset($attr['focal_x']) || isset($attr['focal_y'])) {
        $focal_x = $attr['focal_x'] ?? 50;
        $focal_y = $attr['focal_y'] ?? 50;
        
        // Get dimensions
        $dimensions = dir_get_size_dimensions($size);
        if (!$dimensions) {
            return $html;
        }
        
        list($width, $height) = $dimensions;
        
        // Extract src from HTML
        preg_match('/src="([^"]+)"/', $html, $matches);
        if (!$matches) {
            return $html;
        }
        
        $old_src = $matches[1];
        $new_src = add_query_arg([
            'width' => $width,
            'height' => $height,
            'focal_x' => $focal_x,
            'focal_y' => $focal_y
        ], $old_src);
        
        // Replace src in HTML
        $html = str_replace($old_src, $new_src, $html);
        
        // Remove focal point attributes from HTML output
        $html = preg_replace('/\s*focal_[xy]="[^"]*"/', '', $html);
    }
    
    return $html;
}

/**
 * Add focal point AND required width/height to srcset URLs
 * Ensure every candidate URL contains width & height so the dynamic
 * image handler can process it (some originals lack -WxH in filename).
 * Run after other srcset filters.
 */
add_filter('wp_calculate_image_srcset', 'dir_add_focal_to_srcset_urls', 20, 5);

function dir_add_focal_to_srcset_urls($sources, $size_array, $image_src, $image_meta, $attachment_id) {
    // Get focal point for this image
    $focal_point = get_post_meta($attachment_id, '_focal_point', true);
    
    if (!$focal_point || !is_array($focal_point)) {
        return $sources; // No focal point, return unchanged
    }
    
    $focal_x = round(floatval($focal_point['x']));
    $focal_y = round(floatval($focal_point['y']));
    
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log("DIR: wp_calculate_image_srcset - Adding focal point $focal_x, $focal_y to srcset for image $attachment_id");
    }
    
    // Compute original aspect ratio to infer height when missing
    $orig_width  = isset($image_meta['width']) ? (int)$image_meta['width'] : 0;
    $orig_height = isset($image_meta['height']) ? (int)$image_meta['height'] : 0;
    $orig_ratio  = ($orig_width > 0 && $orig_height > 0) ? ($orig_height / $orig_width) : null;
    
    // Build ORIGINAL full-size image URL as the base for all candidates
    $upload_dir = wp_get_upload_dir();
    if (!empty($image_meta['file'])) {
        $original_url = trailingslashit($upload_dir['baseurl']) . ltrim($image_meta['file'], '/');
    } else {
        $original_url = wp_get_attachment_url($attachment_id);
    }
    
    // Add focal point and ensure width/height to each source URL
    foreach ($sources as $width => &$source) {
        // Always start from ORIGINAL file URL
        $url = $original_url ?: $source['url'];
        
        // Determine if width/height already present
        $has_width  = (strpos($url, 'width=') !== false);
        $has_height = (strpos($url, 'height=') !== false);
        
        // Build params
        $params = [];
        
        // Always include focal point (idempotent)
        if (strpos($url, 'focal_x=') === false) {
            $params['focal_x'] = $focal_x;
        }
        if (strpos($url, 'focal_y=') === false) {
            $params['focal_y'] = $focal_y;
        }
        
        // Ensure width/height are present so the server processes the image
        if (!$has_width || !$has_height) {
            $candidate_width = is_numeric($width) ? (int)$width : 0;
            $candidate_height = 0;
            
            // Try to infer height using original aspect ratio
            if ($candidate_width > 0 && $orig_ratio) {
                $candidate_height = (int) round($candidate_width * $orig_ratio);
            } elseif (is_array($size_array) && !empty($size_array[0]) && !empty($size_array[1])) {
                // Fallback: keep the same aspect ratio as requested size
                $ratio = $size_array[1] / max(1, $size_array[0]);
                $candidate_height = (int) round($candidate_width * $ratio);
            }
            
            if (!$has_width  && $candidate_width  > 0) $params['width']  = $candidate_width;
            if (!$has_height && $candidate_height > 0) $params['height'] = $candidate_height;
        }
        
        if (!empty($params)) {
            $separator = (strpos($url, '?') !== false) ? '&' : '?';
            $url .= $separator . http_build_query($params);
        }
        
        $source['url'] = $url;
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log("DIR: Modified srcset URL: " . $source['url']);
        }
    }
    
    return $sources;
}
