<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alert extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider_id',
        'client_id',
        'country_id',
        'state_id',
        'city_id',
        'title',
        'meeting_date',
        'ac_username',
        'alert_type',
        'message',
        'status',
        'anonymous',
    ];

    public function provider()
    {
        return $this->belongsTo(Provider::class,'provider_id');
    }

    public function client()
    {
        return $this->belongsTo(Client::class,'client_id');
    }

    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id');
    }
    public function state()
    {
        return $this->belongsTo(State::class, 'state_id');
    }
    public function city()
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function providerWithAgent()
    {
        return $this->belongsTo(Provider::class, 'provider_id')->whereNotNull('agent_id');
    }
}
