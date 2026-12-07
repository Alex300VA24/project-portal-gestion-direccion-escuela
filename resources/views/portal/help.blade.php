<x-portal.workspace title="Ayuda">
    <x-page-header title="Ayuda del portal" description="Guía de navegación del Portal de Gestión de Dirección de Escuela." />

    <div class="portal-guide institution-panel">
        <section aria-labelledby="guide-menu">
            <x-app.icon name="home" :size="22" />
            <div>
                <h2 id="guide-menu">Menú del portal</h2>
                <p>En <strong>Inicio</strong> puedes revisar las novedades de tus módulos y saber para qué sirve cada uno.</p>
                <p>En <strong>Mis módulos</strong> puedes buscar por nombre o área y entrar a las herramientas de tu rol activo.</p>
                <p>En pantallas pequeñas, pulsa <strong>Menú</strong> para ver la barra lateral.</p>
            </div>
        </section>
        <section aria-labelledby="guide-role">
            <x-app.icon name="switch" :size="22" />
            <div>
                <h2 id="guide-role">Rol activo y navegación entre módulos</h2>
                <p>Si tienes varios roles, puedes elegir el que necesitas en Inicio o Mis módulos. Al cambiarlo, se actualizan tus novedades y tus accesos.</p>
                <p>Dentro de un módulo, la barra lateral muestra sus secciones. Usa <strong>Ayuda</strong> para ver cómo hacer cada tarea del módulo, <strong>Volver al portal</strong> para regresar a Inicio y <strong>Cambiar de módulo</strong> para abrir otro.</p>
            </div>
        </section>
        <section aria-labelledby="guide-accessibility">
            <x-app.icon name="accessibility" :size="22" />
            <div>
                <h2 id="guide-accessibility">Accesibilidad y tema</h2>
                <p>Abre <strong>Accesibilidad</strong> en la barra superior para ajustar el tamaño de letra o activar el alto contraste. El botón de la luna cambia el tema.</p>
            </div>
        </section>
        <section aria-labelledby="guide-profile">
            <x-app.icon name="profile" :size="22" />
            <div>
                <h2 id="guide-profile">Perfil y sesión</h2>
                <p>Abre el menú de tu cuenta y selecciona <strong>Mi perfil</strong> para editar tus datos. En ese mismo menú puedes <strong>cerrar sesión</strong>.</p>
            </div>
        </section>
    </div>
</x-portal.workspace>
