<?php
/**
 * Automatic .htaccess Manager
 * 
 * Automatically adds/removes rewrite rules for image processing
 * 
 * @package Dynamic_Image_Resize
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class for managing .htaccess rules
 */
class DIR_Htaccess_Manager {
    
    /**
     * Marker for our rules
     */
    const MARKER_BEGIN = '# BEGIN Dynamic Image Resize';
    const MARKER_END = '# END Dynamic Image Resize';
    
    /**
     * Initialize
     */
    public static function init() {
        // Add rules on plugin activation
        register_activation_hook(DIR_PLUGIN_FILE, [__CLASS__, 'add_rules']);
        
        // Remove rules on plugin deactivation
        register_deactivation_hook(DIR_PLUGIN_FILE, [__CLASS__, 'remove_rules']);
        
        // Check and update rules if needed
        add_action('admin_init', [__CLASS__, 'check_rules']);
    }
    
    /**
     * Add rewrite rules to .htaccess
     */
    public static function add_rules() {
        if (!self::is_apache()) {
            return false;
        }
        
        $htaccess_file = self::get_htaccess_path();
        
        if (!$htaccess_file || !is_writable($htaccess_file)) {
            // Show admin notice if we can't write
            add_action('admin_notices', function() {
                echo '<div class="notice notice-warning"><p>';
                echo '<strong>Dynamic Image Resize:</strong> Could not automatically update .htaccess. ';
                echo 'Please make sure your .htaccess file is writable or see the manual instructions.';
                echo '</p></div>';
            });
            return false;
        }
        
        // Get current .htaccess content
        $htaccess_content = file_get_contents($htaccess_file);
        
        // Remove old rules if they exist
        $htaccess_content = self::remove_rules_from_content($htaccess_content);
        
        // Generate our rules
        $our_rules = self::generate_rules();
        
        // Find where to insert (before WordPress rules)
        $wp_marker = '# BEGIN WordPress';
        if (strpos($htaccess_content, $wp_marker) !== false) {
            // Insert before WordPress rules
            $htaccess_content = str_replace(
                $wp_marker,
                $our_rules . "\n" . $wp_marker,
                $htaccess_content
            );
        } else {
            // Append to the beginning
            $htaccess_content = $our_rules . "\n" . $htaccess_content;
        }
        
        // Write back
        $result = file_put_contents($htaccess_file, $htaccess_content);
        
        if ($result !== false) {
            // Success notice
            add_action('admin_notices', function() {
                echo '<div class="notice notice-success"><p>';
                echo '<strong>Dynamic Image Resize:</strong> Successfully added image processing rules to .htaccess!';
                echo '</p></div>';
            });
            return true;
        }
        
        return false;
    }
    
    /**
     * Remove rewrite rules from .htaccess
     */
    public static function remove_rules() {
        if (!self::is_apache()) {
            return false;
        }
        
        $htaccess_file = self::get_htaccess_path();
        
        if (!$htaccess_file || !is_writable($htaccess_file)) {
            return false;
        }
        
        // Get current .htaccess content
        $htaccess_content = file_get_contents($htaccess_file);
        
        // Remove our rules
        $htaccess_content = self::remove_rules_from_content($htaccess_content);
        
        // Write back
        file_put_contents($htaccess_file, $htaccess_content);
        
        return true;
    }
    
    /**
     * Check if rules exist and are correct
     */
    public static function check_rules() {
        if (!self::is_apache()) {
            return;
        }
        
        $htaccess_file = self::get_htaccess_path();
        
        if (!$htaccess_file || !file_exists($htaccess_file)) {
            return;
        }
        
        $htaccess_content = file_get_contents($htaccess_file);
        
        // Check if our rules exist
        if (strpos($htaccess_content, self::MARKER_BEGIN) === false) {
            // Rules missing, try to add them
            if (is_writable($htaccess_file)) {
                self::add_rules();
            }
        }
    }
    
    /**
     * Generate rewrite rules
     */
    private static function generate_rules() {
        $upload_dir = wp_upload_dir();
        $upload_path = str_replace(ABSPATH, '', $upload_dir['basedir']);
        
        // Normalize path separators for URL matching
        $upload_path = str_replace('\\', '/', $upload_path);
        // Remove leading slash if present
        $upload_path = ltrim($upload_path, '/');
        
        $rules = self::MARKER_BEGIN . "\n";
        $rules .= "<IfModule mod_rewrite.c>\n";
        $rules .= "RewriteEngine On\n";
        $rules .= "RewriteBase /\n";
        $rules .= "\n";
        $rules .= "# Handle dynamic image resizing with focal point\n";
        $rules .= "# Match: /uploads/.../image.jpg?width=X&height=Y&focal_x=X&focal_y=Y\n";
        $rules .= "# But NOT WordPress generated thumbnails (image-150x150.jpg)\n";
        $rules .= "RewriteCond %{REQUEST_FILENAME} -f\n";
        $rules .= "RewriteCond %{REQUEST_URI} !-[0-9]+x[0-9]+\\.(jpe?g|png|gif|webp)$ [NC]\n";
        $rules .= "RewriteCond %{QUERY_STRING} width=([0-9]+)\n";
        $rules .= "RewriteCond %{QUERY_STRING} height=([0-9]+)\n";
        // Don't use preg_quote - we want literal path for RewriteRule
        $rules .= "RewriteRule ^" . $upload_path . "/.*\.(jpe?g|png|gif|webp)$ /index.php [L]\n";
        $rules .= "</IfModule>\n";
        $rules .= self::MARKER_END . "\n";
        
        return $rules;
    }
    
    /**
     * Remove our rules from content
     */
    private static function remove_rules_from_content($content) {
        $pattern = '/' . preg_quote(self::MARKER_BEGIN, '/') . '.*?' . preg_quote(self::MARKER_END, '/') . '\s*/s';
        return preg_replace($pattern, '', $content);
    }
    
    /**
     * Get .htaccess file path
     */
    private static function get_htaccess_path() {
        $htaccess_file = ABSPATH . '.htaccess';
        
        // Check if file exists or can be created
        if (!file_exists($htaccess_file)) {
            // Try to create it
            if (is_writable(ABSPATH)) {
                touch($htaccess_file);
            } else {
                return false;
            }
        }
        
        return $htaccess_file;
    }
    
    /**
     * Check if we're on Apache server
     */
    private static function is_apache() {
        // Check if Apache is being used
        $server_software = $_SERVER['SERVER_SOFTWARE'] ?? '';
        
        return (
            stripos($server_software, 'apache') !== false ||
            function_exists('apache_get_modules')
        );
    }
    
    /**
     * Get manual instructions for non-Apache servers
     */
    public static function get_manual_instructions() {
        $server_software = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
        
        if (stripos($server_software, 'nginx') !== false) {
            return self::get_nginx_instructions();
        } else if (stripos($server_software, 'litespeed') !== false) {
            return self::get_litespeed_instructions();
        } else {
            return self::get_apache_instructions();
        }
    }
    
    /**
     * Apache manual instructions
     */
    private static function get_apache_instructions() {
        $upload_dir = wp_upload_dir();
        $upload_path = str_replace(ABSPATH, '', $upload_dir['basedir']);
        
        return "
<h3>Apache .htaccess Configuration</h3>
<p>Add this to your .htaccess file BEFORE the WordPress rules:</p>
<pre style='background:#f5f5f5;padding:15px;overflow-x:auto;'>
" . self::MARKER_BEGIN . "
&lt;IfModule mod_rewrite.c&gt;
RewriteEngine On
RewriteBase /

# Handle dynamic image resizing
RewriteCond %{REQUEST_FILENAME} -f
RewriteCond %{QUERY_STRING} width=([0-9]+)
RewriteCond %{QUERY_STRING} height=([0-9]+)
RewriteRule ^" . preg_quote($upload_path, '/') . "/.*\.(jpe?g|png|gif|webp)$ /index.php [L]
&lt;/IfModule&gt;
" . self::MARKER_END . "
</pre>
";
    }
    
    /**
     * Nginx manual instructions
     */
    private static function get_nginx_instructions() {
        $upload_dir = wp_upload_dir();
        $upload_path = str_replace(ABSPATH, '', $upload_dir['basedir']);
        
        return "
<h3>Nginx Configuration</h3>
<p>Add this to your Nginx server block configuration:</p>
<pre style='background:#f5f5f5;padding:15px;overflow-x:auto;'>
# Dynamic Image Resize - Handle image requests with query parameters
location ~ ^/" . $upload_path . "/.*\.(jpg|jpeg|png|gif|webp)$ {
    if (\$args ~* \"width=([0-9]+)\") {
        set \$has_width 1;
    }
    if (\$args ~* \"height=([0-9]+)\") {
        set \$has_height 1;
    }
    if (\$has_width\$has_height = \"11\") {
        rewrite ^ /index.php last;
    }
    try_files \$uri \$uri/ =404;
}
</pre>
<p><strong>Note:</strong> After adding, restart Nginx: <code>sudo service nginx restart</code></p>
";
    }
    
    /**
     * LiteSpeed manual instructions
     */
    private static function get_litespeed_instructions() {
        // LiteSpeed uses .htaccess like Apache
        return self::get_apache_instructions() . "
<p><strong>Note:</strong> LiteSpeed uses .htaccess rules like Apache.</p>
";
    }
    
    /**
     * Show admin notice with manual instructions if needed
     */
    public static function show_manual_instructions_notice() {
        if (!self::is_apache()) {
            add_action('admin_notices', function() {
                if (!current_user_can('manage_options')) {
                    return;
                }
                
                // Check if user has dismissed this notice
                if (get_option('dir_manual_config_notice_dismissed')) {
                    return;
                }
                
                echo '<div class="notice notice-info is-dismissible" id="dir-manual-config-notice">';
                echo '<h3>Dynamic Image Resize - Server Configuration Required</h3>';
                echo '<p>Your server requires manual configuration for dynamic image processing.</p>';
                echo '<p><a href="' . admin_url('admin.php?page=dynamic-image-resize&tab=server-config') . '" class="button button-primary">View Instructions</a> ';
                echo '<button class="button" onclick="dirDismissNotice()">Dismiss</button></p>';
                echo '</div>';
                
                // Add dismiss script
                echo "<script>
                function dirDismissNotice() {
                    fetch('" . admin_url('admin-ajax.php') . "', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: 'action=dir_dismiss_config_notice&nonce=" . wp_create_nonce('dir_dismiss_notice') . "'
                    });
                    document.getElementById('dir-manual-config-notice').style.display = 'none';
                }
                </script>";
            });
        }
    }
}

// Initialize
DIR_Htaccess_Manager::init();

// AJAX handler for dismissing notice
add_action('wp_ajax_dir_dismiss_config_notice', function() {
    check_ajax_referer('dir_dismiss_notice', 'nonce');
    update_option('dir_manual_config_notice_dismissed', true);
    wp_send_json_success();
});