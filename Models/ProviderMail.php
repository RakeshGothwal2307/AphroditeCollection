<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProviderMail extends Model
{


    use HasFactory, SoftDeletes;
    protected $table = "provider_mails";
    protected $fillable = ['unique_mail_id', 'client_id', 'provider_id','agent_id', 'mail_type', 'message', 'status', 'reply_id','open_date','mail_open_date','folder_status','deletes','trash_date'];

    public function client_data()
    {
        return $this->belongsTo(Client::class, 'client_id', 'id');
    }
    public function provider_data()
    {
        return $this->belongsTo(Provider::class, 'provider_id', 'id');
    }

    public function agent_data()
    {
        return $this->belongsTo(Agent::class, 'agent_id', 'id');
    }
    public function setMessageAttribute($value)
    {
        $this->attributes['message'] = json_encode($value);
    }
    public function getMessageAttribute($value)
    {
        return json_decode($value);
    }
}
