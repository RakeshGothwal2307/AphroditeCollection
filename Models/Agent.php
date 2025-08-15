<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Agent extends Authenticatable
{
    use HasFactory;
    protected $table = "agency_registration";
    protected $guard = "agent";

    protected $fillable = [
        'agency_name',
        'agency_contact',
        'agency_number',
        'agency_email',
        'agency_website',
        'country',
        'state',
        'city',
        'time_zone',
        'user_id',
        // 'agency_password',
        'password',
        // 'agency_cpassword',
        'cpassword',
        'ques1',
        'ans1',
        'ques2',
        'ans2',
        'ref1',
        'ref2',
        'ref3',
        'profile_view',
        'schedule',
        'bio',
        'a_ref_id',
        'invite_id',
        'ref_status',
        'visible_ads',
        'show_option'
    ];


    public function countre()
    {
        return $this->belongsTo(Country::class, 'country');
    }
    public function stet()
    {
        return $this->belongsTo(State::class, 'state');
    }
    public function citi()
    {
        return $this->belongsTo(City::class, 'city');
    }

    public function a_images()
    {
        return $this->hasOne(AgentUploadImages::class, 'agent_id', 'id');
    }

    public function gif()
    {
        return $this->hasOne(Gif::class, 'agent_id', 'id')->whereNot('gif_image', null);
    }

    public function gif_img()
    {
        return $this->hasOne(AnimatedGif::class, 'agent_id', 'id');
    }

    public function a_gif()
    {
        return $this->hasOne(Gif::class, 'agent_id', 'id')->where('type', 'agent')->whereNot('gif_image', null);
    }

    public function a_gif_img()
    {
        return $this->hasOne(AnimatedGif::class, 'agent_id', 'id')->where('type', 'agent');
    }

    public function a_top10()
    {
        return $this->hasOne(Top10::class, 'agent_id', 'id')->where('type', 'agent');
    }

    public function top10_a()
    {
        return $this->hasMany(Top10::class, 'agent_id', 'id')->where('type', 'agent');
    }

    public function total_top_10()
    {
        return $this->hasMany(Top10::class, 'city', 'city');
    }

    public function total_featured()
    {
        return $this->hasMany(Featured::class, 'city', 'city');
    }

    public function a_feature_ad()
    {
        return $this->hasOne(Featured::class, 'agent_id', 'id')->where('type', 'agent');
    }

    public function a_online_status()
    {
        return $this->hasOne(ProviderLastLogin::class, 'agent_id', 'id');
    }
    public function a_points()
    {
        return $this->hasOne(AgentPoints::class, 'agent_id', 'id');
    }

    public function a_vis_ad()
    {
        return $this->hasMany(Visiting::class, 'agent_id', 'id')->where('type', 'agent');
    }

    public function featured_ad_a()
    {
        return $this->hasMany(Featured::class, 'agent_id', 'id')->where('type', 'agent');
    }

    public function online_status_a()
    {

        return $this->hasOne(Agentonline::class, 'agent_id', 'id');
    }

    public function a_req_ok()
    {
        return $this->hasMany(Requestok::class, 'agent_id', 'id');
    }

    public function scopeIsAd($query, $isAd)
    {
        return $query->where('visible_ads', $isAd);
    }

    public function alast_login(){
        return $this->hasOne(ProviderLastLogin::class,'agent_id','id');
    }
}
