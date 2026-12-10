<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServicePeriod extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    public const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
}
