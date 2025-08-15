<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Visiting extends Model
{
    use HasFactory;
    protected $table = "visiting_ad";
    public function provider_data()
    {
        return $this->belongsTo(Provider::class, 'provider_id', 'id');
    }

    public function agent_data()
    {
        return $this->belongsTo(Agent::class, 'agent_id', 'id');
    }

    public function v_top_10()
    {
        return $this->hasOne(Top10::class, 'vis_id', 'id');
    }
    public function v_feature_ad()
    {
        return $this->hasOne(Featured::class, 'vis_id', 'id');
    }

    public function total_v_top_10()
    {
        return $this->hasMany(Top10::class, 'city', 'city');
    }
    public function total_v_feature_ad()
    {
        return $this->hasMany(Featured::class, 'city', 'city');
    }

    public function v_city()
    {
        return $this->belongsTo(City::class, 'city', 'id');
    }

    public function v_state()
    {
        return $this->belongsTo(State::class, 'state', 'id');
    }

    public function v_upgrade_price()
    {
        return $this->hasOne(Upgrade_Pricing::class, 'city', 'city');
    }
}
