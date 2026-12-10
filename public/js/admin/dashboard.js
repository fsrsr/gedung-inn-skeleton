/**
 * Dashboard admin (FR-33, S5-1) + grafik klik 30 hari (S5-2).
 * GET /api/v1/admin/dashboard; tombol verifikasi memakai PATCH /api/v1/admin/gedung/{id}/verifikasi (TC-70).
 * Chart.js dimuat lewat entry Vite resources/js/grafik.js (window.Chart).
 */
(function ($) {
    'use strict';

    var angka = new Intl.NumberFormat('id-ID');
    var desimal = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });
    var tglPendek = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short' });
    var $root, grafik = null, totalVerifikasi = 0;

    function url(kunci, id) {
        return String($root.data(kunci)).replace(':id', id);
    }

    function warna(nama) {
        return getComputedStyle(document.documentElement).getPropertyValue(nama).trim();
    }

    function keDate(ymd) {
        var p = ymd.split('-');
        return new Date(+p[0], +p[1] - 1, +p[2]);
    }

    // ------------------------------------------------------------ Ringkasan

    function renderRingkasan(d) {
        $('#dash-gedung-publish').text(angka.format(d.gedung_publish));
        $('#dash-gedung-draft').text(angka.format(d.gedung_draft));
        $('#dash-klik-7').text(angka.format(d.klik_7_hari));
        $('#dash-klik-30').text(angka.format(d.klik_30_hari));
        $('#dash-klik-30-ket').text(desimal.format(d.persen_dengan_estimasi) + '% setelah hitung estimasi');
    }

    function renderTop(d) {
        var $ol = $('#daftar-top').empty();
        $('#top-kosong').toggleClass('d-none', d.top_gedung.length > 0);

        d.top_gedung.forEach(function (g) {
            var $isi = $('<div class="ms-2 me-auto min-w-0"></div>');
            $('<a class="fw-semibold text-decoration-none text-break"></a>')
                .attr('href', url('statistik') + '?gedung_id=' + g.gedung_id)
                .attr('aria-label', 'Statistik ' + g.nama)
                .text(g.nama).appendTo($isi);
            if (g.status !== 'publish') {
                $('<span class="badge text-bg-light border fw-normal ms-2"></span>')
                    .text(g.status === 'dihapus' ? 'Dihapus' : 'Draft').appendTo($isi);
            }
            $('<li class="list-group-item d-flex align-items-start px-3 px-md-4"></li>')
                .append($isi)
                .append($('<span class="badge rounded-pill text-bg-light border"></span>').text(angka.format(g.total) + ' klik'))
                .appendTo($ol);
        });
    }

    // ------------------------------------------------------------ Grafik (S5-2)

    function renderGrafik(d) {
        var label = d.harian.map(function (h) { return tglPendek.format(keDate(h.tanggal)); });
        var nilai = d.harian.map(function (h) { return h.total; });
        var puncak = d.harian.reduce(function (a, h) { return h.total > a.total ? h : a; }, { total: -1 });

        // Ringkasan teks untuk pembaca layar dan jika grafik gagal dimuat.
        $('#grafik-ringkas').text(
            d.klik_30_hari
                ? 'Total ' + angka.format(d.klik_30_hari) + ' klik. Hari tersibuk ' +
                  tglPendek.format(keDate(puncak.tanggal)) + ' (' + angka.format(puncak.total) + ' klik).'
                : 'Belum ada klik dalam 30 hari terakhir.'
        );

        if (!window.Chart) {
            return;
        }
        if (grafik) {
            grafik.data.labels = label;
            grafik.data.datasets[0].data = nilai;
            grafik.update();
            return;
        }

        var hijau = warna('--gi-hijau') || 'green';
        var redup = warna('--gi-teks-redup') || 'gray';
        grafik = new window.Chart(document.getElementById('grafik-klik'), {
            type: 'bar',
            data: {
                labels: label,
                datasets: [{ label: 'Klik', data: nilai, backgroundColor: hijau, borderRadius: 4, maxBarThickness: 18 }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 400 },
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: function (c) { return angka.format(c.parsed.y) + ' klik'; } } }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: redup, maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } },
                    y: { beginAtZero: true, ticks: { color: redup, precision: 0 }, grid: { color: 'rgba(0,0,0,.06)' } }
                }
            }
        });
    }

    // ------------------------------------------------------------ Verifikasi (FR-26, TC-70)

    function keteranganVerifikasi(g) {
        if (!g.terakhir_diverifikasi) {
            return 'Belum pernah diverifikasi';
        }
        return 'Terakhir ' + GiAdmin.tanggal(g.terakhir_diverifikasi) + ' (' + angka.format(g.hari_sejak) + ' hari lalu)';
    }

    function renderVerifikasi(v) {
        totalVerifikasi = v.total;
        var $ul = $('#daftar-verifikasi').empty();

        v.data.forEach(function (g) {
            var $info = $('<div class="me-auto min-w-0"></div>');
            $('<a class="fw-semibold text-decoration-none text-break"></a>')
                .attr('href', url('edit', g.id)).text(g.nama).appendTo($info);
            if (g.status === 'draft') {
                $('<span class="badge text-bg-light border fw-normal ms-2">Draft</span>').appendTo($info);
            }
            $('<span class="d-block small text-body-secondary"></span>').text(keteranganVerifikasi(g)).appendTo($info);

            $('<li class="list-group-item d-flex flex-wrap align-items-center gap-2 px-3 px-md-4"></li>')
                .attr('data-id', g.id)
                .append($info)
                .append(
                    $('<button type="button" class="btn btn-sm btn-outline-primary js-verifikasi"></button>')
                        .text('Tandai terverifikasi')
                        .attr({ 'data-id': g.id, 'data-nama': g.nama, 'aria-label': 'Tandai ' + g.nama + ' sudah diverifikasi hari ini' })
                )
                .appendTo($ul);
        });

        perbaruiJumlahVerifikasi();
    }

    function perbaruiJumlahVerifikasi() {
        var tampil = $('#daftar-verifikasi').children().length;
        $('#verifikasi-kosong').toggleClass('d-none', totalVerifikasi > 0);
        $('#verifikasi-lebih')
            .toggleClass('d-none', totalVerifikasi <= tampil)
            .text('Menampilkan ' + tampil + ' dari ' + angka.format(totalVerifikasi) + ' gedung. Sisanya muncul setelah yang di atas diverifikasi.');
    }

    function verifikasi($btn) {
        var id = $btn.data('id');
        $btn.prop('disabled', true).text('Menyimpan...');

        GiApp.ajax({ url: url('verifikasi', id), method: 'PATCH' })
            .done(function (res) {
                GiApp.toast($btn.data('nama') + ': ' + res.message.toLowerCase(), 'success');
                $btn.closest('li').remove();
                totalVerifikasi = Math.max(0, totalVerifikasi - 1);
                // Muat ulang supaya gedung berikutnya (jika lebih dari 10) ikut tampil.
                if (totalVerifikasi > $('#daftar-verifikasi').children().length) {
                    muat();
                } else {
                    perbaruiJumlahVerifikasi();
                    $('#daftar-verifikasi .js-verifikasi').first().trigger('focus');
                }
            })
            .fail(function () {
                $btn.prop('disabled', false).text('Tandai terverifikasi');
            });
    }

    // ------------------------------------------------------------ Muat

    function muat() {
        return GiApp.ajax({ url: $root.data('api') })
            .done(function (res) {
                var d = res.data;
                renderRingkasan(d);
                renderTop(d);
                renderGrafik(d);
                renderVerifikasi(d.belum_diverifikasi);
            })
            .always(function () {
                $root.attr('aria-busy', 'false');
            });
    }

    $(function () {
        $root = $('#dashboard');
        if (!$root.length) {
            return;
        }
        $('#daftar-verifikasi').on('click', '.js-verifikasi', function () {
            verifikasi($(this));
        });
        muat();
    });
})(window.jQuery);
