/**
 * Widget estimasi biaya di halaman detail (FR-09 s.d. FR-13, BR-01).
 *
 * - Dipasang setelah detail dimuat (event gi:detail-dimuat dari detail.js) ke #slot-estimasi.
 *   Gedung "by request" tidak mendapat widget (TC-12).
 * - Total SELALU dari server (POST /api/v1/estimasi). Widget tidak menghitung sendiri.
 * - Hitungan pertama lewat tombol "Hitung estimasi"; setelah itu setiap perubahan input
 *   menghitung ulang otomatis (jeda 500 ms, request lama dibatalkan).
 * - Durasi awal = durasi_minimal; tombol minus nonaktif di batas itu (BR-01, TC-21).
 * - Setelah estimasi berhasil, semua tombol WhatsApp memakai whatsapp_url berisi estimasi
 *   (FR-13, TC-35) dan window.sudahEstimasi = true (dipakai pencatatan klik Sprint 4).
 *   Jika estimasi gagal/tidak valid, link WA kembali ke pesan awal (TC-34).
 */
(function ($) {
    'use strict';

    var DURASI_MAKS = 30;
    var TAMU_MAKS = 10000;
    var QTY_MAKS = 1000;
    var JEDA = 500;
    var SATUAN_LAYANAN = { per_acara: 'per acara', per_jam: 'per jam', per_orang: 'per orang', per_unit: 'per unit' };

    var g, $w, $form, xhr = null, timer = null, aktif = false;

    function isi(nama) {
        return $w.find('[data-isi="' + nama + '"]');
    }

    function angka(v) {
        return /^\d+$/.test(String(v).trim()) ? parseInt(v, 10) : NaN;
    }

    function hariIni() {
        var d = new Date();
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }

    function durasiMin() {
        return g.satuan_harga === 'paket' ? 1 : Math.max(1, g.durasi_minimal || 1);
    }

    // ------------------------------------------------------------ Link WhatsApp

    function tombolWa() {
        return $('.btn-kontak[data-kanal="whatsapp"]');
    }

    function pakaiWaEstimasi(url) {
        if (!url || !/^https:\/\/wa\.me\//.test(url)) {
            return;
        }
        tombolWa().each(function () {
            var $a = $(this);
            if (!$a.attr('data-href-awal')) {
                $a.attr('data-href-awal', $a.attr('href'));
            }
            $a.attr('href', url);
        });
        window.sudahEstimasi = true;
        isi('info-wa').toggleClass('d-none', !tombolWa().length);
    }

    function kembalikanWa() {
        tombolWa().each(function () {
            var $a = $(this);
            if ($a.attr('data-href-awal')) {
                $a.attr('href', $a.attr('data-href-awal'));
            }
        });
        window.sudahEstimasi = false;
        isi('info-wa').addClass('d-none');
    }

    // ------------------------------------------------------------ Bangun widget

    function bangun() {
        var tpl = document.getElementById('tpl-estimasi');
        $w = $(tpl.content.firstElementChild.cloneNode(true));
        $form = isi('btn-hitung').closest('form');

        var min = durasiMin();
        if (g.satuan_harga === 'paket') {
            // BR-01: paket selalu durasi 1, tidak perlu input.
            isi('wadah-durasi').find('.input-group').addClass('d-none');
            isi('label-durasi').text('Durasi').removeAttr('for');
            isi('info-durasi').text('Harga paket (durasi tetap 1 paket).');
        } else {
            isi('label-durasi').text('Durasi (' + g.satuan_harga + ')');
            isi('satuan-durasi').text(g.satuan_harga);
            isi('info-durasi').text(
                (min > 1 ? 'Minimal sewa ' + min + ' ' + g.satuan_harga + '. ' : '')
                + (g.satuan_harga === 'sesi' && g.durasi_sesi_jam ? '1 sesi = ' + g.durasi_sesi_jam + ' jam.' : '')
            );
        }
        $w.find('#est-durasi').attr('min', min).val(min);

        var tamuAwal = Math.min(g.kapasitas_min || 100, g.kapasitas_max || 100);
        $w.find('#est-tamu').val(tamuAwal);
        $w.find('#est-tanggal').attr('min', hariIni());

        var $ul = isi('layanan');
        (g.layanan_tambahan || []).forEach(function (l) {
            // Layanan per jam tidak berlaku untuk satuan hari/paket (BR-01); seharusnya tidak ada.
            if (l.satuan === 'per_jam' && ['jam', 'sesi'].indexOf(g.satuan_harga) === -1) {
                return;
            }
            var id = 'est-layanan-' + l.id;
            var $li = $('<li class="d-flex align-items-start gap-2"></li>');
            var $cek = $('<div class="form-check mb-0 flex-grow-1"></div>');
            $('<input class="form-check-input" type="checkbox">').attr({ id: id, value: l.id, 'data-satuan': l.satuan }).appendTo($cek);
            $('<label class="form-check-label small"></label>').attr('for', id)
                .text(l.nama)
                .append($('<span class="d-block text-body-secondary"></span>').text(GiApp.rupiah(l.harga) + ' ' + (SATUAN_LAYANAN[l.satuan] || '')))
                .appendTo($cek);
            $li.append($cek);
            if (l.satuan === 'per_unit') {
                $('<input type="number" class="form-control form-control-sm qty-estimasi-gi" min="1" max="1000" value="1" inputmode="numeric" disabled>')
                    .attr({ 'data-qty-untuk': l.id, 'aria-label': 'Jumlah ' + l.nama })
                    .appendTo($li);
            }
            $ul.append($li);
        });
        isi('wadah-layanan').toggleClass('d-none', !$ul.children().length);

        $('#slot-estimasi').empty().append($w);
        aturTombolDurasi();
        pasangEvent();
    }

    function aturTombolDurasi() {
        var d = angka($w.find('#est-durasi').val());
        isi('kurang').prop('disabled', !(d > durasiMin()));
        isi('tambah').prop('disabled', d >= DURASI_MAKS);
    }

    // ------------------------------------------------------------ Data & validasi ringan

    /** @return {object|string} payload, atau pesan kesalahan untuk ditampilkan */
    function bacaInput() {
        var durasi = g.satuan_harga === 'paket' ? 1 : angka($w.find('#est-durasi').val());
        var tamu = angka($w.find('#est-tamu').val());
        var min = durasiMin();

        if (!(durasi >= 1)) {
            return 'Durasi harus diisi angka.';
        }
        if (durasi < min) {
            return 'Minimal sewa ' + min + ' ' + g.satuan_harga + '.';
        }
        if (durasi > DURASI_MAKS) {
            return 'Durasi maksimal ' + DURASI_MAKS + ' ' + g.satuan_harga + '.';
        }
        if (!(tamu >= 1) || tamu > TAMU_MAKS) {
            return 'Jumlah tamu harus antara 1 dan 10.000.';
        }

        var layanan = [];
        var salahQty = null;
        isi('layanan').find('input[type="checkbox"]:checked').each(function () {
            var item = { id: +this.value };
            if ($(this).data('satuan') === 'per_unit') {
                var qty = angka($w.find('[data-qty-untuk="' + this.value + '"]').val());
                if (!(qty >= 1) || qty > QTY_MAKS) {
                    salahQty = 'Jumlah unit harus antara 1 dan 1.000.';
                }
                item.qty = qty;
            }
            layanan.push(item);
        });
        if (salahQty) {
            return salahQty;
        }

        var data = { gedung_id: g.id, durasi: durasi, jumlah_tamu: tamu, layanan: layanan };
        var tgl = $w.find('#est-tanggal').val();
        if (tgl) {
            data.tanggal_rencana = tgl;
        }
        return data;
    }

    function tampilkanError(pesan) {
        isi('error').text(pesan).removeClass('d-none');
        isi('hasil').addClass('d-none');
        kembalikanWa();
    }

    function tampilkanHasil(h) {
        isi('error').addClass('d-none');
        var $r = isi('rincian').empty();

        var labelSewa = 'Sewa gedung (' + h.durasi + ' ' + h.satuan + ')';
        $r.append(baris(labelSewa, h.biaya_sewa));
        (h.rincian_layanan || []).forEach(function (l) {
            var ket = l.satuan === 'per_unit' ? ' (' + l.qty + ' unit)'
                : l.satuan === 'per_orang' ? ' (' + h.jumlah_tamu + ' orang)'
                    : l.satuan === 'per_jam' ? ' (' + h.durasi_jam + ' jam)' : '';
            $r.append(baris(l.nama + ket, l.subtotal));
        });

        isi('total').text(GiApp.rupiah(h.total));
        isi('peringatan').text((h.peringatan || []).join(' ')).toggleClass('d-none', !(h.peringatan || []).length);
        isi('catatan').text(h.catatan + '. Transaksi dilakukan langsung dengan pengelola.');
        isi('hasil').removeClass('d-none');

        if (h.whatsapp_url) {
            pakaiWaEstimasi(h.whatsapp_url);
        } else {
            kembalikanWa();
        }
    }

    function baris(label, nilai) {
        return $('<li class="d-flex justify-content-between gap-3 py-1"></li>')
            .append($('<span></span>').text(label))
            .append($('<span class="text-nowrap"></span>').text(GiApp.rupiah(nilai)));
    }

    // ------------------------------------------------------------ Hitung

    function hitung() {
        clearTimeout(timer);
        var data = bacaInput();
        if (typeof data === 'string') {
            if (xhr) {
                xhr.abort();
            }
            tampilkanError(data);
            return;
        }

        if (xhr) {
            xhr.abort();
        }
        isi('memuat').removeClass('d-none');
        isi('btn-hitung').prop('disabled', true);

        xhr = GiApp.ajax({
            url: '/api/v1/estimasi',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(data)
        }, { diamError: true })
            .done(function (res) {
                aktif = true;
                isi('btn-hitung').addClass('d-none');
                tampilkanHasil(res.data);
            })
            .fail(function (x) {
                if (x.statusText === 'abort') {
                    return;
                }
                var e = x.responseJSON && x.responseJSON.errors;
                var pesan = e ? e[Object.keys(e)[0]][0] : GiApp.pesanError(x);
                tampilkanError(pesan);
            })
            .always(function (_, status) {
                if (status !== 'abort') {
                    isi('memuat').addClass('d-none');
                    isi('btn-hitung').prop('disabled', false);
                }
            });
    }

    function jadwalkan() {
        aturTombolDurasi();
        if (!aktif) {
            return; // sebelum hitungan pertama, tunggu tombol "Hitung estimasi"
        }
        clearTimeout(timer);
        timer = setTimeout(hitung, JEDA);
    }

    function pasangEvent() {
        $form.on('submit', function (e) {
            e.preventDefault();
            hitung();
        });

        isi('kurang').on('click', function () {
            var $d = $w.find('#est-durasi');
            $d.val(Math.max(durasiMin(), (angka($d.val()) || durasiMin()) - 1)).trigger('input');
        });
        isi('tambah').on('click', function () {
            var $d = $w.find('#est-durasi');
            $d.val(Math.min(DURASI_MAKS, (angka($d.val()) || durasiMin()) + 1)).trigger('input');
        });

        $form.on('change', 'input[type="checkbox"]', function () {
            $w.find('[data-qty-untuk="' + this.value + '"]').prop('disabled', !this.checked);
        });
        $form.on('input change', 'input', jadwalkan);
    }

    // ------------------------------------------------------------ Mulai

    $(document).on('gi:detail-dimuat', function (e, gedung) {
        g = gedung;
        window.sudahEstimasi = false;
        if (g.harga_mulai === null || !document.getElementById('tpl-estimasi')) {
            $('#slot-estimasi').empty();
            return;
        }
        bangun();
    });
})(window.jQuery);
