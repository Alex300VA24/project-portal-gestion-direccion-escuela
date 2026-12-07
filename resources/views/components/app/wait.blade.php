{{-- Modal translúcido de una operación en curso. Lo controla resources/js/cargas.js. --}}
<div id="portal-wait" class="portal-wait" role="status" aria-live="polite" popover="manual">
    <div class="portal-wait-box">
        <span class="portal-wait-ring">
            <img src="{{ asset('img/logo-informatica.png') }}" alt="" width="84" height="84">
        </span>
        <p>Cargando<span class="portal-dots" aria-hidden="true"><i>.</i><i>.</i><i>.</i></span></p>
    </div>
</div>
