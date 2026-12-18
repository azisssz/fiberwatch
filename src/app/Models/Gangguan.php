<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gangguan extends Model
{
    protected $table = 'gangguan';

    protected $guarded = [];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function titikJaringan()
    {
        return $this->belongsTo(TitikJaringan::class);
    }
}
