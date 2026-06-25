<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class AuditCategory extends Model
{
    protected $fillable = [
        'audit_result_id','form_id','location_id','submitted_at',
        'category_name','points_possible'
    ];
    protected $casts = ['submitted_at'=>'datetime','score_pct'=>'float'];
}
