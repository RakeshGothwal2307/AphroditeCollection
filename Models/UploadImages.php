<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UploadImages extends Model
{
    use HasFactory;
    protected $table='upload_images';

    public function provider(){
        return $this->belongsTo(Provider::class,'Provider_id','id');
    }
}
