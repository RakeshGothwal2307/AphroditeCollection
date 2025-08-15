<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Requestappointment extends Model
{
    use HasFactory;
    protected $table="request_appointment";
    public function client_info(){
        return $this->belongsTo(Client::class,'client_id','id');
    }

}
