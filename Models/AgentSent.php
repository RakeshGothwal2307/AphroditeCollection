<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AgentSent extends Model
{

    use HasFactory;
    protected $table="agent_sent";
    protected $fillable=['unique_mail_id','client_id','agent_id','f_agent_id','sender','receiver','to_provider','provider_id','admin_id','client_mail_id','provider_mail_id','admin_mail_id','message','mail_type','open_date','status','delete_status'];

    public function client_data()
    {
        return $this->belongsTo(Client::class,'client_id','id');
    }
    public function provider_data()
    {
        return $this->belongsTo(Provider::class,'provider_id','id');
    }
    
    public function agent_data()
    {
        return $this->belongsTo(Agent::class,'agent_id','id');
    }

    public function fagent_data()
    {
        return $this->belongsTo(Agent::class,'f_agent_id','id');
    }

    public function fprovider_data()
    {
        return $this->belongsTo(Provider::class,'f_provider_id','id');
    }

    public function to_provider_data()
    {
        return $this->belongsTo(Provider::class,'to_provider','id');
    }

    public function fclient_data()
    {
        return $this->belongsTo(Client::class,'f_client_id','id');
    }

    // public function setClientMsgAttribute($value)
    // {
    //     $this->attributes['client_msg'] = json_encode($value);
    // }
    // public function getClientMsgAttribute($value){
    //     return json_decode($value);
    // }
   

}
