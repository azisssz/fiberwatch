<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembacaanOnt extends Model
{
    protected $table = 'pembacaan_ont';

    protected $guarded = [];

    protected $casts = [
        'diukur_pada' => 'datetime',
    ];

    public function ont()
    {
        return $this->belongsTo(Ont::class);
    }
}
