<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Agent;


class AgentInvite extends Model
{
    use HasFactory;
    protected $table='agent_invitation';

    protected $fillable=[
        'agent_id',
        'agent_invites',
        'message',
        'type',
        'vouch',
        'register_client_id',
        'register_provider_id',
        'admin_approved',
    ];
    
    public function agent_data(){
        return $this->hasOne(Agent::class,'id','agent_id');
    }
}
