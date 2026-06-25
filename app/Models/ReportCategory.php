<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ReportCategory extends Model
{
    protected $fillable = [
        'audit_result_id','form_id','location_id','submitted_at',
        'category_name','score_pct'
    ];
    protected $casts = ['submitted_at'=>'datetime','score_pct'=>'float'];
}
