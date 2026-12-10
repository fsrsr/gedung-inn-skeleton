/**
 * Katalog gedung (FR-01 s.d. FR-05, NFR-10).
 *
 * - Data dari GET /api/v1/gedung dan GET /api/v1/master lewat AJAX (GiApp.ajax).
 * - Setiap perubahan filter memuat ulang daftar tanpa reload dan menulis
 *   filter ke URL (pushState), jadi URL bisa disalin dan dibagikan.
 * - Tombol back/forward browser mengembalikan filter sebelumnya (popstate).
 * - Parameter URL yang tidak valid dibuang; kalau server tetap menolak (422),
 *   filter yang ditolak diabaikan dan daftar dimuat ulang (TC-08).
 */
(function ($) {
    'use strict';

    var URUTAN_KUNCI = ['q', 'kategori', 'kecamatan', 'jenis_acara', 'satuan', 'harga_min', 'harga_max',
        'kapasitas', 'fasilitas', 'sort', 'page'];
    var KUNCI_TEKS = ['q', 'kategori', 'jenis_acara'];
    var KUNCI_ANGKA = ['kecamatan', 'harga_min', 'harga_max', 'kapasitas', 'page'];
    var SORT = ['terbaru', 'harga_asc', 'harga_desc', 'kapasitas_desc'];
    var SORT_DEFAULT = 'terbaru';
    var SATUAN = { jam: '/jam', sesi: '/sesi', hari: '/hari', paket: '/paket' };
    var JUDUL_HARGA = { jam: 'Harga per jam (Rp)', sesi: 'Harga per sesi (Rp)', hari: 'Harga per hari (Rp)', paket: 'Harga paket (Rp)' };
    var JUMLAH_SKELETON = 6;

    var $form, $daftar, $kosong, $gagal, $paginasi, $ringkasan, tplKartu, urlApi, urlMaster;
    var state = {};
    var queryAktif = null;
    var xhrAktif = null;
    var formatAngka = new Intl.NumberFormat('id-ID');

    // ------------------------------------------------------------ Util

    function debounce(fn, jeda) {
        var t;
        return function () {
            var self = this, args = arguments;
            clearTimeout(t);
            t = setTimeout(function () { fn.apply(self, args); }, jeda);
        };
    }

    function unik(arr) {
        return arr.filter(function (v, i) { return arr.indexOf(v) === i; });
    }

    function angkaValid(v) {
        return /^\d+$/.test(String(v).trim());
    }

    /** State -> query string dengan urutan kunci tetap (dipakai untuk URL dan perbandingan). */
    function keQuery(s) {
        var urut = {};
        URUTAN_KUNCI.forEach(function (k) {
            if (s[k] === undefined || s[k] === '' || (Array.isArray(s[k]) && !s[k].length)) {
                return;
            }
            if (k === 'page' && String(s[k]) === '1') {
                return;
            }
            if (k === 'sort' && s[k] === SORT_DEFAULT) {
                return;
            }
            urut[k] = s[k];
        });
        return $.param(urut); // array -> fasilitas%5B%5D=1&fasilitas%5B%5D=2
    }

    /** Bersihkan state: buang nilai yang jelas tidak valid sebelum dikirim. */
    function bersihkan(mentah) {
        var s = {};
        KUNCI_TEKS.forEach(function (k) {
            var v = $.trim(mentah[k] || '');
            if (v) {
                s[k] = v.slice(0, 100);
            }
        });
        KUNCI_ANGKA.forEach(function (k) {
            var v = mentah[k];
            if (v !== undefined && v !== null && angkaValid(v) && parseInt(v, 10) >= (k === 'harga_min' || k === 'harga_max' ? 0 : 1)) {
                s[k] = String(parseInt(v, 10));
            }
        });
        var f = (mentah.fasilitas || []).filter(angkaValid).map(function (v) { return String(parseInt(v, 10)); });
        if (f.length) {
            s.fasilitas = unik(f);
        }
        if (SORT.indexOf(mentah.sort) > -1) {
            s.sort = mentah.sort;
        }
        // Harga hanya dibandingkan dalam satuan yang sama: tanpa satuan, filter harga dibuang.
        if (Object.prototype.hasOwnProperty.call(SATUAN, mentah.satuan)) {
            s.satuan = mentah.satuan;
        } else {
            delete s.harga_min;
            delete s.harga_max;
        }
        return s;
    }

    function bacaUrl() {
        var p = new URLSearchParams(window.location.search);
        var mentah = {};
        URUTAN_KUNCI.forEach(function (k) {
            if (k !== 'fasilitas' && p.has(k)) {
                mentah[k] = p.get(k);
            }
        });
        mentah.fasilitas = p.getAll('fasilitas[]').concat(p.getAll('fasilitas'));
        return bersihkan(mentah);
    }

    function bacaForm() {
        var mentah = {
            q: $('#f-q').val(),
            kategori: $('#f-kategori').val(),
            kecamatan: $('#f-kecamatan').val(),
            jenis_acara: $('#f-jenis-acara').val(),
            satuan: $('#f-satuan input:checked').val(),
            harga_min: $('#f-harga-min').val(),
            harga_max: $('#f-harga-max').val(),
            kapasitas: $('#f-kapasitas').val(),
            sort: $('#f-sort').val(),
            fasilitas: $('#f-fasilitas input:checked').map(function () { return this.value; }).get()
        };
        return bersihkan(mentah);
    }

    function isiForm(s) {
        $('#f-q').val(s.q || '');
        $('#f-kategori').val(s.kategori || '');
        $('#f-kecamatan').val(s.kecamatan || '');
        $('#f-jenis-acara').val(s.jenis_acara || '');
        $('#f-satuan input').each(function () {
            this.checked = this.value === (s.satuan || '');
        });
        $('#f-harga').prop('disabled', !s.satuan);
        $('#f-harga-judul').text(s.satuan ? JUDUL_HARGA[s.satuan] : 'Harga (Rp)');
        $('#f-harga-bantuan').text(s.satuan
            ? 'Gedung tanpa harga tidak ikut tampil saat filter harga diisi.'
            : 'Pilih satuan harga dulu untuk memfilter harga.');
        $('#catatan-sort').toggleClass('d-none', !(/^harga_/.test(s.sort || '') && !s.satuan));
        $('#f-harga-min').val(s.harga_min || '');
        $('#f-harga-max').val(s.harga_max || '');
        $('#f-kapasitas').val(s.kapasitas || '');
        $('#f-sort').val(s.sort || SORT_DEFAULT);
        $('#f-fasilitas input').each(function () {
            this.checked = (s.fasilitas || []).indexOf(this.value) > -1;
        });

        var aktif = ['q', 'kategori', 'kecamatan', 'jenis_acara', 'satuan', 'harga_min', 'harga_max', 'kapasitas']
            .filter(function (k) { return s[k]; }).length + (s.fasilitas || []).length;
        $('#jumlah-filter-aktif').text(aktif).toggleClass('d-none', aktif === 0);
    }

    function tulisUrl(s, ganti) {
        var qs = keQuery(s);
        var url = window.location.pathname + (qs ? '?' + qs : '');
        if (ganti) {
            window.history.replaceState(null, '', url);
        } else {
            window.history.pushState(null, '', url);
        }
    }

    // ------------------------------------------------------------ Render

    function tampilkan(bagian) {
        $daftar.toggleClass('d-none', bagian !== 'daftar' && bagian !== 'memuat');
        $kosong.toggleClass('d-none', bagian !== 'kosong');
        $gagal.toggleClass('d-none', bagian !== 'gagal');
        if (bagian !== 'daftar') {
            $paginasi.empty();
        }
    }

    function tampilkanSkeleton() {
        var html = '';
        for (var i = 0; i < JUMLAH_SKELETON; i++) {
            html += '<div class="col" aria-hidden="true"><div class="card h-100 placeholder-glow">' +
                '<div class="card-gedung-foto placeholder w-100"></div>' +
                '<div class="card-body">' +
                '<span class="placeholder col-8 mb-2"></span><span class="placeholder col-5 mb-3"></span>' +
                '<span class="placeholder col-6 mb-2"></span><span class="placeholder col-12 py-3"></span>' +
                '</div></div></div>';
        }
        $daftar.html(html).attr('aria-busy', 'true');
        $ringkasan.text('Memuat gedung...');
        tampilkan('memuat');
    }

    function buatKartu(g) {
        var $k = $(tplKartu.content.firstElementChild.cloneNode(true));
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

    function itemPaginasi(label, halaman, opsi) {
        opsi = opsi || {};
        var $li = $('<li class="page-item"></li>');
        if (opsi.nonaktif) {
            $li.addClass('disabled').append($('<span class="page-link"></span>').html(label));
            return $li;
        }
        if (opsi.aktif) {
            $li.addClass('active').attr('aria-current', 'page')
                .append($('<span class="page-link"></span>').text(label));
            return $li;
        }
        var s = $.extend({}, state, { page: String(halaman) });
        var qs = keQuery(s);
        var $a = $('<a class="page-link"></a>')
            .attr({ href: window.location.pathname + (qs ? '?' + qs : ''), 'data-page': halaman })
            .html(label);
        if (opsi.ariaLabel) {
            $a.attr('aria-label', opsi.ariaLabel);
        }
        return $li.append($a);
    }

    function renderPaginasi(meta) {
        $paginasi.empty();
        if (!meta || meta.last_page <= 1) {
            return;
        }
        var kini = meta.current_page, akhir = meta.last_page;

        $paginasi.append(itemPaginasi('&laquo;', kini - 1, { nonaktif: kini === 1, ariaLabel: 'Halaman sebelumnya' }));

        var halaman = unik([1, kini - 1, kini, kini + 1, akhir])
            .filter(function (h) { return h >= 1 && h <= akhir; })
            .sort(function (a, b) { return a - b; });
        var sebelumnya = 0;
        halaman.forEach(function (h) {
            if (h - sebelumnya > 1) {
                $paginasi.append(itemPaginasi('&hellip;', null, { nonaktif: true }));
            }
            $paginasi.append(itemPaginasi(String(h), h, { aktif: h === kini, ariaLabel: 'Halaman ' + h }));
            sebelumnya = h;
        });

        $paginasi.append(itemPaginasi('&raquo;', kini + 1, { nonaktif: kini === akhir, ariaLabel: 'Halaman berikutnya' }));
    }

    function render(res) {
        var meta = res.meta || {};
        $daftar.attr('aria-busy', 'false');

        // Nomor halaman melebihi halaman terakhir (misalnya URL lama): pindah ke halaman terakhir.
        if (!res.data.length && meta.total > 0 && meta.current_page > meta.last_page) {
            state.page = String(meta.last_page);
            tulisUrl(state, true);
            muat();
            return;
        }

        if (!res.data.length) {
            $ringkasan.html('<strong>0</strong> gedung ditemukan');
            tampilkan('kosong');
            return;
        }

        var $frag = $(document.createDocumentFragment());
        res.data.forEach(function (g) { $frag.append(buatKartu(g)); });
        $daftar.empty().append($frag);
        if (window.GiBandingkan) {
            window.GiBandingkan.segarkanTombol();
        }

        $ringkasan.empty()
            .append($('<strong></strong>').text(formatAngka.format(meta.total)))
            .append(' gedung ditemukan');
        tampilkan('daftar');
        renderPaginasi(meta);
    }

    // ------------------------------------------------------------ Data

    function tanganiGagal(xhr) {
        if (xhr.statusText === 'abort') {
            return;
        }
        $daftar.attr('aria-busy', 'false');

        // TC-08: filter yang ditolak server diabaikan, daftar dimuat ulang tanpa filter itu.
        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
            var dibuang = 0;
            Object.keys(xhr.responseJSON.errors).forEach(function (kunci) {
                var dasar = kunci.split('.')[0];
                if (state[dasar] !== undefined) {
                    delete state[dasar];
                    dibuang++;
                }
            });
            if (dibuang > 0) {
                GiApp.toast('Sebagian filter tidak valid sehingga diabaikan.', 'warning');
                tulisUrl(state, true);
                isiForm(state);
                muat();
                return;
            }
        }

        $('#pesan-gagal').text(GiApp.pesanError(xhr));
        $ringkasan.html('&nbsp;');
        tampilkan('gagal');
    }

    function muat() {
        if (xhrAktif) {
            xhrAktif.abort();
        }
        queryAktif = keQuery(state);
        tampilkanSkeleton();

        xhrAktif = GiApp.ajax({ url: urlApi, data: queryAktif, method: 'GET' }, { diamError: true })
            .done(render)
            .fail(tanganiGagal)
            .always(function () { xhrAktif = null; });
    }

    /** Ambil filter dari form; muat ulang hanya kalau berubah. */
    function terapkan() {
        var baru = bacaForm();
        var tanpaHalaman = $.extend({}, state);
        delete tanpaHalaman.page;
        if (keQuery(baru) === keQuery(tanpaHalaman)) {
            return; // filter tidak berubah (misalnya event change setelah debounce)
        }
        state = baru; // halaman kembali ke 1 setiap filter berubah
        isiForm(state);
        tulisUrl(state, false);
        muat();
    }

    function resetFilter() {
        state = {};
        isiForm(state);
        tulisUrl(state, false);
        muat();
    }

    function muatMaster() {
        GiApp.ajax({ url: urlMaster, method: 'GET' }).done(function (res) {
            var data = res.data || {};

            $form.find('select[data-master]').each(function () {
                var $sel = $(this);
                var kunciNilai = $sel.data('nilai');
                $sel.find('option:not(:first)').remove();
                (data[$sel.data('master')] || []).forEach(function (item) {
                    $sel.append($('<option></option>').val(String(item[kunciNilai])).text(item.nama));
                });
            });

            var $fas = $('#f-fasilitas').empty();
            (data.fasilitas || []).forEach(function (item) {
                var id = 'f-fasilitas-' + item.id;
                $fas.append(
                    $('<div class="form-check"></div>')
                        .append($('<input class="form-check-input" type="checkbox" name="fasilitas[]">').attr('id', id).val(String(item.id)))
                        .append($('<label class="form-check-label small"></label>').attr('for', id).text(item.nama))
                );
            });

            isiForm(state); // pilihan dari URL baru bisa dipasang setelah opsi tersedia
        }).fail(function () {
            $('#f-fasilitas').html('<p class="small text-body-secondary mb-0">Pilihan filter gagal dimuat.</p>');
        });
    }

    // ------------------------------------------------------------ Init

    $(function () {
        $form = $('#form-filter');
        $daftar = $('#daftar-gedung');
        $kosong = $('#status-kosong');
        $gagal = $('#status-gagal');
        $paginasi = $('#paginasi');
        $ringkasan = $('#ringkasan-hasil');
        tplKartu = document.getElementById('tpl-card-gedung');
        urlApi = $daftar.data('api');
        urlMaster = $daftar.data('master');

        if (!$form.length || !tplKartu) {
            return;
        }

        state = bacaUrl();
        tulisUrl(state, true); // rapikan URL (parameter tidak valid dibuang)
        isiForm(state);
        muatMaster();
        muat();

        $form.on('submit', function (e) {
            e.preventDefault();
            terapkan();
        });
        $form.on('change', 'select, input[type="checkbox"], input[type="radio"], input[type="number"]', terapkan);
        $('#f-sort').on('change', terapkan);
        $('#f-q').on('input', debounce(terapkan, 400));
        $form.on('input', 'input[type="number"]', debounce(terapkan, 700));
        $(document).on('click', '.js-reset-filter', resetFilter);
        $('#btn-coba-lagi').on('click', muat);

        $paginasi.on('click', 'a[data-page]', function (e) {
            e.preventDefault();
            state.page = String($(this).data('page'));
            tulisUrl(state, false);
            muat();
            var atas = $('#ringkasan-hasil')[0].getBoundingClientRect().top;
            if (atas < 0) {
                $ringkasan[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });

        window.addEventListener('popstate', function () {
            state = bacaUrl();
            isiForm(state);
            muat();
        });
    });
})(window.jQuery);
