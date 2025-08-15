<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AgentUploadImages extends Model
{
    use HasFactory;
    protected $table='agent_upload_images';

    public function agent(){
        return $this->belongsTo(Agent::class,'agent_id','id');
    }
}
