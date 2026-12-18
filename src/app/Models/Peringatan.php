<?php

namespace App\Models;

use App\Models\Ont;
use App\Models\Tiket;
use Illuminate\Database\Eloquent\Model;

class Peringatan extends Model
{
    protected $table = 'peringatan';

    protected $guarded = [];

    protected $casts = [
        'terdeteksi_pada' => 'datetime',
        'diselesaikan_pada' => 'datetime',
    ];

    public function ont()
    {
        return $this->belongsTo(Ont::class);
    }

    public function tiket()
    {
        return $this->hasMany(Tiket::class);
    }
}
