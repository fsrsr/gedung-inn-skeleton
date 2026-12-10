/**
 * Daftar bandingkan (FR-07, BR-05). Dimuat di semua halaman publik.
 *
 * - Disimpan di localStorage (maks 3 gedung), tetap ada setelah reload (TC-15).
 * - Gedung ke-4 tidak masuk, muncul pesan (TC-14), bukan mengganti otomatis.
 * - Tombol `.js-bandingkan` (data-id, data-nama, data-cover) di kartu katalog & detail.
 * - Floating bar #bar-bandingkan + badge jumlah di navbar.
 * - Halaman /bandingkan memanggil GiBandingkan.sinkron() untuk membuang gedung
 *   yang sudah tidak publish.
 * - Perubahan di tab lain ikut tersinkron (event "storage").
 */
(function ($) {
    'use strict';

    var KUNCI = 'gi-bandingkan';
    var MAKS = 3;
    var urlBandingkan = '/bandingkan';
    var memori = []; // cadangan jika localStorage tidak tersedia (mode privat, dll)

    // ------------------------------------------------------------ Penyimpanan

    function baca() {
        var data;
        try {
            data = JSON.parse(window.localStorage.getItem(KUNCI) || '[]');
        } catch (e) {
            data = memori;
        }
        if (!Array.isArray(data)) {
            return [];
        }
        // Hanya bentuk yang valid, unik, maks 3 (data bisa diubah manual lewat devtools).
        var dilihat = {};
        return data.filter(function (g) {
            var ok = g && /^\d+$/.test(String(g.id)) && !dilihat[g.id];
            if (ok) {
                dilihat[g.id] = true;
            }
            return ok;
        }).slice(0, MAKS).map(function (g) {
            var cover = typeof g.cover_url === 'string' && /^(https?:\/\/|\/(?!\/))/i.test(g.cover_url) ? g.cover_url : '';
            return { id: +g.id, nama: String(g.nama || 'Gedung').slice(0, 150), cover_url: cover };
        });
    }

    /** @param {boolean} [diam] true: tidak memicu gi:bandingkan-berubah (dipakai sinkron dari server) */
    function simpan(daftar, diam) {
        memori = daftar;
        try {
            window.localStorage.setItem(KUNCI, JSON.stringify(daftar));
        } catch (e) { /* tetap jalan dengan memori */ }
        render();
        if (!diam) {
            $(document).trigger('gi:bandingkan-berubah', [daftar]);
        }
    }

    function punya(id) {
        return baca().some(function (g) { return g.id === +id; });
    }

    /** @return {boolean} false jika sudah penuh */
    function tambah(item) {
        var daftar = baca();
        if (punya(item.id)) {
            return true;
        }
        if (daftar.length >= MAKS) {
            GiApp.toast('Maksimal ' + MAKS + ' gedung. Hapus salah satu dulu untuk menambah gedung lain.', 'warning');
            return false;
        }
        daftar.push({ id: +item.id, nama: item.nama, cover_url: item.cover_url || '' });
        simpan(daftar);
        return true;
    }

    function hapus(id) {
        simpan(baca().filter(function (g) { return g.id !== +id; }));
    }

    function kosongkan() {
        simpan([]);
    }

    /** Buang id yang sudah tidak tersedia; perbarui nama/cover dari data server. */
    function sinkron(tidakTersedia, dataServer) {
        var buang = (tidakTersedia || []).map(Number);
        var segar = {};
        (dataServer || []).forEach(function (g) { segar[g.id] = g; });

        var daftar = baca().filter(function (g) { return buang.indexOf(g.id) === -1; }).map(function (g) {
            return segar[g.id] ? { id: g.id, nama: segar[g.id].nama, cover_url: segar[g.id].cover_url || '' } : g;
        });
        simpan(daftar, true);
        return daftar;
    }

    // ------------------------------------------------------------ Tampilan

    function segarkanTombol() {
        var ids = baca().map(function (g) { return g.id; });
        $('.js-bandingkan').each(function () {
            var $b = $(this);
            var aktif = ids.indexOf(+$b.attr('data-id')) > -1;
            $b.attr('aria-pressed', aktif ? 'true' : 'false')
                .toggleClass('aktif', aktif)
                .text(aktif ? '✓ Dibandingkan' : '+ Bandingkan')
                .attr('aria-label', (aktif ? 'Hapus ' : 'Tambah ') + ($b.attr('data-nama') || 'gedung') + (aktif ? ' dari' : ' ke') + ' daftar bandingkan');
        });
    }

    function render() {
        var daftar = baca();

        var $badge = $('#jumlah-bandingkan');
        $badge.text(daftar.length).toggleClass('d-none', daftar.length === 0)
            .attr('aria-label', daftar.length + ' gedung di daftar bandingkan');

        var $bar = $('#bar-bandingkan');
        // Di halaman bandingkan sendiri bar tidak perlu.
        var tampil = daftar.length > 0 && !$('body').is('[data-halaman="bandingkan"]');
        $bar.toggleClass('d-none', !tampil);
        $('body').toggleClass('ada-bar-bandingkan', tampil);

        if ($bar.length) {
            // Saran "pilih 1 lagi" digabung ke teks jumlah supaya bar tetap satu baris di HP.
            $('#bar-bandingkan-jumlah').text(daftar.length < 2
                ? '1 gedung dipilih, pilih 1 lagi'
                : daftar.length + ' dari ' + MAKS + ' gedung dipilih');
            var $slot = $('#bar-bandingkan-slot').empty();
            for (var i = 0; i < MAKS; i++) {
                var g = daftar[i];
                var $li = $('<li class="slot-bandingkan-gi"></li>');
                if (g) {
                    if (g.cover_url) {
                        $('<img alt="" loading="lazy">').attr('src', g.cover_url).appendTo($li);
                    }
                    $('<span class="text-truncate"></span>').text(g.nama).appendTo($li);
                    $('<button type="button" class="btn-close btn-sm ms-auto js-hapus-bandingkan"></button>')
                        .attr({ 'data-id': g.id, 'aria-label': 'Hapus ' + g.nama + ' dari daftar bandingkan' })
                        .appendTo($li);
                } else {
                    $li.addClass('slot-bandingkan-gi-kosong d-none d-md-flex').append(
                        $('<a class="stretched-link text-decoration-none"></a>').attr('href', '/gedung').text('+ Pilih gedung')
                    );
                }
                $slot.append($li);
            }
            var cukup = daftar.length >= 2;
            $('#btn-bandingkan-sekarang')
                .toggleClass('disabled', !cukup)
                .attr('aria-disabled', cukup ? 'false' : 'true')
                .attr('tabindex', cukup ? null : '-1');
        }

        segarkanTombol();
    }

    // ------------------------------------------------------------ Event

    $(document).on('click', '.js-bandingkan', function () {
        var $b = $(this);
        var id = +$b.attr('data-id');
        if (!id) {
            return;
        }
        if (punya(id)) {
            hapus(id);
            GiApp.toast($b.attr('data-nama') + ' dihapus dari daftar bandingkan.', 'secondary');
        } else if (tambah({ id: id, nama: $b.attr('data-nama'), cover_url: $b.attr('data-cover') })) {
            GiApp.toast($b.attr('data-nama') + ' ditambahkan ke daftar bandingkan.', 'success');
        }
    });

    $(document).on('click', '.js-hapus-bandingkan', function () {
        hapus($(this).attr('data-id'));
    });

    $(document).on('click', '#btn-hapus-semua-bandingkan', kosongkan);

    $(document).on('click', '#btn-bandingkan-sekarang', function (e) {
        if ($(this).hasClass('disabled')) {
            e.preventDefault();
            GiApp.toast('Pilih minimal 2 gedung untuk dibandingkan.', 'warning');
        }
    });

    window.addEventListener('storage', function (e) {
        if (e.key === KUNCI) {
            render();
            $(document).trigger('gi:bandingkan-berubah', [baca()]);
        }
    });

    $(render);

    window.GiBandingkan = {
        MAKS: MAKS,
        url: urlBandingkan,
        daftar: baca,
        punya: punya,
        tambah: tambah,
        hapus: hapus,
        kosongkan: kosongkan,
        sinkron: sinkron,
        segarkanTombol: segarkanTombol
    };
})(window.jQuery);
