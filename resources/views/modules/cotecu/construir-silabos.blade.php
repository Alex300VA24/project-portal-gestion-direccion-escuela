@extends('layouts.cotecu')

@section('title', 'Construir sílabo')
@section('page-label', 'Construir sílabo')

@section('content')
    {{-- Constructor en dos paneles: izquierda los campos, derecha la
         previsualización en vivo de la plantilla. El estado vive en
         Alpine (campos) y renderizar() reemplaza los marcadores de
         la plantilla en cada tecla. --}}
    <style>
        .cotecu-constructor { display: grid; grid-template-columns: minmax(260px, 360px) minmax(0, 1fr); gap: 20px; align-items: start; }
        @media (max-width: 960px) { .cotecu-constructor { grid-template-columns: 1fr; } }
        .cotecu-formulario { background: var(--quality-surface); border: 1px solid var(--quality-border); border-radius: 12px; padding: 16px; }
        .cotecu-formulario .campo { margin-bottom: 12px; }
        .cotecu-formulario label { display: block; margin-bottom: 4px; font-size: 13px; font-weight: 700; }
        .cotecu-formulario input { width: 100%; padding: .45rem .6rem; border: 1px solid var(--quality-border); border-radius: 8px; font: inherit; background: var(--quality-surface-alt); }
        .cotecu-preview { width: 100%; height: 78vh; border: 1px solid var(--quality-border); border-radius: 10px; background: #5f6368; }
    </style>

    <div class="quality-page" x-data="constructorSilabo()">
        <x-page-header title="Construir sílabo">
            <p>Llena los campos y mira cómo queda el sílabo antes de guardarlo.</p>
        </x-page-header>

        <div class="cotecu-constructor">
            <section class="cotecu-formulario" aria-label="Campos del sílabo">
                <div class="campo">
                    <label for="campo-titulo">Nombre del curso</label>
                    <input id="campo-titulo" type="text" x-model="campos.titulo" placeholder="Ej. Computación Gráfica Avanzada">
                </div>
                <div class="campo">
                    <label for="campo-departamento">Departamento Académico (I.3)</label>
                    <input id="campo-departamento" type="text" x-model="campos.departamento">
                </div>
                <div class="campo">
                    <label for="campo-sede">Sede (I.5)</label>
                    <input id="campo-sede" type="text" x-model="campos.sede">
                </div>
                <div class="campo">
                    <label for="campo-anio">Año – Semestre Académico (I.6)</label>
                    <input id="campo-anio" type="text" x-model="campos.anioSemestre" placeholder="Ej. 2026-I">
                </div>
                <div class="campo">
                    <label for="campo-ciclo">Ciclo (I.7)</label>
                    <input id="campo-ciclo" type="text" x-model="campos.ciclo">
                </div>
                <div class="campo">
                    <label for="campo-codigo">Código de la experiencia curricular (I.8)</label>
                    <input id="campo-codigo" type="text" x-model="campos.codigo">
                </div>
                <div class="campo">
                    <label for="campo-seccion">Sección(es)/grupo(s) (I.9)</label>
                    <input id="campo-seccion" type="text" x-model="campos.seccion">
                </div>
                <div class="campo">
                    <label for="campo-creditos">Créditos (I.10)</label>
                    <input id="campo-creditos" type="text" x-model="campos.creditos">
                </div>
                <div class="campo">
                    <label for="campo-prerequisito">Pre requisito (I.11)</label>
                    <input id="campo-prerequisito" type="text" x-model="campos.prerequisito">
                </div>
                <div class="campo">
                    <label for="campo-inicio">Inicio – Término (I.12)</label>
                    <input id="campo-inicio" type="text" x-model="campos.inicioTermino">
                </div>
                <div class="campo">
                    <label for="campo-tipo">Tipo (obligatorio/electivo) (I.13)</label>
                    <input id="campo-tipo" type="text" x-model="campos.tipo">
                </div>
            </section>

            <section aria-label="Previsualización del sílabo">
                <iframe class="cotecu-preview" :srcdoc="renderizar(campos)" title="Previsualización del sílabo" loading="lazy"></iframe>
            </section>
        </div>

        <script>
            function constructorSilabo() {
                var plantilla = @json($plantilla);
                // Campo del formulario => número de la fila I.x de la plantilla.
                var mapa = {
                    departamento: 'I.3.', sede: 'I.5.', anioSemestre: 'I.6.', ciclo: 'I.7.',
                    codigo: 'I.8.', seccion: 'I.9.', creditos: 'I.10.', prerequisito: 'I.11.',
                    inicioTermino: 'I.12.', tipo: 'I.13.'
                };

                var campos = {
                    titulo: '', departamento: '', sede: '', anioSemestre: '', ciclo: '',
                    codigo: '', seccion: '', creditos: '', prerequisito: '', inicioTermino: '', tipo: ''
                };

                return {
                    // El mismo objeto que lee renderizar vía argumento.
                    campos: campos,

                    // Alpine pasa el `campos` reactive como argumento:
                    // leerlo ahí registra la dependencia y el :srcdoc
                    // se actualiza en cada tecla (leer el cierre raw
                    // no trackea y la preview no cambia).
                    renderizar: function (campos) {
                        var html = plantilla;

                        if (campos.titulo) {
                            html = html.replace('“----------”', function () { return '“' + campos.titulo + '”'; });
                        }

                        Object.keys(mapa).forEach(function (clave) {
                            var valor = campos[clave];
                            if (!valor) return;
                            var numero = mapa[clave].replace(/\./g, '\\.');
                            var patron = new RegExp('(<span class="n">' + numero + '</span>[\\s\\S]*?<b>:</b>)[\\s\\S]*?(</span></div>)');
                            html = html.replace(patron, function (todo, inicio, fin) {
                                return inicio + ' ' + valor + ' ' + fin;
                            });
                        });

                        return html;
                    }
                };
            }
        </script>
    </div>
@endsection
