<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesPerPage;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    use ResolvesPerPage;

    /**
     * The available activity types for filtering.
     *
     * @var array<int, string>
     */
    public const TYPES = ['info', 'success', 'warning', 'danger'];

    public function index(Request $request)
    {
        $filters = $this->filters($request);

        $query = $this->query($filters);

        return view('admin.activity.index', [
            'pageTitle' => 'Audit log',
            'entries' => $query->with('user')->orderByDesc('id')->paginate($this->perPage($request, 25))->withQueryString(),
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            'types' => self::TYPES,
            'q' => $filters['q'],
            'type' => $filters['type'],
            'userId' => $filters['user_id'],
            'from' => $filters['from'],
            'to' => $filters['to'],
            'stats' => [
                'total' => ActivityLog::count(),
                'today' => ActivityLog::whereDate('created_at', now()->toDateString())->count(),
                'week' => ActivityLog::where('created_at', '>=', now()->subDays(7))->count(),
                'actors' => ActivityLog::whereNotNull('user_id')->distinct('user_id')->count('user_id'),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $rows = $this->query($filters)->with('user')->orderByDesc('id')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['When', 'Type', 'Actor', 'Message', 'Subject', 'IP']);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->created_at?->toDateTimeString(),
                    $row->type,
                    $row->user?->name ?? 'System',
                    $row->message,
                    $row->subject,
                    $row->ip,
                ]);
            }

            fclose($out);
        }, 'audit-log-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array{q: string, type: string, user_id: int|null, from: string, to: string}
     */
    protected function filters(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
            'type' => (string) $request->query('type', 'all'),
            'user_id' => $request->query('user') ? (int) $request->query('user') : null,
            'from' => (string) $request->query('from', ''),
            'to' => (string) $request->query('to', ''),
        ];
    }

    protected function query(array $filters): Builder
    {
        return ActivityLog::query()
            ->when($filters['q'] !== '', function (Builder $query) use ($filters) {
                $query->where(function (Builder $w) use ($filters) {
                    $w->where('message', 'like', "%{$filters['q']}%")
                        ->orWhere('subject', 'like', "%{$filters['q']}%");
                });
            })
            ->when(in_array($filters['type'], self::TYPES, true), fn (Builder $query) => $query->where('type', $filters['type']))
            ->when($filters['user_id'], fn (Builder $query) => $query->where('user_id', $filters['user_id']))
            ->when($filters['from'] !== '', fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['from']))
            ->when($filters['to'] !== '', fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['to']));
    }
}
