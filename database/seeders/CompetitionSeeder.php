<?php

namespace Database\Seeders;

use App\Enums\CompetitionStatus;
use App\Models\Competition;
use App\Models\User;
use App\Services\CompetitionDuplicateService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class CompetitionSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@teammatch.ac.id')->firstOrFail();
        $dosen1 = User::query()->where('email', 'dosen1@teammatch.ac.id')->firstOrFail();
        $dosen2 = User::query()->where('email', 'dosen2@teammatch.ac.id')->firstOrFail();
        $dosen4 = User::query()->where('email', 'dosen4@teammatch.ac.id')->firstOrFail();
        $dosen5 = User::query()->where('email', 'dosen5@teammatch.ac.id')->firstOrFail();
        $dosen6 = User::query()->where('email', 'dosen6@teammatch.ac.id')->firstOrFail();
        $student1 = User::query()->where('email', 'mahasiswa1@teammatch.ac.id')->firstOrFail();
        $student4 = User::query()->where('email', 'mahasiswa4@teammatch.ac.id')->firstOrFail();

        $duplicateService = app(CompetitionDuplicateService::class);
        $todayUtc = CarbonImmutable::now('UTC')->startOfDay();

        // 12 Lomba realistis: 10 OPEN (8 terverifikasi, 2 menunggu verifikasi) + 2 CLOSED (arsip)
        $competitionsData = [
            [
                'created_by' => $admin->id,
                'name' => 'GEMASTIK 2026 — Pengembangan Perangkat Lunak',
                'organizer' => 'Puspresnas Kemendikbudristek',
                'description' => 'Pagelaran Mahasiswa Nasional Bidang Teknologi Informasi dan Komunikasi untuk pengembangan solusi perangkat lunak inovatif berdampak luas.',
                'competition_type' => 'Nasional',
                'registration_end' => $todayUtc->addDays(4)->setTime(16, 59),
                'location' => 'Online & Final Luring Nasional',
                'guide_url' => 'https://gemastik.kemdikbud.go.id/panduan-2026',
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $admin->id,
                'name' => 'PKM-KC 2026 — Program Kreativitas Mahasiswa Karsa Cipta',
                'organizer' => 'Belmawa Kemendikbudristek',
                'description' => 'Kompetisi penciptaan karya fungsional berbasis karsa dan nalar mahasiswa di berbagai bidang teknologi, sosial, dan industri.',
                'competition_type' => 'Nasional',
                'registration_end' => $todayUtc->addDays(9)->setTime(16, 59),
                'location' => 'Nasional (Simbelmawa)',
                'guide_url' => 'https://simbelmawa.kemdikbud.go.id/pkm-kc-2026',
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $dosen1->id,
                'name' => 'LIDM 2026 — Inovasi Teknologi Digital Pendidikan',
                'organizer' => 'Puspresnas Kemendikbudristek',
                'description' => 'Lomba Inovasi Digital Mahasiswa yang berfokus pada pengembangan platform pembelajaran interaktif dan inklusif.',
                'competition_type' => 'Nasional',
                'registration_end' => $todayUtc->addDays(14)->setTime(16, 59),
                'location' => 'Online / Nasional',
                'guide_url' => 'https://lidm.kemdikbud.go.id/2026',
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $dosen1->id,
                'name' => 'National AI Challenge 2026',
                'organizer' => 'Asosiasi Riset Kecerdasan Buatan Indonesia',
                'description' => 'Tantangan pengembangan model kecerdasan buatan terapan untuk bidang kesehatan, pertanian presisi, pendidikan, dan industri.',
                'competition_type' => 'Hackathon',
                'registration_end' => $todayUtc->addDays(21)->setTime(16, 59),
                'location' => 'Hybrid (Jakarta & Online)',
                'guide_url' => 'https://ai-challenge.id/2026/guidebook',
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $student1->id,
                'name' => 'COMPFEST 2026 — Software Engineering Competition',
                'organizer' => 'Fasilkom Universitas Indonesia',
                'description' => 'Kompetisi rekayasa perangkat lunak mahasiswa tingkat nasional dengan studi kasus industri nyata dan sesi mentoring.',
                'competition_type' => 'Nasional',
                'registration_end' => $todayUtc->addDays(17)->setTime(16, 59),
                'location' => 'Depok & Online',
                'guide_url' => 'https://compfest.id/competitions/software-engineering-2026',
                'is_verified' => false,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $dosen6->id,
                'name' => 'KMIPN 2026 — Keamanan Siber & Capture The Flag',
                'organizer' => 'Bakorma Politeknik & Perguruan Tinggi Indonesia',
                'description' => 'Kompetisi Mahasiswa Informatika Nasional bidang keamanan siber, pengujian penetrasi, dan respons insiden.',
                'competition_type' => 'Nasional',
                'registration_end' => $todayUtc->addDays(12)->setTime(16, 59),
                'location' => 'Surabaya & Online',
                'guide_url' => 'https://kmipn.ac.id/2026/cybersecurity',
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $dosen4->id,
                'name' => 'ASEAN Smart Agri-IoT Innovation 2026',
                'organizer' => 'ASEAN University Innovation Network',
                'description' => 'Kompetisi internasional solusi Internet of Things dan analitik sensor untuk pertanian cerdas serta ketahanan pangan.',
                'competition_type' => 'Internasional',
                'registration_end' => $todayUtc->addDays(28)->setTime(16, 59),
                'location' => 'Hybrid (Singapura & Online)',
                'guide_url' => 'https://auin-agriiot.org/2026/rules',
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $dosen2->id,
                'name' => 'Garuda FinTech Hackathon 2026',
                'organizer' => 'Asosiasi FinTech & Perbankan Digital Indonesia',
                'description' => 'Hackathon 48 jam membangun inovasi pembayaran inklusif, credit scoring UMKM, dan literasi keuangan digital.',
                'competition_type' => 'Hackathon',
                'registration_end' => $todayUtc->addDays(6)->setTime(16, 59),
                'location' => 'Bandung & Online',
                'guide_url' => 'https://garudafintech.id/hackathon-2026',
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $dosen5->id,
                'name' => 'PKM-PI 2026 — Penerapan IPTEK untuk UMKM',
                'organizer' => 'Belmawa Kemendikbudristek',
                'description' => 'Program Kreativitas Mahasiswa bidang Penerapan IPTEK yang berfokus pada solusi tepat guna bagi mitra UMKM dan komunitas.',
                'competition_type' => 'Riset & Karya Ilmiah',
                'registration_end' => $todayUtc->addDays(19)->setTime(16, 59),
                'location' => 'Nasional (Simbelmawa)',
                'guide_url' => 'https://simbelmawa.kemdikbud.go.id/pkm-pi-2026',
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $student4->id,
                'name' => 'UX Indonesia Student Designathon 2026',
                'organizer' => 'Komunitas UX Indonesia',
                'description' => 'Kompetisi desain pengalaman pengguna bagi mahasiswa untuk merancang produk digital yang aksesibel dan teruji.',
                'competition_type' => 'Desain & Multimedia',
                'registration_end' => $todayUtc->addDays(15)->setTime(16, 59),
                'location' => 'Online',
                'guide_url' => null,
                'is_verified' => false,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $dosen5->id,
                'name' => 'Satria Data 2026 — Big Data Challenge',
                'organizer' => 'Puspresnas Kemendikbudristek',
                'description' => 'Kompetisi statistika dan sains data nasional untuk memecahkan persoalan nyata berbasis analitik prediktif dan machine learning.',
                'competition_type' => 'Riset & Karya Ilmiah',
                'registration_end' => $todayUtc->addDays(2)->setTime(16, 59),
                'location' => 'Online & Final Luring',
                'guide_url' => 'https://satriadata.kemdikbud.go.id/2026',
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $admin->id,
                'name' => 'Hology 2026 — Game & Mobile App Innovation',
                'organizer' => 'FILKOM Universitas Brawijaya',
                'description' => 'Kompetisi inovasi aplikasi mobile dan game edukatif untuk mahasiswa seluruh Indonesia dengan sesi demo produk.',
                'competition_type' => 'Nasional',
                'registration_end' => $todayUtc->addDays(11)->setTime(16, 59),
                'location' => 'Malang & Online',
                'guide_url' => 'https://hology.ub.ac.id/2026',
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $dosen2->id,
                'name' => 'KMI Expo 2026 — Digital Startup Business Plan',
                'organizer' => 'Belmawa Kemendikbudristek',
                'description' => 'Kewirausahaan Mahasiswa Indonesia kategori bisnis digital, validasi pasar, dan pitching di hadapan investor.',
                'competition_type' => 'Bisnis & Startup',
                'registration_end' => $todayUtc->addDays(24)->setTime(16, 59),
                'location' => 'Yogyakarta & Online',
                'guide_url' => 'https://kmiexpo.kemdikbud.go.id/2026',
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $dosen4->id,
                'name' => 'GreenTech Campus Challenge 2026',
                'organizer' => 'Koalisi Energi Bersih & Kampus Hijau',
                'description' => 'Tantangan inovasi teknologi ramah lingkungan untuk pengelolaan limbah, efisiensi energi, dan transportasi berkelanjutan.',
                'competition_type' => 'Hackathon',
                'registration_end' => $todayUtc->addDays(3)->setTime(16, 59),
                'location' => 'Hybrid (Bandung & Online)',
                'guide_url' => 'https://greentech-campus.id/2026',
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $dosen1->id,
                'name' => 'HealthTech Innovation Sprint 2026',
                'organizer' => 'Asosiasi Teknologi Kesehatan Digital',
                'description' => 'Kompetisi internasional pengembangan aplikasi kesehatan preventif, telemedicine, dan triase klinis berbasis AI.',
                'competition_type' => 'Internasional',
                'registration_end' => $todayUtc->addDays(32)->setTime(16, 59),
                'location' => 'Online (Asia-Pasifik)',
                'guide_url' => 'https://healthtech-sprint.org/2026',
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $student1->id,
                'name' => 'DevFest Student Cloud Hackathon 2026',
                'organizer' => 'Komunitas Developer Kampus Nusantara',
                'description' => 'Hackathon akhir pekan membangun layanan cloud-native dan otomasi CI/CD untuk aplikasi skala kampus.',
                'competition_type' => 'Hackathon',
                'registration_end' => $todayUtc->addDays(18)->setTime(16, 59),
                'location' => 'Online',
                'guide_url' => null,
                'is_verified' => false,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $admin->id,
                'name' => 'GEMASTIK 2025 — Arsip Tahun Lalu',
                'organizer' => 'Puspresnas Kemendikbudristek',
                'description' => 'Arsip kompetisi GEMASTIK tahun 2025 yang pendaftarannya telah ditutup.',
                'competition_type' => 'Nasional',
                'registration_end' => $todayUtc->subDays(45)->setTime(16, 59),
                'location' => 'Nasional',
                'guide_url' => null,
                'is_verified' => true,
                'status' => CompetitionStatus::CLOSED,
            ],
            [
                'created_by' => $admin->id,
                'name' => 'Campus Startup Pitching Cup 2025',
                'organizer' => 'Inkubator Bisnis Mahasiswa',
                'description' => 'Arsip kompetisi bisnis dan pitching startup mahasiswa tingkat kampus tahun 2025.',
                'competition_type' => 'Bisnis & Startup',
                'registration_end' => $todayUtc->subDays(30)->setTime(16, 59),
                'location' => 'Auditorium Kampus',
                'guide_url' => null,
                'is_verified' => true,
                'status' => CompetitionStatus::CLOSED,
            ],
            [
                'created_by' => $admin->id,
                'name' => 'COMPFEST 2025 — Arsip Data Analytics',
                'organizer' => 'Fasilkom Universitas Indonesia',
                'description' => 'Arsip kompetisi analitik data mahasiswa tingkat nasional tahun 2025.',
                'competition_type' => 'Riset & Karya Ilmiah',
                'registration_end' => $todayUtc->subDays(60)->setTime(16, 59),
                'location' => 'Depok & Online',
                'guide_url' => null,
                'is_verified' => true,
                'status' => CompetitionStatus::CLOSED,
            ],
            [
                'created_by' => $admin->id,
                'name' => 'LIDM 2025 — Arsip Inovasi Pembelajaran',
                'organizer' => 'Puspresnas Kemendikbudristek',
                'description' => 'Arsip kompetisi inovasi pembelajaran digital mahasiswa tingkat nasional tahun 2025.',
                'competition_type' => 'Nasional',
                'registration_end' => $todayUtc->subDays(75)->setTime(16, 59),
                'location' => 'Nasional',
                'guide_url' => null,
                'is_verified' => true,
                'status' => CompetitionStatus::CLOSED,
            ],
        ];

        foreach ($competitionsData as $item) {
            $normalizedName = $duplicateService->normalizeName($item['name']);
            $normalizedGuideUrl = $duplicateService->normalizeGuideUrl($item['guide_url']);

            $competition = Competition::query()->firstOrCreate(
                [
                    'normalized_name' => $normalizedName,
                    'status' => $item['status']->value,
                ],
                [
                    'created_by' => $item['created_by'],
                    'name' => $item['name'],
                    'organizer' => $item['organizer'],
                    'description' => $item['description'],
                    'competition_type' => $item['competition_type'],
                    'registration_end' => $item['registration_end'],
                    'location' => $item['location'],
                    'guide_url' => $item['guide_url'],
                    'normalized_guide_url' => $normalizedGuideUrl,
                    'is_verified' => $item['is_verified'],
                ]
            );

            $competition->fill([
                'name' => $item['name'],
                'organizer' => $item['organizer'],
                'description' => $item['description'],
                'competition_type' => $item['competition_type'],
                'location' => $item['location'],
                'guide_url' => $item['guide_url'],
                'normalized_guide_url' => $normalizedGuideUrl,
                'is_verified' => $item['is_verified'],
            ]);

            if ($competition->isDirty()) {
                $competition->save();
            }
        }
    }
}
