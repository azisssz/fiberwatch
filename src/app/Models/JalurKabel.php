<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JalurKabel extends Model
{
    protected $table = 'jalur_kabel';

    protected $guarded = [];

    protected $casts = [
        'koordinat' => 'array',
    ];

}
