<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Country;
use App\Models\State;
use App\Models\{City, AnimatedGif, Available_now};
use Illuminate\Foundation\Auth\User as Authenticatable;


class Provider extends Authenticatable
{
    use HasFactory;
    protected $table = "providers";
    protected $guard = "provider";


    protected $fillable = [
        'fname',
        'lname',
        'month',
        'day',
        'year',
        'pic2',
        'pic1',
        'pic3',
        'pic4',
        'provider_id',
        'password',
        'cpassword',
        'email',
        'cemail',
        'ac_since',
        'ques',
        'ans',
        'ques1',
        'ans1',
        'web_site',
        'handle_name',
        'provider_name',
        'country',
        'state',
        'city',
        'time_zone',
        'mob_no',
        'show_option',
        'listing',
        'amount',
        'time',
        'currency',
        'amount1',
        'time1',
        'schedule',
        'call',
        'call_area',
        'out_calls',
        'out_call_area',
        'morning',
        'daytime',
        'evening',
        'weekend',
        'night',
        'weekday',
        'profile_view',
        'age',
        'bust',
        'cup',
        'waist',
        'hips',
        'breast',
        'body_type',
        'ethnicity',
        'hair_color',
        'hair_length',
        'eye_color',
        'height1',
        'height2',
        'weight',
        'piercing',
        'tattoos',
        'smoker',
        'gromming',
        'education',
        'drink',
        'flower',
        'color',
        'hobbies',
        'animel',
        'personality',
        'fragrance',
        'Education1',
        'other_details',
        'promotion',
        'status',
        'bio',
        'protect_image',
        'review1',
        'review2',
        'visibility_ad',
        'visibility_ad_date',
        'agent_id',
    ];

    public function agent()
    {
        return $this->hasOne(Agent::class, 'id', 'agent_id');
    }
    public function countries()
    {
        return $this->hasOne(Country::class, 'id', 'country');
    }
    public function states()
    {
        return $this->hasOne(State::class, 'id', 'state');
    }
    public function cities()
    {
        return $this->hasOne(City::class, 'id', 'city');
    }
    public function provider()
    {
        return $this->hasOne(AnimatedGif::class, 'provider_id');
    }
    public function images()
    {
        return $this->hasOne(UploadImages::class, 'Provider_id', 'id');
    }
    public function request_ok()
    {
        return $this->hasMany(Requestok::class);
    }
    public function Calender()
    {
        return $this->hasMany(Calender::class);
    }
    public function request_appointment()
    {
        return $this->hasMany(Requestappointment::class);
    }
   
    public function online_status()
    {

        return $this->hasOne(Online_Status::class, 'provider_id', 'id');
    }

    public function plast_login()
    {
        return $this->hasOne(ProviderLastLogin::class, 'provider_id', 'id');
    }

    public function vis_ad()
    {
        return $this->hasMany(Visiting::class)->where('visibility_ad', 0);
    }

    public function blo_fav()
    {
        return $this->hasOne(blockfavrouiteProvider::class, 'provider_id', 'id');
    }
    public function top_ten()
    {
        return $this->hasMany(Top10::class, 'provider_id', 'id');
    }

    public function total_featured()
    {
        return $this->hasMany(Featured::class, 'city', 'city');
    }

    public function total_top_10()
    {
        return $this->hasMany(Top10::class, 'city', 'city');
    }

    public function top_tens()
    {
        return $this->hasMany(Top10::class, 'provider_id', 'id')->where('vis_id', null);
    }

    public function featured_ad()
    {
        return $this->hasMany(Featured::class, 'provider_id', 'id')->where('type', 'provider');
    }

    public function gif()
    {
        return $this->hasOne(Gif::class, 'provider_id', 'id')->whereNot('gif_image', null);
    }

    public function fav_blo()
    {
        return $this->hasMany(blockfavrouiteProvider::class, 'provider_id', 'id');
    }

    public function scopeIsAd($query, $isAd)
    {
        return $query->where('visibility_ad', $isAd);
    }
}
