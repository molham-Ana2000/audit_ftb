<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class QuestionResult extends Model
{
    protected $fillable = [
        'audit_result_id','form_id','location_id','submitted_at',
        'question_text','answer','points_earned','points_possible'
    ];
    protected $casts = ['submitted_at'=>'datetime'];
}
