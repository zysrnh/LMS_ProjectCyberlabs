# PRD — LMS Sekolah: Modul Ujian

Versi 0.1 · 15 Desember 2026 · Status: Draft untuk build

---

## 1. Ringkasan

LMS sekolah dengan rilis pertama **hanya satu modul: Ujian (Penilaian Akhir Semester)**.

- Siswa mengerjakan ujian online: **PG** dan **Essay**.
- Admin melihat dan menilai hasil ujian.
- Soal untuk sekarang masuk lewat **seeder**. UI upload soal menyusul di fase berikutnya, jadi struktur data harus sudah siap untuk itu.

Referensi: folder Drive "Administrasi Penilaian Akhir Semester" (subfolder "KISI-KISI Penilaian Akhir Semester") sebagai acuan struktur paket, kelas, dan mata pelajaran.

## 2. Tujuan

| # | Tujuan | Ukuran berhasil |
|---|--------|-----------------|
| 1 | Siswa bisa mulai ujian dengan cepat | Dari login sampai soal pertama maksimal 4 langkah |
| 2 | Jawaban tidak hilang | Refresh, tab tertutup, atau koneksi putus: jawaban dan sisa waktu tetap utuh |
| 3 | Penilaian cepat | PG dinilai otomatis saat submit, essay dinilai manual oleh admin |
| 4 | Admin punya satu tempat untuk melihat hasil | Filter paket, kelas, mapel, lalu lihat nilai per siswa |

## 3. Di luar cakupan (rilis ini)

Materi pelajaran, tugas, absensi, forum, rapor, notifikasi, role guru, proctoring/kamera, aplikasi mobile native.

## 4. Pengguna

| Role | Kebutuhan |
|------|-----------|
| **Siswa** | Memilih ujian lalu mengerjakannya. Alurnya sengaja dibuat sesederhana mungkin. |
| **Admin** | Melihat hasil ujian, menilai essay. Mengelola soal (lewat seeder dulu, UI upload nanti). |

## 5. Prioritas

### URGENT (P0) — wajib ada di rilis pertama

| Fitur | Catatan |
|-------|---------|
| Login siswa dan admin | Siswa pakai NIS + password |
| Alur siswa: Paket → Kelas → Mapel → Kerjakan | Lihat bagian 6 |
| **Soal PG** | Satu jawaban benar, opsi A–E |
| **Soal Essay** | Jawaban teks bebas |
| Timer ujian berbasis server | Auto-submit saat waktu habis |
| Autosave jawaban | Simpan otomatis setiap ada perubahan |
| Submit dan skor PG otomatis | |
| Admin: lihat hasil ujian | Tabel dengan filter, plus detail jawaban per siswa |
| Admin: nilai essay | Input skor per soal essay |
| Seeder | Paket, kelas, mapel, soal, akun demo |

### P1 — fase berikutnya

- Admin upload soal (import Excel/CSV dengan template)
- Export hasil (Excel)
- Acak urutan soal dan opsi
- Gambar pada soal
- Halaman kisi-kisi

### P2 — nanti

- Role guru per mapel
- Analisis butir soal
- Ujian susulan (reset attempt oleh admin)

## 6. Alur

### 6.1 Siswa

```
Login → Pilih Paket → Pilih Kelas → Pilih Mata Pelajaran → Kerjakan → Selesai
```

1. **Pilih Paket**: daftar paket ujian yang aktif (contoh: PAS Ganjil).
2. **Pilih Kelas**: daftar kelas. Kelas siswa terpilih otomatis, tapi tetap tampil sebagai langkah.
3. **Pilih Mata Pelajaran**: hanya mapel yang punya soal di paket + kelas tersebut. Setiap mapel menampilkan status: Belum, Berlangsung, Selesai.
4. **Kerjakan**: satu soal per halaman, navigator nomor soal, tandai ragu-ragu, timer.
5. **Selesai**: konfirmasi submit, lalu halaman selesai. Nilai tidak ditampilkan otomatis (diatur admin, lihat Open Questions).

Aturan:

- Satu siswa, satu attempt per mapel per paket.
- Mapel berstatus Selesai tidak bisa dibuka lagi.
- Mapel berstatus Berlangsung otomatis dilanjutkan dengan sisa waktu yang benar.
- Sebelum submit, tampilkan jumlah soal yang belum dijawab.

### 6.2 Admin

```
Login → Hasil Ujian → (filter paket/kelas/mapel) → Detail siswa → Nilai essay
```

- Tabel hasil: Siswa, Kelas, Mapel, Nilai PG, Nilai Essay, Nilai Akhir, Status.
- Status: Berlangsung, Menunggu penilaian (essay belum dinilai), Selesai.
- Detail: tampilkan jawaban siswa, kunci jawaban PG, form skor untuk tiap essay.
- Upload soal: dikerjakan lewat seeder dulu. Struktur tabel dan format data disiapkan agar import bisa ditambah tanpa mengubah skema.

## 7. Aturan penilaian

- PG: benar = bobot soal, salah = 0.
- Essay: admin mengisi skor 0 sampai skor maksimum soal.
- Nilai akhir = (total skor diperoleh / total skor maksimum) × 100.
- Selama ada essay yang belum dinilai, status = Menunggu penilaian dan nilai akhir ditandai sementara.

## 8. Kebutuhan fungsional ringkas

| ID | Kebutuhan | P |
|----|-----------|---|
| F1 | Siswa dan admin login dengan role terpisah | P0 |
| F2 | Siswa hanya melihat paket aktif | P0 |
| F3 | Mapel difilter berdasarkan paket + kelas | P0 |
| F4 | Mulai ujian membuat attempt dengan `ends_at` dihitung server | P0 |
| F5 | Jawaban tersimpan otomatis (debounce, retry saat offline) | P0 |
| F6 | Timer menghitung dari `ends_at`, bukan dari jam browser | P0 |
| F7 | Auto-submit saat waktu habis | P0 |
| F8 | PG dinilai otomatis saat submit | P0 |
| F9 | Admin menilai essay per soal | P0 |
| F10 | Admin memfilter hasil per paket, kelas, mapel, dan mencari nama/NIS | P0 |
| F11 | Satu attempt per siswa per mapel per paket | P0 |
| F12 | Import soal dari Excel | P1 |
| F13 | Export hasil | P1 |

## 9. Model data

| Tabel | Kolom utama |
|-------|-------------|
| `users` | id, name, nis (nullable), email (nullable), password, role (`admin`/`siswa`), kelas_id (nullable) |
| `kelas` | id, nama |
| `mata_pelajaran` | id, nama |
| `paket` | id, nama, tahun_ajaran, semester, is_active |
| `ujian` | id, paket_id, kelas_id, mata_pelajaran_id, durasi_menit, is_active |
| `soal` | id, ujian_id, tipe (`pg`/`essay`), pertanyaan, bobot, urutan, kunci (nullable, untuk PG), pembahasan (nullable) |
| `opsi_soal` | id, soal_id, label (A–E), teks, is_benar |
| `attempt` | id, user_id, ujian_id, started_at, ends_at, submitted_at, status, nilai_pg, nilai_essay, nilai_akhir |
| `jawaban` | id, attempt_id, soal_id, opsi_id (nullable), teks (nullable), is_ragu, skor (nullable), dinilai_oleh (nullable) |

Constraint penting:

- Unique `attempt (user_id, ujian_id)`.
- Unique `jawaban (attempt_id, soal_id)`.
- Unique `ujian (paket_id, kelas_id, mata_pelajaran_id)`.

## 10. Seeder

Minimal untuk demo dan pengujian:

- 1 admin dan beberapa siswa demo, dengan password yang jelas di README.
- 1 paket aktif, beberapa kelas, beberapa mata pelajaran.
- Tiap ujian: contoh 10 soal PG + 2 soal essay.
- Data contoh, bukan data siswa sungguhan.
- Seeder dibuat idempotent (aman dijalankan ulang).

## 11. Kebutuhan non-fungsional

- Responsif: nyaman di HP dan laptop (siswa kemungkinan memakai HP).
- Ringan: halaman soal tetap cepat di koneksi sekolah yang lambat.
- Integritas: jawaban hanya bisa diubah selama attempt berlangsung dan sebelum `ends_at`.
- Keamanan: kunci jawaban tidak pernah dikirim ke browser siswa. Akses admin dilindungi middleware role.
- Aksesibilitas: kontras sesuai WCAG AA, navigasi keyboard di halaman soal.

## 12. Usulan teknis

Mengikuti stack yang sudah dipakai:

- Laravel, Blade, Alpine.js, TailwindCSS, MySQL.
- Autosave lewat fetch dari Alpine ke endpoint Laravel.
- Role lewat kolom `role` dan middleware, tanpa package tambahan.
- Tampilan mengikuti `DESIGN.md`.

## 13. Kriteria penerimaan (P0)

1. Siswa demo bisa login, memilih paket, kelas, mapel, lalu mengerjakan soal PG dan essay sampai submit.
2. Refresh di tengah ujian tidak menghilangkan jawaban, dan sisa waktu tetap benar.
3. Waktu habis memicu auto-submit dengan jawaban yang sudah tersimpan.
4. Siswa tidak bisa membuka ujian yang sudah selesai.
5. Skor PG otomatis benar sesuai kunci.
6. Admin bisa memfilter hasil, membuka detail siswa, dan menilai essay. Nilai akhir ter-update.
7. Request siswa tidak pernah memuat kunci jawaban.

## 14. Open questions

1. **Arti "Paket"**: asumsi di dokumen ini adalah paket ujian (misal PAS Ganjil atau Paket A/B). Konfirmasi.
2. **Login siswa**: asumsi NIS + password. Atau cukup form isi nama + NIS tanpa akun?
3. **Kelas terkunci**: siswa boleh memilih kelas lain, atau hanya kelasnya sendiri?
4. **Nilai ke siswa**: ditampilkan setelah submit, setelah dinilai admin, atau tidak sama sekali?
5. **Durasi, jumlah soal, bobot** tiap mapel: ambil dari kisi-kisi. File kisi-kisi perlu dilihat langsung.
6. **Essay**: apakah perlu rubrik atau cukup skor angka?
