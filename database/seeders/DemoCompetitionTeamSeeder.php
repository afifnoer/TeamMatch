<?php

namespace Database\Seeders;

use App\Enums\CompetitionStatus;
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
use Illuminate\Support\Str;

class DemoCompetitionTeamSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@teammatch.ac.id')->firstOrFail();
        $dosen1 = User::query()->where('email', 'dosen1@teammatch.ac.id')->firstOrFail();
        $student1 = User::query()->where('email', 'mahasiswa1@teammatch.ac.id')->firstOrFail();
        $student2 = User::query()->where('email', 'mahasiswa2@teammatch.ac.id')->firstOrFail();
        $student3 = User::query()->where('email', 'mahasiswa3@teammatch.ac.id')->firstOrFail();
        $student4 = User::query()->where('email', 'mahasiswa4@teammatch.ac.id')->firstOrFail();

        $skillsByName = Skill::query()->pluck('id', 'name');
        $interestsByName = Interest::query()->pluck('id', 'name');
        $nowUtc = CarbonImmutable::now('UTC');

        $competitionsData = [
            [
                'created_by' => $admin->id,
                'name' => 'GEMASTIK 2026 — Pengembangan Perangkat Lunak',
                'organizer' => 'Puspresnas Kemendikbudristek',
                'description' => 'Pagelaran Mahasiswa Nasional Bidang Teknologi Informasi dan Komunikasi untuk pengembangan solusi perangkat lunak inovatif.',
                'competition_type' => 'Nasional',
                'registration_end' => $nowUtc->addDays(2)->setTime(16, 59),
                'location' => 'Online & Final Luring Nasional',
                'guide_url' => 'https://gemastik.kemdikbud.go.id/panduan-2026',
                'normalized_guide_url' => 'gemastik.kemdikbud.go.id/panduan-2026',
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $admin->id,
                'name' => 'PKM-KC 2026 — Program Kreativitas Mahasiswa Karsa Cipta',
                'organizer' => 'Belmawa Kemendikbudristek',
                'description' => 'Kompetisi penciptaan karya fungsional berbasis karsa dan nalar mahasiswa di berbagai bidang keilmuan.',
                'competition_type' => 'Nasional',
                'registration_end' => $nowUtc->addDays(9)->setTime(16, 59),
                'location' => 'Nasional (Simbelmawa)',
                'guide_url' => 'https://simbelmawa.kemdikbud.go.id/pkm-kc-2026',
                'normalized_guide_url' => 'simbelmawa.kemdikbud.go.id/pkm-kc-2026',
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $dosen1->id,
                'name' => 'LIDM 2026 — Inovasi Teknologi Digital Pendidikan',
                'organizer' => 'Puspresnas Kemendikbudristek',
                'description' => 'Lomba Inovasi Digital Mahasiswa yang berfokus pada pengembangan platform pembelajaran interaktif.',
                'competition_type' => 'Nasional',
                'registration_end' => $nowUtc->addDays(14)->setTime(16, 59),
                'location' => 'Online / Nasional',
                'guide_url' => 'https://lidm.kemdikbud.go.id/2026',
                'normalized_guide_url' => 'lidm.kemdikbud.go.id/2026',
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $dosen1->id,
                'name' => 'National AI Challenge 2026',
                'organizer' => 'Asosiasi Riset Kecerdasan Buatan Indonesia',
                'description' => 'Tantangan pengembangan model kecerdasan buatan terapan untuk bidang kesehatan, pendidikan, dan industri.',
                'competition_type' => 'Hackathon',
                'registration_end' => $nowUtc->addDays(21)->setTime(16, 59),
                'location' => 'Hybrid (Jakarta & Online)',
                'guide_url' => null,
                'normalized_guide_url' => null,
                'is_verified' => true,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $student1->id,
                'name' => 'COMPFEST 2026 — Software Engineering Competition',
                'organizer' => 'Fasilkom Universitas Indonesia',
                'description' => 'Kompetisi rekayasa perangkat lunak mahasiswa tingkat nasional dengan studi kasus industri nyata.',
                'competition_type' => 'Nasional',
                'registration_end' => $nowUtc->addDays(17)->setTime(16, 59),
                'location' => 'Depok & Online',
                'guide_url' => null,
                'normalized_guide_url' => null,
                'is_verified' => false,
                'status' => CompetitionStatus::OPEN,
            ],
            [
                'created_by' => $admin->id,
                'name' => 'GEMASTIK 2025 — Arsip Tahun Lalu',
                'organizer' => 'Puspresnas Kemendikbudristek',
                'description' => 'Arsip kompetisi GEMASTIK tahun 2025 yang pendaftarannya telah ditutup.',
                'competition_type' => 'Nasional',
                'registration_end' => $nowUtc->subDays(45)->setTime(16, 59),
                'location' => 'Nasional',
                'guide_url' => null,
                'normalized_guide_url' => null,
                'is_verified' => true,
                'status' => CompetitionStatus::CLOSED,
            ],
        ];

        $competitions = [];
        foreach ($competitionsData as $item) {
            $normalizedName = Str::of($item['name'])
                ->lower()
                ->replaceMatches('/[^a-z0-9\s]/', ' ')
                ->squish()
                ->toString();

            $competitions[$item['name']] = Competition::query()->updateOrCreate(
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
                    'normalized_guide_url' => $item['normalized_guide_url'],
                    'is_verified' => $item['is_verified'],
                ]
            );
        }

        $teamsData = [
            [
                'competition' => $competitions['GEMASTIK 2026 — Pengembangan Perangkat Lunak'],
                'leader' => $student1,
                'advisor' => $dosen1,
                'name' => 'Tim Garuda AI',
                'description' => 'Membangun aplikasi rekomendasi adaptif berbasis Laravel & Machine Learning untuk GEMASTIK 2026.',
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
                        'description' => 'Membangun antarmuka dashboard interaktif menggunakan React/Tailwind.',
                        'quota' => 1,
                        'skills' => ['React', 'Tailwind CSS'],
                    ],
                    [
                        'role_name' => 'ML Engineer',
                        'description' => 'Merancang model analitik dan integrasi API Python.',
                        'quota' => 1,
                        'skills' => ['Python', 'Machine Learning'],
                    ],
                ],
            ],
            [
                'competition' => $competitions['PKM-KC 2026 — Program Kreativitas Mahasiswa Karsa Cipta'],
                'leader' => $student2,
                'advisor' => null,
                'name' => 'Tim Karsa Nusantara',
                'description' => 'Pengembangan purwarupa sistem monitoring cerdas untuk mendukung UMKM lokal.',
                'min_members' => 3,
                'max_members' => 5,
                'status' => TeamStatus::OPEN,
                'interests' => ['Web Development', 'UI/UX Design', 'Business & Startup'],
                'availabilities' => [
                    ['day' => DayOfWeek::THURSDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '10:00:00', 'end_time' => '12:30:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Backend Developer',
                        'description' => 'Mengelola API, database PostgreSQL, dan autentikasi.',
                        'quota' => 1,
                        'skills' => ['Laravel', 'PostgreSQL'],
                    ],
                    [
                        'role_name' => 'UI/UX Designer',
                        'description' => 'Merancang wireframe dan prototipe aplikasi di Figma.',
                        'quota' => 1,
                        'skills' => ['Figma', 'UI/UX Research'],
                    ],
                ],
            ],
            [
                'competition' => $competitions['LIDM 2026 — Inovasi Teknologi Digital Pendidikan'],
                'leader' => $student4,
                'advisor' => null,
                'name' => 'Tim EduCraft',
                'description' => 'Platform pembelajaran gamifikasi untuk meningkatkan literasi digital siswa SMA.',
                'min_members' => 2,
                'max_members' => 4,
                'status' => TeamStatus::OPEN,
                'interests' => ['EdTech', 'UI/UX Design', 'Web Development'],
                'availabilities' => [
                    ['day' => DayOfWeek::TUESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Fullstack Developer',
                        'description' => 'Mengembangkan platform web pembelajaran interaktif.',
                        'quota' => 1,
                        'skills' => ['Laravel', 'Tailwind CSS'],
                    ],
                ],
            ],
            [
                'competition' => $competitions['National AI Challenge 2026'],
                'leader' => $student3,
                'advisor' => $dosen1,
                'name' => 'Tim VisionAI',
                'description' => 'Deteksi dini penyakit tanaman berbasis Computer Vision untuk pertanian presisi.',
                'min_members' => 2,
                'max_members' => 3,
                'status' => TeamStatus::OPEN,
                'interests' => ['Artificial Intelligence', 'Data Science', 'HealthTech'],
                'availabilities' => [
                    ['day' => DayOfWeek::WEDNESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SUNDAY, 'start_time' => '14:00:00', 'end_time' => '16:30:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Backend & Deployment',
                        'description' => 'Menyajikan layanan inferensi model ke aplikasi web.',
                        'quota' => 1,
                        'skills' => ['Python', 'Docker'],
                    ],
                ],
            ],
        ];

        foreach ($teamsData as $item) {
            $team = Team::query()->updateOrCreate(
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

            // Ketua tim otomatis terdaftar sebagai anggota aktif pertama (BR-02)
            TeamMember::query()->updateOrCreate(
                [
                    'team_id' => $team->id,
                    'user_id' => $item['leader']->id,
                ],
                [
                    'competition_id' => $item['competition']->id,
                    'team_requirement_id' => null,
                    'role_name' => 'Leader',
                    'status' => TeamMemberStatus::ACTIVE,
                    'joined_at' => now(),
                ]
            );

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

            // Kebutuhan posisi & skill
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
            }

            // Ruang chat tim + peserta ketua (dan dosen bila ada)
            $conversation = Conversation::query()->firstOrCreate(
                ['team_id' => $team->id],
                ['competition_id' => $item['competition']->id]
            );

            ConversationMember::query()->firstOrCreate(
                [
                    'conversation_id' => $conversation->id,
                    'user_id' => $item['leader']->id,
                ],
                [
                    'joined_at' => now(),
                    'last_read_at' => now(),
                ]
            );

            if ($item['advisor'] !== null) {
                ConversationMember::query()->firstOrCreate(
                    [
                        'conversation_id' => $conversation->id,
                        'user_id' => $item['advisor']->id,
                    ],
                    [
                        'joined_at' => now(),
                        'last_read_at' => now(),
                    ]
                );
            }

            if ($conversation->messages()->count() === 0) {
                Message::query()->create([
                    'conversation_id' => $conversation->id,
                    'sender_id' => $item['leader']->id,
                    'message' => "Selamat datang di ruang diskusi {$team->name}! Mari mulai menyusun rencana persiapan lomba.",
                ]);
            }
        }
    }
}
