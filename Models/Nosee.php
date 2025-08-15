<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Nosee extends Model
{
    use HasFactory;
    protected $table = "no_see_client";

    public function client_data(){
        return $this->belongsTo(Client::class,'client_id','id');
    }
    public function agent_data(){
        return $this->belongsTo(Agent::class,'agent_id','id');
    }
    public function provider_data(){
        return $this->belongsTo(Provider::class,'provider_id','id');
    }
}
