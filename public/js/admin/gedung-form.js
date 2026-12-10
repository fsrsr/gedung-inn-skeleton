/**
 * Form tambah/edit gedung (UC-08, UC-12, FR-22 s.d. FR-26, FR-32).
 *
 * - Master (kategori, kecamatan, jenis acara, fasilitas) dari GET /api/v1/master.
 * - Simpan: POST /api/v1/admin/gedung atau PUT /api/v1/admin/gedung/{id} (JSON).
 *   Validasi utama di server (StoreGedungRequest); pesan 422 dipasang ke field.
 * - Foto (mode edit): unggah multi file, jadikan cover, geser urutan, hapus.
 *   Perubahan foto langsung tersimpan lewat /api/v1/admin/.../gambar.
 * - Daftar "Syarat publish" hanya petunjuk; aturan BR-04 tetap ditegakkan server.
 */
(function ($) {
    'use strict';

    var SATUAN_DURASI = { jam: 'jam', sesi: 'sesi', hari: 'hari', paket: 'paket' };
    var MAKS_KB = 2048;
    var TIPE_FOTO = ['image/jpeg', 'image/png', 'image/webp'];

    var $form, urlApi, metode, modeEdit;
    var daftarGambar = [];
    var adaPerubahan = false;
    var idHapusFoto = null;

    // ------------------------------------------------------------ Master

    function isiMaster(m) {
        (m.kategori || []).forEach(function (k) {
            $('<option></option>').val(k.id).text(k.nama).appendTo('#kategori_id');
        });
        (m.kecamatan || []).forEach(function (k) {
            $('<option></option>').val(k.id).text(k.nama).appendTo('#kecamatan_id');
        });
        (m.jenis_acara || []).forEach(function (j) {
            var id = 'ja-' + j.id;
            $('<div class="chip-cek-gi"></div>')
                .append($('<input type="checkbox" class="btn-check" name="jenis_acara[]" autocomplete="off">').attr({ id: id, value: j.id }))
                .append($('<label class="btn btn-sm btn-outline-primary rounded-pill"></label>').attr('for', id).text(j.nama))
                .appendTo('#pilihan-jenis-acara');
        });
        (m.fasilitas || []).forEach(function (f) {
            var id = 'fas-' + f.id;
            $('<div class="col"><div class="form-check"></div></div>')
                .find('.form-check')
                .append($('<input type="checkbox" class="form-check-input" name="fasilitas[]">').attr({ id: id, value: f.id }))
                .append($('<label class="form-check-label"></label>').attr('for', id).text(f.nama))
                .end()
                .appendTo('#pilihan-fasilitas');
        });
    }

    // ------------------------------------------------------------ Isi & baca form

    function isiForm(g) {
        $.each(['nama', 'kategori_id', 'kecamatan_id', 'alamat', 'latitude', 'longitude', 'deskripsi',
            'kapasitas_min', 'kapasitas_max', 'harga_mulai', 'satuan_harga', 'durasi_sesi_jam', 'durasi_minimal',
            'kontak_nama', 'kontak_wa', 'kontak_telepon', 'url_booking', 'url_website', 'instagram',
            'sumber_data', 'sumber_id', 'terakhir_diverifikasi'], function (_, k) {
            $form.find('[name="' + k + '"]').val(g[k] === null || g[k] === undefined ? '' : g[k]);
        });

        $('#by-request').prop('checked', g.harga_mulai === null);
        $form.find('[name="status"][value="' + g.status + '"]').prop('checked', true);

        $form.find('[name="jenis_acara[]"]').each(function () {
            this.checked = (g.jenis_acara || []).indexOf(+this.value) > -1;
        });
        $form.find('[name="fasilitas[]"]').each(function () {
            this.checked = (g.fasilitas || []).indexOf(+this.value) > -1;
        });

        $('#judul-form').text(g.nama);
        $('#link-publik').toggleClass('d-none', g.status !== 'publish');

        daftarGambar = g.gambar || [];
        renderFoto();
        aturHarga();
        perbaruiSyarat();

        // layanan.js memakai satuan harga yang TERSIMPAN (aturan per_jam, BR-01) dan daftar layanan.
        $(document).trigger('gi:gedung-admin-dimuat', [g]);
    }

    function nilai(nama) {
        var v = $.trim($form.find('[name="' + nama + '"]').val() || '');
        return v === '' ? null : v;
    }

    function bacaForm() {
        var byRequest = $('#by-request').is(':checked');
        var data = {};

        $.each(['nama', 'kategori_id', 'kecamatan_id', 'alamat', 'latitude', 'longitude', 'deskripsi',
            'kapasitas_min', 'kapasitas_max', 'kontak_nama', 'kontak_wa', 'kontak_telepon', 'url_booking',
            'url_website', 'instagram', 'sumber_data', 'sumber_id', 'terakhir_diverifikasi'], function (_, k) {
            data[k] = nilai(k);
        });

        data.harga_mulai = byRequest ? null : nilai('harga_mulai');
        data.satuan_harga = byRequest ? null : nilai('satuan_harga');
        data.durasi_sesi_jam = byRequest ? null : nilai('durasi_sesi_jam');
        data.durasi_minimal = byRequest ? 1 : (nilai('durasi_minimal') || 1);
        data.status = $form.find('[name="status"]:checked').val() || 'draft';
        data.jenis_acara = $form.find('[name="jenis_acara[]"]:checked').map(function () { return +this.value; }).get();
        data.fasilitas = $form.find('[name="fasilitas[]"]:checked').map(function () { return +this.value; }).get();

        return data;
    }

    // ------------------------------------------------------------ Tampilan dinamis

    function aturHarga() {
        var byRequest = $('#by-request').is(':checked');
        var satuan = $('#satuan_harga').val();

        $('.js-harga').toggleClass('d-none', byRequest);
        $('.js-sesi').toggleClass('d-none', byRequest || satuan !== 'sesi');
        $('.js-durasi-minimal').toggleClass('d-none', byRequest || satuan === 'paket');
        $('#satuan-durasi-minimal').text(SATUAN_DURASI[satuan] || 'satuan');

        if (satuan === 'paket') {
            $('#durasi_minimal').val(1);
        }
    }

    function perbaruiSyarat() {
        var kanal = ['url_booking', 'url_website', 'kontak_wa', 'kontak_telepon'].some(function (k) { return !!nilai(k); });
        var status = {
            foto: daftarGambar.length > 0,
            jenis: $form.find('[name="jenis_acara[]"]:checked').length > 0,
            kanal: kanal
        };
        $.each(status, function (k, ok) {
            $('#syarat-publish [data-syarat="' + k + '"]')
                .toggleClass('syarat-ok', ok)
                .toggleClass('syarat-kurang', !ok)
                .attr('aria-label', $('#syarat-publish [data-syarat="' + k + '"]').text() + (ok ? ': terpenuhi' : ': belum'));
        });
    }

    function ringkasError(errors) {
        var $box = $('#ringkasan-error').empty();
        var pesan = [];
        $.each(errors || {}, function (_, p) {
            if (pesan.indexOf(p[0]) === -1) {
                pesan.push(p[0]);
            }
        });
        if (!pesan.length) {
            $box.addClass('d-none');
            return;
        }
        $box.append($('<p class="fw-semibold mb-1"></p>').text('Periksa kembali isian berikut:'));
        var $ul = $('<ul class="mb-0 ps-3"></ul>').appendTo($box);
        pesan.slice(0, 8).forEach(function (p) { $('<li></li>').text(p).appendTo($ul); });
        $box.removeClass('d-none');
    }

    // ------------------------------------------------------------ Simpan

    function simpan(e) {
        e.preventDefault();
        var $btn = $('#btn-simpan').prop('disabled', true);
        $btn.find('.spinner-border').removeClass('d-none');
        GiAdmin.bersihkanError($form);
        $('#ringkasan-error').addClass('d-none');

        GiApp.ajax({
            url: urlApi,
            method: metode,
            contentType: 'application/json',
            data: JSON.stringify(bacaForm())
        }, { diamError: true })
            .done(function (res) {
                adaPerubahan = false;
                if (!modeEdit) {
                    window.location.href = $form.data('edit').replace(':id', res.data.id) + '?dibuat=1#foto';
                    return;
                }
                isiForm(res.data);
                GiApp.toast(res.message, 'success');
            })
            .fail(function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON) {
                    var errors = xhr.responseJSON.errors;
                    var $pertama = GiAdmin.tampilkanError($form, errors);
                    ringkasError(errors);
                    if ($pertama && $pertama.length) {
                        $pertama[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                        $pertama.trigger('focus');
                    }
                    GiApp.toast('Data belum bisa disimpan. Periksa isian yang ditandai.', 'danger');
                } else if (xhr.status !== 401 && xhr.status !== 419) {
                    GiApp.toast(GiApp.pesanError(xhr), 'danger');
                }
            })
            .always(function () {
                $btn.prop('disabled', false).find('.spinner-border').addClass('d-none');
            });
    }

    // ------------------------------------------------------------ Foto

    function renderFoto() {
        var $ul = $('#daftar-foto').empty();
        $('#foto-kosong').toggleClass('d-none', daftarGambar.length > 0);

        daftarGambar.forEach(function (g, i) {
            var $li = $('<li class="col"></li>').attr('data-id', g.id);
            var $kartu = $('<div class="foto-admin-gi"></div>').appendTo($li);
            $('<img alt="" loading="lazy">').attr('src', g.url)
                .attr('alt', 'Foto ' + (i + 1) + (g.is_cover ? ' (cover)' : '')).appendTo($kartu);
            if (g.is_cover) {
                $('<span class="badge text-bg-primary foto-admin-gi-cover">Cover</span>').appendTo($kartu);
            }

            var $aksi = $('<div class="d-flex flex-wrap gap-1 mt-2"></div>').appendTo($li);
            $('<button type="button" class="btn btn-sm btn-light js-geser" data-arah="-1"></button>')
                .attr('aria-label', 'Geser foto ' + (i + 1) + ' ke kiri').html('&larr;')
                .prop('disabled', i === 0).appendTo($aksi);
            $('<button type="button" class="btn btn-sm btn-light js-geser" data-arah="1"></button>')
                .attr('aria-label', 'Geser foto ' + (i + 1) + ' ke kanan').html('&rarr;')
                .prop('disabled', i === daftarGambar.length - 1).appendTo($aksi);
            if (!g.is_cover) {
                $('<button type="button" class="btn btn-sm btn-light js-cover"></button>')
                    .text('Cover').attr({ title: 'Jadikan cover', 'aria-label': 'Jadikan foto ' + (i + 1) + ' cover' })
                    .appendTo($aksi);
            }
            $('<button type="button" class="btn btn-sm btn-light text-danger ms-auto js-hapus-foto"></button>')
                .text('Hapus').attr('aria-label', 'Hapus foto ' + (i + 1)).appendTo($aksi);

            $ul.append($li);
        });
        perbaruiSyarat();
    }

    function terimaFoto(res) {
        daftarGambar = res.data.gambar || [];
        renderFoto();
        if (res.data.jadi_draft) {
            $form.find('[name="status"][value="draft"]').prop('checked', true);
            $('#link-publik').addClass('d-none');
            GiApp.toast(res.message, 'warning');
        } else {
            GiApp.toast(res.message, 'success');
        }
    }

    function unggah(files) {
        var $area = $('#area-unggah');
        var $error = $form.find('[data-error-untuk="gambar"]').addClass('d-none').text('');
        var valid = [];
        var ditolak = [];

        Array.prototype.forEach.call(files, function (f) {
            if (TIPE_FOTO.indexOf(f.type) === -1) {
                ditolak.push(f.name + ' bukan JPG, PNG, atau WEBP');
            } else if (f.size > MAKS_KB * 1024) {
                ditolak.push(f.name + ' lebih dari 2 MB');
            } else {
                valid.push(f);
            }
        });

        if (ditolak.length) {
            $error.text('Dilewati: ' + ditolak.join('; ') + '.').removeClass('d-none').addClass('d-block');
        }
        if (!valid.length) {
            return;
        }

        var fd = new FormData();
        valid.forEach(function (f) { fd.append('gambar[]', f); });

        var $progres = $('#progres-unggah').removeClass('d-none');
        var $bar = $progres.find('.progress-bar').css('width', '0%');
        $('#status-unggah').text('Mengunggah ' + valid.length + ' foto...');
        $('#input-gambar').prop('disabled', true);

        GiApp.ajax({
            url: $area.data('api'),
            method: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            xhr: function () {
                var x = $.ajaxSettings.xhr();
                if (x.upload) {
                    x.upload.addEventListener('progress', function (ev) {
                        if (ev.lengthComputable) {
                            $bar.css('width', Math.round(ev.loaded / ev.total * 100) + '%');
                        }
                    });
                }
                return x;
            }
        }, { diamError: true })
            .done(terimaFoto)
            .fail(function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    // "gambar.2" -> nama file ke-3 yang dikirim, supaya admin tahu file mana yang salah.
                    var pesan = [];
                    $.each(xhr.responseJSON.errors, function (kunci, p) {
                        var m = /^gambar\.(\d+)$/.exec(kunci);
                        pesan.push(m && valid[+m[1]]
                            ? valid[+m[1]].name + ': ' + p[0].replace(/^File ke-\d+ /, '')
                            : p[0]);
                    });
                    $error.text('Tidak ada foto yang diunggah. ' + pesan.join(' ') + ' Hapus file itu dari pilihan lalu coba lagi.')
                        .removeClass('d-none').addClass('d-block');
                } else if (xhr.status === 413) {
                    $error.text('Total ukuran foto terlalu besar. Unggah lebih sedikit foto sekaligus.').removeClass('d-none').addClass('d-block');
                } else if (xhr.status !== 401 && xhr.status !== 419) {
                    GiApp.toast(GiApp.pesanError(xhr), 'danger');
                }
            })
            .always(function () {
                $progres.addClass('d-none');
                $('#status-unggah').text('atau seret foto ke sini');
                $('#input-gambar').prop('disabled', false).val('');
            });
    }

    function ubahFoto(id, data) {
        $('#daftar-foto button').prop('disabled', true);
        GiApp.ajax({
            url: $('#area-unggah').data('api-gambar') + '/' + id,
            method: 'PATCH',
            contentType: 'application/json',
            data: JSON.stringify(data)
        }).done(terimaFoto).fail(renderFoto);
    }

    function hapusFoto() {
        var $btn = $('#btn-hapus-foto-ya').prop('disabled', true);
        GiApp.ajax({ url: $('#area-unggah').data('api-gambar') + '/' + idHapusFoto, method: 'DELETE' })
            .done(function (res) {
                window.bootstrap.Modal.getInstance(document.getElementById('modal-hapus-foto')).hide();
                terimaFoto(res);
            })
            .always(function () { $btn.prop('disabled', false); });
    }

    // ------------------------------------------------------------ Mulai

    $(function () {
        $form = $('#form-gedung');
        urlApi = $form.data('api');
        metode = $form.data('method');
        modeEdit = metode === 'PUT';

        GiApp.ajax({ url: $form.data('master'), method: 'GET' }).done(function (res) {
            isiMaster(res.data);

            if (!modeEdit) {
                aturHarga();
                perbaruiSyarat();
                return;
            }

            GiApp.ajax({ url: urlApi, method: 'GET' }).done(function (r) {
                isiForm(r.data);
                $('#form-dimuat').addClass('d-none');
                $form.removeClass('d-none');
                if (window.location.hash === '#foto') {
                    document.getElementById('foto').scrollIntoView({ block: 'start' });
                }
            }).fail(function () {
                $('#form-dimuat').html('').append(
                    $('<p class="text-danger mb-0"></p>').text('Data gedung gagal dimuat. Muat ulang halaman.')
                );
            });
        });

        $form.on('submit', simpan);
        // Foto langsung tersimpan lewat API, jadi input file tidak dihitung sebagai perubahan form.
        // Layanan juga langsung tersimpan (layanan.js).
        $form.on('input change', ':input:not(#input-gambar):not(.js-layanan-input)', function () {
            adaPerubahan = true;
        });
        $('#by-request, #satuan_harga').on('change', aturHarga);
        $form.on('input change', '[name="jenis_acara[]"], #url_booking, #url_website, #kontak_wa, #kontak_telepon', perbaruiSyarat);
        $('#btn-hari-ini').on('click', function () {
            $('#terakhir_diverifikasi').val($(this).data('hari-ini')).trigger('change');
        });

        window.addEventListener('beforeunload', function (e) {
            if (adaPerubahan) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        // Foto
        $('#input-gambar').on('change', function () { unggah(this.files); });
        $('#area-unggah')
            .on('dragover', function (e) { e.preventDefault(); $(this).addClass('area-unggah-gi-aktif'); })
            .on('dragleave drop', function () { $(this).removeClass('area-unggah-gi-aktif'); })
            .on('drop', function (e) {
                e.preventDefault();
                unggah(e.originalEvent.dataTransfer.files);
            });

        $('#daftar-foto')
            .on('click', '.js-geser', function () {
                var id = $(this).closest('li').data('id');
                var indeks = daftarGambar.findIndex(function (g) { return g.id === id; });
                ubahFoto(id, { urutan: indeks + +$(this).data('arah') });
            })
            .on('click', '.js-cover', function () {
                ubahFoto($(this).closest('li').data('id'), { is_cover: true });
            })
            .on('click', '.js-hapus-foto', function () {
                idHapusFoto = $(this).closest('li').data('id');
                var sisa = daftarGambar.length - 1;
                var publish = $form.find('[name="status"]:checked').val() === 'publish';
                $('#isi-hapus-foto').text(sisa === 0 && publish
                    ? 'Ini foto terakhir. Setelah dihapus, gedung otomatis kembali ke draft dan hilang dari katalog.'
                    : 'Foto akan dihapus permanen.');
                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-hapus-foto')).show();
            });
        $('#btn-hapus-foto-ya').on('click', hapusFoto);
    });
})(window.jQuery);
