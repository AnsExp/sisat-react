<?php

namespace App\Http\Controllers;

use App\Enums\CompanyRole;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Http\Services\UserService;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Users of the system. Each route needs its permission (read.users,
 * store.users…); today no role has them, so only super admins manage users.
 */
class UserController extends Controller
{
    public function __construct(private UserService $service) {}

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Inertia::render('users/index', [
            'companies' => Company::query()->orderBy('name')->get(['id', 'name']),
            'roles' => array_map(
                fn (CompanyRole $role): array => ['value' => $role->value, 'label' => $role->label()],
                CompanyRole::cases(),
            ),
            'data' => Inertia::defer(fn () => UserResource::collection(
                User::with('companyRoles')
                    ->orderBy('name')
                    ->paginate(perPage: config('app.page_limit'), pageName: 'page')
                    ->withQueryString()
            )),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(UserRequest $request)
    {
        $user = $this->service->store($request);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Usuario {$user->name} creado."]);

        return to_route('users.index');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UserRequest $request, User $user)
    {
        $user = $this->service->update($request, $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Usuario {$user->name} actualizado."]);

        return back(fallback: route('users.index'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, User $user)
    {
        $this->service->destroy($user, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Usuario {$user->name} eliminado."]);

        return to_route('users.index');
    }
}
