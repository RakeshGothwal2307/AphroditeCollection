<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Client;


class ClientInvite extends Model
{
    use HasFactory;
    protected $table='client_invitation';

    protected $fillable=[
        'client_id',
        'client_invites',
        'message',
        'type',
        'vouch',
        'register_client_id',
        'admin_approved',
    ];
    
    public function client_data(){
        return $this->hasOne(Client::class,'id','client_id');
    }
}
