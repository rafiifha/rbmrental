<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Petugas extends Authenticatable
{
    protected $table = 'petugas';

    protected $primaryKey = 'id_petugas';

    public $incrementing = false;

    public $timestamps = false;

    public const ADMIN = 'admin';

    public const PETUGAS = 'petugas';

    protected $fillable = ['id_petugas', 'nama_petugas', 'username', 'password', 'peran'];

    protected $hidden = ['password'];

    protected $attributes = ['peran' => self::PETUGAS];

    public function isAdmin(): bool
    {
        return $this->peran === self::ADMIN;
    }
}
