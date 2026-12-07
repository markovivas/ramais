<?php
defined('ABSPATH') || exit;

$is_results_section = isset($is_results_section) ? (bool) $is_results_section : false;

$current_search     = isset($filters['search']) ? (string) $filters['search'] : '';
$current_secretaria = isset($filters['secretaria']) ? (string) $filters['secretaria'] : '';
$current_setor      = isset($filters['setor']) ? (string) $filters['setor'] : '';
$current_sort_by    = isset($filters['sort_by']) ? (string) $filters['sort_by'] : 'responsavel';
$current_sort_dir   = isset($filters['sort_dir']) ? (string) $filters['sort_dir'] : 'asc';

$per_page    = isset($per_page) ? (int) $per_page : RAMAIS_GESTAO_PER_PAGE;
$total       = isset($total) ? (int) $total : count($ramais);
$total_all   = isset($total_all) ? (int) $total_all : $total;
$has_filters = ($current_search !== '' || $current_secretaria !== '' || $current_setor !== '');

if (!$is_results_section) {
    $secretarias = $this->db->get_unique_values('secretaria');
    $setores_map = $this->db->get_setores_map();
    if ($current_secretaria !== '' && isset($setores_map[$current_secretaria])) {
        $setores = $setores_map[$current_secretaria];
    } else {
        $setores = isset($setores_map['__all__']) ? $setores_map['__all__'] : $this->db->get_unique_values('setor');
    }
}

$render_sort_icon = function($column) use ($current_sort_by, $current_sort_dir) {
    $is_active = ($current_sort_by === $column);
    if ($is_active && $current_sort_dir === 'desc') {
        return '<svg class="ramais-sort-icon is-active" viewBox="0 0 16 16" aria-hidden="true"><path fill="currentColor" d="M8 11.5L3.5 6.5h9L8 11.5z"/></svg>';
    }
    if ($is_active) {
        return '<svg class="ramais-sort-icon is-active" viewBox="0 0 16 16" aria-hidden="true"><path fill="currentColor" d="M8 4.5l4.5 5h-9L8 4.5z"/></svg>';
    }
    return '<svg class="ramais-sort-icon" viewBox="0 0 16 16" aria-hidden="true"><path fill="currentColor" opacity="0.45" d="M8 3l3.5 4h-7L8 3zm0 10l-3.5-4h7L8 13z"/></svg>';
};
?>

<?php if (!$is_results_section) : ?>
<div class="ramais-container"
     data-per-page="<?php echo esc_attr($per_page); ?>"
     data-sort-by="<?php echo esc_attr($current_sort_by); ?>"
     data-sort-dir="<?php echo esc_attr($current_sort_dir); ?>">

    <div class="ramais-toolbar" role="search" aria-label="<?php esc_attr_e('Filtrar ramais telefônicos', 'ramais-gestao'); ?>">
        <div class="ramais-filtros">
            <div class="ramais-field ramais-field--search">
                <label for="ramais-search" class="ramais-label"><?php esc_html_e('Buscar', 'ramais-gestao'); ?></label>
                <div class="ramais-input-wrap">
                    <svg class="ramais-input-icon" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M14.5 14.5L18 18m-2-8a6 6 0 11-12 0 6 6 0 0112 0z"/>
                    </svg>
                    <input type="search"
                           id="ramais-search"
                           placeholder="<?php esc_attr_e('Nome, ramal, secretaria, setor ou e-mail...', 'ramais-gestao'); ?>"
                           value="<?php echo esc_attr($current_search); ?>"
                           autocomplete="off">
                    <button type="button"
                            id="ramais-clear-search"
                            class="ramais-input-clear"
                            aria-label="<?php esc_attr_e('Limpar busca', 'ramais-gestao'); ?>"
                            <?php echo $current_search === '' ? 'hidden' : ''; ?>>
                        <svg viewBox="0 0 16 16" aria-hidden="true">
                            <path fill="currentColor" d="M12.2 4.8L11.2 3.8 8 7 4.8 3.8 3.8 4.8 7 8l-3.2 3.2 1 1L8 9l3.2 3.2 1-1L9 8z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="ramais-field ramais-field--select">
                <label for="ramais-secretaria" class="ramais-label"><?php esc_html_e('Secretaria', 'ramais-gestao'); ?></label>
                <select id="ramais-secretaria">
                    <option value=""><?php esc_html_e('Todas as Secretarias', 'ramais-gestao'); ?></option>
                    <?php foreach ($secretarias as $secretaria) : ?>
                        <?php if (!empty($secretaria)) : ?>
                            <option value="<?php echo esc_attr($secretaria); ?>" <?php selected($current_secretaria, $secretaria); ?>>
                                <?php echo esc_html($secretaria); ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="ramais-field ramais-field--select">
                <label for="ramais-setor" class="ramais-label"><?php esc_html_e('Setor', 'ramais-gestao'); ?></label>
                <select id="ramais-setor">
                    <option value=""><?php esc_html_e('Todos os Setores', 'ramais-gestao'); ?></option>
                    <?php foreach ($setores as $setor) : ?>
                        <?php if (!empty($setor)) : ?>
                            <option value="<?php echo esc_attr($setor); ?>" <?php selected($current_setor, $setor); ?>>
                                <?php echo esc_html($setor); ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="ramais-field ramais-field--actions">
                <button type="button"
                        id="ramais-reset-filters"
                        class="ramais-btn-reset"
                        <?php echo $has_filters ? '' : 'hidden'; ?>>
                    <svg viewBox="0 0 16 16" aria-hidden="true">
                        <path fill="currentColor" d="M12.2 4.8L11.2 3.8 8 7 4.8 3.8 3.8 4.8 7 8l-3.2 3.2 1 1L8 9l3.2 3.2 1-1L9 8z"/>
                    </svg>
                    <span><?php esc_html_e('Limpar filtros', 'ramais-gestao'); ?></span>
                </button>
            </div>
        </div>
    </div>

    <div class="ramais-results" aria-live="polite">
<?php endif; ?>

        <div class="ramais-results-bar">
            <div class="ramais-results-count">
                <?php if ($has_filters) : ?>
                    <?php
                    printf(
                        /* translators: 1: filtered count, 2: total count */
                        wp_kses_post(_n(
                            '<strong>%1$d</strong> ramal encontrado (de %2$d cadastrados)',
                            '<strong>%1$d</strong> ramais encontrados (de %2$d cadastrados)',
                            $total,
                            'ramais-gestao'
                        )),
                        $total,
                        $total_all
                    );
                    ?>
                <?php else : ?>
                    <?php
                    printf(
                        /* translators: %d: total count */
                        wp_kses_post(_n(
                            '<strong>%d</strong> ramal cadastrado',
                            '<strong>%d</strong> ramais cadastrados',
                            $total,
                            'ramais-gestao'
                        )),
                        $total
                    );
                    ?>
                <?php endif; ?>
            </div>

            <?php if ($total > 0) : ?>
                <div class="ramais-results-hint">
                    <?php esc_html_e('Clique no número do ramal para copiar.', 'ramais-gestao'); ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (empty($ramais)) : ?>
            <div class="ramais-empty">
                <div class="ramais-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/>
                    </svg>
                </div>
                <p class="ramais-empty-title"><?php esc_html_e('Nenhum ramal encontrado', 'ramais-gestao'); ?></p>
                <p class="ramais-empty-desc"><?php esc_html_e('Tente buscar por outro termo ou remova os filtros aplicados.', 'ramais-gestao'); ?></p>
                <?php if ($has_filters) : ?>
                    <button type="button" class="ramais-btn-reset ramais-btn-reset--inline js-ramais-reset">
                        <?php esc_html_e('Mostrar todos os ramais', 'ramais-gestao'); ?>
                    </button>
                <?php endif; ?>
            </div>
        <?php else : ?>
            <div class="ramais-table-wrap">
                <table class="ramais-table">
                    <thead>
                        <tr>
                            <th scope="col" aria-sort="<?php echo $current_sort_by === 'ramal' ? ($current_sort_dir === 'desc' ? 'descending' : 'ascending') : 'none'; ?>">
                                <button type="button" class="ramais-sort-btn <?php echo $current_sort_by === 'ramal' ? 'is-sorted' : ''; ?>" data-sort="ramal">
                                    <span><?php esc_html_e('Ramal', 'ramais-gestao'); ?></span>
                                    <?php echo $render_sort_icon('ramal'); ?>
                                </button>
                            </th>
                            <th scope="col" aria-sort="<?php echo $current_sort_by === 'responsavel' ? ($current_sort_dir === 'desc' ? 'descending' : 'ascending') : 'none'; ?>">
                                <button type="button" class="ramais-sort-btn <?php echo $current_sort_by === 'responsavel' ? 'is-sorted' : ''; ?>" data-sort="responsavel">
                                    <span><?php esc_html_e('Responsável', 'ramais-gestao'); ?></span>
                                    <?php echo $render_sort_icon('responsavel'); ?>
                                </button>
                            </th>
                            <th scope="col" aria-sort="<?php echo $current_sort_by === 'secretaria' ? ($current_sort_dir === 'desc' ? 'descending' : 'ascending') : 'none'; ?>">
                                <button type="button" class="ramais-sort-btn <?php echo $current_sort_by === 'secretaria' ? 'is-sorted' : ''; ?>" data-sort="secretaria">
                                    <span><?php esc_html_e('Secretaria', 'ramais-gestao'); ?></span>
                                    <?php echo $render_sort_icon('secretaria'); ?>
                                </button>
                            </th>
                            <th scope="col" aria-sort="<?php echo $current_sort_by === 'setor' ? ($current_sort_dir === 'desc' ? 'descending' : 'ascending') : 'none'; ?>">
                                <button type="button" class="ramais-sort-btn <?php echo $current_sort_by === 'setor' ? 'is-sorted' : ''; ?>" data-sort="setor">
                                    <span><?php esc_html_e('Setor', 'ramais-gestao'); ?></span>
                                    <?php echo $render_sort_icon('setor'); ?>
                                </button>
                            </th>
                            <th scope="col" class="ramais-th-email"><?php esc_html_e('E-mail', 'ramais-gestao'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ramais as $ramal) :
                            $parts     = Ramais_Gestao_Frontend::format_ramal_parts($ramal['ramal'] ?? '');
                            $resp_name = trim((string) ($ramal['responsavel'] ?? ''));
                            $sec_name  = trim((string) ($ramal['secretaria'] ?? ''));
                            $set_name  = trim((string) ($ramal['setor'] ?? ''));
                            $email     = trim((string) ($ramal['email'] ?? ''));
                        ?>
                            <tr>
                                <td class="ramais-col-phone" data-label="<?php esc_attr_e('Ramal', 'ramais-gestao'); ?>">
                                    <div class="ramais-phone-cell">
                                        <button type="button"
                                                class="ramais-phone-badge"
                                                data-copy="<?php echo esc_attr($parts['display']); ?>"
                                                title="<?php echo esc_attr(sprintf(__('Copiar ramal %s', 'ramais-gestao'), $parts['display'])); ?>"
                                                aria-label="<?php echo esc_attr(sprintf(__('Copiar ramal %s', 'ramais-gestao'), $parts['display'])); ?>">
                                            <svg class="ramais-phone-icon" viewBox="0 0 16 16" aria-hidden="true">
                                                <path fill="currentColor" d="M3.654 1.328a.678.678 0 00-1.015-.063L1.605 2.3c-.483.484-.661 1.169-.45 1.77a17.568 17.568 0 004.168 6.608 17.569 17.569 0 006.608 4.168c.601.211 1.286.033 1.77-.45l1.034-1.034a.678.678 0 00-.063-1.015l-2.307-1.794a.678.678 0 00-.58-.122l-2.19.547a1.745 1.745 0 01-1.657-.459L5.482 8.062a1.745 1.745 0 01-.46-1.657l.548-2.19a.678.678 0 00-.122-.58L3.654 1.328z"/>
                                            </svg>
                                            <span class="ramais-phone-number">
                                                <?php if ($parts['prefix'] !== '') : ?>
                                                    <span class="ramais-prefix"><?php echo esc_html($parts['prefix']); ?></span>
                                                <?php endif; ?>
                                                <strong class="ramais-ext"><?php echo esc_html($parts['suffix']); ?></strong>
                                            </span>
                                        </button>
                                    </div>
                                </td>

                                <td class="ramais-col-person" data-label="<?php esc_attr_e('Responsável', 'ramais-gestao'); ?>">
                                    <span class="ramais-person-name"><?php echo esc_html($resp_name !== '' ? $resp_name : '—'); ?></span>
                                </td>

                                <td class="ramais-col-secretaria" data-label="<?php esc_attr_e('Secretaria', 'ramais-gestao'); ?>">
                                    <?php if ($sec_name !== '') : ?>
                                        <button type="button"
                                                class="ramais-badge-secretaria"
                                                data-secretaria="<?php echo esc_attr($sec_name); ?>"
                                                title="<?php echo esc_attr(sprintf(__('Filtrar por %s', 'ramais-gestao'), $sec_name)); ?>">
                                            <?php echo esc_html($sec_name); ?>
                                        </button>
                                    <?php else : ?>
                                        <span class="ramais-muted">—</span>
                                    <?php endif; ?>
                                </td>

                                <td class="ramais-col-setor" data-label="<?php esc_attr_e('Setor', 'ramais-gestao'); ?>">
                                    <span class="ramais-setor-text"><?php echo esc_html($set_name !== '' ? $set_name : '—'); ?></span>
                                </td>

                                <td class="ramais-col-email" data-label="<?php esc_attr_e('E-mail', 'ramais-gestao'); ?>">
                                    <?php if ($email !== '') : ?>
                                        <div class="ramais-email-cell">
                                            <button type="button"
                                                    class="ramais-email-trigger"
                                                    aria-expanded="false"
                                                    aria-label="<?php echo esc_attr(sprintf(__('Ver e-mail: %s', 'ramais-gestao'), $email)); ?>"
                                                    title="<?php echo esc_attr($email); ?>">
                                                <svg viewBox="0 0 16 16" aria-hidden="true">
                                                    <path fill="currentColor" d="M0 4a2 2 0 012-2h12a2 2 0 012 2v8a2 2 0 01-2 2H2a2 2 0 01-2-2V4zm2-1a1 1 0 00-1 1v.217l7 4.2 7-4.2V4a1 1 0 00-1-1H2zm13 2.383l-4.708 2.825L15 11.105V5.383zm-.034 6.876l-5.64-3.471L8 9.583l-1.326-.795-5.64 3.47A1 1 0 002 13h12a1 1 0 00.966-.741zM1 11.105l4.708-2.897L1 5.383v5.722z"/>
                                                </svg>
                                            </button>
                                            <div class="ramais-email-popover" role="dialog" aria-label="<?php esc_attr_e('Endereço de e-mail', 'ramais-gestao'); ?>">
                                                <a href="mailto:<?php echo esc_attr($email); ?>" class="ramais-email-link">
                                                    <?php echo esc_html($email); ?>
                                                </a>
                                            </div>
                                        </div>
                                    <?php else : ?>
                                        <span class="ramais-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1) : ?>
                <nav class="ramais-pagination" aria-label="<?php esc_attr_e('Paginação de ramais', 'ramais-gestao'); ?>">
                    <?php if ($current_page > 1) : ?>
                        <a href="#" class="ramais-page-link ramais-page-nav" data-page="<?php echo esc_attr($current_page - 1); ?>">
                            &lsaquo; <?php esc_html_e('Anterior', 'ramais-gestao'); ?>
                        </a>
                    <?php endif; ?>

                    <?php
                    $window = 2;
                    for ($i = 1; $i <= $total_pages; $i++) :
                        if ($i === 1 || $i === $total_pages || ($i >= $current_page - $window && $i <= $current_page + $window)) :
                    ?>
                            <a href="#"
                               class="ramais-page-link <?php echo $i === $current_page ? 'active' : ''; ?>"
                               data-page="<?php echo esc_attr($i); ?>"
                               <?php echo $i === $current_page ? 'aria-current="page"' : ''; ?>>
                                <?php echo esc_html($i); ?>
                            </a>
                    <?php
                        elseif ($i === $current_page - $window - 1 || $i === $current_page + $window + 1) :
                    ?>
                            <span class="ramais-page-ellipsis" aria-hidden="true">&hellip;</span>
                    <?php
                        endif;
                    endfor;
                    ?>

                    <?php if ($current_page < $total_pages) : ?>
                        <a href="#" class="ramais-page-link ramais-page-nav" data-page="<?php echo esc_attr($current_page + 1); ?>">
                            <?php esc_html_e('Próximo', 'ramais-gestao'); ?> &rsaquo;
                        </a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>

<?php if (!$is_results_section) : ?>
    </div>
</div>
<?php endif; ?>
