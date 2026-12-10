/**
 * Statistik klik kontak (UC-10, FR-29, S4-4). GET /api/v1/admin/statistik-klik.
 * Filter (dari, sampai, gedung_id) disimpan di URL supaya bisa dibagikan dan bertahan saat dimuat ulang.
 */
(function ($) {
    'use strict';

    var LABEL_KANAL = {
        whatsapp: 'WhatsApp',
        booking: 'Booking online',
        website: 'Situs resmi',
        telepon: 'Telepon',
        instagram: 'Instagram'
    };
    var URUTAN_KANAL = ['whatsapp', 'booking', 'website', 'telepon', 'instagram'];
    var angka = new Intl.NumberFormat('id-ID');
    var desimal = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });

    var $root, urlApi, urlEdit, gedungId = null, xhr = null;

    function ymd(d) {
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }

    function mundur(hari) {
        var d = new Date();
        d.setDate(d.getDate() - hari);
        return ymd(d);
    }

    function aturRentang(hari) {
        $('#stat-sampai').val(ymd(new Date()));
        $('#stat-dari').val(mundur(hari - 1));
        tandaiPreset();
    }

    function tandaiPreset() {
        var hariIni = ymd(new Date());
        $('.js-rentang').each(function () {
            var n = +$(this).data('hari');
            var aktif = $('#stat-sampai').val() === hariIni && $('#stat-dari').val() === mundur(n - 1);
            $(this).toggleClass('active', aktif).attr('aria-pressed', aktif ? 'true' : 'false');
        });
    }

    function parameter() {
        var p = { dari: $('#stat-dari').val(), sampai: $('#stat-sampai').val() };
        if (gedungId) {
            p.gedung_id = gedungId;
        }
        return p;
    }

    function simpanUrl(p) {
        var qs = $.param(p);
        history.replaceState(null, '', location.pathname + (qs ? '?' + qs : ''));
    }

    function tampilkanError(pesan) {
        $('#error-statistik').text(pesan || '').toggleClass('d-none', !pesan).toggleClass('d-block', !!pesan);
    }

    // ------------------------------------------------------------ Render

    function renderRingkasan(d) {
        var hari = d.harian.length || 1;
        $('#keterangan-periode').text(
            'Periode ' + GiAdmin.tanggal(d.periode.dari) + ' s.d. ' + GiAdmin.tanggal(d.periode.sampai) +
            ' (' + hari + ' hari)' + (d.gedung ? ', gedung ' + d.gedung.nama : ', semua gedung') + '.'
        );
        $('#stat-total').text(angka.format(d.total));
        $('#stat-estimasi').text(desimal.format(d.persen_dengan_estimasi) + '%');
        $('#stat-rata').text(desimal.format(d.total / hari));

        var teratas = null;
        URUTAN_KANAL.forEach(function (k) {
            if (d.per_kanal[k] > 0 && (teratas === null || d.per_kanal[k] > d.per_kanal[teratas])) {
                teratas = k;
            }
        });
        $('#stat-kanal-teratas').text(teratas ? LABEL_KANAL[teratas] : '-');
    }

    function renderKanal(d) {
        var $ul = $('#daftar-kanal').empty();
        URUTAN_KANAL.forEach(function (k) {
            var n = d.per_kanal[k] || 0;
            var persen = d.total ? Math.round(n / d.total * 1000) / 10 : 0;
            var $li = $('<li></li>');
            $('<div class="d-flex justify-content-between small mb-1"></div>')
                .append($('<span></span>').text(LABEL_KANAL[k]))
                .append($('<span class="fw-semibold"></span>').text(angka.format(n) + ' (' + desimal.format(persen) + '%)'))
                .appendTo($li);
            $('<div class="progress batang-gi" role="progressbar"></div>')
                .attr({ 'aria-label': LABEL_KANAL[k], 'aria-valuenow': persen, 'aria-valuemin': 0, 'aria-valuemax': 100 })
                .append($('<div class="progress-bar"></div>').css('width', persen + '%'))
                .appendTo($li);
            $ul.append($li);
        });
    }

    function sel(teks, kelas) {
        return $('<td class="text-end"></td>').addClass(kelas || '').text(teks);
    }

    function renderGedung(d) {
        var $tbody = $('#baris-statistik').empty();
        $('#statistik-kosong').toggleClass('d-none', d.per_gedung.length > 0);

        d.per_gedung.forEach(function (g) {
            var $nama = $('<td class="kolom-nama-gi"></td>');
            $('<button type="button" class="btn btn-link p-0 text-start text-decoration-none fw-semibold js-pilih-gedung"></button>')
                .text(g.nama)
                .attr({ 'data-id': g.gedung_id, 'data-nama': g.nama, 'aria-label': 'Lihat statistik ' + g.nama + ' saja' })
                .appendTo($nama);
            if (g.status === 'draft' || g.status === 'dihapus') {
                $('<span class="badge text-bg-light border fw-normal ms-2"></span>')
                    .text(g.status === 'draft' ? 'Draft' : 'Dihapus').appendTo($nama);
            }
            if (g.status !== 'dihapus') {
                $('<a class="d-block small link-secondary"></a>').attr('href', urlEdit.replace(':id', g.gedung_id))
                    .text('Edit gedung').attr('aria-label', 'Edit ' + g.nama).appendTo($nama);
            }

            $('<tr></tr>')
                .append($nama)
                .append(sel(angka.format(g.total), 'fw-bold'))
                .append(sel(angka.format(g.whatsapp), 'd-none d-sm-table-cell'))
                .append(sel(angka.format(g.booking), 'd-none d-md-table-cell'))
                .append(sel(angka.format(g.website), 'd-none d-md-table-cell'))
                .append(sel(angka.format(g.telepon), 'd-none d-xl-table-cell'))
                .append(sel(angka.format(g.instagram), 'd-none d-xl-table-cell'))
                .append(sel(angka.format(g.dengan_estimasi), 'd-none d-lg-table-cell'))
                .appendTo($tbody);
        });
    }

    function renderFilterGedung(d) {
        $('#filter-gedung').toggleClass('d-none', !gedungId);
        $('#filter-gedung-nama').text(d && d.gedung ? d.gedung.nama : '');
    }

    // ------------------------------------------------------------ Muat

    function muat() {
        var p = parameter();
        if (!p.dari || !p.sampai) {
            tampilkanError('Isi tanggal awal dan akhir.');
            return;
        }
        if (p.dari > p.sampai) {
            tampilkanError('Tanggal akhir tidak boleh sebelum tanggal awal.');
            return;
        }
        tampilkanError('');
        simpanUrl(p);
        tandaiPreset();

        if (xhr) {
            xhr.abort();
        }
        xhr = GiApp.ajax({ url: urlApi, data: p }, { loading: '#isi-statistik', diamError: true })
            .done(function (res) {
                var d = res.data;
                renderRingkasan(d);
                renderKanal(d);
                renderGedung(d);
                renderFilterGedung(d);
            })
            .fail(function (x) {
                if (x.statusText === 'abort') {
                    return;
                }
                var e = x.responseJSON && x.responseJSON.errors;
                if (x.status === 422 && e) {
                    tampilkanError(e[Object.keys(e)[0]][0]);
                    if (e.gedung_id) {
                        gedungId = null;
                        renderFilterGedung(null);
                    }
                } else if (x.status !== 401 && x.status !== 419) {
                    GiApp.toast(GiApp.pesanError(x), 'danger');
                }
            });
    }

    $(function () {
        $root = $('#statistik');
        if (!$root.length) {
            return;
        }
        urlApi = $root.data('api');
        urlEdit = $root.data('edit');

        var q = new URLSearchParams(location.search);
        var pola = /^\d{4}-\d{2}-\d{2}$/;
        if (pola.test(q.get('dari') || '') && pola.test(q.get('sampai') || '')) {
            $('#stat-dari').val(q.get('dari'));
            $('#stat-sampai').val(q.get('sampai'));
        } else {
            aturRentang(30);
        }
        if (/^\d+$/.test(q.get('gedung_id') || '')) {
            gedungId = q.get('gedung_id');
        }

        $('#form-statistik').on('submit', function (e) {
            e.preventDefault();
            muat();
        });
        $('.js-rentang').on('click', function () {
            aturRentang(+$(this).data('hari'));
            muat();
        });
        $('#baris-statistik').on('click', '.js-pilih-gedung', function () {
            gedungId = String($(this).data('id'));
            muat();
            $('#form-statistik')[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
        $('#hapus-filter-gedung').on('click', function () {
            gedungId = null;
            muat();
        });

        muat();
    });
})(window.jQuery);
