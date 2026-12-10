/**
 * Pembuat kartu gedung dari template <x-card-gedung /> (FR-01).
 * Dipakai katalog.js dan home.js. Semua teks diisi lewat .text() (aman XSS).
 *
 *   GiKartu.buat(document.getElementById('tpl-card-gedung'), itemDariApi)
 */
(function ($) {
    'use strict';

    var SATUAN = { jam: '/jam', sesi: '/sesi', hari: '/hari', paket: '/paket' };
    var formatAngka = new Intl.NumberFormat('id-ID');

    function buat(tpl, g) {
        var $k = $(tpl.content.firstElementChild.cloneNode(true));
        var isi = function (nama) { return $k.find('[data-isi="' + nama + '"]'); };

        if (g.cover_url) {
            isi('cover').attr({ src: g.cover_url, alt: 'Foto ' + g.nama }).one('error', function () {
                $(this).remove();
                isi('tanpa-foto').removeClass('d-none');
            });
        } else {
            isi('cover').remove();
            isi('tanpa-foto').removeClass('d-none');
        }

        if (g.kategori) {
            isi('kategori').text(g.kategori.nama);
        } else {
            isi('kategori').remove();
        }
        if (g.jumlah_foto > 1) {
            isi('jumlah-foto').text(g.jumlah_foto + ' foto').removeClass('d-none');
        }

        isi('link-nama').text(g.nama).attr('href', g.url);
        isi('link-detail').attr({ href: g.url, 'aria-label': 'Lihat detail ' + g.nama });
        isi('bandingkan').attr({ 'data-id': g.id, 'data-nama': g.nama, 'data-cover': g.cover_url || '' });
        isi('kecamatan').text((g.kecamatan ? g.kecamatan.nama + ', ' : '') + 'Bandung');
        isi('kapasitas').text(formatAngka.format(g.kapasitas_max));
        isi('keterangan-sewa').text(g.keterangan_sewa || '');

        if (g.harga_mulai === null) {
            isi('label-harga').text('Harga sewa');
            isi('harga').text('By request').addClass('harga-gi-request');
            isi('satuan').text('tanya pengelola');
        } else {
            isi('harga').text(GiApp.rupiah(g.harga_mulai));
            isi('satuan').text(SATUAN[g.satuan_harga] || '');
        }

        return $k;
    }

    window.GiKartu = { buat: buat };
})(window.jQuery);
