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
        $userId = $request->filled('user_id') ? (int) $request->query('user_id') : null;
        $action = trim((string) $request->query('action', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $query = ActivityLog::query()
            ->with('user:id,name,email,role')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($userId !== null && $userId > 0) {
            $query->where('user_id', $userId);
        }

        if ($action !== '') {
            $pattern = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $action).'%';
            $query->where('action', 'ilike', $pattern);
        }

        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1) {
            $fromUtc = CarbonImmutable::parse($dateFrom.' 00:00:00', DateTimeHelper::displayTimezone())->utc();
            $query->where('created_at', '>=', $fromUtc);
        }

        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1) {
            $toUtc = CarbonImmutable::parse($dateTo.' 23:59:59', DateTimeHelper::displayTimezone())->utc();
            $query->where('created_at', '<=', $toUtc);
        }

        $logs = $query->paginate(20)->withQueryString();

        $actors = User::query()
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
}
