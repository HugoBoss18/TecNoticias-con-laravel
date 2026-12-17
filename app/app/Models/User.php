<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = [
        'name', 'usuario', 'password', 'debe_cambiar_password',
        'editor', 'redactor', 'fotografo', 'webmaster',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',               // se guarda siempre con bcrypt
            'debe_cambiar_password' => 'boolean',
        ];
    }
}
