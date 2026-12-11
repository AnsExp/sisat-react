<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeListRequest;
use App\Http\Requests\FemoRequest;
use App\Http\Resources\EmployeeResource;
use App\Http\Resources\WorkspaceResource;
use App\Models\Employee;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FemoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(EmployeeListRequest $request)
    {
        $company = CurrentCompany::get($request);
        $company->load('ciiu');
        $filters = $request->filters();

        return Inertia::render('femo/index', [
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
    public function form(Employee $employee)
    {
        return Inertia::render('femo/form', [
            'employee' => EmployeeResource::make($employee->load(['workspace', 'position', 'ciuo', 'vitalSigns']))->resolve(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(FemoRequest $request, Employee $employee) {}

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
