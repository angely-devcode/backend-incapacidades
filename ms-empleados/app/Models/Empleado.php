<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

//Modelo Eloquent que representa la tabla 'empleados' en db_empleados
class Empleado extends Model
{
    protected $table = 'empleados';

    protected $fillable = [
        'nombres',
        'apellidos',
        'documento',
        'correo',
        'telefono',
        'cargo',
        'area',
        'fecha_ingreso',
        'estado'
    ];
}
