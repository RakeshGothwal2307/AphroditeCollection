<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Upgrade_pricing;


class Defaultview extends Model
{
    use HasFactory;
    protected $table="client_default_view";

    public function state()
    {
        return $this->hasOne(State::class, 'id', 'states');
    }
    public function cities()
    {
        return $this->hasOne(City::class, 'id', 'city');
    }
    

}
