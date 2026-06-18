<?php
defined('ABSPATH') || exit;

$is_results_section = isset($is_results_section) ? $is_results_section : false;

if (!$is_results_section) {
    $secretarias = $this->db->get_unique_values('secretaria');
    $setores = $this->db->get_unique_values('setor');
}

$current_search = isset($filters['search']) ? esc_attr($filters['search']) : '';
$current_secretaria = isset($filters['secretaria']) ? esc_attr($filters['secretaria']) : '';
$current_setor = isset($filters['setor']) ? esc_attr($filters['setor']) : '';
?>

<div class="ramais-container">
    <?php if (!$is_results_section): ?>
    <div class="ramais-filtros">
        <input type="text" id="ramais-search" 
               placeholder="<?php esc_attr_e('Buscar por ramal, nome ou setor...', 'ramais-gestao'); ?>" 
               value="<?php echo $current_search; ?>">
        
        <select id="ramais-secretaria">
            <option value=""><?php _e('Todas as Secretarias', 'ramais-gestao'); ?></option>
            <?php foreach ($secretarias as $secretaria): ?>
                <?php if (!empty($secretaria)): ?>
                    <option value="<?php echo esc_attr($secretaria); ?>" 
                        <?php selected($current_secretaria, $secretaria); ?>>
                        <?php echo esc_html($secretaria); ?>
                    </option>
                <?php endif; ?>
            <?php endforeach; ?>
        </select>
        
        <select id="ramais-setor">
            <option value=""><?php _e('Todos os Setores', 'ramais-gestao'); ?></option>
            <?php foreach ($setores as $setor): ?>
                <?php if (!empty($setor)): ?>
                    <option value="<?php echo esc_attr($setor); ?>" 
                        <?php selected($current_setor, $setor); ?>>
                        <?php echo esc_html($setor); ?>
                    </option>
                <?php endif; ?>
            <?php endforeach; ?>
        </select>
    </div>
    <?php endif; ?>

    <div class="ramais-results">
        <?php if (empty($ramais)): ?>
            <p class="ramais-no-results">
                <?php _e('Nenhum ramal encontrado com os filtros atuais.', 'ramais-gestao'); ?>
            </p>
        <?php else: ?>
            <table class="ramais-table">
                <thead>
                    <tr>
                        <th><?php _e('Ramal', 'ramais-gestao'); ?></th>
                        <th><?php _e('Responsável', 'ramais-gestao'); ?></th>
                        <th><?php _e('Secretaria', 'ramais-gestao'); ?></th>
                        <th><?php _e('Setor', 'ramais-gestao'); ?></th>
                        <th><?php _e('Email', 'ramais-gestao'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ramais as $ramal): ?>
                        <tr>
                            <td><?php echo esc_html($ramal['ramal']); ?></td>
                            <td><?php echo esc_html($ramal['responsavel']); ?></td>
                            <td><?php echo esc_html($ramal['secretaria']); ?></td>
                            <td><?php echo esc_html($ramal['setor']); ?></td>
                            <td>
                                <?php if (!empty($ramal['email'])): ?>
                                    <a href="mailto:<?php echo esc_attr($ramal['email']); ?>">
                                        <?php echo esc_html($ramal['email']); ?>
                                    </a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ($total_pages > 1): ?>
                <div class="ramais-pagination">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="#" class="ramais-page-link <?php echo $i === $current_page ? 'active' : ''; ?>" 
                           data-page="<?php echo $i; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>