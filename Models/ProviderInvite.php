<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Provider;


class ProviderInvite extends Model
{
    use HasFactory;
    protected $table='provider_client_invitation';

    protected $fillable=[
        'provider_id',
        'provider_invites',
        'message',
        'type',
        'vouch',
        'register_client_id',
        'register_provider_id',
        'admin_approved',
    ];
    
    public function provider_data(){
        return $this->hasOne(Provider::class,'id','provider_id');
    }
}
