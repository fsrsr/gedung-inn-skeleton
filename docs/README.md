# Gedung Inn: Dokumen Perencanaan

Platform pencarian, perbandingan, dan estimasi biaya sewa gedung serbaguna Kota Bandung. Kelompok 1 / IT-48-03, Web Programming, Telkom University.

| No | Dokumen | Isi |
|---|---|---|
| 00 | [Review Proposal](00-REVIEW-PROPOSAL.md) | Celah proposal awal dan statusnya |
| 01 | [PRD](01-PRD.md) | Masalah, persona, fitur MVP + prioritas, user story, metrik demo, risiko |
| 02 | [SRS](02-SRS.md) | Use case, kebutuhan fungsional, aturan bisnis (estimasi, prioritas kanal, klik), non-fungsional |
| 03 | [ERD](03-ERD.md) | Diagram Mermaid, kamus data, index, seeder, template CSV |
| 04 | [API Spec](04-API-SPEC.md) | Semua endpoint publik & admin, format request/response |
| 05 | [Arsitektur](05-ARSITEKTUR.md) | Struktur Laravel, auth admin (Sanctum), konvensi, snippet kunci |
| 06 | [Sprint Plan](06-SPRINT-PLAN.md) | Roadmap 7 sprint, task per orang, DoD, skenario demo |
| 07 | [Test Plan](07-TEST-PLAN.md) | Kasus uji black box siap diisi |
| 08 | [Revisi Proposal](08-REVISI-PROPOSAL.md) | Teks pengganti per bagian proposal, siap tempel |
| 09 | [Pengumpulan Data](09-PENGUMPULAN-DATA.md) | Pipeline OSM -> kurasi -> import, skrip Python, checklist verifikasi |
| 10 | [Gap Prototype](10-GAP-PROTOTYPE.md) | Hasil cek prototype Figma Make v5 vs spesifikasi, daftar gap P0/P1/P2 |
| 11 | [Agent Brief](11-AGENT-BRIEF.md) | Brief awal untuk Claude Code (versi terbaru: [CLAUDE.md](CLAUDE.md)) |
| 12 | [Laporan Sprint 1](12-LAPORAN-SPRINT-1.md) | Hasil Sprint 1 (katalog & data), DoD, perubahan spesifikasi, tindak lanjut |
| 13 | [Laporan Sprint 2](13-LAPORAN-SPRINT-2.md) | Hasil Sprint 2 (detail & admin dasar), DoD, keputusan teknis, tindak lanjut |
| 14 | [Laporan Sprint 3](14-LAPORAN-SPRINT-3.md) | Hasil Sprint 3 (bandingkan & estimasi), DoD, keputusan teknis, tindak lanjut |
| 15 | [Laporan Sprint 4](15-LAPORAN-SPRINT-4.md) | Hasil Sprint 4 (klik, statistik, import CSV), DoD, keputusan teknis, evaluasi, tindak lanjut |
| 16 | [Laporan Sprint 5](16-LAPORAN-SPRINT-5.md) | Hasil Sprint 5 (dashboard, grafik, beranda, audit N+1, uji black box putaran 1), evaluasi, tindak lanjut |
| 17 | [Upgrade Laravel 12](17-UPGRADE-LARAVEL-12.md) | Upgrade Laravel 10 ke 12: versi paket, perubahan kode, hasil uji, langkah setelah pull |

## Keputusan desain utama
1. **Tidak ada booking dan tidak ada form inquiry.** Calon penyewa diarahkan ke kanal resmi pengelola dengan prioritas: situs booking resmi > situs web > WhatsApp > telepon.
2. Pesan WhatsApp terisi otomatis dan membawa rincian estimasi kalau sudah dihitung.
3. Klik ke kanal kontak dicatat tanpa data pribadi, untuk statistik admin.
4. Data dikumpulkan **semi-otomatis**: skrip Python dari OpenStreetMap (di luar aplikasi), dilengkapi manual, lalu import CSV (upsert berdasarkan `sumber_id`). Aplikasi tidak melakukan scraping. Tidak memakai scraping Google Maps / Instagram karena dilarang ketentuan layanannya.
5. Harga gedung boleh kosong ("by request"); estimasi hanya untuk gedung yang punya harga.
6. Admin login via session web, endpoint admin dilindungi Sanctum mode stateful.
7. Metode: sprint 1 minggu (iterative-incremental).
8. **Harga hanya dibandingkan dalam satuan yang sama** (jam, sesi, hari, paket). Filter harga wajib memilih satuan; sort harga tanpa satuan dikelompokkan per satuan (keputusan Sprint 1).

Taruh folder ini di repo sebagai `docs/`.
