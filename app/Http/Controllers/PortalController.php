<?php

namespace App\Http\Controllers;

use App\Services\Portal\PortalAccessService;
use App\Services\Portal\PortalActivity;
use App\Services\Portal\PortalSummary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function __construct(private readonly PortalAccessService $portal) {}

    public function home(Request $request, PortalActivity $activity, PortalSummary $summary): View
    {
        $roles = $this->portal->rolesFor($request->user());
        $period = $summary->period();
        $notices = $activity->forRoles($request->user(), $roles);

        $byRole = [];
        foreach ($roles as $role) {
            $modules = $this->portal->modulesFor($role)->all();
            $byRole[$role] = [
                'label' => $this->portal->label($role),
                'modules' => $modules,
                'agenda' => $summary->agenda($request->user(), $role, $modules, $period),
                'coverage' => array_values($this->portal->coverageFor($role)),
                'figures' => $summary->figures($role, $period),
                'unread' => $notices[$role]->filter(fn (array $item) => ! $item['notice']->leida_en)->count(),
            ];
        }

        return view('portal.home', [
            'roles' => $roles,
            'activeRole' => $this->portal->activeRole($request->user(), $request->session()->get('portal.active_role')),
            'activity' => $notices,
            'byRole' => $byRole,
            'period' => $period,
            'total' => count(config('portal.modules')),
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
