<?php

namespace App\Http\Controllers;

use App\Http\Resources\CIIUResource;
use App\Models\CIIU;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CIIUSearchController extends Controller
{
    /**
     * Maximum number of CIIU codes returned per search.
     */
    public const int LIMIT = 20;

    /**
     * Search CIIU codes by code or description.
     */
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $search = trim($validated['search'] ?? '');

        $ciius = CIIU::query()
            ->when($search !== '', fn (Builder $query) => $query
                ->where('code', 'like', "{$search}%")
                ->orWhere('description', 'like', "%{$search}%"))
            ->orderBy('code')
            ->limit(self::LIMIT)
            ->get();

        return CIIUResource::collection($ciius);
    }
}
