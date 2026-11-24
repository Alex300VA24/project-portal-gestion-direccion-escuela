<?php

namespace App\Modules\SeguimientoEstudiante\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class RetirarPlanGeneralRequest extends FormRequest
{
    public function rules(): array
    {
        return ['version' => 'required|integer|min:1', 'reason' => 'required|string|min:10|max:1000'];
    }
}
