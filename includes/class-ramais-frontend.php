<?php
defined('ABSPATH') || exit;

class Ramais_Gestao_Frontend {
    private $db;

    public function __construct($db) {
        $this->db = $db;
        add_shortcode('lista_ramais', array($this, 'render'));
        add_action('wp_ajax_filtrar_ramais', array($this, 'ajax_filter'));
        add_action('wp_ajax_nopriv_filtrar_ramais', array($this, 'ajax_filter'));
    }

    public function render($atts) {
        $atts = shortcode_atts(array('per_page' => RAMAIS_GESTAO_PER_PAGE), $atts);
        $page = isset($_GET['ramais_page']) ? absint($_GET['ramais_page']) : 1;
        $filters = array(
            'search' => isset($_GET['ramais_search']) ? sanitize_text_field($_GET['ramais_search']) : '',
            'secretaria' => isset($_GET['ramais_secretaria']) ? sanitize_text_field($_GET['ramais_secretaria']) : '',
            'setor' => isset($_GET['ramais_setor']) ? sanitize_text_field($_GET['ramais_setor']) : ''
        );
        $data = $this->db->get_filtered_ramais($filters, $page, $atts['per_page']);
        $ramais = $data['data'];
        $total_pages = $data['pages'];
        $current_page = $data['current_page'];
        ob_start();
        include RAMAIS_GESTAO_PLUGIN_DIR . 'templates/lista-ramais.php';
        return ob_get_clean();
    }

    public function ajax_filter() {
        check_ajax_referer('ramais_gestao_nonce', 'nonce');
        $page = isset($_POST['page']) ? absint($_POST['page']) : 1;
        $filters = array(
            'search' => isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '',
            'secretaria' => isset($_POST['secretaria']) ? sanitize_text_field($_POST['secretaria']) : '',
            'setor' => isset($_POST['setor']) ? sanitize_text_field($_POST['setor']) : ''
        );
        $data = $this->db->get_filtered_ramais($filters, $page);
        $ramais = $data['data'];
        $total_pages = $data['pages'];
        $current_page = $data['current_page'];
        $is_results_section = true;
        ob_start();
        include RAMAIS_GESTAO_PLUGIN_DIR . 'templates/lista-ramais.php';
        wp_send_json_success(ob_get_clean());
    }
}
