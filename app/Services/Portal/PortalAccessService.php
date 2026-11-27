<?php

namespace App\Services\Portal;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

class PortalAccessService
{
    /** Roles que el usuario tiene y que existen en la configuración del portal. */
    public function rolesFor(User $user): array
    {
        $configured = array_keys(config('portal.roles', []));

        return array_values(array_filter(
            $user->getRoleNames()->all(),
            fn (string $role) => in_array($role, $configured, true),
        ));
    }

    public function label(string $role): string
    {
        return config("portal.roles.{$role}.label", $role);
    }

    /** Rol activo: el guardado en sesión si sigue siendo válido, o el primero del usuario. */
    public function activeRole(User $user, ?string $stored): ?string
    {
        $roles = $this->rolesFor($user);

        return in_array($stored, $roles, true) ? $stored : ($roles[0] ?? null);
    }

    /** Módulos habilitados para el rol; el primero es el principal. */
    public function modulesFor(string $role): Collection
    {
        return collect(config("portal.roles.{$role}.modules", []))
            ->map(fn (string $code) => $this->module($code, $role))
            ->filter()
            ->values();
    }

    /** Módulos sin acceso para el rol, con los roles que sí los tienen. */
    public function lockedFor(string $role): Collection
    {
        $enabled = $this->modulesFor($role)->pluck('code')->all();

        return collect(array_keys(config('portal.modules', [])))
            ->reject(fn (string $code) => in_array($code, $enabled, true))
            ->map(function (string $code) {
                $module = $this->module($code);
                $module['available_for'] = collect(config('portal.roles', []))
                    ->filter(fn (array $role) => in_array($code, $role['modules'], true))
                    ->pluck('label')
                    ->values()
                    ->all();

                return $module;
            })
            ->values();
    }

    /** Habilitados y total por área. */
    public function coverageFor(string $role): array
    {
        $enabled = $this->modulesFor($role)->pluck('code')->all();
        $coverage = [];

        foreach (config('portal.areas', []) as $key => $area) {
            $codes = collect(config('portal.modules', []))
                ->filter(fn (array $module) => $module['area'] === $key)
                ->keys();

            $coverage[$key] = [
                'name' => $area['name'],
                'icon' => $area['icon'],
                'enabled' => $codes->filter(fn ($code) => in_array($code, $enabled, true))->count(),
                'total' => $codes->count(),
                'segments' => $codes->map(fn ($code) => in_array($code, $enabled, true))->all(),
            ];
        }

        return $coverage;
    }

    public function module(string $code, ?string $role = null): ?array
    {
        $module = config("portal.modules.{$code}");

        if (! $module) {
            return null;
        }

        return $module + [
            'code' => $code,
            'area_name' => config("portal.areas.{$module['area']}.name"),
            'url' => $this->url($module['role_routes'][$role] ?? $module['route'] ?? null),
        ];
    }

    private function url(?string $route): string
    {
        return $route && Route::has($route) ? route($route) : '#';
    }
}
