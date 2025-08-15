<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClientLastLogin extends Model
{
    use HasFactory;
    protected $table = "client_last_login";
    
}
