<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AdminMail extends Model
{

    use HasFactory,SoftDeletes;
    protected $table="admin_mails";
    protected $dates=['deleted_at'];
    protected $fillable=['unique_mail_id','client_id','provider_id','agent_id','admin','mail_type','msg','status','status_type','open_date','reply_id','subject','mail_open_date','deletes','folder_status','trash_date','request_ok_client'];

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
    // public function req_okay()
    // {
    //     return $this->hasOne(Requestok::class,'mail_id','id');
    // }


    public function setClientMsgAttribute($value)
    {
        $this->attributes['client_msg'] = json_encode($value);
    }
    public function getClientMsgAttribute($value){
        return json_decode($value);
    }
   

}
