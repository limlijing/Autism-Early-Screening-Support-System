<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiskCategory extends Model
{
    protected $table = 'risk_categories';
    protected $primaryKey = 'category_id';

    protected $fillable = [
        'risk_label',
        'min_score',
        'max_score',
        'recommendations',
    ];
}