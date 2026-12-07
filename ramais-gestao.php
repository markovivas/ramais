<?php
/**
 * Plugin Name: Ramais - Gestão Simplificada
 * Description: Gerencie ramais telefônicos no banco de dados do WordPress com importação e exportação CSV. Shortcode: [lista_ramais]
 * Version: 2.2.1
 * Author: Marco Antonio Vivas
 * Text Domain: ramais-gestao
 */

defined('ABSPATH') || exit;

define('RAMAIS_GESTAO_VERSION', '2.2.1');
define('RAMAIS_GESTAO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('RAMAIS_GESTAO_PLUGIN_URL', plugin_dir_url(__FILE__));
define('RAMAIS_GESTAO_PER_PAGE', 100);

require_once RAMAIS_GESTAO_PLUGIN_DIR . 'includes/class-ramais-database.php';
require_once RAMAIS_GESTAO_PLUGIN_DIR . 'includes/class-ramais-admin.php';
require_once RAMAIS_GESTAO_PLUGIN_DIR . 'includes/class-ramais-frontend.php';

class Ramais_Gestao {
    private static $instance = null;
    public $database;
    public $admin;
    public $frontend;

    private function __construct() {
        $this->database = new Ramais_Gestao_Database();
        $this->admin = new Ramais_Gestao_Admin($this->database);
        $this->frontend = new Ramais_Gestao_Frontend($this->database);

        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        register_activation_hook(__FILE__, array($this->database, 'create_table'));
    }

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function load_textdomain() {
        load_plugin_textdomain('ramais-gestao', false, dirname(plugin_basename(__FILE__)) . '/languages/');
    }

    public function enqueue_assets() {
        global $post;
        if (is_singular() && $post instanceof WP_Post && has_shortcode($post->post_content, 'lista_ramais')) {
            $this->enqueue_frontend_assets();
        }
    }

    public function enqueue_frontend_assets() {
        if (!wp_style_is('ramais-gestao-css', 'enqueued')) {
            wp_enqueue_style('ramais-gestao-css', RAMAIS_GESTAO_PLUGIN_URL . 'assets/css/ramais.css', array(), RAMAIS_GESTAO_VERSION);
        }
        if (!wp_script_is('ramais-gestao-js', 'enqueued')) {
            wp_enqueue_script('ramais-gestao-js', RAMAIS_GESTAO_PLUGIN_URL . 'assets/js/ramais.js', array('jquery'), RAMAIS_GESTAO_VERSION, true);
            wp_localize_script('ramais-gestao-js', 'ramaisVars', array(
                'ajaxurl'    => admin_url('admin-ajax.php'),
                'nonce'      => wp_create_nonce('ramais_gestao_nonce'),
                'setoresMap' => $this->database->get_setores_map(),
            ));
        }
    }

    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'ramais-gestao') === false) {
            return;
        }
        wp_enqueue_style('ramais-gestao-admin-css', RAMAIS_GESTAO_PLUGIN_URL . 'assets/css/admin-ramais.css', array(), RAMAIS_GESTAO_VERSION);
        wp_enqueue_script('ramais-gestao-admin-js', RAMAIS_GESTAO_PLUGIN_URL . 'assets/js/admin-ramais.js', array('jquery'), RAMAIS_GESTAO_VERSION, true);
        wp_localize_script('ramais-gestao-admin-js', 'ramaisAdmin', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ramais_gestao_admin')
        ));
    }
}

Ramais_Gestao::get_instance();
