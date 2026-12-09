<?php

namespace Tests\Unit\Services;

use App\Enums\CompetitionStatus;
use App\Models\Competition;
use App\Models\User;
use App\Services\CompetitionDuplicateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompetitionDuplicateServiceTest extends TestCase
{
    use RefreshDatabase;

    private CompetitionDuplicateService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new CompetitionDuplicateService;
    }

    public function test_normalize_name_lowercases_removes_punctuation_and_squishes_spaces(): void
    {
        $this->assertSame('gemastik 2026', $this->service->normalizeName('  GEMASTIK   2026!  '));
        $this->assertSame('pkm kc 2026', $this->service->normalizeName('PKM-KC: 2026'));
        $this->assertSame('pkm kc 2026', $this->service->normalizeName('pkm kc 2026'));
    }

    public function test_normalize_guide_url_follows_dec_11_rules(): void
    {
        $this->assertNull($this->service->normalizeGuideUrl(null));
        $this->assertNull($this->service->normalizeGuideUrl('   '));

        $urlA = 'https://WWW.Gemastik.Kemdikbud.go.id/panduan-2026/?utm_source=instagram&b=2&fbclid=abc123&a=1&gclid=xyz#section';
        $urlB = 'http://gemastik.kemdikbud.go.id/panduan-2026?a=1&b=2&utm_medium=story';

        $this->assertSame('gemastik.kemdikbud.go.id/panduan-2026?a=1&b=2', $this->service->normalizeGuideUrl($urlA));
        $this->assertSame('gemastik.kemdikbud.go.id/panduan-2026?a=1&b=2', $this->service->normalizeGuideUrl($urlB));

        // Trailing slash & default port dihapus
        $this->assertSame(
            'simbelmawa.kemdikbud.go.id/pkm',
            $this->service->normalizeGuideUrl('https://www.simbelmawa.kemdikbud.go.id:443/pkm///')
        );
    }

    public function test_suggest_similar_returns_empty_under_3_chars_and_orders_open_above_closed(): void
    {
        $admin = User::factory()->admin()->create();

        Competition::factory()->closed()->create([
            'created_by' => $admin->id,
            'name' => 'GEMASTIK 2025',
            'normalized_name' => $this->service->normalizeName('GEMASTIK 2025'),
            'status' => CompetitionStatus::CLOSED,
        ]);

        Competition::factory()->open()->create([
            'created_by' => $admin->id,
            'name' => 'GEMASTIK 2026 — Pengembangan Perangkat Lunak',
            'normalized_name' => $this->service->normalizeName('GEMASTIK 2026 — Pengembangan Perangkat Lunak'),
            'status' => CompetitionStatus::OPEN,
        ]);

        $this->assertCount(0, $this->service->suggestSimilar('ge'));

        $results = $this->service->suggestSimilar('gem');
        $this->assertCount(2, $results);
        $this->assertSame(CompetitionStatus::OPEN, $results->first()->status);
        $this->assertStringContainsString('GEMASTIK 2026', $results->first()->name);
        $this->assertSame(CompetitionStatus::CLOSED, $results->last()->status);
    }

    public function test_find_exact_open_duplicate_matches_open_name_or_url_but_ignores_closed(): void
    {
        $admin = User::factory()->admin()->create();

        $closed = Competition::factory()->closed()->create([
            'created_by' => $admin->id,
            'name' => 'Hackathon Kampus 2025',
            'normalized_name' => $this->service->normalizeName('Hackathon Kampus 2025'),
            'guide_url' => 'https://hackathon.ac.id/2025',
            'normalized_guide_url' => $this->service->normalizeGuideUrl('https://hackathon.ac.id/2025'),
        ]);

        $open = Competition::factory()->open()->create([
            'created_by' => $admin->id,
            'name' => 'GEMASTIK 2026',
            'normalized_name' => $this->service->normalizeName('GEMASTIK 2026'),
            'guide_url' => 'https://gemastik.kemdikbud.go.id/2026',
            'normalized_guide_url' => $this->service->normalizeGuideUrl('https://gemastik.kemdikbud.go.id/2026'),
        ]);

        // BR-23: lomba CLOSED tidak memblokir
        $this->assertNull($this->service->findExactOpenDuplicate('Hackathon Kampus 2025', 'https://hackathon.ac.id/2025'));
        $this->assertNotNull($closed);

        // BR-22: nama sama (dengan spasi/huruf beda) terdeteksi
        $foundByName = $this->service->findExactOpenDuplicate('  gemastik   2026 ', null);
        $this->assertSame($open->id, $foundByName?->id);

        // BR-22: URL panduan sama (dengan www & utm) terdeteksi
        $foundByUrl = $this->service->findExactOpenDuplicate(
            'Nama Berbeda 2026',
            'https://www.gemastik.kemdikbud.go.id/2026/?utm_source=wa'
        );
        $this->assertSame($open->id, $foundByUrl?->id);

        // Abaikan ID sendiri saat update
        $this->assertNull($this->service->findExactOpenDuplicate('GEMASTIK 2026', null, $open->id));
    }

    public function test_daily_limit_applies_only_to_students_within_24_hours(): void
    {
        $student = User::factory()->student()->create();
        $lecturer = User::factory()->lecturer()->create();
        $admin = User::factory()->admin()->create();

        // 2 unggahan hari ini + 1 unggahan 2 hari lalu -> belum mencapai batas 3/24 jam
        Competition::factory()->count(2)->create(['created_by' => $student->id, 'created_at' => now()->subHours(2)]);
        Competition::factory()->create(['created_by' => $student->id, 'created_at' => now()->subDays(2)]);

        $this->assertFalse($this->service->hasReachedDailyLimit($student));
        $this->assertSame(1, $this->service->remainingDailyQuota($student));

        // Tambah unggahan ke-3 dalam 24 jam -> mencapai batas
        Competition::factory()->create(['created_by' => $student->id, 'created_at' => now()->subMinutes(10)]);
        $this->assertTrue($this->service->hasReachedDailyLimit($student));
        $this->assertSame(0, $this->service->remainingDailyQuota($student));

        // Dosen & Admin tidak pernah dibatasi
        Competition::factory()->count(5)->create(['created_by' => $lecturer->id]);
        Competition::factory()->count(5)->create(['created_by' => $admin->id]);
        $this->assertFalse($this->service->hasReachedDailyLimit($lecturer));
        $this->assertFalse($this->service->hasReachedDailyLimit($admin));
        $this->assertNull($this->service->remainingDailyQuota($lecturer));
    }
}
