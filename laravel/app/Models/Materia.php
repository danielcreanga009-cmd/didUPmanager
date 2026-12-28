<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Materia extends Model
{
    protected $table = 'materie';

    protected $casts = [
        'fa_media' => 'boolean',
    ];

    public function compiti()
    {
        return $this->hasMany(Compito::class);
    }
}
