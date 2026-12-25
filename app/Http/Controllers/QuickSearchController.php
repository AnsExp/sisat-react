<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\SisatActivity;
use App\Models\User;
use App\Support\CurrentCompany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Quick access menu (Ctrl+K): employees of the current company and SISAT
 * activities matching the term, each only for users who can read them.
 */
class QuickSearchController extends Controller
{
    /**
     * Most results of each kind.
     */
    private const LIMIT = 8;

    public function __invoke(Request $request): JsonResponse
    {
        $term = Str::limit(trim($request->string('q')->value()), 100, '');
        $user = $request->user();

        if ($term === '') {
            return response()->json(['employees' => [], 'activities' => []]);
        }

        return response()->json([
            'employees' => $user->can('read.employees') ? $this->employees($request, $term) : [],
            'activities' => $user->can('read.sisat') ? $this->activities($user, $term) : [],
        ]);
    }

    /**
     * Employees by name or ID card, working ones first; dismissed ones are
     * marked so they can still be found and readmitted.
     *
     * @return list<array{key: string, full_name: string, id_card: string, workspace: string|null, fired: bool, url: string}>
     */
    private function employees(Request $request, string $term): array
    {
        return CurrentCompany::get($request)
            ->employees()
            ->search($term)
            ->with('workspace')
            ->orderByRaw('fired_at IS NULL DESC')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Employee $employee) => [
                'key' => $employee->key,
                'full_name' => Str::squish($employee->display_name()),
                'id_card' => $employee->id_card,
                'workspace' => $employee->workspace?->name,
                'fired' => $employee->fired_at !== null,
                'url' => route('employees.show', $employee, absolute: false),
            ])
            ->all();
    }

    /**
     * SISAT activities with a page whose name or module matches every word
     * of the term, ignoring accents and case. Without the ones locked for the user.
     *
     * @return list<array{name: string, module: string, url: string}>
     */
    private function activities(User $user, string $term): array
    {
        $words = preg_split('/\s+/', self::normalize($term), flags: PREG_SPLIT_NO_EMPTY);

        return SisatActivity::query()
            ->with('module')
            ->orderBy('name')
            ->get()
            ->filter(fn (SisatActivity $activity) => $activity->viewableBy($user))
            ->filter(fn (SisatActivity $activity) => is_file(resource_path("js/pages/sisat/modules/{$activity->module->slug}/{$activity->slug}.tsx")))
            ->filter(function (SisatActivity $activity) use ($words) {
                $text = self::normalize("{$activity->name} {$activity->module->name}");

                return collect($words)->every(fn (string $word) => str_contains($text, $word));
            })
            ->take(self::LIMIT)
            ->map(fn (SisatActivity $activity) => [
                'name' => $activity->name,
                'module' => $activity->module->name,
                'url' => route('sisat.activity', [$activity->module, $activity], absolute: false),
            ])
            ->values()
            ->all();
    }

    private static function normalize(string $text): string
    {
        return Str::lower(Str::ascii($text));
    }
}
