<?php
defined('ABSPATH') || exit;

class Ramais_Gestao_Admin {
    private $db;

    public function __construct($db) {
        $this->db = $db;
        add_action('admin_menu', array($this, 'add_menu'));
        add_action('admin_post_ramais_exportar_csv', array($this, 'export_csv'));
        add_action('wp_ajax_ramais_listar', array($this, 'ajax_list'));
        add_action('wp_ajax_ramais_adicionar', array($this, 'ajax_add'));
        add_action('wp_ajax_ramais_atualizar', array($this, 'ajax_update'));
        add_action('wp_ajax_ramais_excluir', array($this, 'ajax_delete'));
        add_action('wp_ajax_ramais_importar', array($this, 'ajax_import'));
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
        $export_url = wp_nonce_url(
            admin_url('admin-post.php?action=ramais_exportar_csv'),
            'ramais_exportar_csv'
        );
        $template_url = wp_nonce_url(
            admin_url('admin-post.php?action=ramais_exportar_csv&template=1'),
            'ramais_exportar_csv'
        );
        ?>
        <div class="wrap ramais-admin-wrap">
            <h1>Gerenciar Ramais</h1>
            <div class="ramais-toolbar">
                <button type="button" class="button button-primary" id="ramais-btn-add">Adicionar Ramal</button>
                <a href="<?php echo esc_url($export_url); ?>" class="button" id="ramais-btn-export">
                    <span class="dashicons dashicons-download"></span> Exportar CSV
                </a>
                <button type="button" class="button" id="ramais-btn-import">
                    <span class="dashicons dashicons-upload"></span> Importar CSV
                </button>
                <div class="ramais-toolbar-search">
                    <input type="text" id="ramais-search" placeholder="Buscar por ramal, nome ou setor..." class="regular-text">
                    <button type="button" class="button" id="ramais-btn-search">Pesquisar</button>
                    <button type="button" class="button" id="ramais-btn-reload">Recarregar</button>
                </div>
            </div>
            <div id="ramais-notice"></div>

            <div id="ramais-form-import" class="ramais-admin-panel" style="display:none;">
                <h2>Importar Ramais (CSV)</h2>
                <p class="description">
                    Envie um arquivo <code>.csv</code> com as colunas: <strong>Ramal, Responsavel, Secretaria, Setor, Email</strong> (aceita separador por vírgula <code>,</code> ou ponto e vírgula <code>;</code> do Excel).
                    <a href="<?php echo esc_url($template_url); ?>">Baixar modelo CSV</a>
                </p>
                <form id="form-import" enctype="multipart/form-data">
                    <table class="form-table">
                        <tr>
                            <th><label for="f-csv-file">Arquivo CSV</label></th>
                            <td><input type="file" name="csv_file" id="f-csv-file" accept=".csv,text/csv" required></td>
                        </tr>
                        <tr>
                            <th><label for="f-import-mode">Modo de importação</label></th>
                            <td>
                                <select name="mode" id="f-import-mode">
                                    <option value="append">Adicionar aos ramais existentes (ignora duplicados)</option>
                                    <option value="replace">Substituir toda a lista atual pelo arquivo enviado</option>
                                </select>
                            </td>
                        </tr>
                    </table>
                    <p class="submit">
                        <button type="submit" class="button button-primary" id="btn-import-submit">Importar Arquivo</button>
                        <button type="button" class="button" id="btn-import-cancel">Cancelar</button>
                    </p>
                </form>
            </div>

            <div id="ramais-form-add" class="ramais-admin-panel" style="display:none;">
                <h2>Novo Ramal</h2>
                <form id="form-add">
                    <table class="form-table">
                        <tr><th><label for="f-ramal">Ramal</label></th><td><input type="text" name="ramal" id="f-ramal" class="regular-text" required></td></tr>
                        <tr><th><label for="f-responsavel">Responsável</label></th><td><input type="text" name="responsavel" id="f-responsavel" class="regular-text" required></td></tr>
                        <tr><th><label for="f-secretaria">Secretaria</label></th><td><input type="text" name="secretaria" id="f-secretaria" class="regular-text" required></td></tr>
                        <tr><th><label for="f-setor">Setor</label></th><td><input type="text" name="setor" id="f-setor" class="regular-text" required></td></tr>
                        <tr><th><label for="f-email">Email</label></th><td><input type="email" name="email" id="f-email" class="regular-text"></td></tr>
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

    public function export_csv() {
        if (!current_user_can('manage_options')) {
            wp_die(__('Sem permissão para exportar ramais.', 'ramais-gestao'), 403);
        }
        check_admin_referer('ramais_exportar_csv');

        $is_template = !empty($_GET['template']);
        $filename = $is_template
            ? 'modelo-ramais.csv'
            : 'ramais-' . current_time('Y-m-d') . '.csv';

        if (ob_get_length()) {
            ob_end_clean();
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        // BOM UTF-8 para abertura correta de acentos no Excel
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, array('Ramal', 'Responsavel', 'Secretaria', 'Setor', 'Email'));

        if ($is_template) {
            fputcsv($output, array('32397100', 'Nome do Responsável', 'SARH', 'Portaria', 'contato@exemplo.gov.br'));
        } else {
            $ramais = $this->db->get_all_ramais();
            foreach ($ramais as $r) {
                fputcsv($output, array(
                    $r['ramal'] ?? '',
                    $r['responsavel'] ?? '',
                    $r['secretaria'] ?? '',
                    $r['setor'] ?? '',
                    $r['email'] ?? '',
                ));
            }
        }

        fclose($output);
        exit;
    }

    public function ajax_list() {
        check_ajax_referer('ramais_gestao_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(array('msg' => 'Permissão negada.'));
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
        if (!current_user_can('manage_options')) wp_send_json_error(array('msg' => 'Permissão negada.'));
        $data = array(
            'ramal' => $_POST['ramal'] ?? '',
            'responsavel' => $_POST['responsavel'] ?? '',
            'secretaria' => $_POST['secretaria'] ?? '',
            'setor' => $_POST['setor'] ?? '',
            'email' => $_POST['email'] ?? ''
        );
        $ok = $this->db->add_ramal($data);
        if ($ok) wp_send_json_success(array('msg' => 'Ramal adicionado.'));
        else wp_send_json_error(array('msg' => 'Erro ao adicionar. Verifique os campos obrigatórios.'));
    }

    public function ajax_update() {
        check_ajax_referer('ramais_gestao_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(array('msg' => 'Permissão negada.'));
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
        else wp_send_json_error(array('msg' => 'Erro ao atualizar. Verifique os campos obrigatórios.'));
    }

    public function ajax_delete() {
        check_ajax_referer('ramais_gestao_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(array('msg' => 'Permissão negada.'));
        $index = intval($_POST['index'] ?? -1);
        $ok = $this->db->delete_ramal($index);
        if ($ok) wp_send_json_success(array('msg' => 'Ramal excluído.'));
        else wp_send_json_error(array('msg' => 'Erro ao excluir.'));
    }

    public function ajax_import() {
        check_ajax_referer('ramais_gestao_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('msg' => 'Permissão negada.'));
        }

        if (empty($_FILES['csv_file']) || !isset($_FILES['csv_file']['error']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error(array('msg' => 'Selecione um arquivo CSV válido para importar.'));
        }

        $filename = sanitize_file_name($_FILES['csv_file']['name'] ?? '');
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($ext, array('csv', 'txt'), true)) {
            wp_send_json_error(array('msg' => 'Formato inválido. Envie um arquivo com extensão .csv.'));
        }

        $mode = (isset($_POST['mode']) && $_POST['mode'] === 'replace') ? 'replace' : 'append';
        $result = $this->db->import_csv($_FILES['csv_file']['tmp_name'], $mode);

        if (!empty($result['success'])) {
            wp_send_json_success(array('msg' => $result['message']));
        } else {
            wp_send_json_error(array('msg' => $result['message']));
        }
    }
}
