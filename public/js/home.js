/**
 * Beranda (S5-3): gedung terbaru, jumlah gedung, kategori populer.
 * Data dari GET /api/v1/gedung?sort=terbaru&per_page=6 dan GET /api/v1/master (jumlah_gedung per kategori).
 * Kartu dibuat oleh GiKartu (kartu.js), sama dengan katalog.
 */
(function ($) {
    'use strict';

    var JUMLAH_TERBARU = 6;
    var MAKS_KATEGORI = 6;
    var angka = new Intl.NumberFormat('id-ID');
    var $root;

    function skeleton() {
        var html = '';
        for (var i = 0; i < JUMLAH_TERBARU; i++) {
            html += '<div class="col" aria-hidden="true"><div class="card h-100 placeholder-glow">' +
                '<div class="card-gedung-foto placeholder w-100"></div>' +
                '<div class="card-body"><span class="placeholder col-8 mb-2"></span>' +
                '<span class="placeholder col-5 mb-3"></span><span class="placeholder col-12 py-3"></span></div></div></div>';
        }
        $('#daftar-terbaru').html(html).attr('aria-busy', 'true');
    }

    function isiVisualHero(daftar) {
        var g = daftar.filter(function (x) { return x.cover_url; })[0];
        if (!g) {
            return;
        }
        $('#visual-hero-foto')
            .attr({ src: g.cover_url, alt: 'Foto ' + g.nama })
            .one('error', function () { $(this).addClass('d-none'); })
            .removeClass('d-none');
        $('#visual-hero-nama').text(g.nama).attr('href', g.url);
    }

    function muatTerbaru() {
        skeleton();
        $('#terbaru-kosong, #terbaru-gagal').addClass('d-none');

        GiApp.ajax({ url: $root.data('api'), data: { sort: 'terbaru', per_page: JUMLAH_TERBARU } }, { diamError: true })
            .done(function (res) {
                var tpl = document.getElementById('tpl-card-gedung');
                var $daftar = $('#daftar-terbaru').empty().attr('aria-busy', 'false');
                res.data.forEach(function (g) { $daftar.append(GiKartu.buat(tpl, g)); });

                $('#terbaru-kosong').toggleClass('d-none', res.data.length > 0);
                if (res.meta && res.meta.total) {
                    $('#strip-jumlah').text(angka.format(res.meta.total) + ' pilihan gedung');
                }
                isiVisualHero(res.data);
            })
            .fail(function () {
                $('#daftar-terbaru').empty().attr('aria-busy', 'false');
                $('#terbaru-gagal').removeClass('d-none');
            });
    }

    function muatKategori() {
        var $wadah = $('#daftar-kategori');
        GiApp.ajax({ url: $root.data('master') }, { diamError: true })
            .done(function (res) {
                var kategori = (res.data.kategori || [])
                    .filter(function (k) { return k.jumlah_gedung > 0; })
                    .sort(function (a, b) { return b.jumlah_gedung - a.jumlah_gedung || a.nama.localeCompare(b.nama); })
                    .slice(0, MAKS_KATEGORI);

                $wadah.empty();
                if (!kategori.length) {
                    $wadah.append($('<p class="small text-body-secondary mb-0"></p>').text('Kategori muncul setelah gedung ditambahkan.'));
                    return;
                }
                kategori.forEach(function (k) {
                    $('<a class="btn btn-light border rounded-pill d-inline-flex align-items-center gap-2 chip-kategori-gi"></a>')
                        .attr('href', $root.data('katalog') + '?kategori=' + encodeURIComponent(k.slug))
                        .append($('<span></span>').text(k.nama))
                        .append($('<span class="badge rounded-pill text-bg-primary"></span>')
                            .text(angka.format(k.jumlah_gedung))
                            .attr('aria-label', angka.format(k.jumlah_gedung) + ' gedung'))
                        .appendTo($wadah);
                });
            })
            .fail(function () {
                // Kategori hanya pelengkap: sembunyikan bagian ini saja.
                $wadah.closest('section').addClass('d-none');
            });
    }

    $(function () {
        $root = $('#beranda');
        if (!$root.length) {
            return;
        }
        $('#terbaru-ulang').on('click', muatTerbaru);
        muatTerbaru();
        muatKategori();
    });
})(window.jQuery);
