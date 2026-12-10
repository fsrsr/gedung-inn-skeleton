/**
 * Master data kategori, fasilitas, jenis acara (UC-11, FR-31).
 * GET/POST /api/v1/admin/{jenis}, PUT/DELETE /api/v1/admin/{jenis}/{id}.
 * Item yang masih dipakai gedung tidak bisa dihapus (ditegakkan server, TC-64).
 */
(function ($) {
    'use strict';

    var urlApi, jenis = 'kategori', label = 'Kategori', daftar = [], idEdit = null, idHapus = null, xhr = null;

    function url(id) {
        return urlApi + '/' + jenis + (id ? '/' + id : '');
    }

    function pesanPertama(x) {
        var e = x.responseJSON && x.responseJSON.errors;
        return e ? e[Object.keys(e)[0]][0] : GiApp.pesanError(x);
    }

    // ------------------------------------------------------------ Render

    function render() {
        var $ul = $('#daftar-master').empty();
        $('#master-kosong').toggleClass('d-none', daftar.length > 0);

        daftar.forEach(function (m) {
            var $li = $('<li class="list-group-item px-0 d-flex flex-wrap align-items-center gap-2"></li>').attr('data-id', m.id);

            if (idEdit === m.id) {
                var $f = $('<form class="d-flex flex-wrap gap-2 w-100 js-form-edit" novalidate></form>');
                $('<input type="text" class="form-control form-control-sm flex-grow-1" maxlength="100" style="min-width: 160px;">')
                    .val(m.nama).attr('aria-label', 'Nama ' + label.toLowerCase()).appendTo($f);
                $('<button type="submit" class="btn btn-sm btn-primary">Simpan</button>').appendTo($f);
                $('<button type="button" class="btn btn-sm btn-link js-batal-edit">Batal</button>').appendTo($f);
                $('<div class="invalid-feedback w-100"></div>').appendTo($f);
                $li.append($f);
            } else {
                $('<div class="me-auto min-w-0"></div>')
                    .append($('<span class="text-break"></span>').text(m.nama))
                    .append($('<span class="d-block small text-body-secondary"></span>').text(
                        m.jumlah_gedung ? 'Dipakai ' + m.jumlah_gedung + ' gedung' : 'Belum dipakai'
                    ))
                    .appendTo($li);
                $('<button type="button" class="btn btn-sm btn-light js-edit"></button>')
                    .text('Edit').attr('aria-label', 'Edit ' + m.nama).appendTo($li);
                $('<button type="button" class="btn btn-sm btn-light js-hapus"></button>')
                    .text('Hapus')
                    .attr('aria-label', 'Hapus ' + m.nama)
                    .toggleClass('text-danger', !m.jumlah_gedung)
                    .attr('title', m.jumlah_gedung ? 'Masih dipakai gedung' : '')
                    .appendTo($li);
            }
            $ul.append($li);
        });

        if (idEdit !== null) {
            $ul.find('.js-form-edit input').trigger('focus').select();
        }
    }

    function skeleton() {
        var $ul = $('#daftar-master').empty();
        for (var i = 0; i < 4; i++) {
            $ul.append('<li class="list-group-item px-0 placeholder-glow"><span class="placeholder col-6"></span></li>');
        }
    }

    // ------------------------------------------------------------ Aksi

    function muat() {
        if (xhr) {
            xhr.abort();
        }
        idEdit = null;
        skeleton();
        xhr = GiApp.ajax({ url: url(), method: 'GET' }, { diamError: true })
            .done(function (res) {
                daftar = res.data;
                render();
            })
            .fail(function (x) {
                if (x.statusText !== 'abort' && x.status !== 401) {
                    $('#daftar-master').empty();
                    GiApp.toast(GiApp.pesanError(x), 'danger');
                }
            });
    }

    function tambah(e) {
        e.preventDefault();
        var $in = $('#master-nama-baru');
        var $err = $('#error-tambah-master').addClass('d-none').removeClass('d-block');
        $in.removeClass('is-invalid');

        GiApp.ajax({ url: url(), method: 'POST', contentType: 'application/json', data: JSON.stringify({ nama: $in.val() }) }, { diamError: true })
            .done(function (res) {
                daftar = res.data.daftar;
                $in.val('');
                render();
                GiApp.toast(res.message, 'success');
            })
            .fail(function (x) {
                if (x.status === 422) {
                    $in.addClass('is-invalid');
                    $err.text(pesanPertama(x)).removeClass('d-none').addClass('d-block');
                } else if (x.status !== 401 && x.status !== 419) {
                    GiApp.toast(GiApp.pesanError(x), 'danger');
                }
            });
    }

    function simpanEdit(e) {
        e.preventDefault();
        var $f = $(this);
        var $in = $f.find('input').removeClass('is-invalid');

        GiApp.ajax({ url: url(idEdit), method: 'PUT', contentType: 'application/json', data: JSON.stringify({ nama: $in.val() }) }, { diamError: true })
            .done(function (res) {
                daftar = res.data.daftar;
                idEdit = null;
                render();
                GiApp.toast(res.message, 'success');
            })
            .fail(function (x) {
                if (x.status === 422) {
                    $in.addClass('is-invalid');
                    $f.find('.invalid-feedback').text(pesanPertama(x));
                } else if (x.status !== 401 && x.status !== 419) {
                    GiApp.toast(GiApp.pesanError(x), 'danger');
                }
            });
    }

    function hapus() {
        var $btn = $('#btn-hapus-master-ya').prop('disabled', true);
        GiApp.ajax({ url: url(idHapus), method: 'DELETE' }, { diamError: true })
            .done(function (res) {
                daftar = res.data.daftar;
                render();
                GiApp.toast(res.message, 'success');
            })
            .fail(function (x) {
                // TC-64: masih dipakai gedung -> pesan dari server.
                if (x.status !== 401 && x.status !== 419) {
                    GiApp.toast(pesanPertama(x), 'danger');
                }
            })
            .always(function () {
                $btn.prop('disabled', false);
                window.bootstrap.Modal.getInstance(document.getElementById('modal-hapus-master')).hide();
            });
    }

    function pilihTab($tab) {
        jenis = $tab.data('jenis');
        label = $tab.data('label');
        $('#master [role="tab"]').removeClass('active').attr('aria-selected', 'false');
        $tab.addClass('active').attr('aria-selected', 'true');
        $('#panel-master').attr('aria-labelledby', $tab.attr('id'));

        var teks = 'Nama ' + label.toLowerCase() + ' baru';
        $('#master-nama-baru').attr('placeholder', teks).val('').removeClass('is-invalid');
        $('#label-nama-baru').text(teks);
        $('#error-tambah-master').addClass('d-none').removeClass('d-block');
        try {
            history.replaceState(null, '', '#' + jenis);
        } catch (e) { /* abaikan */ }
        muat();
    }

    $(function () {
        urlApi = $('#master').data('api');

        $('#master [role="tab"]').on('click', function () { pilihTab($(this)); });
        $('#form-tambah-master').on('submit', tambah);

        $('#daftar-master')
            .on('click', '.js-edit', function () {
                idEdit = +$(this).closest('li').data('id');
                render();
            })
            .on('click', '.js-batal-edit', function () {
                idEdit = null;
                render();
            })
            .on('submit', '.js-form-edit', simpanEdit)
            .on('keydown', '.js-form-edit input', function (e) {
                if (e.key === 'Escape') {
                    idEdit = null;
                    render();
                }
            })
            .on('click', '.js-hapus', function () {
                idHapus = +$(this).closest('li').data('id');
                var m = daftar.filter(function (x) { return x.id === idHapus; })[0];
                $('#nama-hapus-master').text(m ? m.nama : 'Item ini');
                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-hapus-master')).show();
            });
        $('#btn-hapus-master-ya').on('click', hapus);

        // Tab dari hash URL (#fasilitas, #jenis-acara) supaya bisa langsung dibuka,
        // termasuk saat hash berubah tanpa reload (link/back browser).
        function tabDariHash() {
            var $tab = $('#master [data-jenis="' + window.location.hash.replace('#', '') + '"]');
            return $tab.length ? $tab : $('#tab-kategori');
        }
        window.addEventListener('hashchange', function () {
            var $tab = tabDariHash();
            if (!$tab.hasClass('active')) {
                pilihTab($tab);
            }
        });
        pilihTab(tabDariHash());
    });
})(window.jQuery);
