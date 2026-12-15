(function () {
    'use strict';

    var script = document.currentScript;
    if (!script || !script.src) {
        return;
    }
    if (window.self !== window.top) {
        return;
    }

    var base = script.src.replace(/\/js\/aviso\.js(\?.*)?$/, '');
    var queue = [];

    function csrfHeaders() {
        if (typeof getAjaxCsrfToken === 'function') {
            return { 'X-Glpi-Csrf-Token': getAjaxCsrfToken() };
        }
        return {};
    }

    function ack(aviso, done) {
        $.ajax({
            url: base + '/ajax/ack.php',
            method: 'POST',
            data: { id: aviso.id },
            headers: csrfHeaders(),
            dataType: 'json'
        }).always(function () {
            if (done) {
                done();
            }
        });
    }

    function buildModal(aviso) {
        var confirmMode = aviso.mode === 1;
        var id = 'plugin-avisologin-modal-' + aviso.id;

        var $modal = $(
            '<div class="modal fade plugin-avisologin-modal" tabindex="-1" role="dialog" aria-modal="true"' +
            ' data-bs-backdrop="static" data-bs-keyboard="false">' +
            '  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">' +
            '    <div class="modal-content">' +
            '      <div class="modal-status bg-warning"></div>' +
            '      <div class="modal-header">' +
            '        <h5 class="modal-title"><i class="ti ti-alert-triangle me-2 text-warning"></i><span class="avisologin-title"></span></h5>' +
            '      </div>' +
            '      <div class="modal-body"><div class="avisologin-content rich_text_container"></div></div>' +
            '      <div class="modal-footer"></div>' +
            '    </div>' +
            '  </div>' +
            '</div>'
        ).attr('id', id);

        $modal.find('.avisologin-title').text(aviso.title);
        $modal.find('.avisologin-content').html(aviso.content);

        var $footer = $modal.find('.modal-footer');

        if (confirmMode) {
            var chkId = id + '-chk';
            var $chk = $('<div class="form-check me-auto">' +
                '<input class="form-check-input" type="checkbox">' +
                '<label class="form-check-label">Li e estou ciente deste aviso</label>' +
                '</div>');
            $chk.find('input').attr('id', chkId);
            $chk.find('label').attr('for', chkId);

            var $btn = $('<button type="button" class="btn btn-primary" disabled>' +
                '<i class="ti ti-check me-1"></i>Confirmar leitura</button>');

            $chk.find('input').on('change', function () {
                $btn.prop('disabled', !this.checked);
            });

            $btn.on('click', function () {
                $btn.prop('disabled', true);
                ack(aviso, function () {
                    hideModal($modal);
                });
            });

            $footer.append($chk, $btn);
        } else {
            var $close = $('<button type="button" class="btn btn-primary">' +
                '<i class="ti ti-check me-1"></i>Entendi</button>');
            $close.on('click', function () {
                ack(aviso);
                hideModal($modal);
            });
            $footer.append($close);
        }

        $modal.on('hidden.bs.modal', function () {
            $modal.remove();
            showNext();
        });

        return $modal;
    }

    function showModal($modal) {
        $('body').append($modal);
        var el = $modal.get(0);
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(el).show();
        } else if (typeof $modal.modal === 'function') {
            $modal.modal('show');
        } else {
            $modal.addClass('show').css('display', 'block');
            $('body').append('<div class="modal-backdrop fade show plugin-avisologin-backdrop"></div>');
        }
    }

    function hideModal($modal) {
        var el = $modal.get(0);
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(el).hide();
        } else if (typeof $modal.modal === 'function') {
            $modal.modal('hide');
        } else {
            $('.plugin-avisologin-backdrop').remove();
            $modal.remove();
            showNext();
        }
    }

    function showNext() {
        if (queue.length === 0) {
            return;
        }
        showModal(buildModal(queue.shift()));
    }

    $(function () {
        $.ajax({
            url: base + '/ajax/check.php',
            method: 'GET',
            dataType: 'json',
            cache: false
        }).done(function (data) {
            if (data && Array.isArray(data.avisos) && data.avisos.length > 0) {
                queue = data.avisos;
                showNext();
            }
        });
    });
})();
