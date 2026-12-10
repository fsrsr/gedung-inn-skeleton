/**
 * Helper bersama halaman admin. Dimuat setelah js/app.js.
 *
 * - Sesi habis (401) atau token CSRF kedaluwarsa (419): arahkan ke halaman login.
 * - GiAdmin.tanggal(): "2026-12-10" -> "10 Des 2026".
 * - GiAdmin.tampilkanError(): pasang pesan 422 ke field form (Bootstrap is-invalid).
 */
(function ($) {
    'use strict';

    var sedangKeluar = false;

    $(document).ajaxError(function (e, xhr) {
        if ((xhr.status === 401 || xhr.status === 419) && !sedangKeluar) {
            sedangKeluar = true;
            GiApp.toast('Sesi Anda berakhir. Mengalihkan ke halaman login...', 'warning');
            setTimeout(function () { window.location.href = '/login'; }, 1500);
        }
    });

    var formatTanggal = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

    function tanggal(ymd) {
        var p = String(ymd || '').split('-');
        if (p.length !== 3) {
            return null;
        }
        return formatTanggal.format(new Date(+p[0], +p[1] - 1, +p[2]));
    }

    /**
     * @param {jQuery} $form
     * @param {object} errors  { field: [pesan], "fasilitas.0": [pesan] }
     * @return {jQuery|null} field pertama yang salah (untuk difokuskan)
     */
    function tampilkanError($form, errors) {
        bersihkanError($form);
        var $pertama = null;

        $.each(errors || {}, function (kunci, pesan) {
            var nama = kunci.split('.')[0];
            var $field = $form.find('[name="' + nama + '"], [name="' + nama + '[]"]').first();
            var $wadah = $form.find('[data-error-untuk="' + nama + '"]');

            if ($field.length && !$field.is(':checkbox, :radio')) {
                $field.addClass('is-invalid').attr('aria-invalid', 'true');
            }
            if (!$wadah.length) {
                $wadah = $('<div class="invalid-feedback d-block"></div>').attr('data-error-untuk', nama);
                var $sisip = $field.closest('.input-group').length ? $field.closest('.input-group') : $field;
                if ($sisip.length) {
                    $wadah.insertAfter($sisip);
                } else {
                    $form.prepend($wadah);
                }
            }
            $wadah.text(pesan[0]).addClass('d-block').removeClass('d-none');
            if (!$wadah.attr('id')) {
                $wadah.attr('id', 'error-' + nama);
            }
            if ($field.length) {
                $field.attr('aria-describedby', $wadah.attr('id'));
            }

            if (!$pertama) {
                $pertama = $field.length ? $field : $wadah;
            }
        });

        return $pertama;
    }

    function bersihkanError($form) {
        $form.find('.is-invalid').removeClass('is-invalid').removeAttr('aria-invalid');
        $form.find('[data-error-untuk]').text('').addClass('d-none').removeClass('d-block');
    }

    window.GiAdmin = {
        tanggal: tanggal,
        tampilkanError: tampilkanError,
        bersihkanError: bersihkanError
    };
})(window.jQuery);
