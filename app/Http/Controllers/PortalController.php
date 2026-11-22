<?php

namespace App\Http\Controllers;

use App\Services\Portal\PortalAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function __construct(private readonly PortalAccessService $portal) {}

    public function home(Request $request): View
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

        return view('portal.home', [
            'user' => $user,
            'roles' => $roles,
            'activeRole' => $active,
            'byRole' => $byRole,
            'initials' => collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)
                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode(''),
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
