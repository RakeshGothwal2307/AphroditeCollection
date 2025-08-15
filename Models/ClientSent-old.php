<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClientSent extends Model
{

    use HasFactory,SoftDeletes;
    protected $table="client_sent_mails";
    // protected $dates=['deleted_at'];
    protected $fillable=['unique_mail_id','client_id','provider_id','mail_type','client_msg','status','status_type','reply_id','subject','mail_open_date'];

    public function client_data()
    {
        return $this->belongsTo(Client::class,'client_id','id');
    }
    public function provider_data()
    {
        return $this->belongsTo(Provider::class,'provider_id','id');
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
