<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiRecommendationLog extends Model
{
    protected $fillable = ['status', 'prompt', 'response', 'error_message'];
}
