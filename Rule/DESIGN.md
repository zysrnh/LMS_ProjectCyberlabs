# DESIGN.md — LMS Sekolah (Modul Ujian)

Tema: **Minimalist**. Palet diambil dari logo sekolah: navy, biru indigo, oranye, di atas putih.

> Aturan keras untuk AI coding tool: baca file ini sebelum menulis UI apa pun. Jangan menambah warna, font, ikon dekoratif, gradient, atau elemen di luar yang tertulis di sini. Kalau ada yang tidak tercakup, pilih opsi paling sederhana, bukan yang paling ramai.

---

## 1. Prinsip

1. **Putih dan lega.** Ruang kosong adalah desainnya.
2. **Satu fokus per layar.** Satu aksi utama, sisanya tenang.
3. **Teks seperlunya.** Tanpa label dekoratif, badge, tag, atau slogan. Judul pendek, aksi jelas.
4. **Warna punya tugas.** Navy untuk struktur, indigo untuk status aktif, oranye hanya aksen kecil.
5. **Datar.** Tanpa gradient, tanpa glass, tanpa bayangan tebal. Pemisah pakai garis tipis.
6. **Ikon hanya yang fungsional** (navigasi, tutup, panah, centang). Tidak ada ikon hiasan.

## 2. Warna

| Token | Hex | Pakai untuk |
|-------|-----|-------------|
| `navy-900` | `#1B2559` | Teks judul, tombol utama, header gelap |
| `navy-800` | `#243070` | Hover tombol utama |
| `indigo-600` | `#3B3FA0` | Fokus, item terpilih, link, progress |
| `indigo-50` | `#EEEFFA` | Latar item terpilih |
| `orange-500` | `#F26B1D` | Aksen: langkah aktif, tanda ragu-ragu, timer menipis |
| `orange-50` | `#FEF1E8` | Latar peringatan ringan |
| `white` | `#FFFFFF` | Latar halaman dan kartu |
| `gray-50` | `#F7F8FB` | Latar bagian sekunder, header tabel |
| `gray-200` | `#E4E7EF` | Garis, border |
| `gray-500` | `#6B7390` | Teks sekunder |
| `gray-900` | `#141A33` | Teks isi |
| `success` | `#2E9E6B` | Status selesai, jawaban benar |
| `danger` | `#D64545` | Error, hapus |

Aturan:

- Oranye maksimal sekitar 5% area layar. Tidak boleh jadi warna tombol utama.
- Satu tombol utama (navy) per layar.
- Teks isi minimal kontras AA di atas putih.
- Tidak ada warna lain di luar tabel ini.

## 3. Tipografi

- Font: **Inter** (fallback: `system-ui, sans-serif`). Satu keluarga saja.
- Angka di timer dan tabel: `font-variant-numeric: tabular-nums`.

| Peran | Ukuran / berat | Warna |
|-------|----------------|-------|
| Judul halaman | 24px / 600 | `navy-900` |
| Judul bagian | 18px / 600 | `navy-900` |
| Teks isi | 15px / 400, line-height 1.6 | `gray-900` |
| Teks soal | 17px / 400, line-height 1.7 | `gray-900` |
| Teks sekunder | 13px / 400 | `gray-500` |
| Tombol | 14px / 500 | sesuai varian |

Judul pakai sentence case, bukan huruf kapital semua. Tidak ada letter-spacing lebar.

## 4. Spasi, radius, bayangan

- Skala spasi: 4, 8, 12, 16, 24, 32, 48, 64 px.
- Padding halaman: 16px di HP, 32px di desktop. Lebar konten maks **720px** (halaman siswa), **1120px** (admin).
- Radius: 8px (input, tombol, opsi), 12px (kartu). Tidak ada radius lain, tidak ada pill penuh kecuali status chip.
- Border: 1px `gray-200`.
- Bayangan: hampir tidak ada. Maksimal `0 1px 2px rgba(20,26,51,.06)` untuk elemen melayang (dropdown, modal).

## 5. Komponen

### Tombol

| Varian | Gaya |
|--------|------|
| Primary | bg `navy-900`, teks putih, hover `navy-800`, tinggi 44px, radius 8 |
| Secondary | bg putih, border `gray-200`, teks `navy-900`, hover bg `gray-50` |
| Ghost | tanpa border, teks `indigo-600`, hover bg `indigo-50` |
| Danger | bg `danger`, teks putih (hanya untuk aksi destruktif) |

Disabled: opacity 40%, tanpa hover. Fokus: ring 2px `indigo-600` offset 2px.

### Input dan textarea

- Tinggi 44px, border `gray-200`, radius 8, bg putih.
- Fokus: border `indigo-600` + ring 2px `indigo-600` 20%.
- Error: border `danger`, pesan 13px `danger` di bawah input.
- Label di atas input, 13px / 500, `gray-900`.

### Kartu pilihan (Paket, Kelas, Mapel)

- Bg putih, border `gray-200`, radius 12, padding 16–20px.
- Hover: border `indigo-600`. Terpilih: border `indigo-600`, bg `indigo-50`.
- Isi: judul (16px / 500) dan satu baris teks sekunder. Tanpa ikon, tanpa gambar.
- Kartu mapel menampilkan status di kanan sebagai teks kecil dengan titik warna: Belum (`gray-500`), Berlangsung (`orange-500`), Selesai (`success`). Kartu Selesai tidak bisa diklik, opacity 60%.

### Stepper langkah (Paket → Kelas → Mapel)

- Teks sederhana dengan pemisah garis tipis. Tanpa lingkaran bernomor besar.
- Langkah aktif: teks `navy-900` + garis bawah 2px `orange-500`. Selesai: `gray-500`. Belum: `gray-200`.

### Opsi PG

- Baris penuh, tinggi min 52px, border `gray-200`, radius 8, padding 12–16px.
- Kiri: huruf opsi (A–E) di lingkaran 28px, border `gray-200`, teks `gray-500`.
- Terpilih: border `indigo-600`, bg `indigo-50`, lingkaran huruf menjadi bg `indigo-600` teks putih.
- Jarak antar opsi 8px. Seluruh baris bisa diklik/ditap.

### Essay

- Textarea lebar penuh, min-height 200px, mengikuti gaya input.
- Penghitung karakter kecil di kanan bawah (opsional), 13px `gray-500`.

### Navigator soal

- Grid nomor, kotak 36px, radius 8, border `gray-200`.
- Sudah dijawab: bg `indigo-600`, teks putih. Soal aktif: border 2px `navy-900`. Ragu-ragu: titik kecil `orange-500` di pojok kanan atas. Belum dijawab: putih.
- Di desktop berada di panel samping (lebar 240px). Di HP berada di bottom sheet yang dibuka lewat tombol "Daftar soal".

### Timer

- Kanan atas header ujian, teks `mm:ss` 16px / 600, `navy-900`, tabular-nums.
- Sisa waktu 5 menit atau kurang: teks `orange-500`. Tidak berkedip, tidak ada animasi.

### Tabel (admin)

- Header: bg `gray-50`, teks 13px / 500 `gray-500`. Baris: tinggi 52px, garis bawah `gray-200`, hover bg `gray-50`.
- Tanpa zebra, tanpa border vertikal.
- Kolom angka rata kanan. Nilai memakai tabular-nums.
- Status: titik 8px + teks (Berlangsung `orange-500`, Menunggu penilaian `gray-500`, Selesai `success`).

### Modal konfirmasi

- Overlay `navy-900` 40%. Kartu putih, radius 12, lebar maks 400px.
- Judul, satu kalimat isi, dua tombol (Secondary di kiri, Primary di kanan).

### Toast

- Kecil, kanan bawah, bg `navy-900` teks putih, hilang otomatis 3 detik. Dipakai untuk "Tersimpan" dan error jaringan.

## 6. Halaman

### Login

- Kartu putih di tengah, lebar maks 380px, di atas latar putih (tanpa ilustrasi).
- Logo sekolah di atas, judul "Masuk", dua input (NIS / email, password), satu tombol Primary lebar penuh.

### Pilih paket / kelas / mapel (siswa)

- Header: logo kecil di kiri, nama siswa di kanan.
- Satu judul ("Pilih paket", "Pilih kelas", "Pilih mata pelajaran"), stepper di atasnya, daftar kartu pilihan satu kolom (di desktop boleh dua kolom).
- Tombol "Kembali" (Ghost) di kiri bawah. Lanjut terjadi otomatis saat kartu dipilih, tanpa tombol tambahan.

### Kerjakan ujian

- Header tetap (sticky) tinggi 56px: nama mapel di kiri, timer di kanan. Tanpa menu lain selama ujian.
- Isi: nomor soal ("Soal 3 dari 12", teks sekunder), teks soal, opsi PG atau textarea essay.
- Bawah: Secondary "Sebelumnya", Primary "Selanjutnya". Soal terakhir: Primary menjadi "Selesai".
- Ragu-ragu: toggle teks kecil di atas tombol navigasi.
- Indikator simpan: teks 13px `gray-500` ("Tersimpan" / "Menyimpan…") di header. Tidak memakai ikon.
- Mode HP: satu kolom, tombol navigasi menempel di bawah layar.

### Selesai

- Teks tengah: judul "Jawaban terkirim", satu kalimat, tombol Primary "Kembali ke daftar mapel".

### Admin: hasil ujian

- Sidebar kiri sempit (200px, putih, garis kanan `gray-200`) dengan item teks: Hasil ujian. Item aktif: teks `indigo-600`, bg `indigo-50`.
- Atas: judul, filter (Paket, Kelas, Mapel) dan kolom cari dalam satu baris.
- Bawah: tabel hasil, paginasi sederhana.

### Admin: detail siswa

- Ringkasan di atas (nama, kelas, mapel, nilai PG, nilai essay, nilai akhir) dalam satu baris teks, tanpa kartu angka besar.
- Daftar soal vertikal. PG: tampilkan jawaban siswa dan kunci, benar atau salah lewat warna teks. Essay: jawaban siswa, input skor (angka), tombol Simpan.

## 7. Gerak

- Transisi 150ms ease-out untuk hover, fokus, dan pergantian status.
- Tanpa animasi masuk halaman, tanpa parallax, tanpa efek pantul.
- Hormati `prefers-reduced-motion`.

## 8. Responsif

| Breakpoint | Perilaku |
|------------|----------|
| < 640px | Satu kolom, navigator soal jadi bottom sheet, tabel admin bisa digulir horizontal |
| 640–1024px | Satu kolom, padding lebih besar |
| ≥ 1024px | Ujian: soal + panel navigator di samping. Admin: sidebar + konten |

Target tap minimal 44×44px.

## 9. Copy (teks antarmuka)

- Bahasa Indonesia, singkat, tanpa tanda seru berlebihan.
- Tombol berupa kata kerja pendek: Masuk, Mulai, Selanjutnya, Sebelumnya, Selesai, Simpan.
- Tidak ada teks pemanis, subjudul promosi, atau label dekoratif.

## 10. Larangan

- Gradient, glassmorphism, blur, bayangan tebal.
- Ikon hiasan, ilustrasi, emoji di UI.
- Badge, tag, atau eyebrow text dekoratif di atas judul.
- Lebih dari satu tombol Primary per layar.
- Oranye sebagai warna tombol atau latar besar.
- Font atau warna di luar yang tercantum.
- Menampilkan kunci jawaban di halaman siswa.

## 11. Token (Tailwind)

```js
// tailwind.config.js
module.exports = {
  theme: {
    extend: {
      colors: {
        navy:   { 800: '#243070', 900: '#1B2559' },
        indigo: { 50: '#EEEFFA', 600: '#3B3FA0' },
        orange: { 50: '#FEF1E8', 500: '#F26B1D' },
        gray:   { 50: '#F7F8FB', 200: '#E4E7EF', 500: '#6B7390', 900: '#141A33' },
        success: '#2E9E6B',
        danger:  '#D64545',
      },
      fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
      borderRadius: { DEFAULT: '8px', lg: '12px' },
      maxWidth: { exam: '720px', admin: '1120px' },
    },
  },
}
```

```css
:root {
  --navy-900: #1B2559;
  --navy-800: #243070;
  --indigo-600: #3B3FA0;
  --indigo-50: #EEEFFA;
  --orange-500: #F26B1D;
  --orange-50: #FEF1E8;
  --gray-50: #F7F8FB;
  --gray-200: #E4E7EF;
  --gray-500: #6B7390;
  --gray-900: #141A33;
  --success: #2E9E6B;
  --danger: #D64545;
}
```

## 12. Checklist sebelum merge

- [ ] Hanya warna dari tabel bagian 2
- [ ] Satu tombol Primary per layar
- [ ] Tidak ada ikon atau label dekoratif
- [ ] Opsi PG dan navigator sesuai spesifikasi
- [ ] Halaman ujian nyaman di layar 360px
- [ ] Fokus keyboard terlihat di semua elemen interaktif
