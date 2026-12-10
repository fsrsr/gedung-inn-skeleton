/**
 * Pencatatan klik tombol kontak (FR-14, BR-03, S4-2).
 *
 * Semua tombol kontak (.btn-kontak dengan data-gedung dan data-kanal) di halaman detail
 * dan bandingkan dicatat lewat navigator.sendBeacon ke POST /api/v1/klik.
 * - Tidak memakai preventDefault: link tetap terbuka walau pencatatan gagal.
 * - dengan_estimasi = 1 kalau pengguna sudah menghitung estimasi (window.sudahEstimasi, estimasi.js).
 * - Klik tengah (buka di tab baru lewat tombol mouse tengah) juga dicatat.
 */
(function ($) {
    'use strict';

    var URL_KLIK = '/api/v1/klik';

    function kirim(gedung, kanal) {
        if (!gedung || !kanal) {
            return;
        }
        var fd = new FormData();
        fd.append('_token', $('meta[name="csrf-token"]').attr('content') || '');
        fd.append('gedung_id', gedung);
        fd.append('kanal', kanal);
        fd.append('dengan_estimasi', window.sudahEstimasi ? 1 : 0);

        try {
            if (navigator.sendBeacon && navigator.sendBeacon(URL_KLIK, fd)) {
                return;
            }
            // Cadangan untuk peramban tanpa sendBeacon: keepalive supaya tetap terkirim saat pindah halaman.
            if (window.fetch) {
                fetch(URL_KLIK, { method: 'POST', body: fd, keepalive: true, credentials: 'same-origin' })
                    .catch(function () { /* diabaikan: pengalihan tidak boleh terganggu */ });
            }
        } catch (e) {
            // Diabaikan (BR-03): pencatatan gagal tidak menghambat pengalihan.
        }
    }

    function catat(e) {
        // auxclick: hanya tombol tengah (1). Klik kanan tidak membuka link.
        if (e.type === 'auxclick' && e.button !== 1) {
            return;
        }
        var $a = $(this);
        kirim($a.data('gedung'), $a.data('kanal'));
    }

    $(document).on('click auxclick', '.btn-kontak', catat);

    window.GiKontak = { kirim: kirim };
})(window.jQuery);
