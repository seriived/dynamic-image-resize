<?php
/**
 * Media Library Focal Point Meta Box
 * 
 * Adds focal point controls to Media Library attachment details
 * This is a fallback/alternative to Gutenberg integration
 * 
 * @package Dynamic_Image_Resize
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class for Media Library integration
 */
class DIR_Media_Library_Integration {
    
    /**
     * Initialize
     */
    public static function init() {
        // Add fields to attachment
        add_filter('attachment_fields_to_edit', [__CLASS__, 'add_focal_point_fields'], 10, 2);
        add_filter('attachment_fields_to_save', [__CLASS__, 'save_focal_point_fields'], 10, 2);
        
        // Add to media modal
        add_action('print_media_templates', [__CLASS__, 'print_media_templates']);
        
        // Enqueue admin scripts
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_admin_scripts']);
    }
    
    /**
     * Add focal point fields to attachment edit screen
     */
    public static function add_focal_point_fields($form_fields, $post) {
        // Only for images
        if (!wp_attachment_is_image($post->ID)) {
            return $form_fields;
        }
        
        // Get existing focal point
        $focal_point = dir_get_focal_point($post->ID);
        
        $form_fields['dir_focal_point_x'] = [
            'label' => __('Focal Point X (%)', 'dynamic-image-resize'),
            'input' => 'text',
            'value' => $focal_point ? $focal_point['x'] : 50,
            'helps' => __('Horizontal position (0-100, 50 = center)', 'dynamic-image-resize'),
        ];
        
        $form_fields['dir_focal_point_y'] = [
            'label' => __('Focal Point Y (%)', 'dynamic-image-resize'),
            'input' => 'text',
            'value' => $focal_point ? $focal_point['y'] : 50,
            'helps' => __('Vertical position (0-100, 50 = center)', 'dynamic-image-resize'),
        ];
        
        // Add visual picker button
        $image_url = wp_get_attachment_url($post->ID);
        $form_fields['dir_focal_point_picker'] = [
            'label' => __('Visual Focal Point', 'dynamic-image-resize'),
            'input' => 'html',
            'html' => self::render_focal_point_picker($post->ID, $image_url, $focal_point),
        ];
        
        return $form_fields;
    }
    
    /**
     * Render visual focal point picker
     */
    private static function render_focal_point_picker($attachment_id, $image_url, $focal_point) {
        $focal_x = $focal_point ? $focal_point['x'] : 50;
        $focal_y = $focal_point ? $focal_point['y'] : 50;
        
        ob_start();
        ?>
        <div class="dir-focal-point-picker-wrap">
            <button type="button" class="button dir-open-focal-picker" data-attachment-id="<?php echo esc_attr($attachment_id); ?>">
                <?php _e('Set Focal Point Visually', 'dynamic-image-resize'); ?>
            </button>
            <p class="description">
                <?php _e('Click to open visual focal point picker', 'dynamic-image-resize'); ?>
            </p>
            
            <div class="dir-focal-preview" style="display: none; margin-top: 10px;">
                <div style="position: relative; max-width: 400px; cursor: crosshair; border: 2px solid #2271b1; border-radius: 4px; overflow: hidden;">
                    <img src="<?php echo esc_url($image_url); ?>" style="width: 100%; display: block;" class="dir-focal-image" />
                    <div class="dir-focal-marker" style="
                        position: absolute;
                        left: <?php echo $focal_x; ?>%;
                        top: <?php echo $focal_y; ?>%;
                        width: 20px;
                        height: 20px;
                        margin-left: -10px;
                        margin-top: -10px;
                        border-radius: 50%;
                        border: 3px solid #fff;
                        box-shadow: 0 0 0 2px #2271b1, 0 2px 8px rgba(0,0,0,0.3);
                        pointer-events: none;
                    "></div>
                </div>
                <p style="margin-top: 10px;">
                    <strong><?php _e('Current position:', 'dynamic-image-resize'); ?></strong>
                    X: <span class="dir-focal-x-display"><?php echo $focal_x; ?></span>%
                    | Y: <span class="dir-focal-y-display"><?php echo $focal_y; ?></span>%
                </p>
                <p>
                    <button type="button" class="button dir-reset-focal">
                        <?php _e('Reset to Center', 'dynamic-image-resize'); ?>
                    </button>
                    <button type="button" class="button button-primary dir-apply-focal">
                        <?php _e('Apply Changes', 'dynamic-image-resize'); ?>
                    </button>
                </p>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Save focal point fields
     */
    public static function save_focal_point_fields($post, $attachment) {
        if (isset($attachment['dir_focal_point_x']) && isset($attachment['dir_focal_point_y'])) {
            $focal_x = min(100, max(0, floatval($attachment['dir_focal_point_x'])));
            $focal_y = min(100, max(0, floatval($attachment['dir_focal_point_y'])));
            
            dir_set_focal_point($post['ID'], $focal_x, $focal_y);
        }
        
        return $post;
    }
    
    /**
     * Add template for media modal
     */
    public static function print_media_templates() {
        ?>
        <script type="text/html" id="tmpl-dir-focal-point">
            <div class="dir-focal-point-section">
                <h2><?php _e('Focal Point', 'dynamic-image-resize'); ?></h2>
                <p class="description">
                    <?php _e('Click on the image to set the focal point for smart cropping', 'dynamic-image-resize'); ?>
                </p>
            </div>
        </script>
        <?php
    }
    
    /**
     * Enqueue admin scripts
     */
    public static function enqueue_admin_scripts($hook) {
        // Only on media pages
        if (!in_array($hook, ['post.php', 'post-new.php', 'upload.php'])) {
            return;
        }
        
        wp_enqueue_script(
            'dir-media-library-focal',
            DIR_PLUGIN_URL . 'assets/js/media-library-focal.js',
            ['jquery'],
            DIR_VERSION,
            true
        );
        
        wp_localize_script('dir-media-library-focal', 'dirMedia', [
            'i18n' => [
                'title' => __('Set Focal Point', 'dynamic-image-resize'),
                'close' => __('Close', 'dynamic-image-resize'),
                'apply' => __('Apply', 'dynamic-image-resize'),
            ]
        ]);
    }
}

// Initialize
DIR_Media_Library_Integration::init();
