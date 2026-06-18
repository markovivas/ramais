<?php
defined('ABSPATH') || exit;

class Ramais_Gestao_Database {
    private $csv_file;
    private $columns = array('ramal', 'responsavel', 'secretaria', 'setor', 'email');

    public function __construct() {
        $this->csv_file = RAMAIS_GESTAO_CSV_FILE;
        $this->ensure_csv_exists();
    }

    private function ensure_csv_exists() {
        $dir = dirname($this->csv_file);
        if (!file_exists($dir)) {
            wp_mkdir_p($dir);
        }
        if (!file_exists($this->csv_file)) {
            $handle = fopen($this->csv_file, 'w');
            if ($handle) {
                fputcsv($handle, array('Ramal', 'Responsavel', 'Secretaria', 'Setor', 'Email'));
                fclose($handle);
            }
        }
    }

    public function get_all_ramais() {
        if (!file_exists($this->csv_file)) {
            return array();
        }
        $ramais = array();
        $handle = fopen($this->csv_file, 'r');
        if ($handle) {
            fgetcsv($handle);
            while (($data = fgetcsv($handle)) !== false) {
                if (count($data) >= count($this->columns)) {
                    $row = array_combine($this->columns, array_slice($data, 0, count($this->columns)));
                    $ramais[] = $row;
                }
            }
            fclose($handle);
        }
        return $ramais;
    }

    public function get_filtered_ramais($filters = array(), $page = 1, $per_page = RAMAIS_GESTAO_PER_PAGE) {
        $all = $this->get_all_ramais();
        $filtered = array();
        foreach ($all as $idx => $r) {
            $match = true;
            if (!empty($filters['search'])) {
                $s = strtolower($filters['search']);
                $match = false;
                foreach ($r as $v) {
                    if (strpos(strtolower($v), $s) !== false) { $match = true; break; }
                }
            }
            if ($match && !empty($filters['secretaria']) && $r['secretaria'] !== $filters['secretaria']) $match = false;
            if ($match && !empty($filters['setor']) && $r['setor'] !== $filters['setor']) $match = false;
            if ($match) $filtered[$idx] = $r;
        }
        uasort($filtered, function($a, $b) {
            return strcasecmp($a['responsavel'], $b['responsavel']);
        });
        $total = count($filtered);
        $pages = max(1, ceil($total / $per_page));
        $page = min($page, $pages);
        $offset = ($page - 1) * $per_page;
        return array(
            'data' => array_slice($filtered, $offset, $per_page, true),
            'total' => $total,
            'pages' => $pages,
            'current_page' => $page
        );
    }

    public function add_ramal($data) {
        $row = array();
        foreach ($this->columns as $col) {
            $row[$col] = $this->sanitize($col, $data[$col] ?? '');
        }
        if (!$this->validate($row)) return false;
        $handle = fopen($this->csv_file, 'a');
        if (!$handle) return false;
        $ok = fputcsv($handle, $row);
        fclose($handle);
        return (bool)$ok;
    }

    public function update_ramal($index, $data) {
        $ramais = $this->get_all_ramais();
        if (!isset($ramais[$index])) return false;
        $row = array();
        foreach ($this->columns as $col) {
            $row[$col] = $this->sanitize($col, $data[$col] ?? $ramais[$index][$col]);
        }
        if (!$this->validate($row)) return false;
        $ramais[$index] = $row;
        return $this->write_all($ramais);
    }

    public function delete_ramal($index) {
        $ramais = $this->get_all_ramais();
        if (!isset($ramais[$index])) return false;
        array_splice($ramais, $index, 1);
        return $this->write_all($ramais);
    }

    public function get_unique_values($field) {
        $ramais = $this->get_all_ramais();
        $values = array_column($ramais, $field);
        $unique = array_unique($values);
        sort($unique);
        return $unique;
    }

    private function write_all($ramais) {
        $handle = fopen($this->csv_file, 'w');
        if (!$handle) return false;
        fputcsv($handle, array('Ramal', 'Responsavel', 'Secretaria', 'Setor', 'Email'));
        foreach ($ramais as $r) {
            fputcsv($handle, $r);
        }
        fclose($handle);
        return true;
    }

    private function sanitize($field, $value) {
        switch ($field) {
            case 'email': return sanitize_email($value);
            case 'ramal': return preg_replace('/[^0-9]/', '', $value);
            default: return sanitize_text_field($value);
        }
    }

    private function validate($data) {
        foreach ($data as $v) {
            if (empty($v)) return false;
        }
        return is_email($data['email']);
    }
}
