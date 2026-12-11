<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeVitalSignRequest;
use App\Http\Services\EmployeeService;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class EmployeeVitalSignController extends Controller
{
    public function __construct(private EmployeeService $service) {}

    /**
     * Update the medical information (vital signs) of the employee.
     */
    public function __invoke(EmployeeVitalSignRequest $request, Employee $employee): RedirectResponse
    {
        $this->service->updateVitalSigns($employee, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Información médica actualizada.']);

        return to_route('employees.show', $employee);
    }
}
