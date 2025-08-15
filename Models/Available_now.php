<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Country;
use App\Models\State;
use App\Models\{City, AnimatedGif};
use Illuminate\Foundation\Auth\User as Authenticatable;


class Available_now extends Authenticatable
{
    use HasFactory;
    protected $table = "available_now";
    protected $guard = "provider";
    protected $appends = ["date"];

   

    
}
