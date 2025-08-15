<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Country;
use App\Models\Provider;
use Illuminate\Foundation\Auth\User as Authenticatable;


class ClientTracking extends Authenticatable
{
    use HasFactory;
    protected $table = "client_tracking";
    protected $guard = "provider";


    protected $fillable = [
        'client_id',
        'provider_id',
        'agent_id',
        'loacation',
        'access_date',
        'email',
        'type',
        
    ];
    public function pro_data()
    {
        return $this->hasOne(Provider::class, 'provider_id','id');
    }

    public function client_data(){
        return $this->belongsTo(Client::class,'client_id','id');
    }

    public function provider_data(){
        return $this->belongsTo(Provider::class,'provider_id','id');
    }

    public function agent_data(){
        return $this->belongsTo(Agent::class,'agent_id','id');
    }

   
}
