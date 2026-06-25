<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class OverallScore extends Model
{
    protected $fillable = [
        'audit_result_id','form_id','location_id','submitted_at',
        'score_avg_pct','score_pct'
    ];
    protected $casts = ['submitted_at'=>'datetime'];
}
