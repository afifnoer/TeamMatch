<?php

namespace Database\Seeders;

use App\Enums\AdvisingStatus;
use App\Enums\AvailabilityStatus;
use App\Enums\DayOfWeek;
use App\Enums\SkillLevel;
use App\Enums\UserRole;
use App\Models\Availability;
use App\Models\Interest;
use App\Models\LecturerProfile;
use App\Models\Skill;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = Hash::make('password');

        // 1 Admin
        User::query()->updateOrCreate(
            ['email' => 'admin@teammatch.ac.id'],
            [
                'name' => 'Admin TeamMatch',
                'password' => $defaultPassword,
                'role' => UserRole::ADMIN,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // 3 Dosen Pembimbing
        $lecturers = [
            [
                'email' => 'dosen1@teammatch.ac.id',
                'name' => 'Dr. Hendra Wijaya, M.Kom.',
                'prodi' => 'Teknik Informatika',
                'expertise' => 'Artificial Intelligence, Machine Learning, Computer Vision',
                'advising_status' => AdvisingStatus::AVAILABLE,
                'bio' => 'Pembina tim GEMASTIK bidang Data Mining & AI sejak 2021.',
            ],
            [
                'email' => 'dosen2@teammatch.ac.id',
                'name' => 'Siti Rahmawati, S.Kom., M.T.',
                'prodi' => 'Sistem Informasi',
                'expertise' => 'Software Engineering, Web Architecture, Product Design',
                'advising_status' => AdvisingStatus::AVAILABLE,
                'bio' => 'Dosen pengampu Rekayasa Perangkat Lunak dan pembimbing PKM-KC.',
            ],
            [
                'email' => 'dosen3@teammatch.ac.id',
                'name' => 'Dr. Bambang Santoso, M.Cs.',
                'prodi' => 'Ilmu Komputer',
                'expertise' => 'EdTech, UI/UX Research, Inovasi Digital Pendidikan',
                'advising_status' => AdvisingStatus::FULL,
                'bio' => 'Pembina tim LIDM dan riset inovasi pembelajaran digital.',
            ],
        ];

        foreach ($lecturers as $item) {
            $lecturer = User::query()->updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'password' => $defaultPassword,
                    'role' => UserRole::LECTURER,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            LecturerProfile::query()->updateOrCreate(
                ['user_id' => $lecturer->id],
                [
                    'prodi' => $item['prodi'],
                    'expertise' => $item['expertise'],
                    'advising_status' => $item['advising_status'],
                    'bio' => $item['bio'],
                ]
            );
        }

        // 5 Mahasiswa Demo
        $skillsByName = Skill::query()->pluck('id', 'name');
        $interestsByName = Interest::query()->pluck('id', 'name');

        $students = [
            [
                'email' => 'mahasiswa1@teammatch.ac.id',
                'name' => 'Nadia Putri Pratama',
                'nim' => '2300018001',
                'prodi' => 'Teknik Informatika',
                'semester' => 6,
                'bio' => 'Full-stack Laravel & PostgreSQL developer yang fokus pada produk berdampak sosial.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'experience' => 'Finalis GEMASTIK 2025 Divisi Pengembangan Perangkat Lunak.',
                'portfolio_url' => 'https://github.com/nadiapratama-demo',
                'profile_completion' => 95,
                'skills' => [
                    'Laravel' => SkillLevel::ADVANCED,
                    'PostgreSQL' => SkillLevel::ADVANCED,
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
                'bio' => 'Frontend engineer yang antusias membangun antarmuka interaktif dan responsif.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'experience' => 'Juara 2 Hackathon Kampus 2025.',
                'portfolio_url' => 'https://github.com/rakaaditya-demo',
                'profile_completion' => 90,
                'skills' => [
                    'React' => SkillLevel::ADVANCED,
                    'TypeScript' => SkillLevel::INTERMEDIATE,
                    'Tailwind CSS' => SkillLevel::ADVANCED,
                ],
                'interests' => ['Web Development', 'UI/UX Design', 'EdTech'],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY, 'start_time' => '19:00:00', 'end_time' => '21:30:00'],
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
                'bio' => 'Penggemar machine learning, NLP, dan analitik data untuk riset kompetisi.',
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'experience' => 'Asisten Laboratorium Data Science & AI.',
                'portfolio_url' => 'https://github.com/auliazahra-demo',
                'profile_completion' => 92,
                'skills' => [
                    'Python' => SkillLevel::ADVANCED,
                    'Machine Learning' => SkillLevel::ADVANCED,
                    'Data Science' => SkillLevel::INTERMEDIATE,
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
                'bio' => 'Product designer & UI/UX researcher dengan fokus pada design system dan usability.',
                'availability_status' => AvailabilityStatus::LIMITED,
                'experience' => 'Desainer UI/UX untuk 3 proyek aplikasi mahasiswa.',
                'portfolio_url' => 'https://behance.net/dimasarya-demo',
                'profile_completion' => 88,
                'skills' => [
                    'Figma' => SkillLevel::ADVANCED,
                    'UI/UX Research' => SkillLevel::ADVANCED,
                    'Business Analysis' => SkillLevel::INTERMEDIATE,
                ],
                'interests' => ['UI/UX Design', 'EdTech', 'Business & Startup'],
                'availabilities' => [
                    ['day' => DayOfWeek::TUESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
                    ['day' => DayOfWeek::SATURDAY, 'start_time' => '13:00:00', 'end_time' => '16:00:00'],
                ],
            ],
            [
                'email' => 'mahasiswa5@teammatch.ac.id',
                'name' => 'Fajar Ramadhan',
                'nim' => '2300018005',
                'prodi' => 'Rekayasa Perangkat Lunak',
                'semester' => 3,
                'bio' => null,
                'availability_status' => AvailabilityStatus::AVAILABLE,
                'experience' => null,
                'portfolio_url' => null,
                'profile_completion' => 55,
                'skills' => [
                    'PHP' => SkillLevel::BEGINNER,
                ],
                'interests' => ['Software Engineering'],
                'availabilities' => [],
            ],
        ];

        foreach ($students as $item) {
            $student = User::query()->updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'password' => $defaultPassword,
                    'role' => UserRole::STUDENT,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            StudentProfile::query()->updateOrCreate(
                ['user_id' => $student->id],
                [
                    'nim' => $item['nim'],
                    'prodi' => $item['prodi'],
                    'semester' => $item['semester'],
                    'bio' => $item['bio'],
                    'availability_status' => $item['availability_status'],
                    'availability_description' => 'Terbuka untuk diskusi daring maupun luring di kampus.',
                    'experience' => $item['experience'],
                    'portfolio_url' => $item['portfolio_url'],
                    'profile_completion' => $item['profile_completion'],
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
        }
    }
}
