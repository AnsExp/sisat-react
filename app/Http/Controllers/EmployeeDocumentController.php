<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeDocumentType;
use App\Http\Requests\EmployeeDocumentRequest;
use App\Http\Services\EmployeeService;
use App\Models\Employee;
use App\Support\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class EmployeeDocumentController extends Controller
{
    /**
     * Uploads a document to the record of the employee.
     */
    public function store(EmployeeDocumentRequest $request, Employee $employee, EmployeeService $service): RedirectResponse
    {
        abort_unless($employee->company_id === CurrentCompany::get($request)?->id, 404);

        $type = $request->enum('type', EmployeeDocumentType::class);
        $service->storeDocument($employee, $type, $request->validated('date'), $request->file('document'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$type->label()}: documento guardado en la ficha de {$employee->display_name()}."]);

        return to_route('employees.show', $employee);
    }
}
