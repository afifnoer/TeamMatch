<?php

namespace Database\Seeders;

use App\Enums\DayOfWeek;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Models\Competition;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Interest;
use App\Models\Message;
use App\Models\Skill;
use App\Models\Team;
use App\Models\TeamAvailability;
use App\Models\TeamMember;
use App\Models\TeamRequirement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DemoCompetitionTeamSeeder extends Seeder
{
    public function run(): void
    {
        if (! Competition::query()->exists()) {
            $this->call(CompetitionSeeder::class);
        }

        $usersByEmail = User::query()->get()->keyBy('email');
        $competitionsByName = Competition::query()->get()->keyBy('name');
        $skillsByName = Skill::query()->pluck('id', 'name');
        $interestsByName = Interest::query()->pluck('id', 'name');
        $baseTime = CarbonImmutable::now('UTC')->startOfDay()->subDays(5);

        $user = static fn (string $email): User => $usersByEmail->get($email)
            ?? throw new \RuntimeException("Demo user tidak ditemukan: {$email}");
        $comp = static fn (string $name): Competition => $competitionsByName->get($name)
            ?? throw new \RuntimeException("Kompetisi tidak ditemukan: {$name}");

        // 9 Tim lintas 8 kompetisi: 6 OPEN, 1 FULL, 1 CLOSED, 1 COMPLETED
        // Seluruh penugasan anggota aktif mematuhi BR-01 (1 mahasiswa maks 1 tim aktif per lomba),
        // BR-02 (ketua aktif), BR-09 (FULL saat active == max), dan BR-17 (tim dengan advisor >= min_members).
        $teamsData = [
            [
                'competition' => $comp('GEMASTIK 2026 — Pengembangan Perangkat Lunak'),
                'leader' => $user('mahasiswa1@teammatch.ac.id'),
                'advisor' => $user('dosen1@teammatch.ac.id'),
                'name' => 'Tim Garuda AI',
                'description' => 'Membangun aplikasi rekomendasi adaptif berbasis Laravel & Machine Learning untuk membantu mahasiswa menyusun tim riset GEMASTIK 2026.',
                'min_members' => 3,
                'max_members' => 4,
                'status' => TeamStatus::OPEN,
                'interests' => ['Artificial Intelligence', 'Software Engineering', 'Web Development'],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::WEDNESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Frontend Developer',
                        'description' => 'Membangun antarmuka dashboard interaktif menggunakan React, TypeScript, dan Tailwind CSS.',
                        'quota' => 1,
                        'skills' => ['React', 'Tailwind CSS', 'TypeScript'],
                    ],
                    [
                        'role_name' => 'ML Engineer',
                        'description' => 'Merancang model analitik rekomendasi dan integrasi API Python.',
                        'quota' => 1,
                        'skills' => ['Python', 'Machine Learning', 'NLP'],
                    ],
                    [
                        'role_name' => 'Backend & DevOps Engineer',
                        'description' => 'Mengelola arsitektur layanan API, PostgreSQL, serta deployment Docker.',
                        'quota' => 1,
                        'skills' => ['Docker', 'PostgreSQL', 'REST API'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa6@teammatch.ac.id'), 'role_name' => 'Backend & DevOps Engineer'],
                    ['user' => $user('mahasiswa7@teammatch.ac.id'), 'role_name' => 'ML Engineer'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa1@teammatch.ac.id', 'text' => 'Selamat datang di ruang diskusi Tim Garuda AI! Target minggu ini finalisasi arsitektur sistem dan proposal tahap awal.'],
                    ['sender' => 'mahasiswa7@teammatch.ac.id', 'text' => 'Siap Kak Nadia, pipeline fitur rekomendasi NLP dan evaluasi dataset sudah mulai saya uji coba di notebook.'],
                    ['sender' => 'mahasiswa6@teammatch.ac.id', 'text' => 'Docker compose untuk backend Laravel + service Python sudah saya siapkan agar semua anggota bisa jalan lokal dengan cepat.'],
                    ['sender' => 'dosen1@teammatch.ac.id', 'text' => 'Progres sangat baik. Pastikan metrik evaluasi model dan arsitektur datanya terdokumentasi rapi untuk review hari Rabu.'],
                ],
            ],
            [
                'competition' => $comp('GEMASTIK 2026 — Pengembangan Perangkat Lunak'),
                'leader' => $user('mahasiswa13@teammatch.ac.id'),
                'advisor' => null,
                'name' => 'Tim Siber Nusantara',
                'description' => 'Platform audit keamanan aplikasi web otomatis untuk membantu pengembang UMKM mendeteksi celah OWASP sejak dini.',
                'min_members' => 2,
                'max_members' => 4,
                'status' => TeamStatus::OPEN,
                'interests' => ['Web Development', 'Software Engineering', 'UI/UX Design'],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Backend Developer',
                        'description' => 'Mengembangkan mesin pemindai API dan penyimpanan laporan kerentanan.',
                        'quota' => 1,
                        'skills' => ['Laravel', 'PHP', 'PostgreSQL'],
                    ],
                    [
                        'role_name' => 'UI/UX Designer',
                        'description' => 'Merancang dashboard pelaporan keamanan yang mudah dipahami pengguna non-teknis.',
                        'quota' => 1,
                        'skills' => ['Figma', 'UI/UX Research'],
                    ],
                    [
                        'role_name' => 'Mobile Developer',
                        'description' => 'Membangun aplikasi pendamping notifikasi peringatan insiden real-time.',
                        'quota' => 1,
                        'skills' => ['Flutter', 'REST API'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa15@teammatch.ac.id'), 'role_name' => 'Backend Developer'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa13@teammatch.ac.id', 'text' => 'Halo Arif! Terima kasih sudah bergabung di Tim Siber Nusantara. Kita sudah memenuhi batas minimal untuk mengajukan dosen pembimbing.'],
                    ['sender' => 'mahasiswa15@teammatch.ac.id', 'text' => 'Siap Chandra, struktur database dan endpoint scanner dasar sedang saya susun. Semoga Bu Siti segera menyetujui bimbingan kita.'],
                ],
            ],
            [
                'competition' => $comp('PKM-KC 2026 — Program Kreativitas Mahasiswa Karsa Cipta'),
                'leader' => $user('mahasiswa2@teammatch.ac.id'),
                'advisor' => null,
                'name' => 'Tim Karsa Nusantara',
                'description' => 'Pengembangan purwarupa sistem monitoring cerdas inventaris dan arus kas untuk mendukung digitalisasi UMKM lokal.',
                'min_members' => 3,
                'max_members' => 5,
                'status' => TeamStatus::OPEN,
                'interests' => ['Web Development', 'UI/UX Design', 'Business & Startup', 'Mobile Development'],
                'availabilities' => [
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '10:00:00', 'end_time' => '12:30:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Business Strategist',
                        'description' => 'Menyusun analisis kebutuhan mitra UMKM, RAB PKM, dan rencana keberlanjutan.',
                        'quota' => 1,
                        'skills' => ['Business Analysis', 'Scientific Writing'],
                    ],
                    [
                        'role_name' => 'Backend Developer',
                        'description' => 'Mengelola API, database PostgreSQL, dan autentikasi multi-toko.',
                        'quota' => 1,
                        'skills' => ['Laravel', 'PostgreSQL', 'REST API'],
                    ],
                    [
                        'role_name' => 'UI/UX Designer',
                        'description' => 'Merancang wireframe dan prototipe aplikasi kasir yang ramah pengguna di Figma.',
                        'quota' => 1,
                        'skills' => ['Figma', 'UI/UX Research'],
                    ],
                    [
                        'role_name' => 'Mobile Developer',
                        'description' => 'Membangun aplikasi mobile pencatatan transaksi offline-first menggunakan Flutter.',
                        'quota' => 1,
                        'skills' => ['Flutter', 'REST API'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa11@teammatch.ac.id'), 'role_name' => 'Business Strategist'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa2@teammatch.ac.id', 'text' => 'Selamat datang di Tim Karsa Nusantara, Intan! Kita butuh 1 anggota lagi agar bisa langsung mengajukan dosen pembimbing PKM-KC.'],
                    ['sender' => 'mahasiswa11@teammatch.ac.id', 'text' => 'Siap Raka! Draf wawancara mitra UMKM dan kerangka proposal bab 1-2 sudah mulai saya rangkum.'],
                ],
            ],
            [
                'competition' => $comp('LIDM 2026 — Inovasi Teknologi Digital Pendidikan'),
                'leader' => $user('mahasiswa4@teammatch.ac.id'),
                'advisor' => null,
                'name' => 'Tim EduCraft',
                'description' => 'Platform pembelajaran gamifikasi interaktif untuk meningkatkan literasi digital dan berpikir komputasional siswa SMA.',
                'min_members' => 2,
                'max_members' => 4,
                'status' => TeamStatus::OPEN,
                'interests' => ['EdTech', 'UI/UX Design', 'Web Development', 'Game & Multimedia'],
                'availabilities' => [
                    ['day' => DayOfWeek::TUESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '13:00:00', 'end_time' => '15:30:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Visual & Interaction Designer',
                        'description' => 'Merancang aset gamifikasi, karakter maskot, dan design system pembelajaran.',
                        'quota' => 1,
                        'skills' => ['Figma', 'Design System'],
                    ],
                    [
                        'role_name' => 'Fullstack Developer',
                        'description' => 'Mengembangkan platform web pembelajaran interaktif berbasis Laravel & Tailwind.',
                        'quota' => 1,
                        'skills' => ['Laravel', 'Tailwind CSS', 'Vue.js'],
                    ],
                    [
                        'role_name' => 'AI Content Specialist',
                        'description' => 'Menyusun generator kuis adaptif berbasis NLP untuk personalisasi latihan siswa.',
                        'quota' => 1,
                        'skills' => ['Python', 'NLP'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa9@teammatch.ac.id'), 'role_name' => 'Visual & Interaction Designer'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa4@teammatch.ac.id', 'text' => 'Halo Putri, selamat bergabung di Tim EduCraft! Mari kita matangkan storyboard modul gamifikasi LIDM minggu ini.'],
                    ['sender' => 'mahasiswa9@teammatch.ac.id', 'text' => 'Siap Dimas! Moodboard warna dan komponen kartu tantangan sudah saya unggah di Figma.'],
                ],
            ],
            [
                'competition' => $comp('National AI Challenge 2026'),
                'leader' => $user('mahasiswa3@teammatch.ac.id'),
                'advisor' => $user('dosen1@teammatch.ac.id'),
                'name' => 'Tim VisionAI',
                'description' => 'Deteksi dini penyakit daun tanaman pangan berbasis Computer Vision untuk membantu petani melakukan penanganan cepat.',
                'min_members' => 2,
                'max_members' => 3,
                'status' => TeamStatus::OPEN,
                'interests' => ['Artificial Intelligence', 'Data Science', 'HealthTech', 'Smart Agriculture'],
                'availabilities' => [
                    ['day' => DayOfWeek::WEDNESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SUNDAY, 'start_time' => '14:00:00', 'end_time' => '16:30:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Computer Vision Researcher',
                        'description' => 'Melatih dan mengoptimasi arsitektur deteksi citra pada dataset lapangan.',
                        'quota' => 1,
                        'skills' => ['Python', 'Computer Vision', 'Machine Learning'],
                    ],
                    [
                        'role_name' => 'Backend & Deployment',
                        'description' => 'Menyajikan layanan inferensi model ke API web secara cepat dan containerized.',
                        'quota' => 1,
                        'skills' => ['Python', 'Docker', 'REST API'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa14@teammatch.ac.id'), 'role_name' => 'Computer Vision Researcher'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa3@teammatch.ac.id', 'text' => 'Selamat datang Nabila & Pak Hendra di ruang chat Tim VisionAI! Baseline model klasifikasi kita sudah mencapai akurasi 89%.'],
                    ['sender' => 'mahasiswa14@teammatch.ac.id', 'text' => 'Saya tambahkan augmentasi pencahayaan lapangan agar model tetap tangguh di kondisi foto kamera ponsel petani.'],
                    ['sender' => 'dosen1@teammatch.ac.id', 'text' => 'Bagus sekali. Jangan lupa uji latensi inferensi saat nanti anggota Backend & Deployment bergabung.'],
                ],
            ],
            [
                'competition' => $comp('KMIPN 2026 — Keamanan Siber & Capture The Flag'),
                'leader' => $user('mahasiswa12@teammatch.ac.id'),
                'advisor' => $user('dosen6@teammatch.ac.id'),
                'name' => 'Tim CyberShield',
                'description' => 'Tim khusus Capture The Flag & Defense KMIPN 2026 dengan fokus pada web exploitation, forensik, dan hardening infrastruktur.',
                'min_members' => 3,
                'max_members' => 3,
                'status' => TeamStatus::FULL,
                'interests' => ['Cybersecurity', 'Software Engineering', 'Internet of Things'],
                'availabilities' => [
                    ['day' => DayOfWeek::WEDNESDAY, 'start_time' => '19:30:00', 'end_time' => '21:30:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '14:00:00', 'end_time' => '17:00:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Cloud & Infra Defender',
                        'description' => 'Menangani automasi container, patching layanan, dan monitoring log.',
                        'quota' => 1,
                        'skills' => ['Docker', 'Linux & CI/CD'],
                    ],
                    [
                        'role_name' => 'Hardware & Network Analyst',
                        'description' => 'Analisis paket jaringan, firmware perangkat IoT, dan reverse engineering dasar.',
                        'quota' => 1,
                        'skills' => ['Arduino & ESP32', 'Python'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa6@teammatch.ac.id'), 'role_name' => 'Cloud & Infra Defender'],
                    ['user' => $user('mahasiswa10@teammatch.ac.id'), 'role_name' => 'Hardware & Network Analyst'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa12@teammatch.ac.id', 'text' => 'Formasi Tim CyberShield sudah lengkap 3/3! Jadwal sparing CTF internal kita mulai Sabtu pukul 14:00 WIB.'],
                    ['sender' => 'dosen6@teammatch.ac.id', 'text' => 'Saya sudah menyiapkan 6 challenge latihan kategori Web, Forensics, dan Hardening di server lab. Semangat!'],
                ],
            ],
            [
                'competition' => $comp('ASEAN Smart Agri-IoT Innovation 2026'),
                'leader' => $user('mahasiswa10@teammatch.ac.id'),
                'advisor' => null,
                'name' => 'Tim AgroSense IoT',
                'description' => 'Sistem irigasi presisi otomatis berbasis sensor kelembapan tanah ESP32 dan prediksi cuaca untuk lahan hortikultura.',
                'min_members' => 3,
                'max_members' => 4,
                'status' => TeamStatus::OPEN,
                'interests' => ['Internet of Things', 'Smart Agriculture', 'Sustainability & GreenTech', 'Mobile Development'],
                'availabilities' => [
                    ['day' => DayOfWeek::FRIDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SUNDAY, 'start_time' => '09:00:00', 'end_time' => '12:00:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'AI & Sensor Analytics',
                        'description' => 'Mengolah data deret waktu sensor menjadi rekomendasi jadwal penyiraman.',
                        'quota' => 1,
                        'skills' => ['Python', 'Machine Learning'],
                    ],
                    [
                        'role_name' => 'Mobile App Engineer',
                        'description' => 'Membangun aplikasi pemantau lahan dan kendali katup irigasi bagi petani.',
                        'quota' => 1,
                        'skills' => ['Flutter', 'REST API'],
                    ],
                    [
                        'role_name' => 'Business & Pitch Lead',
                        'description' => 'Menyusun proyeksi dampak ekonomi dan presentasi berbahasa Inggris.',
                        'quota' => 1,
                        'skills' => ['Business Analysis', 'Public Speaking'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa14@teammatch.ac.id'), 'role_name' => 'AI & Sensor Analytics'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa10@teammatch.ac.id', 'text' => 'Halo Nabila! Purwarupa node ESP32 + sensor DHT22 & soil moisture sudah berhasil kirim data telemetri per 5 menit.'],
                    ['sender' => 'mahasiswa14@teammatch.ac.id', 'text' => 'Keren Reza! Saya siapkan skrip anomali deteksi dan prediksi kelembapan untuk 24 jam ke depan.'],
                ],
            ],
            [
                'competition' => $comp('Garuda FinTech Hackathon 2026'),
                'leader' => $user('mahasiswa8@teammatch.ac.id'),
                'advisor' => $user('dosen2@teammatch.ac.id'),
                'name' => 'Tim PayFlow',
                'description' => 'Solusi pembiayaan mikro inklusif dengan pencatatan transaksi QRIS dan credit scoring otomatis bagi pedagang pasar.',
                'min_members' => 2,
                'max_members' => 4,
                'status' => TeamStatus::CLOSED,
                'interests' => ['FinTech', 'Mobile Development', 'Business & Startup'],
                'availabilities' => [
                    ['day' => DayOfWeek::FRIDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '10:00:00', 'end_time' => '12:30:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Backend API Architect',
                        'description' => 'Merancang API ledger transaksi dan webhook pembayaran yang aman.',
                        'quota' => 1,
                        'skills' => ['Laravel', 'PostgreSQL', 'REST API'],
                    ],
                    [
                        'role_name' => 'Product & FinTech Analyst',
                        'description' => 'Merumuskan skema credit scoring, kepatuhan regulasi, dan deck presentasi.',
                        'quota' => 1,
                        'skills' => ['Business Analysis', 'Public Speaking'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa1@teammatch.ac.id'), 'role_name' => 'Backend API Architect'],
                    ['user' => $user('mahasiswa11@teammatch.ac.id'), 'role_name' => 'Product & FinTech Analyst'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa8@teammatch.ac.id', 'text' => 'Rekrutmen Tim PayFlow saya tutup karena formasi 3 orang sudah solid untuk sprint hackathon 48 jam.'],
                    ['sender' => 'dosen2@teammatch.ac.id', 'text' => 'Fokuskan demo pada alur pencatatan QRIS ke skor kelayakan kredit agar juri langsung melihat nilai produknya.'],
                ],
            ],
            [
                'competition' => $comp('GEMASTIK 2025 — Arsip Tahun Lalu'),
                'leader' => $user('mahasiswa1@teammatch.ac.id'),
                'advisor' => $user('dosen1@teammatch.ac.id'),
                'name' => 'Tim Legacy Innovators',
                'description' => 'Tim finalis GEMASTIK 2025 yang membangun sistem pemetaan bantuan logistik bencana berbasis analitik spasial.',
                'min_members' => 3,
                'max_members' => 3,
                'status' => TeamStatus::COMPLETED,
                'interests' => ['Software Engineering', 'Artificial Intelligence', 'Data Science'],
                'availabilities' => [
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '09:00:00', 'end_time' => '12:00:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Frontend Engineer',
                        'description' => 'Visualisasi peta interaktif dan dashboard respons cepat.',
                        'quota' => 1,
                        'skills' => ['React', 'Tailwind CSS'],
                    ],
                    [
                        'role_name' => 'Data & ML Engineer',
                        'description' => 'Prediksi prioritas distribusi logistik berbasis data historis.',
                        'quota' => 1,
                        'skills' => ['Python', 'Data Science'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa2@teammatch.ac.id'), 'role_name' => 'Frontend Engineer'],
                    ['user' => $user('mahasiswa3@teammatch.ac.id'), 'role_name' => 'Data & ML Engineer'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa1@teammatch.ac.id', 'text' => 'Terima kasih atas kerja keras seluruh tim dan bimbingan Pak Hendra hingga kita tembus final GEMASTIK 2025!'],
                    ['sender' => 'dosen1@teammatch.ac.id', 'text' => 'Bangga dengan pencapaian kalian. Dokumentasi arsip tim ini bisa jadi referensi angkatan berikutnya.'],
                ],
            ],
            [
                'competition' => $comp('Satria Data 2026 — Big Data Challenge'),
                'leader' => $user('mahasiswa22@teammatch.ac.id'),
                'advisor' => $user('dosen12@teammatch.ac.id'),
                'name' => 'Tim DataPulse Analytics',
                'description' => 'Membangun model forecasting inflasi pangan daerah berbasis data satelit dan harga pasar harian untuk Satria Data 2026.',
                'min_members' => 2,
                'max_members' => 4,
                'status' => TeamStatus::OPEN,
                'interests' => ['Data Science', 'Artificial Intelligence', 'FinTech'],
                'availabilities' => [
                    ['day' => DayOfWeek::TUESDAY, 'start_time' => '19:00:00', 'end_time' => '21:30:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '09:00:00', 'end_time' => '12:00:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Data Engineer',
                        'description' => 'Menyiapkan pipeline pembersihan data dan feature engineering berskala besar.',
                        'quota' => 1,
                        'skills' => ['Python', 'PostgreSQL', 'Data Science'],
                    ],
                    [
                        'role_name' => 'Dashboard Developer',
                        'description' => 'Membangun dashboard visualisasi interaktif hasil prediksi untuk presentasi juri.',
                        'quota' => 1,
                        'skills' => ['React', 'Tailwind CSS', 'REST API'],
                    ],
                    [
                        'role_name' => 'Statistical Modeler',
                        'description' => 'Validasi statistik dan penyusunan laporan ilmiah metode ensemble.',
                        'quota' => 1,
                        'skills' => ['Python', 'Machine Learning', 'NLP'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa28@teammatch.ac.id'), 'role_name' => 'Statistical Modeler'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa22@teammatch.ac.id', 'text' => 'Halo Larasati! Baseline model ARIMA & LightGBM sudah berjalan dengan RMSE cukup rendah.'],
                    ['sender' => 'dosen12@teammatch.ac.id', 'text' => 'Bagus, jangan lupa lakukan cross-validation berbasis waktu agar tidak terjadi kebocoran data.'],
                ],
            ],
            [
                'competition' => $comp('Satria Data 2026 — Big Data Challenge'),
                'leader' => $user('mahasiswa3@teammatch.ac.id'),
                'advisor' => null,
                'name' => 'Tim Quantix Prediksi',
                'description' => 'Eksplorasi analitik perilaku transaksi UMKM untuk memetakan potensi pembiayaan mikro berkelanjutan.',
                'min_members' => 2,
                'max_members' => 4,
                'status' => TeamStatus::OPEN,
                'interests' => ['Data Science', 'Artificial Intelligence', 'Business & Startup'],
                'availabilities' => [
                    ['day' => DayOfWeek::TUESDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'ML Engineer',
                        'description' => 'Optimasi model klasifikasi risiko dan interpretabilitas SHAP.',
                        'quota' => 1,
                        'skills' => ['Python', 'Machine Learning', 'NLP'],
                    ],
                    [
                        'role_name' => 'Backend API Developer',
                        'description' => 'Menyajikan endpoint inferensi model untuk simulasi juri.',
                        'quota' => 1,
                        'skills' => ['Laravel', 'REST API', 'Docker'],
                    ],
                    [
                        'role_name' => 'Business Analyst',
                        'description' => 'Menyusun rekomendasi kebijakan bisnis dari temuan data.',
                        'quota' => 1,
                        'skills' => ['Business Analysis', 'Public Speaking'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa25@teammatch.ac.id'), 'role_name' => 'Business Analyst'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa3@teammatch.ac.id', 'text' => 'Selamat bergabung Bima! Mari kita sinkronkan metrik bisnis dengan target akurasi model.'],
                ],
            ],
            [
                'competition' => $comp('Hology 2026 — Game & Mobile App Innovation'),
                'leader' => $user('mahasiswa23@teammatch.ac.id'),
                'advisor' => $user('dosen9@teammatch.ac.id'),
                'name' => 'Tim PlayVerse Studio',
                'description' => 'Aplikasi mobile gamifikasi belajar bahasa daerah Indonesia dengan pengenalan suara dan papan peringkat interaktif.',
                'min_members' => 2,
                'max_members' => 4,
                'status' => TeamStatus::OPEN,
                'interests' => ['Mobile Development', 'Game & Multimedia', 'EdTech'],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '10:00:00', 'end_time' => '13:00:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Backend Developer',
                        'description' => 'Mengelola API progres belajar, autentikasi, dan leaderboard real-time.',
                        'quota' => 1,
                        'skills' => ['Laravel', 'PostgreSQL', 'REST API'],
                    ],
                    [
                        'role_name' => 'UI/UX Researcher',
                        'description' => 'Merancang alur gamifikasi dan uji keterpakaian pada pelajar SMA.',
                        'quota' => 1,
                        'skills' => ['Figma', 'UI/UX Research'],
                    ],
                    [
                        'role_name' => 'Visual & Game Designer',
                        'description' => 'Menyusun aset ilustrasi, badge, dan design system aplikasi.',
                        'quota' => 1,
                        'skills' => ['Figma', 'Design System'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa24@teammatch.ac.id'), 'role_name' => 'Visual & Game Designer'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa23@teammatch.ac.id', 'text' => 'Prototipe Flutter modul kuis audio sudah bisa dicoba di emulator Android.'],
                    ['sender' => 'mahasiswa24@teammatch.ac.id', 'text' => 'Aset karakter maskot Nusantara versi pertama sudah saya unggah di Figma!'],
                ],
            ],
            [
                'competition' => $comp('KMI Expo 2026 — Digital Startup Business Plan'),
                'leader' => $user('mahasiswa25@teammatch.ac.id'),
                'advisor' => $user('dosen11@teammatch.ac.id'),
                'name' => 'Tim KoperasiGo',
                'description' => 'Platform SaaS digitalisasi pembukuan dan rantai pasok koperasi mahasiswa serta UMKM kampus.',
                'min_members' => 2,
                'max_members' => 4,
                'status' => TeamStatus::OPEN,
                'interests' => ['Business & Startup', 'FinTech', 'Web Development'],
                'availabilities' => [
                    ['day' => DayOfWeek::TUESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Fullstack Developer',
                        'description' => 'Membangun MVP dashboard kasir dan laporan keuangan koperasi.',
                        'quota' => 1,
                        'skills' => ['Laravel', 'PHP', 'PostgreSQL'],
                    ],
                    [
                        'role_name' => 'Mobile Developer',
                        'description' => 'Aplikasi pendamping pemesanan anggota koperasi berbasis Flutter.',
                        'quota' => 1,
                        'skills' => ['Flutter', 'REST API'],
                    ],
                    [
                        'role_name' => 'Product Designer',
                        'description' => 'Riset alur transaksi pengurus koperasi dan pembuatan pitch deck.',
                        'quota' => 1,
                        'skills' => ['Figma', 'UI/UX Research', 'Public Speaking'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa20@teammatch.ac.id'), 'role_name' => 'Product Designer'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa25@teammatch.ac.id', 'text' => 'Hasil wawancara 5 koperasi kampus menunjukkan kendala utama di pencatatan stok harian.'],
                    ['sender' => 'dosen11@teammatch.ac.id', 'text' => 'Temuan lapangan yang kuat. Jadikan studi kasus tersebut sebagai pembuka pitch deck kalian.'],
                ],
            ],
            [
                'competition' => $comp('GreenTech Campus Challenge 2026'),
                'leader' => $user('mahasiswa21@teammatch.ac.id'),
                'advisor' => $user('dosen10@teammatch.ac.id'),
                'name' => 'Tim EcoTrack Campus',
                'description' => 'Sistem pemantauan konsumsi listrik gedung kampus dan pemilahan sampah pintar berbasis sensor IoT.',
                'min_members' => 2,
                'max_members' => 4,
                'status' => TeamStatus::OPEN,
                'interests' => ['Sustainability & GreenTech', 'Internet of Things', 'Web Development'],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '09:30:00', 'end_time' => '12:30:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Backend & Cloud Engineer',
                        'description' => 'Menerima stream data sensor MQTT/REST dan menyimpannya ke PostgreSQL.',
                        'quota' => 1,
                        'skills' => ['Docker', 'PostgreSQL', 'REST API'],
                    ],
                    [
                        'role_name' => 'Business Analyst',
                        'description' => 'Menghitung estimasi penghematan energi dan dampak karbon tahunan.',
                        'quota' => 1,
                        'skills' => ['Business Analysis', 'Scientific Writing'],
                    ],
                    [
                        'role_name' => 'Frontend Dashboard Engineer',
                        'description' => 'Menampilkan grafik pemakaian energi real-time per gedung kampus.',
                        'quota' => 1,
                        'skills' => ['React', 'Next.js', 'Tailwind CSS'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa26@teammatch.ac.id'), 'role_name' => 'Frontend Dashboard Engineer'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa21@teammatch.ac.id', 'text' => 'Sensor arus PZEM-004T sudah berhasil membaca beban listrik lab secara stabil.'],
                    ['sender' => 'mahasiswa26@teammatch.ac.id', 'text' => 'Siap Rendy, halaman dashboard monitoring dengan grafik harian sedang saya integrasikan.'],
                ],
            ],
            [
                'competition' => $comp('HealthTech Innovation Sprint 2026'),
                'leader' => $user('mahasiswa19@teammatch.ac.id'),
                'advisor' => $user('dosen5@teammatch.ac.id'),
                'name' => 'Tim MediBridge AI',
                'description' => 'Asisten triase gejala awal dan penjadwalan rujukan klinik mahasiswa berbasis AI yang menjaga privasi pasien.',
                'min_members' => 2,
                'max_members' => 4,
                'status' => TeamStatus::OPEN,
                'interests' => ['HealthTech', 'Artificial Intelligence', 'Software Engineering'],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY, 'start_time' => '19:00:00', 'end_time' => '21:30:00'],
                    ['day' => DayOfWeek::WEDNESDAY, 'start_time' => '19:00:00', 'end_time' => '21:30:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Frontend Developer',
                        'description' => 'Antarmuka konsultasi cepat dan ringkasan riwayat medis untuk pasien.',
                        'quota' => 1,
                        'skills' => ['React', 'Tailwind CSS', 'TypeScript'],
                    ],
                    [
                        'role_name' => 'UI/UX Designer',
                        'description' => 'Merancang alur triase yang tenang, jelas, dan ramah aksesibilitas.',
                        'quota' => 1,
                        'skills' => ['Figma', 'UI/UX Research'],
                    ],
                    [
                        'role_name' => 'Health Data Scientist',
                        'description' => 'Membangun klasifikasi tingkat urgensi gejala berbasis data klinis anonim.',
                        'quota' => 1,
                        'skills' => ['Python', 'Data Science', 'Machine Learning'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa22@teammatch.ac.id'), 'role_name' => 'Health Data Scientist'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa19@teammatch.ac.id', 'text' => 'Service API Go untuk enkripsi data rujukan sudah siap diuji coba bersama model Python.'],
                ],
            ],
            [
                'competition' => $comp('COMPFEST 2026 — Software Engineering Competition'),
                'leader' => $user('mahasiswa27@teammatch.ac.id'),
                'advisor' => null,
                'name' => 'Tim CloudForge Ops',
                'description' => 'Platform manajemen deployment dan observabilitas ringan untuk proyek tugas akhir dan organisasi kampus.',
                'min_members' => 2,
                'max_members' => 4,
                'status' => TeamStatus::OPEN,
                'interests' => ['Software Engineering', 'Web Development', 'Cybersecurity'],
                'availabilities' => [
                    ['day' => DayOfWeek::TUESDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Frontend Engineer',
                        'description' => 'Dashboard log deployment, status container, dan metrik CPU/RAM.',
                        'quota' => 1,
                        'skills' => ['React', 'TypeScript', 'Tailwind CSS'],
                    ],
                    [
                        'role_name' => 'DevOps Engineer',
                        'description' => 'Orkestrasi Docker, reverse proxy, dan pipeline CI/CD otomatis.',
                        'quota' => 1,
                        'skills' => ['Docker', 'Linux & CI/CD', 'Cloud Architecture'],
                    ],
                    [
                        'role_name' => 'Systems Architect',
                        'description' => 'Merancang komunikasi agen pemantau berbasis Go & REST API.',
                        'quota' => 1,
                        'skills' => ['Go', 'PostgreSQL', 'REST API'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa19@teammatch.ac.id'), 'role_name' => 'Systems Architect'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa27@teammatch.ac.id', 'text' => 'Selamat datang Farhan! Kita tinggal lengkapi posisi Frontend dan DevOps sebelum pengajuan pembimbing.'],
                ],
            ],
            [
                'competition' => $comp('Garuda FinTech Hackathon 2026'),
                'leader' => $user('mahasiswa26@teammatch.ac.id'),
                'advisor' => $user('dosen12@teammatch.ac.id'),
                'name' => 'Tim FinSight Micro',
                'description' => 'Aplikasi analitik arus kas otomatis dan rekomendasi pembiayaan syariah untuk pelaku usaha mikro.',
                'min_members' => 3,
                'max_members' => 3,
                'status' => TeamStatus::FULL,
                'interests' => ['FinTech', 'Web Development', 'Business & Startup'],
                'availabilities' => [
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '09:00:00', 'end_time' => '13:00:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Backend Developer',
                        'description' => 'Integrasi open-banking sandbox dan pencatatan mutasi otomatis.',
                        'quota' => 1,
                        'skills' => ['Laravel', 'PostgreSQL'],
                    ],
                    [
                        'role_name' => 'Financial Product Analyst',
                        'description' => 'Validasi skema skor kredit dan simulasi arus kas UMKM.',
                        'quota' => 1,
                        'skills' => ['Business Analysis', 'Public Speaking'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa27@teammatch.ac.id'), 'role_name' => 'Backend Developer'],
                    ['user' => $user('mahasiswa25@teammatch.ac.id'), 'role_name' => 'Financial Product Analyst'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa26@teammatch.ac.id', 'text' => 'Formasi 3/3 Tim FinSight Micro sudah lengkap! Siap menuju sesi hackathon akhir pekan ini.'],
                ],
            ],
            [
                'competition' => $comp('UX Indonesia Student Designathon 2026'),
                'leader' => $user('mahasiswa20@teammatch.ac.id'),
                'advisor' => $user('dosen7@teammatch.ac.id'),
                'name' => 'Tim PixelCraft UX',
                'description' => 'Redesign layanan transportasi publik kampus yang inklusif bagi penyandang disabilitas netra dan motorik.',
                'min_members' => 2,
                'max_members' => 3,
                'status' => TeamStatus::CLOSED,
                'interests' => ['UI/UX Design', 'EdTech', 'Game & Multimedia'],
                'availabilities' => [
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Visual Interaction Designer',
                        'description' => 'Pembuatan komponen aksesibel dan prototipe interaktif Figma.',
                        'quota' => 1,
                        'skills' => ['Figma', 'Design System'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa24@teammatch.ac.id'), 'role_name' => 'Visual Interaction Designer'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa20@teammatch.ac.id', 'text' => 'Rekrutmen ditutup sementara karena kita fokus ke tahap usability testing dengan 8 responden.'],
                ],
            ],
            [
                'competition' => $comp('COMPFEST 2025 — Arsip Data Analytics'),
                'leader' => $user('mahasiswa6@teammatch.ac.id'),
                'advisor' => $user('dosen5@teammatch.ac.id'),
                'name' => 'Tim Arsip Analitik 25',
                'description' => 'Tim finalis COMPFEST Data Analytics 2025 dengan studi kasus optimasi distribusi logistik rantai dingin.',
                'min_members' => 3,
                'max_members' => 3,
                'status' => TeamStatus::COMPLETED,
                'interests' => ['Data Science', 'Artificial Intelligence', 'Software Engineering'],
                'availabilities' => [
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '10:00:00', 'end_time' => '13:00:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'NLP & ML Specialist',
                        'description' => 'Analisis anomali sensor suhu dan prediksi keterlambatan pengiriman.',
                        'quota' => 1,
                        'skills' => ['Python', 'Machine Learning'],
                    ],
                    [
                        'role_name' => 'Statistical Analyst',
                        'description' => 'Pengujian hipotesis dan penyusunan narasi data untuk final.',
                        'quota' => 1,
                        'skills' => ['Python', 'Data Science'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa7@teammatch.ac.id'), 'role_name' => 'NLP & ML Specialist'],
                    ['user' => $user('mahasiswa28@teammatch.ac.id'), 'role_name' => 'Statistical Analyst'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa6@teammatch.ac.id', 'text' => 'Terima kasih Salsabila, Larasati, dan Bu Ratna atas kolaborasi luar biasa di COMPFEST 2025!'],
                ],
            ],
            [
                'competition' => $comp('LIDM 2025 — Arsip Inovasi Pembelajaran'),
                'leader' => $user('mahasiswa4@teammatch.ac.id'),
                'advisor' => $user('dosen7@teammatch.ac.id'),
                'name' => 'Tim EduSpark 25',
                'description' => 'Platform micro-learning interaktif untuk literasi numerasi siswa SMP yang meraih penghargaan finalis LIDM 2025.',
                'min_members' => 3,
                'max_members' => 3,
                'status' => TeamStatus::COMPLETED,
                'interests' => ['EdTech', 'UI/UX Design', 'Web Development'],
                'availabilities' => [
                    ['day' => DayOfWeek::SUNDAY, 'start_time' => '10:00:00', 'end_time' => '13:00:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Backend Architect',
                        'description' => 'Manajemen modul pembelajaran dan pelaporan progres guru.',
                        'quota' => 1,
                        'skills' => ['Laravel', 'PostgreSQL'],
                    ],
                    [
                        'role_name' => 'UI Illustrator',
                        'description' => 'Desain antarmuka ramah siswa dan sistem lencana pencapaian.',
                        'quota' => 1,
                        'skills' => ['Figma', 'Design System'],
                    ],
                ],
                'members' => [
                    ['user' => $user('mahasiswa1@teammatch.ac.id'), 'role_name' => 'Backend Architect'],
                    ['user' => $user('mahasiswa9@teammatch.ac.id'), 'role_name' => 'UI Illustrator'],
                ],
                'messages' => [
                    ['sender' => 'mahasiswa4@teammatch.ac.id', 'text' => 'Kompetisi LIDM 2025 resmi selesai! Semua materi presentasi sudah saya arsipkan.'],
                ],
            ],
        ];

        foreach ($teamsData as $index => $item) {
            $team = Team::query()->firstOrCreate(
                [
                    'competition_id' => $item['competition']->id,
                    'name' => $item['name'],
                ],
                [
                    'leader_id' => $item['leader']->id,
                    'advisor_id' => $item['advisor']?->id,
                    'description' => $item['description'],
                    'min_members' => $item['min_members'],
                    'max_members' => $item['max_members'],
                    'status' => $item['status'],
                ]
            );

            $team->fill([
                'leader_id' => $item['leader']->id,
                'advisor_id' => $item['advisor']?->id,
                'description' => $item['description'],
                'min_members' => $item['min_members'],
                'max_members' => $item['max_members'],
                'status' => $item['status'],
            ]);

            if ($team->isDirty()) {
                $team->save();
            }

            // Kebutuhan posisi & skill
            $requirementsByRole = [];
            foreach ($item['requirements'] as $req) {
                $requirement = TeamRequirement::query()->updateOrCreate(
                    [
                        'team_id' => $team->id,
                        'role_name' => $req['role_name'],
                    ],
                    [
                        'description' => $req['description'],
                        'quota' => $req['quota'],
                    ]
                );

                $skillIds = collect($req['skills'])
                    ->map(fn (string $name) => $skillsByName[$name] ?? null)
                    ->filter()
                    ->values()
                    ->all();
                $requirement->skills()->sync($skillIds);

                $requirementsByRole[$req['role_name']] = $requirement;
            }

            // Ketua tim otomatis terdaftar sebagai anggota aktif pertama (BR-02)
            $leaderMember = TeamMember::query()->firstOrCreate(
                [
                    'team_id' => $team->id,
                    'user_id' => $item['leader']->id,
                ],
                [
                    'competition_id' => $item['competition']->id,
                    'team_requirement_id' => null,
                    'role_name' => 'Leader',
                    'status' => TeamMemberStatus::ACTIVE,
                    'joined_at' => $baseTime->addHours($index * 2),
                ]
            );

            $leaderMember->fill([
                'competition_id' => $item['competition']->id,
                'team_requirement_id' => null,
                'role_name' => 'Leader',
                'status' => TeamMemberStatus::ACTIVE,
            ]);
            if ($leaderMember->isDirty()) {
                $leaderMember->save();
            }

            // Anggota aktif non-ketua
            $activeUserIds = [$item['leader']->id];
            foreach ($item['members'] as $memberOffset => $memberSpec) {
                /** @var User $memberUser */
                $memberUser = $memberSpec['user'];
                $requirement = $requirementsByRole[$memberSpec['role_name']] ?? null;

                $member = TeamMember::query()->firstOrCreate(
                    [
                        'team_id' => $team->id,
                        'user_id' => $memberUser->id,
                    ],
                    [
                        'competition_id' => $item['competition']->id,
                        'team_requirement_id' => $requirement?->id,
                        'role_name' => $memberSpec['role_name'],
                        'status' => TeamMemberStatus::ACTIVE,
                        'joined_at' => $baseTime->addHours(($index * 2) + $memberOffset + 1),
                    ]
                );

                $member->fill([
                    'competition_id' => $item['competition']->id,
                    'team_requirement_id' => $requirement?->id,
                    'role_name' => $memberSpec['role_name'],
                    'status' => TeamMemberStatus::ACTIVE,
                ]);
                if ($member->isDirty()) {
                    $member->save();
                }

                $activeUserIds[] = $memberUser->id;
            }

            // Minat tim
            $interestIds = collect($item['interests'])
                ->map(fn (string $name) => $interestsByName[$name] ?? null)
                ->filter()
                ->values()
                ->all();
            $team->interests()->sync($interestIds);

            // Jadwal diskusi tim
            TeamAvailability::query()->where('team_id', $team->id)->delete();
            foreach ($item['availabilities'] as $slot) {
                TeamAvailability::query()->create([
                    'team_id' => $team->id,
                    'day' => $slot['day'],
                    'start_time' => $slot['start_time'],
                    'end_time' => $slot['end_time'],
                ]);
            }

            // Ruang chat tim + seluruh anggota aktif + dosen pembimbing (BR-20)
            $conversation = Conversation::query()->firstOrCreate(
                ['team_id' => $team->id],
                ['competition_id' => $item['competition']->id]
            );

            $participantIds = $activeUserIds;
            if ($item['advisor'] !== null) {
                $participantIds[] = $item['advisor']->id;
            }

            foreach (array_unique($participantIds) as $participantId) {
                ConversationMember::query()->firstOrCreate(
                    [
                        'conversation_id' => $conversation->id,
                        'user_id' => $participantId,
                    ],
                    [
                        'joined_at' => $baseTime->addHours($index * 2),
                        'last_read_at' => $baseTime->addHours(($index * 2) + 3),
                    ]
                );
            }

            if ($conversation->messages()->count() === 0) {
                foreach ($item['messages'] as $msgIndex => $msg) {
                    $sender = $user($msg['sender']);
                    Message::query()->create([
                        'conversation_id' => $conversation->id,
                        'sender_id' => $sender->id,
                        'message' => $msg['text'],
                        'created_at' => $baseTime->addDays(1)->addHours($index)->addMinutes($msgIndex * 25),
                    ]);
                }
            }
        }
    }
}
