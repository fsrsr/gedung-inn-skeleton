/**
 * Halaman bandingkan (FR-08, BR-05, TC-13 s.d. TC-16, TC-22).
 *
 * - Id gedung dari daftar bandingkan (compare.js / localStorage), data dari
 *   GET /api/v1/bandingkan. Gedung yang sudah tidak publish dibuang dari daftar.
 * - Sorotan nilai terbaik dihitung server (data.sorotan); halaman ini hanya memberi kelas.
 * - Tombol kontak utama tiap gedung disusun server (KanalKontakService).
 * - Semua teks diisi lewat .text() / .attr().
 */
(function ($) {
    'use strict';

    var SATUAN_PENDEK = { jam: '/jam', sesi: '/sesi', hari: '/hari', paket: '/paket' };
    var SATUAN_LAYANAN = { per_acara: 'per acara', per_jam: 'per jam', per_orang: 'per orang', per_unit: 'per unit' };
    var LABEL_KANAL = { booking: 'Booking online', website: 'Situs resmi', whatsapp: 'WhatsApp', telepon: 'Telepon', instagram: 'Instagram' };
    var formatAngka = new Intl.NumberFormat('id-ID');

    var urlApi, xhr = null;

    function urlAman(url) {
        return typeof url === 'string' && /^(https?:\/\/|tel:\+?\d+$)/i.test(url);
    }

    function status(nama) {
        ['memuat', 'kosong', 'gagal', 'wadah'].forEach(function (s) {
            $('#bandingkan-' + s).toggleClass('d-none', s !== nama);
        });
        $('#legenda-sorotan, #petunjuk-geser').toggleClass('d-none', nama !== 'wadah');
        if (nama !== 'wadah') {
            $('#bandingkan-satu').addClass('d-none');
        }
    }

    // ------------------------------------------------------------ Sel tabel

    function sel(isi, sorot) {
        var $td = $('<td></td>').toggleClass('nilai-terbaik', !!sorot);
        if (isi instanceof $) {
            $td.append(isi);
        } else {
            $td.text(isi);
        }
        if (sorot) {
            $td.append($('<span class="visually-hidden"></span>').text(' (nilai terbaik)'));
        }
        return $td;
    }

    function barisData(label, gedung, fn, kunciSorotan, sorotan) {
        var $tr = $('<tr></tr>').append($('<th scope="row"></th>').text(label));
        var ids = kunciSorotan ? (sorotan[kunciSorotan] || []) : [];
        gedung.forEach(function (g) {
            $tr.append(sel(fn(g), ids.indexOf(g.id) > -1));
        });
        return $tr;
    }

    function teksHarga(g) {
        return g.harga_mulai === null ? 'By request' : GiApp.rupiah(g.harga_mulai) + (SATUAN_PENDEK[g.satuan_harga] || '');
    }

    function teksMinimal(g) {
        if (g.harga_mulai === null) {
            return 'Tanya pengelola';
        }
        if (g.satuan_harga === 'paket') {
            return '1 paket';
        }
        var t = (g.durasi_minimal || 1) + ' ' + g.satuan_harga;
        if (g.satuan_harga === 'sesi' && g.durasi_sesi_jam) {
            t += ' (' + g.durasi_sesi_jam + ' jam/sesi)';
        }
        return t;
    }

    function teksMinimalSewa(g) {
        return g.harga_minimal_sewa === null ? 'By request' : GiApp.rupiah(g.harga_minimal_sewa);
    }

    function daftarLayanan(g) {
        if (!g.layanan_tambahan.length) {
            return $('<span class="text-body-secondary"></span>').text('Tidak ada');
        }
        var $ul = $('<ul class="list-unstyled mb-0 small d-grid gap-2"></ul>');
        g.layanan_tambahan.forEach(function (l) {
            $('<li></li>')
                .append($('<span class="d-block text-body-secondary"></span>').text(l.nama))
                .append($('<strong></strong>').text(GiApp.rupiah(l.harga) + ' ' + (SATUAN_LAYANAN[l.satuan] || '')))
                .appendTo($ul);
        });
        return $ul;
    }

    function tombolKontak(g) {
        var $w = $('<div class="d-grid gap-2"></div>');
        var k = g.kontak && g.kontak.utama;
        if (k && urlAman(k.url)) {
            var $a = $('<a class="btn btn-primary btn-sm btn-kontak"></a>')
                .attr({ href: k.url, 'data-kanal': k.kanal, 'data-gedung': g.id })
                .text(k.label);
            if (k.url.indexOf('tel:') !== 0) {
                $a.attr({ target: '_blank', rel: 'noopener noreferrer' })
                    .append($('<span class="visually-hidden"></span>').text(' ' + g.nama + ' (membuka tab baru)'));
            }
            $w.append($a);
        } else {
            $w.append($('<span class="small text-body-secondary"></span>').text('Kontak belum tersedia'));
        }
        $('<a class="btn btn-outline-primary btn-sm"></a>').attr('href', g.url).text('Lihat detail').appendTo($w);
        return $w;
    }

    function ikonAda(ada, nama) {
        return $('<span></span>')
            .addClass(ada ? 'cek-ada-gi' : 'cek-tidak-gi')
            .attr('aria-hidden', 'true')
            .text(ada ? '✓' : '✕')
            .add($('<span class="visually-hidden"></span>').text(ada ? 'Ada ' + nama : 'Tidak ada ' + nama));
    }

    // ------------------------------------------------------------ Render

    function render(data) {
        var gedung = data.gedung;
        var sorotan = data.sorotan || {};
        var $thead = $('#tabel-bandingkan thead').empty();
        var $tbody = $('#tabel-bandingkan tbody').empty();

        // Baris kepala: foto, nama, hapus
        var $h = $('<tr></tr>').append($('<th scope="col" class="kolom-label-gi"></th>').text('Informasi gedung'));
        gedung.forEach(function (g) {
            var $th = $('<th scope="col" class="kolom-gedung-gi"></th>');
            $('<div class="text-end mb-1"></div>').append(
                $('<button type="button" class="btn btn-link btn-sm p-0 text-body-secondary text-decoration-none js-hapus-bandingkan"></button>')
                    .attr({ 'data-id': g.id, 'aria-label': 'Hapus ' + g.nama + ' dari perbandingan' })
                    .text('Hapus ×')
            ).appendTo($th);
            var $foto = $('<div class="foto-bandingkan-gi"></div>').appendTo($th);
            if (g.cover_url) {
                $('<img loading="lazy" alt="">').attr({ src: g.cover_url, alt: 'Foto ' + g.nama }).appendTo($foto);
            } else {
                $foto.addClass('foto-bandingkan-gi-kosong').text('Belum ada foto');
            }
            $('<a class="d-block h6 fw-semibold link-gi-judul mt-2 mb-0"></a>').attr('href', g.url).text(g.nama).appendTo($th);
            $h.append($th);
        });
        if (gedung.length < GiBandingkan.MAKS) {
            $h.append($('<th scope="col" class="kolom-tambah-gi d-none d-md-table-cell"></th>').append(
                $('<a class="slot-tambah-gi"></a>').attr('href', '/gedung').text('+ Tambah gedung')
            ));
        }
        $thead.append($h);

        var tambahKosong = function ($tr) {
            if (gedung.length < GiBandingkan.MAKS) {
                $tr.append('<td class="d-none d-md-table-cell"></td>');
            }
            return $tr;
        };

        [
            barisData('Kategori', gedung, function (g) { return g.kategori ? g.kategori.nama : '-'; }),
            barisData('Kecamatan', gedung, function (g) { return g.kecamatan ? g.kecamatan.nama : '-'; }),
            barisData('Kapasitas', gedung, function (g) {
                return (g.kapasitas_min && g.kapasitas_min < g.kapasitas_max ? formatAngka.format(g.kapasitas_min) + ' sampai ' : 'Maks ')
                    + formatAngka.format(g.kapasitas_max) + ' orang';
            }, 'kapasitas', sorotan),
            barisData('Harga', gedung, teksHarga),
            barisData('Minimal sewa', gedung, teksMinimal),
            barisData('Harga minimal sewa', gedung, teksMinimalSewa, 'harga_minimal_sewa', sorotan),
            barisData('Jenis acara', gedung, function (g) { return g.jenis_acara.length ? g.jenis_acara.join(', ') : '-'; }),
            barisData('Jumlah fasilitas', gedung, function (g) { return g.fasilitas.length + ' fasilitas'; }, 'fasilitas', sorotan)
        ].forEach(function ($tr) { $tbody.append(tambahKosong($tr)); });

        // Satu baris per fasilitas (centang / silang)
        (data.fasilitas || []).forEach(function (f) {
            $tbody.append(tambahKosong(barisData(f.nama, gedung, function (g) {
                return ikonAda(g.fasilitas.indexOf(f.id) > -1, f.nama);
            }).addClass('baris-fasilitas-gi')));
        });

        $tbody.append(tambahKosong(barisData('Layanan tambahan', gedung, daftarLayanan)));
        $tbody.append(tambahKosong(barisData('Kanal kontak', gedung, function (g) {
            return g.kanal_tersedia.length ? g.kanal_tersedia.map(function (k) { return LABEL_KANAL[k] || k; }).join(', ') : '-';
        })));
        $tbody.append(tambahKosong(barisData('Hubungi pengelola', gedung, tombolKontak)));

        $('#bandingkan-satu').toggleClass('d-none', gedung.length !== 1);
        status('wadah');
    }

    // ------------------------------------------------------------ Muat

    function muat() {
        var daftar = GiBandingkan.daftar();
        if (!daftar.length) {
            status('kosong');
            return;
        }
        if (xhr) {
            xhr.abort();
        }
        status('memuat');

        xhr = GiApp.ajax({
            url: urlApi,
            method: 'GET',
            data: { ids: daftar.map(function (g) { return g.id; }).join(',') }
        }, { diamError: true })
            .done(function (res) {
                var hilang = res.data.tidak_tersedia || [];
                // BR-05: gedung yang tidak publish lagi otomatis hilang dari daftar.
                GiBandingkan.sinkron(hilang, res.data.gedung);
                if (hilang.length) {
                    GiApp.toast(hilang.length + ' gedung sudah tidak tersedia sehingga dihapus dari perbandingan.', 'warning');
                }
                if (!res.data.gedung.length) {
                    status('kosong');
                    return;
                }
                render(res.data);
            })
            .fail(function (x) {
                if (x.statusText === 'abort') {
                    return;
                }
                if (x.status === 422) {
                    // Daftar rusak (diubah manual): kosongkan supaya halaman bisa dipakai lagi.
                    GiBandingkan.kosongkan();
                    status('kosong');
                    return;
                }
                $('#bandingkan-pesan-gagal').text(GiApp.pesanError(x));
                status('gagal');
            });
    }

    $(function () {
        urlApi = $('#halaman-bandingkan').data('api');
        $('#bandingkan-coba-lagi').on('click', muat);

        // Hapus kolom: compare.js menghapus dari daftar, lalu muat ulang supaya sorotan dihitung ulang.
        $(document).on('gi:bandingkan-berubah', muat);
        muat();
    });
})(window.jQuery);
