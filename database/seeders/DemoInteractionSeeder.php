<?php

namespace Database\Seeders;

use App\Enums\RequestStatus;
use App\Models\ActivityLog;
use App\Models\AdvisorRequest;
use App\Models\Competition;
use App\Models\Invitation;
use App\Models\JoinRequest;
use App\Models\Notification;
use App\Models\Recommendation;
use App\Models\Team;
use App\Models\TeamRequirement;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\RuleBasedRecommendationService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DemoInteractionSeeder extends Seeder
{
    public function run(): void
    {
        $usersByEmail = User::query()->get()->keyBy('email');
        $teamsByName = Team::query()
            ->with([
                'competition',
                'activeMembers.user.studentProfile',
                'requirements' => static fn ($q) => $q->with('skills')->withCount('activeMembers'),
                'interests',
                'availabilities',
            ])
            ->get()
            ->keyBy('name');

        $user = static fn (string $email): User => $usersByEmail->get($email)
            ?? throw new \RuntimeException("Demo user tidak ditemukan: {$email}");
        $team = static fn (string $name): Team => $teamsByName->get($name)
            ?? throw new \RuntimeException("Tim demo tidak ditemukan: {$name}");
        $req = static fn (Team $t, string $role): ?TeamRequirement => $t->requirements
            ->firstWhere('role_name', $role);

        $todayUtc = CarbonImmutable::now('UTC')->startOfDay();

        // 1. Join Requests (7 skenario: 4 PENDING, 1 ACCEPTED, 1 REJECTED, 1 CANCELLED)
        $joinRequestsData = [
            [
                'team' => $team('Tim Garuda AI'),
                'user' => $user('mahasiswa2@teammatch.ac.id'),
                'role' => 'Frontend Developer',
                'message' => 'Halo Nadia, saya Raka (TI sem 5). Pengalaman di React, TypeScript, dan Tailwind CSS; siap bantu dashboard analitik GEMASTIK.',
                'status' => RequestStatus::PENDING,
                'cancel_reason' => null,
            ],
            [
                'team' => $team('Tim Karsa Nusantara'),
                'user' => $user('mahasiswa8@teammatch.ac.id'),
                'role' => 'Mobile Developer',
                'message' => 'Saya Kevin, terbiasa membangun aplikasi Flutter offline-first. Tertarik membantu aplikasi kasir UMKM PKM-KC.',
                'status' => RequestStatus::PENDING,
                'cancel_reason' => null,
            ],
            [
                'team' => $team('Tim EduCraft'),
                'user' => $user('mahasiswa15@teammatch.ac.id'),
                'role' => 'Fullstack Developer',
                'message' => 'Halo Dimas, saya Arif (SI sem 4) dengan pengalaman Laravel, Vue, dan Tailwind. Sangat berminat di proyek EdTech gamifikasi.',
                'status' => RequestStatus::PENDING,
                'cancel_reason' => null,
            ],
            [
                'team' => $team('Tim VisionAI'),
                'user' => $user('mahasiswa6@teammatch.ac.id'),
                'role' => 'Backend & Deployment',
                'message' => 'Saya Bagas, terbiasa mengemas layanan Python & API menggunakan Docker dengan latensi rendah.',
                'status' => RequestStatus::PENDING,
                'cancel_reason' => null,
            ],
            [
                'team' => $team('Tim Garuda AI'),
                'user' => $user('mahasiswa7@teammatch.ac.id'),
                'role' => 'ML Engineer',
                'message' => 'Saya Salsabila dari Sains Data, fokus di NLP & sistem rekomendasi. Siap berkontribusi penuh di Tim Garuda AI.',
                'status' => RequestStatus::ACCEPTED,
                'cancel_reason' => null,
            ],
            [
                'team' => $team('Tim Siber Nusantara'),
                'user' => $user('mahasiswa11@teammatch.ac.id'),
                'role' => 'UI/UX Designer',
                'message' => 'Saya tertarik membantu riset pengguna untuk UMKM.',
                'status' => RequestStatus::REJECTED,
                'cancel_reason' => null,
            ],
            [
                'team' => $team('Tim Garuda AI'),
                'user' => $user('mahasiswa4@teammatch.ac.id'),
                'role' => 'Frontend Developer',
                'message' => 'Saya ingin mencoba berkontribusi di sisi desain antarmuka.',
                'status' => RequestStatus::CANCELLED,
                'cancel_reason' => 'Fokus memimpin tim sendiri di kompetisi LIDM 2026',
            ],
        ];

        $joinRequests = [];
        foreach ($joinRequestsData as $item) {
            $requirement = $req($item['team'], $item['role']);
            $joinRequests[$item['team']->name.':'.$item['user']->email] = JoinRequest::query()->firstOrCreate(
                [
                    'team_id' => $item['team']->id,
                    'user_id' => $item['user']->id,
                    'status' => $item['status']->value,
                ],
                [
                    'team_requirement_id' => $requirement?->id,
                    'role_name' => $requirement?->role_name ?? $item['role'],
                    'message' => $item['message'],
                    'cancel_reason' => $item['cancel_reason'],
                ]
            );
        }

        // 2. Invitations (6 skenario: 3 PENDING, 1 ACCEPTED, 1 REJECTED, 1 EXPIRED)
        $invitationsData = [
            [
                'team' => $team('Tim Siber Nusantara'),
                'receiver' => $user('mahasiswa9@teammatch.ac.id'),
                'role' => 'UI/UX Designer',
                'message' => 'Halo Putri, portofolio design system kamu sangat cocok dengan kebutuhan dashboard laporan keamanan kami.',
                'status' => RequestStatus::PENDING,
                'expires_at' => $todayUtc->addDays(3)->setTime(16, 59),
            ],
            [
                'team' => $team('Tim Karsa Nusantara'),
                'receiver' => $user('mahasiswa1@teammatch.ac.id'),
                'role' => 'Backend Developer',
                'message' => 'Halo Nadia, kami membutuhkan arsitek backend Laravel & PostgreSQL untuk PKM-KC Karsa Nusantara.',
                'status' => RequestStatus::PENDING,
                'expires_at' => $todayUtc->addDays(3)->setTime(16, 59),
            ],
            [
                'team' => $team('Tim AgroSense IoT'),
                'receiver' => $user('mahasiswa8@teammatch.ac.id'),
                'role' => 'Mobile App Engineer',
                'message' => 'Halo Kevin, profil Flutter & REST API kamu pas sekali untuk aplikasi kontrol irigasi AgroSense IoT.',
                'status' => RequestStatus::PENDING,
                'expires_at' => $todayUtc->addDays(4)->setTime(16, 59),
            ],
            [
                'team' => $team('Tim VisionAI'),
                'receiver' => $user('mahasiswa14@teammatch.ac.id'),
                'role' => 'Computer Vision Researcher',
                'message' => 'Halo Nabila, yuk kolaborasi di National AI Challenge untuk deteksi penyakit tanaman!',
                'status' => RequestStatus::ACCEPTED,
                'expires_at' => $todayUtc->addDays(2)->setTime(16, 59),
            ],
            [
                'team' => $team('Tim EduCraft'),
                'receiver' => $user('mahasiswa7@teammatch.ac.id'),
                'role' => 'AI Content Specialist',
                'message' => 'Halo Salsabila, maukah bergabung mengembangkan fitur kuis adaptif berbasis NLP di Tim EduCraft?',
                'status' => RequestStatus::REJECTED,
                'expires_at' => $todayUtc->addDays(2)->setTime(16, 59),
            ],
            [
                'team' => $team('Tim Karsa Nusantara'),
                'receiver' => $user('mahasiswa4@teammatch.ac.id'),
                'role' => 'UI/UX Designer',
                'message' => 'Halo Dimas, apakah berkenan membantu wireframe aplikasi UMKM di tim kami?',
                'status' => RequestStatus::EXPIRED,
                'expires_at' => $todayUtc->subDays(2)->setTime(16, 59),
            ],
        ];

        $invitations = [];
        foreach ($invitationsData as $item) {
            $requirement = $req($item['team'], $item['role']);
            $invitations[$item['team']->name.':'.$item['receiver']->email] = Invitation::query()->firstOrCreate(
                [
                    'team_id' => $item['team']->id,
                    'receiver_id' => $item['receiver']->id,
                    'status' => $item['status']->value,
                ],
                [
                    'sender_id' => $item['team']->leader_id,
                    'team_requirement_id' => $requirement?->id,
                    'role_name' => $requirement?->role_name ?? $item['role'],
                    'message' => $item['message'],
                    'expires_at' => $item['expires_at'],
                ]
            );
        }

        // 3. Advisor Requests (6 skenario: 2 PENDING mematuhi BR-17 & BR-18, 3 ACCEPTED, 1 REJECTED)
        $advisorRequestsData = [
            [
                'team' => $team('Tim Siber Nusantara'),
                'lecturer' => $user('dosen2@teammatch.ac.id'),
                'message' => 'Yth. Ibu Siti Rahmawati, kami dari Tim Siber Nusantara memohon kesediaan Ibu menjadi dosen pembimbing untuk kompetisi GEMASTIK 2026.',
                'rejection_reason' => null,
                'status' => RequestStatus::PENDING,
                'expires_at' => $todayUtc->addDays(3)->setTime(16, 59),
            ],
            [
                'team' => $team('Tim EduCraft'),
                'lecturer' => $user('dosen7@teammatch.ac.id'),
                'message' => 'Yth. Ibu Dian Permatasari, kami memohon bimbingan Ibu dalam perancangan interaksi & gamifikasi untuk LIDM 2026.',
                'rejection_reason' => null,
                'status' => RequestStatus::PENDING,
                'expires_at' => $todayUtc->addDays(3)->setTime(16, 59),
            ],
            [
                'team' => $team('Tim Garuda AI'),
                'lecturer' => $user('dosen1@teammatch.ac.id'),
                'message' => 'Yth. Bapak Dr. Hendra Wijaya, mohon kesediaan Bapak membimbing Tim Garuda AI pada GEMASTIK 2026.',
                'rejection_reason' => null,
                'status' => RequestStatus::ACCEPTED,
                'expires_at' => $todayUtc->addDays(2)->setTime(16, 59),
            ],
            [
                'team' => $team('Tim VisionAI'),
                'lecturer' => $user('dosen1@teammatch.ac.id'),
                'message' => 'Yth. Bapak Dr. Hendra Wijaya, kami mengajukan permohonan pembimbingan riset Computer Vision untuk National AI Challenge 2026.',
                'rejection_reason' => null,
                'status' => RequestStatus::ACCEPTED,
                'expires_at' => $todayUtc->addDays(2)->setTime(16, 59),
            ],
            [
                'team' => $team('Tim CyberShield'),
                'lecturer' => $user('dosen6@teammatch.ac.id'),
                'message' => 'Yth. Bapak Faisal Hakim, mohon bimbingan Bapak untuk persiapan CTF & Defense KMIPN 2026.',
                'rejection_reason' => null,
                'status' => RequestStatus::ACCEPTED,
                'expires_at' => $todayUtc->addDays(2)->setTime(16, 59),
            ],
            [
                'team' => $team('Tim EduCraft'),
                'lecturer' => $user('dosen3@teammatch.ac.id'),
                'message' => 'Yth. Bapak Dr. Bambang Santoso, kami memohon kesediaan Bapak membimbing tim kami di LIDM 2026.',
                'rejection_reason' => 'Kuota bimbingan semester ini sudah penuh; silakan ajukan ke Ibu Dian Permatasari yang juga fokus di UI/UX & gamifikasi.',
                'status' => RequestStatus::REJECTED,
                'expires_at' => $todayUtc->subDays(1)->setTime(16, 59),
            ],
        ];

        $advisorRequests = [];
        foreach ($advisorRequestsData as $item) {
            $advisorRequests[$item['team']->name.':'.$item['lecturer']->email] = AdvisorRequest::query()->firstOrCreate(
                [
                    'team_id' => $item['team']->id,
                    'lecturer_id' => $item['lecturer']->id,
                    'status' => $item['status']->value,
                ],
                [
                    'sender_id' => $item['team']->leader_id,
                    'message' => $item['message'],
                    'rejection_reason' => $item['rejection_reason'],
                    'expires_at' => $item['expires_at'],
                ]
            );
        }

        // 4. Recommendations (dihitung nyata via RuleBasedRecommendationService::scorePair)
        $recommendationService = app(RuleBasedRecommendationService::class);
        $algorithmVersion = (string) config('teammatch.recommendation.algorithm_version', 'rule_v1.0');

        $recommendationPairs = [
            // Mode A: Mahasiswa mencari tim
            ['request_user' => 'mahasiswa2@teammatch.ac.id', 'candidate' => 'mahasiswa2@teammatch.ac.id', 'team' => 'Tim Garuda AI'],
            ['request_user' => 'mahasiswa2@teammatch.ac.id', 'candidate' => 'mahasiswa2@teammatch.ac.id', 'team' => 'Tim Siber Nusantara'],
            ['request_user' => 'mahasiswa1@teammatch.ac.id', 'candidate' => 'mahasiswa1@teammatch.ac.id', 'team' => 'Tim Karsa Nusantara'],
            ['request_user' => 'mahasiswa15@teammatch.ac.id', 'candidate' => 'mahasiswa15@teammatch.ac.id', 'team' => 'Tim EduCraft'],
            ['request_user' => 'mahasiswa6@teammatch.ac.id', 'candidate' => 'mahasiswa6@teammatch.ac.id', 'team' => 'Tim VisionAI'],
            // Mode B: Ketua tim mencari kandidat
            ['request_user' => 'mahasiswa1@teammatch.ac.id', 'candidate' => 'mahasiswa2@teammatch.ac.id', 'team' => 'Tim Garuda AI'],
            ['request_user' => 'mahasiswa13@teammatch.ac.id', 'candidate' => 'mahasiswa9@teammatch.ac.id', 'team' => 'Tim Siber Nusantara'],
            ['request_user' => 'mahasiswa2@teammatch.ac.id', 'candidate' => 'mahasiswa8@teammatch.ac.id', 'team' => 'Tim Karsa Nusantara'],
            ['request_user' => 'mahasiswa10@teammatch.ac.id', 'candidate' => 'mahasiswa8@teammatch.ac.id', 'team' => 'Tim AgroSense IoT'],
            ['request_user' => 'mahasiswa10@teammatch.ac.id', 'candidate' => 'mahasiswa11@teammatch.ac.id', 'team' => 'Tim AgroSense IoT'],
        ];

        foreach ($recommendationPairs as $pair) {
            $requestUser = $user($pair['request_user']);
            $candidate = $user($pair['candidate']);
            $candidate->loadMissing(['studentProfile', 'skills', 'interests', 'availabilities']);
            $targetTeam = $team($pair['team']);

            $exists = Recommendation::query()
                ->where('request_user_id', $requestUser->id)
                ->where('team_id', $targetTeam->id)
                ->where('candidate_user_id', $candidate->id)
                ->where('competition_id', $targetTeam->competition_id)
                ->exists();

            if (! $exists) {
                $evaluation = $recommendationService->scorePair($candidate, $targetTeam);

                Recommendation::query()->create([
                    'request_user_id' => $requestUser->id,
                    'team_id' => $targetTeam->id,
                    'candidate_user_id' => $candidate->id,
                    'competition_id' => $targetTeam->competition_id,
                    'score' => $evaluation['score'],
                    'mode' => 'rule_based',
                    'breakdown' => $evaluation['breakdown'],
                    'explanation' => $evaluation['reasons'],
                    'algorithm_version' => $algorithmVersion,
                    'created_at' => $todayUtc->addHours(8),
                ]);
            }
        }

        // 5. Notifications (12 notifikasi realistis: kombinasi unread & read lintas role)
        $garuda = $team('Tim Garuda AI');
        $siber = $team('Tim Siber Nusantara');
        $karsa = $team('Tim Karsa Nusantara');
        $educraft = $team('Tim EduCraft');
        $vision = $team('Tim VisionAI');
        $agro = $team('Tim AgroSense IoT');

        $notificationsData = [
            [
                'user' => $user('mahasiswa1@teammatch.ac.id'),
                'type' => 'join_request_received',
                'title' => "Lamaran Baru untuk {$garuda->name}",
                'message' => "Raka Aditya Mahendra melamar posisi Frontend Developer pada tim {$garuda->name}.",
                'data' => [
                    'url' => "/teams/{$garuda->id}?tab=recruitment",
                    'entity_type' => 'join_request',
                    'entity_id' => $joinRequests['Tim Garuda AI:mahasiswa2@teammatch.ac.id']->id,
                ],
                'read_at' => null,
            ],
            [
                'user' => $user('mahasiswa2@teammatch.ac.id'),
                'type' => 'join_request_received',
                'title' => "Lamaran Baru untuk {$karsa->name}",
                'message' => "Kevin Wijaya Kusuma melamar posisi Mobile Developer pada tim {$karsa->name}.",
                'data' => [
                    'url' => "/teams/{$karsa->id}?tab=recruitment",
                    'entity_type' => 'join_request',
                    'entity_id' => $joinRequests['Tim Karsa Nusantara:mahasiswa8@teammatch.ac.id']->id,
                ],
                'read_at' => null,
            ],
            [
                'user' => $user('mahasiswa4@teammatch.ac.id'),
                'type' => 'join_request_received',
                'title' => "Lamaran Baru untuk {$educraft->name}",
                'message' => "Arif Budiman melamar posisi Fullstack Developer pada tim {$educraft->name}.",
                'data' => [
                    'url' => "/teams/{$educraft->id}?tab=recruitment",
                    'entity_type' => 'join_request',
                    'entity_id' => $joinRequests['Tim EduCraft:mahasiswa15@teammatch.ac.id']->id,
                ],
                'read_at' => null,
            ],
            [
                'user' => $user('mahasiswa3@teammatch.ac.id'),
                'type' => 'join_request_received',
                'title' => "Lamaran Baru untuk {$vision->name}",
                'message' => "Bagas Pratama Wibowo melamar posisi Backend & Deployment pada tim {$vision->name}.",
                'data' => [
                    'url' => "/teams/{$vision->id}?tab=recruitment",
                    'entity_type' => 'join_request',
                    'entity_id' => $joinRequests['Tim VisionAI:mahasiswa6@teammatch.ac.id']->id,
                ],
                'read_at' => null,
            ],
            [
                'user' => $user('mahasiswa9@teammatch.ac.id'),
                'type' => 'invitation_received',
                'title' => "Undangan Bergabung dari {$siber->name}",
                'message' => "Chandra Dwi Kurniawan mengundang kamu bergabung sebagai UI/UX Designer di {$siber->name}.",
                'data' => [
                    'url' => '/recruitment?tab=invitations',
                    'entity_type' => 'invitation',
                    'entity_id' => $invitations['Tim Siber Nusantara:mahasiswa9@teammatch.ac.id']->id,
                ],
                'read_at' => null,
            ],
            [
                'user' => $user('mahasiswa1@teammatch.ac.id'),
                'type' => 'invitation_received',
                'title' => "Undangan Bergabung dari {$karsa->name}",
                'message' => "Raka Aditya Mahendra mengundang kamu bergabung sebagai Backend Developer di {$karsa->name}.",
                'data' => [
                    'url' => '/recruitment?tab=invitations',
                    'entity_type' => 'invitation',
                    'entity_id' => $invitations['Tim Karsa Nusantara:mahasiswa1@teammatch.ac.id']->id,
                ],
                'read_at' => null,
            ],
            [
                'user' => $user('mahasiswa8@teammatch.ac.id'),
                'type' => 'invitation_received',
                'title' => "Undangan Bergabung dari {$agro->name}",
                'message' => "Reza Mahendra Putra mengundang kamu bergabung sebagai Mobile App Engineer di {$agro->name}.",
                'data' => [
                    'url' => '/recruitment?tab=invitations',
                    'entity_type' => 'invitation',
                    'entity_id' => $invitations['Tim AgroSense IoT:mahasiswa8@teammatch.ac.id']->id,
                ],
                'read_at' => null,
            ],
            [
                'user' => $user('dosen2@teammatch.ac.id'),
                'type' => 'advisor_request_received',
                'title' => "Pengajuan Bimbingan Baru dari {$siber->name}",
                'message' => "Chandra Dwi Kurniawan (Ketua {$siber->name}) mengajukan permohonan pembimbingan untuk kompetisi {$siber->competition->name}.",
                'data' => [
                    'url' => '/lecturer/advisor-requests',
                    'entity_type' => 'advisor_request',
                    'entity_id' => $advisorRequests['Tim Siber Nusantara:dosen2@teammatch.ac.id']->id,
                ],
                'read_at' => null,
            ],
            [
                'user' => $user('dosen7@teammatch.ac.id'),
                'type' => 'advisor_request_received',
                'title' => "Pengajuan Bimbingan Baru dari {$educraft->name}",
                'message' => "Dimas Arya Nugroho (Ketua {$educraft->name}) mengajukan permohonan pembimbingan untuk kompetisi {$educraft->competition->name}.",
                'data' => [
                    'url' => '/lecturer/advisor-requests',
                    'entity_type' => 'advisor_request',
                    'entity_id' => $advisorRequests['Tim EduCraft:dosen7@teammatch.ac.id']->id,
                ],
                'read_at' => null,
            ],
            [
                'user' => $user('mahasiswa7@teammatch.ac.id'),
                'type' => 'join_request_accepted',
                'title' => "Selamat! Kamu Diterima di {$garuda->name}",
                'message' => "Permintaan gabung kamu untuk posisi ML Engineer di {$garuda->name} telah diterima dan kamu tergabung ke ruang chat tim.",
                'data' => [
                    'url' => "/teams/{$garuda->id}",
                    'entity_type' => 'team',
                    'entity_id' => $garuda->id,
                ],
                'read_at' => $todayUtc->subDay()->setTime(10, 0),
            ],
            [
                'user' => $user('mahasiswa1@teammatch.ac.id'),
                'type' => 'advisor_request_accepted',
                'title' => "Dosen Pembimbing Bergabung di {$garuda->name}",
                'message' => "Dr. Hendra Wijaya, M.Kom. telah menerima pengajuan pembimbingan tim {$garuda->name}.",
                'data' => [
                    'url' => "/teams/{$garuda->id}?tab=advisor",
                    'entity_type' => 'team',
                    'entity_id' => $garuda->id,
                ],
                'read_at' => $todayUtc->subDay()->setTime(11, 30),
            ],
            [
                'user' => $user('mahasiswa4@teammatch.ac.id'),
                'type' => 'advisor_request_rejected',
                'title' => "Pengajuan Pembimbingan {$educraft->name} Ditolak",
                'message' => 'Dr. Bambang Santoso, M.Cs. menolak pengajuan pembimbingan karena kuota bimbingan semester ini sudah penuh.',
                'data' => [
                    'url' => "/teams/{$educraft->id}?tab=advisor",
                    'entity_type' => 'advisor_request',
                    'entity_id' => $advisorRequests['Tim EduCraft:dosen3@teammatch.ac.id']->id,
                ],
                'read_at' => $todayUtc->subDay()->setTime(14, 0),
            ],
        ];

        foreach ($notificationsData as $offset => $notif) {
            $exists = Notification::query()
                ->where('user_id', $notif['user']->id)
                ->where('type', $notif['type'])
                ->where('title', $notif['title'])
                ->exists();

            if (! $exists) {
                Notification::query()->create([
                    'user_id' => $notif['user']->id,
                    'type' => $notif['type'],
                    'title' => $notif['title'],
                    'message' => $notif['message'],
                    'data' => $notif['data'],
                    'read_at' => $notif['read_at'],
                    'created_at' => $todayUtc->subDay()->addHours($offset + 1),
                ]);
            }
        }

        // 6. Curated Audit Logs dengan aktor eksplisit untuk Panel Admin Audit Trail
        $auditLogService = app(AuditLogService::class);
        $admin = $user('admin@teammatch.ac.id');
        $dosen1 = $user('dosen1@teammatch.ac.id');
        $dosen6 = $user('dosen6@teammatch.ac.id');
        $inactiveStudent = $user('mahasiswa18@teammatch.ac.id');
        $gemastik = Competition::query()
            ->where('name', 'GEMASTIK 2026 — Pengembangan Perangkat Lunak')
            ->first();

        $curatedLogs = [
            [
                'action' => 'competition.verified',
                'model' => $gemastik,
                'old_values' => ['is_verified' => false],
                'new_values' => ['is_verified' => true],
                'actor' => $admin,
            ],
            [
                'action' => 'user.deactivated',
                'model' => $inactiveStudent,
                'old_values' => ['is_active' => true],
                'new_values' => ['is_active' => false, 'reason' => 'Cuti akademik semester berjalan'],
                'actor' => $admin,
            ],
            [
                'action' => 'advisor.accepted',
                'model' => $garuda,
                'old_values' => ['advisor_id' => null],
                'new_values' => ['advisor_id' => $dosen1->id],
                'actor' => $dosen1,
            ],
            [
                'action' => 'advisor.accepted',
                'model' => $team('Tim CyberShield'),
                'old_values' => ['advisor_id' => null],
                'new_values' => ['advisor_id' => $dosen6->id],
                'actor' => $dosen6,
            ],
        ];

        foreach ($curatedLogs as $log) {
            if ($log['model'] === null) {
                continue;
            }

            $exists = ActivityLog::query()
                ->where('action', $log['action'])
                ->where('model_type', $log['model']::class)
                ->where('model_id', $log['model']->getKey())
                ->exists();

            if (! $exists) {
                $auditLogService->record(
                    action: $log['action'],
                    model: $log['model'],
                    oldValues: $log['old_values'],
                    newValues: $log['new_values'],
                    actor: $log['actor'],
                );
            }
        }
    }
}
