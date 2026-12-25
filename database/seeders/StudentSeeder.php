<?php

namespace Database\Seeders;

use App\Enums\AvailabilityStatus;
use App\Enums\DayOfWeek;
use App\Enums\SkillLevel;
use App\Enums\UserRole;
use App\Models\Availability;
use App\Models\Interest;
use App\Models\Skill;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\ProfileCompletionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = Hash::make('password');
        $skillsByName = Skill::query()->pluck('id', 'name');
        $interestsByName = Interest::query()->pluck('id', 'name');
        $completionService = app(ProfileCompletionService::class);

        // 18 Mahasiswa lintas 10 prodi:
        // - 15 profil lengkap (>= 70%) & aktif (variasi AVAILABLE, LIMITED, NOT_AVAILABLE)
        // - 2 profil belum lengkap (< 70%: mahasiswa5 & mahasiswa17) untuk uji Profile Guard
        // - 1 akun non-aktif (mahasiswa18) untuk uji Panel Admin
        $students = [
            [
                'email' => 'mahasiswa1@teammatch.ac.id',
                'name' => 'Nadia Putri Pratama',
                'nim' => '2300018001',
                'prodi' => 'Teknik Informatika',
                'semester' => 6,
                'is_active' => true,
                'bio' => 'Full-stack Laravel & PostgreSQL developer yang fokus pada produk berdampak sosial.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Terbuka untuk diskusi daring maupun luring di kampus pada malam hari dan akhir pekan.',
                'experience' => 'Finalis GEMASTIK 2025 Divisi Pengembangan Perangkat Lunak.',
                'portfolio_url' => 'https://github.com/nadiapratama-demo',
                'skills' => [
                    'Laravel' => SkillLevel::ADVANCED,
                    'PostgreSQL' => SkillLevel::ADVANCED,
                    'REST API' => SkillLevel::ADVANCED,
                    'Tailwind CSS' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['Software Engineering', 'Web Development', 'Artificial Intelligence'],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::WEDNESDAY, 'start_time' => '19:00:00', 'end_time' => '21:30:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '09:00:00', 'end_time' => '12:00:00'],
                ],
            ],
            [
                'email' => 'mahasiswa2@teammatch.ac.id',
                'name' => 'Raka Aditya Mahendra',
                'nim' => '2300018002',
                'prodi' => 'Teknik Informatika',
                'semester' => 5,
                'is_active' => true,
                'bio' => 'Frontend engineer yang antusias membangun antarmuka interaktif, cepat, dan responsif.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Fleksibel untuk sprint daring malam hari dan sesi desain akhir pekan.',
                'experience' => 'Juara 2 Hackathon Kampus 2025 kategori Web App.',
                'portfolio_url' => 'https://github.com/rakaaditya-demo',
                'skills' => [
                    'React' => SkillLevel::ADVANCED,
                    'TypeScript' => SkillLevel::INTERMEDIATE,
                    'Tailwind CSS' => SkillLevel::ADVANCED,
                    'Next.js' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['Web Development', 'UI/UX Design', 'EdTech', 'Artificial Intelligence'],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY, 'start_time' => '18:30:00', 'end_time' => '21:30:00'],
                    ['day' => DayOfWeek::WEDNESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '10:00:00', 'end_time' => '13:00:00'],
                ],
            ],
            [
                'email' => 'mahasiswa3@teammatch.ac.id',
                'name' => 'Aulia Zahra Khairunnisa',
                'nim' => '2300018003',
                'prodi' => 'Sains Data',
                'semester' => 6,
                'is_active' => true,
                'bio' => 'Penggemar machine learning, computer vision, dan analitik data untuk riset kompetisi.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Siap kolaborasi eksperimen model dan penyusunan paper ilmiah.',
                'experience' => 'Asisten Laboratorium Data Science & AI serta Finalis Satria Data 2025.',
                'portfolio_url' => 'https://github.com/auliazahra-demo',
                'skills' => [
                    'Python' => SkillLevel::ADVANCED,
                    'Machine Learning' => SkillLevel::ADVANCED,
                    'Data Science' => SkillLevel::INTERMEDIATE,
                    'Computer Vision' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['Artificial Intelligence', 'Data Science', 'HealthTech'],
                'availabilities' => [
                    ['day' => DayOfWeek::TUESDAY, 'start_time' => '18:00:00', 'end_time' => '20:30:00'],
                    ['day' => DayOfWeek::WEDNESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SUNDAY, 'start_time' => '14:00:00', 'end_time' => '17:00:00'],
                ],
            ],
            [
                'email' => 'mahasiswa4@teammatch.ac.id',
                'name' => 'Dimas Arya Nugroho',
                'nim' => '2300018004',
                'prodi' => 'Sistem Informasi',
                'semester' => 5,
                'is_active' => true,
                'bio' => 'Product designer & UI/UX researcher dengan fokus pada design system dan usability testing.',
                'availability_status' => AvailabilityStatus::LIMITED,
                'availability_description' => 'Tersedia Selasa malam dan Sabtu siang di sela jadwal magang.',
                'experience' => 'Desainer UI/UX untuk 3 proyek aplikasi mahasiswa & Juara Harapan LIDM 2025.',
                'portfolio_url' => 'https://behance.net/dimasarya-demo',
                'skills' => [
                    'Figma' => SkillLevel::ADVANCED,
                    'UI/UX Research' => SkillLevel::ADVANCED,
                    'Design System' => SkillLevel::INTERMEDIATE,
                    'Business Analysis' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['UI/UX Design', 'EdTech', 'Business & Startup'],
                'availabilities' => [
                    ['day' => DayOfWeek::TUESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '13:00:00', 'end_time' => '16:00:00'],
                ],
            ],
            [
                // Profil sengaja belum lengkap (< 70%, persis 55%) untuk uji Profile Guard
                'email' => 'mahasiswa5@teammatch.ac.id',
                'name' => 'Fajar Ramadhan',
                'nim' => '2300018005',
                'prodi' => 'Rekayasa Perangkat Lunak',
                'semester' => 3,
                'is_active' => true,
                'bio' => null,
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => null,
                'experience' => null,
                'portfolio_url' => null,
                'skills' => [
                    'PHP' => SkillLevel::BEGINNER,
                ],
                'interests' => [],
                'availabilities' => [],
            ],
            [
                'email' => 'mahasiswa6@teammatch.ac.id',
                'name' => 'Bagas Pratama Wibowo',
                'nim' => '2300018006',
                'prodi' => 'Teknik Informatika',
                'semester' => 6,
                'is_active' => true,
                'bio' => 'Backend & DevOps engineer yang terbiasa membangun microservices dan container deployment.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Aktif malam hari setelah perkuliahan dan akhir pekan.',
                'experience' => 'Juara 3 COMPFEST Cloud & Backend Track 2025.',
                'portfolio_url' => 'https://github.com/bagaswibowo-demo',
                'skills' => [
                    'Go' => SkillLevel::ADVANCED,
                    'Node.js' => SkillLevel::ADVANCED,
                    'Docker' => SkillLevel::ADVANCED,
                    'PostgreSQL' => SkillLevel::INTERMEDIATE,
                    'Python' => SkillLevel::INTERMEDIATE,
                    'REST API' => SkillLevel::ADVANCED,
                ],
                'interests' => ['Software Engineering', 'Cybersecurity', 'Artificial Intelligence', 'Data Science'],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::WEDNESDAY, 'start_time' => '19:00:00', 'end_time' => '21:30:00'],
                    ['day' => DayOfWeek::SUNDAY, 'start_time' => '14:00:00', 'end_time' => '16:30:00'],
                ],
            ],
            [
                'email' => 'mahasiswa7@teammatch.ac.id',
                'name' => 'Salsabila Azzahra',
                'nim' => '2300018007',
                'prodi' => 'Sains Data',
                'semester' => 5,
                'is_active' => true,
                'bio' => 'Antusias di bidang NLP, sistem rekomendasi, dan evaluasi model machine learning.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Terbuka untuk diskusi rutin Senin, Rabu, dan Sabtu.',
                'experience' => 'Kontributor riset NLP Bahasa Indonesia dan Finalis Dataquest 2025.',
                'portfolio_url' => 'https://github.com/salsabilaazzahra-demo',
                'skills' => [
                    'Python' => SkillLevel::ADVANCED,
                    'NLP' => SkillLevel::ADVANCED,
                    'Machine Learning' => SkillLevel::ADVANCED,
                    'Data Science' => SkillLevel::ADVANCED,
                ],
                'interests' => ['Artificial Intelligence', 'Data Science', 'EdTech'],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::WEDNESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '09:00:00', 'end_time' => '12:00:00'],
                ],
            ],
            [
                'email' => 'mahasiswa8@teammatch.ac.id',
                'name' => 'Kevin Wijaya Kusuma',
                'nim' => '2300018008',
                'prodi' => 'Rekayasa Perangkat Lunak',
                'semester' => 4,
                'is_active' => true,
                'bio' => 'Mobile developer Flutter & Kotlin yang senang membangun aplikasi lintas platform.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Siap kolaborasi Kamis malam, Jumat malam, dan Sabtu pagi.',
                'experience' => 'Pengembang aplikasi mobile untuk proyek pengabdian masyarakat kampus.',
                'portfolio_url' => 'https://github.com/kevinwijaya-demo',
                'skills' => [
                    'Flutter' => SkillLevel::ADVANCED,
                    'Kotlin' => SkillLevel::INTERMEDIATE,
                    'REST API' => SkillLevel::INTERMEDIATE,
                    'Figma' => SkillLevel::BEGINNER,
                ],
                'interests' => ['Mobile Development', 'FinTech', 'HealthTech', 'Internet of Things'],
                'availabilities' => [
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '19:00:00', 'end_time' => '21:30:00'],
                    ['day' => DayOfWeek::FRIDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '10:00:00', 'end_time' => '13:00:00'],
                ],
            ],
            [
                'email' => 'mahasiswa9@teammatch.ac.id',
                'name' => 'Putri Amelia Rahma',
                'nim' => '2300018009',
                'prodi' => 'Desain Komunikasi Visual',
                'semester' => 5,
                'is_active' => true,
                'bio' => 'Desainer antarmuka, ilustrator aset edukatif, dan fasilitator riset pengguna.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Tersedia untuk brainstorming visual Selasa dan Kamis malam.',
                'experience' => 'Juara 1 Poster & UI Competition Tingkat Regional 2025.',
                'portfolio_url' => 'https://behance.net/putriamelia-demo',
                'skills' => [
                    'Figma' => SkillLevel::ADVANCED,
                    'Design System' => SkillLevel::ADVANCED,
                    'UI/UX Research' => SkillLevel::INTERMEDIATE,
                    'Public Speaking' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['UI/UX Design', 'Game & Multimedia', 'EdTech', 'Web Development'],
                'availabilities' => [
                    ['day' => DayOfWeek::TUESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '10:00:00', 'end_time' => '12:30:00'],
                ],
            ],
            [
                'email' => 'mahasiswa10@teammatch.ac.id',
                'name' => 'Reza Mahendra Putra',
                'nim' => '2300018010',
                'prodi' => 'Teknik Elektro',
                'semester' => 6,
                'is_active' => true,
                'bio' => 'Engineer sistem tertanam ESP32/IoT yang mengintegrasikan sensor lapangan ke cloud.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Aktif di lab sore hari dan siap rapat daring malam hari.',
                'experience' => 'Finalis Kontes Robot & IoT Nasional 2025.',
                'portfolio_url' => 'https://github.com/rezamahendra-demo',
                'skills' => [
                    'Arduino & ESP32' => SkillLevel::ADVANCED,
                    'Python' => SkillLevel::INTERMEDIATE,
                    'Linux & CI/CD' => SkillLevel::INTERMEDIATE,
                    'Docker' => SkillLevel::BEGINNER,
                ],
                'interests' => ['Internet of Things', 'Smart Agriculture', 'Sustainability & GreenTech'],
                'availabilities' => [
                    ['day' => DayOfWeek::TUESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::FRIDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SUNDAY, 'start_time' => '09:00:00', 'end_time' => '12:00:00'],
                ],
            ],
            [
                'email' => 'mahasiswa11@teammatch.ac.id',
                'name' => 'Intan Permata Sari',
                'nim' => '2300018011',
                'prodi' => 'Manajemen',
                'semester' => 6,
                'is_active' => true,
                'bio' => 'Business analyst dan presenter pitch deck yang berpengalaman menyusun model bisnis.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Terbuka untuk diskusi riset pasar, proposal PKM, dan latihan pitching.',
                'experience' => 'Juara 1 National Business Plan Competition 2025.',
                'portfolio_url' => 'https://linkedin.com/in/intanpermata-demo',
                'skills' => [
                    'Business Analysis' => SkillLevel::ADVANCED,
                    'Public Speaking' => SkillLevel::ADVANCED,
                    'Scientific Writing' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['Business & Startup', 'FinTech', 'Sustainability & GreenTech', 'Smart Agriculture'],
                'availabilities' => [
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::FRIDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '10:00:00', 'end_time' => '12:30:00'],
                ],
            ],
            [
                'email' => 'mahasiswa12@teammatch.ac.id',
                'name' => 'Muhammad Iqbal Hakim',
                'nim' => '2300018012',
                'prodi' => 'Teknik Komputer',
                'semester' => 7,
                'is_active' => true,
                'bio' => 'Praktisi keamanan jaringan, Linux hardening, dan CTF player kategori web & forensics.',
                'availability_status' => AvailabilityStatus::LIMITED,
                'availability_description' => 'Fokus skripsi di pagi hari, tersedia diskusi malam dan akhir pekan.',
                'experience' => 'Top 10 Finalis CTF Nasional Cyber Jawara 2025.',
                'portfolio_url' => 'https://github.com/iqbalhakim-demo',
                'skills' => [
                    'Cybersecurity' => SkillLevel::ADVANCED,
                    'Linux & CI/CD' => SkillLevel::ADVANCED,
                    'Cloud Architecture' => SkillLevel::INTERMEDIATE,
                    'Python' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['Cybersecurity', 'Software Engineering', 'Internet of Things'],
                'availabilities' => [
                    ['day' => DayOfWeek::WEDNESDAY, 'start_time' => '19:30:00', 'end_time' => '21:30:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '14:00:00', 'end_time' => '17:00:00'],
                ],
            ],
            [
                'email' => 'mahasiswa13@teammatch.ac.id',
                'name' => 'Chandra Dwi Kurniawan',
                'nim' => '2300018013',
                'prodi' => 'Teknologi Informasi',
                'semester' => 5,
                'is_active' => true,
                'bio' => 'Web developer Vue.js, TypeScript, dan Laravel yang peduli clean architecture.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Siap memimpin dan berkolaborasi penuh pada jadwal malam.',
                'experience' => 'Lead developer portal himpunan mahasiswa & Finalis Arkavidia 2025.',
                'portfolio_url' => 'https://github.com/chandradwi-demo',
                'skills' => [
                    'Vue.js' => SkillLevel::ADVANCED,
                    'TypeScript' => SkillLevel::ADVANCED,
                    'Tailwind CSS' => SkillLevel::INTERMEDIATE,
                    'Laravel' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['Web Development', 'Software Engineering', 'FinTech', 'UI/UX Design'],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY, 'start_time' => '19:00:00', 'end_time' => '21:30:00'],
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '09:30:00', 'end_time' => '12:30:00'],
                ],
            ],
            [
                'email' => 'mahasiswa14@teammatch.ac.id',
                'name' => 'Nabila Khairani',
                'nim' => '2300018014',
                'prodi' => 'Ilmu Komputer',
                'semester' => 6,
                'is_active' => true,
                'bio' => 'Peneliti computer vision dan deep learning untuk aplikasi pertanian presisi & medis.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Aktif diskusi Rabu malam, Jumat malam, dan Minggu siang.',
                'experience' => 'Co-author publikasi IEEE Student Conference 2025.',
                'portfolio_url' => 'https://github.com/nabilakhairani-demo',
                'skills' => [
                    'Python' => SkillLevel::ADVANCED,
                    'Computer Vision' => SkillLevel::ADVANCED,
                    'Machine Learning' => SkillLevel::ADVANCED,
                    'Scientific Writing' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['Artificial Intelligence', 'Smart Agriculture', 'HealthTech', 'Data Science'],
                'availabilities' => [
                    ['day' => DayOfWeek::WEDNESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::FRIDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SUNDAY, 'start_time' => '14:00:00', 'end_time' => '16:30:00'],
                ],
            ],
            [
                'email' => 'mahasiswa15@teammatch.ac.id',
                'name' => 'Arif Budiman',
                'nim' => '2300018015',
                'prodi' => 'Sistem Informasi',
                'semester' => 4,
                'is_active' => true,
                'bio' => 'Full-stack PHP/Laravel dan React developer yang senang belajar teknologi baru.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Tersedia hampir setiap malam kerja untuk pengerjaan backend maupun frontend.',
                'experience' => 'Pengembang sistem informasi UMKM binaan kampus 2025.',
                'portfolio_url' => 'https://github.com/arifbudiman-demo',
                'skills' => [
                    'Laravel' => SkillLevel::INTERMEDIATE,
                    'PHP' => SkillLevel::ADVANCED,
                    'Tailwind CSS' => SkillLevel::INTERMEDIATE,
                    'Vue.js' => SkillLevel::INTERMEDIATE,
                    'PostgreSQL' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['Web Development', 'EdTech', 'Business & Startup', 'Software Engineering'],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::TUESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                ],
            ],
            [
                // Status NOT_AVAILABLE untuk uji filter rekomendasi & undangan (BR-07 / DEC-17)
                'email' => 'mahasiswa16@teammatch.ac.id',
                'name' => 'Tania Larasati',
                'nim' => '2300018016',
                'prodi' => 'Ilmu Komputer',
                'semester' => 7,
                'is_active' => true,
                'bio' => 'Mobile & backend developer, saat ini sedang fokus magang industri penuh waktu.',
                'availability_status' => AvailabilityStatus::NOT_AVAILABLE,
                'availability_description' => 'Sementara tidak menerima ajakan lomba selama masa magang semester 7.',
                'experience' => 'Juara 2 Mobile Innovation Challenge 2024.',
                'portfolio_url' => 'https://github.com/tanialarasati-demo',
                'skills' => [
                    'React Native' => SkillLevel::ADVANCED,
                    'TypeScript' => SkillLevel::ADVANCED,
                    'Node.js' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['Mobile Development', 'Software Engineering'],
                'availabilities' => [
                    ['day' => DayOfWeek::SUNDAY, 'start_time' => '10:00:00', 'end_time' => '12:00:00'],
                ],
            ],
            [
                // Profil sengaja belum lengkap (< 70%, persis 50%) untuk uji Profile Guard
                'email' => 'mahasiswa17@teammatch.ac.id',
                'name' => 'Rendy Setiawan',
                'nim' => '2300018017',
                'prodi' => 'Teknologi Informasi',
                'semester' => 2,
                'is_active' => true,
                'bio' => null,
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => null,
                'experience' => null,
                'portfolio_url' => null,
                'skills' => [],
                'interests' => ['Web Development', 'Game & Multimedia'],
                'availabilities' => [],
            ],
            [
                // Akun non-aktif untuk uji Panel Admin (User Management)
                'email' => 'mahasiswa18@teammatch.ac.id',
                'name' => 'Yusuf Al-Farizi',
                'nim' => '2300018018',
                'prodi' => 'Teknik Komputer',
                'semester' => 8,
                'is_active' => false,
                'bio' => 'Mahasiswa tingkat akhir yang sedang cuti akademik.',
                'availability_status' => AvailabilityStatus::NOT_AVAILABLE,
                'availability_description' => 'Akun dinonaktifkan sementara selama cuti akademik.',
                'experience' => 'Peserta KMIPN 2024.',
                'portfolio_url' => null,
                'skills' => [
                    'Docker' => SkillLevel::INTERMEDIATE,
                    'Linux & CI/CD' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['Cybersecurity'],
                'availabilities' => [],
            ],
            [
                'email' => 'mahasiswa19@teammatch.ac.id',
                'name' => 'Farhan Hidayat',
                'nim' => '2300018019',
                'prodi' => 'Teknik Informatika',
                'semester' => 6,
                'is_active' => true,
                'bio' => 'Backend engineer Go & Laravel dengan pengalaman membangun microservices berlatensi rendah.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Tersedia malam hari Senin–Kamis dan akhir pekan untuk sprint pengembangan API.',
                'experience' => 'Juara 3 COMPFEST Software Engineering 2025.',
                'portfolio_url' => 'https://github.com/farhanhidayat-demo',
                'skills' => [
                    'Go' => SkillLevel::ADVANCED,
                    'PostgreSQL' => SkillLevel::ADVANCED,
                    'Docker' => SkillLevel::INTERMEDIATE,
                    'REST API' => SkillLevel::ADVANCED,
                ],
                'interests' => ['Software Engineering', 'HealthTech', 'Web Development'],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY, 'start_time' => '19:00:00', 'end_time' => '21:30:00'],
                    ['day' => DayOfWeek::WEDNESDAY, 'start_time' => '19:00:00', 'end_time' => '21:30:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '10:00:00', 'end_time' => '13:00:00'],
                ],
            ],
            [
                'email' => 'mahasiswa20@teammatch.ac.id',
                'name' => 'Clarissa Amanda Putri',
                'nim' => '2300018020',
                'prodi' => 'Sistem Informasi',
                'semester' => 5,
                'is_active' => true,
                'bio' => 'UI/UX designer & product researcher yang gemar merancang prototipe inklusif berbasis riset pengguna.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Fleksibel untuk sesi design critique daring pada sore dan malam hari.',
                'experience' => 'Finalis UX Indonesia Designathon 2025.',
                'portfolio_url' => 'https://dribbble.com/clarissaamanda-demo',
                'skills' => [
                    'Figma' => SkillLevel::ADVANCED,
                    'UI/UX Research' => SkillLevel::ADVANCED,
                    'Design System' => SkillLevel::INTERMEDIATE,
                    'Public Speaking' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['UI/UX Design', 'Business & Startup', 'HealthTech'],
                'availabilities' => [
                    ['day' => DayOfWeek::TUESDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '13:00:00', 'end_time' => '16:00:00'],
                ],
            ],
            [
                'email' => 'mahasiswa21@teammatch.ac.id',
                'name' => 'Rendy Saputra',
                'nim' => '2300018021',
                'prodi' => 'Teknik Komputer',
                'semester' => 6,
                'is_active' => true,
                'bio' => 'Embedded systems & IoT builder untuk solusi pemantauan energi bersih dan kampus hijau.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Aktif di lab elektronika pada siang hari dan siap diskusi daring malam hari.',
                'experience' => 'Juara 2 GreenTech IoT Challenge 2025.',
                'portfolio_url' => 'https://github.com/rendysaputra-demo',
                'skills' => [
                    'Arduino & ESP32' => SkillLevel::ADVANCED,
                    'Python' => SkillLevel::INTERMEDIATE,
                    'Linux & CI/CD' => SkillLevel::INTERMEDIATE,
                    'Cybersecurity' => SkillLevel::BEGINNER,
                ],
                'interests' => ['Internet of Things', 'Sustainability & GreenTech', 'Smart Agriculture'],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::FRIDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SUNDAY, 'start_time' => '09:00:00', 'end_time' => '12:00:00'],
                ],
            ],
            [
                'email' => 'mahasiswa22@teammatch.ac.id',
                'name' => 'Tiara Kusuma Dewi',
                'nim' => '2300018022',
                'prodi' => 'Sains Data',
                'semester' => 4,
                'is_active' => true,
                'bio' => 'Data scientist muda yang fokus pada time-series forecasting, visualisasi data, dan penulisan ilmiah.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Terbuka untuk eksplorasi dataset dan riset kompetitif sepanjang minggu.',
                'experience' => 'Semifinalis Satria Data 2025 Divisi Big Data.',
                'portfolio_url' => 'https://github.com/tiarakusuma-demo',
                'skills' => [
                    'Python' => SkillLevel::ADVANCED,
                    'Data Science' => SkillLevel::ADVANCED,
                    'Machine Learning' => SkillLevel::INTERMEDIATE,
                    'Scientific Writing' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['Data Science', 'Artificial Intelligence', 'HealthTech'],
                'availabilities' => [
                    ['day' => DayOfWeek::TUESDAY, 'start_time' => '19:00:00', 'end_time' => '21:30:00'],
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '19:00:00', 'end_time' => '21:30:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '09:00:00', 'end_time' => '12:00:00'],
                ],
            ],
            [
                'email' => 'mahasiswa23@teammatch.ac.id',
                'name' => 'Ilham Pratama',
                'nim' => '2300018023',
                'prodi' => 'Teknik Informatika',
                'semester' => 7,
                'is_active' => true,
                'bio' => 'Mobile app developer spesialis Flutter & Kotlin dengan fokus pada performa animasi dan offline sync.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Siap kolaborasi intensif menjelang tenggat demo aplikasi.',
                'experience' => 'Juara 1 Hology Mobile App 2025.',
                'portfolio_url' => 'https://github.com/ilhampratama-demo',
                'skills' => [
                    'Flutter' => SkillLevel::ADVANCED,
                    'Kotlin' => SkillLevel::ADVANCED,
                    'React Native' => SkillLevel::INTERMEDIATE,
                    'REST API' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['Mobile Development', 'Game & Multimedia', 'Business & Startup'],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::WEDNESDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SUNDAY, 'start_time' => '13:00:00', 'end_time' => '16:00:00'],
                ],
            ],
            [
                'email' => 'mahasiswa24@teammatch.ac.id',
                'name' => 'Nadya Salsabila',
                'nim' => '2300018024',
                'prodi' => 'Desain Komunikasi Visual',
                'semester' => 5,
                'is_active' => true,
                'bio' => 'Visual designer & frontend stylist yang menggabungkan ilustrasi interaktif dengan Tailwind CSS.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Tersedia sore dan malam untuk penyusunan aset UI dan prototyping.',
                'experience' => 'Desainer UI untuk 2 game edukasi kampus.',
                'portfolio_url' => 'https://behance.net/nadyasalsabila-demo',
                'skills' => [
                    'Figma' => SkillLevel::ADVANCED,
                    'Design System' => SkillLevel::ADVANCED,
                    'Tailwind CSS' => SkillLevel::INTERMEDIATE,
                    'Vue.js' => SkillLevel::BEGINNER,
                ],
                'interests' => ['Game & Multimedia', 'UI/UX Design', 'EdTech'],
                'availabilities' => [
                    ['day' => DayOfWeek::TUESDAY, 'start_time' => '18:00:00', 'end_time' => '20:30:00'],
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '18:00:00', 'end_time' => '20:30:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '10:00:00', 'end_time' => '13:00:00'],
                ],
            ],
            [
                'email' => 'mahasiswa25@teammatch.ac.id',
                'name' => 'Bima Arya Wijaya',
                'nim' => '2300018025',
                'prodi' => 'Teknik Industri',
                'semester' => 6,
                'is_active' => true,
                'bio' => 'Business analyst & product strategist yang fokus pada validasi pasar, model bisnis, dan pitching.',
                'availability_status' => AvailabilityStatus::LIMITED,
                'availability_description' => 'Tersedia malam hari Selasa, Kamis, dan akhir pekan.',
                'experience' => 'Juara 2 KMI Expo Bisnis Digital 2025.',
                'portfolio_url' => 'https://linkedin.com/in/bimaaryawijaya-demo',
                'skills' => [
                    'Business Analysis' => SkillLevel::ADVANCED,
                    'Public Speaking' => SkillLevel::ADVANCED,
                    'Data Science' => SkillLevel::INTERMEDIATE,
                    'Scientific Writing' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['Business & Startup', 'FinTech', 'Sustainability & GreenTech'],
                'availabilities' => [
                    ['day' => DayOfWeek::TUESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '14:00:00', 'end_time' => '17:00:00'],
                ],
            ],
            [
                'email' => 'mahasiswa26@teammatch.ac.id',
                'name' => 'Sekar Ayu Wulandari',
                'nim' => '2300018026',
                'prodi' => 'Ilmu Komputer',
                'semester' => 4,
                'is_active' => true,
                'bio' => 'Frontend developer React & Next.js yang peduli aksesibilitas dan performa Core Web Vitals.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Fleksibel untuk pair programming daring setiap malam kerja.',
                'experience' => 'Kontributor portal akademik mahasiswa & peserta COMPFEST 2025.',
                'portfolio_url' => 'https://github.com/sekarayu-demo',
                'skills' => [
                    'React' => SkillLevel::ADVANCED,
                    'Next.js' => SkillLevel::INTERMEDIATE,
                    'TypeScript' => SkillLevel::INTERMEDIATE,
                    'Tailwind CSS' => SkillLevel::ADVANCED,
                ],
                'interests' => ['Web Development', 'Sustainability & GreenTech', 'FinTech'],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY, 'start_time' => '19:00:00', 'end_time' => '21:30:00'],
                    ['day' => DayOfWeek::WEDNESDAY, 'start_time' => '19:00:00', 'end_time' => '21:30:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '09:30:00', 'end_time' => '12:30:00'],
                ],
            ],
            [
                'email' => 'mahasiswa27@teammatch.ac.id',
                'name' => 'Fajar Ramadhan',
                'nim' => '2300018027',
                'prodi' => 'Teknik Informatika',
                'semester' => 5,
                'is_active' => true,
                'bio' => 'Fullstack Laravel & Vue.js developer yang terbiasa membangun sistem manajemen berbasis web.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Siap ikut hackathon akhir pekan maupun pengembangan jangka menengah.',
                'experience' => 'Finalis Hackathon Kampus 2025.',
                'portfolio_url' => 'https://github.com/fajarramadhan-demo',
                'skills' => [
                    'Laravel' => SkillLevel::ADVANCED,
                    'PHP' => SkillLevel::ADVANCED,
                    'Vue.js' => SkillLevel::INTERMEDIATE,
                    'PostgreSQL' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['Software Engineering', 'Web Development', 'FinTech'],
                'availabilities' => [
                    ['day' => DayOfWeek::TUESDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '18:30:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SUNDAY, 'start_time' => '10:00:00', 'end_time' => '13:00:00'],
                ],
            ],
            [
                'email' => 'mahasiswa28@teammatch.ac.id',
                'name' => 'Larasati Dewi',
                'nim' => '2300018028',
                'prodi' => 'Statistika',
                'semester' => 6,
                'is_active' => true,
                'bio' => 'Peneliti statistika terapan dan NLP untuk analisis sentimen serta pemodelan prediktif.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => 'Tersedia untuk eksperimen data malam hari dan review paper akhir pekan.',
                'experience' => 'Finalis COMPFEST Data Analytics 2025.',
                'portfolio_url' => 'https://github.com/larasatidewi-demo',
                'skills' => [
                    'Python' => SkillLevel::ADVANCED,
                    'Data Science' => SkillLevel::ADVANCED,
                    'NLP' => SkillLevel::INTERMEDIATE,
                    'Machine Learning' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['Data Science', 'Artificial Intelligence', 'FinTech'],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::WEDNESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '13:00:00', 'end_time' => '16:00:00'],
                ],
            ],
            [
                'email' => 'mahasiswa29@teammatch.ac.id',
                'name' => 'Gilang Mahendra',
                'nim' => '2300018029',
                'prodi' => 'Sistem Informasi',
                'semester' => 3,
                'is_active' => true,
                'bio' => null,
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'availability_description' => null,
                'experience' => null,
                'portfolio_url' => null,
                'skills' => [
                    'PHP' => SkillLevel::BEGINNER,
                ],
                'interests' => [],
                'availabilities' => [],
            ],
            [
                'email' => 'mahasiswa30@teammatch.ac.id',
                'name' => 'Hendri Kusnadi',
                'nim' => '2300018030',
                'prodi' => 'Teknik Elektro',
                'semester' => 8,
                'is_active' => false,
                'bio' => 'Alumni magang industri yang akunnya dinonaktifkan setelah selesai studi.',
                'availability_status' => AvailabilityStatus::NOT_AVAILABLE,
                'availability_description' => 'Akun tidak aktif.',
                'experience' => 'Peserta Kontes Robot Indonesia 2024.',
                'portfolio_url' => null,
                'skills' => [
                    'Arduino & ESP32' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['Internet of Things'],
                'availabilities' => [],
            ],
        ];

        foreach ($students as $item) {
            $student = User::query()->firstOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'password' => $defaultPassword,
                    'role' => UserRole::STUDENT,
                    'is_active' => $item['is_active'],
                    'email_verified_at' => now(),
                ]
            );

            $student->fill([
                'name' => $item['name'],
                'role' => UserRole::STUDENT,
                'is_active' => $item['is_active'],
            ]);

            if ($student->isDirty()) {
                $student->save();
            }

            StudentProfile::query()->updateOrCreate(
                ['user_id' => $student->id],
                [
                    'nim' => $item['nim'],
                    'prodi' => $item['prodi'],
                    'semester' => $item['semester'],
                    'bio' => $item['bio'],
                    'availability_status' => $item['availability_status'],
                    'availability_description' => $item['availability_description'],
                    'experience' => $item['experience'],
                    'portfolio_url' => $item['portfolio_url'],
                ]
            );

            $skillSync = [];
            foreach ($item['skills'] as $skillName => $level) {
                if (isset($skillsByName[$skillName])) {
                    $skillSync[$skillsByName[$skillName]] = ['level' => $level->value];
                }
            }
            $student->skills()->sync($skillSync);

            $interestIds = collect($item['interests'])
                ->map(fn (string $name) => $interestsByName[$name] ?? null)
                ->filter()
                ->values()
                ->all();
            $student->interests()->sync($interestIds);

            Availability::query()->where('user_id', $student->id)->delete();
            foreach ($item['availabilities'] as $slot) {
                Availability::query()->create([
                    'user_id' => $student->id,
                    'day' => $slot['day'],
                    'start_time' => $slot['start_time'],
                    'end_time' => $slot['end_time'],
                ]);
            }

            $completionService->recalculateAndSave($student);
        }
    }
}
