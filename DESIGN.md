# Guía de diseño — Portal de Gestión de Escuela

Identidad visual del Portal de Gestión de Escuela (Escuela de Ingeniería Informática, UNT). Rige para **todas** las pantallas: página pública, acceso, inicio del portal y los 11 módulos. Un módulo nuevo no inventa estilos: usa el shell, los tokens y los componentes de este documento.

Pantallas de referencia en `docs/design/referencias/`: `landing.dc.html`, `login.dc.html`, `portal.dc.html` (inicio del portal) y `modulo.dc.html` (plantilla de módulo, con Calidad como ejemplo).

---

## 0. Principios de identidad

1. **Institucional antes que decorativo.** Títulos y cifras en serif, interfaz en sans del sistema, líneas finas, superficies planas con borde. Pocas sombras y nada de efectos de moda (vidrio, brillos, degradados en texto, manchas animadas).
2. **Una sola firma visual: el friso de Chan Chan.** Es una franja de 12 px de rombos con un cuadrado al centro y solo aparece en lugares fijos (ver §3). No se usa como fondo de páginas completas.
3. **Un solo shell para todo lo autenticado.** El portal y cada módulo comparten la barra lateral navy y la barra superior blanca. Solo cambia el contenido del menú.
4. **El escudo de la UNT es la marca.** Siempre a la izquierda de un nombre en serif. Si no hay imagen, se usa el sello provisional «UNT» (círculo con doble filete).
5. **Cifras y títulos en serif; todo lo que se lee para operar va en sans.**

---

## 1. Tipografía

| Uso | Familia | Aplicación |
|---|---|---|
| Texto general e interfaz | `ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif` | Párrafos, formularios, botones, tablas, navegación, etiquetas y códigos de módulo |
| Títulos y cifras destacadas | `"Iowan Old Style", "Palatino Linotype", Palatino, Georgia, serif` | `h1`/`h2`, nombre de la marca, nombre del módulo en la barra lateral, KPI y cifras de estadísticas, numerales de pasos |

```css
:root{
  --font-sans: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
  --font-serif: "Iowan Old Style", "Palatino Linotype", Palatino, Georgia, serif;
  --portal-title-weight: 800;
}
body{ font: 400 14.5px/1.5 var(--font-sans); -webkit-font-smoothing: antialiased; }
h1, h2, .serif, .kpi{ font-family: var(--font-serif); }
h1{ font-weight: var(--portal-title-weight); }
```

### Escala

| Elemento | Tamaño | Peso | Notas |
|---|---|---|---|
| Texto base | 14,5 px | 400 | interlineado 1,5 |
| `h1` de página (portal y módulos) | 30 px (25 px en móvil) | 800 | serif, interlineado 1,2 |
| `h2` de tarjeta o panel | 19 px | 700 | serif |
| Titular de la landing | `clamp(2.4rem, 4.4vw, 3.6rem)` | 800 | serif, tracking `-.01em` |
| Títulos de sección de la landing | `clamp(1.9rem, 3vw, 2.4rem)` | 700 | serif |
| Título del acceso | 30 px («Bienvenido de nuevo.») | 800 | serif |
| Cifras KPI | 34 px (resumen), 26 px (tarjetas), 30 px (landing) | 700 | serif, en navy o verde |
| Marca | 16 px (barra lateral), 18 px (cabecera pública y acceso) | 700 | serif |
| Nombre de módulo en tarjeta | 15–15,5 px | 700 | sans |
| Etiquetas de campo | 13,5 px | 600 | sans |
| Texto auxiliar | 12–13 px | 400 | sans, `#4a5170` |
| Códigos de módulo (CAL, PMA…) | 10,5–11,5 px | 700 | sans, mayúsculas, tracking `.08–.1em` |
| Grupos de la barra lateral | 11,5 px | 700 | sans, mayúsculas, tracking `.1em`, menta |

Reglas:
- Una palabra clave del titular puede ir en verde `#0d7a50`. Nada de degradados ni cursivas decorativas.
- No hay sobretítulos encima de los títulos. Los rótulos en mayúsculas se usan en grupos como «GESTIÓN ACADÉMICA» dentro de «Mis módulos».
- La apariencia exacta puede variar según las fuentes instaladas en cada equipo; la pila de respaldo mantiene el carácter serif.

---

## 2. Color

```css
:root{
  --ink:#141a33;            /* texto principal */
  --muted:#4a5170;          /* texto secundario */
  --navy:#17224d;           /* barra institucional, barra lateral, encabezados de tabla, tarjeta destacada */
  --navy-deep:#0f1838;      /* footer público */
  --green:#0d7a50;          /* acción principal, iconos de módulo, cifra destacada */
  --green-dark:#09613f;     /* hover de acción, enlaces */
  --mint:#7de5ba;           /* acento sobre navy: friso, indicador activo, rótulos de grupo */
  --mint-hover:#a6f0d2;
  --mint-soft:#e3f3ea;      /* fondo de icono de módulo, estado correcto */
  --paper:#f6f5f0;          /* fondo de todas las páginas */
  --surface:#fff;           /* tarjetas, cabeceras, tablas */
  --surface-alt:#fafaf7;    /* franja de cifras dentro de tarjetas, filas alternas */
  --control:#eef0f3;        /* fondos de controles y contadores */
  --line:#dcdfe6;           /* bordes de tarjetas y separadores */
  --line-soft:#e9ebef;      /* separadores internos, pistas de barras */
  --field:#bbc2ce;          /* borde de campos y botones secundarios */
  --on-navy:#dfe4f5;        /* texto de menú sobre navy */
  --on-navy-muted:#b9c2e0;
  --focus:#f2a900;
  --danger:#a11d12;  --danger-bg:#fde9e7;  --danger-ink:#721c16;
  --warning:#7b3906; --warning-bg:#fcefdf;
  --success:#0a5f3f; --success-bg:#e3f3ea;
}
```

Uso:
- **Fondo:** siempre `--paper`. Las tarjetas son blancas con borde `--line`.
- **Navy:** marca el marco institucional (barra superior pública, barra lateral, encabezados de tabla, CTA y una tarjeta destacada por pantalla). No se usa como fondo de tarjetas de contenido.
- **Verde:** es el único color de acción. Un botón principal por zona.
- **Menta:** solo sobre navy.
- **Estados:** el borrador, lo «preliminar» y lo pendiente van en `--warning-bg`/`--warning`, siempre como píldora.

Se mantienen las variables `--quality-*` y los modos `data-theme="dark"`, `data-contrast="alto"` y `data-font-size`. Al implementar, cada token de §2 necesita su variante oscura y de alto contraste.

---

## 3. Friso de Chan Chan (firma visual)

```html
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <defs>
    <pattern id="friso" width="20" height="12" patternUnits="userSpaceOnUse">
      <path d="M10 1L19 6L10 11L1 6Z" fill="none" stroke="currentColor" stroke-width="1"/>
      <rect x="8.5" y="4.5" width="3" height="3" fill="currentColor"/>
    </pattern>
  </defs>
</svg>

<svg class="friso" aria-hidden="true"><rect width="100%" height="12" fill="url(#friso)"/></svg>
```

```css
.friso{ display:block; width:100%; height:12px; color:rgba(125,229,186,.35); }
```

Siempre sobre navy y siempre de 12 px. Solo en estos lugares:
1. Bajo la barra institucional de la página pública (continúa el navy).
2. Bajo la marca en la barra lateral del portal y de cada módulo.
3. Bajo la marca en el panel navy del acceso.
4. Arriba de la franja CTA de la landing.
5. Como textura dentro del núcleo del sello (opacidad .14).

### Sello

Es el emblema del portal: un círculo con doble filete, el texto «UNIVERSIDAD NACIONAL DE TRUJILLO · ESCUELA DE INGENIERÍA INFORMÁTICA · DIRECCIÓN DE ESCUELA ·» sobre `textPath` (11 px, 600, tracking 2 px, `textLength` 1060) y un anillo punteado verde. Se usa:
- En el hero de la landing, con los 11 módulos alrededor del núcleo navy «Dirección de Escuela».
- Recortado y al 50 % de opacidad en la esquina del panel navy del acceso.

---

## 4. Forma, elevación y movimiento

| Radio | Uso |
|---|---|
| 6 px | Botones pequeños dentro de tarjetas, contadores |
| 8 px | Botones, campos, selects, items de menú, iconos de módulo |
| 12 px | Tarjetas, paneles, tablas, avisos |
| 999 px | Píldoras de estado y botón de cuenta |
| 50 % | Avatar, sello, numerales de pasos |

Elevación:
- **Reposo:** borde de 1 px `--line`, sin sombra.
- **Hover de tarjeta:** borde `--green` más `0 8px 24px rgba(15,24,56,.07)`.
- No hay más sombras. La cabecera fija pública se separa solo con su borde inferior.

Anchos:

| Zona | Medida |
|---|---|
| Página pública | contenido `min(100% - 40px, 1200px)` |
| Barra lateral | 256 px (en móvil se apila arriba a ancho completo) |
| Barra superior | 64 px de alto |
| Contenido del portal y de los módulos | hasta 1200 px, con 32 px de margen superior |
| Formulario del acceso | 420 px |

Movimiento, sobrio:
- Curva de respuesta `cubic-bezier(.2,.8,.2,1)` a 160–180 ms (hover, foco, color).
- Curva de entrada `cubic-bezier(.16,1,.3,1)`:
  - 360–600 ms para la entrada de textos y del formulario (sube 10 px con fundido).
  - 260–380 ms para el acordeón (`grid-template-rows`) y las barras de cobertura.
  - 520 ms para el escalonado de los nodos del sello.
- Al cambiar de rol, las tarjetas reentran escalonadas cada 35 ms (alternar dos nombres de keyframe reinicia la animación).
- Sin animaciones infinitas. Con `prefers-reduced-motion: reduce` se anula todo.

Iconos: SVG en línea, `viewBox="0 0 24 24"`, `stroke-width:1.8`, extremos redondeados. Van en verde dentro de un cuadro `--mint-soft` de 36–38 px con radio 8. Los trazados están en la tabla de §7.

---

## 5. Shell común (portal y módulos)

```
┌──────────────┬──────────────────────────────────────────────┐
│ Escudo+Nombre│ Ruta: Portal › Módulo › Página    [☀] [DD ▾] [⇥]│  barra superior 64 px, blanca, borde inferior
│ ▒▒▒ friso ▒▒▒├──────────────────────────────────────────────┤
│ Inicio       │  h1 serif 30 px                  [acciones] │  cabecera de página + filete inferior
│ Sección…     │  descripción 14,5 px                         │
│ GRUPO        │  ─────────────────────────────────────────── │
│  Item        │  contenido (tarjetas 12 px con borde)        │
│ …            │                                              │
│──────────────│                                              │
│ ← Volver     │                                              │
└──────────────┴──────────────────────────────────────────────┘
   256 px navy
```

**Barra lateral (`.app-sidebar`)** — fondo `--navy`.
- Marca: escudo de 44 px y dos líneas de texto.
  - En el portal: «Portal de Gestión» (serif 16) y «Dirección de Escuela» (12, `--on-navy-muted`).
  - En un módulo: el nombre del módulo (serif 16) y «Portal de Gestión de Escuela».
- Debajo va el friso y luego los grupos de navegación. El rótulo de cada grupo va en mayúsculas 11,5 px menta.
- Cada item mide 42 px de alto, con radio 8, icono de 19 px y texto de 14 px a 600.
- Item activo: fondo `rgba(125,229,186,.12)`, texto blanco, icono menta y un indicador de 3 px a la izquierda. Lleva `aria-current="page"`.
- Hover: `rgba(255,255,255,.06)`.
- Al pie, separados por un filete:
  - En el portal: «Ayuda».
  - En un módulo: «Ayuda», «Volver al portal» y «Cambiar de módulo».
- La barra lateral y el encabezado permanecen fijos. El contenido principal se desplaza por separado. En pantallas angostas, el botón «Menú» abre la barra lateral encima del encabezado.

**Barra superior (`.app-topbar`)** — blanca, 64 px, borde inferior `--line`.
- Izquierda: la ruta («Portal › Calidad › Inicio»), con el último tramo en negrita.
- Derecha:
  - Botones contiguos de Accesibilidad y tema.
  - Botón de cuenta en píldora: avatar navy de 36 px con iniciales, nombre y rol activo.
  - En el menú de cuenta, «Mi perfil» abre un diálogo para editar los datos y «Cerrar sesión» termina la sesión.

**Cabecera de página (`.page-header`)**
- `h1` serif de 30 px y descripción en `--muted`.
- A la derecha, las acciones de la página: periodo, rol activo, botones.
- Termina en un filete `--line` con 20 px de aire.

### Navegación de cada módulo

Cada módulo define su menú en su propia configuración (por ejemplo `app/Modules/Calidad/navigation.php`), con grupos, items, icono y ruta. El shell lo pinta igual para todos. Ejemplo de Calidad:
- Inicio, Mapa de procesos, Indicadores.
- **Acreditación:** Requisitos, Evidencias, Brechas, Mejora continua.
- **Repositorio:** Documentos.

---

## 6. Componentes

**Botones**
- Principal: verde, texto blanco a 600, alto 42–48 px, radio 8. Hover en `--green-dark`.
- Secundario: borde `--field`, texto navy. Hover con borde navy.
- Sobre navy: blanco con texto navy, o menta con texto navy.
- Pequeño dentro de tarjeta: alto 32 px, radio 6, borde `--line`. Se rellena de verde con el hover de la tarjeta.

**Campos**
- Alto 46 px, radio 8, borde `--field`, fondo blanco. Icono a 14 px y etiqueta encima (13,5 px a 600).
- Foco: borde verde con halo `0 0 0 3px rgba(13,122,80,.15)`.
- Error: borde `--danger`, `aria-invalid="true"` y mensaje de 12,5 px debajo.
- Los selects tienen el mismo estilo (alto 40 px en las cabeceras).

**Tarjeta de módulo (`.module-card`)**
- Blanca, borde `--line`, radio 12, padding 16–18 px, mínimo 150 px de alto.
- Arriba: icono en cuadro `--mint-soft` y código a la derecha. Luego el nombre (15 px a 700), la descripción (13 px, `--muted`) y el botón «Ingresar».
- Hover: borde verde y sombra suave.
- Se usa igual en la landing y en el portal.

**Resumen de cifras (`.kpi-strip`)** — lista `dl` en una tarjeta con celdas separadas por filetes verticales. Etiqueta de 12,5 px y cifra serif de 34 px; la cifra principal va en verde.

**Tarjeta de marco o indicador (`.frame-card`, módulo)**
- Cabecera: icono, `h2` serif de 19 px y píldora de estado.
- Luego un resumen de 13,5 px y una franja de cifras `--surface-alt` con celdas serif de 26 px.
- Pie con enlaces de texto verdes.

**Barras**
- Pista de 6–8 px `--line-soft`, relleno verde y radio 2.
- La cobertura por área usa un segmento por módulo (gap 3 px).
- Cada barra lleva `role="img"` con `aria-label` («Investigación: 2 de 2 módulos»).

**Estado vacío**
- Anillo gris de 76 px con la cifra serif «0», leyenda con cuadros de color y una línea que explica qué falta («Aún no hay evidencias registradas en este periodo.»).
- Nunca un punto negro ni un gráfico vacío sin texto.

**Aviso (`role="note"`)** — tarjeta blanca con borde, icono de información navy, texto a 600 y botón secundario «Más información».

**Píldora de estado** — 12 px a 700, radio 999.
- Preliminar o pendiente: `--warning-bg` / `--warning`.
- Correcto: `--success-bg` / `--success`.
- Error: `--danger-bg` / `--danger-ink`.

**Tabla** (matriz de la landing y listados de los módulos)
- Encabezado navy con texto blanco a 600.
- Filas de 13,5 px con filete `--line-soft` y alternancia `#fff` / `--surface-alt`.
- La tabla va dentro de una tarjeta con radio 12, con `overflow-x:auto` y `caption` al pie.

**Acordeón** — botón de ancho completo de 52 px con `aria-expanded`; el cuerpo se abre con `grid-template-rows: 0fr → 1fr`.

**Interruptor** — `role="switch"`, 44 × 26 px, pista `--field` que pasa a verde.

**Selector de rol** — botones de 40 px con radio 8, borde `--field` y contador en una caja `--control`. El activo va en navy con texto blanco. Solo aparece si el usuario tiene más de un rol.

---

## 7. Pantallas

**Página pública** (`landing.dc.html`), en este orden:
1. **Barra institucional y friso:** barra navy de 36 px con «Universidad Nacional de Trujillo · Facultad de Ingeniería · Escuela de Ingeniería Informática», y Ayuda y Accesibilidad a la derecha. Debajo, el friso.
2. **Cabecera fija:** blanca, 76 px. Escudo con el nombre en serif, navegación de texto (activo con subrayado verde de 2 px) y el botón «Iniciar sesión».
3. **Hero:**
   - Izquierda: titular en serif, descripción y los botones principal y secundario. Debajo, una lista `dl` de 3 celdas (11 módulos · 4 áreas · por rol) con cifras serif.
   - Derecha: el sello con los 11 módulos.
4. **Módulos de gestión:**
   - Título con un filete navy de 2 px y un índice de áreas a la derecha.
   - Una fila por área: a la izquierda (260 px) el icono navy, el nombre serif de 21 px y la descripción; a la derecha, la grilla de tarjetas de módulo.
5. **Acceso por rol:** 3 pasos con numerales serif en círculo y la **matriz módulos × roles** (tabla con checks), con la nota «Asignación referencial».
6. **CTA navy con friso.**
7. **Footer** en `--navy-deep`.

**Acceso** (`login.dc.html`):
- Panel navy a la izquierda: escudo y nombre, friso, «Una sola identidad para toda la gestión.», tres checks menta y el sello recortado en la esquina.
- Formulario a la derecha: enlace «Web institucional», `h2` serif de 30 px con filete y campos según §6.
- Estados: error (resumen, bordes y `shake`) y enviando («Verificando tu cuenta…»).

**Portal autenticado**

- **Inicio.** Saludo, correo y selector de rol. Muestra avisos dirigidos a la cuenta y el propósito de cada módulo.
- **Mis módulos.** Accesos directos por rol, búsqueda y grupos por área. Incluye el resumen de acceso y la sección plegable «Sin acceso con este rol».
- **Ayuda.** Guía de navegación, rol activo, accesibilidad y cuenta. Desde cada módulo, «Ayuda» abre una guía con las secciones disponibles.

**Plantilla de módulo** (`modulo.dc.html`, Calidad):
- Shell con el menú del módulo.
- Cabecera «Calidad y Acreditación» con el selector de periodo.
- Aviso.
- Tres tarjetas de marco: Calidad UNT, ICACIT y SINEACE.
- Paneles de barras: Indicadores UNT y Cobertura ICACIT.
- Paneles con estado vacío: Evidencias y Mejora continua.

Los demás módulos repiten esta misma estructura: cabecera de página, avisos, tarjetas de resumen y paneles.

### Catálogo de módulos

| Código | Módulo | Área | Icono (`d`) |
|---|---|---|---|
| CAL | Calidad | Calidad | `M12 3l7 3v5c0 4.5-3 8.2-7 9.5C8 19.2 5 15.5 5 11V6l7-3zM9 12l2 2 4-4` |
| PMA | Pre Matrícula | Gestión académica | `M9 4h6v3H9zM9 5H6a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1h-3M9 12h6M9 16h4` |
| BIE | Bienestar | Estudiantes y egresados | `M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10zM8.5 11h2l1-2 1.5 4 1-2h1.5` |
| INV | Investigación Formativa | Investigación | `M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.7 3h10.6a2 2 0 0 0 1.7-3l-5-9V3M7.5 15h9` |
| SES | Seguimiento al Estudiante | Estudiantes y egresados | `M4 20h16M5 16l4-4 3 3 6-6M14 9h4v4` |
| HOR | Gestión de Horarios | Gestión académica | `M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2zM8 3v4M16 3v4M3 10h18M12 13v3l2 1.5` |
| COT | COTECU | Gestión académica | `M12 3l9 4.5-9 4.5-9-4.5zM3 12l9 4.5 9-4.5M3 16.5l9 4.5 9-4.5` |
| PRA | Gestión de Prácticas | Estudiantes y egresados | `M5 7h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2zM9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18` |
| TES | Tesis y Proyecto de Tesis | Investigación | `M3 5h6a3 3 0 0 1 3 3v12a2 2 0 0 0-2-2H3zM21 5h-6a3 3 0 0 0-3 3v12a2 2 0 0 1 2-2h7z` |
| MAT | Matrícula no Regular | Gestión académica | `M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8zM14 3v5h5M9 13h6M9 17h6` |
| EGR | Seguimiento al Egresado | Estudiantes y egresados | `M2 9l10-5 10 5-10 5-10-5zM6 11v5c3 2 9 2 12 0v-5M22 9v6` |

---

## 8. Accesibilidad y adaptación

- Foco: `outline: 3px solid #f2a900; outline-offset: 2px` en todo lo interactivo.
- Contraste: el texto secundario va en `#4a5170` sobre blanco o papel, y en `#b9c2e0`–`#dfe4f5` sobre navy.
- Áreas táctiles de 40–44 px.
- Semántica:
  - Ruta con `nav aria-label="Ruta"`, item activo con `aria-current="page"`.
  - Cifras en `dl`, tablas con `scope`.
  - `role="switch"`, `aria-expanded` y `aria-pressed` donde corresponde.
  - Iconos decorativos con `aria-hidden`.
- Preferencias `data-theme`, `data-contrast` y `data-font-size` (normal, `grande` 115 %, `xl` 130 %). Nada tiene alturas fijas que recorten el texto ampliado.
- Puntos de quiebre:
  - 900 px: se oculta la navegación pública.
  - 760 px: textos secundarios de la barra superior.
  - 640 px.
  - Menos de 816 px (256 + 560): la barra lateral se apila arriba.
  - Ancho mínimo: 320 px.
- `h1` de 30 px que baja a 25 px por debajo de 640 px.

---

# Guía de frontend por módulo

El proyecto es un monolito modular: cada módulo (`app/Modules/*`) puede elegir cómo construir sus pantallas sin afectar a los demás. Las tres opciones conviven porque todas se montan sobre las mismas rutas y controladores de Laravel y comparten los estilos de este documento.

La página pública, el acceso, el inicio del portal y el shell común se construyen con **Blade + Alpine**. Cada módulo pinta su contenido dentro del shell (`<x-app.shell>`), sea cual sea la opción que elija.

| Opción | Estado en el proyecto | Cuándo conviene |
|---|---|---|
| Blade + Alpine | Instalado y en uso (Calidad, acceso, página pública, portal) | Lectura, listados, formularios simples |
| Livewire 4 | Instalado (`livewire/livewire`), listo para usar | Tablas y formularios dinámicos con lógica en PHP |
| Inertia + React o Vue | No instalado; pasos de instalación abajo | Pantallas con mucho estado en el navegador |

Un módulo elige una sola opción como principal y la aplica a todas sus pantallas para mantener coherencia interna. Los módulos nuevos empiezan por Blade.

## Qué comparten todos los módulos

- Estilos: `resources/css/portal.css` y las variables de la sección 2.
- Shell: `<x-app.shell :module="…">` con barra lateral, barra superior y cabecera de página (sección 5). Ningún módulo crea su propio layout.
- Entrada de JavaScript: `resources/js/app.js`, que arranca Livewire junto con Alpine (una sola copia de Alpine).
- Rutas: `app/Modules/{Modulo}/Routes/web.php`.
- Datos: servicios del módulo (`app/Modules/{Modulo}/Services`). Controladores, componentes Livewire y páginas Inertia llaman a los mismos servicios, así que cambiar de opción no obliga a reescribir la lógica.
- Vistas Blade de módulo: `resources/views/modules/{modulo-kebab-case}/`.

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
- Reutilizar las clases y variables CSS de las secciones 2 a 8 y replicar el shell de la sección 5, para que la página sea indistinguible de las de Blade.
- Como Livewire no se necesita en una página Inertia, esas páginas usan su propia vista raíz y no los layouts Blade.

## Cómo elegir

| Necesidad del módulo | Opción |
|---|---|
| Consultas, listados y fichas con filtros por enlace | Blade |
| Menús, pestañas y diálogos sin servidor | Blade + Alpine |
| Búsqueda o filtros contra el servidor sin cambiar de página, formularios con validación en vivo | Livewire |
| Editores, tableros, arrastrar y soltar, estado complejo en el cliente | Inertia + React o Vue |

Cambiar de opción en un módulo se hace pantalla por pantalla: el servicio y la ruta se mantienen y solo cambia la capa de presentación.
