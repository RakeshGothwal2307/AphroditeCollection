<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Provider;


class Gif extends Model
{
    use HasFactory;
    protected $table='animated_gif';

    protected $fillable=[
        'provider_id',
        'agent_id',
        'gif_image',
        'status',
    ];
    

}
