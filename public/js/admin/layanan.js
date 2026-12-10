/**
 * Layanan tambahan di form edit gedung (S3-6, FR-25).
 * POST /api/v1/admin/gedung/{id}/layanan, PUT/DELETE /api/v1/admin/layanan/{id}.
 * Aturan BR-01 (per_jam hanya untuk satuan jam/sesi) ditegakkan server; di sini pilihan
 * per jam hanya dinonaktifkan sebagai petunjuk, memakai satuan harga yang sudah tersimpan.
 */
(function ($) {
    'use strict';

    var SATUAN = { per_acara: 'per acara', per_jam: 'per jam', per_orang: 'per orang', per_unit: 'per unit' };

    var $area, daftar = [], satuanGedung = null, idEdit = null, idHapus = null;

    function render() {
        var $ul = $('#daftar-layanan').empty();
        $('#layanan-kosong').toggleClass('d-none', daftar.length > 0);

        daftar.forEach(function (l) {
            var $li = $('<li class="list-group-item px-0 d-flex flex-wrap align-items-center gap-2"></li>').attr('data-id', l.id);
            $('<div class="me-auto min-w-0"></div>')
                .append($('<span class="fw-semibold d-block text-break"></span>').text(l.nama))
                .append($('<span class="small text-body-secondary"></span>').text(GiApp.rupiah(l.harga) + ' ' + (SATUAN[l.satuan] || l.satuan)))
                .appendTo($li);
            $('<button type="button" class="btn btn-sm btn-light js-edit-layanan"></button>')
                .text('Edit').attr('aria-label', 'Edit ' + l.nama).appendTo($li);
            $('<button type="button" class="btn btn-sm btn-light text-danger js-hapus-layanan"></button>')
                .text('Hapus').attr('aria-label', 'Hapus ' + l.nama).appendTo($li);
            $ul.append($li);
        });
    }

    function aturPilihanSatuan() {
        var bolehPerJam = satuanGedung === 'jam' || satuanGedung === 'sesi';
        var $opsi = $('#layanan-satuan option[value="per_jam"]').prop('disabled', !bolehPerJam);
        $opsi.text(bolehPerJam ? 'Per jam' : 'Per jam (hanya untuk harga per jam/sesi)');
        if (!bolehPerJam && $('#layanan-satuan').val() === 'per_jam') {
            $('#layanan-satuan').val('per_acara');
        }
    }

    function resetForm() {
        idEdit = null;
        $('#layanan-nama, #layanan-harga').val('');
        $('#layanan-satuan').val('per_acara');
        $('#btn-simpan-layanan').text('+ Tambah layanan');
        $('#btn-batal-layanan').addClass('d-none');
        bersihkanError();
    }

    function bersihkanError() {
        $('#form-layanan .is-invalid').removeClass('is-invalid').removeAttr('aria-invalid');
        $('#error-layanan').addClass('d-none').removeClass('d-block').text('');
    }

    function tampilkanError(errors) {
        var pesan = [];
        $.each(errors || {}, function (k, p) {
            $('#layanan-' + k).addClass('is-invalid').attr('aria-invalid', 'true');
            pesan.push(p[0]);
        });
        $('#error-layanan').text(pesan.join(' ')).removeClass('d-none').addClass('d-block');
    }

    function simpan() {
        bersihkanError();
        var $btn = $('#btn-simpan-layanan').prop('disabled', true);
        var edit = idEdit !== null;

        GiApp.ajax({
            url: edit ? $area.data('api') + '/' + idEdit : $area.data('api-gedung'),
            method: edit ? 'PUT' : 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                nama: $.trim($('#layanan-nama').val()),
                harga: $('#layanan-harga').val(),
                satuan: $('#layanan-satuan').val()
            })
        }, { diamError: true })
            .done(function (res) {
                daftar = res.data.layanan;
                render();
                resetForm();
                GiApp.toast(res.message, 'success');
                $('#layanan-nama').trigger('focus');
            })
            .fail(function (x) {
                if (x.status === 422 && x.responseJSON) {
                    tampilkanError(x.responseJSON.errors);
                } else if (x.status !== 401 && x.status !== 419) {
                    GiApp.toast(GiApp.pesanError(x), 'danger');
                }
            })
            .always(function () { $btn.prop('disabled', false); });
    }

    function hapus() {
        var $btn = $('#btn-hapus-layanan-ya').prop('disabled', true);
        GiApp.ajax({ url: $area.data('api') + '/' + idHapus, method: 'DELETE' })
            .done(function (res) {
                window.bootstrap.Modal.getInstance(document.getElementById('modal-hapus-layanan')).hide();
                daftar = res.data.layanan;
                if (idEdit === idHapus) {
                    resetForm();
                }
                render();
                GiApp.toast(res.message, 'success');
            })
            .always(function () { $btn.prop('disabled', false); });
    }

    $(function () {
        $area = $('#area-layanan');
        if (!$area.length) {
            return;
        }

        $(document).on('gi:gedung-admin-dimuat', function (e, g) {
            daftar = g.layanan_tambahan || [];
            satuanGedung = g.satuan_harga;
            render();
            aturPilihanSatuan();
        });

        $('#btn-simpan-layanan').on('click', simpan);
        $('#btn-batal-layanan').on('click', resetForm);

        // Enter di isian layanan = simpan layanan, bukan submit form gedung.
        $('#form-layanan').on('keydown', '.js-layanan-input', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                simpan();
            }
        });

        $('#daftar-layanan')
            .on('click', '.js-edit-layanan', function () {
                var id = +$(this).closest('li').data('id');
                var l = daftar.filter(function (x) { return x.id === id; })[0];
                if (!l) {
                    return;
                }
                idEdit = id;
                $('#layanan-nama').val(l.nama);
                $('#layanan-harga').val(l.harga);
                $('#layanan-satuan').val(l.satuan);
                $('#btn-simpan-layanan').text('Simpan layanan');
                $('#btn-batal-layanan').removeClass('d-none');
                bersihkanError();
                $('#layanan-nama').trigger('focus');
            })
            .on('click', '.js-hapus-layanan', function () {
                idHapus = +$(this).closest('li').data('id');
                var l = daftar.filter(function (x) { return x.id === idHapus; })[0];
                $('#nama-hapus-layanan').text(l ? l.nama : 'Layanan ini');
                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-hapus-layanan')).show();
            });
        $('#btn-hapus-layanan-ya').on('click', hapus);
    });
})(window.jQuery);
