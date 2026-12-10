/**
 * Halaman detail gedung (FR-06, FR-12, FR-15).
 *
 * - Data dari GET /api/v1/gedung/{slug} lewat AJAX (GiApp.ajax).
 * - Tombol kontak utama dan sekunder disusun server (KanalKontakService, BR-02);
 *   halaman ini hanya menampilkan. Semua link eksternal dibuka di tab baru
 *   dengan rel="noopener noreferrer".
 * - Semua teks diisi lewat .text() / .attr() supaya aman dari XSS.
 * - Data gedung disimpan di window.GiDetail.gedung untuk widget estimasi (Sprint 3).
 */
(function ($) {
    'use strict';

    var SATUAN_PENDEK = { jam: '/jam', sesi: '/sesi', hari: '/hari', paket: '/paket' };
    var SATUAN_LAYANAN = { per_acara: 'per acara', per_jam: 'per jam', per_orang: 'per orang', per_unit: 'per unit' };
    var formatAngka = new Intl.NumberFormat('id-ID');
    var formatTanggal = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });

    var $halaman, urlApi;

    // ------------------------------------------------------------ Util

    function isi(nama) {
        return $halaman.find('[data-isi="' + nama + '"]');
    }

    /** Hanya http(s) dan tel: yang boleh jadi href (cadangan kalau data lolos validasi server). */
    function urlAman(url) {
        return typeof url === 'string' && /^(https?:\/\/|tel:\+?\d+$)/i.test(url);
    }

    function svgIkon(path) {
        return $('<svg class="ikon-gi" viewBox="0 0 16 16" aria-hidden="true"><path d="' + path + '"/></svg>');
    }

    var IKON_CENTANG = 'M13.5 3.5 6 11 2.5 7.5 1 9l5 5 9-9z';

    function tanggal(ymd) {
        var p = String(ymd || '').split('-');
        if (p.length !== 3) {
            return null;
        }
        return formatTanggal.format(new Date(+p[0], +p[1] - 1, +p[2]));
    }

    function teksKapasitas(g) {
        if (g.kapasitas_min && g.kapasitas_min < g.kapasitas_max) {
            return formatAngka.format(g.kapasitas_min) + ' sampai ' + formatAngka.format(g.kapasitas_max) + ' orang';
        }
        return 'Maks ' + formatAngka.format(g.kapasitas_max) + ' orang';
    }

    function teksSatuanSewa(g) {
        if (g.harga_mulai === null) {
            return 'By request';
        }
        return {
            jam: 'Per jam',
            sesi: g.durasi_sesi_jam ? 'Per sesi (' + g.durasi_sesi_jam + ' jam)' : 'Per sesi',
            hari: 'Per hari',
            paket: 'Paket'
        }[g.satuan_harga] || '-';
    }

    function teksMinimalSewa(g) {
        if (g.harga_mulai === null) {
            return 'Tanya pengelola';
        }
        if (g.satuan_harga === 'paket') {
            return '1 paket';
        }
        return (g.durasi_minimal || 1) + ' ' + g.satuan_harga;
    }

    // ------------------------------------------------------------ Bagian halaman

    function isiHarga(g) {
        if (g.harga_mulai === null) {
            // TC-12: "Harga by request", tombol kontak tetap ada, widget estimasi tidak dipasang.
            isi('label-harga').text('Harga sewa');
            isi('harga').text('Harga by request').addClass('harga-gi-request');
            isi('satuan').text('');
            isi('keterangan-sewa').text('Tanyakan harga langsung ke pengelola.');
            return;
        }
        isi('label-harga').text('Harga sewa mulai dari');
        isi('harga').text(GiApp.rupiah(g.harga_mulai)).removeClass('harga-gi-request');
        isi('satuan').text(SATUAN_PENDEK[g.satuan_harga] || '');
        isi('keterangan-sewa').text(g.keterangan_sewa || '');
    }

    function tombolKontak(k, kelas, gedungId) {
        var $a = $('<a class="btn btn-kontak"></a>')
            .addClass(kelas)
            .attr('href', k.url)
            .attr('data-kanal', k.kanal)
            .attr('data-gedung', gedungId)
            .text(k.label);

        // FR-15: link eksternal di tab baru. tel: dibuka aplikasi telepon, tidak perlu tab baru.
        if (k.url.indexOf('tel:') !== 0) {
            $a.attr({ target: '_blank', rel: 'noopener noreferrer' });
            $a.append($('<span class="visually-hidden"></span>').text(' (membuka tab baru)'));
        }
        return $a;
    }

    function isiKontak(g) {
        var kontak = g.kontak || {};
        var $utama = $('#kontak-utama').empty();
        var $sekunder = $('#kontak-sekunder').empty();

        if (kontak.utama && urlAman(kontak.utama.url)) {
            $utama.append(tombolKontak(kontak.utama, 'btn-primary btn-lg', g.id));
        }
        (kontak.sekunder || []).forEach(function (k) {
            if (urlAman(k.url)) {
                $sekunder.append(tombolKontak(k, 'btn-outline-primary btn-sm', g.id));
            }
        });

        $('#kontak-kosong').toggleClass('d-none', $utama.children().length + $sekunder.children().length > 0);
    }

    function isiGaleri(g) {
        var $galeri = $('#galeri').empty();
        var foto = g.gambar || [];

        if (!foto.length) {
            $galeri.addClass('galeri-gi-kosong')
                .append($('<div class="galeri-gi-item galeri-gi-utama galeri-gi-tanpa-foto"></div>').text('Belum ada foto'));
            return;
        }
        $galeri.removeClass('galeri-gi-kosong')
            .toggleClass('galeri-gi-tunggal', foto.length === 1)
            .toggleClass('galeri-gi-n2', foto.length === 2)
            .toggleClass('galeri-gi-n3', foto.length === 3);

        foto.slice(0, 4).forEach(function (f, i) {
            var $btn = $('<button type="button" class="galeri-gi-item"></button>')
                .attr('data-indeks', i)
                .attr('aria-label', 'Lihat foto ' + (i + 1) + ' dari ' + foto.length)
                .toggleClass('galeri-gi-utama', i === 0)
                .toggleClass('d-none d-md-block', i > 0);

            $('<img>')
                .attr({ src: f.url, alt: (f.caption || 'Foto ' + (i + 1) + ' ' + g.nama), decoding: 'async' })
                .attr('loading', i === 0 ? 'eager' : 'lazy')
                .appendTo($btn);

            if (i === 3 && foto.length > 4) {
                $('<span class="galeri-gi-lebih"></span>').text('+' + (foto.length - 4) + ' foto').appendTo($btn);
            }
            $galeri.append($btn);
        });

        if (foto.length > 1) {
            // Di HP hanya foto utama yang tampil: tunjukkan jumlah foto.
            $('<span class="badge badge-gi-foto d-md-none"></span>').text(foto.length + ' foto').appendTo($galeri.children().first());
        }

        var $inner = $('#carousel-galeri .carousel-inner').empty();
        foto.forEach(function (f, i) {
            var $item = $('<div class="carousel-item"></div>').toggleClass('active', i === 0);
            $('<img class="d-block mx-auto carousel-gi-img">')
                .attr({ src: f.url, alt: f.caption || 'Foto ' + (i + 1) + ' ' + g.nama, loading: 'lazy' })
                .appendTo($item);
            $inner.append($item);
        });
        $('#carousel-galeri .carousel-control-prev, #carousel-galeri .carousel-control-next')
            .toggleClass('d-none', foto.length < 2);
    }

    function isiDaftar(g) {
        $('#bagian-deskripsi').toggleClass('d-none', !g.deskripsi);
        isi('deskripsi').text(g.deskripsi || '');

        var $jenis = isi('jenis-acara').empty();
        (g.jenis_acara || []).forEach(function (j) {
            $('<li class="chip-gi"></li>').text(j.nama).appendTo($jenis);
        });
        $('#bagian-jenis-acara').toggleClass('d-none', !$jenis.children().length);

        var $fas = isi('fasilitas').empty();
        (g.fasilitas || []).forEach(function (f) {
            var $li = $('<li class="col d-flex gap-2 align-items-start"></li>');
            $li.append(svgIkon(IKON_CENTANG).addClass('text-primary mt-1'));
            var $teks = $('<span></span>').text(f.nama);
            if (f.keterangan) {
                $teks.append($('<span class="d-block small text-body-secondary"></span>').text(f.keterangan));
            }
            $fas.append($li.append($teks));
        });
        $('#bagian-fasilitas').toggleClass('d-none', !$fas.children().length);

        var $lay = isi('layanan').empty();
        (g.layanan_tambahan || []).forEach(function (l) {
            var $li = $('<li class="list-group-item px-0 d-flex justify-content-between gap-3"></li>');
            $('<span></span>').text(l.nama).appendTo($li);
            $('<span class="text-nowrap fw-semibold"></span>')
                .text(GiApp.rupiah(l.harga))
                .append($('<span class="fw-normal small text-body-secondary"></span>').text(' ' + (SATUAN_LAYANAN[l.satuan] || '')))
                .appendTo($li);
            $lay.append($li);
        });
        $('#bagian-layanan').toggleClass('d-none', !$lay.children().length);
    }

    function isiLokasi(g) {
        isi('alamat').text(g.alamat || '');

        var ada = typeof g.latitude === 'number' && typeof g.longitude === 'number';
        var $peta = $('#peta').empty().toggleClass('d-none', !ada);
        $('#link-peta').toggleClass('d-none', !ada);
        if (!ada) {
            return;
        }

        var lat = g.latitude, lon = g.longitude, d = 0.004;
        var bbox = [lon - d, lat - d, lon + d, lat + d].map(function (n) { return n.toFixed(6); }).join(',');
        $('<iframe loading="lazy" referrerpolicy="no-referrer"></iframe>')
            .attr('title', 'Peta lokasi ' + g.nama)
            .attr('src', 'https://www.openstreetmap.org/export/embed.html?bbox=' + encodeURIComponent(bbox)
                + '&layer=mapnik&marker=' + encodeURIComponent(lat + ',' + lon))
            .appendTo($peta);
        $('#link-peta').attr('href', 'https://www.openstreetmap.org/?mlat=' + lat + '&mlon=' + lon + '#map=17/' + lat + '/' + lon);
    }

    function isiInfoData(g) {
        var tgl = tanggal(g.terakhir_diverifikasi);
        isi('verifikasi').text(tgl ? 'Data diverifikasi ' + tgl + '.' : 'Data belum diverifikasi.');

        var $sumber = isi('sumber').empty();
        if (g.sumber_data && urlAman(g.sumber_data)) {
            $sumber.text('Sumber: ').append(
                $('<a target="_blank" rel="noopener noreferrer"></a>').attr('href', g.sumber_data).text(g.sumber_label || g.sumber_data)
            );
        }
    }

    function tampilkan(g) {
        isi('kategori').text(g.kategori ? g.kategori.nama : '').toggleClass('d-none', !g.kategori);
        isi('lokasi').text((g.kecamatan ? 'Kec. ' + g.kecamatan.nama + ', ' : '') + 'Kota Bandung');
        isi('kapasitas').text(teksKapasitas(g));
        isi('satuan-sewa').text(teksSatuanSewa(g));
        isi('minimal-sewa').text(teksMinimalSewa(g));

        isiHarga(g);
        isiKontak(g);
        isiGaleri(g);
        isiDaftar(g);
        isiLokasi(g);
        isiInfoData(g);

        var foto = g.gambar || [];
        var cover = foto.filter(function (f) { return f.is_cover; })[0] || foto[0];
        $('#btn-bandingkan-detail')
            .attr({ 'data-id': g.id, 'data-nama': g.nama, 'data-cover': cover ? cover.url : '' })
            .removeClass('d-none');
        if (window.GiBandingkan) {
            window.GiBandingkan.segarkanTombol();
        }

        window.GiDetail = { gedung: g };
        $(document).trigger('gi:detail-dimuat', [g]);
    }

    // ------------------------------------------------------------ Muat

    function muat() {
        $('#status-gagal').addClass('d-none');
        $('#isi-detail').removeClass('d-none');
        $halaman.attr('aria-busy', 'true');

        GiApp.ajax({ url: urlApi, method: 'GET' }, { diamError: true })
            .done(function (res) {
                tampilkan(res.data);
            })
            .fail(function (xhr) {
                $('#isi-detail').addClass('d-none');
                $('#pesan-gagal').text(xhr.status === 404
                    ? 'Gedung ini sudah tidak ditampilkan di katalog.'
                    : GiApp.pesanError(xhr));
                $('#btn-coba-lagi').toggleClass('d-none', xhr.status === 404);
                $('#status-gagal').removeClass('d-none');
            })
            .always(function () {
                $halaman.attr('aria-busy', 'false');
            });
    }

    $(function () {
        $halaman = $('#detail-gedung');
        urlApi = $halaman.data('api');

        $('#btn-coba-lagi').on('click', muat);

        $('#galeri').on('click', 'button[data-indeks]', function () {
            var el = document.getElementById('carousel-galeri');
            window.bootstrap.Carousel.getOrCreateInstance(el, { ride: false, interval: false }).to(+$(this).data('indeks'));
            window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-galeri')).show();
        });

        $('#carousel-galeri').on('slid.bs.carousel', function (e) {
            $('#nomor-foto').text('Foto ' + (e.to + 1) + ' dari ' + $(this).find('.carousel-item').length);
        });
        $('#modal-galeri').on('shown.bs.modal', function () {
            var $items = $('#carousel-galeri .carousel-item');
            $('#nomor-foto').text('Foto ' + ($items.index($items.filter('.active')) + 1) + ' dari ' + $items.length);
        });

        muat();
    });
})(window.jQuery);
