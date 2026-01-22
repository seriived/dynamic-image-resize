<?php
/**
 * Admin Settings Page
 *
 * @package Dynamic_Image_Resize
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin Settings Class
 */
class DIR_Admin_Settings {

    /**
     * Option name
     */
    const OPTION_NAME = 'dir_settings';

    /**
     * Instance of this class
     */
    private static $instance = null;

    /**
     * Get instance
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
        add_action('admin_menu', [$this, 'add_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_styles']);
    }

    /**
     * Enqueue admin styles
     */
    public function enqueue_admin_styles($hook) {
        if ($hook !== 'settings_page_dynamic-image-resize') {
            return;
        }

        wp_add_inline_style('wp-admin', '
            .dir-settings-wrap {
                max-width: 800px;
            }
            .dir-info-box {
                background: #fff;
                border-left: 4px solid #2271b1;
                padding: 15px;
                margin: 20px 0;
            }
            .dir-example-code {
                background: #f6f7f7;
                padding: 15px;
                border-radius: 4px;
                font-family: monospace;
                margin: 10px 0;
            }
            .dir-stats-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
                margin: 20px 0;
            }
            .dir-stat-box {
                background: #fff;
                padding: 20px;
                border-radius: 4px;
                box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            }
            .dir-stat-number {
                font-size: 32px;
                font-weight: bold;
                color: #2271b1;
            }
            .dir-stat-label {
                color: #666;
                margin-top: 5px;
            }
        ');
    }

    /**
     * Add settings page
     */
    public function add_settings_page() {
        add_options_page(
            __('Dynamic Image Resize Settings', 'dynamic-image-resize'),
            __('Dynamic Image Resize', 'dynamic-image-resize'),
            'manage_options',
            'dynamic-image-resize',
            [$this, 'render_settings_page']
        );
    }

    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('dir_settings_group', self::OPTION_NAME, [$this, 'sanitize_settings']);

        add_settings_section(
            'dir_general_section',
            __('General Settings', 'dynamic-image-resize'),
            [$this, 'render_general_section'],
            'dynamic-image-resize'
        );

        add_settings_field(
            'image_quality',
            __('Image Quality', 'dynamic-image-resize'),
            [$this, 'render_quality_field'],
            'dynamic-image-resize',
            'dir_general_section'
        );

        add_settings_field(
            'max_width',
            __('Maximum Width', 'dynamic-image-resize'),
            [$this, 'render_max_width_field'],
            'dynamic-image-resize',
            'dir_general_section'
        );

        add_settings_field(
            'max_height',
            __('Maximum Height', 'dynamic-image-resize'),
            [$this, 'render_max_height_field'],
            'dynamic-image-resize',
            'dir_general_section'
        );

        add_settings_field(
            'cache_duration',
            __('Cache Duration (days)', 'dynamic-image-resize'),
            [$this, 'render_cache_duration_field'],
            'dynamic-image-resize',
            'dir_general_section'
        );
    }

    /**
     * Get default settings
     */
    private function get_default_settings() {
        return [
            'image_quality' => 100,
            'max_width' => 4000,
            'max_height' => 4000,
            'cache_duration' => 30,
        ];
    }

    /**
     * Get settings
     */
    public function get_settings() {
        $defaults = $this->get_default_settings();
        $settings = get_option(self::OPTION_NAME, $defaults);
        return wp_parse_args($settings, $defaults);
    }

    /**
     * Sanitize settings
     */
    public function sanitize_settings($input) {
        $sanitized = [];

        $sanitized['image_quality'] = min(100, max(1, intval($input['image_quality'])));
        $sanitized['max_width'] = max(100, intval($input['max_width']));
        $sanitized['max_height'] = max(100, intval($input['max_height']));
        $sanitized['cache_duration'] = max(1, intval($input['cache_duration']));

        return $sanitized;
    }

    /**
     * Render general section
     */
    public function render_general_section() {
        echo '<p>' . __('Configure the dynamic image resize settings.', 'dynamic-image-resize') . '</p>';
    }

    /**
     * Render quality field
     */
    public function render_quality_field() {
        $settings = $this->get_settings();
        ?>
        <input type="number" name="<?php echo self::OPTION_NAME; ?>[image_quality]" 
               value="<?php echo esc_attr($settings['image_quality']); ?>" 
               min="1" max="100" step="1" class="small-text">
        <p class="description">
            <?php _e('Image quality (1-100). Higher values = better quality but larger file sizes.', 'dynamic-image-resize'); ?>
        </p>
        <?php
    }

    /**
     * Render max width field
     */
    public function render_max_width_field() {
        $settings = $this->get_settings();
        ?>
        <input type="number" name="<?php echo self::OPTION_NAME; ?>[max_width]" 
               value="<?php echo esc_attr($settings['max_width']); ?>" 
               min="100" step="100" class="small-text">
        <p class="description">
            <?php _e('Maximum allowed width in pixels.', 'dynamic-image-resize'); ?>
        </p>
        <?php
    }

    /**
     * Render max height field
     */
    public function render_max_height_field() {
        $settings = $this->get_settings();
        ?>
        <input type="number" name="<?php echo self::OPTION_NAME; ?>[max_height]" 
               value="<?php echo esc_attr($settings['max_height']); ?>" 
               min="100" step="100" class="small-text">
        <p class="description">
            <?php _e('Maximum allowed height in pixels.', 'dynamic-image-resize'); ?>
        </p>
        <?php
    }

    /**
     * Render cache duration field
     */
    public function render_cache_duration_field() {
        $settings = $this->get_settings();
        ?>
        <input type="number" name="<?php echo self::OPTION_NAME; ?>[cache_duration]" 
               value="<?php echo esc_attr($settings['cache_duration']); ?>" 
               min="1" step="1" class="small-text">
        <p class="description">
            <?php _e('Number of days to cache resized images.', 'dynamic-image-resize'); ?>
        </p>
        <?php
    }

    /**
     * Get cache statistics
     */
    private function get_cache_stats() {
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
            'size' => $size ? size_format($size) : '0 B',
        ];
    }

    /**
     * Render settings page
     */
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        // Handle .htaccess rules addition
        if (isset($_POST['dir_add_htaccess_rules']) && check_admin_referer('dir_add_htaccess_rules')) {
            if (DIR_Htaccess_Manager::add_rules()) {
                echo '<div class="notice notice-success"><p>' . __('Rewrite rules added successfully to .htaccess!', 'dynamic-image-resize') . '</p></div>';
            } else {
                echo '<div class="notice notice-error"><p>' . __('Could not add rules to .htaccess. Please add them manually.', 'dynamic-image-resize') . '</p></div>';
            }
        }

        // Handle cache clear
        if (isset($_POST['dir_clear_cache']) && check_admin_referer('dir_clear_cache')) {
            global $wpdb;
            $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_dir_%'");
            $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_dir_%'");
            
            // Clear image processor cache
            DIR_Image_Processor::clear_cache();
            
            echo '<div class="notice notice-success"><p>' . __('Cache cleared successfully! (Including dynamically generated images)', 'dynamic-image-resize') . '</p></div>';
        }

        $stats = $this->get_cache_stats();
        $upload_dir = wp_get_upload_dir();
        
        // Get current tab
        $current_tab = isset($_GET['tab']) ? $_GET['tab'] : 'general';
        ?>
        <div class="wrap dir-settings-wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <!-- Tabs -->
            <h2 class="nav-tab-wrapper">
                <a href="?page=dynamic-image-resize&tab=general" class="nav-tab <?php echo $current_tab === 'general' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('General Settings', 'dynamic-image-resize'); ?>
                </a>
                <a href="?page=dynamic-image-resize&tab=server" class="nav-tab <?php echo $current_tab === 'server' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('Server Configuration', 'dynamic-image-resize'); ?>
                </a>
            </h2>
            
            <?php if ($current_tab === 'server'): ?>
                <!-- Server Configuration Tab -->
                <div class="dir-server-config">
                    <h2><?php _e('Server Configuration Status', 'dynamic-image-resize'); ?></h2>
                    
                    <?php
                    $is_apache = (stripos($_SERVER['SERVER_SOFTWARE'] ?? '', 'apache') !== false);
                    $htaccess_file = ABSPATH . '.htaccess';
                    $htaccess_writable = file_exists($htaccess_file) && is_writable($htaccess_file);
                    $htaccess_has_rules = false;
                    
                    if (file_exists($htaccess_file)) {
                        $htaccess_content = file_get_contents($htaccess_file);
                        $htaccess_has_rules = strpos($htaccess_content, '# BEGIN Dynamic Image Resize') !== false;
                    }
                    ?>
                    
                    <table class="form-table">
                        <tr>
                            <th><?php _e('Server Type', 'dynamic-image-resize'); ?></th>
                            <td>
                                <strong><?php echo esc_html($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'); ?></strong>
                                <?php if ($is_apache): ?>
                                    <span style="color: green;">✓ Apache detected</span>
                                <?php else: ?>
                                    <span style="color: orange;">⚠ Non-Apache server - Manual configuration required</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        
                        <?php if ($is_apache): ?>
                        <tr>
                            <th><?php _e('.htaccess Status', 'dynamic-image-resize'); ?></th>
                            <td>
                                <?php if ($htaccess_has_rules): ?>
                                    <span style="color: green;">✓ Rewrite rules are configured</span>
                                <?php elseif ($htaccess_writable): ?>
                                    <span style="color: orange;">⚠ Rules not added - Click button below</span>
                                <?php else: ?>
                                    <span style="color: red;">✗ .htaccess not writable - Manual configuration required</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        
                        <?php if (!$htaccess_has_rules && $htaccess_writable): ?>
                        <tr>
                            <th><?php _e('Automatic Configuration', 'dynamic-image-resize'); ?></th>
                            <td>
                                <form method="post" action="">
                                    <?php wp_nonce_field('dir_add_htaccess_rules'); ?>
                                    <button type="submit" name="dir_add_htaccess_rules" class="button button-primary">
                                        <?php _e('Add Rewrite Rules to .htaccess', 'dynamic-image-resize'); ?>
                                    </button>
                                    <p class="description">
                                        <?php _e('This will automatically add the required rewrite rules to your .htaccess file.', 'dynamic-image-resize'); ?>
                                    </p>
                                </form>
                            </td>
                        </tr>
                        <?php endif; ?>
                        <?php endif; ?>
                    </table>
                    
                    <hr>
                    
                    <?php
                    // Show manual instructions based on server type
                    echo DIR_Htaccess_Manager::get_manual_instructions();
                    ?>
                </div>
            <?php else: ?>
                <!-- General Settings Tab -->

            <div class="dir-stats-grid">
                <div class="dir-stat-box">
                    <div class="dir-stat-number"><?php echo esc_html($stats['count']); ?></div>
                    <div class="dir-stat-label"><?php _e('Cached Images', 'dynamic-image-resize'); ?></div>
                </div>
                <div class="dir-stat-box">
                    <div class="dir-stat-number"><?php echo esc_html($stats['size']); ?></div>
                    <div class="dir-stat-label"><?php _e('Cache Size', 'dynamic-image-resize'); ?></div>
                </div>
                <div class="dir-stat-box">
                    <div class="dir-stat-number"><?php echo extension_loaded('imagick') ? '✓' : '✗'; ?></div>
                    <div class="dir-stat-label"><?php _e('ImageMagick', 'dynamic-image-resize'); ?></div>
                </div>
            </div>

            <form method="post" action="options.php">
                <?php
                settings_fields('dir_settings_group');
                do_settings_sections('dynamic-image-resize');
                submit_button();
                ?>
            </form>

            <div class="dir-info-box">
                <h2><?php _e('🎉 Built for Full Site Editing (FSE)', 'dynamic-image-resize'); ?></h2>
                <p style="font-size: 15px; line-height: 1.6;">
                    <?php _e('This plugin is optimized for modern WordPress block themes like Twenty Twenty-Five. It automatically handles featured images, aspect ratios, and focal points - no configuration needed!', 'dynamic-image-resize'); ?>
                </p>

                <h3><?php _e('✨ Featured Images with Focal Points', 'dynamic-image-resize'); ?></h3>
                <p><?php _e('Featured images automatically use focal points set in the media library:', 'dynamic-image-resize'); ?></p>
                <div class="dir-example-code">
<strong>Block Editor:</strong><br>
&lt;!-- wp:post-featured-image {"width":"800px","height":"600px"} /--&gt;<br><br>
<strong>Result:</strong><br>
&lt;img width="800" height="600" <br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;src="image.jpg?width=800&amp;height=600&amp;focal_x=67&amp;focal_y=40"&gt;<br><br>
<span style="color: #0073aa;">→ Image cropped to 800×600 with focal point centered!</span>
                </div>

                <h3><?php _e('📐 Automatic Aspect Ratio Support', 'dynamic-image-resize'); ?></h3>
                <p><?php _e('Works with Twenty Twenty-Five and other modern themes:', 'dynamic-image-resize'); ?></p>
                <div class="dir-example-code">
<strong>Block Editor:</strong><br>
&lt;!-- wp:post-featured-image {"aspectRatio":"16/9"} /--&gt;<br><br>
<strong>Plugin automatically:</strong><br>
• Detects aspect ratio (16:9)<br>
• Calculates dimensions (e.g., 900×506)<br>
• Applies focal point<br>
• Generates optimized image<br><br>
<span style="color: #0073aa;">→ Perfect crops, every time!</span>
                </div>

                <h3><?php _e('🖼️ Regular Image Blocks', 'dynamic-image-resize'); ?></h3>
                <p><?php _e('Standard image blocks also get focal point support:', 'dynamic-image-resize'); ?></p>
                <div class="dir-example-code">
<strong>Block Editor:</strong><br>
&lt;!-- wp:image {"id":123,"width":600,"height":400} /--&gt;<br><br>
<strong>Features:</strong><br>
• Visual focal point picker in media library<br>
• Drag and drop to set focal point<br>
• Automatically applied to all sizes<br>
• Works with any block theme
                </div>

                <h3><?php _e('💻 For Developers: PHP Usage', 'dynamic-image-resize'); ?></h3>
                <div class="dir-example-code">
<strong>Get resized image URL:</strong><br>
$url = wp_get_attachment_url($attachment_id);<br>
$resized = add_query_arg([<br>
&nbsp;&nbsp;&nbsp;&nbsp;'width' => 800,<br>
&nbsp;&nbsp;&nbsp;&nbsp;'height' => 600<br>
], $url);<br>
echo '&lt;img src="' . esc_url($resized) . '"&gt;';<br><br>

<strong>With focal point:</strong><br>
$focal = get_post_meta($attachment_id, '_focal_point', true);<br>
if ($focal) {<br>
&nbsp;&nbsp;&nbsp;&nbsp;$resized = add_query_arg([<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'width' => 800,<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'height' => 600,<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'focal_x' => $focal['x'],<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'focal_y' => $focal['y']<br>
&nbsp;&nbsp;&nbsp;&nbsp;], $url);<br>
}
                </div>

                <h3><?php _e('📱 Responsive Images', 'dynamic-image-resize'); ?></h3>
                <div class="dir-example-code">
<strong>Perfect for mobile-first design:</strong><br>
&lt;picture&gt;<br>
&nbsp;&nbsp;&lt;source media="(min-width: 1200px)" <br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;srcset="image.jpg?width=1200&amp;height=675"&gt;<br>
&nbsp;&nbsp;&lt;source media="(min-width: 768px)" <br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;srcset="image.jpg?width=800&amp;height=450"&gt;<br>
&nbsp;&nbsp;&lt;img src="image.jpg?width=400&amp;height=225"&gt;<br>
&lt;/picture&gt;<br><br>
<span style="color: #0073aa;">→ Saves 70-90% bandwidth on mobile!</span>
                </div>

                <h3><?php _e('🎯 Supported Formats', 'dynamic-image-resize'); ?></h3>
                <div class="dir-example-code">
<strong>Image Formats:</strong> JPEG, PNG, GIF, WebP<br>
<strong>Block Types:</strong> Image, Featured Image, Gallery (coming soon)<br>
<strong>Themes:</strong> All block themes + classic themes<br>
<strong>Processing:</strong> Imagick (preferred) or GD Library<br>
<strong>Caching:</strong> Automatic with smart invalidation
                </div>

                <h3><?php _e('⚡ Performance Benefits', 'dynamic-image-resize'); ?></h3>
                <div class="dir-example-code">
<strong>Before plugin:</strong><br>
• Featured image: 3946×1781 (2.1 MB)<br>
• CSS crops to: 800×600<br>
• Browser downloads: Full 2.1 MB ❌<br><br>

<strong>After plugin:</strong><br>
• Featured image: 800×600 (180 KB)<br>
• Server generates: Optimized crop<br>
• Browser downloads: Only 180 KB ✅<br><br>

<span style="color: #0073aa; font-weight: bold;">→ 91% bandwidth savings! ⚡</span>
                </div>

                <h3><?php _e('🚀 Getting Started', 'dynamic-image-resize'); ?></h3>
                <div class="dir-example-code">
<strong>1. Set Focal Points:</strong><br>
   • Go to Media Library<br>
   • Click on any image<br>
   • Drag the focal point marker<br>
   • Save changes<br><br>

<strong>2. Use Featured Images:</strong><br>
   • Add featured image to your post<br>
   • Plugin automatically applies focal point<br>
   • Works with any block theme!<br><br>

<strong>3. That's it!</strong><br>
   No configuration needed. Just works! ✨
                </div>
            </div>

            <form method="post">
                <?php wp_nonce_field('dir_clear_cache'); ?>
                <p>
                    <input type="submit" name="dir_clear_cache" class="button" 
                           value="<?php esc_attr_e('Clear Image Cache', 'dynamic-image-resize'); ?>">
                    <span class="description">
                        <?php _e('Remove all cached resized images. They will be regenerated on next request.', 'dynamic-image-resize'); ?>
                    </span>
                </p>
            </form>
        <?php endif; // End of tabs ?>
        </div>
        <?php
    }
}

// Initialize admin settings
if (is_admin()) {
    add_action('plugins_loaded', ['DIR_Admin_Settings', 'get_instance']);
}
