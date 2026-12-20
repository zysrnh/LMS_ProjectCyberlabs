<!DOCTYPE html>
<html lang="id">
<body style="margin:0;background:#f5f8fc;padding:28px 16px;font:16px/1.6 Arial,sans-serif;color:#334764">
    <div style="max-width:520px;margin:auto;background:#fff;border-radius:16px;padding:28px;border-top:5px solid #1860c3">
        <strong style="color:#1860c3">PKBM CSBI</strong>
        <h1 style="font-size:22px;color:#172e50">{{ $approved ? 'Pendaftaran disetujui' : 'Menunggu persetujuan admin' }}</h1>
        @if ($approved)
            <p>Admin CSBI sudah menyetujui pendaftaran. Gunakan kode ini dalam 15 menit untuk membuat PIN siswa.</p>
            <p style="font-size:22px;letter-spacing:2px;overflow-wrap:anywhere;color:#1860c3"><strong>{{ $code }}</strong></p>
            <p><a href="{{ route('student.activate') }}">Aktifkan akun siswa</a> dengan menyalin 12 angka di atas, lalu buat PIN 6 digit. Jika kode kedaluwarsa, pilih “Minta bantuan admin” di halaman aktivasi.</p>
            <p>Jaga kerahasiaan kode dan PIN. Admin tidak akan meminta keduanya.</p>
        @else
            <p>Formulir pendaftaran siswa sudah kami terima dan sedang menunggu pemeriksaan admin CSBI.</p>
            <p>Kami akan mengirim kode aktivasi ke alamat ini setelah admin menyetujui pendaftaran.</p>
        @endif
        <p style="font-size:13px;color:#62728b">Jika kamu tidak mendaftar atau mendampingi siswa yang mendaftar, abaikan email ini.</p>
    </div>
</body>
</html>
