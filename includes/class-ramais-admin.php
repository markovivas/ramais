<?php
defined('ABSPATH') || exit;

class Ramais_Gestao_Admin {
    private $db;

    public function __construct($db) {
        $this->db = $db;
        add_action('admin_menu', array($this, 'add_menu'));
        add_action('wp_ajax_ramais_listar', array($this, 'ajax_list'));
        add_action('wp_ajax_ramais_adicionar', array($this, 'ajax_add'));
        add_action('wp_ajax_ramais_atualizar', array($this, 'ajax_update'));
        add_action('wp_ajax_ramais_excluir', array($this, 'ajax_delete'));
    }

    public function add_menu() {
        add_menu_page(
            'Ramais - Gestão Simplificada',
            'Ramais',
            'manage_options',
            'ramais-gestao',
            array($this, 'render'),
            'dashicons-phone',
            20
        );
    }

    public function render() {
        ?>
        <div class="wrap ramais-admin-wrap">
            <h1>Gerenciar Ramais</h1>
            <div class="ramais-toolbar">
                <button type="button" class="button button-primary" id="ramais-btn-add">Adicionar Ramal</button>
                <input type="text" id="ramais-search" placeholder="Buscar por ramal, nome ou setor..." class="regular-text">
                <button type="button" class="button" id="ramais-btn-search">Pesquisar</button>
                <button type="button" class="button" id="ramais-btn-reload">Recarregar</button>
            </div>
            <div id="ramais-notice"></div>
            <div id="ramais-form-add" style="display:none;">
                <h2>Novo Ramal</h2>
                <form id="form-add">
                    <table class="form-table">
                        <tr><th><label for="f-ramal">Ramal</label></th><td><input type="text" name="ramal" id="f-ramal" class="regular-text" required></td></tr>
                        <tr><th><label for="f-responsavel">Responsável</label></th><td><input type="text" name="responsavel" id="f-responsavel" class="regular-text" required></td></tr>
                        <tr><th><label for="f-secretaria">Secretaria</label></th><td><input type="text" name="secretaria" id="f-secretaria" class="regular-text" required></td></tr>
                        <tr><th><label for="f-setor">Setor</label></th><td><input type="text" name="setor" id="f-setor" class="regular-text" required></td></tr>
                        <tr><th><label for="f-email">Email</label></th><td><input type="email" name="email" id="f-email" class="regular-text" required></td></tr>
                    </table>
                    <p class="submit">
                        <button type="submit" class="button button-primary">Salvar</button>
                        <button type="button" class="button" id="btn-add-cancel">Cancelar</button>
                    </p>
                </form>
            </div>
            <div id="ramais-tabela"><p>Carregando...</p></div>
        </div>
        <?php
    }

    public function ajax_list() {
        check_ajax_referer('ramais_gestao_admin', 'nonce');
        $search = sanitize_text_field($_POST['search'] ?? '');
        $page = max(1, intval($_POST['page'] ?? 1));
        $filters = array();
        if ($search !== '') $filters['search'] = $search;
        $result = $this->db->get_filtered_ramais($filters, $page);
        $ramais = $result['data'];
        $total = $result['total'];
        $pages = $result['pages'];
        $current_page = $result['current_page'];
        ob_start();
        include RAMAIS_GESTAO_PLUGIN_DIR . 'templates/admin-tabela.php';
        wp_send_json_success(ob_get_clean());
    }

    public function ajax_add() {
        check_ajax_referer('ramais_gestao_admin', 'nonce');
        $data = array(
            'ramal' => $_POST['ramal'] ?? '',
            'responsavel' => $_POST['responsavel'] ?? '',
            'secretaria' => $_POST['secretaria'] ?? '',
            'setor' => $_POST['setor'] ?? '',
            'email' => $_POST['email'] ?? ''
        );
        $ok = $this->db->add_ramal($data);
        if ($ok) wp_send_json_success(array('msg' => 'Ramal adicionado.'));
        else wp_send_json_error(array('msg' => 'Erro ao adicionar.'));
    }

    public function ajax_update() {
        check_ajax_referer('ramais_gestao_admin', 'nonce');
        $index = intval($_POST['index'] ?? -1);
        $data = array(
            'ramal' => $_POST['ramal'] ?? '',
            'responsavel' => $_POST['responsavel'] ?? '',
            'secretaria' => $_POST['secretaria'] ?? '',
            'setor' => $_POST['setor'] ?? '',
            'email' => $_POST['email'] ?? ''
        );
        $ok = $this->db->update_ramal($index, $data);
        if ($ok) wp_send_json_success(array('msg' => 'Ramal atualizado.'));
        else wp_send_json_error(array('msg' => 'Erro ao atualizar.'));
    }

    public function ajax_delete() {
        check_ajax_referer('ramais_gestao_admin', 'nonce');
        $index = intval($_POST['index'] ?? -1);
        $ok = $this->db->delete_ramal($index);
        if ($ok) wp_send_json_success(array('msg' => 'Ramal excluído.'));
        else wp_send_json_error(array('msg' => 'Erro ao excluir.'));
    }
}
