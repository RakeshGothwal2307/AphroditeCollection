<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProviderSupport extends Model
{
    protected $table = "provider_support";

    public function provider_data(){
        return $this->belongsTo(Provider::class,'provider_id','id');
    }


}