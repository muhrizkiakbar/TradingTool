<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Stores historical daily GVZ values imported from user CSV files without duplicate dates.
 */
class GvzHistory extends Model
{
    protected $fillable = [
        'market_date',
        'gvz_value',
        'source',
    ];

    protected $casts = [
        'market_date' => 'date:Y-m-d',
        'gvz_value' => 'float',
    ];
}
