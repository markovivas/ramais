jQuery(document).ready(function ($) {
    'use strict';

    var $container = $('.ramais-container');
    if (!$container.length) {
        return;
    }

    var debounceDelay = 280;
    var debounceTimer = null;
    var currentRequest = null;
    var toastTimer = null;

    var $search     = $('#ramais-search');
    var $clearBtn   = $('#ramais-clear-search');
    var $secretaria = $('#ramais-secretaria');
    var $setor      = $('#ramais-setor');
    var $resetBtn   = $('#ramais-reset-filters');
    var $results    = $('.ramais-results');

    var perPage = parseInt($container.attr('data-per-page'), 10) || 100;
    var sortBy  = $container.attr('data-sort-by') || 'responsavel';
    var sortDir = $container.attr('data-sort-dir') || 'asc';

    function updateControlVisibility() {
        var searchVal = $.trim($search.val());
        var secVal    = $secretaria.val();
        var setVal    = $setor.val();

        if (searchVal !== '') {
            $clearBtn.removeAttr('hidden');
        } else {
            $clearBtn.attr('hidden', 'hidden');
        }

        if (searchVal !== '' || secVal !== '' || setVal !== '') {
            $resetBtn.removeAttr('hidden');
        } else {
            $resetBtn.attr('hidden', 'hidden');
        }
    }

    function updateSetorOptions() {
        if (!window.ramaisVars || !window.ramaisVars.setoresMap) {
            return;
        }
        var map = window.ramaisVars.setoresMap;
        var sec = $secretaria.val();
        var prevSetor = $setor.val();
        var list = (sec && map[sec]) ? map[sec] : (map['__all__'] || []);

        $setor.empty();
        $setor.append($('<option>', { value: '', text: 'Todos os Setores' }));

        var stillExists = false;
        $.each(list, function (_, item) {
            if (item === prevSetor) {
                stillExists = true;
            }
            $setor.append($('<option>', { value: item, text: item }));
        });

        $setor.val(stillExists ? prevSetor : '');
    }

    function syncUrl(page) {
        if (!window.history || !window.history.replaceState) {
            return;
        }
        var url = new URL(window.location.href);
        var params = url.searchParams;

        var searchVal = $.trim($search.val());
        var secVal    = $secretaria.val();
        var setVal    = $setor.val();

        if (searchVal) params.set('ramais_search', searchVal); else params.delete('ramais_search');
        if (secVal) params.set('ramais_secretaria', secVal); else params.delete('ramais_secretaria');
        if (setVal) params.set('ramais_setor', setVal); else params.delete('ramais_setor');
        if (sortBy && sortBy !== 'responsavel') params.set('ramais_sort', sortBy); else params.delete('ramais_sort');
        if (sortDir && sortDir !== 'asc') params.set('ramais_dir', sortDir); else params.delete('ramais_dir');
        if (page && page > 1) params.set('ramais_page', page); else params.delete('ramais_page');

        window.history.replaceState({}, '', url.pathname + (params.toString() ? '?' + params.toString() : '') + url.hash);
    }

    function filterRamais(page, scrollTop) {
        page = page || 1;
        clearTimeout(debounceTimer);

        if (currentRequest && currentRequest.readyState !== 4) {
            currentRequest.abort();
        }

        updateControlVisibility();
        $results.addClass('is-loading');

        currentRequest = $.ajax({
            url: ramaisVars.ajaxurl,
            type: 'POST',
            data: {
                action: 'filtrar_ramais',
                nonce: ramaisVars.nonce,
                search: $.trim($search.val()),
                secretaria: $secretaria.val(),
                setor: $setor.val(),
                sort_by: sortBy,
                sort_dir: sortDir,
                page: page,
                per_page: perPage
            },
            success: function (response) {
                $results.removeClass('is-loading');
                if (response && response.success) {
                    $results.html(response.data);
                    syncUrl(page);
                    if (scrollTop) {
                        var offsetTop = Math.max(0, $container.offset().top - 100);
                        $('html, body').animate({ scrollTop: offsetTop }, 220);
                    }
                } else {
                    $results.html('<p class="ramais-error">Erro ao carregar os dados dos ramais.</p>');
                }
            },
            error: function (xhr, status) {
                if (status === 'abort') {
                    return;
                }
                $results.removeClass('is-loading');
                $results.html('<p class="ramais-error">Erro na comunicação com o servidor. Tente novamente.</p>');
            }
        });
    }

    function resetAllFilters() {
        $search.val('');
        $secretaria.val('');
        updateSetorOptions();
        $setor.val('');
        filterRamais(1, false);
    }

    function showToast(text) {
        var $toast = $('.ramais-toast');
        if (!$toast.length) {
            $toast = $('<div class="ramais-toast" role="status" aria-live="polite"></div>').appendTo('body');
        }
        $toast.text(text).addClass('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            $toast.removeClass('is-visible');
        }, 2000);
    }

    function copyText(text) {
        function markCopied() {
            showToast('Copiado: ' + text);
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(markCopied).catch(function () {
                fallbackCopy(text, markCopied);
            });
        } else {
            fallbackCopy(text, markCopied);
        }
    }

    function fallbackCopy(text, onSuccess) {
        var el = document.createElement('textarea');
        el.value = text;
        el.setAttribute('readonly', '');
        el.style.position = 'absolute';
        el.style.left = '-9999px';
        document.body.appendChild(el);
        el.select();
        try {
            if (document.execCommand('copy')) {
                onSuccess();
            }
        } catch (err) {
            // Silent fallback
        }
        document.body.removeChild(el);
    }

    // Busca com debounce
    $search.on('input', function () {
        updateControlVisibility();
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function () {
            filterRamais(1, false);
        }, debounceDelay);
    });

    // Limpar campo de busca
    $clearBtn.on('click', function () {
        $search.val('').focus();
        filterRamais(1, false);
    });

    // Secretaria -> atualiza Setores em cascata e filtra
    $secretaria.on('change', function () {
        updateSetorOptions();
        filterRamais(1, false);
    });

    // Setor -> filtra
    $setor.on('change', function () {
        filterRamais(1, false);
    });

    // Limpar todos os filtros
    $resetBtn.on('click', resetAllFilters);
    $container.on('click', '.js-ramais-reset', resetAllFilters);

    // Clicar no badge de Secretaria na tabela filtra por ela
    $container.on('click', '.ramais-badge-secretaria', function () {
        var sec = $(this).data('secretaria');
        if (!sec) {
            return;
        }
        if ($secretaria.val() === sec) {
            $secretaria.val('');
        } else {
            $secretaria.val(sec);
        }
        updateSetorOptions();
        filterRamais(1, true);
    });

    // Ordenação por coluna
    $container.on('click', '.ramais-sort-btn', function () {
        var clickedSort = $(this).data('sort');
        if (!clickedSort) {
            return;
        }
        if (sortBy === clickedSort) {
            sortDir = (sortDir === 'asc') ? 'desc' : 'asc';
        } else {
            sortBy = clickedSort;
            sortDir = 'asc';
        }
        filterRamais(1, false);
    });

    // Paginação
    $container.on('click', '.ramais-page-link', function (e) {
        e.preventDefault();
        var page = parseInt($(this).data('page'), 10);
        if (!page || $(this).hasClass('active')) {
            return;
        }
        filterRamais(page, true);
    });

    // Clicar no número do ramal copia para a área de transferência
    $container.on('click', '.ramais-phone-badge[data-copy]', function (e) {
        e.preventDefault();
        var value = $(this).attr('data-copy');
        if (value) {
            copyText(value);
        }
    });

    // Popover de e-mail por clique (complementando hover/foco)
    function closeEmailPopovers($except) {
        $container.find('.ramais-email-cell.is-open').each(function () {
            if (!$except || this !== $except[0]) {
                $(this).removeClass('is-open');
                $(this).find('.ramais-email-trigger').attr('aria-expanded', 'false');
            }
        });
    }

    $container.on('click', '.ramais-email-trigger', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var $cell = $(this).closest('.ramais-email-cell');
        var willOpen = !$cell.hasClass('is-open');
        closeEmailPopovers($cell);
        $cell.toggleClass('is-open', willOpen);
        $(this).attr('aria-expanded', willOpen ? 'true' : 'false');
    });

    $(document).on('click', function (e) {
        if (!$(e.target).closest('.ramais-email-cell').length) {
            closeEmailPopovers();
        }
    });

    $(document).on('keydown', function (e) {
        if (e.key === 'Escape') {
            closeEmailPopovers();
        }
    });

    updateControlVisibility();
});
