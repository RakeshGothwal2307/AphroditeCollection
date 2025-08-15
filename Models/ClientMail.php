<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClientMail extends Model
{

    use HasFactory,SoftDeletes;
    protected $table="client_mails";
    protected $dates=['deleted_at'];
    protected $fillable=['unique_mail_id','client_id','f_agent_id','f_client_id ','f_provider_id','provider_id','agent_id','to_provider','mail_type','client_msg','status','status_type','open_date','reply_id','subject','mail_open_date','deletes','folder_status','trash_date'];

    public function client_data()
    {
        return $this->belongsTo(Client::class,'client_id','id');
    }

    public function fclient_data()
    {
        return $this->belongsTo(Client::class,'f_client_id','id');
    }
    public function provider_data()
    {
        return $this->belongsTo(Provider::class,'provider_id','id');
    }
    public function fprovider_data()
    {
        return $this->belongsTo(Provider::class,'f_provider_id','id');
    }

    public function agent_data()
    {
        return $this->belongsTo(Agent::class,'agent_id','id');
    }
    public function fagent_data()
    {
        return $this->belongsTo(Agent::class,'f_agent_id','id');
    }

    public function provider_datas()
    {
        return $this->belongsTo(Provider::class,'to_provider','id');
    }
    public function req_okay()
    {
        return $this->hasOne(Requestok::class,'mail_id','id');
    }

    public function setClientMsgAttribute($value)
    {
        $this->attributes['client_msg'] = json_encode($value);
    }
    public function getClientMsgAttribute($value){
        return json_decode($value);
    }
   

}
