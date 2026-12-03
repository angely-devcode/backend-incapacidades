<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

//Modelo Eloquent que representa la tabla 'seguimientos' en db_seguimiento.
class Seguimiento extends Model
{
    protected $table = 'seguimientos';

    protected $fillable = [
        'incapacidad_id',
        'fecha',
        'comentario',
        'estado',
        'usuario_responsable'
    ];
}
