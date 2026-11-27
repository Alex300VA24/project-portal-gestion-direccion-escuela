# Prompt para Claude Code — identidad institucional unificada

Antes de empezar:
- Copia `DESIGN.md` en la raíz del repositorio (reemplaza el anterior).
- Copia la carpeta `referencias/` en `docs/design/referencias/`, reemplazando las referencias anteriores: `landing.dc.html`, `login.dc.html`, `portal.dc.html` y `modulo.dc.html`.

Luego pega en Claude Code, abierto en la raíz del proyecto, todo lo que sigue a la línea.

---

Vamos a unificar la identidad visual de todo el Portal de Gestión de Escuela (Laravel, monolito modular en `app/Modules/*`). Hoy la página pública, el acceso, el inicio del portal y el módulo Calidad usan estilos distintos. El objetivo es que todo el sistema se vea institucional y académico, con un solo lenguaje, y que los 11 módulos usen el mismo shell.

## Fuentes de verdad

1. **`DESIGN.md`** (léelo completo antes de tocar código): tipografía (sans del sistema + serif Iowan Old Style/Palatino), tokens de color, friso de Chan Chan, sello, shell común, componentes, pantallas y accesibilidad.
2. **`docs/design/referencias/*.dc.html`**: los prototipos aprobados. No son Blade:
   - `{{ x }}` es un valor calculado en `renderVals()` (el script del final).
   - `<sc-for>` → `@foreach`.
   - `<sc-if>` → `@if`.
   - `onClick`/`setState` → Alpine.
   - `<helmet><style>` → CSS del proyecto.
   - `data-props` (`escudo`, `rolInicial`, `estado`) son controles del prototipo: en producción salen de la configuración, del usuario autenticado o del estado real del formulario.
   - Los estilos en línea son la especificación; conviértelos en clases.

## Paso 1 — Auditoría (no cambies nada todavía)

Entrégame una tabla con:
- **Cada layout y vista principal:** pública, auth, portal, `layouts.calidad` y las vistas de los otros módulos.
- **Qué usa cada una:** fuentes, colores, componentes y si tiene barra lateral propia.
- **Estilos a retirar:** clases o archivos que quedan obsoletos con el nuevo diseño, como la órbita animada, las manchas con `morph`, el entramado a pantalla completa, Fira Sans/Fira Code y las sombras grandes.
- **Escudo:** cómo se carga hoy (ruta del archivo).
- **Menús de los módulos:** cómo se define hoy el menú de cada módulo.

Propón el plan de migración en una lista corta y espera mi visto bueno.

## Paso 2 — Base del sistema

- **`resources/css/portal.css`:**
  - Reemplaza la capa visual anterior por los tokens de DESIGN.md §2, la tipografía de §1 (`--font-sans`, `--font-serif`, base 14,5 px/1,5; `h1` de 30 px, 25 px por debajo de 640 px; `h2` de 19 px) y las variantes `data-theme="dark"` y `data-contrast="alto"` para cada token.
  - Mantén las variables `--quality-*` solo mientras sean necesarias. Su objetivo es apuntar a los tokens nuevos.
- **Fuentes:** quita la carga de Fira desde Bunny. Las fuentes nuevas son del sistema: no se descarga nada.
- **Componentes Blade compartidos** en `resources/views/components/`:
  - `x-brand`: escudo desde `config('portal.images.escudo')`; si no hay, el sello provisional «UNT».
  - `x-friso`: incluye el `<pattern>` una sola vez por página.
  - `x-sello`.
  - `x-app.shell`: barra lateral, barra superior, ruta y slot de contenido. Ver §5.
  - `x-app.sidebar`: recibe la definición de menú del módulo.
  - `x-app.topbar`.
  - `x-page-header`: `h1`, descripción y slot de acciones.
  - `x-module-card`.
  - `x-kpi-strip`.
  - `x-frame-card`.
  - `x-progress-row`.
  - `x-empty-state`: con anillo y leyenda; reemplaza los gráficos con punto negro.
  - `x-status-pill`.
  - `x-notice`.
  - `x-switch`.
  - `x-btn`.
- **Menús:** cada módulo define su navegación en un archivo propio (por ejemplo `app/Modules/Calidad/navigation.php`, con grupos, items, icono `d` y nombre de ruta). El shell la pinta y marca como activo el item de la ruta actual. El portal tiene la suya: Inicio, Mis módulos, Preferencias, Ayuda y, debajo, «Módulos de tu rol».
- **Catálogo:** `config/portal.php` con los 11 módulos de la tabla de DESIGN.md §7 (código, nombre, descripción, área, icono, ruta real). Ojo: el módulo MAT se llama «Matrícula no Regular»; confirma el nombre real en el código.

## Paso 3 — Pantallas

1. **Página pública** según `landing.dc.html`:
   - Barra institucional, friso, cabecera fija y hero con el sello. Los 11 nodos se calculan en PHP con seno y coseno, igual que la referencia.
   - Módulos por área, acceso por rol con matriz y CTA.
   - Footer con contacto desde `config('portal.contact')`. Agrega el enlace de salto.
2. **Acceso:** cambia solo la presentación de la vista de login actual según `login.dc.html`. Conserva campos, validación, `@csrf`, recordarme, recuperación y mensajes. El error sale de `$errors`; el estado de envío, de Alpine.
3. **Inicio del portal** según `portal.dc.html`, dentro de `x-app.shell`:
   - Selector de rol solo con los roles reales del usuario.
   - Resumen de cifras, módulos por área con buscador y «Sin acceso con este rol».
   - Módulo principal, acceso por área y preferencias de lectura conectadas al mecanismo existente de `localStorage` y atributos en `<html>`.
4. **Módulo Calidad** según `modulo.dc.html`: migra `layouts.calidad` a `x-app.shell` con su menú. Mantén las rutas, los datos y los servicios: solo cambia la presentación de la portada del módulo (cabecera, aviso, tarjetas de marco, barras y estados vacíos) y del resto de sus vistas, usando los componentes nuevos.
5. **Los otros 10 módulos:** que todos usen `x-app.shell` con su propio menú y `x-page-header` en cada vista. Si un módulo todavía no tiene vistas, crea una portada mínima con cabecera y un estado vacío («Este módulo está en construcción») para que la navegación no se rompa.

## Reglas

- **Una sola firma:** el friso de 12 px, solo en los lugares de DESIGN.md §3. Nada de patrones a pantalla completa, manchas animadas, vidrio, degradados en texto ni sombras grandes.
- **Tipografía:** serif solo para títulos, marca y cifras; todo lo demás en sans del sistema. Nada de Fira.
- **Forma:** radios de 8 px en controles y 12 px en tarjetas; elevación con borde. Verde solo para acciones.
- **Movimiento:** solo entradas cortas, hover y acordeón, y todo se anula con `prefers-reduced-motion`.
- **Datos:** no inventes. Los marcadores de contacto van en `config/portal.php`. Si falta una ruta de módulo, deja `#` con un TODO.
- **Seguridad:** cada ruta de módulo debe tener su autorización por rol en el servidor. Si falta, agrégala o avísame.
- **Dependencias:** sin nuevas dependencias de npm ni de Composer sin preguntarme. Alpine ya viene con Livewire.

## Verificación

1. `npm run build` y `php artisan test` en verde. Agrega tests de que el shell marca el item activo y de que un usuario sin rol no puede abrir un módulo.
2. Revisa a 1440 px y 390 px:
   - La página pública, el acceso, el inicio del portal, Calidad y al menos otro módulo.
   - El modo oscuro, el alto contraste y el texto `xl`.
   - Si tienes herramientas de navegador, toma capturas y compáralas con las referencias.
3. Busca restos del estilo anterior (`Fira`, `morph`, `ripple`, `orbit`, colores fuera de los tokens) y elimínalos.
4. Entrégame:
   - Archivos creados, modificados y eliminados.
   - TODO pendientes: escudo, contacto, rutas y roles.
   - Diferencias con las referencias y su motivo.

Trabaja por pasos y espera mi confirmación entre el 1 y el 2, y al terminar cada pantalla del paso 3.
