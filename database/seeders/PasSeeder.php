<?php

namespace Database\Seeders;

use App\Models\Attempt;
use App\Models\Jawaban;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\OpsiSoal;
use App\Models\Paket;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PasSeeder extends Seeder
{
    public function run(): void
    {
        $jsonPath = database_path('seeders/data/pas_soal.json');
        if (! file_exists($jsonPath)) {
            $this->command?->warn('File pas_soal.json tidak ditemukan.');

            return;
        }

        $items = json_decode(file_get_contents($jsonPath), true) ?? [];

        DB::transaction(function () use ($items) {
            // 1. Admin, Guru & Demo Siswa
            $admin = User::updateOrCreate(
                ['email' => 'admin@lms.test'],
                [
                    'name' => 'Admin',
                    'password' => Hash::make('password'),
                    'role' => 'admin',
                ]
            );

            User::updateOrCreate(
                ['email' => 'guru@lms.test'],
                [
                    'name' => 'Guru Penilai',
                    'password' => Hash::make('password'),
                    'role' => 'guru',
                ]
            );

            // 2. Paket, Kelas, Mapel, Ujian, Soal
            foreach ($items as $item) {
                $paket = Paket::updateOrCreate(
                    ['nama' => $item['paket']],
                    [
                        'tahun_ajaran' => '2026',
                        'semester' => '1',
                        'is_active' => true,
                    ]
                );

                $kelas = Kelas::firstOrCreate(
                    ['nama' => $item['kelas'], 'paket_id' => $paket->id]
                );

                $mapel = MataPelajaran::firstOrCreate(
                    ['nama' => $item['mapel']]
                );

                $ujian = Ujian::updateOrCreate(
                    [
                        'paket_id' => $paket->id,
                        'kelas_id' => $kelas->id,
                        'mata_pelajaran_id' => $mapel->id,
                    ],
                    [
                        'durasi_menit' => 60,
                        'is_active' => true,
                    ]
                );

                $urutan = 1;

                foreach ($item['pg'] ?? [] as $pg) {
                    $kunci = $pg['kunci'] ?? ($pg['opsi'][0]['label'] ?? 'A');

                    $soal = Soal::updateOrCreate(
                        [
                            'ujian_id' => $ujian->id,
                            'urutan' => $urutan,
                        ],
                        [
                            'tipe' => 'pg',
                            'pertanyaan' => $pg['pertanyaan'],
                            'bobot' => 1,
                            'kunci' => $kunci,
                        ]
                    );

                    foreach ($pg['opsi'] ?? [] as $opsi) {
                        OpsiSoal::updateOrCreate(
                            [
                                'soal_id' => $soal->id,
                                'label' => $opsi['label'],
                            ],
                            [
                                'teks' => $opsi['teks'],
                                'is_benar' => $opsi['label'] === $kunci,
                            ]
                        );
                    }

                    $urutan++;
                }

                foreach ($item['essay'] ?? [] as $essay) {
                    Soal::updateOrCreate(
                        [
                            'ujian_id' => $ujian->id,
                            'urutan' => $urutan,
                        ],
                        [
                            'tipe' => 'essay',
                            'pertanyaan' => $essay['pertanyaan'],
                            'bobot' => 5,
                            'kunci' => null,
                        ]
                    );

                    $urutan++;
                }

                foreach ($item['video'] ?? [] as $video) {
                    Soal::updateOrCreate(
                        [
                            'ujian_id' => $ujian->id,
                            'urutan' => $urutan,
                        ],
                        [
                            'tipe' => 'video',
                            'pertanyaan' => $video['pertanyaan'],
                            'bobot' => 5,
                            'kunci' => null,
                        ]
                    );

                    $urutan++;
                }

                // Hapus soal sisa jika urutan sebelumnya lebih panjang
                Soal::where('ujian_id', $ujian->id)
                    ->where('urutan', '>=', $urutan)
                    ->delete();
            }

            // 3. Demo Siswa
            $kelas10 = Kelas::where('nama', 'Kelas 10')->first();
            $kelas7 = Kelas::where('nama', 'Kelas 7')->first();
            $kelas4 = Kelas::where('nama', 'Kelas 4')->first();

            $siswa1 = User::updateOrCreate(
                ['nis' => '2026001'],
                [
                    'name' => 'Budi Santoso',
                    'email' => '2026001@siswa.lms.test',
                    'password' => Hash::make('password'),
                    'role' => 'siswa',
                    'kelas_id' => $kelas10?->id,
                ]
            );

            $siswa2 = User::updateOrCreate(
                ['nis' => '2026002'],
                [
                    'name' => 'Siti Aminah',
                    'email' => '2026002@siswa.lms.test',
                    'password' => Hash::make('password'),
                    'role' => 'siswa',
                    'kelas_id' => $kelas7?->id,
                ]
            );

            $siswa3 = User::updateOrCreate(
                ['nis' => '2026003'],
                [
                    'name' => 'Andi Pratama',
                    'email' => '2026003@siswa.lms.test',
                    'password' => Hash::make('password'),
                    'role' => 'siswa',
                    'kelas_id' => $kelas4?->id,
                ]
            );

            // 4. Contoh Attempt untuk verifikasi halaman Admin
            $this->seedSampleAttempt($siswa1, $kelas10, 'menunggu_penilaian', $admin);
            $this->seedSampleAttempt($siswa2, $kelas7, 'selesai', $admin);
            $this->seedSampleAttempt($siswa3, $kelas4, 'berlangsung', $admin);
        });
    }

    private function seedSampleAttempt(User $siswa, ?Kelas $kelas, string $status, User $admin): void
    {
        if (! $kelas) {
            return;
        }

        $ujian = Ujian::with('soal.opsi')
            ->where('kelas_id', $kelas->id)
            ->whereHas('soal')
            ->first();

        if (! $ujian) {
            return;
        }

        $attempt = Attempt::firstOrCreate(
            [
                'user_id' => $siswa->id,
                'ujian_id' => $ujian->id,
            ],
            [
                'started_at' => now()->subMinutes(40),
                'ends_at' => now()->addMinutes(20),
                'submitted_at' => $status === 'berlangsung' ? null : now()->subMinutes(5),
                'status' => $status,
            ]
        );

        if ($attempt->jawaban()->exists()) {
            return;
        }

        $nilaiPg = 0.0;
        $nilaiEssay = 0.0;

        foreach ($ujian->soal as $idx => $soal) {
            if ($soal->tipe === 'pg') {
                $opsi = $idx % 4 === 0
                    ? $soal->opsi->firstWhere('is_benar', false) ?? $soal->opsi->first()
                    : $soal->opsi->firstWhere('is_benar', true) ?? $soal->opsi->first();

                if ($opsi && $opsi->is_benar) {
                    $nilaiPg += (float) $soal->bobot;
                }

                Jawaban::create([
                    'attempt_id' => $attempt->id,
                    'soal_id' => $soal->id,
                    'opsi_id' => $opsi?->id,
                    'is_ragu' => false,
                ]);
            } else {
                $skor = $status === 'selesai' ? (float) $soal->bobot - 1 : null;
                if ($skor !== null) {
                    $nilaiEssay += $skor;
                }

                Jawaban::create([
                    'attempt_id' => $attempt->id,
                    'soal_id' => $soal->id,
                    'teks' => 'Contoh jawaban siswa untuk soal uraian nomor '.$soal->urutan.'.',
                    'is_ragu' => false,
                    'skor' => $skor,
                    'dinilai_oleh' => $skor !== null ? $admin->id : null,
                ]);
            }
        }

        if ($status !== 'berlangsung') {
            $totalBobot = (float) $ujian->soal->sum('bobot');
            $nilaiAkhir = $totalBobot > 0 ? round((($nilaiPg + $nilaiEssay) / $totalBobot) * 100, 2) : 0;

            $attempt->update([
                'nilai_pg' => $nilaiPg,
                'nilai_essay' => $status === 'selesai' ? $nilaiEssay : null,
                'nilai_akhir' => $nilaiAkhir,
            ]);
        }
    }
}
