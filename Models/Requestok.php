<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Requestok extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = "request_ok_client";
    protected $dates = ['deleted_at'];

    protected $fillable = [
        'mail_id',
        'client_id',
        'provider_id',
        'met_provider_radio',
        'session_provider_radio',
        'phone',
        'name_handle',
        'met_date',
        'met_location',
        'physical_des',
        'spark_memory',
        'message',
        'pro_okay_date',
        'pro_created_okay_date',
        'status',
        'need_more_info'
    ];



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
