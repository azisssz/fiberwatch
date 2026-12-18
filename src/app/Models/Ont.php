<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ont extends Model
{
    protected $table = 'ont';

    protected $guarded = [];

    public function titikJaringan()
    {
        return $this->belongsTo(TitikJaringan::class);
    }

    public function pembacaan()
    {
        return $this->hasMany(PembacaanOnt::class);
    }

    public function peringatan()
    {
        return $this->hasMany(Peringatan::class);
    }

    public function tiket()
    {
        return $this->hasMany(Tiket::class);
    }

    public function status(): string
    {
        if ($this->status_khusus) {
            return $this->status_khusus;
        }
        if ($this->rx === null) {
            return 'los';
        }
        if ($this->rx >= -24) {
            return 'normal';
        }
        if ($this->rx >= -27) {
            return 'warning';
        }
        return 'kritis';
    }
}
