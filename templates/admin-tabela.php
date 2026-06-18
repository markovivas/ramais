<?php if (empty($ramais)): ?>
    <p>Nenhum ramal cadastrado.</p>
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
        <?php foreach ($ramais as $i => $r): ?>
        <tr data-index="<?php echo $i; ?>">
            <td><?php echo $i + 1; ?></td>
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
<?php endif; ?>
