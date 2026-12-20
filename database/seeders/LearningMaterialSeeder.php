<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\LearningMaterial;
use App\Models\MataPelajaran;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LearningMaterialSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Seeder materi contoh hanya tersedia di lingkungan local atau testing.');
        }

        $lessons = [
            'Kelas 1' => [
                ['Bahasa Indonesia', 'Mengenal Huruf Vokal', 'Huruf vokal terdiri dari a, i, u, e, dan o. Huruf vokal membantu kita membaca kata, seperti ibu dan apel.', 'Manakah huruf vokal?', 'a', 'b', 'm', 'a'],
                ['Matematika', 'Menghitung Benda', 'Kita dapat menghitung benda satu per satu. Jika ada dua apel lalu ditambah satu apel, jumlahnya tiga apel.', 'Dua apel ditambah satu apel berjumlah berapa?', '3', '2', '4', '3'],
                ['Pendidikan Pancasila', 'Hidup Rukun', 'Hidup rukun berarti saling menghormati dan membantu. Berbagi alat tulis dengan teman adalah salah satu contohnya.', 'Sikap hidup rukun adalah…', 'Berbagi dengan teman', 'Mengejek teman', 'Berebut mainan', 'Berbagi dengan teman'],
            ],
            'Kelas 2' => [
                ['Bahasa Indonesia', 'Menemukan Informasi dalam Cerita', 'Cerita memiliki tokoh, tempat, dan kejadian. Untuk menemukan tokoh, perhatikan siapa yang melakukan kegiatan dalam cerita.', 'Rina menyiram bunga di halaman. Siapa yang menyiram bunga?', 'Rina', 'Bunga', 'Halaman', 'Rina'],
                ['Matematika', 'Penjumlahan Puluhan', 'Jumlahkan satuan dengan satuan dan puluhan dengan puluhan. Contohnya 23 + 14 = 37.', 'Berapakah 23 + 14?', '37', '27', '47', '37'],
                ['Pendidikan Pancasila', 'Aturan di Sekolah', 'Aturan membantu kegiatan belajar berjalan tertib. Datang tepat waktu dan menjaga kebersihan kelas adalah contoh menaati aturan.', 'Contoh menaati aturan sekolah adalah…', 'Datang tepat waktu', 'Membuang sampah sembarangan', 'Mengganggu teman', 'Datang tepat waktu'],
            ],
            'Kelas 4' => [
                ['Bahasa Indonesia', 'Ide Pokok Paragraf', 'Ide pokok adalah gagasan utama yang dibahas dalam paragraf. Kalimat penjelas memberi rincian untuk mendukung gagasan tersebut.', 'Ide pokok adalah…', 'Gagasan utama paragraf', 'Nama penulis', 'Kata terakhir', 'Gagasan utama paragraf'],
                ['Matematika', 'Pecahan Senilai', 'Pecahan senilai memiliki nilai yang sama. Kalikan pembilang dan penyebut dengan bilangan yang sama selain nol. Contohnya 1/2 = 2/4.', 'Pecahan yang senilai dengan 1/2 adalah…', '2/4', '1/4', '3/4', '2/4'],
                ['Pendidikan Pancasila', 'Musyawarah', 'Musyawarah dilakukan untuk membahas masalah bersama dan mencapai kesepakatan. Setiap peserta perlu menghargai pendapat orang lain.', 'Tujuan musyawarah adalah…', 'Mencapai kesepakatan', 'Menang sendiri', 'Menolak semua pendapat', 'Mencapai kesepakatan'],
            ],
            'Kelas 6' => [
                ['Bahasa Indonesia', 'Ringkasan Teks', 'Ringkasan menyajikan gagasan penting dari teks secara singkat. Baca teks, temukan ide pokok setiap paragraf, lalu susun dengan kalimat sendiri.', 'Langkah awal membuat ringkasan adalah…', 'Membaca teks', 'Menyalin semua kata', 'Menghapus judul', 'Membaca teks'],
                ['Matematika', 'Volume Balok', 'Volume balok adalah panjang dikali lebar dikali tinggi. Balok berukuran 4 cm, 3 cm, dan 2 cm memiliki volume 24 cm³.', 'Volume balok 4 × 3 × 2 cm adalah…', '24 cm³', '18 cm³', '12 cm³', '24 cm³'],
                ['Pendidikan Pancasila', 'Hak dan Kewajiban', 'Hak adalah sesuatu yang patut diterima, sedangkan kewajiban adalah sesuatu yang harus dilaksanakan. Siswa berhak belajar dan berkewajiban menaati aturan sekolah.', 'Contoh kewajiban siswa adalah…', 'Menaati aturan sekolah', 'Menerima pelajaran', 'Mendapat perlindungan', 'Menaati aturan sekolah'],
            ],
            'Kelas 7' => [
                ['Bahasa Indonesia', 'Teks Deskripsi', 'Teks deskripsi menggambarkan objek secara terperinci agar pembaca seolah melihat atau merasakannya. Gunakan rincian yang berkaitan dengan pancaindra.', 'Ciri teks deskripsi adalah…', 'Menggambarkan objek secara terperinci', 'Berisi langkah kerja saja', 'Berisi rumus', 'Menggambarkan objek secara terperinci'],
                ['Matematika', 'Operasi Bilangan Bulat', 'Pada penjumlahan bilangan bulat berbeda tanda, kurangkan nilai mutlaknya dan gunakan tanda bilangan dengan nilai mutlak lebih besar. Contoh: −5 + 8 = 3.', 'Hasil −5 + 8 adalah…', '3', '−3', '13', '3'],
                ['Pendidikan Pancasila', 'Perumusan Pancasila', 'Perumusan Pancasila berlangsung melalui beberapa tahap. Pada 1 Juni 1945, Soekarno menyampaikan gagasan dasar negara dalam sidang BPUPKI.', 'Gagasan dasar negara disampaikan Soekarno pada…', '1 Juni 1945', '17 Agustus 1945', '20 Mei 1908', '1 Juni 1945'],
            ],
            'Kelas 8' => [
                ['Bahasa Indonesia', 'Teks Eksposisi', 'Teks eksposisi menyampaikan gagasan dengan dukungan alasan dan fakta. Strukturnya dapat meliputi tesis, rangkaian argumen, dan penegasan ulang.', 'Bagian yang memuat pendapat awal disebut…', 'Tesis', 'Orientasi', 'Resolusi', 'Tesis'],
                ['Matematika', 'Persamaan Linear', 'Persamaan linear satu variabel dapat diselesaikan dengan melakukan operasi yang sama pada kedua ruas. Contoh: x + 4 = 9, sehingga x = 5.', 'Jika x + 4 = 9, nilai x adalah…', '5', '13', '4', '5'],
                ['Pendidikan Pancasila', 'Norma dalam Masyarakat', 'Norma merupakan aturan yang menjadi pedoman perilaku. Norma hukum memiliki sanksi yang ditetapkan oleh lembaga berwenang.', 'Norma yang memiliki sanksi resmi dari negara adalah…', 'Norma hukum', 'Norma kesopanan', 'Norma kesusilaan', 'Norma hukum'],
            ],
            'Kelas 9' => [
                ['Bahasa Indonesia', 'Teks Persuasi', 'Teks persuasi bertujuan mengajak pembaca melakukan atau meyakini sesuatu. Ajakan diperkuat dengan alasan yang relevan dan dapat didukung fakta.', 'Kata yang sering menandai ajakan adalah…', 'Mari', 'Kemarin', 'Walaupun', 'Mari'],
                ['Matematika', 'Kesebangunan', 'Dua bangun sebangun memiliki sudut bersesuaian sama besar dan sisi bersesuaian sebanding. Jika skala 2, panjang sisi 3 cm menjadi 6 cm.', 'Sisi 3 cm diperbesar dengan skala 2 menjadi…', '6 cm', '5 cm', '9 cm', '6 cm'],
                ['Pendidikan Pancasila', 'Pembukaan UUD 1945', 'Pembukaan UUD 1945 terdiri dari empat alinea. Alinea keempat memuat tujuan negara dan rumusan dasar negara Pancasila.', 'Rumusan dasar negara terdapat pada alinea…', 'Keempat', 'Pertama', 'Kedua', 'Keempat'],
            ],
            'Kelas 10' => [
                ['Bahasa Indonesia', 'Laporan Hasil Observasi', 'Laporan hasil observasi menyajikan informasi berdasarkan pengamatan secara objektif. Pernyataan umum memperkenalkan objek sebelum uraian bagian-bagiannya.', 'Laporan observasi sebaiknya bersifat…', 'Objektif', 'Imajiner', 'Pribadi', 'Objektif'],
                ['Matematika', 'Fungsi Kuadrat', 'Fungsi kuadrat berbentuk f(x) = ax² + bx + c dengan a tidak sama dengan nol. Jika f(x) = x² + 2, maka f(3) = 11.', 'Jika f(x) = x² + 2, nilai f(3) adalah…', '11', '8', '5', '11'],
                ['Pendidikan Pancasila', 'Pancasila sebagai Dasar Negara', 'Pancasila menjadi dasar penyelenggaraan negara Indonesia. Nilai setiap sila menjadi landasan dalam pembentukan peraturan dan kehidupan bernegara.', 'Dasar negara Indonesia adalah…', 'Pancasila', 'Peraturan sekolah', 'Semboyan negara', 'Pancasila'],
            ],
            'Kelas 12' => [
                ['Bahasa Indonesia', 'Menilai Argumen', 'Argumen yang kuat menghubungkan klaim dengan bukti yang relevan dan dapat dipercaya. Periksa sumber serta hubungan bukti dengan kesimpulan.', 'Bukti yang baik untuk mendukung argumen adalah…', 'Data yang relevan dan tepercaya', 'Rumor tanpa sumber', 'Pendapat tanpa alasan', 'Data yang relevan dan tepercaya'],
                ['Matematika', 'Peluang Sederhana', 'Peluang suatu kejadian adalah banyak hasil yang mendukung dibagi banyak seluruh hasil yang sama mungkin. Peluang muncul angka genap pada dadu adalah 3/6 = 1/2.', 'Peluang angka genap pada dadu adil adalah…', '1/2', '1/6', '2/3', '1/2'],
                ['Pendidikan Pancasila', 'Hak dan Tanggung Jawab Warga Negara', 'Hak warga negara dijamin konstitusi. Pelaksanaan hak perlu disertai tanggung jawab menghormati hak orang lain dan menaati hukum.', 'Saat menggunakan hak, warga negara perlu…', 'Menghormati hak orang lain', 'Mengabaikan hukum', 'Membatasi semua kebebasan', 'Menghormati hak orang lain'],
            ],
        ];

        DB::transaction(function () use ($lessons): void {
            $subjects = MataPelajaran::pluck('id', 'nama');
            $classes = Kelas::whereHas('paket', fn ($query) => $query->where('is_active', true))->get();

            foreach ($classes as $class) {
                foreach ($lessons[$class->nama] ?? [] as [$subject, $title, $body, $question, $a, $b, $c, $answer]) {
                    if (! isset($subjects[$subject])) {
                        continue;
                    }

                    $material = LearningMaterial::firstOrCreate([
                        'kelas_id' => $class->id,
                        'mata_pelajaran_id' => $subjects[$subject],
                        'title' => $title,
                    ], [
                        'chapter' => 'Bab 1',
                        'body' => $body,
                        'files' => [],
                        'published_at' => now(),
                        'quiz_access' => 'after_read',
                    ]);

                    if ($material->wasRecentlyCreated) {
                        $parts = array_map(fn ($text) => ['text' => $text, 'image' => ''], [$question, $a, $b, $c, '']);
                        $material->quiz = [['type' => 'PG', 'parts' => $parts, 'key' => 'ABC'[array_search($answer, [$a, $b, $c], true)]]];
                        $material->save();
                    }
                }
            }
        });
    }
}
