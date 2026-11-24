<?php

namespace App\Modules\SeguimientoEstudiante\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class PublicarPlanGeneralRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'version' => 'required|integer|min:0',
            'request_id' => 'required|uuid',
            'title' => 'required|string|min:10|max:200',
            'approval_reference' => 'required|string|min:3|max:200',
            'approved_by' => 'required|string|min:5|max:200',
            'approved_on' => 'required|date_format:Y-m-d|before_or_equal:'.now('America/Lima')->toDateString(),
            'valid_from' => 'required|date_format:Y-m-d|after_or_equal:approved_on',
            'valid_until' => 'required|date_format:Y-m-d|after_or_equal:valid_from',
            'approval_confirmed' => 'required|accepted',
            'pdf' => 'required|file|mimetypes:application/pdf|max:5120',
        ];
    }
}
