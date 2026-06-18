<?php if (empty($ramais)): ?>
    <p><?php echo !empty($search) ? 'Nenhum resultado encontrado para "' . esc_html($search) . '".' : 'Nenhum ramal cadastrado.'; ?></p>
<?php else: ?>
<table class="wp-list-table widefat fixed striped ramais-table">
    <thead>
        <tr>
            <th>#</th>
            <th>Ramal</th>
            <th>Responsável</th>
            <th>Secretaria</th>
            <th>Setor</th>
            <th>Email</th>
            <th style="width:140px;">Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php $linha = ($current_page - 1) * RAMAIS_GESTAO_PER_PAGE; ?>
        <?php foreach ($ramais as $original_idx => $r): $linha++; ?>
        <tr data-index="<?php echo $original_idx; ?>">
            <td><?php echo $linha; ?></td>
            <td class="ed" data-field="ramal"><?php echo esc_html($r['ramal']); ?></td>
            <td class="ed" data-field="responsavel"><?php echo esc_html($r['responsavel']); ?></td>
            <td class="ed" data-field="secretaria"><?php echo esc_html($r['secretaria']); ?></td>
            <td class="ed" data-field="setor"><?php echo esc_html($r['setor']); ?></td>
            <td class="ed" data-field="email"><?php echo esc_html($r['email']); ?></td>
            <td class="acoes">
                <button type="button" class="button btn-edit">Editar</button>
                <button type="button" class="button btn-del">Excluir</button>
                <button type="button" class="button button-primary btn-save" style="display:none;">Salvar</button>
                <button type="button" class="button btn-cancel" style="display:none;">Cancelar</button>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<div class="ramais-paginacao">
    <span class="paginacao-info"><?php echo $total; ?> registro(s) — Página <?php echo $current_page; ?> de <?php echo $pages; ?></span>
    <?php if ($pages > 1): ?>
    <span class="paginacao-links">
        <?php if ($current_page > 1): ?>
            <a href="#" class="button pag-link" data-page="1">&laquo;</a>
            <a href="#" class="button pag-link" data-page="<?php echo $current_page - 1; ?>">&lsaquo;</a>
        <?php endif; ?>
        <?php for ($p = max(1, $current_page - 3); $p <= min($pages, $current_page + 3); $p++): ?>
            <?php if ($p === $current_page): ?>
                <span class="button button-primary disabled"><?php echo $p; ?></span>
            <?php else: ?>
                <a href="#" class="button pag-link" data-page="<?php echo $p; ?>"><?php echo $p; ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if ($current_page < $pages): ?>
            <a href="#" class="button pag-link" data-page="<?php echo $current_page + 1; ?>">&rsaquo;</a>
            <a href="#" class="button pag-link" data-page="<?php echo $pages; ?>">&raquo;</a>
        <?php endif; ?>
    </span>
    <?php endif; ?>
</div>
<?php endif; ?>
