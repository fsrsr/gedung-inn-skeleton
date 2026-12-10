/**
 * Import gedung dari CSV (UC-09, FR-27, S4-5). POST /api/v1/admin/import (multipart).
 * Menampilkan ringkasan dibuat/diperbarui/gagal dan alasan tiap baris gagal (TC-67).
 */
(function ($) {
    'use strict';

    var sibuk = false;

    function setSibuk(ya) {
        sibuk = ya;
        var $btn = $('#btn-import');
        $btn.prop('disabled', ya).attr('aria-busy', ya ? 'true' : null);
        $btn.find('.spinner-border').toggleClass('d-none', !ya);
        $btn.find('.js-teks').text(ya ? 'Mengimpor...' : 'Mulai import');
        $('#file-import').prop('disabled', ya);
    }

    function tampilkanHasil(d) {
        $('#hasil-total').text(d.total_baris);
        $('#hasil-dibuat').text(d.dibuat);
        $('#hasil-diperbarui').text(d.diperbarui);
        $('#hasil-gagal').text(d.gagal).toggleClass('text-danger', d.gagal > 0);

        var $tbody = $('#baris-gagal').empty();
        (d.errors || []).forEach(function (e) {
            $('<tr></tr>')
                .append($('<td class="fw-semibold"></td>').text(e.baris))
                .append($('<td class="text-break"></td>').text(e.nama || '-'))
                .append($('<td></td>').text(e.pesan))
                .appendTo($tbody);
        });
        $('#wadah-gagal').toggleClass('d-none', !(d.errors || []).length);

        var $ul = $('#daftar-peringatan').empty();
        (d.peringatan || []).forEach(function (p) {
            $('<li></li>').text('Baris ' + p.baris + ' (' + p.nama + '): ' + p.pesan).appendTo($ul);
        });
        $('#wadah-peringatan').toggleClass('d-none', !(d.peringatan || []).length);

        $('#hasil-import').removeClass('d-none').trigger('focus');
    }

    $(function () {
        var $form = $('#form-import');
        if (!$form.length) {
            return;
        }

        $('#file-import').on('change', function () {
            GiAdmin.bersihkanError($form);
        });

        $form.on('submit', function (e) {
            e.preventDefault();
            if (sibuk) {
                return;
            }
            var file = $('#file-import')[0].files[0];
            if (!file) {
                GiAdmin.tampilkanError($form, { file: ['Pilih file CSV yang akan diimport.'] });
                $('#file-import').trigger('focus');
                return;
            }

            var fd = new FormData();
            fd.append('file', file);
            GiAdmin.bersihkanError($form);
            setSibuk(true);

            GiApp.ajax({
                url: $form.attr('action'),
                method: 'POST',
                data: fd,
                processData: false,
                contentType: false
            }, { diamError: true })
                .done(function (res) {
                    tampilkanHasil(res.data);
                    GiApp.toast(res.message, res.data.gagal ? 'warning' : 'success');
                    $form[0].reset();
                })
                .fail(function (x) {
                    var errors = x.responseJSON && x.responseJSON.errors;
                    if (x.status === 422 && errors) {
                        GiAdmin.tampilkanError($form, errors);
                        $('#file-import').trigger('focus');
                    } else if (x.status === 413) {
                        GiAdmin.tampilkanError($form, { file: ['Ukuran file terlalu besar.'] });
                    } else if (x.status !== 401 && x.status !== 419) {
                        GiApp.toast(GiApp.pesanError(x), 'danger');
                    }
                })
                .always(function () {
                    setSibuk(false);
                });
        });
    });
})(window.jQuery);
