<?php

namespace App\Http\Controllers;

use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;

/**
 * Audit log of the current company: the writes to the database, filtered by
 * user, record (table) and action. Read only: the log is never edited.
 */
class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $company = CurrentCompany::get($request);
        $filters = $request->validate([
            'user' => ['nullable', 'integer'],
            'table' => ['nullable', 'string', 'max:64'],
            'action' => ['nullable', 'string', 'max:16'],
        ]);
        $logs = AuditLog::query()->whereBelongsTo($company);

        return Inertia::render('audit-logs/index', [
            'filters' => [
                'user' => $filters['user'] ?? null,
                'table' => $filters['table'] ?? null,
                'action' => $filters['action'] ?? null,
            ],
            'users' => User::query()
                ->whereIn('id', (clone $logs)->select('user_id'))
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (User $user) => ['value' => (string) $user->id, 'label' => $user->name]),
            'tables' => self::options(
                (clone $logs)->distinct()->pluck('table'),
                AuditLog::TABLES,
            ),
            'actions' => self::options(collect(array_keys(AuditLog::ACTIONS)), AuditLog::ACTIONS),
            'data' => Inertia::defer(fn () => AuditLogResource::collection((clone $logs)
                ->with('user:id,name')
                ->when($filters['user'] ?? null, fn ($query, $user) => $query->where('user_id', $user))
                ->when($filters['table'] ?? null, fn ($query, $table) => $query->where('table', $table))
                ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
                ->latest('id')
                ->paginate(perPage: config('app.page_limit'))
                ->withQueryString())),
        ]);
    }

    /**
     * Select options of the given values, by label.
     *
     * @param  Collection<int, string>  $values
     * @param  array<string, string>  $labels
     * @return list<array{value: string, label: string}>
     */
    private static function options(Collection $values, array $labels): array
    {
        return $values
            ->map(fn (string $value) => ['value' => $value, 'label' => $labels[$value] ?? $value])
            ->sortBy('label')
            ->values()
            ->all();
    }
}
