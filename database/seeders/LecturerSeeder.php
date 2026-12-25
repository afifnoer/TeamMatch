<?php

namespace Database\Seeders;

use App\Enums\AdvisingStatus;
use App\Enums\UserRole;
use App\Models\LecturerProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LecturerSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = Hash::make('password');

        // 2 Admin Sistem
        $admins = [
            [
                'email' => 'admin@teammatch.ac.id',
                'name' => 'Admin TeamMatch',
                'is_active' => true,
            ],
            [
                'email' => 'admin2@teammatch.ac.id',
                'name' => 'Nadia Kusuma, S.Kom.',
                'is_active' => true,
            ],
        ];

        foreach ($admins as $item) {
            $admin = User::query()->firstOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'password' => $defaultPassword,
                    'role' => UserRole::ADMIN,
                    'is_active' => $item['is_active'],
                    'email_verified_at' => now(),
                ]
            );

            $admin->fill([
                'name' => $item['name'],
                'role' => UserRole::ADMIN,
                'is_active' => $item['is_active'],
            ]);

            if ($admin->isDirty()) {
                $admin->save();
            }
        }

        // 8 Dosen Pembimbing lintas prodi (6 AVAILABLE, 2 FULL)
        $lecturers = [
            [
                'email' => 'dosen1@teammatch.ac.id',
                'name' => 'Dr. Hendra Wijaya, M.Kom.',
                'prodi' => 'Teknik Informatika',
                'expertise' => 'Artificial Intelligence, Machine Learning, Computer Vision',
                'advising_status' => AdvisingStatus::AVAILABLE,
                'bio' => 'Pembina tim GEMASTIK bidang Data Mining & AI sejak 2021 dengan 5 tim finalis nasional.',
            ],
            [
                'email' => 'dosen2@teammatch.ac.id',
                'name' => 'Siti Rahmawati, S.Kom., M.T.',
                'prodi' => 'Sistem Informasi',
                'expertise' => 'Software Engineering, Web Architecture, Product Design, FinTech',
                'advising_status' => AdvisingStatus::AVAILABLE,
                'bio' => 'Dosen pengampu Rekayasa Perangkat Lunak dan pembimbing aktif PKM-KC serta COMPFEST.',
            ],
            [
                'email' => 'dosen3@teammatch.ac.id',
                'name' => 'Dr. Bambang Santoso, M.Cs.',
                'prodi' => 'Ilmu Komputer',
                'expertise' => 'EdTech, UI/UX Research, Inovasi Digital Pendidikan',
                'advising_status' => AdvisingStatus::FULL,
                'bio' => 'Pembina tim LIDM dan riset inovasi pembelajaran digital lintas fakultas.',
            ],
            [
                'email' => 'dosen4@teammatch.ac.id',
                'name' => 'Ir. Agus Prasetyo, M.T.',
                'prodi' => 'Teknik Elektro',
                'expertise' => 'Internet of Things, Embedded Systems, Smart Agriculture, GreenTech',
                'advising_status' => AdvisingStatus::AVAILABLE,
                'bio' => 'Koordinator laboratorium sistem tertanam dan pembina kompetisi IoT internasional.',
            ],
            [
                'email' => 'dosen5@teammatch.ac.id',
                'name' => 'Dr. Ratna Dewi Kartika, M.Si.',
                'prodi' => 'Sains Data',
                'expertise' => 'Data Science, Natural Language Processing, HealthTech Analytics',
                'advising_status' => AdvisingStatus::AVAILABLE,
                'bio' => 'Peneliti analitik data kesehatan dan pembimbing karya ilmiah PKM-PI & Sains Data.',
            ],
            [
                'email' => 'dosen6@teammatch.ac.id',
                'name' => 'Faisal Hakim, S.T., M.Kom.',
                'prodi' => 'Teknik Komputer',
                'expertise' => 'Cybersecurity, Network Defense, Cloud Architecture, DevOps',
                'advising_status' => AdvisingStatus::AVAILABLE,
                'bio' => 'Pembina komunitas keamanan siber kampus dan mentor tim CTF KMIPN & GEMASTIK.',
            ],
            [
                'email' => 'dosen7@teammatch.ac.id',
                'name' => 'Dian Permatasari, S.Ds., M.Sn.',
                'prodi' => 'Desain Komunikasi Visual',
                'expertise' => 'UI/UX Design, Design System, Gamification, Interactive Media',
                'advising_status' => AdvisingStatus::AVAILABLE,
                'bio' => 'Praktisi desain interaksi dan pembimbing kompetisi UI/UX serta media pembelajaran.',
            ],
            [
                'email' => 'dosen8@teammatch.ac.id',
                'name' => 'Dr. Eko Saputra, S.E., M.M.',
                'prodi' => 'Manajemen',
                'expertise' => 'Business Strategy, Startup Validation, FinTech, Pitch Deck',
                'advising_status' => AdvisingStatus::FULL,
                'bio' => 'Mentor inkubator bisnis mahasiswa dan juri kompetisi startup tingkat nasional.',
            ],
            [
                'email' => 'dosen9@teammatch.ac.id',
                'name' => 'Dr. Rizky Ramadhan, M.Kom.',
                'prodi' => 'Teknik Informatika',
                'expertise' => 'Mobile Development, Cloud Architecture, Distributed Systems',
                'advising_status' => AdvisingStatus::AVAILABLE,
                'bio' => 'Pembina tim pengembangan aplikasi mobile lintas platform dan arsitektur cloud.',
            ],
            [
                'email' => 'dosen10@teammatch.ac.id',
                'name' => 'Prof. Indah Lestari, M.T.',
                'prodi' => 'Teknik Industri',
                'expertise' => 'Smart Supply Chain, Sustainability, GreenTech, Business Analysis',
                'advising_status' => AdvisingStatus::AVAILABLE,
                'bio' => 'Peneliti sistem industri berkelanjutan dan pembimbing PKM-PI serta kompetisi inovasi hijau.',
            ],
            [
                'email' => 'dosen11@teammatch.ac.id',
                'name' => 'Bagus Setiawan, S.I.Kom., M.I.Kom.',
                'prodi' => 'Ilmu Komunikasi',
                'expertise' => 'Public Speaking, Pitching Strategy, Digital Campaign, EdTech',
                'advising_status' => AdvisingStatus::AVAILABLE,
                'bio' => 'Pembimbing presentasi pitch deck dan strategi komunikasi produk mahasiswa.',
            ],
            [
                'email' => 'dosen12@teammatch.ac.id',
                'name' => 'Dr. Kartika Sari, M.Stat.',
                'prodi' => 'Statistika',
                'expertise' => 'Data Science, Econometrics, Predictive Modeling, FinTech',
                'advising_status' => AdvisingStatus::AVAILABLE,
                'bio' => 'Pembimbing tim Satria Data dan kompetisi analitik kuantitatif tingkat nasional.',
            ],
        ];

        foreach ($lecturers as $item) {
            $lecturer = User::query()->firstOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'password' => $defaultPassword,
                    'role' => UserRole::LECTURER,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $lecturer->fill([
                'name' => $item['name'],
                'role' => UserRole::LECTURER,
                'is_active' => true,
            ]);

            if ($lecturer->isDirty()) {
                $lecturer->save();
            }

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
    }
}
