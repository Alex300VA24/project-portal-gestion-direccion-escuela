<?php

namespace App\Http\Controllers;

use App\Services\Portal\PortalAccessService;
use App\Services\Portal\PortalActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function __construct(private readonly PortalAccessService $portal) {}

    public function home(Request $request, PortalActivity $activity): View
    {
        $roles = $this->portal->rolesFor($request->user());

        return view('portal.home', [
            'roles' => $roles,
            'activeRole' => $this->portal->activeRole($request->user(), $request->session()->get('portal.active_role')),
            'activity' => $activity->forRoles($request->user(), $roles),
        ]);
    }

    public function modules(Request $request): View
    {
        $user = $request->user();
        $roles = $this->portal->rolesFor($user);
        $active = $this->portal->activeRole($user, $request->session()->get('portal.active_role'));

        // Datos de todos los roles del usuario: el cambio de rol es inmediato en el cliente.
        $byRole = [];
        foreach ($roles as $role) {
            $byRole[$role] = [
                'label' => $this->portal->label($role),
                'modules' => $this->portal->modulesFor($role)->all(),
                'locked' => $this->portal->lockedFor($role)->all(),
                'coverage' => array_values($this->portal->coverageFor($role)),
            ];
        }

        return view('portal.modules', [
            'roles' => $roles,
            'activeRole' => $active,
            'byRole' => $byRole,
            'total' => count(config('portal.modules')),
        ]);
    }

    public function setRole(Request $request): JsonResponse
    {
        $role = $request->validate(['role' => ['required', 'string']])['role'];

        abort_unless(in_array($role, $this->portal->rolesFor($request->user()), true), 403);

        $request->session()->put('portal.active_role', $role);

        return response()->json(['role' => $role]);
    }
}
