<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notes extends Model
{
    use HasFactory;
    protected $table='provider_notes';

    public function client_data(){
        return $this->belongsTo(Client::class,'client_id','id');
    }

    public function provider_data(){
        return $this->belongsTo(Provider::class,'provider_id','id');
    }
}
