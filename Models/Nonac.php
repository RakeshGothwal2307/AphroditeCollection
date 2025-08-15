<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Nonac extends Model
{
    use HasFactory;
    protected $table = 'non-ac-companion';

    protected $fillable =
    [
        'name',
        'location',
        'mob_no',
        'email',
        'notes',
        'image',
        'client_id',
        'otp',
        'status',
        'mail_date',
    ];
}
