<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\{Provider, Client};

class Review extends Model
{
    use HasFactory;
    protected $table = "client_review";


    protected $fillable = [
        "id",
        "client_id",
        "provider_id",
        "agent_id",
        "country",
        "state",
        "city",
        "other_city",
        "session_location",
        "phone_no",
        "phone_serve",
        "email",
        "language",
        "agency",
        "sex",
        "massage",
        "s_and_m",
        "blowjob",
        "cum",
        "pussy",
        "lick_pussy",
        "kiss",
        "anal",
        "action",
        "action2",
        "session",
        "quality",
        "provider",
        "mpops",
        "rimming",
        "squirt",
        "picture",
        "condom",
        "other_services",
        "services1",
        "services2",
        "services3",
        "photos",
        "build",
        "height",
        "age",
        "eye_color",
        "hair_color",
        "hair_type",
        "hair_length",
        "breast_size",
        "breast_cup",
        "breast_implants",
        "breast_appereance",
        "piercing",
        "tattoos",
        "ethinicity",
        "transsexual",
        "smokes",
        "looks",
        "attitude",
        "atmoshere",
        "performance",
        "chemistry_star",
        "in_call_star",
        "service_delivered",
        "on_time",
        "date",
        "general_details",
        "juicy_details",
    ];

    public function review_provider()
    {
        return $this->hasOne(Provider::class, 'id', 'provider_id');
    }

    public function review_agent()
    {
        return $this->hasOne(Agent::class, 'id', 'agent_id');
    }

    public function review_client()
    {
        return $this->hasOne(Client::class, 'id', 'client_id');
    }

    public function review_gif()
    {
        return $this->hasOne(Gif::class, 'provider_id', 'provider_id')->whereNot('gif_image',null);
    }

    public function a_review_gif()
    {
        return $this->hasOne(Gif::class, 'agent_id', 'agent_id')->whereNot('gif_image',null);
    }

    public function review_images()
    {
        return $this->hasOne(UploadImages::class, 'Provider_id', 'provider_id');
    }

    public function a_review_images()
    {
        return $this->hasOne(AgentUploadImages::class, 'agent_id', 'agent_id');
    }
    public function revCountry()
    {
        return $this->hasOne(Country::class, 'id', 'country');
    }
    public function revStates()
    {
        return $this->hasOne(State::class, 'id', 'state');
    }
    public function revCities()
    {
        return $this->hasOne(City::class, 'id', 'city');
    }
    public function getCreatedAtFormattedAttribute($value)
    {
        return $this->$value->format('M Y');
    }
}
