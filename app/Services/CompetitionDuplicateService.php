<?php

namespace App\Services;

use App\Enums\CompetitionStatus;
use App\Enums\TeamStatus;
use App\Models\Competition;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class CompetitionDuplicateService
{
    /**
     * Normalisasi nama kompetisi: lowercase, ganti tanda baca dengan spasi, ringkas spasi ganda.
     */
    public function normalizeName(string $name): string
    {
        return Str::of($name)
            ->lower()
            ->replaceMatches('/[^a-z0-9\s]/', ' ')
            ->squish()
            ->toString();
    }

    /**
     * Normalisasi URL panduan sesuai DEC-11:
     * trim, lowercase host, hapus skema http(s):// & www., hapus trailing slash,
     * buang query tracking (utm_*, fbclid, gclid), urutkan sisa query, buang fragment.
     */
    public function normalizeGuideUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        $parts = parse_url($trimmed);
        if ($parts === false || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) $parts['host']);
        $host = (string) preg_replace('/^www\./', '', $host);

        $port = isset($parts['port']) ? (int) $parts['port'] : null;
        $isDefaultPort = ($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443);
        $authority = ($port !== null && ! $isDefaultPort) ? "{$host}:{$port}" : $host;

        $path = (string) ($parts['path'] ?? '');
        $path = (string) preg_replace('#/+#', '/', $path);
        $path = rtrim($path, '/');

        $normalizedQuery = '';
        if (! empty($parts['query'])) {
            parse_str($parts['query'], $params);

            $filtered = [];
            foreach ($params as $key => $value) {
                $lowerKey = strtolower((string) $key);

                if (
                    str_starts_with($lowerKey, 'utm_')
                    || in_array($lowerKey, ['fbclid', 'gclid'], true)
                ) {
                    continue;
                }

                $filtered[$key] = $value;
            }

            if ($filtered !== []) {
                ksort($filtered);
                $normalizedQuery = http_build_query($filtered);
            }
        }

        return $authority.$path.($normalizedQuery !== '' ? '?'.$normalizedQuery : '');
    }

    /**
     * Cari maksimal $limit kompetisi serupa menggunakan PostgreSQL pg_trgm + ILIKE,
     * dengan urutan prioritas status OPEN di atas CLOSED lalu skor similarity DESC.
     *
     * @return Collection<int, Competition>
     */
    public function suggestSimilar(string $query, int $limit = 5): Collection
    {
        $normalized = $this->normalizeName($query);

        if (mb_strlen($normalized) < 3) {
            return new Collection;
        }

        $escapedLike = addcslashes($normalized, '\\%_');

        return Competition::query()
            ->select([
                'id',
                'name',
                'organizer',
                'status',
                'is_verified',
                'registration_end',
            ])
            ->withCount([
                'teams as open_teams_count' => static fn ($q) => $q->where('status', TeamStatus::OPEN->value),
            ])
            ->where(static function ($q) use ($normalized, $escapedLike): void {
                $q->whereRaw('normalized_name % ?', [$normalized])
                    ->orWhere('normalized_name', 'ILIKE', '%'.$escapedLike.'%');
            })
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END ASC', [CompetitionStatus::OPEN->value])
            ->orderByRaw('similarity(normalized_name, ?) DESC', [$normalized])
            ->orderBy('registration_end')
            ->limit($limit)
            ->get();
    }

    /**
     * Cek duplikat persis pada kompetisi berstatus OPEN (BR-22, BR-23).
     * Kompetisi berstatus CLOSED tidak memblokir unggahan baru.
     */
    public function findExactOpenDuplicate(
        string $name,
        ?string $guideUrl,
        ?int $ignoreCompetitionId = null,
    ): ?Competition {
        $normalizedName = $this->normalizeName($name);
        $normalizedGuideUrl = $this->normalizeGuideUrl($guideUrl);

        return Competition::query()
            ->where('status', CompetitionStatus::OPEN->value)
            ->when(
                $ignoreCompetitionId !== null,
                static fn ($query) => $query->whereKeyNot($ignoreCompetitionId)
            )
            ->where(static function ($query) use ($normalizedName, $normalizedGuideUrl): void {
                $query->where('normalized_name', $normalizedName);

                if ($normalizedGuideUrl !== null) {
                    $query->orWhere('normalized_guide_url', $normalizedGuideUrl);
                }
            })
            ->first();
    }

    /**
     * Cek apakah mahasiswa sudah mencapai batas unggah harian (default 3 lomba per 24 jam — SR-09).
     * Dosen dan Admin tidak dibatasi.
     */
    public function hasReachedDailyLimit(User $user): bool
    {
        if (! $user->isStudent()) {
            return false;
        }

        $limit = (int) config('teammatch.student_daily_competition_limit', 3);

        return $this->recentUploadsCount($user) >= $limit;
    }

    /**
     * Hitung sisa kuota unggah harian untuk Mahasiswa (null untuk Dosen/Admin karena tanpa batas).
     */
    public function remainingDailyQuota(User $user): ?int
    {
        if (! $user->isStudent()) {
            return null;
        }

        $limit = (int) config('teammatch.student_daily_competition_limit', 3);

        return max(0, $limit - $this->recentUploadsCount($user));
    }

    private function recentUploadsCount(User $user): int
    {
        return Competition::query()
            ->where('created_by', $user->id)
            ->where('created_at', '>=', now()->subHours(24))
            ->count();
    }
}
