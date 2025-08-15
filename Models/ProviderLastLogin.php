<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProviderLastLogin extends Model
{
    use HasFactory;
    protected $table = "last_login";
    
}
