<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'pengguna';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'nama',
        'username',
        'password_hash',
        'peran',
        'aktif',
    ];

    protected $hidden = [
        'password_hash',
    ];

    // Beritahu Laravel bahwa kolom password bernama 'password_hash'
    public function getAuthPassword()
    {
        return $this->password_hash;
    }
}