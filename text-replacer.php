<?php
/**
 * Plugin Name: Text Replacer
 * Plugin URI: https://example.com/text-replacer
 * Description: A lightweight WordPress plugin that replaces text on the frontend across posts, pages, and widgets. Features a clean admin interface with TailwindCSS styling.
 * Version: 1.0.0
 * Author: Piouskenny
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: text-replacer
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * Network: false
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('BNR_PLUGIN_URL', plugin_dir_url(__FILE__));
define('BNR_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('BNR_VERSION', '1.0.0');

/**
 * Main Text Replacer Plugin Class
 */
class BNR_Text_Replacer {
    
    /**
     * Plugin instance
     */
    private static $instance = null;
    
    /**
     * Get plugin instance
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
        add_action('init', array($this, 'bnr_init'));
        add_action('admin_menu', array($this, 'bnr_add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'bnr_admin_enqueue_scripts'));
        add_action('wp_ajax_bnr_save_settings', array($this, 'bnr_save_settings'));
        
        // Text replacement filters
        add_filter('the_content', array($this, 'bnr_replace_text'));
        add_filter('the_title', array($this, 'bnr_replace_text'));
        add_filter('widget_text', array($this, 'bnr_replace_text'));
        add_filter('the_excerpt', array($this, 'bnr_replace_text'));
        add_filter('get_the_excerpt', array($this, 'bnr_replace_text'));
    }
    
    /**
     * Initialize plugin
     */
    public function bnr_init() {
        // Load text domain for translations
        load_plugin_textdomain('text-replacer', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Add admin menu
     */
    public function bnr_add_admin_menu() {
        add_options_page(
            __('Text Replacer', 'text-replacer'),
            __('Text Replacer', 'text-replacer'),
            'manage_options',
            'text-replacer',
            array($this, 'bnr_admin_page')
        );
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function bnr_admin_enqueue_scripts($hook) {
        // Only load on our admin page
        if ('settings_page_text-replacer' !== $hook) {
            return;
        }
        
        // Enqueue TailwindCSS from CDN
        wp_enqueue_style(
            'bnr-tailwindcss',
            'https://cdn.tailwindcss.com',
            array(),
            BNR_VERSION
        );
        
        // Add custom admin styles
        wp_add_inline_style('bnr-tailwindcss', '
            .bnr-admin-container {
                max-width: 800px;
            }
            .bnr-form-group {
                margin-bottom: 1.5rem;
            }
            .bnr-preview {
                background-color: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 0.5rem;
                padding: 1rem;
                margin-top: 1rem;
            }
            .bnr-success-message {
                background-color: #d1fae5;
                border: 1px solid #10b981;
                color: #065f46;
                padding: 0.75rem;
                border-radius: 0.5rem;
                margin-bottom: 1rem;
            }
            .bnr-error-message {
                background-color: #fee2e2;
                border: 1px solid #ef4444;
                color: #991b1b;
                padding: 0.75rem;
                border-radius: 0.5rem;
                margin-bottom: 1rem;
            }
        ');
        
        // Enqueue admin JavaScript
        wp_enqueue_script(
            'bnr-admin-js',
            BNR_PLUGIN_URL . 'admin.js',
            array('jquery'),
            BNR_VERSION,
            true
        );
        
        // Localize script for AJAX
        wp_localize_script('bnr-admin-js', 'bnr_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('bnr_nonce'),
            'strings' => array(
                'saving' => __('Saving...', 'text-replacer'),
                'saved' => __('Settings saved successfully!', 'text-replacer'),
                'error' => __('Error saving settings. Please try again.', 'text-replacer')
            )
        ));
    }
    
    /**
     * Admin page content
     */
    public function bnr_admin_page() {
        $find_text = get_option('bnr_find_text', '');
        $replace_text = get_option('bnr_replace_text', '');
        ?>
        <div class="wrap bnr-admin-container">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">
                <?php _e('Text Replacer Settings', 'text-replacer'); ?>
            </h1>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <form id="bnr-settings-form" class="space-y-6">
                    <?php wp_nonce_field('bnr_nonce', 'bnr_nonce_field'); ?>
                    
                    <div class="bnr-form-group">
                        <label for="bnr_find_text" class="block text-sm font-medium text-gray-700 mb-2">
                            <?php _e('Text to Find', 'text-replacer'); ?>
                        </label>
                        <input 
                            type="text" 
                            id="bnr_find_text" 
                            name="bnr_find_text" 
                            value="<?php echo esc_attr($find_text); ?>" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            placeholder="<?php _e('Enter the text you want to replace...', 'text-replacer'); ?>"
                        />
                        <p class="mt-1 text-sm text-gray-500">
                            <?php _e('This text will be replaced on the frontend of your website.', 'text-replacer'); ?>
                        </p>
                    </div>
                    
                    <div class="bnr-form-group">
                        <label for="bnr_replace_text" class="block text-sm font-medium text-gray-700 mb-2">
                            <?php _e('Replace With', 'text-replacer'); ?>
                        </label>
                        <input 
                            type="text" 
                            id="bnr_replace_text" 
                            name="bnr_replace_text" 
                            value="<?php echo esc_attr($replace_text); ?>" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            placeholder="<?php _e('Enter the replacement text...', 'text-replacer'); ?>"
                        />
                        <p class="mt-1 text-sm text-gray-500">
                            <?php _e('This text will replace the "find" text on your website.', 'text-replacer'); ?>
                        </p>
                    </div>
                    
                    <div class="flex items-center space-x-4">
                        <button 
                            type="submit" 
                            class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-md transition duration-200 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                        >
                            <?php _e('Save Settings', 'text-replacer'); ?>
                        </button>
                        
                        <button 
                            type="button" 
                            id="bnr-clear-settings" 
                            class="bg-gray-500 hover:bg-gray-600 text-white font-medium py-2 px-4 rounded-md transition duration-200 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2"
                        >
                            <?php _e('Clear Settings', 'text-replacer'); ?>
                        </button>
                    </div>
                </form>
                
                <?php if (!empty($find_text) && !empty($replace_text)): ?>
                <div class="bnr-preview">
                    <h3 class="text-lg font-medium text-gray-800 mb-2">
                        <?php _e('Preview', 'text-replacer'); ?>
                    </h3>
                    <p class="text-sm text-gray-600">
                        <span class="font-medium"><?php echo esc_html($find_text); ?></span> 
                        <span class="mx-2 text-gray-400">→</span> 
                        <span class="font-medium text-green-600"><?php echo esc_html($replace_text); ?></span>
                    </p>
                    <p class="mt-2 text-xs text-gray-500">
                        <?php _e('This replacement will be applied to all posts, pages, and widgets on your frontend.', 'text-replacer'); ?>
                    </p>
                </div>
                <?php endif; ?>
                
                <div id="bnr-message" class="hidden"></div>
            </div>
            
            <div class="mt-8 bg-blue-50 border border-blue-200 rounded-lg p-4">
                <h3 class="text-lg font-medium text-blue-800 mb-2">
                    <?php _e('How it works', 'text-replacer'); ?>
                </h3>
                <ul class="text-sm text-blue-700 space-y-1">
                    <li>• <?php _e('Text replacement only affects the frontend of your website', 'text-replacer'); ?></li>
                    <li>• <?php _e('Works on posts, pages, widgets, and excerpts', 'text-replacer'); ?></li>
                    <li>• <?php _e('Lightweight and won\'t slow down your site', 'text-replacer'); ?></li>
                    <li>• <?php _e('Changes are applied in real-time without caching issues', 'text-replacer'); ?></li>
                </ul>
            </div>
        </div>
        <?php
    }
    
    /**
     * Save settings via AJAX
     */
    public function bnr_save_settings() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'bnr_nonce')) {
            wp_die(__('Security check failed', 'text-replacer'));
        }
        
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions', 'text-replacer'));
        }
        
        // Sanitize input
        $find_text = sanitize_text_field($_POST['find_text']);
        $replace_text = sanitize_text_field($_POST['replace_text']);
        
        // Save options
        update_option('bnr_find_text', $find_text);
        update_option('bnr_replace_text', $replace_text);
        
        // Return success response
        wp_send_json_success(array(
            'message' => __('Settings saved successfully!', 'text-replacer'),
            'find_text' => $find_text,
            'replace_text' => $replace_text
        ));
    }
    
    /**
     * Replace text in content
     */
    public function bnr_replace_text($content) {
        // Only run on frontend
        if (is_admin()) {
            return $content;
        }
        
        $find_text = get_option('bnr_find_text', '');
        $replace_text = get_option('bnr_replace_text', '');
        
        // Only replace if both texts are set and not empty
        if (empty($find_text) || empty($replace_text)) {
            return $content;
        }
        
        // Perform the replacement
        return str_replace($find_text, $replace_text, $content);
    }
}

// Initialize the plugin
function bnr_init_plugin() {
    BNR_Text_Replacer::get_instance();
}
add_action('plugins_loaded', 'bnr_init_plugin');

// Activation hook
register_activation_hook(__FILE__, 'bnr_activate_plugin');
function bnr_activate_plugin() {
    // Set default options
    add_option('bnr_find_text', '');
    add_option('bnr_replace_text', '');
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'bnr_deactivate_plugin');
function bnr_deactivate_plugin() {
    // Clean up if needed (we'll keep the options for now)
}

// Uninstall hook
register_uninstall_hook(__FILE__, 'bnr_uninstall_plugin');
function bnr_uninstall_plugin() {
    // Remove options when plugin is deleted
    delete_option('bnr_find_text');
    delete_option('bnr_replace_text');
}
