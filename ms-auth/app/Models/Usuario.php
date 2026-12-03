<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

//Modelo Eloquent que representa la tabla "Usuarios" en db_auth 
class Usuario extends Model
{
    protected $table = 'usuarios';

    //Campos permitidos para asignación masiva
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