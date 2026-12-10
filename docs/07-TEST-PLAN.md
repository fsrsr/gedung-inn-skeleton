# 07 - Rencana Pengujian Black Box Gedung Inn

Kolom "Hasil" diisi saat Sprint 5: Lulus / Gagal + catatan. Penguji sebaiknya **bukan** pembuat fitur.

## 1. Katalog & filter (UC-01, UC-02)
| ID | Skenario | Langkah | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|
| TC-01 | Buka katalog | Akses `/gedung` | 12 gedung publish tampil, pagination muncul jika > 12 | |
| TC-02 | Gedung draft tidak tampil | Set 1 gedung ke draft, buka katalog | Gedung tersebut tidak muncul | |
| TC-03 | Cari kata kunci | Ketik "hall" | Hanya gedung dengan "hall" di nama/alamat, tanpa reload | |
| TC-04 | Filter kapasitas | Kapasitas 300 | Semua hasil kapasitas_max >= 300 | |
| TC-05 | Filter kombinasi | Kecamatan Coblong + satuan Paket + harga maks 15 jt + fasilitas AC | Hasil memenuhi keempat syarat | |
| TC-06 | Hasil kosong | Kapasitas 99999 | Pesan "Gedung tidak ditemukan" + tombol reset filter | |
| TC-07 | URL filter | Salin URL setelah filter, buka di tab baru | Filter dan hasil sama | |
| TC-08 | Input harga tidak valid | harga_max = "abc" lewat URL | 422 / filter diabaikan, halaman tidak error | |
| TC-08a | Harga tanpa satuan | Satuan "Semua" | Kotak harga nonaktif dengan petunjuk "Pilih satuan harga dulu"; `?harga_max=5000000` tanpa `satuan` lewat URL diabaikan | |
| TC-08b | Sort harga lintas satuan | Satuan "Semua", urutkan Harga termurah | Hasil dikelompokkan jam, sesi, hari, paket, lalu "by request"; muncul keterangan pengelompokan | |

## 2. Detail, compare, estimasi (UC-03, UC-04, UC-05)
| ID | Skenario | Hasil yang diharapkan | Hasil |
|---|---|---|---|
| TC-10 | Buka detail lewat slug | Foto, fasilitas, layanan, kanal kontak, sumber data, tanggal verifikasi tampil | |
| TC-11 | Slug tidak ada | Halaman 404 yang rapi | |
| TC-12 | Gedung tanpa harga | Label "Harga by request", widget estimasi tersembunyi, tombol kontak tetap ada | |
| TC-13 | Tambah 3 gedung ke compare | Floating bar menampilkan 3 gedung | |
| TC-14 | Tambah gedung ke-4 | Muncul pesan maksimal 3, gedung ke-4 tidak masuk | |
| TC-15 | Refresh halaman | Daftar compare tetap ada (localStorage) | |
| TC-16 | Halaman bandingkan di HP 360 px | Tabel bisa digeser horizontal, tombol kontak tiap gedung terlihat | |
| TC-17 | Estimasi satuan sesi: harga 15 jt/sesi, 2 sesi, tanpa layanan | Total Rp30.000.000 | |
| TC-18 | Estimasi layanan per_orang: 300 tamu x Rp50.000 | Subtotal layanan Rp15.000.000 | |
| TC-19 | Tamu > kapasitas | Peringatan kapasitas muncul | |
| TC-20 | Durasi 0 / negatif | Pesan validasi, tidak dihitung | |
| TC-21 | Gedung minimal sewa 4 jam, tekan minus di 4 jam / kirim durasi 3 via Postman | Tombol minus nonaktif; API menolak 422 "Minimal sewa 4 jam" | |
| TC-22 | Bandingkan 3 gedung | Harga minimal sewa terendah dan kapasitas terbesar disorot; gedung "by request" tidak disorot di baris harga | |

## 3. Kanal kontak & pencatatan klik (UC-06)
| ID | Skenario | Hasil yang diharapkan | Hasil |
|---|---|---|---|
| TC-30 | Gedung punya url_booking, website, dan WA | Tombol utama "Booking di situs resmi"; website dan WA jadi tombol sekunder | |
| TC-31 | Gedung tanpa booking, punya website dan WA | Tombol utama "Kunjungi situs resmi" | |
| TC-32 | Gedung hanya punya WA | Tombol utama "Hubungi via WhatsApp" | |
| TC-33 | Gedung hanya punya telepon | Tombol utama "Telepon pengelola" dengan link `tel:` | |
| TC-34 | Klik WA sebelum estimasi | wa.me terbuka, pesan berisi nama gedung dan "Gedung Inn", tanpa estimasi | |
| TC-35 | Klik WA setelah estimasi | Pesan berisi jumlah tamu, durasi, layanan, dan total estimasi yang sama dengan di layar | |
| TC-36 | Link eksternal | Terbuka di tab baru, atribut `rel="noopener noreferrer"` ada (cek Inspect) | |
| TC-37 | Klik tercatat | Setelah klik, baris baru di `klik_kontak` dengan kanal dan `dengan_estimasi` yang benar | |
| TC-38 | Pencatatan gagal (matikan server API sementara) | Link tetap terbuka, tidak ada pesan error ke pengguna | |
| TC-39 | Kirim POST /klik 31x dalam 1 menit (Postman) | Request ke-31 ditolak 429 | |
| TC-40 | POST /klik dengan kanal "abc" | 422, tidak tersimpan | |
| TC-41 | Tabel klik_kontak | Tidak ada kolom IP / data pribadi | |

## 4. Admin (UC-07 s.d. UC-12)
| ID | Skenario | Hasil yang diharapkan | Hasil |
|---|---|---|---|
| TC-50 | Login benar | Masuk dashboard | |
| TC-51 | Login salah | Pesan error, tetap di halaman login | |
| TC-52 | Login salah 6x | Diblokir sementara (429) | |
| TC-53 | Akses `/admin` tanpa login | Diarahkan ke halaman login | |
| TC-54 | Akses `/api/v1/admin/gedung` tanpa login | 401 JSON | |
| TC-55 | Tambah gedung valid | Tersimpan, notifikasi sukses | |
| TC-56 | kapasitas_min > kapasitas_max | Ditolak dengan pesan | |
| TC-57 | Publish gedung tanpa foto / tanpa kanal kontak | Ditolak sesuai BR-04 | |
| TC-58 | url_website = `javascript:alert(1)` | Ditolak (harus http/https) | |
| TC-59 | Nomor WA `0812-3456-7890` | Tersimpan sebagai `6281234567890` | |
| TC-60 | Layanan satuan per_jam pada gedung satuan hari | Ditolak sesuai BR-01 | |
| TC-61 | Upload file .pdf sebagai foto | Ditolak | |
| TC-62 | Upload foto 5 MB | Ditolak (maks 2 MB) | |
| TC-63 | Hapus gedung | Hilang dari katalog, masih ada di DB (soft delete) | |
| TC-64 | Hapus kategori yang masih dipakai | Ditolak dengan pesan | |
| TC-65 | Import CSV 40 baris valid | 40 gedung dibuat berstatus draft | |
| TC-66 | Import ulang file yang sama dengan 1 harga diubah | 0 dibuat, gedung terkait diperbarui, tidak ada duplikat | |
| TC-67 | Import CSV dengan 2 baris salah | Baris valid masuk, laporan menyebut nomor baris dan alasan | |
| TC-68 | Import file bukan CSV | Ditolak | |
| TC-69 | Statistik klik rentang 7 hari | Angka per gedung dan per kanal sesuai isi tabel klik_kontak | |
| TC-70 | Tombol verifikasi gedung | `terakhir_diverifikasi` = hari ini, badge hilang dari dashboard | |
| TC-71 | Request POST tanpa CSRF token | 419, data tidak berubah | |

## 5. Non-fungsional
| ID | Skenario | Target | Hasil |
|---|---|---|---|
| TC-80 | Waktu respons `GET /gedung` (tab Network) | < 500 ms lokal | |
| TC-81 | Jumlah query halaman katalog (Debugbar) | Tidak bertambah seiring jumlah gedung per halaman | |
| TC-82 | Tampilan di 360 / 768 / 1366 px | Tidak ada elemen terpotong atau overflow | |
| TC-83 | Chrome, Firefox, Edge | Semua alur utama berjalan | |
| TC-84 | Footer | Atribusi "© OpenStreetMap contributors" dan disclaimer harga tampil | |
