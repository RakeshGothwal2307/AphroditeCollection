<?php

namespace App\Http\Controllers\provider;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Session;
use App\Models\Provider;
use App\Models\{Country, State, City, Requestok, Featured, Visiting, Top10, Nosee, AdminMail, Alert, Agent};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ScreenController extends Controller
{
    public function client_history()
    {
        $data3 = DB::table('provider_tracking')
            ->join('client_images', 'provider_tracking.client_id', '=', 'client_images.client_id')
            ->join('client_registration', 'provider_tracking.client_id', '=', 'client_registration.id')
            ->select('client_images.file1', 'provider_tracking.*', 'client_registration.handle_name')->where('provider_tracking.provider_id', '=', auth()->guard('provider')->id())->orderBy('id', 'DESC')->get();
        // dd($data3);
        return view('provider.client_history', compact('data3'));
    }

    public function client_visit_history()
    {
        $mark_Client = Nosee::with('client_data', 'provider_data', 'client_data.state', 'client_data.cities', 'client_data.client_image')->where(['provider_id' => auth()->guard('provider')->id(), 'see_client' => 'No'])->get();
        return view('provider.client_visit_history', compact('mark_Client'));
    }

    public function client_nosee()
    {
        $mark_Client = Nosee::with('client_data', 'provider_data', 'client_data.state', 'client_data.cities', 'client_data.client_image')->where(['provider_id' => auth()->guard('provider')->id(), 'see_client' => 'Yes'])->get();
        return view('provider.no-see', compact('mark_Client'));
    }

    public function booking_provider(Request $request)
    {
        // dd($request->all());
        if ($request->p_id != null) {
            $country = State::all();
            $p_id = Provider::IsAd('0')->with('top_ten', 'featured_ad', 'featured_ad.f_state', 'featured_ad.f_city', 'images', 'gif', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city')
                ->where(['id' => $request->p_id])->get();
            $r_state = '';
            $r_city = '';
            return view('provider.booking_provider', compact('p_id', 'country', 'r_state', 'r_city'));
        } elseif (($request->state == 'all' && $request->city == null && $request->p_id == null) || ($request->state == 'all' && $request->city == 'all' && $request->p_id == null)) {
            $country = State::all();
            $p_data = Provider::IsAd('0')->with('top_ten', 'featured_ad', 'featured_ad.f_state', 'featured_ad.f_city', 'images', 'gif', 'vis_ad', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city')
                ->get();
            $agent_data = Agent::IsAd('0')->get();
            $top10_a = Top10::with('agent_data', 't_state', 't_city', 'agent_data.a_images', 'agent_data.online_status_a', 'agent_data.a_gif')
                ->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->get();
            $visiting_a = Visiting::with('agent_data', 'agent_data.a_images', 'agent_data.online_status_a', 'agent_data.a_gif')
                ->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->get();
            $feature_a = Featured::with('agent_data', 'agent_data.a_images', 'agent_data.online_status_a', 'agent_data.a_gif')
                ->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->get();
            $top10 = Top10::with(
                't_state',
                't_city',
                'provider_data',
                'provider_data.agent',
                'provider_data.states',
                'provider_data.cities',
                'provider_data.images',
                'provider_data.online_status',
                'provider_data.plast_login',
                'provider_data.provider',
                'provider_data.gif'
            )->where(['type' => 'provider'])->get();
            $feature = Featured::with('provider_data','provider_data.agent','provider_data.images', 'provider_data.online_status', 'provider_data.plast_login', 'provider_data.provider', 'provider_data.gif')->where(['type' => 'provider'])->get();
            $visiting_ad = Visiting::with(
                'v_state',
                'v_city',
                'provider_data',
                'provider_data.agent',
                'provider_data.states',
                'provider_data.cities',
                'provider_data.images',
                'provider_data.online_status',
                'provider_data.plast_login',
                'provider_data.provider',
                'provider_data.gif'
            )->where(['type' => 'provider'])->get();
            $r_state = 'All';
            $r_city = '';
            return view('provider.booking_provider', compact('p_data', 'visiting_a','agent_data','feature_a', 'top10_a', 'top10', 'feature', 'visiting_ad', 'country', 'r_state', 'r_city'));
        } elseif (($request->state != null && $request->city == 'all' && $request->p_id == null && $request->state != 'all') || ($request->state != null && $request->city == null && $request->p_id == null && $request->state != 'all')) {
            $country = State::all();
            $p_data = Provider::IsAd('0')->with('top_ten', 'featured_ad', 'featured_ad.f_state', 'featured_ad.f_city', 'images', 'gif', 'vis_ad', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city')
                ->where('state', $request->state)->get();
            $agent_data = Agent::IsAd('0')->where('state', $request->state)->get();
            $top10_a = Top10::with('agent_data', 't_state', 't_city', 'agent_data.a_images', 'agent_data.online_status_a', 'agent_data.a_gif')->where('state', $request->state)
                ->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->get();
            $visiting_a = Visiting::with('agent_data', 'agent_data.a_images', 'agent_data.online_status_a', 'agent_data.a_gif')
                ->where('state', $request->state)
                ->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->get();
            $feature_a = Featured::with('agent_data', 'agent_data.a_images', 'agent_data.online_status_a', 'agent_data.a_gif')
                ->where('state', $request->state)->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->get();
            $top10 = Top10::with(
                't_state',
                't_city',
                'provider_data',
                'provider_data.agent',
                'provider_data.states',
                'provider_data.cities',
                'provider_data.images',
                'provider_data.online_status',
                'provider_data.plast_login',
                'provider_data.provider',
                'provider_data.gif'
            )->where('state', $request->state)->where(['type' => 'provider'])->get();
            $feature = Featured::with('provider_data','provider_data.agent', 'provider_data.images', 'provider_data.online_status', 'provider_data.plast_login', 'provider_data.provider', 'provider_data.gif')->where('state', $request->state)->where(['type' => 'provider'])->get();

            $visiting_ad = Visiting::with(
                'v_state',
                'v_city',
                'provider_data',
                'provider_data.agent',
                'provider_data.states',
                'provider_data.cities',
                'provider_data.images',
                'provider_data.online_status',
                'provider_data.plast_login',
                'provider_data.provider',
                'provider_data.gif'
            )->where('state', $request->state)->where(['type' => 'provider'])->get();
            $r_state = 'All';
            $r_city = '';
            return view('provider.booking_provider', compact('p_data', 'visiting_a','agent_data','feature_a', 'top10_a', 'top10', 'feature', 'visiting_ad', 'country', 'r_state', 'r_city'));
        } elseif (($request->state && $request->city) != null) {
            // dd('okkkk');
            $country = State::all();
            $p_state = $request->state;
            $p_city = $request->city;
            $p_data = Provider::IsAd('0')->with('top_ten', 'featured_ad', 'featured_ad.f_state', 'featured_ad.f_city', 'images', 'gif', 'vis_ad', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city')
                ->where(['state' => $request->state, 'city' => $request->city])->get();
            $agent_data = Agent::IsAd('0')->where(['state' => $request->state, 'city' => $request->city])->get();
            $top10_a = Top10::with('agent_data', 't_state', 't_city', 'agent_data.a_images', 'agent_data.online_status_a', 'agent_data.a_gif')
                ->where(['state' => $request->state, 'city' => $request->city])
                ->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->get();
            $feature_a = Featured::with('agent_data', 'agent_data.a_images', 'agent_data.online_status_a', 'agent_data.a_gif')
                ->where(['state' => $request->state, 'city' => $request->city])
                ->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->get();

            $visiting_a = Visiting::with('agent_data', 'agent_data.a_images', 'agent_data.online_status_a', 'agent_data.a_gif')->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->get();
            $top10 = Top10::with(
                't_state',
                't_city',
                'provider_data',
                'provider_data.agent',
                'provider_data.states',
                'provider_data.cities',
                'provider_data.images',
                'provider_data.online_status',
                'provider_data.plast_login',
                'provider_data.provider',
                'provider_data.gif'
            )->where(['state' => $request->state, 'city' => $request->city])->where(['type' => 'provider'])->get();
            $feature = Featured::with('provider_data', 'provider_data.agent','provider_data.images', 'provider_data.online_status', 'provider_data.plast_login', 'provider_data.provider', 'provider_data.gif')->where(['state' => $request->state, 'city' => $request->city])->where(['type' => 'provider'])->get();
            $visiting_ad = Visiting::with(
                'v_state',
                'v_city',
                'provider_data','provider_data.agent',
                'provider_data.states',
                'provider_data.cities',
                'provider_data.images',
                'provider_data.online_status',
                'provider_data.plast_login',
                'provider_data.provider',
                'provider_data.gif'
            )->where(['state' => $request->state, 'city' => $request->city])->where(['type' => 'provider'])->get();
            if ($request->state != 'all') {
                $state = State::where(['id' => $request->state])->first();
                $city = City::where(['id' => $request->city])->first();
            }
            $r_state = $request->state == 'all' ? 'All' : $state->name;
            $r_city = $request->city == '' ? 'All' : $city->name;
            return view('provider.booking_provider', compact('p_data', 'visiting_a','agent_data','feature_a', 'top10_a', 'top10', 'feature', 'visiting_ad', 'country', 'p_state', 'p_city', 'r_state', 'r_city'));
        } else {
            // dd('ok1');
            $country = State::all();
            $data = Provider::find(auth()->guard('provider')->id());
            $p_state = $data->state;
            $p_city = $data->city;
            $p_data = Provider::IsAd('0')->with('top_ten', 'featured_ad', 'featured_ad.f_state', 'featured_ad.f_city', 'images', 'gif', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city')
                ->where(['state' => $data->state, 'city' => $data->city])->get();
            $agent_data = Agent::IsAd('0')->where(['state' => $data->state, 'city' => $data->city])->get();
            $state = State::where(['id' => $data->state])->first();
            $city = City::where(['id' => $data->city])->first();
            $top10_a = Top10::with('agent_data', 't_state', 't_city', 'agent_data.a_images', 'agent_data.online_status_a', 'agent_data.a_gif')
                ->where(['state' => $data->state, 'city' => $data->city])
                ->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->get();
            $feature_a = Featured::with('agent_data', 'agent_data.a_images', 'agent_data.online_status_a', 'agent_data.a_gif')
                ->where(['state' => $data->state, 'city' => $data->city])
                ->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->get();
            $visiting_a = Visiting::with('agent_data', 'agent_data.a_images', 'agent_data.online_status_a', 'agent_data.a_gif')
                ->where(['state' => $data->state, 'city' => $data->city])
                ->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->get();

            // dd($agent_data, $top10_a, $visiting_a);
            $top10 = Top10::with(
                't_state',
                't_city',
                'provider_data',
                'provider_data.states',
                'provider_data.cities',
                'provider_data.images',
                'provider_data.online_status',
                'provider_data.plast_login',
                'provider_data.provider',
                'provider_data.gif'
            )->where(['state' => $p_state, 'city' => $p_city])->where(['type' => 'provider'])->get();
            $feature = Featured::with('provider_data', 'provider_data.images', 'provider_data.online_status', 'provider_data.plast_login', 'provider_data.provider', 'provider_data.gif')
                ->where(['state' => $p_state, 'city' => $p_city])->where(['type' => 'provider'])->get();
            $visiting_ad = Visiting::with(
                'v_state',
                'v_city',
                'provider_data',
                'provider_data.states',
                'provider_data.cities',
                'provider_data.images',
                'provider_data.online_status',
                'provider_data.plast_login',
                'provider_data.provider',
                'provider_data.gif'
            )->where(['state' => $p_state, 'city' => $p_city])->where(['type' => 'provider'])->get();
            $r_state = $state->name;
            $r_city = $city->name;
            return view('provider.booking_provider', compact('country', 'top10_a','agent_data','feature_a', 'p_data', 'visiting_a', 'p_state', 'p_city', 'visiting_ad', 'top10', 'feature', 'r_state', 'r_city'));
        }
    }

    public function manage_ok()
    {
        $login_id = auth()->guard('provider')->id();
        $data = Requestok::with('client_data.state', 'client_data.cities')->where(['provider_id' => $login_id])->get();

        return view('provider.manage_ok', compact('data'));
    }

    public function advance_setting_view()
    {
        return view('provider.advanced-setting');
    }



    public function manage_Okdelete(Request $req)
    {
        // dd($req->all());
        $random = rand(1000, 9999);
        $maildata = AdminMail::create([
            'unique_mail_id' => $random,
            'provider_id' => auth()->guard('provider')->id(),
            'admin' => "admin",
            'subject' => "Request ok decline",
            'mail_type' => 'Admin Private Message',
            'msg' => $req->message,
            'reply_id' => $random,
            'request_ok_client' => $req->clientid
        ]);
        $record = Requestok::with('client_data', 'provider_data')->find($req->id);
        $data = $record;
        $record->delete();
        return view('provider.decline_request', ['data' => $data]);
    }
    public function manage_Okupdate(Request $req)
    {
        // dd($req->all());
        $met_date = Carbon::parse($req->date)->format('m/d/Y');
        $record = Requestok::where('id', $req->id)->update([
            'met_date' => $met_date,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now()
        ]);
        return redirect()->back();
    }

    public function myAlert()
    {
        $providerId = auth()->guard('provider')->user()->id;
        $alerts = Alert::where('provider_id', $providerId)->latest()->get();
        return view('provider.my_alert', compact('alerts'));
    }

    public function myAlertDlete($id)
    {
        $alert = Alert::find($id);
        if (!$alert) {
            return redirect()->back()->with('error', 'Alert Not Found!');
        }

        $alert->delete();
        return redirect()->back()->with('success', 'Alert Deleted Successfully!');
    }

    public function updateStatus(Request $request)
    {
        $alert = Alert::find($request->id);
        if ($alert) {
            $alert->status = $request->status;
            $alert->save();
            return redirect()->back();
        }

        return redirect()->back();
    }
}
