jQuery(function($) {
    var searchTerm = '';
    var currentPage = 1;

    function carregarTabela() {
        $('#ramais-tabela').html('<p>Carregando...</p>');
        $.post(ramaisAdmin.ajaxurl, {
            action: 'ramais_listar',
            nonce: ramaisAdmin.nonce,
            search: searchTerm,
            page: currentPage
        }, function(r) {
            if (r.success) $('#ramais-tabela').html(r.data);
        });
    }

    function mostrarAviso(tipo, msg) {
        var c = tipo === 'ok' ? 'notice-success' : 'notice-error';
        var $notice = $('<div class="notice ' + c + ' notice-alt is-dismissible"></div>').append($('<p></p>').text(msg));
        $('#ramais-notice').empty().append($notice);
        setTimeout(function() { $('#ramais-notice').empty(); }, 5000);
    }

    function resetarBusca() {
        searchTerm = '';
        currentPage = 1;
        $('#ramais-search').val('');
    }

    carregarTabela();

    $('#ramais-btn-search').on('click', function() {
        searchTerm = $('#ramais-search').val();
        currentPage = 1;
        carregarTabela();
    });

    $('#ramais-search').on('keydown', function(e) {
        if (e.keyCode === 13) {
            $('#ramais-btn-search').click();
        }
    });

    $('#ramais-btn-reload').on('click', function() {
        resetarBusca();
        carregarTabela();
    });

    $(document).on('click', '.pag-link', function(e) {
        e.preventDefault();
        currentPage = $(this).data('page');
        carregarTabela();
    });

    $('#ramais-btn-add').on('click', function() {
        $('#ramais-form-import').slideUp();
        $('#ramais-form-add').slideToggle();
    });
    $('#btn-add-cancel').on('click', function() { $('#ramais-form-add').slideUp(); $('#form-add')[0].reset(); });

    $('#ramais-btn-import').on('click', function() {
        $('#ramais-form-add').slideUp();
        $('#ramais-form-import').slideToggle();
    });
    $('#btn-import-cancel').on('click', function() {
        $('#ramais-form-import').slideUp();
        $('#form-import')[0].reset();
    });

    $('#form-import').on('submit', function(e) {
        e.preventDefault();
        var fileInput = $('#f-csv-file')[0];
        if (!fileInput.files || !fileInput.files.length) {
            mostrarAviso('erro', 'Selecione um arquivo CSV.');
            return;
        }
        var mode = $('#f-import-mode').val();
        if (mode === 'replace' && !confirm('Tem certeza que deseja substituir toda a lista atual pelos ramais deste arquivo?')) {
            return;
        }

        var formData = new FormData();
        formData.append('action', 'ramais_importar');
        formData.append('nonce', ramaisAdmin.nonce);
        formData.append('mode', mode);
        formData.append('csv_file', fileInput.files[0]);

        var $btn = $('#btn-import-submit');
        $btn.prop('disabled', true).text('Importando...');

        $.ajax({
            url: ramaisAdmin.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(r) {
                $btn.prop('disabled', false).text('Importar Arquivo');
                if (r && r.success) {
                    mostrarAviso('ok', r.data.msg);
                    $('#form-import')[0].reset();
                    $('#ramais-form-import').slideUp();
                    resetarBusca();
                    carregarTabela();
                } else {
                    mostrarAviso('erro', (r && r.data && r.data.msg) ? r.data.msg : 'Erro ao importar arquivo.');
                }
            },
            error: function() {
                $btn.prop('disabled', false).text('Importar Arquivo');
                mostrarAviso('erro', 'Erro na comunicação com o servidor.');
            }
        });
    });

    $('#form-add').on('submit', function(e) {
        e.preventDefault();
        var data = $(this).serialize() + '&action=ramais_adicionar&nonce=' + ramaisAdmin.nonce;
        $.post(ramaisAdmin.ajaxurl, data, function(r) {
            if (r.success) {
                mostrarAviso('ok', r.data.msg);
                $('#form-add')[0].reset();
                $('#ramais-form-add').slideUp();
                resetarBusca();
                carregarTabela();
            } else {
                mostrarAviso('erro', r.data.msg);
            }
        });
    });

    $(document).on('click', '.btn-edit', function() {
        var row = $(this).closest('tr');
        row.find('.ed').each(function() {
            var v = $(this).text().trim();
            var f = $(this).data('field');
            $(this).html('<input type="text" name="' + f + '" value="' + v.replace(/"/g, '&quot;') + '" class="campo-editar">');
        });
        row.find('.btn-edit, .btn-del').hide();
        row.find('.btn-save, .btn-cancel').show();
    });

    $(document).on('click', '.btn-cancel', carregarTabela);

    $(document).on('click', '.btn-save', function() {
        var row = $(this).closest('tr');
        var data = {
            action: 'ramais_atualizar',
            nonce: ramaisAdmin.nonce,
            index: row.data('index'),
            ramal: row.find('input[name="ramal"]').val(),
            responsavel: row.find('input[name="responsavel"]').val(),
            secretaria: row.find('input[name="secretaria"]').val(),
            setor: row.find('input[name="setor"]').val(),
            email: row.find('input[name="email"]').val()
        };
        $.post(ramaisAdmin.ajaxurl, data, function(r) {
            if (r.success) { mostrarAviso('ok', r.data.msg); carregarTabela(); }
            else { mostrarAviso('erro', r.data.msg); }
        });
    });

    $(document).on('click', '.btn-del', function() {
        if (!confirm('Excluir este ramal?')) return;
        var idx = $(this).closest('tr').data('index');
        $.post(ramaisAdmin.ajaxurl, { action: 'ramais_excluir', nonce: ramaisAdmin.nonce, index: idx }, function(r) {
            if (r.success) {
                mostrarAviso('ok', r.data.msg);
                resetarBusca();
                carregarTabela();
            }
            else { mostrarAviso('erro', r.data.msg); }
        });
    });
});
