# Prompt para Claude Code

Copia todo lo que está debajo de la línea en Claude Code, abierto en la raíz del proyecto (`C:\Calidad_v2` o donde esté el repositorio).
Antes de empezar, copia en el proyecto:
- `DESIGN.md` → raíz del repositorio (reemplaza el actual).
- `referencias/landing.dc.html`, `referencias/login.dc.html` y `referencias/portal.dc.html` → `docs/design/referencias/`.

---

Vas a implementar el nuevo diseño del Portal Institucional de la Dirección de Escuela de Ingeniería Informática (UNT) en este proyecto Laravel (monolito modular, `app/Modules/*`). Son tres pantallas: la landing pública, el inicio de sesión y el portal autenticado con los módulos por rol.

## Fuentes de verdad

1. `DESIGN.md` en la raíz: tokens, textura, tipografía, movimiento, componentes, puntos de quiebre y reglas de accesibilidad. Léelo completo antes de tocar código.
2. `docs/design/referencias/*.dc.html`: los prototipos aprobados. Úsalos como referencia exacta de estructura, textos, medidas y animaciones. **No son Blade ni HTML que se pueda servir tal cual.** Su sintaxis es esta:
   - `{{ algo }}` es un dato calculado en `renderVals()` dentro del `<script type="text/x-dc">` del final del archivo.
   - `<sc-for list="{{lista}}" as="x">` es un bucle → `@foreach` en Blade o `<template x-for>` en Alpine si depende del estado del cliente.
   - `<sc-if value="{{cond}}">` es un condicional → `@if` o `x-show`/`<template x-if>`.
   - `onClick="{{fn}}"`, `this.state` y `setState` son estado del cliente → Alpine (`x-data`, `@click`, `:class`).
   - `<helmet><style>` contiene el CSS de la página (keyframes, hovers, media queries) → pásalo a `resources/css/portal.css`.
   - `data-props` son controles del prototipo (`rolInicial`, `estado`, `fotoEscuela`, `fotoUsuario`). En producción **no existen**: salen del usuario autenticado, del estado real del formulario o de la configuración.
   - Los estilos en línea son la especificación visual. En la implementación conviértelos en clases con prefijo `portal-`, `landing-`, `auth-` en el CSS, no en estilos en línea.

## Antes de escribir código

Explora y resume en 10 líneas como máximo:
- Rutas actuales de la página pública, del login (¿Breeze?), del inicio del portal y de cada módulo (`app/Modules/*/Routes/web.php`). Anota los nombres de ruta reales de los 11 módulos.
- Cómo se guardan hoy los roles del usuario (tabla, columna, Spatie Permission, enum…) y qué nombres tienen.
- Layouts Blade existentes, `resources/css/portal.css`, `resources/js/app.js` y `vite.config.js`.
- Dónde se guardan y aplican las preferencias `data-theme`, `data-contrast` y `data-font-size`.

Si algo de esto no existe, dilo y propón la opción mínima antes de crearlo. No inventes roles ni rutas: si una ruta de módulo no existe, enlaza a `#` con un comentario `{{-- TODO: ruta del módulo X --}}`.

## Qué construir

### 1. Datos

- `config/portal.php` con el catálogo de los 11 módulos. Por cada uno: `code` (CAL, PMA, BIE, INV, SES, HOR, COT, PRA, TES, MAT, EGR), `name`, `desc`, `area`, `icon` (el trazado `d` de la tabla de iconos de DESIGN.md §4) y `route` (nombre de ruta real o `null`). Agrega también las 4 áreas con su icono y las imágenes opcionales `images.escuela` y `images.usuario_por_defecto`, ambas `null` por ahora.
- La asignación rol → módulos va en `config/portal.php` bajo `roles`, con la tabla de DESIGN.md §7 y el comentario `// Supuesto del prototipo: confirmar con la Dirección de Escuela`. El primer módulo de cada lista es el «módulo principal».
- `app/Services/Portal/PortalAccessService.php` (o dentro del módulo que corresponda según la convención del proyecto) con:
  - `rolesFor(User $user): array`: solo los roles que el usuario tiene **y** que existen en la configuración.
  - `modulesFor(string $role): Collection`.
  - `lockedFor(string $role): Collection`, donde cada módulo incluye `available_for` (los roles que sí lo tienen).
  - `coverageFor(string $role): array`, con habilitados y total por área.
- El rol activo se guarda en la sesión (`portal.active_role`). Cambiar de rol es un `POST` a una ruta `portal.role` que valida que el usuario tenga ese rol. En el cliente, el cambio es inmediato con Alpine (todos los datos de los roles del usuario se mandan con `@js`) y además se persiste con `fetch` al endpoint, para que al recargar se conserve. Si el usuario tiene un solo rol, el selector se muestra como una píldora fija, sin interacción.
- **Autorización:** el acceso a cada módulo debe estar protegido en el servidor (middleware o policy por rol en las rutas del módulo). Que la tarjeta no aparezca no es seguridad. Si hoy no hay protección, agrégala o deja un TODO bien visible y avísame.

### 2. CSS (`resources/css/portal.css`)

- Agrega los tokens de DESIGN.md §2 y §4 en `:root` sin romper los que ya existen. Las variables `--quality-*` y las clases `.quality-*` del módulo Calidad **no se tocan**.
- Agrega los keyframes de DESIGN.md §4 (rise, ringOpen, coreOpen, draw, spin, spinRev, ripple, floaty, morph, fillBar, typing, caret, popIn, tileInA/B, swapA/B, cardIn, shake, spinner).
- Agrega la clase `.is-paused` que pausa las animaciones continuas, y el bloque `@media (prefers-reduced-motion: reduce)` que las anula todas.
- Agrega las clases de componentes de DESIGN.md §5, con los hovers y estados tomados del `<helmet><style>` de cada referencia.
- Agrega los puntos de quiebre de DESIGN.md §6.
- Fuentes: Fira Sans 400–800 y Fira Code 500–600, siguiendo la forma en que el proyecto ya las carga (Bunny Fonts con `display=swap`). Agrega el peso 800 si falta.
- Revisa que el modo oscuro y el alto contraste (`html[data-theme="dark"]`, `html[data-contrast="alto"]`) sigan funcionando en las tres pantallas: define variantes para los tokens nuevos de superficie y texto.

### 3. Componentes Blade (`resources/views/components/portal/`)

Crea como mínimo:
- `brand`, con las variantes landing, portal, acceso y footer.
- `redes-defs`, con el `<pattern>` del entramado una vez por página.
- `redes-layer`, con props de color y máscara.
- `module-icon`, que recibe el `d` y el tamaño.
- `module-card` (landing) y `module-tile` (portal).
- `btn` (variantes `green`, `mint`, `ghost`).
- `orbit`, que calcula las posiciones de los nodos en PHP con seno y coseno, igual que la función `ring()` de la referencia.
- `empty-state`.

Si un fragmento se repite más de dos veces, conviértelo en componente.

### 4. Pantallas

1. **Landing pública:** reemplaza la vista actual de la página pública siguiendo `landing.dc.html` sección por sección: barra institucional, cabecera fija, hero con órbita, El portal con pestañas, banda de módulos con filtro y tarjetas superpuestas, Cómo funciona con la demo, franja final y footer.
   - Alpine para pestañas, filtro de áreas y pasos de la demo.
   - Usa un componente `x-data` registrado en `resources/js/app.js` (por ejemplo `Alpine.data('landing', …)`) que cree el `IntersectionObserver`: agrega `.is-paused` al hero y a la demo cuando salen de pantalla, y hace avanzar la demo cada 4,2 s solo mientras está visible, salvo que haya movimiento reducido o que el usuario haya elegido un paso hace menos de 9 s.
   - Agrega el enlace de salto «Saltar a los módulos».
   - Si `config('portal.images.escuela')` tiene una ruta, muéstrala dentro de la mancha de El portal; si no, la mancha navy con el entramado.
   - Los marcadores `[correo de la Dirección de Escuela]`, `[Teléfono o anexo]`, `[Ubicación de la oficina]` y `[correo de soporte]` van en `config/portal.php` bajo `contact` y se muestran desde ahí.
2. **Inicio de sesión:** cambia la presentación de la vista de login existente según `login.dc.html` **sin cambiar** nombres de campos, validación, `@csrf`, recordarme, recuperación de contraseña ni los mensajes de estado y error de Laravel.
   - El estado de error sale de `$errors`: resumen arriba, bordes rojos, `aria-invalid` y `shake`.
   - El estado de envío se maneja con Alpine al hacer `submit`: desactiva el botón y muestra «Verificando tu cuenta…».
   - El botón del ojo alterna el tipo del campo de contraseña.
3. **Portal autenticado:** reemplaza la vista de inicio del portal según `portal.dc.html`: cabecera, saludo, selector de rol activo, cifras y bento.
   - El bento lleva Perfil, Módulo principal, Tu acceso por área, Tus módulos con buscador, Sin acceso en acordeón y Preferencias de lectura.
   - Los interruptores de Preferencias deben **aplicar de verdad** el tema, el contraste y el tamaño de texto, usando el mismo mecanismo de `localStorage` y de atributos en `<html>` que ya existe. No dupliques esa lógica.
   - El nombre, el correo y la foto salen del usuario autenticado. Las iniciales se calculan del nombre.
   - Cada tarjeta de módulo enlaza a la ruta real del módulo.

### 5. Movimiento y accesibilidad

- Sigue la tabla de movimiento de DESIGN.md §4: entradas escalonadas, órbita, ondas, `swap`/`tileIn` al cambiar de rol, barras de cobertura escalonadas y acordeón con `grid-template-rows`.
- Anima solo `transform`, `opacity`, `filter`, `background` y `grid-template-rows`.
- Semántica y ARIA como en DESIGN.md §6: `tablist`/`tab`/`tabpanel`, `aria-pressed`, `aria-expanded`, `role="switch"`, `aria-hidden` en los iconos y foco visible ámbar.
- Áreas táctiles de 44 px como mínimo. Nada de alturas fijas que recorten el texto al 130 %.

## Restricciones

- No agregues dependencias de npm ni de Composer salvo que sea imprescindible. Si crees que lo es, pregúntame primero. Alpine ya viene con Livewire: no lo cargues aparte.
- No cambies el módulo Calidad ni sus layouts.
- No inventes datos: nada de cifras, avisos, calendario ni testimonios. El portal solo muestra módulos por rol.
- Mantén los textos de las referencias, en español.
- El escudo oficial de la UNT reemplazará a la marca «EII»: deja `x-portal.brand` preparado para recibir una imagen (`config('portal.images.escudo')`) y usa «EII» si no hay.

## Verificación al terminar

1. `npm run build` sin errores. `php artisan test` en verde; agrega tests de `PortalAccessService` (roles, módulos, bloqueados, cobertura) y del endpoint `portal.role`, incluido el rechazo de un rol que el usuario no tiene.
2. `php artisan route:list` muestra las rutas nuevas con su middleware.
3. Revisa las tres pantallas a 1440 px y a 390 px. Si tienes herramientas de navegador, toma capturas y compáralas con las referencias. Revisa también el modo oscuro, el alto contraste, el tamaño de texto `xl` y el movimiento reducido.
4. Entrégame:
   - La lista de archivos creados y modificados.
   - Los TODO que quedaron (rutas de módulos que faltan, roles sin mapear, marcadores de contacto, escudo, fotos).
   - Cualquier diferencia que hayas tenido que hacer respecto a las referencias, y por qué.

Trabaja por etapas y confírmame al terminar cada una: datos y servicio → CSS y componentes → landing → login → portal → verificación.
