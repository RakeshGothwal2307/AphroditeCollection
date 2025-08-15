<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProviderSent extends Model
{

    use HasFactory;
    protected $table="provider_sent";
    protected $fillable=['unique_mail_id','client_id','agent_id','sender','receiver','provider_id','to_provider_id','admin_id','client_mail_id','provider_mail_id','admin_mail_id','message','mail_type','open_date','status','delete_status'];

    public function client_data()
    {
        return $this->belongsTo(Client::class,'client_id','id');
    }
    public function provider_data()
    {
        return $this->belongsTo(Provider::class,'provider_id','id');
    }

    public function tprovider_data()
    {
        return $this->belongsTo(Provider::class,'to_provider_id','id');
    }
    
    public function agent_data()
    {
        return $this->belongsTo(Agent::class,'agent_id','id');
    }

    // public function setClientMsgAttribute($value)
    // {
    //     $this->attributes['client_msg'] = json_encode($value);
    // }
    // public function getClientMsgAttribute($value){
    //     return json_decode($value);
    // }
   

}
