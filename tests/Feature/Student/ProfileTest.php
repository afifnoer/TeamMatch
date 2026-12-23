<?php

namespace Tests\Feature\Student;

use App\Enums\AvailabilityStatus;
use App\Enums\DayOfWeek;
use App\Enums\SkillLevel;
use App\Models\Interest;
use App\Models\Skill;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }

        parent::tearDown();
    }

    /**
     * Buat berkas unggahan sementara nyata pada disk (kompatibel penuh dengan finfo & fopen di Windows/Linux).
     */
    private function makeTempUploadedFile(string $filename, string $content): UploadedFile
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'teammatch_upload_');
        $this->assertIsString($tempPath);
        file_put_contents($tempPath, $content);
        $this->tempFiles[] = $tempPath;

        return new UploadedFile($tempPath, $filename, null, null, true);
    }

    /**
     * 1x1 valid transparent PNG binary (valid magic bytes untuk uji finfo/MIME nyata tanpa bergantung ext-gd).
     */
    private function fakeValidPng(string $filename = 'avatar.png', int $extraPaddingBytes = 0): UploadedFile
    {
        $pngBinary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        );

        if ($extraPaddingBytes > 0) {
            $pngBinary .= str_repeat("\0", $extraPaddingBytes);
        }

        return $this->makeTempUploadedFile($filename, $pngBinary);
    }

    public function test_student_can_view_profile_page_while_other_roles_receive_403(): void
    {
        $student = User::factory()->student()->create();
        StudentProfile::factory()->create([
            'user_id' => $student->id,
            'profile_completion' => 30,
        ]);

        $lecturer = User::factory()->lecturer()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($student)
            ->get(route('student.profile.edit'))
            ->assertOk()
            ->assertSee('Kelengkapan Profil Anda')
            ->assertSee('Foto Profil')
            ->assertSee('Keahlian (Skills)')
            ->assertSee('Bidang Minat (Interests)')
            ->assertSee('Jadwal Ketersediaan Diskusi');

        $this->actingAs($lecturer)->get(route('student.profile.edit'))->assertForbidden();
        $this->actingAs($admin)->get(route('student.profile.edit'))->assertForbidden();
    }

    public function test_student_can_update_profile_and_rejects_non_http_portfolio_url(): void
    {
        $student = User::factory()->student()->create(['name' => 'Andi Lama']);
        $profile = StudentProfile::factory()->create([
            'user_id' => $student->id,
            'nim' => '2300018501',
            'prodi' => 'Teknik Informatika',
            'semester' => null,
            'bio' => null,
            'photo' => null,
            'availability_status' => AvailabilityStatus::AVAILABLE,
            'experience' => null,
            'portfolio_url' => null,
            'profile_completion' => 10,
        ]);

        // AUD-20: skema javascript: wajib ditolak
        $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->put(route('student.profile.update'), [
                'name' => 'Andi Pratama',
                'prodi' => 'Teknik Informatika',
                'semester' => 6,
                'availability_status' => AvailabilityStatus::AVAILABLE->value,
                'portfolio_url' => 'javascript:alert(1)',
            ])
            ->assertRedirect(route('student.profile.edit'))
            ->assertSessionHasErrors(['portfolio_url']);

        // Update valid (termasuk normalisasi spasi ganda pada prodi — DEC-18)
        $this->actingAs($student)
            ->put(route('student.profile.update'), [
                'name' => '  Andi   Pratama  ',
                'prodi' => '  Rekayasa   Perangkat   Lunak  ',
                'semester' => 6,
                'bio' => 'Full-stack Laravel developer.',
                'availability_status' => AvailabilityStatus::LIMITED->value,
                'availability_description' => 'Malam hari setelah 19:00 WIB',
                'experience' => 'Finalis GEMASTIK 2025',
                'portfolio_url' => 'https://github.com/andipratama',
            ])
            ->assertRedirect(route('student.profile.edit'))
            ->assertSessionHas('success');

        $student->refresh();
        $profile->refresh();

        $this->assertSame('Andi Pratama', $student->name);
        $this->assertSame('Rekayasa Perangkat Lunak', $profile->prodi);
        $this->assertSame(6, $profile->semester);
        $this->assertSame(AvailabilityStatus::LIMITED, $profile->availability_status);
        $this->assertSame('https://github.com/andipratama', $profile->portfolio_url);

        // 20 (basic) + 10 (status) + 2.5 (bio) + 5 (experience) + 5 (portfolio) = 42.5 -> 43%
        $this->assertSame(43, $profile->profile_completion);
    }

    public function test_photo_upload_enforces_sr08_uuid_private_disk_replaces_old_and_serves_securely(): void
    {
        Storage::fake('local');

        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->create([
            'user_id' => $student->id,
            'nim' => '2300018502',
            'prodi' => 'Teknik Informatika',
            'semester' => 5,
            'bio' => null,
            'photo' => null,
            'availability_status' => AvailabilityStatus::AVAILABLE,
            'experience' => null,
            'portfolio_url' => null,
            'profile_completion' => 30,
        ]);

        // SR-08: tolak file HTML/teks yang disamarkan berekstensi .jpg
        $fakeHtmlAsJpg = $this->makeTempUploadedFile('not-an-image.jpg', '<!doctype html><html><body>fake image</body></html>');
        $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->post(route('student.profile.photo.store'), ['photo' => $fakeHtmlAsJpg])
            ->assertRedirect(route('student.profile.edit'))
            ->assertSessionHasErrors(['photo']);

        // SR-08: tolak gambar melebihi 2 MB
        $oversizedPng = $this->fakeValidPng('huge.png', 2100 * 1024);
        $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->post(route('student.profile.photo.store'), ['photo' => $oversizedPng])
            ->assertRedirect(route('student.profile.edit'))
            ->assertSessionHasErrors(['photo']);

        // Upload foto valid pertama
        $firstPhoto = $this->fakeValidPng('my-original-name.png');
        $this->actingAs($student)
            ->post(route('student.profile.photo.store'), ['photo' => $firstPhoto])
            ->assertRedirect(route('student.profile.edit'))
            ->assertSessionHas('success');

        $profile->refresh();
        $firstPath = $profile->photo;
        $this->assertNotNull($firstPath);
        $this->assertStringStartsWith('avatars/', $firstPath);
        $this->assertStringEndsWith('.png', $firstPath);
        $this->assertStringNotContainsString('my-original-name', $firstPath);
        Storage::disk('local')->assertExists($firstPath);
        // 30% + 2.5% (foto) -> 33%
        $this->assertSame(33, $profile->profile_completion);

        // DEC-04: avatar disajikan hanya untuk user terautentikasi dengan Cache-Control private
        $this->actingAs($student)
            ->get(route('avatars.show', $student))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $avatarResponse = $this->actingAs($student)->get(route('avatars.show', $student));
        $cacheControl = (string) $avatarResponse->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('max-age=3600', $cacheControl);

        // Tamu tidak boleh mengakses endpoint avatar privat
        auth()->logout();
        $this->get(route('avatars.show', $student))
            ->assertRedirect(route('login'));

        // Upload foto kedua otomatis menghapus file lama dari private disk
        $secondPhoto = $this->fakeValidPng('second.png');
        $this->actingAs($student)
            ->post(route('student.profile.photo.store'), ['photo' => $secondPhoto])
            ->assertRedirect(route('student.profile.edit'))
            ->assertSessionHas('success');

        $profile->refresh();
        $secondPath = $profile->photo;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($secondPath);

        // Hapus foto membersihkan storage & menghitung ulang profile_completion
        $this->actingAs($student)
            ->delete(route('student.profile.photo.destroy'))
            ->assertRedirect(route('student.profile.edit'))
            ->assertSessionHas('success');

        $profile->refresh();
        $this->assertNull($profile->photo);
        Storage::disk('local')->assertMissing($secondPath);
        $this->assertSame(30, $profile->profile_completion);

        // Endpoint avatar mengembalikan 404 setelah foto dihapus
        $this->actingAs($student)
            ->get(route('avatars.show', $student))
            ->assertNotFound();
    }

    public function test_bulk_sync_skills_interests_and_availabilities_with_anti_overlap_validation(): void
    {
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->create([
            'user_id' => $student->id,
            'nim' => '2300018503',
            'prodi' => 'Ilmu Komputer',
            'semester' => 5,
            'bio' => null,
            'photo' => null,
            'availability_status' => AvailabilityStatus::AVAILABLE,
            'experience' => null,
            'portfolio_url' => null,
            'profile_completion' => 30,
        ]);

        $laravel = Skill::factory()->create(['name' => 'Laravel', 'category' => 'Backend']);
        $react = Skill::factory()->create(['name' => 'React', 'category' => 'Frontend']);
        $python = Skill::factory()->create(['name' => 'Python', 'category' => 'AI']);

        $aiInterest = Interest::factory()->create(['name' => 'Artificial Intelligence']);
        $webInterest = Interest::factory()->create(['name' => 'Web Development']);

        // 1. Bulk sync skills
        $this->actingAs($student)
            ->put(route('student.profile.skills.sync'), [
                'skills' => [
                    ['skill_id' => $laravel->id, 'level' => SkillLevel::ADVANCED->value],
                    ['skill_id' => $react->id, 'level' => SkillLevel::INTERMEDIATE->value],
                ],
            ])
            ->assertRedirect(route('student.profile.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('user_skills', [
            'user_id' => $student->id,
            'skill_id' => $laravel->id,
            'level' => SkillLevel::ADVANCED->value,
        ]);
        $this->assertDatabaseHas('user_skills', [
            'user_id' => $student->id,
            'skill_id' => $react->id,
            'level' => SkillLevel::INTERMEDIATE->value,
        ]);
        // 30% + 25% = 55%
        $this->assertSame(55, $profile->fresh()->profile_completion);

        // Sync ulang hanya Python -> Laravel & React otomatis terhapus
        $this->actingAs($student)
            ->put(route('student.profile.skills.sync'), [
                'skills' => [
                    ['skill_id' => $python->id, 'level' => SkillLevel::BEGINNER->value],
                ],
            ])
            ->assertRedirect(route('student.profile.edit'));

        $this->assertDatabaseMissing('user_skills', ['user_id' => $student->id, 'skill_id' => $laravel->id]);
        $this->assertDatabaseHas('user_skills', [
            'user_id' => $student->id,
            'skill_id' => $python->id,
            'level' => SkillLevel::BEGINNER->value,
        ]);

        // 2. Bulk sync interests -> 55% + 20% = 75% (AC-03.2)
        $this->actingAs($student)
            ->put(route('student.profile.interests.sync'), [
                'interest_ids' => [$aiInterest->id, $webInterest->id],
            ])
            ->assertRedirect(route('student.profile.edit'))
            ->assertSessionHas('success');

        $this->assertSame(75, $profile->fresh()->profile_completion);

        // 3. Tolak jadwal dengan end_time <= start_time
        $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->put(route('student.profile.availabilities.sync'), [
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY->value, 'start_time' => '20:00', 'end_time' => '18:00'],
                ],
            ])
            ->assertRedirect(route('student.profile.edit'))
            ->assertSessionHasErrors(['availabilities.0.end_time']);

        // 4. Tolak jadwal tumpang tindih pada hari yang sama (18:00-20:00 & 19:30-21:00)
        $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->put(route('student.profile.availabilities.sync'), [
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY->value, 'start_time' => '18:00', 'end_time' => '20:00'],
                    ['day' => DayOfWeek::MONDAY->value, 'start_time' => '19:30', 'end_time' => '21:00'],
                ],
            ])
            ->assertRedirect(route('student.profile.edit'))
            ->assertSessionHasErrors(['availabilities']);

        // 5. Terima jadwal valid (bersentuhan batas di hari sama 09:00-11:00 & 11:00-13:00 + hari berbeda)
        $this->actingAs($student)
            ->put(route('student.profile.availabilities.sync'), [
                'availabilities' => [
                    ['day' => DayOfWeek::SATURDAY->value, 'start_time' => '09:00', 'end_time' => '11:00'],
                    ['day' => DayOfWeek::SATURDAY->value, 'start_time' => '11:00', 'end_time' => '13:00'],
                    ['day' => DayOfWeek::MONDAY->value, 'start_time' => '18:00', 'end_time' => '20:00'],
                ],
            ])
            ->assertRedirect(route('student.profile.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('availabilities', 3);
        // 75% + 10% (availabilities) = 85%
        $this->assertSame(85, $profile->fresh()->profile_completion);
    }

    public function test_profile_completed_guard_blocks_65_percent_and_unlocks_after_reaching_70_percent(): void
    {
        Route::middleware(['web', 'auth', 'active', 'role:student', 'profile.completed'])
            ->get('/_test/create-team-guard', fn () => response('ready-for-team'));

        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->create([
            'user_id' => $student->id,
            'nim' => '2300018504',
            'prodi' => 'Teknik Informatika',
            'semester' => 5,
            'bio' => null,
            'photo' => null,
            'availability_status' => AvailabilityStatus::AVAILABLE,
            'experience' => null,
            'portfolio_url' => null,
            'profile_completion' => 0,
        ]);

        $skill = Skill::factory()->create();
        $interest = Interest::factory()->create();

        // Isi skill (25%) + jadwal (10%) -> total 20 + 10 + 25 + 10 = 65% (< 70%)
        $this->actingAs($student)->put(route('student.profile.skills.sync'), [
            'skills' => [
                ['skill_id' => $skill->id, 'level' => SkillLevel::INTERMEDIATE->value],
            ],
        ]);
        $this->actingAs($student)->put(route('student.profile.availabilities.sync'), [
            'availabilities' => [
                ['day' => DayOfWeek::TUESDAY->value, 'start_time' => '18:00', 'end_time' => '20:00'],
            ],
        ]);

        $this->assertSame(65, $profile->fresh()->profile_completion);

        // AC-03.1: 65% ditolak & diarahkan ke student.profile.edit + flash warning
        $this->actingAs($student->fresh())
            ->get('/_test/create-team-guard')
            ->assertRedirect(route('student.profile.edit'))
            ->assertSessionHas('warning');

        // AC-03.2: tambahkan minat (+20% -> 85%) -> guard langsung terbuka
        $this->actingAs($student->fresh())->put(route('student.profile.interests.sync'), [
            'interest_ids' => [$interest->id],
        ]);

        $this->assertSame(85, $profile->fresh()->profile_completion);

        $this->actingAs($student->fresh())
            ->get('/_test/create-team-guard')
            ->assertOk()
            ->assertSee('ready-for-team');
    }

    public function test_student_can_sync_skills_without_level_and_add_custom_skills_and_interests(): void
    {
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->create([
            'user_id' => $student->id,
            'nim' => '2300018599',
            'prodi' => 'Teknik Informatika',
            'semester' => 6,
            'bio' => null,
            'photo' => null,
            'availability_status' => AvailabilityStatus::AVAILABLE,
            'experience' => null,
            'portfolio_url' => null,
            'profile_completion' => 30,
        ]);

        $laravel = Skill::factory()->create(['name' => 'Laravel', 'category' => 'Backend']);
        $webInterest = Interest::factory()->create(['name' => 'Web Development']);

        // Pastikan halaman profil bersih dari istilah teknis dan tidak menampilkan dropdown tingkat kemahiran
        $this->actingAs($student)
            ->get(route('student.profile.edit'))
            ->assertOk()
            ->assertDontSee('Mode B')
            ->assertDontSee('Tingkat kemahiran')
            ->assertSee('Tambah Keahlian')
            ->assertSee('Tambah Minat');

        // Sync skills tanpa level + custom_skills (termasuk duplikat case-insensitive 'laravel' yang sudah ada)
        $this->actingAs($student)
            ->put(route('student.profile.skills.sync'), [
                'skills' => [
                    ['skill_id' => $laravel->id],
                ],
                'custom_skills' => [
                    '  Flutter   Mobile  ',
                    'laravel',
                    'flutter mobile',
                ],
            ])
            ->assertRedirect(route('student.profile.edit'))
            ->assertSessionHas('active_tab', 'skills')
            ->assertSessionHas('success');

        $flutter = Skill::query()->where('name', 'Flutter Mobile')->first();
        $this->assertNotNull($flutter);
        $this->assertSame('Lainnya', $flutter->category);
        $this->assertSame(2, Skill::query()->count());

        $this->assertDatabaseHas('user_skills', [
            'user_id' => $student->id,
            'skill_id' => $laravel->id,
            'level' => SkillLevel::INTERMEDIATE->value,
        ]);
        $this->assertDatabaseHas('user_skills', [
            'user_id' => $student->id,
            'skill_id' => $flutter->id,
            'level' => SkillLevel::INTERMEDIATE->value,
        ]);
        // 30% + 25% = 55%
        $this->assertSame(55, $profile->fresh()->profile_completion);

        // Sync interests + custom_interests (case-insensitive deduplication)
        $this->actingAs($student)
            ->put(route('student.profile.interests.sync'), [
                'interest_ids' => [$webInterest->id],
                'custom_interests' => [
                    '  FinTech   Syariah ',
                    'web development',
                    'fintech syariah',
                ],
            ])
            ->assertRedirect(route('student.profile.edit'))
            ->assertSessionHas('active_tab', 'interests')
            ->assertSessionHas('success');

        $fintech = Interest::query()->where('name', 'FinTech Syariah')->first();
        $this->assertNotNull($fintech);
        $this->assertSame(2, Interest::query()->count());

        $this->assertDatabaseHas('user_interests', [
            'user_id' => $student->id,
            'interest_id' => $webInterest->id,
        ]);
        $this->assertDatabaseHas('user_interests', [
            'user_id' => $student->id,
            'interest_id' => $fintech->id,
        ]);
        // 55% + 20% = 75%
        $this->assertSame(75, $profile->fresh()->profile_completion);
    }

    public function test_profile_skills_and_interests_alpine_x_data_attributes_are_not_broken_by_unescaped_quotes(): void
    {
        $student = User::factory()->student()->create();
        StudentProfile::factory()->create([
            'user_id' => $student->id,
            'profile_completion' => 30,
        ]);

        Skill::factory()->create(['name' => 'Laravel', 'category' => 'Backend']);
        Interest::factory()->create(['name' => 'Web Development']);

        $response = $this->actingAs($student)
            ->get(route('student.profile.edit'))
            ->assertOk();

        $html = $response->getContent();
        $this->assertIsString($html);

        // Pastikan setiap atribut x-data="{...}" tertutup utuh dan tidak terpotong oleh tanda kutip ganda (")
        preg_match_all('/x-data="([^"]*)"/s', $html, $matches);
        $this->assertNotEmpty($matches[1]);

        foreach ($matches[1] as $index => $xDataValue) {
            $trimmed = trim($xDataValue);
            if (str_starts_with($trimmed, '{')) {
                $this->assertStringEndsWith(
                    '}',
                    $trimmed,
                    "Atribut x-data ke-{$index} terpotong sebelum kurung kurawal penutup (kemungkinan ada kutip ganda tidak ter-escape)."
                );
            }
        }

        // Pastikan potongan JS Alpine untuk Keahlian dan Bidang Minat tidak bocor sebagai teks terlihat di DOM
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();

        $bodyText = $dom->getElementsByTagName('body')->item(0)?->textContent ?? '';
        $this->assertStringNotContainsString('c.toLowerCase()', $bodyText);
        $this->assertStringNotContainsString('this.customSkills', $bodyText);
        $this->assertStringNotContainsString('this.customInterests', $bodyText);

        // Pastikan tombol & form tambah keahlian/minat berada di bagian atas sebelum daftar katalog
        $response
            ->assertSee('+ Tambah Keahlian Baru')
            ->assertSee('+ Tambah Minat Baru');

        $customSkillPos = strpos($html, 'id="custom-skill-input"');
        $skillCatalogPos = strpos($html, 'x-for="group in filteredGroups()"');
        $this->assertNotFalse($customSkillPos);
        $this->assertNotFalse($skillCatalogPos);
        $this->assertLessThan($skillCatalogPos, $customSkillPos);

        $customInterestPos = strpos($html, 'id="custom-interest-input"');
        $interestCatalogPos = strpos($html, 'x-for="interest in filteredCatalog()"');
        $this->assertNotFalse($customInterestPos);
        $this->assertNotFalse($interestCatalogPos);
        $this->assertLessThan($interestCatalogPos, $customInterestPos);
    }
}
