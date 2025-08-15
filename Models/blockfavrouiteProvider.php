<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class blockfavrouiteProvider extends Model
{
    use HasFactory;
    protected $table="block_favourite_provider";
    public function client_data(){
        return $this->belongsTo(Client::class,'client_id','id');
    }

    public function provider_data(){
        return $this->belongsTo(Provider::class,'provider_id','id');
    }

    public function agent_data(){
        return $this->belongsTo(Agent::class,'agent_id','id');
    }
    public function exeblofav_provider()
    {
        return $this->hasOne(blockfavrouiteProvider::class,'provider_id','provider_id')->where(['client_id'=>auth()->guard('member')->id()]);
    }

    public function a_exeblofav_provider()
    {
        return $this->hasOne(blockfavrouiteProvider::class,'agent_id','agent_id')->where(['client_id'=>auth()->guard('member')->id()]);
    }
}
