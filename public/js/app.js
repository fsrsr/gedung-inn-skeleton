/**
 * Helper AJAX global Gedung Inn.
 * Dimuat dengan `defer` setelah @vite, jadi jQuery sudah tersedia di window.
 *
 * - Semua request $.ajax membawa header X-CSRF-TOKEN dan Accept: application/json.
 * - GiApp.ajax(): pembungkus $.ajax dengan indikator loading dan toast error.
 * - GiApp.toast(): notifikasi singkat (Bootstrap Toast).
 * - GiApp.rupiah(): format angka ke "Rp1.500.000".
 */
(function ($) {
    'use strict';

    var csrfToken = $('meta[name="csrf-token"]').attr('content');

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json'
        }
    });

    var pesanStatus = {
        0: 'Tidak dapat terhubung ke server. Periksa koneksi internet.',
        401: 'Sesi Anda berakhir. Silakan login kembali.',
        403: 'Anda tidak memiliki akses.',
        404: 'Data tidak ditemukan.',
        419: 'Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba lagi.',
        422: 'Data tidak valid.',
        429: 'Terlalu banyak permintaan. Coba lagi sebentar lagi.',
        500: 'Terjadi kesalahan pada server.'
    };

    function pesanError(xhr) {
        if (xhr.responseJSON && xhr.responseJSON.message) {
            return xhr.responseJSON.message;
        }
        return pesanStatus[xhr.status] || 'Terjadi kesalahan. Coba lagi.';
    }

    function toast(pesan, jenis) {
        jenis = jenis || 'danger';
        var $wadah = $('#toast-wadah');
        if (!$wadah.length) {
            $wadah = $('<div id="toast-wadah" class="toast-container position-fixed bottom-0 end-0 p-3"></div>')
                .appendTo('body');
        }
        var $toast = $(
            '<div class="toast align-items-center border-0" role="alert" aria-live="assertive" aria-atomic="true">' +
                '<div class="d-flex">' +
                    '<div class="toast-body"></div>' +
                    '<button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>' +
                '</div>' +
            '</div>'
        );
        $toast.addClass('text-bg-' + jenis);
        $toast.find('.toast-body').text(pesan);
        $wadah.append($toast);
        $toast.on('hidden.bs.toast', function () { $toast.remove(); });
        new window.bootstrap.Toast($toast[0], { delay: 4000 }).show();
    }

    /**
     * @param {object} opsi   opsi $.ajax biasa
     * @param {object} [ui]   { loading: selector elemen yang diberi spinner, diamError: true untuk tanpa toast }
     */
    function ajax(opsi, ui) {
        ui = ui || {};
        var $loading = ui.loading ? $(ui.loading) : $();
        $loading.attr('aria-busy', 'true').addClass('opacity-50 pe-none');

        return $.ajax(opsi)
            .fail(function (xhr) {
                if (!ui.diamError) {
                    toast(pesanError(xhr), 'danger');
                }
            })
            .always(function () {
                $loading.removeAttr('aria-busy').removeClass('opacity-50 pe-none');
            });
    }

    var formatRupiah = new Intl.NumberFormat('id-ID');

    function rupiah(angka) {
        if (angka === null || angka === undefined) {
            return 'Harga by request';
        }
        return 'Rp' + formatRupiah.format(angka);
    }

    window.GiApp = {
        csrfToken: csrfToken,
        ajax: ajax,
        toast: toast,
        pesanError: pesanError,
        rupiah: rupiah
    };
})(window.jQuery);
