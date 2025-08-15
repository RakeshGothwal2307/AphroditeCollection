<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClientSupport extends Model
{
    protected $table = "client_support";

    public function client_data(){
        return $this->belongsTo(Client::class,'client_id','id');
    }

}
  