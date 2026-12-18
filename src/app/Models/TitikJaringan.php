<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TitikJaringan extends Model
{
    protected $table = 'titik_jaringan';

    protected $guarded = [];

    protected $casts = [
        'lat' => 'decimal:7',
        'lng' => 'decimal:7',
    ];

    public function ont()
    {
        return $this->hasMany(Ont::class);
    }
}
