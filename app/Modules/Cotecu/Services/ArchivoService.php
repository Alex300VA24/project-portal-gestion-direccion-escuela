<?php

namespace App\Modules\Cotecu\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * PDFs de COTECU en el disco privado (sin symlink ni ruta pública):
 * cotecu/silabos/<periodo>/ para los sílabos y cotecu/plan-curricular/
 * para los planes. archivo_url guarda la ruta completa, con el prefijo
 * storage/app/private/; para leer o escribir en el disco se recorta.
 */
final class ArchivoService
{
    private const DISCO = 'local';
    private const RAIZ = 'storage/app/private/';

    /** Tamaño máximo del PDF, en KB. */
    public const MAX_KB = 10240;

    /**
     * Guarda el PDF del sílabo en cotecu/silabos/<periodo>/ con nombre
     * <curso>-<periodo>.pdf y devuelve la ruta para archivo_url.
     */
    public function guardarSilabo(UploadedFile $archivo, string $periodoCodigo, string $cursoCodigo): string
    {
        $nombre = sprintf('%s-%s.pdf', Str::lower($cursoCodigo), Str::lower($periodoCodigo));

        return $this->guardar($archivo, 'cotecu/silabos/'.$periodoCodigo, $nombre);
    }

    /**
     * Guarda el PDF del plan en cotecu/plan-curricular/ con nombre
     * <plan>-<año>.pdf y devuelve la ruta para archivo_url. Si el
     * nombre ya está ocupado (mismo año) se agrega un sufijo en vez
     * de pisar el PDF anterior.
     */
    public function guardarPlan(UploadedFile $archivo, string $codigoPlan, int $anio): string
    {
        return $this->guardar($archivo, 'cotecu/plan-curricular', Str::lower($codigoPlan).'-'.$anio.'.pdf');
    }

    /**
     * Respuesta HTTP del PDF: en el navegador (inline) para verlo o
     * adjunto (descarga) cuando $descarga es true.
     */
    public function respuesta(string $archivoUrl, bool $descarga): StreamedResponse
    {
        $ruta = $this->relativa($archivoUrl);

        abort_if(! Storage::disk(self::DISCO)->exists($ruta), 404, 'El archivo no está disponible.');

        if ($descarga) {
            return Storage::disk(self::DISCO)->download($ruta, basename($ruta), ['Content-Type' => 'application/pdf']);
        }

        return Storage::disk(self::DISCO)->response($ruta, basename($ruta), [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    /** True si la ruta relativa (al disco privado) existe. */
    public function existe(string $rutaRelativa): bool
    {
        return Storage::disk(self::DISCO)->exists($rutaRelativa);
    }

    /** Contenido de texto de una ruta relativa al disco privado. */
    public function leer(string $rutaRelativa): string
    {
        return Storage::disk(self::DISCO)->get($rutaRelativa);
    }

    /** Guarda el archivo en la carpeta y devuelve la ruta completa para archivo_url. */
    private function guardar(UploadedFile $archivo, string $carpeta, string $nombre): string
    {
        $disco = Storage::disk(self::DISCO);
        $base = pathinfo($nombre, PATHINFO_FILENAME);
        $intento = $nombre;

        // Si el nombre ya está ocupado (misma subida repetida) se
        // agrega un sufijo en vez de pisar el PDF anterior.
        for ($i = 2; $disco->exists($carpeta.'/'.$intento); $i++) {
            $intento = $base.'-'.$i.'.pdf';
        }

        $ruta = $disco->putFileAs($carpeta, $archivo, $intento);

        if ($ruta === false) {
            throw new \RuntimeException('No se pudo guardar el PDF en el archivo del módulo.');
        }

        return self::RAIZ.$ruta;
    }

    /** Ruta relativa al disco: recorta el prefijo storage/app/private/ de archivo_url. */
    private function relativa(string $archivoUrl): string
    {
        return str_starts_with($archivoUrl, self::RAIZ)
            ? substr($archivoUrl, strlen(self::RAIZ))
            : $archivoUrl;
    }
}
