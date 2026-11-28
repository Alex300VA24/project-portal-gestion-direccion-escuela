# DESIGN SYSTEM — Portal de Gestión de la Dirección de Escuela

**Universidad Nacional de Trujillo (UNT) · Facultad de Ingeniería · Escuela de Ingeniería Informática**

Versión 1.0 | Alcance: rediseño exclusivamente visual del portal existente.

## 1. Mandato obligatorio para el agente

Este documento es la guía de implementación estética de las pantallas existentes. No es una especificación de nuevas funcionalidades. Las imágenes de referencia de la landing, login, panel y módulo Calidad son propuestas visuales, no requisitos funcionales ni fuentes de datos.

**Prioridad absoluta: conservar el comportamiento actual del sistema.** Ante un conflicto entre fidelidad visual y funcionamiento, preservar el funcionamiento. No corresponde al proyecto PIDE ni a ninguna municipalidad.

### Cambios permitidos
- CSS, SCSS, Tailwind o el mecanismo de estilos ya utilizado; tokens, temas, tipografía, colores, sombras, espaciado y composición responsive.
- Ajustes de marcado y componentes de presentación estrictamente necesarios para aplicar el diseño, conservando contratos, propiedades, eventos, identificadores y semántica.
- Iconografía decorativa, SVG, curvas, fotografías y elementos ornamentales no interactivos.
- Mejoras de legibilidad, foco visible y adaptación de controles ya existentes, sin modificar su comportamiento.

### Cambios prohibidos
- Backend, API, endpoints, servicios, controladores, modelos, consultas, migraciones, esquema de base de datos, datos iniciales y reglas de negocio.
- Autenticación, autorización, roles, permisos, sesiones, recuperación de contraseña, validaciones, cookies, tokens, redirecciones, rutas y destino de los botones.
- Estados, eventos, hooks de negocio, stores, llamadas a API, parámetros, filtros, ordenamiento, paginación, exportaciones y cálculos.
- Crear módulos, menús, botones funcionales, notificaciones, estadísticas, calendarios, usuarios o flujos que no existan actualmente; eliminar u ocultar funciones existentes.
- Cambiar de framework, introducir dependencias innecesarias o reescribir el proyecto. No sustituir interfaces reales por capturas, HTML estático o datos de demostración.
- Exponer información privada en la landing pública o ampliar los accesos de ningún rol.

No modificar archivos funcionales salvo ajustes mínimos de markup en vistas que mezclen lógica y presentación; conservar intacta la lógica. No ejecutar migraciones ni cambios destructivos. Si una mejora requiere una función nueva, omitirla y documentarla.

## 2. Dirección visual

Estética universitaria contemporánea, solemne y editorial. Azul marino profundo, dorado sobrio y marfil cálido; fotografía real de la Escuela de Ingeniería Informática; títulos serif; cuerpo sans serif; ornamentos geométricos de rombos y curvas suaves con borde dorado. El resultado debe sentirse como una sola familia de pantallas, no una plantilla administrativa genérica.

Usar el escudo oficial existente de la UNT sin redibujarlo, recolorearlo, deformarlo ni sustituirlo por un icono de templo. Conservar el nombre institucional ya utilizado. No utilizar logos PIDE, escudos municipales, rojo corporativo ni fotografías de otras entidades.

El diseño de referencia muestra una fachada de Informática. Usar la fotografía original proporcionada o el recurso institucional existente, no una reconstrucción generada de la fachada. Si no existe el recurso, usar temporalmente un fondo azul limpio y reportarlo. No inventar sellos oficiales; reutilizar el ornamento institucional existente o crear un motivo geométrico abstracto sin texto.

## 3. Tokens del sistema

Los siguientes valores son aproximaciones de diseño, no una declaración de colores oficiales. Adaptar a los tokens existentes sin duplicar sistemas de temas.

```css
:root {
  --brand-950: #101B33;
  --brand-900: #142342;
  --brand-800: #1D3157;
  --brand-700: #29466D;
  --gold-700: #865500;
  --gold-600: #A66D0A;
  --gold-500: #C99735;
  --gold-400: #E5B958;
  --gold-200: #F3DEAD;
  --canvas: #F7F3EC;
  --surface: #FFFEFC;
  --surface-muted: #F1EEE8;
  --text: #142342;
  --text-secondary: #46536A;
  --border: #DADDE3;
  --success: #08734D;
  --success-bg: #E3F1E8;
  --warning: #865500;
  --warning-bg: #FAEDD5;
  --danger: #B42318;
  --danger-bg: #FCE8E5;
  --info: #2455A0;
  --info-bg: #E8EFFB;
  --focus: #315B9C;
  --radius-sm: 8px;
  --radius-md: 12px;
  --radius-lg: 18px;
  --shadow-sm: 0 2px 8px rgb(20 35 66 / 5%);
  --shadow-md: 0 8px 24px rgb(20 35 66 / 8%);
  --font-heading: 'Libre Baskerville', Georgia, serif;
  --font-body: 'Source Sans 3', system-ui, sans-serif;
  --sidebar-width: 256px;
  --topbar-height: 64px;
  --content-max: 1440px;
}
```

Usar primero las fuentes equivalentes ya instaladas. No depender de CDN externas si el proyecto no las utiliza. Cuerpo 16px (14px en tablas densas), etiquetas 14px/600, h1 público 48–64px, h1 interno 30–36px, h2 24–30px, h3 18–22px. Interlineado de cuerpo 1.5; títulos 1.15–1.25. Serif para títulos institucionales, sans para navegación, formularios y datos. Escala de espaciado: 4, 8, 12, 16, 24, 32, 48, 64, 80px. Números tabulares en métricas.

## 4. Componentes compartidos

| Componente | Especificación visual |
|---|---|
| Botón principal | Azul marino, texto blanco, 44–52px de alto, radio 10px, icono opcional existente; hover azul más claro |
| Botón dorado | Reservado a CTA destacados sobre fondo azul; texto azul oscuro; no usar dorado claro como texto sobre marfil |
| Botón secundario | Superficie clara, borde gris azulado, texto azul; hover marfil más oscuro |
| Tarjeta | Superficie casi blanca, borde 1px, radio 12–16px, padding 20–24px, sombra suave |
| Input/select | 48–54px, borde gris, radio 9px, fondo claro; foco azul visible; conservar etiquetas y mensajes |
| Iconos | Familia actual, trazos homogéneos 1.5–2px, 18–24px; iconos de módulos verde sobre verde suave |
| Estado | Texto + color semántico; conservar etiquetas reales; no confundir decoración dorada con advertencia |
| Tabla | Cabecera azul o marfil según densidad, filas con separadores suaves, padding 12–16px, scroll horizontal cuando sea preciso |
| Modal | Superficie clara, radio 16px, sombra, encabezado serif, acciones existentes intactas |
| Alerta/empty state | Icono, texto real y acciones existentes; no sustituir ausencia de datos por cifras ficticias |

Usar transiciones de color/sombra de 150–200ms; respetar `prefers-reduced-motion`. No introducir animaciones que afecten el uso. Conservar estados hover, focus, disabled, loading, error, success y selección. Mantener todos los controles accesibles por teclado.

## 5. Landing page pública

Referencia: propuestas de landing azul marino/dorado, combinadas con la estructura pública actual y la fotografía institucional del login aprobado. Se adopta un hero dividido con curva dorada; no se trasladan métricas ni contenidos inventados de los mockups.

### 5.1 Cabecera
- Franja institucional azul oscuro con nombre de la Universidad, Facultad y Escuela; conservar Ayuda y Accesibilidad si existen.
- Patrón fino de rombos dorados, altura 8–12px, puramente decorativo.
- Navbar clara o azul marino (preferencia azul marino para continuidad con el hero), escudo real y nombre del portal a la izquierda; enlaces Inicio, Módulos, Acceso por rol y Contacto existentes; CTA Iniciar sesión a la derecha.
- Mantener anclas, enlaces, destino de login y navegación móvil actuales. No agregar secciones como Indicadores o Servicios si no existen.

### 5.2 Hero
- Dos columnas aproximadamente 52/48; altura orientativa 460–560px en escritorio; ancho fluido.
- Izquierda: degradado azul 950→800, texto marfil; titular existente «Los sistemas de la escuela, en un solo portal.» con énfasis dorado en «un solo portal». Mantener descripción real.
- Derecha: fotografía real de Informática con `object-fit: cover`, recorte que preserve el letrero y fachada; curva asimétrica con contorno dorado.
- CTA existentes Iniciar sesión y Ver los módulos; primero dorado sobre azul, segundo con borde claro. El diagrama circular original de los 11 módulos, si es interactivo o informativo, debe conservarse y reubicarse bajo el hero o sobre un área clara de la misma sección. No eliminarlo por el cambio de fotografía.
- Franja inferior de métricas existentes: 11 módulos, 4 áreas de gestión y acceso por rol; no agregar porcentajes, usuarios ni procesos ficticios. Superficie clara, iconos dorados, separadores finos.

### 5.3 Catálogo de módulos
Título serif «Módulos de gestión», descripción existente y filtros actuales Todas, Gestión académica, Estudiantes, Investigación, Calidad. Mantener agrupación, eventos y botones Ingresar. Tarjetas uniformes con icono, código, título, descripción y acción. Usar grid de 4 columnas en escritorio, 2 en tablet y 1 en móvil. Para grupos pequeños, no estirar de forma desproporcionada; respetar el catálogo actual.

| Área | Código | Módulo |
|---|---|---|
| Gestión académica | PMA | Pre Matrícula |
| Gestión académica | HOR | Gestión de Horarios |
| Gestión académica | COT | COTECU |
| Gestión académica | MAT | Matrícula no Regular |
| Estudiantes | BIE | Bienestar |
| Estudiantes | SES | Seguimiento al Estudiante |
| Estudiantes | PRA | Gestión de Prácticas |
| Estudiantes | EGR | Seguimiento al Egresado |
| Investigación | INV | Investigación Formativa |
| Investigación | TES | Tesis y Proyecto de Tesis |
| Calidad | CAL | Calidad |

Los nombres y códigos anteriores se basan en las capturas; si el catálogo real difiere, prevalece el catálogo del sistema. No cambiar IDs ni rutas. Antes de autenticarse conservar exactamente el comportamiento público actual de Ingresar; después de autenticarse respetar los permisos reales.

### 5.4 Acceso por rol
Mantener las tres etapas Inicia sesión → Consulta tu rol → Abre un módulo. Estilizarlas como pasos numerados con bordes suaves y línea de conexión decorativa. Conservar los perfiles Dirección, Docentes, Estudiantes, Comités y Egresados, el selector, las descripciones y etiquetas de módulos correspondientes. Mantener la matriz de acceso existente con cabecera azul, checks verdes y nota de asignación referencial. No recalcular permisos ni deducirlos de la imagen. En móvil permitir desplazamiento horizontal de la tabla sin ocultar columnas. No mostrar correos reales de usuarios en contenido público nuevo.

### 5.5 CTA final y footer
Banner azul marino con curva y borde dorado, título «Ingresa con tu cuenta institucional», descripción y botón existente. Footer azul 950, rombos dorados, escudo y cuatro grupos de información según la estructura actual (institución, portal, accesibilidad, contacto). Conservar datos existentes; no inventar correo, teléfono, dirección ni enlaces legales. Si hay placeholders, reportarlos sin reemplazarlos por datos ficticios.

## 6. Login — referencia seleccionada por el usuario

Composición de pantalla completa dividida aproximadamente 48/52, sin tarjeta flotante pesada. Panel izquierdo azul marino con fotografía en la mitad inferior y borde curvo dorado que separa el formulario marfil de la imagen.

- Encabezado izquierdo: escudo UNT real, divisor vertical fino, nombre Portal de Gestión de Escuela y subtítulo Escuela de Ingeniería Informática · UNT; patrón de rombos bajo la marca.
- Titular serif en marfil «Una sola identidad para toda la gestión de la Escuela.»; resaltar «la Escuela» en dorado; texto auxiliar actual debajo. Si el texto real difiere, conservar su significado y no eliminar información.
- Fotografía en la parte inferior: fachada de Informática visible, con degradado azul en el borde superior, sin cubrir el texto. Ondas azules y doradas en el pie; crédito institucional existente.
- Panel derecho: ancho de formulario 480–560px, centrado; escudo superior 90–110px con líneas doradas; título «Bienvenido de nuevo.» 36–48px y subtítulo actual, raya dorada corta.
- Campos existentes Correo institucional y Contraseña, iconos de correo/candado, control de mostrar contraseña, enlace de recuperación y checkbox Mantener mi sesión iniciada. Mantener nombres de campos, `autocomplete`, validaciones, handlers y mensajes reales.
- Botón Ingresar al portal azul marino, ancho completo, 52–56px, con icono flecha existente. Mantener loading y disabled actuales.
- Conservar Web institucional, ayuda/contacto y copyright aunque no estén visibles en el mockup elegido. Ornamento de sello discreto en esquina inferior, opacidad 4–8%, solo decorativo y sin interferir con controles.
- En móvil: marca compacta, formulario primero y fondo marfil; simplificar la fotografía y curvas; no ocultar acciones, ayuda ni mensajes.

## 7. Shell autenticado — común al portal y los 11 módulos

Sidebar azul 950→800 de 240–280px, topbar clara de 60–72px, fondo marfil y contenido con padding 24–32px. Menú fijo o sticky únicamente si es compatible con el layout actual. Marca institucional compacta, patrón de rombos bajo el encabezado, iconos claros. Ítem activo: fondo blanco al 10%, barra dorada de 3–4px e icono dorado; mantener nombres, orden, rutas y permisos. Separadores discretos y etiquetas de sección existentes.

En el pie del sidebar se puede usar una onda dorada y una silueta arquitectónica muy tenue, sin superponerse a Ayuda, Volver al portal o Cambiar de módulo. No aplicar una curva grande al borde lateral de pantallas de trabajo: conservar ancho útil y alineación estable.

Topbar: breadcrumbs actuales a la izquierda, controles de accesibilidad y tema, avatar y menú de usuario a la derecha. Solo mostrar campana u otros controles si ya existen. Mantener comportamiento del tema oscuro y navegación por teclado. No agregar opciones administrativas por el hecho de que aparezcan en los mockups.

## 8. Panel principal autenticado

Adoptar el diseño de bienvenida con banner fotográfico azul y dorado mostrado en las propuestas. El panel actual tiene Inicio, Mis módulos, selector de rol, novedades y catálogo descriptivo: esos son los elementos obligatorios.

1. Banner de bienvenida: altura 180–220px, fondo azul y fotografía de la Escuela en el lado derecho, separados por curva dorada. Saludo real y correo real del usuario autenticado, sin sustituirlos por textos de prueba. Título serif grande y texto marfil.
2. Selector de rol activo: superficie clara bajo el banner o alineado a la derecha según ancho; rol seleccionado azul con texto blanco, restantes con borde. Conservar la transición, persistencia y efectos del cambio de rol actuales.
3. Novedades de tus módulos: tarjeta clara con encabezado serif e icono dorado. Mostrar mensajes y estado vacío reales; no crear notificaciones simuladas.
4. Módulos disponibles: estilizar el listado existente en tarjetas compactas o grid de dos columnas; icono verde, nombre, descripción y acción existente. Si el listado actual es solo informativo, no convertirlo en enlace sin autorización. Mis módulos conserva su navegación y acceso por rol.
5. KPI, calendario, solicitudes, reportes, usuarios, acciones rápidas y auditoría vistos en las imágenes son opcionales **solo si ya existen**. No implementarlos ni reservarles tarjetas vacías si no existen.

Para vistas administrativas reales que ya gestionen usuarios, roles o permisos, aplicar tablas, filtros, formularios y estados del sistema de diseño sin incorporar nuevas capacidades ni cambiar el alcance del rol Director. No confundir Director de Escuela con administrador global.

## 9. Módulos internos — ejemplo Calidad y Acreditación

La referencia gráfica de Calidad utiliza el mismo shell, fondo marfil, encabezado serif, tarjetas de tres marcos y acentos verdes/dorados. Generalizar la apariencia a todos los módulos, no copiar las funciones de Calidad a otros.

- Encabezado: breadcrumb Portal › Calidad › Inicio, título «Calidad y Acreditación», descripción y selector Periodo existentes. Añadir una banda fotográfica discreta a la derecha, altura 100–140px, con degradado hacia marfil; asegurar legibilidad y espacio del selector. En pantallas de trabajo densas omitir fotografía.
- Mantener visible la advertencia **«El avance documental no es acreditación.»** y su botón Más información. No reemplazarla por «Avance de acreditación» ni por porcentajes globales ficticios.
- Tres tarjetas independientes: Calidad UNT, ICACIT y SINEACE, con estado real (p. ej., Preliminar), descripción real y sus métricas. Grid 3 columnas desktop, 2 tablet si cabe, 1 móvil. Separadores verticales entre métricas, números grandes serif, iconos pequeños, botones alineados.
- Calidad UNT: conservar Mapa institucional, Indicadores y acción de información; ICACIT: Mapa, Criterios e información; SINEACE: Mapa, Estándares e información. Mantener las etiquetas reales y los destinos existentes.
- No alterar catálogos, criterios, estándares, fórmulas, metas, fuentes ni relaciones entre los tres marcos. Las cifras de los mockups de diseño no son datos válidos. Renderizar exactamente los valores del sistema, incluyendo ceros, datos preliminares y estados sin medición.
- Paneles inferiores existentes (Indicadores UNT, Cobertura ICACIT, Evidencias, Mejora continua): tarjetas claras con gráficos originales, colores accesibles, leyendas y tooltips existentes. No modificar cálculos ni datasets. No crear paneles de brechas, indicadores prioritarios o planes adicionales si no existen.
- Menú actual: Inicio, Mapa de procesos, Indicadores; sección Acreditación con Requisitos, Evidencias, Brechas, Mejora continua; sección Repositorio con Documentos; Ayuda, Volver al portal, Cambiar de módulo. Conservar todos y sus permisos.

### Aplicación a los demás módulos
Usar el mismo patrón de breadcrumb → título y descripción → acciones/filtros existentes → contenido → estados y paginación existentes. Aplicar tokens a listas, tablas, dashboards, formularios, calendarios, detalle y modales que ya tenga cada módulo. No homogeneizar estructuras a costa de perder funciones. Cada módulo conserva su identidad nominal, icono, navegación y lógica.

## 10. Curvas y ornamentos implementables

Crear SVG decorativos reutilizables en vez de usar capturas completas. Ejemplo de borde curvo para el panel izquierdo del login (ajustar a proporciones reales):

```html
<svg viewBox="0 0 100 900" preserveAspectRatio="none" aria-hidden="true" focusable="false">
  <path d="M0 0 H78 C96 210 50 390 20 550 C-25 720 15 840 100 900 H0 Z" fill="#142342"/>
  <path d="M78 0 C96 210 50 390 20 550 C-25 720 15 840 100 900" fill="none" stroke="#C99735" stroke-width="5" vector-effect="non-scaling-stroke"/>
</svg>
```

El SVG anterior es orientativo: integrarlo con máscara/clip-path o capas de fondo para que no deje huecos ni cubra la fotografía. Colocar decoración con `position:absolute`, `pointer-events:none`, `aria-hidden=true`, contenedor `isolation:isolate` y contenido por encima. No aplicar clipping a formularios o menús desplegables. Motivo de rombos repetido en SVG de línea fina, dorado con opacidad moderada. No usar textura fuerte ni gradientes metálicos exagerados en componentes de trabajo.

## 11. Responsive, accesibilidad y modo oscuro

| Ancho | Comportamiento |
|---|---|
| ≥1280px | Hero dividido, sidebar completo, grids 3–4 columnas |
| 1024–1279px | Reducir padding, grids 2–3, banner compacto |
| 768–1023px | Dos columnas cuando quepan, sidebar según navegación responsive existente |
| <768px | Una columna, formulario primero, decoración mínima, tablas con scroll local |

Usar breakpoints existentes si son distintos. No imponer ancho fijo a la página. Probar 360, 390, 768, 1024, 1440 y 1920px; zoom 200%. Contraste objetivo WCAG AA (4.5:1 texto normal, 3:1 texto grande y elementos de interfaz pertinentes). No usar color como único indicador. Foco visible, targets táctiles de 44px cuando sea viable, etiquetas de campos, semántica de títulos y texto alternativo en imágenes informativas. Mantener ayudas accesibles y errores anunciados como ya corresponda al sistema.

Si existe tema oscuro, conservar su control y aplicar tokens equivalentes: canvas #10182B, surface #18243C, texto #F1F3F8, secundario #B9C4D5, borde #394861, dorado #E5B958; ajustar estados y gráficos sin cambiar su significado. No implementar un nuevo sistema de persistencia del tema.

## 12. Plan de implementación para el agente

1. Inventariar stack, vistas, componentes compartidos, estilos, assets, rutas, roles y pruebas existentes. Registrar baseline visual y funcional. Revisar `git status` y no revertir cambios del usuario.
2. Identificar tokens y estilos actuales; extenderlos con la paleta, tipografía y espaciado. Evitar reglas globales que rompan librerías o módulos.
3. Crear/reutilizar recursos de presentación: escudo oficial, fotografía real, curvas SVG y motivo de rombos. Optimizar fotografías localmente (WebP si encaja), definir dimensiones y evitar saltos de layout.
4. Rediseñar landing completa, luego login, luego shell autenticado y panel Inicio/Mis módulos. Verificar cada paso antes de extenderlo.
5. Rediseñar Calidad como referencia interna; extender los componentes comunes a los otros diez módulos y a las vistas existentes. No inventar pantallas ausentes.
6. Ejecutar build/lint/pruebas existentes y revisar diff. Comparar los flujos antes/después. Corregir únicamente regresiones visuales o introducidas por el cambio estético.
7. Entregar resumen de archivos modificados, decisiones, diferencias respecto de las imágenes, assets faltantes y pruebas realmente ejecutadas. No declarar pruebas no realizadas como exitosas.

## 13. Checklist de aceptación

- [ ] Identidad UNT consistente en landing, login, portal y módulos; escudo correcto y fotografía real.
- [ ] Azul marino, marfil y dorado coherentes; verde reservado a estados/iconos apropiados.
- [ ] Landing mantiene 11 módulos, cuatro áreas, filtros, acceso por rol, matriz y contacto originales.
- [ ] Login conserva credenciales, validaciones, recuperación, visibilidad de contraseña, sesión y redirección existentes.
- [ ] El selector de rol y la visibilidad/acceso de módulos producen los mismos resultados que antes.
- [ ] Sidebar, breadcrumbs, perfil, ayuda, accesibilidad, tema y navegación conservan sus funciones.
- [ ] Calidad mantiene la advertencia, periodo, catálogos separados, indicadores, evidencias y datos reales.
- [ ] Las operaciones existentes de cada módulo (CRUD, filtros, carga de archivos, exportación u otras) mantienen sus resultados según corresponda.
- [ ] No hay cifras ficticias, controles sin acción, nuevos permisos ni rutas inventadas.
- [ ] No hay cambios en backend, contratos de API, esquema, reglas de negocio ni datos.
- [ ] No hay desbordamientos de página ni elementos decorativos bloqueando controles; modo oscuro y foco funcionan.
- [ ] Build y pruebas existentes revisados; diff final limitado a presentación y recursos necesarios.

## 14. Instrucción final

Implementa este documento sobre el proyecto actual. Usa las imágenes de referencia como objetivo de estilo, no como maqueta funcional ni como captura de fondo. Prioriza la fidelidad al login seleccionado, el hero azul/dorado de la landing, el banner del panel principal y las tarjetas del módulo Calidad. Mantén todos los componentes y funciones reales aun cuando no aparezcan en las imágenes. Si no puedes reproducir un elemento sin cambiar la lógica, conserva el comportamiento y explica la diferencia. El objetivo es que el sistema **se vea diferente y funcione exactamente igual**.
