<?php
defined('ABSPATH') || exit;

class Ramais_Gestao_Database {
    const DB_VERSION = '2.2.0';

    private $table_name;
    private $columns = array('ramal', 'responsavel', 'secretaria', 'setor', 'email');

    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'ramais_gestao';
        $this->maybe_create_table();
    }

    public function get_table_name() {
        return $this->table_name;
    }

    private function maybe_create_table() {
        if (get_option('ramais_gestao_db_version') !== self::DB_VERSION) {
            $this->create_table();
        }
    }

    public function create_table() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE {$this->table_name} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            ramal varchar(32) NOT NULL DEFAULT '',
            responsavel varchar(191) NOT NULL DEFAULT '',
            secretaria varchar(120) NOT NULL DEFAULT '',
            setor varchar(191) NOT NULL DEFAULT '',
            email varchar(191) NOT NULL DEFAULT '',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY idx_secretaria (secretaria),
            KEY idx_setor (setor),
            KEY idx_ramal (ramal)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
        update_option('ramais_gestao_db_version', self::DB_VERSION);
    }

    public function get_all_ramais() {
        global $wpdb;

        $rows = $wpdb->get_results(
            "SELECT id, ramal, responsavel, secretaria, setor, email FROM {$this->table_name} ORDER BY responsavel ASC",
            ARRAY_A
        );

        return is_array($rows) ? $rows : array();
    }

    private function normalize_search($value) {
        $text = remove_accents((string) $value);
        return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    }

    public function get_filtered_ramais($filters = array(), $page = 1, $per_page = RAMAIS_GESTAO_PER_PAGE) {
        $all = $this->get_all_ramais();
        $total_all = count($all);
        $filtered = array();

        $search_raw = isset($filters['search']) ? trim((string) $filters['search']) : '';
        $search_norm = $search_raw !== '' ? $this->normalize_search($search_raw) : '';
        $search_digits = $search_raw !== '' ? preg_replace('/\D+/', '', $search_raw) : '';

        foreach ($all as $r) {
            $row_id = isset($r['id']) ? (int) $r['id'] : 0;
            $match = true;

            if ($search_norm !== '') {
                $match = false;
                foreach ($this->columns as $col) {
                    $v = $r[$col] ?? '';
                    if (strpos($this->normalize_search($v), $search_norm) !== false) {
                        $match = true;
                        break;
                    }
                }
                if (!$match && $search_digits !== '') {
                    $ramal_digits = preg_replace('/\D+/', '', (string) ($r['ramal'] ?? ''));
                    if ($ramal_digits !== '' && strpos($ramal_digits, $search_digits) !== false) {
                        $match = true;
                    }
                }
            }

            if ($match && !empty($filters['secretaria']) && $r['secretaria'] !== $filters['secretaria']) {
                $match = false;
            }
            if ($match && !empty($filters['setor']) && $r['setor'] !== $filters['setor']) {
                $match = false;
            }

            if ($match) {
                $filtered[$row_id] = $r;
            }
        }

        $allowed_sort = array('ramal', 'responsavel', 'secretaria', 'setor');
        $sort_by = (!empty($filters['sort_by']) && in_array($filters['sort_by'], $allowed_sort, true))
            ? $filters['sort_by']
            : 'responsavel';
        $sort_dir = (!empty($filters['sort_dir']) && strtolower($filters['sort_dir']) === 'desc') ? 'desc' : 'asc';

        uasort($filtered, function($a, $b) use ($sort_by, $sort_dir) {
            $val_a = remove_accents((string) ($a[$sort_by] ?? ''));
            $val_b = remove_accents((string) ($b[$sort_by] ?? ''));

            if ($sort_by === 'ramal') {
                $cmp = strnatcasecmp(preg_replace('/\D+/', '', $val_a), preg_replace('/\D+/', '', $val_b));
            } else {
                $cmp = strcasecmp($val_a, $val_b);
            }

            if ($cmp === 0 && $sort_by !== 'responsavel') {
                $cmp = strcasecmp(
                    remove_accents((string) ($a['responsavel'] ?? '')),
                    remove_accents((string) ($b['responsavel'] ?? ''))
                );
            }

            return $sort_dir === 'desc' ? -$cmp : $cmp;
        });

        $per_page = max(1, (int) $per_page);
        $total = count($filtered);
        $pages = max(1, (int) ceil($total / $per_page));
        $page = max(1, min((int) $page, $pages));
        $offset = ($page - 1) * $per_page;

        return array(
            'data'         => array_slice($filtered, $offset, $per_page, true),
            'total'        => $total,
            'total_all'    => $total_all,
            'pages'        => $pages,
            'current_page' => $page,
        );
    }

    public function get_setores_map() {
        $ramais = $this->get_all_ramais();
        $map = array('__all__' => array());
        foreach ($ramais as $r) {
            $sec = trim((string) ($r['secretaria'] ?? ''));
            $set = trim((string) ($r['setor'] ?? ''));
            if ($set === '') {
                continue;
            }
            $map['__all__'][$set] = true;
            if ($sec !== '') {
                if (!isset($map[$sec])) {
                    $map[$sec] = array();
                }
                $map[$sec][$set] = true;
            }
        }
        foreach ($map as $key => $setores) {
            $list = array_keys($setores);
            usort($list, function($a, $b) {
                return strcasecmp(remove_accents($a), remove_accents($b));
            });
            $map[$key] = $list;
        }
        return $map;
    }

    public function add_ramal($data) {
        global $wpdb;

        $row = array();
        foreach ($this->columns as $col) {
            $row[$col] = $this->sanitize($col, $data[$col] ?? '');
        }
        if (!$this->validate($row)) {
            return false;
        }

        $ok = $wpdb->insert(
            $this->table_name,
            $row,
            array('%s', '%s', '%s', '%s', '%s')
        );

        return $ok !== false;
    }

    public function update_ramal($id, $data) {
        global $wpdb;

        $id = (int) $id;
        if ($id <= 0) {
            return false;
        }

        $current = $wpdb->get_row(
            $wpdb->prepare("SELECT ramal, responsavel, secretaria, setor, email FROM {$this->table_name} WHERE id = %d", $id),
            ARRAY_A
        );

        if (!$current) {
            return false;
        }

        $row = array();
        foreach ($this->columns as $col) {
            $row[$col] = $this->sanitize($col, $data[$col] ?? $current[$col]);
        }
        if (!$this->validate($row)) {
            return false;
        }

        $ok = $wpdb->update(
            $this->table_name,
            $row,
            array('id' => $id),
            array('%s', '%s', '%s', '%s', '%s'),
            array('%d')
        );

        return $ok !== false;
    }

    public function delete_ramal($id) {
        global $wpdb;

        $id = (int) $id;
        if ($id <= 0) {
            return false;
        }

        $ok = $wpdb->delete(
            $this->table_name,
            array('id' => $id),
            array('%d')
        );

        return $ok !== false && $ok > 0;
    }

    public function get_unique_values($field) {
        global $wpdb;

        if (!in_array($field, $this->columns, true)) {
            return array();
        }

        $values = $wpdb->get_col(
            "SELECT DISTINCT {$field} FROM {$this->table_name} WHERE {$field} <> '' ORDER BY {$field} ASC"
        );

        if (!is_array($values)) {
            return array();
        }

        usort($values, function($a, $b) {
            return strcasecmp(remove_accents($a), remove_accents($b));
        });

        return $values;
    }

    /**
     * Importa ramais a partir de um arquivo CSV para a tabela do WordPress.
     *
     * @param string $file_path Caminho do arquivo CSV.
     * @param string $mode      'append' (adicionar aos existentes) ou 'replace' (substituir lista).
     * @return array{success: bool, message: string, imported: int, duplicates: int, invalid: int}
     */
    public function import_csv($file_path, $mode = 'append') {
        global $wpdb;

        if (!file_exists($file_path) || !is_readable($file_path)) {
            return array(
                'success'    => false,
                'message'    => 'Não foi possível ler o arquivo enviado.',
                'imported'   => 0,
                'duplicates' => 0,
                'invalid'    => 0,
            );
        }

        $raw_content = file_get_contents($file_path);
        if ($raw_content === false || trim($raw_content) === '') {
            return array(
                'success'    => false,
                'message'    => 'O arquivo CSV está vazio.',
                'imported'   => 0,
                'duplicates' => 0,
                'invalid'    => 0,
            );
        }

        $raw_content = preg_replace('/^\xEF\xBB\xBF/', '', $raw_content);

        if (function_exists('mb_check_encoding') && function_exists('mb_convert_encoding') && !mb_check_encoding($raw_content, 'UTF-8')) {
            $raw_content = mb_convert_encoding($raw_content, 'UTF-8', 'Windows-1252');
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw_content);
        $non_empty = array_values(array_filter($lines, function($line) {
            return trim($line) !== '';
        }));

        if (empty($non_empty)) {
            return array(
                'success'    => false,
                'message'    => 'Nenhuma linha válida encontrada no arquivo CSV.',
                'imported'   => 0,
                'duplicates' => 0,
                'invalid'    => 0,
            );
        }

        $first_line = $non_empty[0];
        $comma_cols = count(str_getcsv($first_line, ','));
        $semi_cols  = count(str_getcsv($first_line, ';'));
        $delimiter  = ($semi_cols > $comma_cols) ? ';' : ',';

        $first_row = str_getcsv($first_line, $delimiter);
        $col_map = array(
            'ramal'       => 0,
            'responsavel' => 1,
            'secretaria'  => 2,
            'setor'       => 3,
            'email'       => 4,
        );
        $start_idx = 0;

        $normalized_first = array_map(function($cell) {
            return $this->normalize_search(trim((string) $cell));
        }, $first_row);

        if (in_array('ramal', $normalized_first, true) || in_array('responsavel', $normalized_first, true)) {
            $start_idx = 1;
            $aliases = array(
                'ramal'       => array('ramal', 'telefone', 'numero'),
                'responsavel' => array('responsavel', 'nome', 'servidor'),
                'secretaria'  => array('secretaria', 'orgao'),
                'setor'       => array('setor', 'departamento', 'local'),
                'email'       => array('email', 'e-mail'),
            );
            foreach ($aliases as $target_col => $names) {
                foreach ($normalized_first as $idx => $hdr) {
                    if (in_array($hdr, $names, true)) {
                        $col_map[$target_col] = $idx;
                        break;
                    }
                }
            }
        }

        $parsed_rows = array();
        $invalid = 0;

        for ($i = $start_idx; $i < count($non_empty); $i++) {
            $cols = str_getcsv($non_empty[$i], $delimiter);
            $row = array();
            foreach ($this->columns as $col) {
                $pos = $col_map[$col];
                $val = isset($cols[$pos]) ? $cols[$pos] : '';
                $row[$col] = $this->sanitize($col, $val);
            }

            if (!$this->validate($row)) {
                $invalid++;
                continue;
            }
            $parsed_rows[] = $row;
        }

        if (empty($parsed_rows)) {
            return array(
                'success'    => false,
                'message'    => 'Nenhum ramal válido encontrado para importar. Verifique as colunas (Ramal, Responsavel, Secretaria, Setor, Email).',
                'imported'   => 0,
                'duplicates' => 0,
                'invalid'    => $invalid,
            );
        }

        $seen = array();
        if ($mode !== 'replace') {
            foreach ($this->get_all_ramais() as $item) {
                $seen[$this->row_signature($item)] = true;
            }
        }

        $to_insert = array();
        $duplicates = 0;

        foreach ($parsed_rows as $row) {
            $key = $this->row_signature($row);
            if (isset($seen[$key])) {
                $duplicates++;
                continue;
            }
            $seen[$key] = true;
            $to_insert[] = $row;
        }

        if (empty($to_insert) && $mode !== 'replace') {
            return array(
                'success'    => true,
                'message'    => sprintf('Nenhum registro novo adicionado (%d duplicado(s), %d inválido(s)).', $duplicates, $invalid),
                'imported'   => 0,
                'duplicates' => $duplicates,
                'invalid'    => $invalid,
            );
        }

        $wpdb->query('START TRANSACTION');

        if ($mode === 'replace') {
            $deleted = $wpdb->query("DELETE FROM {$this->table_name}");
            if ($deleted === false) {
                $wpdb->query('ROLLBACK');
                return array(
                    'success'    => false,
                    'message'    => 'Erro ao limpar a lista atual no banco de dados.',
                    'imported'   => 0,
                    'duplicates' => $duplicates,
                    'invalid'    => $invalid,
                );
            }
        }

        $imported = 0;
        foreach ($to_insert as $row) {
            $ok = $wpdb->insert(
                $this->table_name,
                $row,
                array('%s', '%s', '%s', '%s', '%s')
            );
            if ($ok === false) {
                $wpdb->query('ROLLBACK');
                return array(
                    'success'    => false,
                    'message'    => 'Erro ao gravar os registros no banco de dados.',
                    'imported'   => 0,
                    'duplicates' => $duplicates,
                    'invalid'    => $invalid,
                );
            }
            $imported++;
        }

        $wpdb->query('COMMIT');

        $parts = array(sprintf('%d ramal(is) importado(s)', $imported));
        if ($duplicates > 0) {
            $parts[] = sprintf('%d duplicado(s) ignorado(s)', $duplicates);
        }
        if ($invalid > 0) {
            $parts[] = sprintf('%d linha(s) inválida(s) ignorada(s)', $invalid);
        }

        return array(
            'success'    => true,
            'message'    => 'Importação concluída: ' . implode(', ', $parts) . '.',
            'imported'   => $imported,
            'duplicates' => $duplicates,
            'invalid'    => $invalid,
        );
    }

    private function row_signature($row) {
        return implode('|', array(
            preg_replace('/\D+/', '', (string) ($row['ramal'] ?? '')),
            $this->normalize_search($row['responsavel'] ?? ''),
            $this->normalize_search($row['secretaria'] ?? ''),
            $this->normalize_search($row['setor'] ?? ''),
        ));
    }

    private function sanitize($field, $value) {
        switch ($field) {
            case 'email': return sanitize_email($value);
            case 'ramal': return preg_replace('/[^0-9]/', '', $value);
            default: return sanitize_text_field($value);
        }
    }

    private function validate($data) {
        $required = array('ramal', 'responsavel', 'secretaria', 'setor');
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return false;
            }
        }
        if (!empty($data['email']) && !is_email($data['email'])) {
            return false;
        }
        return true;
    }
}
