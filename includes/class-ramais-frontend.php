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
        if (class_exists('Ramais_Gestao')) {
            Ramais_Gestao::get_instance()->enqueue_frontend_assets();
        }

        $atts = shortcode_atts(array('per_page' => RAMAIS_GESTAO_PER_PAGE), $atts);
        $per_page = max(1, min(500, absint($atts['per_page'])));
        $page = isset($_GET['ramais_page']) ? max(1, absint($_GET['ramais_page'])) : 1;

        $filters = array(
            'search'     => isset($_GET['ramais_search']) ? sanitize_text_field(wp_unslash($_GET['ramais_search'])) : '',
            'secretaria' => isset($_GET['ramais_secretaria']) ? sanitize_text_field(wp_unslash($_GET['ramais_secretaria'])) : '',
            'setor'      => isset($_GET['ramais_setor']) ? sanitize_text_field(wp_unslash($_GET['ramais_setor'])) : '',
            'sort_by'    => isset($_GET['ramais_sort']) ? sanitize_key($_GET['ramais_sort']) : 'responsavel',
            'sort_dir'   => (isset($_GET['ramais_dir']) && strtolower($_GET['ramais_dir']) === 'desc') ? 'desc' : 'asc',
        );

        $data = $this->db->get_filtered_ramais($filters, $page, $per_page);
        $ramais = $data['data'];
        $total = $data['total'];
        $total_all = $data['total_all'];
        $total_pages = $data['pages'];
        $current_page = $data['current_page'];

        ob_start();
        include RAMAIS_GESTAO_PLUGIN_DIR . 'templates/lista-ramais.php';
        return ob_get_clean();
    }

    public function ajax_filter() {
        check_ajax_referer('ramais_gestao_nonce', 'nonce');
        $page = isset($_POST['page']) ? max(1, absint($_POST['page'])) : 1;
        $per_page = isset($_POST['per_page']) ? max(1, min(500, absint($_POST['per_page']))) : RAMAIS_GESTAO_PER_PAGE;

        $filters = array(
            'search'     => isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '',
            'secretaria' => isset($_POST['secretaria']) ? sanitize_text_field(wp_unslash($_POST['secretaria'])) : '',
            'setor'      => isset($_POST['setor']) ? sanitize_text_field(wp_unslash($_POST['setor'])) : '',
            'sort_by'    => isset($_POST['sort_by']) ? sanitize_key($_POST['sort_by']) : 'responsavel',
            'sort_dir'   => (isset($_POST['sort_dir']) && strtolower($_POST['sort_dir']) === 'desc') ? 'desc' : 'asc',
        );

        $data = $this->db->get_filtered_ramais($filters, $page, $per_page);
        $ramais = $data['data'];
        $total = $data['total'];
        $total_all = $data['total_all'];
        $total_pages = $data['pages'];
        $current_page = $data['current_page'];
        $is_results_section = true;

        ob_start();
        include RAMAIS_GESTAO_PLUGIN_DIR . 'templates/lista-ramais.php';
        wp_send_json_success(ob_get_clean());
    }

    /**
     * Formata um número de ramal/telefone separando prefixo e últimos 4 dígitos.
     *
     * @param string $raw Número bruto.
     * @return array{digits: string, prefix: string, suffix: string, display: string}
     */
    public static function format_ramal_parts($raw) {
        $raw_str = trim((string) $raw);
        $digits = preg_replace('/\D+/', '', $raw_str);

        if (strlen($digits) === 8) {
            return array(
                'digits'  => $digits,
                'prefix'  => substr($digits, 0, 4) . '-',
                'suffix'  => substr($digits, 4),
                'display' => substr($digits, 0, 4) . '-' . substr($digits, 4),
            );
        }

        if (strlen($digits) === 9) {
            return array(
                'digits'  => $digits,
                'prefix'  => substr($digits, 0, 5) . '-',
                'suffix'  => substr($digits, 5),
                'display' => substr($digits, 0, 5) . '-' . substr($digits, 5),
            );
        }

        return array(
            'digits'  => $digits !== '' ? $digits : $raw_str,
            'prefix'  => '',
            'suffix'  => $raw_str,
            'display' => $raw_str,
        );
    }
}
