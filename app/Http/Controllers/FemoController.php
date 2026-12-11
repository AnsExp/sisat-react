<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeListRequest;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\EmployeeResource;
use App\Http\Resources\WorkspaceResource;
use App\Models\Company;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FemoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(EmployeeListRequest $request)
    {
        $companies = Company::orderBy('name')->select('slug', 'name')->get();
        $slug = $request->input('company', null);
        $company = Company::findBySlug($slug ?? $companies->first()->slug);
        $company->load('ciiu');
        $filters = $request->filters();

        return Inertia::render('femo/index', [
            'companies' => $companies,
            'company' => CompanyResource::make($company)->resolve(),
            'filters' => $filters,
            'workspaces' => WorkspaceResource::collection(
                $company->workspaces()
                    ->with(['positions' => fn ($query) => $query->orderBy('name')])
                    ->orderBy('name')
                    ->get()
            )->resolve(),
            'data' => Inertia::defer(fn () => EmployeeResource::collection(
                $company
                    ->employees()
                    ->with(['workspace', 'position'])
                    ->filter($filters)
                    ->paginate(config('app.page_limit'))
                    ->withQueryString(),
            )),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
