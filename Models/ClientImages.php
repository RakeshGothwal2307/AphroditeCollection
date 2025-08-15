<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClientImages extends Model
{
    use HasFactory;
    protected $table='client_images';

    public function client(){
        return $this->belongsTo(Client::class);
    }
}
