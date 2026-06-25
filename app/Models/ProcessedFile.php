<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcessedFile extends Model
{
    protected $fillable = [
        'filename',
        'type',
        'fingerprint',
        'remote_last_modified',
    ];

    protected $casts = [
        'remote_last_modified' => 'datetime',
    ];
}