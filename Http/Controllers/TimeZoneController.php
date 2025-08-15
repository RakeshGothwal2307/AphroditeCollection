<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Client;
use App\Models\{ClientMail, Requestok, ClientProfile, Review, Notes, ClientNotes, ClientSent, Agent};
use App\Models\Country;
use App\Models\Provider;
use App\Models\ProviderSent;
use App\Models\State;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use DateTime;
use DateTimeZone;




class TimeZoneController extends Controller
{
    public static function Timezone($reqdate, $p_id = null, $c_id = null)
    {
        // dd($reqdate,$p_id,$c_id);
        if ($p_id != null) {
            $data = Provider::find($p_id);
        } else {
            $data = Client::find(auth()->guard('member')->id());
        }
        if ($c_id != null) {
            $data = Client::find($c_id);
        }
        $datetime =  Carbon::createFromFormat('Y-m-d H:i:s', $reqdate, 'UTC')
            ->setTimezone($data->time_zone);
        return $datetime->format('Y-m-d H:i:s');
    }

    public static function Timezone_mail($reqdate, $p_id = null, $c_id = null, $a_id = null)
    {
        // Determine which user type is present
        $data = null;

        if ($c_id !== null) {
            $data = Client::find($c_id);
        } elseif ($a_id !== null) {
            $data = Agent::find($a_id);
        } elseif ($p_id !== null) {
            $data = Provider::find($p_id);
        } else {
            $data = Client::find(auth()->guard('member')->id());
        }

        if (!$data || empty($data->time_zone)) {
            return null; // or throw exception if needed
        }
        // dd($data);
        return Carbon::createFromFormat('Y-m-d H:i:s', $reqdate, 'UTC')
            ->setTimezone($data->time_zone)
            ->format('M d, Y h:i A');
    }


    public static function provider_Timezone($reqdate, $p_id = null)
    {
        if ($p_id != null) {
            $data = Provider::find($p_id);
        } else {
            $data = Provider::find(auth()->guard('provider')->id());
        }
        $datetime =  Carbon::createFromFormat('Y-m-d H:i:s', $reqdate, 'UTC')
            ->setTimezone($data->time_zone);
        return $datetime->format('Y-m-d h:i A');
    }

    public static function agent_Timezone($reqdate, $a_id = null)
    {
        if ($a_id != null) {
            $data = Agent::find($a_id);
        } else {
            $data = Agent::find(auth()->guard('agent')->id());
        }
        $datetime =  Carbon::createFromFormat('Y-m-d H:i:s', $reqdate, 'UTC')
            ->setTimezone($data->time_zone);
        return $datetime->format('Y-m-d h:i A');
    }
}
