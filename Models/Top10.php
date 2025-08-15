<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Top10 extends Model
{
    use HasFactory;
    protected $table = "top10_placement";


    public function provider_data()
    {
        return $this->belongsTo(Provider::class,'provider_id','id');
    }
    public function t_city()
    {
        return $this->belongsTo(City::class, 'city', 'id');
    }

    public function t_state()
    {
        return $this->belongsTo(State::class, 'state', 'id');
    }

    public function agent_data()
    {
        return $this->belongsTo(Agent::class,'agent_id','id');
    }

   
}
