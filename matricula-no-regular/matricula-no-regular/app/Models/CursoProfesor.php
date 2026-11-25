<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CursoProfesor extends Model
{
    protected $table = 'curso_profesor';

    protected $fillable = ['user_id', 'curso'];
}
