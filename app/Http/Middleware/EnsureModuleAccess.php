<?php

namespace App\Http\Middleware;

use App\Services\Portal\PortalAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Impide entrar por URL a un módulo que el portal no habilita para el usuario.
 *
 * Es la puerta del módulo: cada módulo sigue aplicando dentro sus propios roles y permisos.
 * Quien no ha iniciado sesión no se evalúa aquí; lo resuelve el `auth` de cada ruta.
 * Una cuenta sin rol del portal puede ver la portada pública de un módulo, pero nada de su interior.
 */
final class EnsureModuleAccess
{
    /**
     * Pantallas que no dependen de los módulos del rol: las de enlace personal y la consulta de
     * horarios publicados, abiertas a cualquier cuenta.
     */
    private const ABIERTAS = [
        'gestion-horarios/consulta',
        'gestion-horarios/consulta-publicados',
        'gestion-horarios/semana-publicada',
        'gestion-horarios/publicados',
        'gestion-horarios/catalogo-publico',
        'seguimiento-egresado/acceso*',
        'seguimiento-egresado/egresado*',
        'seguimiento-egresado/encuesta-empresa*',
    ];

    public function __construct(private readonly PortalAccessService $portal) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $request->is(...self::ABIERTAS) && ! $this->esPortadaParaCuentaSinRol($request)) {
            $code = $this->portal->codeForPath((string) $request->segment(1));

            abort_if($code !== null && ! $this->portal->canAccess($user, $code), 403);
        }

        return $next($request);
    }

    private function esPortadaParaCuentaSinRol(Request $request): bool
    {
        return $request->segment(2) === null && $this->portal->rolesFor($request->user()) === [];
    }
}
