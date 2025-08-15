<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Country;
use App\Models\State;
use App\Models\{City, AnimatedGif,Available_now};
use Illuminate\Foundation\Auth\User as Authenticatable;


class Client extends Authenticatable
{
    use HasFactory;
    protected $table = "client_registration";
    protected $guard = "member";

    protected $fillable = [
        'fullname',
        'dob',
        'bcity',
        'r_id',
        'password',
        'cpassword',
        's_que',
        's_ans',
        's_que2',
        's_ans2',
        'location',
        'states',
        'city',
        'time_zone',
        'email',
        'provider_id',
        'handle1',
        'web_address1',
        'handle2',
        'web_address2',
        'handle_screening',
        'fname2',
        'lname',
        'cell_phone',
        'call_time',
        'pic_id',
        'emp_name',
        'web_site',
        'emp_city',
        'emp_state',
        'main_office_no',
        'direct_office_no',
        'area',
        'buss_card',
        'call_time2',
        'add_info1',
        'add_info2',
        'search_provider_1',
        'radio',
        'radio1',
        'provider_meet_1',
        'visit_date_1',
        'discreet_details_1',
        'notes_1',
        'search1_pro_status',
        'reference1_decline',
        'search_provider_2',
        'radio2',
        'radio3',
        'provider_meet_2',
        'visit_date_2',
        'discreet_details_2',
        'notes_2',
        'search2_pro_status',
        'reference2_decline',
        'search_provider_3',
        'radio4',
        'radio5',
        'provider_meet_3',
        'visit_date_3',
        'discreet_details_3',
        'notes_3',
        'search3_pro_status',
        'reference3_decline',
        'client_expiration',
        'account_expire_status',
        'getway',
        'paid_subscr_id',
        'custom_value',
        'registration_ip',
        'custom_capabilites',
        'auto_eto_time',
        'adminis_notes',
        'badges',
        'ref_id',
        'invite_id',
        'handle_name'
    ];

    public function client_image()
    {
        return $this->hasOne(ClientImages::class, 'client_id', 'id');
    }

    public function client_last_login()
    {
        return $this->hasOne(ClientLastLogin::class, 'client_id', 'id');
    }
    public function blockfavprovider()
    {
        return $this->hasMany(blockfavrouiteProvider::class);
    }

    public function requestok()
    {
        return $this->hasMany(Requestok::class);
    }

    public function request_appointment()
    { 
        return $this->hasMany(Requestappointment::class);
    }
    public function countries()
    {
        return $this->hasOne(Country::class, 'id', 'location');
    }
    public function state()
    {
        return $this->hasOne(State::class, 'id', 'states');
    }
    public function cities()
    {
        return $this->hasOne(City::class, 'id', 'city');
    }
    
 
    // public function fullName(): Attribute
    // {
    //     return new Attribute(
    //         get: fn () => $this->first_name . ' ' . $this->last_name
    //     );
    // }
}
