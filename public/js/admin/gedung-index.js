/**
 * Tabel kelola gedung (UC-08, FR-22, FR-23, FR-26).
 * Data dari GET /api/v1/admin/gedung. Filter tersimpan di URL (replaceState)
 * supaya kembali dari form edit tidak kehilangan pencarian.
 */
(function ($) {
    'use strict';

    var SATUAN = { jam: '/jam', sesi: '/sesi', hari: '/hari', paket: '/paket' };
    var formatAngka = new Intl.NumberFormat('id-ID');

    var $wadah, urlApi, urlEdit, xhrAktif = null, idHapus = null;
    var state = { q: '', status: '', kategori_id: '', page: 1 };

    function debounce(fn, jeda) {
        var t;
        return function () {
            clearTimeout(t);
            t = setTimeout(fn, jeda);
        };
    }

    // ------------------------------------------------------------ State & URL

    function bacaUrl() {
        var p = new URLSearchParams(window.location.search);
        state.q = (p.get('q') || '').slice(0, 100);
        state.status = ['publish', 'draft'].indexOf(p.get('status')) > -1 ? p.get('status') : '';
        state.kategori_id = /^\d+$/.test(p.get('kategori_id') || '') ? p.get('kategori_id') : '';
        state.page = /^\d+$/.test(p.get('page') || '') ? Math.max(1, parseInt(p.get('page'), 10)) : 1;

        $('#cari-q').val(state.q);
        $('#cari-status').val(state.status);
    }

    function query() {
        var q = {};
        $.each(state, function (k, v) {
            if (v !== '' && !(k === 'page' && +v === 1)) {
                q[k] = v;
            }
        });
        return q;
    }

    function tulisUrl() {
        var qs = $.param(query());
        history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : ''));
    }

    // ------------------------------------------------------------ Render

    function badgeStatus(g) {
        var publish = g.status === 'publish';
        return $('<span class="badge"></span>')
            .addClass(publish ? 'text-bg-success' : 'text-bg-secondary')
            .text(publish ? 'Publish' : 'Draft');
    }

    function baris(g) {
        var $tr = $('<tr></tr>').attr('data-id', g.id);

        var $nama = $('<td></td>');
        var $flex = $('<div class="d-flex align-items-center gap-2"></div>').appendTo($nama);
        if (g.cover_url) {
            $('<img class="thumb-gi" alt="" loading="lazy">').attr('src', g.cover_url).appendTo($flex);
        } else {
            $('<span class="thumb-gi thumb-gi-kosong" aria-hidden="true"></span>').appendTo($flex);
        }
        var $teks = $('<div class="min-w-0"></div>').appendTo($flex);
        $('<a class="fw-semibold link-gi-judul d-block text-break"></a>')
            .attr('href', urlEdit.replace(':id', g.id)).text(g.nama).appendTo($teks);
        $('<span class="small text-body-secondary d-md-none"></span>')
            .text((g.kategori || '') + (g.kecamatan ? ' · ' + g.kecamatan : '')).appendTo($teks);
        $tr.append($nama);

        $('<td class="d-none d-md-table-cell small"></td>').text(g.kategori || '-').appendTo($tr);
        $('<td class="d-none d-xl-table-cell small"></td>').text(g.kecamatan || '-').appendTo($tr);
        $('<td class="d-none d-md-table-cell small text-nowrap"></td>')
            .text(formatAngka.format(g.kapasitas_max) + ' orang').appendTo($tr);
        $('<td class="d-none d-lg-table-cell small text-nowrap"></td>')
            .text(g.harga_mulai === null ? 'By request' : GiApp.rupiah(g.harga_mulai) + (SATUAN[g.satuan_harga] || ''))
            .appendTo($tr);

        var $status = $('<td></td>').append(badgeStatus(g));
        if (g.status === 'draft' && g.alasan_belum_publish) {
            $('<span class="d-block small text-body-secondary mt-1"></span>').text(g.alasan_belum_publish).appendTo($status);
        }
        $tr.append($status);

        $('<td class="d-none d-xxl-table-cell small text-nowrap" data-isi="verifikasi"></td>')
            .text(GiAdmin.tanggal(g.terakhir_diverifikasi) || 'Belum').appendTo($tr);

        var $aksi = $('<td class="text-end text-nowrap"></td>');
        // Di HP hanya satu tombol "Aksi" (Edit masuk ke menu) supaya tabel muat di 360 px.
        $('<a class="btn btn-sm btn-outline-primary d-none d-sm-inline-block"></a>').attr('href', urlEdit.replace(':id', g.id)).text('Edit')
            .append($('<span class="visually-hidden"></span>').text(' ' + g.nama))
            .appendTo($aksi);

        var $dd = $('<div class="dropdown d-inline-block ms-1"></div>');
        // strategy fixed: menu tidak terpotong oleh .table-responsive (overflow auto).
        $('<button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false"></button>')
            .attr('data-bs-popper-config', '{"strategy":"fixed"}')
            .append($('<span class="d-sm-none"></span>').text('Aksi'))
            .append($('<span class="d-none d-sm-inline"></span>').text('Lainnya'))
            .append($('<span class="visually-hidden"></span>').text(' untuk ' + g.nama)).appendTo($dd);
        var $menu = $('<ul class="dropdown-menu dropdown-menu-end"></ul>').appendTo($dd);
        $('<li class="d-sm-none"><a class="dropdown-item"></a></li>')
            .find('a').attr('href', urlEdit.replace(':id', g.id)).text('Edit').end().appendTo($menu);
        if (g.status === 'publish') {
            $('<li><a class="dropdown-item" target="_blank" rel="noopener noreferrer"></a></li>')
                .find('a').attr('href', g.url_publik).text('Lihat di katalog').end().appendTo($menu);
        }
        $('<li><button type="button" class="dropdown-item js-verifikasi"></button></li>')
            .find('button').text('Tandai terverifikasi hari ini').end().appendTo($menu);
        $('<li><hr class="dropdown-divider"></li>').appendTo($menu);
        $('<li><button type="button" class="dropdown-item text-danger js-hapus"></button></li>')
            .find('button').attr('data-nama', g.nama).text('Hapus').end().appendTo($menu);
        $aksi.append($dd);
        $tr.append($aksi);

        return $tr;
    }

    function skeleton() {
        var $tbody = $('#baris-gedung').empty();
        for (var i = 0; i < 5; i++) {
            $('<tr class="placeholder-glow"><td colspan="8"><span class="placeholder col-12"></span></td></tr>').appendTo($tbody);
        }
    }

    function paginasi(meta) {
        var $ul = $('#paginasi').empty();
        $('#wadah-paginasi').toggleClass('d-none', meta.last_page <= 1);
        if (meta.last_page <= 1) {
            return;
        }

        function item(label, page, aktif, nonaktif, ariaLabel) {
            var $li = $('<li class="page-item"></li>').toggleClass('active', aktif).toggleClass('disabled', nonaktif);
            var $btn = $('<button type="button" class="page-link"></button>').text(label).attr('data-page', page);
            if (ariaLabel) {
                $btn.attr('aria-label', ariaLabel);
            }
            if (aktif) {
                $btn.attr('aria-current', 'page');
            }
            return $li.append($btn);
        }

        var cur = meta.current_page, last = meta.last_page;
        $ul.append(item('‹', cur - 1, false, cur === 1, 'Sebelumnya'));
        for (var p = 1; p <= last; p++) {
            if (p === 1 || p === last || Math.abs(p - cur) <= 1) {
                $ul.append(item(String(p), p, p === cur, false));
            } else if (Math.abs(p - cur) === 2) {
                $ul.append($('<li class="page-item disabled"><span class="page-link">&hellip;</span></li>'));
            }
        }
        $ul.append(item('›', cur + 1, false, cur === last, 'Berikutnya'));
    }

    // ------------------------------------------------------------ Muat

    function muat() {
        if (xhrAktif) {
            xhrAktif.abort();
        }
        tulisUrl();
        skeleton();
        $('#tabel-kosong').addClass('d-none');

        xhrAktif = GiApp.ajax({ url: urlApi, method: 'GET', data: query() }, { diamError: true })
            .done(function (res) {
                var $tbody = $('#baris-gedung').empty();
                (res.data || []).forEach(function (g) { $tbody.append(baris(g)); });
                $('#tabel-kosong').toggleClass('d-none', res.data.length > 0);
                paginasi(res.meta);

                $('#ringkasan-status').text(
                    formatAngka.format(res.meta.jumlah_publish) + ' gedung tampil di katalog publik, '
                    + formatAngka.format(res.meta.jumlah_draft) + ' draft.'
                );

                // Halaman di URL melebihi halaman terakhir (mis. setelah hapus): mundur.
                if (!res.data.length && state.page > 1 && res.meta.last_page >= 1) {
                    state.page = res.meta.last_page;
                    muat();
                }
            })
            .fail(function (xhr) {
                if (xhr.statusText === 'abort') {
                    return;
                }
                $('#baris-gedung').empty();
                if (xhr.status !== 401 && xhr.status !== 419) {
                    GiApp.toast(xhr.status === 422 ? 'Filter tidak valid sehingga direset.' : GiApp.pesanError(xhr),
                        xhr.status === 422 ? 'warning' : 'danger');
                }
                if (xhr.status === 422) {
                    // Filter di URL tidak valid: mulai ulang tanpa filter.
                    state = { q: '', status: '', kategori_id: '', page: 1 };
                    $('#cari-q').val('');
                    $('#cari-status, #cari-kategori').val('');
                    muat();
                }
            });
    }

    function muatMaster() {
        GiApp.ajax({ url: $wadah.data('master'), method: 'GET' }).done(function (res) {
            var $sel = $('#cari-kategori');
            (res.data.kategori || []).forEach(function (k) {
                $('<option></option>').val(k.id).text(k.nama).appendTo($sel);
            });
            $sel.val(state.kategori_id);
        });
    }

    // ------------------------------------------------------------ Aksi

    function verifikasi($btn) {
        var id = $btn.closest('tr').data('id');
        GiApp.ajax({ url: urlApi + '/' + id + '/verifikasi', method: 'PATCH' })
            .done(function (res) {
                $btn.closest('tr').find('[data-isi="verifikasi"]').text(GiAdmin.tanggal(res.data.terakhir_diverifikasi));
                GiApp.toast(res.message, 'success');
            });
    }

    function hapus() {
        var $btn = $('#btn-hapus-ya').prop('disabled', true);
        GiApp.ajax({ url: urlApi + '/' + idHapus, method: 'DELETE' })
            .done(function (res) {
                window.bootstrap.Modal.getInstance(document.getElementById('modal-hapus')).hide();
                GiApp.toast(res.message, 'success');
                muat();
            })
            .always(function () { $btn.prop('disabled', false); });
    }

    $(function () {
        $wadah = $('#kelola-gedung');
        urlApi = $wadah.data('api');
        urlEdit = $wadah.data('edit');

        bacaUrl();
        muatMaster();
        muat();

        $('#form-cari').on('submit', function (e) { e.preventDefault(); });
        $('#cari-q').on('input', debounce(function () {
            state.q = $.trim($('#cari-q').val()).slice(0, 100);
            state.page = 1;
            muat();
        }, 400));
        $('#cari-status, #cari-kategori').on('change', function () {
            state[this.name] = $(this).val();
            state.page = 1;
            muat();
        });

        $('#paginasi').on('click', 'button[data-page]', function () {
            state.page = +$(this).data('page');
            muat();
            $wadah[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
        });

        $('#baris-gedung')
            .on('click', '.js-verifikasi', function () { verifikasi($(this)); })
            .on('click', '.js-hapus', function () {
                idHapus = $(this).closest('tr').data('id');
                $('#nama-hapus').text($(this).data('nama'));
                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-hapus')).show();
            });
        $('#btn-hapus-ya').on('click', hapus);
    });
})(window.jQuery);
