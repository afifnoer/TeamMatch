<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    /**
     * Halaman Riwayat Aktivitas / Audit Log (Read-Only — NFR-06, SRS-FR-13).
     */
    public function index(Request $request): View
    {
        $rawUserId = $request->query('user_id');
        $rawAction = $request->query('action', '');
        $rawDateFrom = $request->query('date_from', '');
        $rawDateTo = $request->query('date_to', '');

        $userId = is_scalar($rawUserId) && (string) $rawUserId !== '' ? (int) $rawUserId : null;
        $action = is_string($rawAction) ? trim($rawAction) : '';
        $dateFrom = is_string($rawDateFrom) ? trim($rawDateFrom) : '';
        $dateTo = is_string($rawDateTo) ? trim($rawDateTo) : '';

        $query = ActivityLog::query()
            ->with('user:id,name,email,role')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($userId !== null && $userId > 0) {
            $query->where('user_id', $userId);
        }

        if ($action !== '') {
            $pattern = '%'.addcslashes($action, '\\%_').'%';
            $query->where('action', 'ilike', $pattern);
        }

        $parsedDateFrom = $this->parseSafeDate($dateFrom);
        if ($parsedDateFrom !== null) {
            $query->where('created_at', '>=', $parsedDateFrom->startOfDay()->utc());
        } else {
            $dateFrom = '';
        }

        $parsedDateTo = $this->parseSafeDate($dateTo);
        if ($parsedDateTo !== null) {
            $query->where('created_at', '<=', $parsedDateTo->endOfDay()->utc());
        } else {
            $dateTo = '';
        }

        $logs = $query->paginate(20)->withQueryString();

        $actorIds = ActivityLog::query()
            ->whereNotNull('user_id')
            ->select('user_id')
            ->distinct()
            ->pluck('user_id');

        $actors = User::query()
            ->whereIn('id', $actorIds)
            ->select(['id', 'name', 'role'])
            ->orderBy('name')
            ->get();

        $distinctActions = ActivityLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('admin.activity-logs.index', [
            'logs' => $logs,
            'actors' => $actors,
            'distinctActions' => $distinctActions,
            'filters' => [
                'user_id' => $userId,
                'action' => $action,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    private function parseSafeDate(string $value): ?CarbonImmutable
    {
        if ($value === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        try {
            $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $value, DateTimeHelper::displayTimezone());
        } catch (\Throwable) {
            return null;
        }

        if ($parsed === false || $parsed->format('Y-m-d') !== $value) {
            return null;
        }

        return $parsed;
    }
}
