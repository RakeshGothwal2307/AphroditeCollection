<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Session;
use App\Models\Provider;
use App\Models\Agent;
use App\Models\Client;
use App\Models\{Country, State, City, ClientProfile, Requestok, Review, Notes, Featured, Visiting, Top10, Nosee, Available_now, Alert,Upgrade_Pricing,AdminMail,
    blockfavrouiteProvider};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

use App\Http\Controllers\TimeZoneController;

class ScreenController extends Controller
{
    public function agent_dashboard()
    {

        $reviewState = State::all();
        return view('agent.dashboard', compact('reviewState'));
    }
    public function agent_review_preview_provider(Request $request)
    {
        // dd('ok');
        $rev_id = $request->id;
        $review = Review::with('review_client', 'review_provider', 'revCities')->find($rev_id);
        $client = Agent::find(auth()->guard('agent')->id());
        return view('agent.review-preview', compact('review', 'client'));
    }
    public function booking_agent(Request $request)
    {
        if ($request->p_id != null) {
            $country = State::all();
            $p_id = Provider::with('top_ten', 'featured_ad', 'featured_ad.f_state', 'featured_ad.f_city', 'images', 'gif', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city')
                ->where(['id' => $request->p_id])->get();
            $r_state = '';
            $r_city = '';
            return view('agent.booking_agent', compact('p_id', 'country', 'r_state', 'r_city'));
        } elseif ($request->state == 'all' && $request->city == null && $request->p_id == null) {
            $country = State::all();
            $p_data = Provider::with('top_ten', 'featured_ad', 'featured_ad.f_state', 'featured_ad.f_city', 'images', 'gif', 'vis_ad', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city')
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
            )->get();
            $feature = Featured::with('provider_data','provider_data.agent', 'provider_data.images', 'provider_data.online_status', 'provider_data.plast_login', 'provider_data.provider', 'provider_data.gif')->get();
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
            )->get();
            $r_state = 'All';
            $r_city = '';
            return view('agent.booking_agent', compact('p_data', 'top10', 'feature', 'visiting_ad', 'country', 'r_state', 'r_city'));
        } elseif (($request->state && $request->city) != null) {
            $country = State::all();
            $p_state = $request->state;
            $p_city = $request->city;
            $p_data = Provider::with('top_ten', 'featured_ad', 'featured_ad.f_state', 'featured_ad.f_city', 'images', 'gif', 'vis_ad', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city')
                ->where(['state' => $request->state, 'city' => $request->city])->get();
            $top10 = Top10::with(
                't_state',
                't_city',
                'provider_data','provider_data.agent',
                'provider_data.states',
                'provider_data.cities',
                'provider_data.images',
                'provider_data.online_status',
                'provider_data.plast_login',
                'provider_data.provider',
                'provider_data.gif'
            )->where(['state' => $request->state, 'city' => $request->city])->get();
            $feature = Featured::with('provider_data','provider_data.agent', 'provider_data.images', 'provider_data.online_status', 'provider_data.plast_login', 'provider_data.provider', 'provider_data.gif')->where(['state' => $request->state, 'city' => $request->city])->get();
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
            )->where(['state' => $request->state, 'city' => $request->city])->get();
            if ($request->state != 'all') {
                $state = State::where(['id' => $request->state])->first();
                $city = City::where(['id' => $request->city])->first();
            }
            $r_state = $request->state == 'all' ? 'All' : $state->name;
            $r_city = $request->city == '' ? 'All' : $city->name;
            return view('agent.booking_agent', compact('p_data', 'top10', 'feature', 'visiting_ad', 'country', 'p_state', 'p_city', 'r_state', 'r_city'));
        } else {
            $country = State::all();
            $data = Agent::find(auth()->guard('agent')->id());
            $p_state = $data->state;
            $p_city = $data->city;
            $p_data = Provider::with('top_ten', 'featured_ad', 'featured_ad.f_state', 'featured_ad.f_city', 'images', 'gif', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city')
                ->where(['state' => $data->state, 'city' => $data->city])->get();
            $state = State::where(['id' => $data->state])->first();
            $city = City::where(['id' => $data->city])->first();
            $top10 = Top10::with(
                't_state',
                't_city',
                'provider_data','provider_data.agent',
                'provider_data.states',
                'provider_data.cities',
                'provider_data.images',
                'provider_data.online_status',
                'provider_data.plast_login',
                'provider_data.provider',
                'provider_data.gif'
            )->where(['state' => $p_state, 'city' => $p_city])->get();
            $feature = Featured::with('provider_data','provider_data.agent', 'provider_data.images', 'provider_data.online_status', 'provider_data.plast_login', 'provider_data.provider', 'provider_data.gif')
                ->where(['state' => $p_state, 'city' => $p_city])->get();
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
            )->where(['state' => $p_state, 'city' => $p_city])->get();
            $r_state = $state->name;
            $r_city = $city->name;
            return view('agent.booking_agent', compact('country', 'p_data', 'p_state', 'p_city', 'visiting_ad', 'top10', 'feature', 'r_state', 'r_city'));
        }
    }
    public function agent_client_search(Request $request)
    {
        $data = Client::where(['fullname' => $request->client_id, 'dob' => $request->dob, 'bcity' => $request->city, 'r_id' => $request->digit_id])->first();
        // dd($blo_fav);
        
        
        if ($data) {
            $blo_fav = blockfavrouiteProvider::where(['client_id' => $data->id, 'agent_id' => auth()->guard('agent')->id()])->first();
            // $c_country = DB::table('countries')->where(['id' => $data->location])->first();
            // $c_state = DB::table('states')->where(['id' => $data->states])->first();
            // $c_city = DB::table('cities')->where(['id' => $data->city])->first();
            $client_images = DB::table('client_images')->where(['client_id' => $data->id])->first();
            $client_profile = ClientProfile::where('client_id', $data->id)->first();
            $review = Review::with('review_images', 'review_gif', 'review_provider', 'review_client', 'revStates', 'revCities')->where(['status' => 1, 'client_id' => $data->id])->orderBy('id', 'DESC')->get();
            $mark_client = DB::table('no_see_client')->where(['agent_id' => auth()->guard('agent')->id(), 'client_id' => $data->id])->get();
            $record = Provider::all();
            $check = DB::table('client_messaging_system')->where(['client_id' => $data->id])->first();
            $okay = Requestok::with('provider_data', 'provider_data.cities', 'provider_data.states', 'provider_data.request_ok', 'provider_data.images', 'provider_data.gif')->where('client_id', $data->id)->where('pro_okay_date', '!=', null)->orderby('id','desc')->get();
            // dd($okay); 
            // $okaya = DB::table('request_ok_client')
            //     ->join('providers', 'request_ok_client.provider_id', '=', 'providers.id')
            //     ->join('states', 'providers.state', '=', 'states.id')
            //     ->join('cities', 'providers.city', '=', 'cities.id')
            //     ->join('upload_images', 'providers.id', '=', 'upload_images.Provider_id')
            //     ->select(
            //         'providers.*',
            //         'request_ok_client.pro_okay_date',
            //         'cities.name as ok_city',
            //         'states.name as ok_state',
            //         'upload_images.thumbnail'
            //     )->where(['client_id' => $data->id])->get();
            $data2 = Provider::with('states', 'cities')->find(auth()->guard('provider')->id());
            $agent = Agent::with('stet', 'citi')->find(auth()->guard('agent')->id());
            $data3 = [$agent['citi']['name'], $agent['stet']['name']];
            $notes = Notes::with('client_data')->where(['client_id' => $data->id, 'agent_id' => auth()->guard('agent')->id()])->orderBy('id', 'DESC')->get();
// dd($notes);
            $update_tracking = DB::table('client_tracking')->insert(['client_id' => $data->id, 'agent_id' => auth()->guard('agent')->id(), 'location' => json_encode($data3), 'access_date' => Carbon::now()->format('M d,Y')]);

            // $tracking = DB::table('client_tracking')->where(['client_id' => $data->id])->first();
            $lacation = [$data->state->name, $data->cities->name];
            $agent_client_history = DB::table('agent_client_history')->updateOrInsert(
                [
                    'client_id' => $data->id,
                    'agent_id' => auth()->guard('agent')->id(),
                ],
                [
                    'location' => json_encode($lacation),
                    'access_date' => Carbon::now()->format('M d,Y'),
                ]
            );

            // return view('agent.client_template', compact('data', 'check', 'record', 'data2', 'mark_client', 'okay', 'c_country', 'c_state', 'c_city', 'review', 'client_images', 'notes', 'client_profile', 'blo_fav'));
            return view('agent.agent_template', compact('data','blo_fav', 'check', 'record', 'data2', 'okay', 'review', 'notes', 'client_profile', 'client_images', 'mark_client'));
        } else {
            return redirect()->route('agent.dashboard')->with('warning', 'Zero Client Found');
        }
    }

    public function post_notes(Request $request, $id)
    {
         // dd($request->all(),$id);
        $insert = Notes::insert(['client_id' => $id, 'agent_id' => auth()->guard('agent')->id(), 'note' => $request->note, 'type' => 'notes', 'from' => 'agent']);
        $notes = Notes::where(['client_id' => $id, 'agent_id' => auth()->guard('agent')->id(), 'note' => $request->note, 'type' => 'notes', 'from' => 'agent'])->first();

        if ($insert) {
            return response()->json(['date' => Carbon::now()->format('M d, Y'), 'note' => $request->note, 'id' => $notes->id]);
        }
    }

    public function agent_no_See()
    {
        $mark_Client = Nosee::with('client_data', 'agent_data', 'client_data.state', 'client_data.cities', 'client_data.client_image')->where(['agent_id' => auth()->guard('agent')->id(), 'see_client' => 'Yes'])->get();
        return view('agent.nosee', compact('mark_Client'));
    }
    public function agent_potential_client()
    {
        $mark_Client = Nosee::with('client_data', 'agent_data', 'client_data.state', 'client_data.cities', 'client_data.client_image')->where(['agent_id' => auth()->guard('agent')->id(), 'see_client' => 'No'])->get();
        return view('agent.potential_client', compact('mark_Client'));
    }
    public function agent_manage_okays()
    {
        $login_id = auth()->guard('agent')->id();
        $providers = Provider::where(['agent_id'=>$login_id])->get();
        foreach($providers as $provider) {
            $data1 = Requestok::with('client_data.state', 'client_data.cities')->where(['provider_id' => $provider->id])->get();
            $data[] = $data1; 
        }
        return view('agent.manage_okays', compact('data'));
    }

    public function manage_Okdelete(Request $req)
    {
        // dd($req->all());
        $record = Requestok::with('client_data', 'provider_data')->find($req->id);
        $random = rand(1000, 9999);
        $maildata = AdminMail::create([
            'unique_mail_id' => $random,
            'provider_id' => $record->provider_id,
            'admin' => "admin",
            'subject' => "Request ok decline",
            'mail_type' => 'Admin Private Message',
            'msg' => $req->message,
            'reply_id' => $random,
            'request_ok_client' => $req->clientid
        ]);
        
        $data = $record;
        $record->delete();
        return view('agent.decline_request', ['data' => $data]);
    }

    public function a_manage_Okdelete(Request $req)
    {
        // dd($req->all());
        $record = Requestok::with('client_data', 'agent_data')->find($req->id);
        $random = rand(1000, 9999);
        $maildata = AdminMail::create([
            'unique_mail_id' => $random,
            'agent_id' => $record->agent_id,
            'admin' => "admin",
            'subject' => "Request ok decline",
            'mail_type' => 'Admin Private Message',
            'msg' => $req->message,
            'reply_id' => $random,
            'request_ok_client' => $req->clientid
        ]);
        
        $data = $record;
        $record->delete();
        return view('agent.a-decline-request', ['data' => $data]);
    }
    public function view_request(Request $request)
    {
        $request_ok = Requestok::with('client_data', 'provider_data', 'client_data.cities', 'client_data.state')->where(['id' => $request->id])->first();
        // dd($request_ok);
        return view('agent.view_request', compact('request_ok'));
    }

    public function need_more_info(Request $request)
    {
        $request_ok = Requestok::where(['id' => $request->id])->first();
        $client = Client::find($request_ok->client_id);
        $provider = Provider::find($request_ok->provider_id);
        $data = array('type'=>'provider','id' => $provider->id,'email' => $provider->agency_email,'mob' => $provider->mob_no,'name' => $provider->agency_name, 'c_id' => $client->id);
        Mail::send(['text' => 'need-more-info'], $data, function ($message) use ($request, $provider, $client) {
            $message->to($client->email)->subject('Request Okay ( Need More Info )');
            $message->from($provider->email);
        });
        $request_ok = Requestok::where(['id' => $request->id])->update(['need_more_info' => 1]);

        return redirect()->route('agent.dashboard')->with('message', 'Mail send Successfully');
    }


    public function a_need_more_info(Request $request)
    {
        $request_ok = Requestok::where(['id' => $request->id])->first();
        $client = Client::find($request_ok->client_id);
        $provider = Agent::find($request_ok->agent_id);
        $data = array('type'=>'agent','id' => $provider->id,'email' => $provider->agency_email,'mob' => $provider->agency_contact,'name' => $provider->agency_name, 'c_id' => $client->id);
        Mail::send(['text' => 'need-more-info'], $data, function ($message) use ($request, $provider, $client) {
            $message->to($client->email)->subject('Request Okay ( Need More Info )');
            $message->from($provider->agency_email);
        });
        $request_ok = Requestok::where(['id' => $request->id])->update(['need_more_info' => 1]);

        return redirect()->route('agent.dashboard')->with('message', 'Mail send Successfully');
    }

    

    public function provider_give_ok(Request $request)
    {
        // dd($request->all());
        $ok = Requestok::where(['id' => $request->id])->first();
        $login_id = $ok->provider_id;
        $request_ok = Requestok::where(['id' => $request->id])->update(['pro_okay_date' => $request->date, 'pro_created_okay_date' => Carbon::now(), 'status' => 1]);
        $get_request_ok = Requestok::where(['id' => $request->id])->first();
        // dd($get_request_ok);
        $data = [
            'client_id' => $ok->client_id,
            'provider_id' => $ok->provider_id,
            'met_provider_radio' => $ok->met_provider_radio,
            'session_provider_radio' => $ok->session_provider_radio,
            'phone' => $ok->phone,
            'name_handle' => $ok->name_handle,
            'met_date' => $ok->met_date,
            'met_location' => $ok->met_location,
            'physical_des' => $ok->physical_des,
            'spark_memory' => $ok->spark_memory,
            'mess' => $ok->message,
            'updated_at' => $ok->updated_at,
        ];
        $client = Client::find($ok->client_id);
        $provider = Provider::find($login_id);
        $client_system_option = DB::table('client_system_option')->where('client_id', $get_request_ok->client_id)->first();
        // dd($client_system_option->okay);
        if ($request_ok && $request->type == 'insert') {
            $gifts_points = DB::table('agent_points_table')->where(['agent_id' => auth()->guard('agent')->id()])->first();
            $add_points = DB::table('agent_points_table')->where(['agent_id' => auth()->guard('agent')->id()])->update(['points' => $gifts_points->points + 5]);
            $points_histry = DB::table('agent_points_history')->insert(
                [
                    'agent_id' => auth()->guard('agent')->id(),
                    'total_points' => $gifts_points->points + 5,
                    'description' => '5 points for approved the OK '.$provider->listing .' (AC' . $provider->id .' ).' ,
                    'added' => 5
                ]
            );
            if ($client_system_option->okay == 'yes') {
                $data['pro_date'] = $request->date;
                Mail::send(['text' => 'req_ok_mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($client->email)->subject('Request Okay');
                    $message->from($provider->email, "Aphrodite Collection");
                });
            }
            // dd('ok');
            return redirect()->route('agent.dashboard')->with('message', 'You have successfully approved the OK.');
        } else {
            if ($client_system_option->okay == 'yes') {
                $data['pro_date'] = $request->date;
                Mail::send(['text' => 'req-update-ok-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($client->email)->subject('Request Okay Update');
                    $message->from($provider->email, "Aphrodite Collection");
                });
                // return redirect()->route('agent.dashboard')->with('message', 'You have successfully update the OK.');
                return view('agent.provider-give-ok-last', compact('ok', 'client'));
            }
        }
    }

    public function a_view_request(Request $request)
    {
        $request_ok = Requestok::with('client_data', 'agent_data', 'client_data.cities', 'client_data.state')->where(['id' => $request->id])->first();
        // dd($request_ok);
        return view('agent.a-view-request', compact('request_ok'));
    }

    public function a_provider_give_ok(Request $request)
    {
        // dd($request->all());
        $ok = Requestok::where(['id' => $request->id])->first();
        $login_id = $ok->agent_id;
        $request_ok = Requestok::where(['id' => $request->id])->update(['pro_okay_date' => $request->date, 'pro_created_okay_date' => Carbon::now(), 'status' => 1]);
        $get_request_ok = Requestok::where(['id' => $request->id])->first();
        // dd($get_request_ok);
        $data = [
            'client_id' => $ok->client_id,
            'agent_id' => $ok->agent_id,
            'met_provider_radio' => $ok->met_provider_radio,
            'session_provider_radio' => $ok->session_provider_radio,
            'phone' => $ok->phone,
            'name_handle' => $ok->name_handle,
            'met_date' => $ok->met_date,
            'met_location' => $ok->met_location,
            'physical_des' => $ok->physical_des,
            'spark_memory' => $ok->spark_memory,
            'mess' => $ok->message,
            'updated_at' => $ok->updated_at,
        ];
        $client = Client::find($ok->client_id);
        $provider = Agent::find($login_id);
        $client_system_option = DB::table('client_system_option')->where('client_id', $get_request_ok->client_id)->first();
        // dd($client_system_option->okay);
        if ($request_ok && $request->type == 'insert') {
            $gifts_points = DB::table('agent_points_table')->where(['agent_id' => $login_id])->first();
            $add_points = DB::table('agent_points_table')->where(['agent_id' => $login_id])->update(['points' => $gifts_points->points + 5]);
            $points_histry = DB::table('agent_points_history')->insert(
                [
                    'agent_id' => $login_id,
                    'total_points' => $gifts_points->points + 5,
                    'description' => '5 points for approved the OK '.$provider->agency_name .' (AC' . $provider->id .' ).' ,
                    'added' => 5
                ]
            );
            if ($client_system_option->okay == 'yes') {
                $data['pro_date'] = $request->date;
                Mail::send(['text' => 'a_req_ok_mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($client->email)->subject('Request Okay');
                    $message->from($provider->agency_email, "Aphrodite Collection");
                });
            }
            // dd('ok');
            return redirect()->route('agent.dashboard')->with('message', 'You have successfully approved the OK.');
        } else {
            if ($client_system_option->okay == 'yes') {
                $data['pro_date'] = $request->date;
                Mail::send(['text' => 'req-update-ok-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($client->email)->subject('Request Okay Update');
                    $message->from($provider->email, "Aphrodite Collection");
                });
                // return redirect()->route('agent.dashboard')->with('message', 'You have successfully update the OK.');
                return view('agent.provider-give-ok-last', compact('ok', 'client'));
            }
        }
    }

    public function agent_client_history()
    {
        $clientHistories = DB::table('agent_client_history')->where('agent_id', auth()->guard('agent')->id())->get();
        // $ids = DB::table('agent_client_history')->where('agent_id', auth()->guard('agent')->id())->pluck('client_id');
        // $clientHistories = Client::whereIn('id',$ids)->with('client_image')->get(); 
        return view('agent.client_history', compact('clientHistories'));
    }
    public function agent_booking_provider(Request $request)
    {
        // dd($request->all());
        if ($request->p_id != null) {
            $country = State::all();
            $p_id = Provider::IsAd('0')->with('top_ten', 'featured_ad', 'featured_ad.f_state', 'featured_ad.f_city', 'images', 'gif', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city')
                ->where(['id' => $request->p_id])->get();
            $r_state = '';
            $r_city = '';
            return view('agent.booking_provider', compact('p_id', 'country', 'r_state', 'r_city'));
        } elseif (($request->state == 'all' && $request->city == null && $request->p_id == null) || ($request->state == 'all' && $request->city == 'all' && $request->p_id == null)) {
            $country = State::all();
            $p_data = Provider::IsAd('0')->with('top_ten', 'featured_ad', 'featured_ad.f_state', 'featured_ad.f_city', 'images', 'gif', 'vis_ad', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city')
                ->get();
            $agent_data = Agent::all();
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
                'provider_data.states',
                'provider_data.cities',
                'provider_data.images',
                'provider_data.online_status',
                'provider_data.plast_login',
                'provider_data.provider',
                'provider_data.gif'
            )->where(['type' => 'provider'])->get();
            $feature = Featured::with('provider_data', 'provider_data.images', 'provider_data.online_status', 'provider_data.plast_login', 'provider_data.provider', 'provider_data.gif')->where(['type' => 'provider'])->get();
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
            )->where(['type' => 'provider'])->get();
            $r_state = 'All';
            $r_city = '';
            return view('agent.booking_provider', compact('p_data','agent_data','top10_a', 'feature_a','visiting_a', 'top10', 'feature', 'visiting_ad', 'country', 'r_state', 'r_city'));
        } elseif (($request->state != null && $request->city == 'all' && $request->p_id == null && $request->state != 'all') || ($request->state != null && $request->city == null && $request->p_id == null && $request->state != 'all')) {
            $country = State::all();
            $p_data = Provider::IsAd('0')->with('top_ten', 'featured_ad', 'featured_ad.f_state', 'featured_ad.f_city', 'images', 'gif', 'vis_ad', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city')
                ->where('state', $request->state)->get();
            $agent_data = Agent::where('state', $request->state)->get();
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
                'provider_data.states',
                'provider_data.cities',
                'provider_data.images',
                'provider_data.online_status',
                'provider_data.plast_login',
                'provider_data.provider',
                'provider_data.gif'
            )->where('state', $request->state)->where(['type' => 'provider'])->get();
            $feature = Featured::with('provider_data', 'provider_data.images', 'provider_data.online_status', 'provider_data.plast_login', 'provider_data.provider', 'provider_data.gif')->where('state', $request->state)->where(['type' => 'provider'])->get();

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
            )->where('state', $request->state)->where(['type' => 'provider'])->get();
            $r_state = 'All';
            $r_city = '';
            return view('agent.booking_provider', compact('p_data','agent_data','top10_a', 'feature_a','visiting_a', 'top10', 'feature', 'visiting_ad', 'country', 'r_state', 'r_city'));
        } elseif (($request->state && $request->city) != null) {
            $country = State::all();
            $p_state = $request->state;
            $p_city = $request->city;
            $p_data = Provider::IsAd('0')->with('top_ten', 'featured_ad', 'featured_ad.f_state', 'featured_ad.f_city', 'images', 'gif', 'vis_ad', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city')
                ->where(['state' => $request->state, 'city' => $request->city])->get();
            $agent_data = Agent::where(['state' => $request->state, 'city' => $request->city])->get();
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
                'provider_data.states',
                'provider_data.cities',
                'provider_data.images',
                'provider_data.online_status',
                'provider_data.plast_login',
                'provider_data.provider',
                'provider_data.gif'
            )->where(['state' => $request->state, 'city' => $request->city])->where(['type' => 'provider'])->get();
            $feature = Featured::with('provider_data', 'provider_data.images', 'provider_data.online_status', 'provider_data.plast_login', 'provider_data.provider', 'provider_data.gif')->where(['state' => $request->state, 'city' => $request->city])->where(['type' => 'provider'])->get();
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
            )->where(['state' => $request->state, 'city' => $request->city])->where(['type' => 'provider'])->get();
            if ($request->state != 'all') {
                $state = State::where(['id' => $request->state])->first();
                $city = City::where(['id' => $request->city])->first();
            }
            $r_state = $request->state == 'all' ? 'All' : $state->name;
            $r_city = $request->city == '' ? 'All' : $city->name;
            return view('agent.booking_provider', compact('p_data','agent_data','top10_a', 'feature_a','visiting_a', 'top10', 'feature', 'visiting_ad', 'country', 'p_state', 'p_city', 'r_state', 'r_city'));
        } else {
            $country = State::all();
            $data = Agent::find(auth()->guard('agent')->id());
            $p_state = $data->state;
            $p_city = $data->city;
            $p_data = Provider::IsAd('0')->with('top_ten', 'featured_ad', 'featured_ad.f_state', 'featured_ad.f_city', 'images', 'gif', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city')
                ->where(['state' => $data->state, 'city' => $data->city])->get();
            $agent_data = Agent::where(['state' => $data->state, 'city' => $data->city])->get();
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
            return view('agent.booking_provider', compact('country','agent_data','top10_a', 'feature_a','visiting_a', 'p_data', 'p_state', 'p_city', 'visiting_ad', 'top10', 'feature', 'r_state', 'r_city'));
        }
    }
    public function agent_alert(Request $request)
    {

        // dd($request->all());
        if ($request->provider_dp == 'agent' || $request->anonymous == 'anonymous') {
            // dd('ok');
            $alerts = DB::table('alerts')->insert([
                'agent_id' => auth()->guard('agent')->user()->id,
                'client_id' => $request->client_id,
                'country_id' => $request->country,
                'state_id' => $request->state,
                'city_id' => $request->city,
                'title' => $request->title,
                'meeting_date' => Carbon::now(),
                'ac_username' => $request->ac_username,
                'alert_type' => $request->alert_type,
                'message' => $request->message,
                'anonymous' => $request->anonymous,
            ]);
            return redirect()->back();
        } else {
            // dd('ok1');
            $alerts = DB::table('alerts')->insert([
                'provider_id' => $request->provider_dp,
                'client_id' => $request->client_id,
                'country_id' => $request->country,
                'state_id' => $request->state,
                'city_id' => $request->city,
                'title' => $request->title,
                'meeting_date' => Carbon::now(),
                'ac_username' => $request->ac_username,
                'alert_type' => $request->alert_type,
                'message' => $request->message,
                'anonymous' => $request->anonymous,

            ]);
            return redirect()->back();
        }
    }
    public function mark_client(Request $request)
    {
        $agentId = auth()->guard('agent')->id();
        $clientId = $request->client_Id;

        if ($request->mark == null) {
            $markClient = DB::table('no_see_client')->updateOrInsert(
                [
                    'agent_id' => $agentId,
                    'client_id' => $clientId
                ],
                [
                    'see_client' => null
                ]
            );
            return response()->json(['message' => 'success']);
        }

        $markStatus = $request->mark == 'Mark as no See' ? 'Yes' : 'No';
        $markClient = DB::table('no_see_client')->updateOrInsert(
            [
                'agent_id' => $agentId,
                'client_id' => $clientId
            ],
            ['see_client' => $markStatus]
        );

        return response()->json(['message' => "success"]);
    }

    public function available_now()
    {
        $data = DB::table('available_now')
            ->leftjoin('cities', 'available_now.city', '=', 'cities.id')
            ->leftjoin('states', 'available_now.state', '=', 'states.id')
            ->leftjoin('providers', 'available_now.provider_id', '=', 'providers.id')
            ->leftjoin('upload_images', 'available_now.provider_id', '=', 'upload_images.Provider_id')
            ->leftjoin('animated_gif', 'available_now.provider_id', '=', 'animated_gif.provider_id')
            ->select('providers.listing as p_name', 'available_now.*', 'cities.name as city', 'states.name as state', 'upload_images.all_images', 'animated_gif.gif_image')->orderBy('id', 'DESC')->get();
        session()->forget('s_id');
        return view('agent.available-now', compact('data'));
    }

    public function  search_available_now(Request $request)
    {
        $s_id = $request->id;
        session(['s_id' => $s_id]);
        if ($s_id != 'all') {
            $data = DB::table('available_now')
                ->leftjoin('cities', 'available_now.city', '=', 'cities.id')
                ->leftjoin('states', 'available_now.state', '=', 'states.id')
                ->leftjoin('providers', 'available_now.provider_id', '=', 'providers.id')
                ->leftjoin('upload_images', 'available_now.provider_id', '=', 'upload_images.Provider_id')
                ->leftjoin('animated_gif', 'available_now.provider_id', '=', 'animated_gif.provider_id')
                ->select('providers.listing as p_name', 'available_now.*', 'cities.name as city', 'states.name as state', 'upload_images.all_images', 'animated_gif.gif_image')->where('available_now.state', $s_id)->orderBy('id', 'DESC')->get();
        } else {
            $data = DB::table('available_now')
                ->leftjoin('cities', 'available_now.city', '=', 'cities.id')
                ->leftjoin('states', 'available_now.state', '=', 'states.id')
                ->leftjoin('providers', 'available_now.provider_id', '=', 'providers.id')
                ->leftjoin('upload_images', 'available_now.provider_id', '=', 'upload_images.Provider_id')
                ->leftjoin('animated_gif', 'available_now.provider_id', '=', 'animated_gif.provider_id')
                ->select('providers.listing as p_name', 'available_now.*', 'cities.name as city', 'states.name as state', 'upload_images.all_images', 'animated_gif.gif_image')->orderBy('id', 'DESC')->get();
        }

        return view('agent.available-now', compact('data'));
    }

    public function p_search_available_now(Request $request)
    {
        $p_id = $request->p_id;
        $availableNow = [];
        $time = null;

        if ($p_id) {
            $availableNow = DB::table('available_now')->where('provider_id', $p_id)->get();

            if ($availableNow->isNotEmpty()) {
                $time = Carbon::parse(TimeZoneController::provider_Timezone($availableNow[0]->updated_at, $p_id))->addHour()->format('H:i A');
            }
        }

        return response()->json([
            'availableNow' => $availableNow,
            'time' => $time,
            'p_id' => $p_id,
        ]);
    }



    public function post_available_now($id)
    {
        $profile = DB::table('upload_images')->where(['provider_id' => $id])->first();
        $country = Country::all();
        $data = Provider::where(['id' => $id])->first();
        return view('agent.post-available-now', compact('country', 'data', 'profile'));
    }

    public function post_available_now2(Request $request)
    {
        // dd($request->all());
        $id = $request->p_id;
        $provider = Provider::find($id);
        $available_today = json_encode($request->available_today);
        $ad_opction = json_encode($request->ad_opction);

        if ($request->amount != null) {
            $donation = '$' . $request->amount . ' for ' . $request->time . ' or $' . $request->amount1 . ' for ' . $request->time1 . ' ' . $request->currency;
        } elseif ($request->donation == 'Entered' && $request->amount == null) {
            $donation = $available_now->donation;
        } else {
            $donation = $request->donation;
        }

        $insert = DB::table('available_now')->insert([
            'provider_id' => $id,
            'agent_id' => auth()->guard('agent')->id(),
            'country' => $request->country,
            'state' => $request->state,
            'city' => $request->city,
            'visiting' => $request->visiting,
            'donation' => $donation,
            'incall' => $request->incall,
            'incall_location' => $request->incallLocation,
            'outcall' => $request->outcall,
            'outcall_location' => $request->outcallLocation,
            'available_today' => $available_today,
            'ad_opction' => $ad_opction,
            'my_website' => $request->my_website,
            'show_photos' => $request->show_photos,
        ]);

        return redirect()->route('agent.available.now')->with('success', 'Available Now Ad Added Successfully');
    }



    public function re_post_available_now($id)
    {
        $profile = DB::table('upload_images')->where(['provider_id' => $id])->first();
        $country = Country::all();
        $data = Provider::where(['id' => $id])->first();
        $available_now = DB::table('available_now')->where(['provider_id' => $id])->first();
        $state = State::where(['country_id' => $available_now->country])->get();
        $city = City::where(['state_id' => $available_now->state])->get();
        return view('agent.re-post-available-now', compact('profile', 'country', 'data', 'available_now', 'state', 'city'));
    }

    public function re_post_available_now2(Request $request)
    {
        // dd($request->all());
        $id = $request->p_id;
        $provider = Provider::find($id);
        $available_today = json_encode($request->available_today);
        $ad_opction = json_encode($request->ad_opction);

        if ($request->amount != null) {
            $donation = '$' . $request->amount . ' for ' . $request->time . ' or $' . $request->amount1 . ' for ' . $request->time1 . ' ' . $request->currency;
        } elseif ($request->donation == 'Entered' && $request->amount == null) {
            $donation = $available_now->donation;
        } else {
            $donation = $request->donation;
        }

        $update = DB::table('available_now')->where('provider_id', $id)->where('agent_id', auth()->guard('agent')->id())->update([
            'provider_id' => $id,
            'agent_id' => auth()->guard('agent')->id(),
            'country' => $request->country,
            'state' => $request->state,
            'city' => $request->city,
            'visiting' => $request->visiting,
            'donation' => $donation,
            'incall' => $request->incall,
            'incall_location' => $request->incallLocation,
            'outcall' => $request->outcall,
            'outcall_location' => $request->outcallLocation,
            'available_today' => $available_today,
            'ad_opction' => $ad_opction,
            'my_website' => $request->my_website,
            'show_photos' => $request->show_photos,
        ]);


        return redirect()->route('agent.available.now')->with('success', 'Available Now Ad Updated Successfully');
    }

    public function delete_avl_now($id)
    {
        $agentId = auth()->guard('agent')->id();
        $delete = DB::table('available_now')->where(['provider_id' => $id, 'agent_id' => $agentId,])->delete();
        return redirect()->route('agent.available.now')->with('success', 'Available Now Ad Deleted Successfully');
    }



    public function available_ad_view()
    {
        return view('agent.available-ad-view');
    }

    public function reviews($p_id = null, $state = null, $city = null)
    {
        if ($p_id != null) {
            $review = Review::with('review_images', 'review_gif', 'review_provider', 'review_client', 'revStates', 'revCities')->where(['status' => 1, 'provider_id' => $p_id])->orderby('id', 'DESC')->get();
            return $review;
        } elseif ($state == 'all' && $city == null) {
            $review = Review::with('review_images', 'review_gif', 'review_provider', 'review_client', 'revStates', 'revCities')->where(['status' => 1])->orderby('id', 'DESC')->get();
            return $review;
        } elseif ($state == 'all' && $city == 'all') {
            $review = Review::with('review_images', 'review_gif', 'review_provider', 'review_client', 'revStates', 'revCities')->where(['status' => 1])->orderby('id', 'DESC')->get();
            return $review;
        } elseif ($state != null && $city == null) {
            $review = Review::with('review_images', 'review_gif', 'review_provider', 'review_client', 'revStates', 'revCities')->where(['status' => 1, 'state' => $state])->orderby('id', 'DESC')->get();
            return $review;
        } elseif ($state != null && $city == 'all') {
            $review = Review::with('review_images', 'review_gif', 'review_provider', 'review_client', 'revStates', 'revCities')->where(['status' => 1, 'state' => $state])->orderby('id', 'DESC')->get();
            return $review;
        } elseif ($state != null && $city != null) {
            $review = Review::with('review_images', 'review_gif', 'review_provider', 'review_client', 'revStates', 'revCities')->where(['status' => 1, 'state' => $state, 'city' => $city])->orderby('id', 'DESC')->get();
            return $review;
        }
    }

    public function myAlert()
    {
        $agentId = auth()->guard('agent')->user()->id;
        $alerts_P = Alert::whereHas('providerWithAgent') // Ensures the provider has a non-null agent_id
            ->latest()
            ->get();
        $alerts_A = Alert::where(['agent_id' => auth()->guard('agent')->id()])
            ->latest()
            ->get();
        $combinedAlerts = collect($alerts_P)->merge($alerts_A);

        // Optionally, sort the combined collection by the latest 'created_at'
        $sortedAlerts = $combinedAlerts->sortByDesc('created_at');
        // dd($alerts_P, $alerts_A, $sortedAlerts);
        return view('agent.my-alert', compact('sortedAlerts'));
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

    public function agent_search_review(Request $request)
    {
        $var = $this->reviews($request->p_id, $request->state, $request->city);
        return response()->json($var, 200);
    }

    public function agent_vip_upgarde(Request $request)
    {
        $login_id = auth()->guard('agent')->id();
        $agent = Agent::find($login_id);
        $upgrade = Upgrade_Pricing::where(['city' => $agent->city])->first();
        if ($upgrade == null) {
            $price = DB::table('other_upgrades_pricing')->first();
        } else {
            $price = Upgrade_Pricing::where(['city' => $agent->city])->first();
        }
        $total_points = DB::table('agent_points_table')->where('agent_id', $login_id)->first();
        return view('agent.agent-vip_upgrade', compact('total_points','price'));
    }
    public function agent_vip_upgarde1(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('agent')->id();
        // dd($login_id);
        $provider = Agent::where(['id'=> $login_id])->update(['vip_upgrade' => Carbon::now()->addMonths(1)]);
        $points = DB::table('agent_points_table')->where('agent_id', $login_id)->first();
        $points_update = DB::table('agent_points_table')->where('agent_id', $login_id)->update(['points' => $points->points - $request->premium]);
        $points_his = DB::table('agent_points_history')->insert([
            'agent_id' => $login_id, 'total_points' => $points->points - $request->premium,
            'description' => $request->premium.' points deducted for premium agent upgrade', 'deducted' => $request->premium
        ]);
        return redirect()->route('agent.dashboard');
    }

    public function agent_vip_upgarde_remove()
    {
        $login_id = auth()->guard('agent')->id();
        $provider = Agent::where('id', $login_id)->update(['vip_upgrade' => NULL, 'vip_auto_renew' => 'off']);
        return redirect()->back();
    }

    public function agent_ad_renew_on_off(Request $req)
    {
        // dd($req->all());
        $login_id = auth()->guard('agent')->id();
        $type='';
        if ($req->type == "vip") {
            $data = Agent::find($login_id);
            $type = $req->type;
            // dd($data,$type);
        } 
        // else {
        //     $data = DB::table('feature_ad')->where(['provider_id' => $login_id])->first();
        //     $type = "fea_ad";
        //     // dd($data,$type);
        // }
        return view('agent.ad_auto_renew', compact('data', 'type'));
    }
}
