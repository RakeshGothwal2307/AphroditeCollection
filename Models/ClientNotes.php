<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClientNotes extends Model
{
    use HasFactory;
    protected $table='my_notes';

    public function client_data(){
        return $this->belongsTo(Client::class,'client_id','id');
    }

    public function provider_data(){
        return $this->belongsTo(Provider::class,'provider_id','id');
    }
}
