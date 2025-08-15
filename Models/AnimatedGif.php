<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Provider;


class AnimatedGif extends Model
{
    use HasFactory;
    protected $table='gifimages';

    protected $fillable=[
        'provider_id',
        'agent_id',
        'city',
        'file1',
        'file1_status',
        'file2',
        'file2_status',
        'file3',
        'file3_status',
        'file4',
        'file4_status',
        'status',
        'auto_renew_on_off',
        'charge',
        'file1_charge',
        'file2_charge',
        'file3_charge',
        'file4_charge',
        'gif_show_status',
        'first_charge',
        'type',
    ];

}
