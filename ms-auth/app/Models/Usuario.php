<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Usuario extends Model
{
    protected $table = 'usuarios';

    protected $fillable = [
        'nombre',
        'correo',
        'usuario',
        'contrasena',
        'rol',
        'token',
        'sesion_activa',
        'estado'
    ];

    // Oculta la contraseña automáticamente cuando Eloquent convierte el modelo a JSON
    protected $hidden = [
        'contrasena'
    ];
}