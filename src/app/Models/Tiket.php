<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tiket extends Model
{
    protected $table = 'tiket';

    protected $guarded = [];

    protected $casts = [
        'ditugaskan_pada' => 'datetime',
        'dikerjakan_pada' => 'datetime',
        'selesai_pada' => 'datetime',
    ];

    public function ont()
    {
        return $this->belongsTo(Ont::class);
    }

    public function peringatan()
    {
        return $this->belongsTo(Peringatan::class);
    }

    public function teknisi()
    {
        return $this->belongsTo(User::class, 'teknisi_id');
    }
}
