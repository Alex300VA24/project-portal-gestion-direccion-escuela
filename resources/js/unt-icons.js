/* Iconos decorativos para títulos, subtítulos y cifras de todos los módulos. */
const TRAZOS = {
    alerta: 'M12 9v4m0 4h.01M10.3 4 2.6 17a2 2 0 0 0 1.7 3h15.4a2 2 0 0 0 1.7-3L13.7 4a2 2 0 0 0-3.4 0z',
    check: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20ZM8 12l3 3 5-6',
    reloj: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20ZM12 7v5l3 2',
    calendario: 'M8 3v4m8-4v4M3 10h18M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z',
    personas: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8',
    documento: 'M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8zM14 3v5h5M9 13h6M9 17h6',
    libro: 'M3 5h6a3 3 0 0 1 3 3v12a2 2 0 0 0-2-2H3zM21 5h-6a3 3 0 0 0-3 3v12a2 2 0 0 1 2-2h7z',
    edificio: 'M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5',
    carpeta: 'M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z',
    grafico: 'M3 3v18h18M8 17V9m5 8V5m5 12v-6',
};

// Orden importa: gana la primera coincidencia.
const REGLAS = [
    [/alerta|riesgo|urgen|brecha|error|advertencia|observa|corregir|rechaz|pendiente de/, 'alerta'],
    [/aprob|cerrad|atendid|validad|confirmad|cumpl|logro|complet|habilitad|publicad|conform/, 'check'],
    [/trámite|revisi|revisar|pendiente|espera|proceso|cola|verifica/, 'reloj'],
    [/cita|sesi[oó]n|periodo|período|semestre|campaña|cronograma|ventana|fecha|horario|sustenta/, 'calendario'],
    [/estudiante|alumno|egresad|docente|usuario|persona|grupo|empleador|tutor|jurado/, 'personas'],
    [/empresa|ambiente|escuela|aula/, 'edificio'],
    [/solicitud|documento|s[ií]labo|plan|acta|resoluci|informe|reporte|constancia|evidencia|registro|encuesta|respuesta/, 'documento'],
    [/curso|secci|normativa|malla|competencia|l[ií]nea|requisito|criterio/, 'libro'],
    [/proyecto|caso|expediente|pr[aá]ctica|convocatoria|investigaci|tesis/, 'carpeta'],
    [/indicador|estad[ií]stica|distribuci|tendencia|resultado|cobertura|avance|resumen|total|demanda/, 'grafico'],
];

const CIFRAS = '.kpi, .institution-kpi-strip > div, .q-stat, .if-inline-stats > div, .sg-kpi, .tz-stat, .gh-ui-metric, .card-unt.p-4:has(> .text-2xl)';
const SUBTITULOS = 'h2';

const clave = (texto) => REGLAS.find(([patron]) => patron.test(texto.toLowerCase()))?.[1];

function crear(trazo, variante) {
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    svg.setAttribute('class', `unt-icon${variante ? ` unt-icon--${variante}` : ''}`);
    const path = document.createElementNS(ns, 'path');
    path.setAttribute('d', trazo);
    svg.append(path);
    return svg;
}

function decorar(raiz) {
    const titulo = raiz.querySelector('h1');
    // El título toma el icono de la sección activa del menú lateral.
    if (titulo && !titulo.querySelector('svg')) {
        const activo = document.querySelector('.institution-sidebar a[aria-current="page"] svg path')
            // Mis sílabos del profesor: el ítem activo es una subopción
            // sin icono, el del desplegable padre es el de la sección.
            ?? document.querySelector('.institution-sidebar details[open] > summary svg path')
            ?? document.querySelector('.institution-sidebar-nav a svg path');
        titulo.prepend(crear(activo?.getAttribute('d') ?? TRAZOS.carpeta, 'titulo'));
    }

    raiz.querySelectorAll(CIFRAS).forEach((cifra) => {
        if (cifra.querySelector('svg')) return;
        cifra.prepend(crear(TRAZOS[clave(cifra.textContent) ?? 'grafico'], 'cifra'));
    });

    raiz.querySelectorAll(SUBTITULOS).forEach((subtitulo) => {
        // Sin icono si el panel ya trae uno al lado.
        if (subtitulo.querySelector('svg')
            || subtitulo.previousElementSibling?.matches('svg, .q-tile, .institution-card-icon')
            || subtitulo.closest('.portal-guide')) return;
        const nombre = clave(subtitulo.textContent);
        if (nombre) subtitulo.prepend(crear(TRAZOS[nombre]));
    });
}

export function iniciarIconos() {
    const raiz = document.querySelector('.institution-page .institution-content');
    if (!raiz) return;

    let pendiente = false;
    decorar(raiz);
    // Livewire y Alpine vuelven a pintar partes de la página.
    new MutationObserver(() => {
        if (pendiente) return;
        pendiente = true;
        requestAnimationFrame(() => {
            pendiente = false;
            decorar(raiz);
        });
    }).observe(raiz, { childList: true, subtree: true });
}
