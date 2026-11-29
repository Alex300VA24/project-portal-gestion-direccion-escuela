/*
 * Cargas del portal (marcado en components/app/loaders.blade.php y wait.blade.php).
 *
 * - Entrar a un módulo distinto: pantalla completa durante 2,5 segundos. Corre a la vez que la
 *   petición, así que solo se suma espera cuando el servidor responde antes de ese tiempo.
 * - Cualquier otra petición u operación (incluido volver al inicio): el botón que la inicia se
 *   deshabilita al instante; si tarda más de DEMORA aparece el modal y se bloquean todos.
 */
const DEMORA = 400;
const DURACION = 2500;
// Tope de seguridad: nada queda bloqueado si una respuesta nunca llega.
const LIMITE = 20000;
// Una petición `fetch` cuenta como operación del usuario si nace poco después de un gesto suyo;
// así las consultas periódicas en segundo plano no interrumpen la pantalla.
const GESTO = 800;
// Respuestas que se descargan: la página no cambia, así que no hay un final que esperar.
const DESCARGA = /pdf|csv|xlsx|excel|export|descarg|download|plantilla|constancia|material/i;
const BOTONES = 'button, input[type="submit"], input[type="button"], input[type="reset"]';

export function iniciarCargas(Livewire) {
    const wait = document.getElementById('portal-wait');
    if (!wait) return;

    const splash = document.getElementById('portal-splash');
    const areas = splash ? JSON.parse(document.getElementById('portal-areas').textContent) : {};
    const operations = new Set();
    let timer = null;
    let lastGesture = -Infinity;
    let lastButton = null;

    // Solo se marca lo que estaba habilitado, para no habilitar después lo que ya no lo estaba.
    const lock = (elements) => {
        for (const element of elements) {
            if (!element || element.disabled) continue;
            element.disabled = true;
            element.setAttribute('data-portal-locked', '');
        }
    };
    const unlock = (elements) => {
        for (const element of elements) {
            if (!element?.hasAttribute('data-portal-locked')) continue;
            element.removeAttribute('data-portal-locked');
            element.disabled = false;
        }
    };

    // El «popover» queda por encima también de los diálogos abiertos.
    const showWait = () => {
        if (splash && !splash.hidden) return;
        if (!wait.matches(':popover-open')) wait.showPopover();
        lock(document.querySelectorAll(BOTONES));
    };

    const settle = () => {
        if (operations.size) return;
        clearTimeout(timer);
        timer = null;
        if (wait.matches(':popover-open')) wait.hidePopover();
        unlock(document.querySelectorAll('[data-portal-locked]'));
        document.querySelectorAll('form[data-portal-sending]').forEach((form) => form.removeAttribute('data-portal-sending'));
    };

    /** Registra una operación en curso y devuelve la función que la da por terminada. */
    const begin = (triggers = []) => {
        const operation = {};
        let limit = null;
        const done = () => {
            clearTimeout(limit);
            if (operations.delete(operation)) settle();
        };

        operations.add(operation);
        lock(triggers);
        timer ??= setTimeout(showWait, DEMORA);
        limit = setTimeout(done, LIMITE);

        return done;
    };

    const reset = () => {
        operations.clear();
        settle();
    };

    const showSplash = (area) => {
        splash.querySelector('[data-splash-name]').textContent = areas[area].name;
        splash.querySelector('[data-splash-desc]').textContent = areas[area].desc;
        splash.querySelector('.portal-splash-icon path').setAttribute('d', areas[area].icon);
        splash.hidden = false;
        // La página de destino completa el tiempo que falte; si no llegara a cargar, se cierra aquí.
        setTimeout(() => { splash.hidden = true; }, LIMITE);
        try {
            sessionStorage.setItem('portal-area', area);
            sessionStorage.setItem('portal-splash-until', Date.now() + DURACION);
        } catch {}
    };

    /** Cambio de página: carga completa si es otro módulo; si no, operación normal. */
    const navigate = (url, triggers) => {
        const segment = url.pathname.split('/')[1] ?? '';
        if (splash && Object.hasOwn(areas, segment) && segment !== splash.dataset.area) {
            lock(triggers ?? []);
            showSplash(segment);
        } else {
            begin(triggers);
        }
    };

    const isDownload = (url, data = '') => DESCARGA.test(url.pathname + url.search) || DESCARGA.test(data);

    for (const type of ['click', 'change', 'submit', 'keydown']) {
        window.addEventListener(type, (event) => {
            lastGesture = performance.now();
            lastButton = event.submitter ?? event.target.closest?.(BOTONES) ?? null;
        }, true);
    }

    window.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

        const link = event.target.closest?.('a[href]');
        if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;

        const url = new URL(link.href, window.location.href);
        if (!url.protocol.startsWith('http') || url.origin !== window.location.origin || isDownload(url)) return;
        // Anclas dentro de la misma página: no hay petición.
        if (url.hash && url.pathname === window.location.pathname && url.search === window.location.search) return;

        navigate(url);
    });

    // Un segundo envío del mismo formulario se descarta mientras el primero sigue en curso.
    window.addEventListener('submit', (event) => {
        if (!event.target.hasAttribute?.('data-portal-sending')) return;
        event.preventDefault();
        event.stopImmediatePropagation();
    }, true);

    const send = (form, submitter) => {
        const method = (submitter?.getAttribute('formmethod') ?? form.getAttribute('method') ?? 'get').toLowerCase();
        const target = submitter?.getAttribute('formtarget') ?? form.getAttribute('target');
        if (method === 'dialog' || (target && target !== '_self')) return;

        const action = submitter?.getAttribute('formaction') ?? form.getAttribute('action') ?? window.location.href;
        const url = new URL(action, window.location.href);
        if (url.origin !== window.location.origin) return;
        // El botón o un campo pueden pedir un archivo aunque la dirección no lo diga.
        const data = method === 'get' ? new URLSearchParams(new FormData(form, submitter)).toString() : '';
        const download = isDownload(url, data);

        form.setAttribute('data-portal-sending', '');
        // Se bloquea después de que el navegador recoja los datos, o el botón pulsado no viajaría.
        setTimeout(() => {
            const buttons = [...form.elements].filter((element) => element.matches(BOTONES));
            if (!download) {
                navigate(url, buttons);
                return;
            }

            lock(buttons);
            setTimeout(() => {
                unlock(buttons);
                form.removeAttribute('data-portal-sending');
            }, DURACION);
        });
    };

    window.addEventListener('submit', (event) => {
        if (!event.defaultPrevented) send(event.target, event.submitter);
    });

    // `form.submit()` (filtros que envían al cambiar) no dispara el evento «submit».
    const nativeSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function submit() {
        nativeSubmit.call(this);
        send(this);
    };

    // Peticiones propias de las pantallas (guardar, buscar, abrir un detalle).
    const nativeFetch = window.fetch.bind(window);
    window.fetch = (input, options) => {
        const headers = new Headers(options?.headers ?? input?.headers);
        // Livewire se sigue aparte, con más detalle sobre cada petición.
        if (headers.has('X-Livewire') || performance.now() - lastGesture > GESTO) return nativeFetch(input, options);

        // El gesto aún se está propagando: el botón se bloquea cuando termina de atenderse.
        const button = lastButton;
        const done = begin();
        let pending = true;
        queueMicrotask(() => { if (pending) lock([button]); });

        return nativeFetch(input, options).finally(() => {
            pending = false;
            done();
        });
    };

    // Acciones de Livewire. Se omiten las periódicas y las de escritura en vivo para no interrumpir.
    Livewire?.interceptMessage(({ message, onFinish, onError, onFailure, onCancel }) => {
        const actions = [...message.actions];
        if (actions.every((action) => ['poll', 'model.live'].includes(action.metadata?.type))) return;

        const done = begin(actions.map((action) => action.origin?.el?.closest?.('button')));
        [onFinish, onError, onFailure, onCancel].forEach((register) => register?.(() => done()));
    });

    window.addEventListener('keydown', (event) => { if (event.key === 'Escape') reset(); });

    // Volver con el botón «atrás» recupera la página desde memoria, con la carga aún visible.
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;
        reset();
        if (!splash) return;
        splash.hidden = true;
        try {
            sessionStorage.setItem('portal-area', splash.dataset.area);
            sessionStorage.removeItem('portal-splash-until');
        } catch {}
    });
}
