# Guía de diseño — Portal EII

Portal Institucional para la Gestión de la Dirección de Escuela de Ingeniería Informática (UNT).
Este documento describe el lenguaje visual del portal: tokens, textura, tipografía, movimiento y componentes de la landing pública, el acceso y el portal autenticado. La última parte explica cómo cada módulo puede construir sus pantallas (Blade, Livewire o Inertia).

Las tres pantallas de referencia están en `docs/design/referencias/` (`landing.dc.html`, `login.dc.html`, `portal.dc.html`). Ante cualquier duda de medidas o comportamiento, esos archivos mandan.

---

## 0. Idea del diseño

- **El portal es una puerta hacia 11 sistemas.** La portada lo muestra con una órbita viva de módulos alrededor de la Dirección de Escuela, no con un hero plano y una grilla.
- **Mundo propio:** navy y verde sobre un canvas cálido, formas orgánicas suaves de fondo, y el **entramado de rombos de Chan Chan** (Trujillo) como textura de marca.
- **Estructura de portal moderno:** barra institucional, cabecera con navegación en píldoras, bandas navy con tarjetas que se superponen, panel autenticado tipo bento con tarjetas de 26 px.
- **Cada rol ve lo suyo:** el portal autenticado muestra solo los módulos del rol activo; todo lo demás (avisos, calendario, métricas) queda fuera por decisión del proyecto.

---

## 1. Tipografía

No se carga una fuente web externa. Se utilizan familias tipográficas instaladas en el sistema operativo, con alternativas (*fallbacks*):

| Uso | Familia declarada | Aplicación |
|---|---|---|
| Texto general e interfaz | `ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif` | Párrafos, formularios, botones, tablas, navegación y etiquetas |
| Títulos y cifras destacadas | `"Iowan Old Style", "Palatino Linotype", Palatino, Georgia, serif` | Encabezados `h1`/`h2`, marca, indicadores KPI y cifras de estadísticas |

### Jerarquía y tamaños

- Texto base: `14.5px`, interlineado `1.5`.
- Título principal `h1`: `30px`; en pantallas pequeñas se reduce a `25px`.
- Título `h2`: `19px`.
- Texto auxiliar: normalmente `12px`–`13px`.
- Nombre de marca en barras laterales y cabeceras: `16px`, con familia serif.

Reglas:
- `resources/css/typography.css` es la fuente de verdad ejecutable para familias, escala y roles.
- Los módulos no deben importar Google Fonts, Bunny Fonts ni otra fuente web.
- Títulos cortos usan `text-wrap: balance`; el cuerpo mantiene interlineado `1.5`.
- Códigos, correos y datos siguen la familia sans del sistema; las cifras KPI usan la familia serif.
- **Palabra destacada en color**: cada título puede destacar una frase clave en verde `#0d7a50` y, sobre navy, en menta `#7de5ba`. Nunca se usa texto con degradado.
- **Sin sobretítulos** (*eyebrows*) encima de los títulos: el título se sostiene solo.

---

## 2. Color

### Tokens

```css
:root{
  /* tinta */
  --portal-ink:#141a33;          /* texto principal */
  --portal-muted:#4a5170;        /* texto secundario */
  /* marca */
  --portal-navy:#17224d;         /* bandas, tarjetas oscuras, píldora activa */
  --portal-navy-deep:#0f1838;    /* footer */
  --portal-green:#0d7a50;        /* acción principal, insignias, palabra destacada */
  --portal-green-dark:#09613f;   /* hover de acción, enlaces */
  --portal-mint:#7de5ba;         /* acento sobre navy, botón claro */
  --portal-mint-hover:#a6f0d2;
  --portal-mint-soft:#e3f3ea;    /* fondos de icono, chips correctos */
  /* superficies */
  --portal-canvas:#f4f4ef;       /* fondo general */
  --portal-canvas-hero:#eef1ec;  /* inicio del degradado del hero y del acceso */
  --portal-canvas-app:#f1f2ee;   /* fondo del portal autenticado */
  --portal-surface:#fff;
  --portal-surface-alt:#eef0f3;  /* pistas de pestañas, fondos de control */
  --portal-surface-tile:#f4f5f1; /* tarjetas de módulo dentro de un panel blanco */
  --portal-input:#f7f8f5;        /* fondo de campos del acceso */
  /* manchas de fondo */
  --portal-blob-navy:#e4e8f3;
  --portal-blob-mint:#dff0e6;
  /* líneas */
  --portal-border:#dfe3ea;
  --portal-field-border:#bbc2ce;
  /* texto sobre navy */
  --portal-on-navy:#c9d1ec;
  --portal-on-navy-muted:#b9c2e0;
  --portal-on-green:#d7f5e8;
  /* estados */
  --portal-focus:#f2a900;
  --portal-danger:#a11d12;
  --portal-warning:#8a3f06;
  --portal-success:#0a5f3f;
}
```

### Estados

| Estado | Texto | Fondo |
|---|---|---|
| Correcto | `#0a5f3f` | `#e3f3ea` |
| Advertencia | `#7b3906` / `#8a3f06` | `#fcefdf` |
| Error | `#721c16` (texto de aviso), `#a11d12` (borde y mensaje) | `#fde9e7` |
| Neutro | `#4a5170` | `#eceef3` |

### Estrategia de color por pantalla

- **Landing:** canvas claro con bandas navy (módulos, footer) y una franja verde (llamada final). El color ocupa regiones completas, no salpicaduras.
- **Acceso:** fondo claro con manchas; tarjeta blanca dividida con panel navy.
- **Portal:** fondo claro con dos degradados radiales (menta arriba a la izquierda, navy claro arriba a la derecha); tarjetas blancas, dos tarjetas navy (perfil y acceso por área).

### Módulo Calidad y preferencias

Se mantienen sin cambios las variables `--quality-*` (claro/oscuro) y los modos `data-theme="dark"`, `data-contrast="alto"` y `data-font-size` descritos en la sección 6.

---

## 3. Fondo y textura

### Entramado de Chan Chan

Patrón SVG de rombos con un cuadrado al centro. Se define una sola vez por página y se rellena con `currentColor`, así el color y la opacidad los da quien lo usa.

```html
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <defs>
    <pattern id="redes" width="28" height="28" patternUnits="userSpaceOnUse">
      <path d="M14 1L27 14L14 27L1 14Z" fill="none" stroke="currentColor" stroke-width="1.1"/>
      <rect x="11.5" y="11.5" width="5" height="5" fill="currentColor"/>
    </pattern>
  </defs>
</svg>

<!-- uso -->
<svg aria-hidden="true" class="redes-layer" style="color:rgba(125,229,186,.10)">
  <rect width="100%" height="100%" fill="url(#redes)"/>
</svg>
```

| Dónde | Color | Máscara |
|---|---|---|
| Hero (mitad derecha) | `rgba(23,34,77,.10)` | `radial-gradient(ellipse 70% 70% at 70% 40%, #000, transparent 75%)` |
| Banda navy de módulos | `rgba(125,229,186,.09)` | `linear-gradient(90deg, transparent, #000 55%)` |
| Franja verde final | `rgba(255,255,255,.12)` | `linear-gradient(90deg, transparent 30%, #000)` |
| Footer | `rgba(125,229,186,.06)` | `linear-gradient(90deg, transparent, #000)` |
| Panel navy del acceso, tarjeta de perfil | `rgba(125,229,186,.10–.12)` | ninguna |
| Marca «EII», núcleo de la órbita | `rgba(125,229,186,.16–.22)` | ninguna |
| Fondo del acceso (bordes) | `rgba(23,34,77,.07)` | `radial-gradient(ellipse 60% 60% at 50% 50%, transparent 30%, #000)` |

### Manchas orgánicas

Formas grandes con `border-radius` asimétrico que cambian despacio (animación `morph`, 18 s).

- Hero: navy claro `#e4e8f3` de 760 px arriba a la derecha; menta `#dff0e6` de 560 px abajo a la izquierda (desfase `-9s`).
- Sección «Cómo funciona»: navy claro de 620 px a la derecha.
- Acceso: navy claro 720 px arriba a la derecha y menta 640 px abajo a la izquierda.
- Radio inicial: `58% 42% 52% 48% / 46% 54% 46% 54%`.

### Brillos

Solo degradados radiales grandes y contenidos dentro de una banda: verde `rgba(13,122,80,.55)` dentro de navy, menta `rgba(125,229,186,.45)` dentro de la franja verde. Sin halos alrededor de botones ni tarjetas.

---

## 4. Forma, elevación y movimiento

### Radios

| Radio | Uso |
|---|---|
| 4–6 px | Barras de progreso, códigos e insignias pequeñas |
| 8 px | Botones, campos, controles y navegación activa |
| 10 px | Tarjetas, paneles, tablas y contenedores de módulo |
| 12 px | Encabezados de página y diálogos |
| 999 px | Solo píldoras semánticas, filtros compactos e interruptores |
| 50 % | Insignias de módulo, avatar, botones redondos |

Los módulos y el portal autenticado usan radios cortos, tomando como referencia visual Seguimiento al Egresado. No se usan tarjetas bento con radios de 20–32 px en superficies operativas.

### Elevación (una sola por elemento: sombra o borde, no ambos)

```css
--shadow-soft:  0 18px 44px rgba(15,24,56,.06);  /* tarjetas bento claras */
--shadow-card:  0 18px 44px rgba(15,24,56,.09);  /* tarjetas de módulo */
--shadow-hover: 0 28px 56px rgba(15,24,56,.14);  /* hover de tarjeta de módulo */
--shadow-float: 0 18px 40px rgba(15,24,56,.12);  /* tarjetas flotantes, nodos */
--shadow-navy:  0 24px 50px rgba(23,34,77,.22);  /* tarjetas navy */
--shadow-xl:    0 40px 100px rgba(15,24,56,.16); /* tarjeta del acceso */
--shadow-btn:   0 14px 32px rgba(15,24,56,.16);  /* botón principal */
--shadow-nav:   0 8px 24px rgba(15,24,56,.06);   /* píldora de navegación */
```

Insignia de módulo: anillo doble `0 0 0 7px #fff, 0 0 0 16px rgba(125,229,186,.28)`; en hover pasa a navy con `0 0 0 16px rgba(23,34,77,.12)`.

### Anchos

| Zona | Ancho máximo |
|---|---|
| Landing | `min(100% - 32px, 1240px)`; banda de módulos 1280 px |
| Acceso | tarjeta de 1160 px |
| Portal autenticado | 1360 px |
| Área de contenido de Calidad | 1500 px, página interior de 1180 px (sin cambios) |

### Movimiento

Curvas:
- `--ease-out: cubic-bezier(.16,1,.3,1)` para entradas, cambios de estado y hover de tarjetas.
- `--portal-ease: cubic-bezier(.2,.8,.2,1)` para respuestas pequeñas (color de enlaces y píldoras).

| Duración | Uso |
|---|---|
| 160 ms | Color de botones, píldoras, campos |
| 200–280 ms | Hover de tarjetas, flecha que gira 45°, interruptores |
| 320–460 ms | Pestañas, acordeón, demo, tarjetas al cambiar de rol |
| 560–900 ms | Entrada de página (hero, tarjetas bento, tarjeta del acceso) |
| 1,1–1,4 s | Apertura de la órbita |
| 18–120 s | Movimiento ambiental (manchas, órbitas) |

Animaciones (keyframes) usadas:

| Nombre | Qué hace | Dónde |
|---|---|---|
| `rise` | opacidad 0→1, `translateY(16–18px)`→0, `blur(6–8px)`→0 | Entrada de textos del hero y tarjetas bento (escalonadas cada 60–80 ms) |
| `ringOpen` | `scale(.55) rotate(-40deg)`→normal | Anillos de la órbita (el portal «se abre») |
| `coreOpen` | escala .6→1 del núcleo | Núcleo de la órbita |
| `draw` | `stroke-dashoffset` 1→0 con `pathLength="1"` | Líneas del núcleo a cada módulo |
| `spin` / `spinRev` | rotación infinita 80 s y 120 s en sentidos opuestos; cada nodo contrarrota para quedar derecho | Órbita |
| `ripple` | escala 1→1,75 y opacidad .55→0, 3,2 s, dos anillos desfasados 1,6 s | Núcleo de la órbita |
| `floaty` | `translateY(0→-10px)` alternado, 5 s | Tarjetas flotantes del hero |
| `morph` | cambia el `border-radius` | Manchas de fondo |
| `fillBar` | `scaleX(0→1)` en 4,2 s | Barra de progreso del paso activo |
| `typing` + `caret` | `max-width 0→27ch` con `steps(27)` y cursor parpadeante | Demo: correo que se escribe |
| `popIn` | escala .6→1 | Demo: rol reconocido y módulos que se encienden |
| `tileInA` / `tileInB` | misma entrada con dos nombres | Tarjetas del portal al cambiar de rol (alternar el nombre reinicia la animación) |
| `swapA` / `swapB` | desenfoque y desplazamiento lateral | Cifras y módulo principal al cambiar de rol |
| `cardIn` | sube 28 px, escala .985→1, desenfoque 10 px→0 | Tarjeta del acceso |
| `shake` | vaivén horizontal ±6 px | Formulario del acceso con error |

Reglas:
- El contenido es visible por defecto; si una animación falla, nada queda oculto.
- Las animaciones continuas (órbita, ondas, flotantes, manchas, barra de pasos) se **pausan fuera de pantalla** con `IntersectionObserver` añadiendo `.is-paused` (`animation-play-state: paused`).
- Con `prefers-reduced-motion: reduce` se anulan todas las animaciones y transiciones, y la demo no avanza sola.
- Se animan `transform`, `opacity`, `filter`, `background` y `grid-template-rows`; nunca `width`, `height`, `top` o márgenes.

### Iconos

SVG en línea, `fill:none; stroke:currentColor; stroke-width:1.8`, extremos y uniones redondeados, `viewBox="0 0 24 24"`. Tamaños: 15–20 px en chips y botones, 24 px en tarjetas, 26–30 px en insignias, 40 px en estados vacíos.

| Módulo | Código | Área | Trazado (`d`) |
|---|---|---|---|
| Calidad | CAL | Calidad | `M12 3l7 3v5c0 4.5-3 8.2-7 9.5C8 19.2 5 15.5 5 11V6l7-3zM9 12l2 2 4-4` |
| Pre Matrícula | PMA | Gestión académica | `M9 4h6v3H9zM9 5H6a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1h-3M9 12h6M9 16h4` |
| Bienestar | BIE | Estudiantes | `M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10zM8.5 11h2l1-2 1.5 4 1-2h1.5` |
| Investigación Formativa | INV | Investigación | `M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.7 3h10.6a2 2 0 0 0 1.7-3l-5-9V3M7.5 15h9` |
| Seguimiento al Estudiante | SES | Estudiantes | `M4 20h16M5 16l4-4 3 3 6-6M14 9h4v4` |
| Gestión de Horarios | HOR | Gestión académica | `M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2zM8 3v4M16 3v4M3 10h18M12 13v3l2 1.5` |
| COTECU | COT | Gestión académica | `M12 3l9 4.5-9 4.5-9-4.5zM3 12l9 4.5 9-4.5M3 16.5l9 4.5 9-4.5` |
| Gestión de Prácticas | PRA | Estudiantes | `M5 7h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2zM9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18` |
| Tesis y Proyecto de Tesis | TES | Investigación | `M3 5h6a3 3 0 0 1 3 3v12a2 2 0 0 0-2-2H3zM21 5h-6a3 3 0 0 0-3 3v12a2 2 0 0 1 2-2h7z` |
| Matricular no Regular | MAT | Gestión académica | `M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8zM14 3v5h5M9 13h6M9 17h6` |
| Seguimiento al Egresado | EGR | Estudiantes | `M2 9l10-5 10 5-10 5-10-5zM6 11v5c3 2 9 2 12 0v-5M22 9v6` |

Iconos de interfaz: flecha `M5 12h14M13 6l6 6-6 6`, flecha diagonal `M7 17L17 7M8 7h9v9`, candado `M6 11h12a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1v-8a1 1 0 0 1 1-1zM8 11V8a4 4 0 0 1 8 0v3`, usuario `M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0`, check `M5 12.5l4.5 4.5L19 7.5`, correo `M4 6h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1zM3.5 7l8.5 6 8.5-6`, edificio `M3 21h18M5 21V10M19 21V10M9 21v-6h6v6M2 10l10-6 10 6`, buscar `M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4`, salir `M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l-5-5 5-5M5 12h11`, cuadrícula `M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z`.

---

## 5. Componentes

### Base compartida

**Marca (`.portal-brand`)** — cuadro navy de 46 px (50 px en el portal), radio `14px 14px 4px 14px`, entramado menta al 22 %, texto «EII» en Fira Code 600. Al lado: «Portal EII» (16–20 px, 800) y «Universidad Nacional de Trujillo» (12,5–13 px, secundario). La marca «EII» es provisional: se reemplaza por el escudo oficial.

**Botón principal (`.btn-green`)** — verde, texto blanco 700, radio 14 px, alto 58 px (48 px en la cabecera, en forma de píldora con círculo de icono a la izquierda). Hover: verde oscuro, sube 1 px y gana sombra.

**Botón claro (`.btn-mint`)** — menta `#7de5ba` con texto navy sobre fondos navy; blanco con texto verde oscuro sobre la franja verde. Hover `#a6f0d2`.

**Enlace con círculo (`.play-link`)** — círculo blanco de 54 px con icono verde y halo `0 0 0 8px rgba(13,122,80,.10)`, más dos líneas de texto (acción y descripción). Hover: el círculo pasa a navy.

**Botón redondo (`.round-btn`, `.arrow-btn`)** — 46–52 px, fondo blanco o `#f1f2ee`. La flecha diagonal gira 45° y se rellena de verde en hover.

**Foco** — `outline: 3px solid #f2a900; outline-offset: 3px` en todo lo interactivo. Campos: borde verde con halo `0 0 0 3–4px rgba(13,122,80,.14–.15)`.

### Armazón compartido de módulos

Todos los módulos autenticados usan el mismo sidebar y la misma cabecera. Las variantes locales solo cambian nombre, opciones, permisos y contenido.

- **Sidebar:** 248 px en escritorio, fondo navy `#17224d`, relleno horizontal de 20 px y altura completa.
- **Marca:** escudo oficial sobre cuadro blanco de 60 px y radio de 12 px; nombre del módulo en serif de 16–18 px; subtítulo «Portal Gestión Dirección».
- **Navegación:** enlaces de 54 px, iconos lineales de 21 px y radio de píldora. El enlace activo usa verde `#0f8a5f` con texto e icono blancos.
- **Grupos:** etiquetas en menta `#5ee0b3`, 12 px, mayúsculas y espaciado de `.07em`.
- **Cambio de módulo:** último control del sidebar, 58 px de alto, borde blanco translúcido y forma de píldora.
- **Cabecera:** blanca, 86 px de alto, borde inferior tenue y línea navy de 1 px al inicio. Breadcrumb a la izquierda; cuenta a la derecha con avatar navy de 48 px, nombre, rol y chevrón.
- **Acciones secundarias:** tema, accesibilidad, perfil y cierre de sesión viven dentro del menú de cuenta. No compiten visualmente con breadcrumb y usuario.
- **Móvil:** el sidebar se convierte en cajón superpuesto; la cabecera conserva el menú, el destino actual y el avatar.

### Landing pública (`resources/views/landing/index.blade.php`, visible con sesión iniciada)

Orden de arriba abajo:

1. **Barra institucional** — navy, 42 px de alto, texto 13 px `#c9d1ec`. Izquierda: ubicación «Ciudad Universitaria · Trujillo, Perú» y correo (marcador). Derecha: Ayuda y Accesibilidad.
2. **Cabecera fija** — `position: sticky`, fondo `rgba(244,244,239,.86)` con `backdrop-filter: saturate(1.4) blur(14px)`, alto 84 px. Marca, navegación en píldoras dentro de una cápsula blanca (activa en navy) y botón «Iniciar sesión». La navegación se oculta por debajo de 980 px.
3. **Hero** — degradado `#eef1ec → #f4f4ef`, manchas, entramado y un círculo punteado decorativo. Dos columnas:
   - Izquierda: titular con «un solo portal» en verde, párrafo de 19 px, botón principal «Iniciar sesión», enlace con círculo «Cómo funciona», y la nota con candado «Ingresa con tu correo institucional @unitru.edu.pe».
   - Derecha: **órbita** cuadrada (`min(100%, 560px)`). El anillo interior (radio 28 %) lleva CAL, INV, TES y COT en nodos verdes. El anillo exterior (radio 45 %) lleva los otros 7 en nodos blancos. Cada nodo mide el 11,5 % del lado y tiene su código debajo. En el núcleo navy (30 %) va el entramado, el icono de edificio y «Dirección de Escuela», con dos ondas. Encima flotan dos tarjetas: «Un solo acceso» (blanca, arriba a la izquierda) y «11 módulos en 4 áreas» (navy, abajo a la derecha); se ocultan en móvil.
4. **El portal** (`#portal`) — fondo blanco, dos columnas:
   - Izquierda: mancha navy con entramado y brillo verde. Si hay foto (`config('portal.images.escuela')`), la mancha se rellena con la foto (`object-fit: cover`). Encima, una tarjeta blanca inclinada −2° con la vista previa del portal (saludo, píldoras de rol, 6 mini módulos), un círculo menta, un punto verde y la ficha «Módulos según tu rol».
   - Derecha: título, párrafo y una tarjeta con **pestañas por perfil** (Dirección, Docentes, Estudiantes, Comités, Egresados). Cada panel muestra la descripción, los chips de sus módulos y «Entrar como …». Los paneles se apilan con `grid-area: 1/1` y cambian por fundido con desenfoque.
5. **Banda de módulos** (`#modulos`) — tarjeta navy de 32 px de radio, entramado a la derecha, brillo verde, círculos concéntricos abajo a la izquierda. Lleva el título «Once sistemas, un solo portal», el botón menta y los **filtros por área** en píldoras con contador (activo en menta). Debajo, la grilla de tarjetas sube 170 px sobre la banda (`margin-top: -170px`) con `repeat(auto-fill, minmax(min(100%, 272px), 1fr))` y separación de 56 × 22 px.
   - **Tarjeta de módulo (`.mod-card`)**: blanca, radio 20, centrada. Insignia circular verde de 72 px que sobresale 36 px por arriba, código en Fira Code verde, nombre, descripción y botón «Ingresar». Hover: sube 6 px, la insignia pasa a navy y el botón se rellena.
   - Filtro activo: las tarjetas que no coinciden bajan a opacidad .38 con `saturate(.3)`; no desaparecen, para que la grilla no salte.
   - El duodécimo espacio es una tarjeta verde con entramado: «Tus módulos dependen de tu rol» y el botón «Iniciar sesión».
6. **Cómo funciona** (`#acceso`) — dos columnas:
   - Izquierda: título «Entras una vez. El portal hace el resto.» y 3 pasos como botones. El paso activo es una tarjeta blanca con su barra de progreso de 4,2 s.
   - Derecha: tarjeta de demo con 3 escenas apiladas: inicio de sesión con el correo que se escribe; rol reconocido con avatar y píldoras; «Tus módulos 5/11» con los mosaicos del rol que se encienden. Arriba lleva un indicador de 3 segmentos.
   - La demo avanza cada 4,2 s solo mientras está en pantalla. Si el usuario elige un paso, el avance automático espera 9 s.
7. **Franja final** — tarjeta verde de 32 px con entramado, título «Tu acceso a la escuela empieza aquí», botón blanco «Iniciar sesión» y enlace con borde «¿Problemas para ingresar?».
8. **Footer** (`#contacto`) — navy profundo `#0f1838` con entramado. Cuatro columnas: marca y descripción; Portal; Escuela; Contacto (con marcadores). Abajo, la línea de derechos y los enlaces.

### Acceso (`resources/views/auth/login.blade.php`)

- **Fondo:** degradado `160deg, #eef1ec → #f4f4ef → #eceff6`, dos manchas y entramado en los bordes.
- **Cabecera:** marca y píldora «Volver al inicio».
- **Tarjeta:** blanca de 1160 px, radio 32, sombra XL, animación `cardIn`. Dos mitades con `flex-wrap`:
  - **Panel navy:** entramado, brillo verde y el titular «Un solo acceso para **todos los sistemas** de la escuela.» con su párrafo. Debajo, una órbita de 330 px con los 11 códigos en chips (los 4 interiores en verde) alrededor de un círculo blanco con candado, girando a 90 s. Abajo, tres píldoras con check: «Módulos según tu rol», «Una cuenta para 11 sistemas» y «Sesión entre módulos». La órbita se oculta por debajo de 860 px.
  - **Formulario (máx. 420 px):** campos de 58 px con fondo `#f7f8f5`, borde `#bbc2ce`, radio 14 e icono a 18 px. Botón del ojo de 44 px dentro del campo de contraseña. «¿Olvidaste tu contraseña?» junto a la etiqueta. Casilla «Mantener mi sesión iniciada». Botón principal «Ingresar al portal» y nota de ayuda con el correo de soporte. Los campos entran escalonados (`rise`, 250–530 ms).
- **Estados:**
  - Error: resumen `role="alert"` arriba, bordes rojos, `aria-invalid="true"`, mensaje bajo la contraseña y `shake` del formulario.
  - Enviando: el botón se reemplaza por «Verificando tu cuenta…» con un indicador giratorio.

### Portal autenticado (`resources/views/portal/home.blade.php`)

- **Fondo:** `radial-gradient(900px 520px at 0% 0%, #dff0e6, transparent 70%)`, `radial-gradient(900px 620px at 100% 8%, #e4e8f3, transparent 70%)` sobre `#f1f2ee`.
- **Cabecera:** sin barra de fondo. Marca, navegación en cápsula blanca (Inicio, Mis módulos, Preferencias, Ayuda), botón de cuenta en píldora blanca (avatar de 44 px, nombre y flecha) y botón redondo de salir.
- **Saludo:**
  - Izquierda: «Hola, **Nombre**» y, debajo, «Rol activo» con las píldoras de los roles **que el usuario realmente tiene** (activa en navy, cada una con su contador de módulos).
  - Derecha: tres cifras con icono en cuadro de 44 px: Habilitados (menta), Sin acceso (navy claro) y Áreas con acceso (ámbar suave).
- **Bento:** `display:grid; gap:20px; grid-template-columns: repeat(4, minmax(0,1fr))`.
  ```
  "perfil   principal principal cobertura"
  "acceso   modulos   modulos   modulos"
  "pref     modulos   modulos   modulos"
  ```
  Por debajo de 1180 px: `"perfil principal" "cobertura cobertura" "modulos modulos" "acceso pref"`. Por debajo de 720 px: una sola columna.
  - **Perfil:** navy con entramado y brillo verde, mínimo 340 px de alto. Lleva la foto del usuario si existe; si no, un círculo blanco de 132 px con iniciales y anillos menta. Abajo: nombre, correo en Fira Code y la ficha «Rol activo».
  - **Módulo principal:** blanca, con el icono del módulo a 230 px en `#e3f3ea` de fondo. Arriba: insignia verde de 52 px, «Módulo principal de tu rol de …» y botón de flecha diagonal. Luego el código, el nombre grande y la descripción. Abajo: «Ingresar al módulo» y la línea «También:» con 3 chips de módulos.
  - **Tu acceso por área:** navy, con «5/11» arriba. Lista las 4 áreas, cada una con su icono, contador y una **barra segmentada** (un segmento por módulo, menta si está habilitado). Los segmentos cambian de color escalonados 70 ms.
  - **Tus módulos:** panel blanco al 90 % con título, contador y buscador en píldora. Grilla `repeat(auto-fill, minmax(min(100%, 236px), 1fr))` de tarjetas `#f4f5f1` de radio 20: icono en círculo blanco, flecha diagonal arriba a la derecha, nombre, descripción, área y código. Hover: fondo blanco, sombra y flecha verde girada. Si la búsqueda no encuentra nada, muestra un estado vacío.
  - **Sin acceso con este rol:** acordeón por área. Cada módulo muestra «Disponible para: …» y el cuerpo se abre con `grid-template-rows: 0fr → 1fr`. Si el rol tiene todos los módulos, muestra el aviso verde «Tu rol tiene acceso a los 11 módulos».
  - **Preferencias de lectura:** interruptores (`role="switch"`) de tema oscuro y alto contraste, y el control de tamaño de texto «A / A+ / A++». Se conectan a las preferencias ya existentes (`data-theme`, `data-contrast`, `data-font-size` en `localStorage`).
- **Al cambiar de rol:** las cifras y el módulo principal hacen `swap`, las tarjetas reentran escalonadas 45 ms (`tileInA/B`), las barras cambian de color, y la búsqueda y el acordeón se reinician.
- **Entrada de página:** cabecera, saludo y tarjetas con `rise` escalonado de 60 a 360 ms.

### Estado vacío

Alto mínimo de 240 px, centrado, icono de 40 px, título de 18 px y texto de hasta 420–520 px que explica qué hacer.

---

## 6. Foco, accesibilidad y adaptación

- Contraste: el texto secundario sobre claro usa `#4a5170`; sobre navy, `#c9d1ec`. El texto de 11 px solo va en Fira Code 600 con colores que pasan 4,5:1.
- Áreas táctiles de 44 px como mínimo (píldoras, botones de icono, pestañas, filtros).
- Semántica: pestañas con `role="tablist"`, `aria-selected` y `aria-controls`; filtros y roles con `aria-pressed`; acordeón con `aria-expanded`; interruptores con `role="switch"` y `aria-checked`. Los iconos decorativos llevan `aria-hidden="true"`. La órbita es un `figure` con `aria-label`.
- Enlace de salto «Saltar a los módulos», visible al recibir foco.

### Preferencias del usuario (sin cambios)

Guardadas en `localStorage` y aplicadas sobre `<html>`:

| Preferencia | Atributo | Valores |
|---|---|---|
| Tema | `data-theme` | claro (por defecto), `dark` |
| Contraste | `data-contrast` | normal, `alto` |
| Tamaño de texto | `data-font-size` | normal, `grande` (115 %), `xl` (130 %) |

Los componentes crecen en alto con su contenido; nada tiene alturas fijas que recorten el texto ampliado.

### Puntos de quiebre

1180 px (el bento pasa a 2 columnas), 980 px (se oculta la navegación de la landing), 900 px (barra lateral fija de Calidad), 860 px (se oculta la órbita del acceso), 760 px (se ocultan las tarjetas flotantes y los textos secundarios de cabecera), 720 px (el bento pasa a 1 columna), 560 px y 480 px. Ancho mínimo: 320 px.

### Reglas ya aplicadas

- Contenido de cuadrículas con `minmax(0, …)`.
- Selección de texto en navy con texto blanco.
- `overflow-x: clip` en la raíz de páginas con manchas, para que la cabecera fija siga funcionando.
- `[x-cloak]` oculto hasta que Alpine inicia.

---

## 7. Datos del portal

Catálogo único en `config/portal.php`: código, nombre, descripción, área, trazado del icono y ruta de cada módulo. Las áreas son Gestión académica (PMA, HOR, COT, MAT), Estudiantes (BIE, SES, PRA, EGR), Investigación (INV, TES) y Calidad (CAL).

Asignación de roles, tomada del prototipo y adaptada a los roles reales del sistema (**supuesta, por confirmar con la Dirección de Escuela**). Vive en `config/portal.php`, y `App\Services\Portal\PortalAccessService` la consulta:

| Rol | Módulos (el primero es el principal) |
|---|---|
| `director_escuela` (Director de Escuela) | todos (principal: CAL) |
| `profesor` (Docente) | SES, INV, TES, HOR, CAL |
| `alumno` (Estudiante) | MAT, PMA, TES, PRA, BIE |
| `secretaria` (Secretaría) | PMA, MAT, HOR, COT (supuesto, por confirmar) |

Marcadores que faltan: correo y teléfono de la Dirección de Escuela, ubicación de la oficina, correo de soporte, escudo oficial y fotos de la escuela.

---

# Guía de frontend por módulo

El proyecto es un monolito modular: cada módulo (`app/Modules/*`) puede elegir cómo construir sus pantallas sin afectar a los demás. Las tres opciones conviven porque todas se montan sobre las mismas rutas y controladores de Laravel y comparten los estilos de este documento.

La landing, el acceso y el portal autenticado se construyen con **Blade + Alpine**.

| Opción | Estado en el proyecto | Cuándo conviene |
|---|---|---|
| Blade + Alpine | Instalado y en uso (Calidad, acceso, página pública, portal) | Lectura, listados, formularios simples |
| Livewire 4 | Instalado (`livewire/livewire`), listo para usar | Tablas y formularios dinámicos con lógica en PHP |
| Inertia + React o Vue | No instalado; pasos de instalación abajo | Pantallas con mucho estado en el navegador |

Un módulo elige una sola opción como principal y la aplica a todas sus pantallas para mantener coherencia interna. Los módulos nuevos empiezan por Blade.

## Qué comparten todos los módulos

- Estilos: `resources/css/portal.css` y las variables de la sección 2.
- Entrada de JavaScript: `resources/js/app.js`, que arranca Livewire junto con Alpine (una sola copia de Alpine).
- Rutas: `app/Modules/{Modulo}/Routes/web.php`.
- Datos: servicios del módulo (`app/Modules/{Modulo}/Services`). Controladores, componentes Livewire y páginas Inertia llaman a los mismos servicios, así que cambiar de opción no obliga a reescribir la lógica.
- Vistas Blade de módulo: `resources/views/modules/{modulo-kebab-case}/`.

### Contrato visual obligatorio

- **Entrada pública:** usar `<x-portal.module-gateway>` con nombre, descripción, ruta, esquema y acción. No crear portadas aisladas con estilos embebidos.
- **Pantalla autenticada:** usar el shell lateral institucional (`quality-*` o su variante modular existente) o `<x-app-layout>`. Ambos comparten Fira Sans/Fira Code, canvas, tokens, cabecera, cuenta, foco y adaptación móvil.
- **Jerarquía de página:** título, descripción útil y acciones; después filtros, estados y contenido. Los códigos y metadatos usan Fira Code, pero no funcionan como sobretítulos decorativos.
- **Componentes:** botones, campos, tablas, tarjetas, avisos y estados vacíos consumen los tokens de `resources/css/portal.css`. Un módulo puede añadir clases propias solo para una necesidad que no cubra el sistema compartido.
- **Comportamiento:** una migración visual no cambia rutas, permisos, nombres de campos, métodos, servicios ni flujos. Las vistas PDF, correos y documentos conservan su composición específica.
- **Accesibilidad:** foco visible, controles de al menos 44 px, iconos SVG, texto además de color y `prefers-reduced-motion` son obligatorios en cada variante.

## 1. Blade + Alpine

Es la opción por defecto. El controlador pide los datos al servicio y devuelve una vista.

```php
public function documents(Request $request, CalidadReadService $service): View
{
    return view('modules.calidad.documents', $service->documents(
        $request->string('tipo')->toString() ?: 'silabo',
    ));
}
```

```blade
@extends('layouts.calidad')

@section('title', 'Documentos')

@section('content')
    <div class="quality-page" x-data="{ query: '' }">
        <input x-model.debounce.200ms="query" type="search">
        <ul class="quality-document-list">
            @forelse ($documents as $item)
                <li x-show="{{ Illuminate\Support\Js::from($item['title']) }}.toLowerCase().includes(query.toLowerCase())">
                    {{ $item['title'] }}
                </li>
            @empty
                <li class="quality-empty">…</li>
            @endforelse
        </ul>
    </div>
@endsection
```

Reglas:
- `{{ }}` escapa; `{!! !!}` solo para HTML de confianza.
- El controlador prepara datos; la vista no consulta la base.
- Alpine para estado pequeño (menús, filtros sobre lo ya cargado, diálogos). Si un comportamiento crece, moverlo a una función registrada en `resources/js/app.js`.
- Un fragmento repetido más de dos veces pasa a un componente Blade en `resources/views/components/`.

## 2. Livewire

Ya está instalado. `resources/js/app.js` importa Livewire (que incluye Alpine) y lo inicia; `config/livewire.php` tiene `inject_assets => false` y los layouts incluyen `@livewireStyles` y `@livewireScriptConfig`. No hay que añadir `@livewireScripts`, y no se debe cargar Alpine por separado.

### Crear un componente de un módulo

```bash
php artisan make:livewire Calidad/ListaDocumentos
```

Genera `app/Livewire/Calidad/ListaDocumentos.php` y su vista en `resources/views/livewire/calidad/`. Para mantener el aislamiento por módulo se pueden ubicar bajo `resources/views/modules/{modulo}/livewire/` ajustando el nombre de la vista en `render()`.

```php
namespace App\Livewire\Calidad;

use App\Modules\Calidad\Services\CalidadReadService;
use Livewire\Attributes\Url;
use Livewire\Component;

class ListaDocumentos extends Component
{
    #[Url] public string $tipo = 'silabo';
    public string $busqueda = '';

    public function render(CalidadReadService $service)
    {
        $documentos = $service->documents($this->tipo)['documents']
            ->filter(fn ($d) => str_contains(mb_strtolower($d['title']), mb_strtolower($this->busqueda)));

        return view('livewire.calidad.lista-documentos', ['documents' => $documentos]);
    }
}
```

```blade
<div class="quality-repository">
    <input type="search" wire:model.live.debounce.300ms="busqueda">
    <ul class="quality-document-list" wire:loading.class="is-loading">
        @forelse ($documents as $item)
            <li wire:key="doc-{{ $item['id'] }}">{{ $item['title'] }}</li>
        @empty
            <li class="quality-empty">…</li>
        @endforelse
    </ul>
</div>
```

Usar dentro de una vista Blade existente con `<livewire:calidad.lista-documentos />`, o como página completa en las rutas del módulo:

```php
Route::get('/documentos', \App\Livewire\Calidad\ListaDocumentos::class)->name('calidad.documents');
```

Para página completa, el layout se define con `#[Layout('layouts.calidad')]` en la clase o con `component_layout` en `config/livewire.php`.

Reglas:
- Las propiedades públicas viajan al navegador: no guardar datos sensibles en ellas.
- Validar y autorizar dentro de cada acción, igual que en un controlador.
- `wire:key` en cada elemento de un bucle; `#[Url]` para filtros compartibles.
- La lógica de negocio sigue en los servicios del módulo.
- Se reutilizan las clases de la sección 5; no se crean estilos paralelos.

## 3. Inertia con React o Vue

No está instalado. Si un módulo lo necesita, se instala una vez y queda disponible para todos.

```bash
composer require inertiajs/inertia-laravel
php artisan inertia:middleware
```

React:

```bash
npm install @inertiajs/react react react-dom @vitejs/plugin-react
```

Vue:

```bash
npm install @inertiajs/vue3 vue @vitejs/plugin-vue
```

Pasos comunes:
1. Registrar el middleware generado en el grupo `web`.
2. Crear la vista raíz `resources/views/app.blade.php` con `@vite`, `@inertiaHead` e `@inertia`.
3. Añadir un segundo punto de entrada en `vite.config.js` (por ejemplo `resources/js/inertia.jsx` o `inertia.js`) y el plugin de React o Vue. El `app.js` actual sigue sirviendo a Blade y Livewire.
4. Las páginas viven en `resources/js/Pages/{Modulo}/`.

Controlador:

```php
return Inertia::render('Calidad/Documentos', [
    'documents' => $service->documents($tipo)['documents'],
]);
```

Reglas:
- Pasar solo los campos que la página usa, no modelos completos.
- Navegar con `Link` o `router.visit()`, no con `<a>` simples.
- Formularios con `useForm`.
- Compartir usuario, mensajes y permisos desde `HandleInertiaRequests::share()`.
- Reutilizar las clases y variables CSS de las secciones 2 a 6 para que la página sea indistinguible de las de Blade.
- Como Livewire no se necesita en una página Inertia, esas páginas usan su propia vista raíz y no los layouts Blade.

## Cómo elegir

| Necesidad del módulo | Opción |
|---|---|
| Consultas, listados y fichas con filtros por enlace | Blade |
| Menús, pestañas y diálogos sin servidor | Blade + Alpine |
| Búsqueda o filtros contra el servidor sin cambiar de página, formularios con validación en vivo | Livewire |
| Editores, tableros, arrastrar y soltar, estado complejo en el cliente | Inertia + React o Vue |

Cambiar de opción en un módulo se hace pantalla por pantalla: el servicio y la ruta se mantienen y solo cambia la capa de presentación.
