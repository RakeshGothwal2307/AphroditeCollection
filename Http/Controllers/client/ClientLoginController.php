<?php

namespace App\Http\Controllers\client;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Session;
use Mail;

use Illuminate\Support\Facades\DB;
use App\Models\Country;
use App\Models\State;
use App\Models\City;
use App\Models\{Client, Provider, Defaultview, Top10, Featured, Visiting, Review, ClientProfile, Requestok,Agent};
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\File;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Auth;

class ClientLoginController extends Controller
{
    public function index()
    {
        // if (Auth::guard('member')->check()) {
        //     return redirect()->route('client.dashbord');
        // }
        // if (Auth::guard('provider')->check()) {
        //     return redirect()->route('provider.dashboard');
        // }

        return view('index');
    }

    public function client_login(Request $request)
    {
        //    dd($request->all());
        $country = Country::all();
        if ($request->p_id != null) {
            $p_id = Provider::with('images', 'online_status', 'plast_login', 'plast_login', 'request_ok', 'states', 'cities')->where(['listing' => $request->p_id, 'profile_view' => 'Public'])->get();
            $visiting = Visiting::where('provider_id', $request->p_id)->get();
            return view('client.auth.client-login', compact('p_id', 'country', 'visiting'));
        }
        if (($request->country == "all_country" && $request->state == null && $request->city == null) || ($request->country == "all_country" && $request->state == "all_state" && $request->city == null) ||
            ($request->country == "all_country" && $request->state == "all_state" && $request->city == "all_city")
        ) {
            // dd('ok');
            $p_id = Provider::with('countries', 'states', 'cities')->where(['profile_view' => 'Public'])->get();
            // dd($p_id);
            $visiting = Visiting::where(['type' => 'provider'])->get();
            $agent_data = Agent::IsAd('0')->where(['profile_view' => 'Public'])->get();
            $visiting_a = Visiting::with('agent_data', 'agent_data.a_images', 'agent_data.online_status_a', 'agent_data.a_gif')
                ->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->get();
            // dd($agent_data, $visiting_a);
            return view('client.auth.client-login', compact('country', 'p_id', 'visiting', 'visiting_a', 'agent_data'));
        } elseif (($request->country != null && $request->state == null && $request->city == null) ||
            ($request->country != null && $request->state == "all_state" && $request->city == null) ||
            ($request->country != null && $request->state == "all_state" && $request->city == "all_city")
        ) {
            $p_id = Provider::where(['country' => $request->country, 'profile_view' => 'Public'])->with('countries', 'states', 'cities')->get();
            // dd($p_id);
            $visiting = Visiting::where(['country' => $request->country])->where(['type' => 'provider'])->get();
            $agent_data = Agent::IsAd('0')->where(['country' => $request->country])->where(['profile_view' => 'Public'])->get();

            $visiting_a = Visiting::with('agent_data', 'agent_data.a_images', 'agent_data.online_status_a', 'agent_data.a_gif')
                ->where(['country' => $request->country])->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->get();
            return view('client.auth.client-login', compact('country', 'p_id', 'visiting', 'visiting_a', 'agent_data'));
        } elseif (($request->country != null && $request->state != null && $request->city == "all_city") ||
            ($request->country != null && $request->state != null && $request->city == null)
        ) {
            $p_id = Provider::where(['country' => $request->country, 'state' => $request->state, 'profile_view' => 'Public'])->with('countries', 'states', 'cities')->get();
            $visiting = Visiting::where(['country' => $request->country, 'state' => $request->state])->where(['type' => 'provider'])->get();
            $visiting_a = Visiting::with('agent_data', 'agent_data.a_images', 'agent_data.online_status_a', 'agent_data.a_gif')
                ->where(['country' => $request->country, 'state' => $request->state])->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->get();
            $agent_data = Agent::IsAd('0')->where(['country' => $request->country, 'state' => $request->state])->where(['profile_view' => 'Public'])->get();

            return view('client.auth.client-login', compact('country', 'p_id', 'visiting', 'visiting_a', 'agent_data'));
        } elseif (($request->country != null && $request->state != null && $request->city != null)) {
            $p_id = Provider::where(['country' => $request->country, 'state' => $request->state, 'city' => $request->city, 'profile_view' => 'Public'])->with('countries', 'states', 'cities')->get();
            $visiting = Visiting::where(['country' => $request->country, 'state' => $request->state, 'city' => $request->city])->where(['type' => 'provider'])->get();
            $visiting_a = Visiting::with('agent_data', 'agent_data.a_images', 'agent_data.online_status_a', 'agent_data.a_gif')
                ->where(['country' => $request->country, 'state' => $request->state, 'city' => $request->city])->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->get();
            $agent_data = Agent::IsAd('0')->where(['country' => $request->country, 'state' => $request->state, 'city' => $request->city])->where(['profile_view' => 'Public'])->get();

            return view('client.auth.client-login', compact('country', 'p_id', 'visiting', 'visiting_a', 'agent_data'));
        }

        $country = Country::all();
        return view('client.auth.client-login', compact('country'));
    }

    public function provider_preview_public(Request $request)
    {
        // dd($request->all());
        $login_id = $request->id;
        // dd($id);
        $data = Provider::with('vis_ad', 'vis_ad.v_city')->find($login_id);
        // dd($data);
        $country = Country::find($data->country);
        $state = State::find($data->state);
        $city = City::find($data->city);
        $profile = DB::table('upload_images')->where(['provider_id' => $login_id])->first();
        $provider_online = DB::table('provider_online_status')->where(['provider_id' => $login_id])->first();
        $okay = DB::table('request_ok_client')->where(['provider_id' => $login_id])->get();
        $last_login = DB::table('last_login')->where('provider_id', $request->id)->first();
        $review = Review::with('review_client')->where(['status' => 1, 'provider_id' => $request->id])->get();

        return view('provider.provider_preview', compact('data', 'country', 'state', 'review', 'city', 'profile', 'last_login', 'provider_online', 'okay'));
    }

    public function client_registration_terms(Request $request)
    {
        if ($request->has('referel_id')) {
            Session::put('ref_id', $request->referel_id);
            Session::put('invite_id', $request->invite_id);
        }
        if ($request->has('p_referel_id')) {
            Session::put('p_ref_id', $request->p_referel_id);
            Session::put('invite_id', $request->invite_id);
        }
        if ($request->has('a_referel_id')) {
            Session::put('a_ref_id', $request->a_referel_id);
            Session::put('invite_id', $request->invite_id);
        }
        return view('client.auth.client-registration-terms');
    }


    public function client_registration_1()
    {
        $country = Country::all();
        $states = State::all();
        $cities = City::all();
        return view('client.auth.client-registration-1', compact('country', 'states', 'cities'));
    }

    public function client_registration_2()
    {

        return view('client.auth.client-registration-2');
    }

    public function client_registration_3()
    {
        return view('client.auth.client-registration-3');
    }

    public function client_registration_second_3()
    {
        return view('client.auth.client-registration-second-3');
    }

    public function fetchState(Request $request)
    {
        $data['states'] = State::where("country_id", $request->country_id)
            ->get(["name", "id"]);
        return response()->json($data);
    }

    public function fetchCity(Request $request)
    {
        $data['cities'] = City::where("state_id", $request->state_id)
            ->get(["name", "id"]);
        return response()->json($data);
    }

    public function client_payment(Request $request)
    {

        if ($request->plan_type == '6 Month Membership - $99 USD') {
            $var = DB::table('client_membership')->insert(['plan_details' => $request->plan_type, 'client_id' => $request->client_id, 'plan_amount' => '99', 'starts_on' => Carbon::now(), 'ends_on' => Carbon::now()->addMonth(6)]);
            $status_update = Client::where(['id' => $request->client_id])->update(['payment_status' => '1']);
            return redirect('/');
        } else {
            $var = DB::table('client_membership')->insert(['plan_details' => $request->plan_type, 'client_id' => $request->client_id, 'plan_amount' => '149', 'starts_on' => Carbon::now(), 'ends_on' => Carbon::now()->addYear(1)]);
            $status_update = Client::where(['id' => $request->client_id])->update(['payment_status' => '1']);
            return redirect('/');
        }
    }

    public function client_purchase_point()
    {
        $points = DB::table('client_points_table')->where(
            'client_id',
            auth()
                ->guard('member')
                ->id()
        )->get();
        $point_history = DB::table('client_points_history')->where(['client_id' => auth()->guard('member')->id()])->orderBy('id', 'DESC')->get();
        // dd($point_history);
        return view('client.client-purchase-points', compact('points', 'point_history'));
    }


    public function client_purchase_point2_post(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('member')->id();
        $total_points = DB::table('client_points_table')->where(['client_id' => $login_id])->first();
        $update_points = DB::table('client_points_table')->where(['client_id' => $login_id])->update(['points' => $request->points + $total_points->points]);

        $insert_points = DB::table('client_points_history')->insert(
            [
                'client_id' => $login_id,
                'total_points' => $request->points + $total_points->points,
                'description' => 'Purchased Points using Bitcoin',
                'added' => $request->points,
            ]
        );
        // dd($update_points);
        return redirect()->route('client.dashbord')->with('pay_message', ' We’re glad to inform you that we have confirmed your payment. Thank you!');
    }

    public function client_go_to_payment_opction(Request $request)
    {
        if ($request->point == 0) {
            return redirect()->back()->with('message', 'Please Fill the Amount.');
        } elseif ($request->point <= 19) {
            return redirect()->back()->with('message', 'Please Purchase minimum $20 dollers points.');
        } elseif ($request->point >= 20 && $request->point <= 300) {
            $amount = $request->point;
            $points = $request->point;
            $total_points = $request->total_points;
            return view('client.purchase-points2', compact('amount', 'points', 'total_points'));
        } elseif ($request->point >= 301 && $request->point <= 700) {
            $points = $request->point * 10 / 100;
            $points = $points + $request->point;
            $amount = $request->point;
            $total_points = $request->total_points;
            return view('client.purchase-points2', compact('amount', 'points', 'total_points'));
        } elseif ($request->point >= 701 && $request->point <= 1000) {
            $points = $request->point * 15 / 100;
            $points = $points + $request->point;
            $amount = $request->point;
            $total_points = $request->total_points;
            return view('client.purchase-points2', compact('amount', 'points', 'total_points'));
        } elseif ($request->point >= 1001 && $request->point <= 1200) {
            $points = $request->point * 20 / 100;
            $points = $points + $request->point;
            $amount = $request->point;
            $total_points = $request->total_points;
            return view('client.purchase-points2', compact('amount', 'points', 'total_points'));
        } elseif ($request->point >= 1201 && $request->point <= 2500) {
            $points = $request->point * 25 / 100;
            $points = $points + $request->point;
            $amount = $request->point;
            $total_points = $request->total_points;
            return view('client.purchase-points2', compact('amount', 'points', 'total_points'));
        } elseif ($request->point >= 2501) {
            return redirect()->back()->with('message', 'Sorry, You can Purchase maximum $2500 dollers points.');
        }
    }

    public function insert_client_registration_1(Request $request)
    {

        Session::put([

            'fullname' => $request->fname,
            'dob' => $request->dob,
            'bcity' => $request->bcity,
            'r_id' => $request->r_id,
            'password' => $request->password,
            'cpassword' => $request->cpassword,
            's_que' => $request->s_que,
            's_ans' => $request->s_ans,
            's_que2' => $request->s_que2,
            's_ans2' => $request->s_ans2,
            'location' => $request->location,
            'states' => $request->states,
            'city' => $request->city,
            'time_zone' => $request->time_zone,
            'email' => $request->email,

        ]);
        $request->validate([
            'fname' => 'required',
            'password' => 'required',
            'cpassword' => 'required|same:password'
        ]);

        return redirect()->route('client-registration-2');
    }
    public function insert_client_registration_2(Request $request)
    {

        $random = rand(10000, 100000);
        if ($pic_id = $request->file('pic_id')) {
            $file1 = $random . "1" . "." . $pic_id->getClientOriginalExtension();
            $pic_id->storeAs('/client-images', $file1);
        } else {

            $file1 = Session::get('pic_id');
        }
        if ($buss_card = $request->file('buss_card')) {
            $file2 = $random . "2" . "." . $buss_card->getClientOriginalExtension();
            $buss_card->storeAs('/client-images', $file2);
        } else {
            $file2 = Session::get('buss_card');
        }
        if (Session::has('p_ref_id')) {
            $provider_id = Session::get('p_ref_id');
            $search_1 = $request->ref_search_1;
        } else {
            $search_1 = $request->search_1;
            $provider_id = $request->provider_id;
        }

        Session::put([
            'search_1' => $search_1,
            'provider_id' => $provider_id,
            'handle1' => $request->handle1,
            'web_address1' => $request->web_address1,
            'handle2' => $request->handle2,
            'web_address2' => $request->web_address2,
            'handle_screening' => $request->handle_screening,
            'fname2' => $request->fname2,
            'lname' => $request->lname,
            'cell_phone' => $request->cell_phone,
            'call_time' => $request->call_time,
            'pic_id' => $file1,
            'emp_name' => $request->emp_name,
            'web_site' => $request->web_site,
            'emp_city' => $request->emp_city,
            'emp_state' => $request->emp_state,
            'main_office_no' => $request->main_office_no,
            'direct_office_no' => $request->direct_office_no,
            'area' => $request->area,
            'buss_card' => $file2,
            'call_time2' => $request->call_time2,
            'add_info1' => $request->add_info1,
            'add_info2' => $request->add_info2,
        ]);
        return redirect()->route('client-registration-3');
    }
    public function search_provider1(Request $request)
    {
        $var = Provider::where(['email' => $request->search_provider])->orwhere(['fname' => $request->search_provider])->first();
        Session::put(['search_provider_1' => $var]);
        return view('client.auth.client-registration-2');
    }

    public function search_provider2(Request $request)
    {
        $var = Provider::where(['email' => $request->search_provider])->orwhere(['fname' => $request->search_provider])->get();
        Session::put(['search_provider_2' => $var]);
        return view('client.auth.client-registration-3');
    }

    public function insert_client_registration_3(Request $request)
    {
        // dd($request->all());
        // dd('ok');
        Session::put([

            'search_provider_1' => session()->has('provider_id') ? session()->get('provider_id') : $request->search_provider_1,
            'radio' => $request->radio,
            'radio1' => $request->radio1,
            'provider_meet_1' => $request->provider_meet_1,
            'visit_date_1' => $request->visit_date_1,
            'discreet_details_1' => $request->discreet_details_1,
            'notes_1' => $request->notes_1,
            'search_provider_2' => $request->search_provider_2,
            'radio2' => $request->radio2,
            'radio3' => $request->radio3,
            'provider_meet_2' => $request->provider_meet_2,
            'visit_date_2' => $request->visit_date_2,
            'discreet_details_2' => $request->discreet_details_2,
            'notes_2' => $request->notes_2_,
            'search_provider_3' => $request->search_provider_3,
            'radio4' => $request->radio4,
            'radio5' => $request->radio5,
            'provider_meet_3' => $request->provider_meet_3,
            'visit_date_3' => $request->visit_date_3,
            'discreet_details_3' => $request->discreet_details_3,
            'notes_3' => $request->notes_3_,
        ]);
        return redirect()->route('client-registration-second-3');
    }
    public function insert_client_registration_second_3()
    {


        $data = [
            'fullname' => session()->get('fullname'),
            'dob' => session()->get('dob'),
            'bcity' => session()->get('bcity'),
            'r_id' => session()->get('r_id'),
            'password' => Hash::make(session()->get('password')),
            'cpassword' => Hash::make(session()->get('cpassword')),
            's_que' => session()->get('s_que'),
            's_ans' => session()->get('s_ans'),
            's_que2' => session()->get('s_que2'),
            's_ans2' => session()->get('s_ans2'),
            'location' => session()->get('location'),
            'states' => session()->get('states'),
            'city' => session()->get('city'),
            'time_zone' => session()->get('time_zone'),
            'email' => session()->get('email'),
            'provider_id' => session()->get('provider_id'),
            'handle1' => session()->get('handle1'),
            'web_address1' => session()->get('web_address1'),
            'handle2' => session()->get('handle2'),
            'web_address2' => session()->get('web_address2'),
            'handle_screening' => session()->get('handle_screening'),
            'fname2' => session()->get('fname2'),
            'lname' => session()->get('lname'),
            'cell_phone' => session()->get('cell_phone'),
            'call_time' => session()->get('call_time'),
            'pic_id' => session()->get('pic_id'),
            'emp_name' => session()->get('emp_name'),
            'web_site' => session()->get('web_site'),
            'emp_city' => session()->get('emp_city'),
            'emp_state' => session()->get('emp_state'),
            'main_office_no' => session()->get('main_office_no'),
            'direct_office_no' => session()->get('direct_office_no'),
            'area' => session()->get('area'),
            'buss_card' => session()->get('buss_card'),
            'call_time2' => session()->get('call_time2'),
            'add_info1' => session()->get('add_info1'),
            'add_info2' => session()->get('add_info2'),
            'search_provider_1' => session()->get('search_provider_1'),
            'radio' => session()->get('radio'),
            'radio1' => session()->get('radio1'),
            'provider_meet_1' => session()->get('provider_meet_1'),
            'visit_date_1' => session()->get('visit_date_1'),
            'discreet_details_1' => session()->get('discreet_details_1'),
            'notes_1' => session()->get('notes_1'),
            'search_provider_2' => session()->get('search_provider_2'),
            'radio2' => session()->get('radio2'),
            'radio3' => session()->get('radio3'),
            'provider_meet_2' => session()->get('provider_meet_2'),
            'visit_date_2' => session()->get('visit_date_2'),
            'discreet_details_2' => session()->get('discreet_details_2'),
            'notes_2' => session()->get('notes_2'),
            'search_provider_3' => session()->get('search_provider_3'),
            'radio4' => session()->get('radio4'),
            'radio5' => session()->get('radio5'),
            'provider_meet_3' => session()->get('provider_meet_3'),
            'visit_date_3' => session()->get('visit_date_3'),
            'discreet_details_3' => session()->get('discreet_details_3'),
            'notes_3' => session()->get('notes_3'),
            // 'client_expiration' => Carbon::now()->subDays(1)->format('Y-m-d'),
        ];
        // dd($data);
        $var = Client::create($data);
        // dd($var);
        if ($var) {
            $path = Storage::disk('public')->makeDirectory('/client-images/' . $var->id);
            $client_id = DB::table('client_images')->insert(['client_id' => $var->id]);
            if (Session::has('ref_id')) {
                $refrel_id = Client::where(['id' => $var->id])->update(['ref_id' => Session::get('ref_id'), 'invite_id' => Session::get('invite_id')]);
                $client_invitation = DB::table('client_invitation')->where('id', Session::get('invite_id'))->update(['register_client_id' => $var->id]);
            }
            if (Session::has('p_ref_id')) {
                $refrel_id = Client::where(['id' => $var->id])->update(['p_ref_id' => Session::get('p_ref_id'), 'invite_id' => Session::get('invite_id')]);
                $client_invitation = DB::table('provider_client_invitation')->where('id', Session::get('invite_id'))->update(['register_client_id' => $var->id]);
            }
            if (Session::has('a_ref_id')) {
                $refrel_id = Client::where(['id' => $var->id])->update(['a_ref_id' => Session::get('a_ref_id'), 'invite_id' => Session::get('invite_id')]);
                $client_invitation = DB::table('agent_invitation')->where('id', Session::get('invite_id'))->update(['register_client_id' => $var->id]);
            }
            Session::forget('ref_id');
            Session::forget('p_ref_id');
            Session::forget('a_ref_id');
            Session::forget('invite_id');
            $status_update = Client::where(['id' => $var->id])->update(['client_expiration' => Carbon::now()->subDays(1)]);
            $login_id = DB::table('client_last_login')->insert(['client_id' => $var->id]);
            $client_points = DB::table('client_points_table')->insert(['client_id' => $var->id]);
            $mesaage_setting = DB::table('client_messaging_system')->insert(['client_id' => $var->id, 'time_zone' => session()->get('time_zone')]);
            $var_Default_View = DB::table('client_default_view')->insert(['client_id' => $var->id, 'states' => session()->get('states'), 'city' => session()->get('city')]);
            $dis_ads = DB::table('ads_display_area')->insert(['client_id' => $var->id]);
            $client_profile = ClientProfile::insert(['client_id' => $var->id]);

            $data = array('name' => $var->fullname);
            //dd($data);
            Mail::send(['text' => 'client-register-email'], $data, function ($message) use ($var) {
                $message->to($var->email)->subject('Aphrodite Collection New Client Account Confirmation Email');
                $message->from('admin@gmail.com');
            });

            return redirect('client-registration-4/' . $var->id);
        }
    }

    public function client_registration_4($id)
    {
        return view('client.auth.client_registration_4', ['id' => $id]);
    }

    public function client_dashbord()
    {
        $auth_id = auth()->guard('member')->id();
        $data = Client::with('client_last_login')->find($auth_id);

        if (Carbon::parse($data->client_expiration)->format('Y-m-d H:i:s') <= Carbon::now()->setTimezone($data->time_zone)->format('Y-m-d H:i:s')) {
            $var = Client::with('client_last_login')->find($auth_id);
            $total_point = DB::table('client_points_table')->where(['client_id' => $auth_id])->first();
            return view('client.client-registration-renew', compact('var', 'total_point'));
        } else {
            $country = State::all();
            $var = DB::table('block_favourite_provider')->where(['client_id' => $auth_id, 'block' => 1])->get();
            $var2 = DB::table('block_favourite_provider')->where(['client_id' => $auth_id, 'favrouite' => 1])->get();
            $var3 = DB::table('block_favourite_provider')->where(['client_id' => $auth_id, 'excluded' => 1])->get();
            $review = DB::table('client_review')->where(['client_id' => $auth_id, 'status' => 1])->orderby('id', 'DESC')->get();
            $ok = Requestok::where(['client_id' => $auth_id])->where('pro_okay_date', '!=', null)->get();
            $data2 = Defaultview::with('state', 'cities')->where(['client_id' => auth()->guard('member')->id()])->get();
            $alerts = DB::table('alerts')->where(['client_id' => $auth_id])->count();
            $id_data = ClientProfile::where(['client_id' => auth()->guard('member')->id()])->first();
            // dd($id_data);
            if ($data->client_profile_status == 0) {
                $var = Client::find(auth()->guard('member')->id());
                $data = ClientProfile::where('client_id', auth()->guard('member')->id())->first();
                $c_profile = Client::with('client_last_login')->find($var->id);
                return view('client.update-yo-ac-profile', compact('var', 'data', 'c_profile'));
            } else {

                if (count($data2) != 0) {
                    foreach ($data2 as $i) {
                        $state_arr[] = $i->states;
                        $city_arr[] = $i->city;
                    }
                    $provider_data = Provider::with('top_ten')->whereIn('state', $state_arr)->whereIn('city', $city_arr)->get();
                    return view('client.client_dashbord', compact('country', 'data', 'var', 'var2', 'var3', 'ok', 'provider_data', 'review', 'alerts'));
                } else {
                    $provider_data = Provider::with('top_ten')->where(['state' => $data->states, 'city' => $data->city])->get();
                    return view('client.client_dashbord', compact('country', 'data', 'var', 'var2', 'var3', 'ok', 'provider_data', 'review', 'alerts'));
                }
            }
        }
    }

    public function reviews($p_id = null, $state = null, $city = null)
    {
        if ($p_id != null) {
            $review = Review::with('review_images', 'review_gif', 'review_provider','a_review_images', 'a_review_gif', 'review_agent', 'review_client', 'revStates', 'revCities')->where(['status' => 1, 'provider_id' => $p_id])->orderby('id', 'DESC')->get();
            return $review;
        } elseif ($state == 'all' && $city == null) {
            $review = Review::with('review_images', 'review_gif', 'review_provider','a_review_images', 'a_review_gif', 'review_agent', 'review_client', 'revStates', 'revCities')->where(['status' => 1])->orderby('id', 'DESC')->get();
            return $review;
        } elseif ($state == 'all' && $city == 'all') {
            $review = Review::with('review_images', 'review_gif', 'review_provider','a_review_images', 'a_review_gif', 'review_agent', 'review_client', 'revStates', 'revCities')->where(['status' => 1])->orderby('id', 'DESC')->get();
            return $review;
        } elseif ($state != null && $city == null) {
            $review = Review::with('review_images', 'review_gif', 'review_provider','a_review_images', 'a_review_gif', 'review_agent', 'review_client', 'revStates', 'revCities')->where(['status' => 1, 'state' => $state])->orderby('id', 'DESC')->get();
            return $review;
        } elseif ($state != null && $city == 'all') {
            $review = Review::with('review_images', 'review_gif', 'review_provider','a_review_images', 'a_review_gif', 'review_agent', 'review_client', 'revStates', 'revCities')->where(['status' => 1, 'state' => $state])->orderby('id', 'DESC')->get();
            return $review;
        } elseif ($state != null && $city != null) {
            $review = Review::with('review_images', 'review_gif', 'review_provider','a_review_images', 'a_review_gif', 'review_agent', 'review_client', 'revStates', 'revCities')->where(['status' => 1, 'state' => $state, 'city' => $city])->orderby('id', 'DESC')->get();
            return $review;
        }
    }

    public function search_review(Request $request)
    {
        $var = $this->reviews($request->p_id, $request->state, $request->city);
        // dd($var);
        return response()->json($var, 200);
    }

    public function provider_search(Request $request)
    {
        // dd($request->all());
        $data = Provider::with('images', 'cities')->where('listing', 'LIKE', "%{$request->input('query')}%")->orWhere('email', 'LIKE', "%{$request->input('query')}%")->orWhere('mob_no', 'LIKE', "%{$request->input('query')}%")->get();
        return response()->json($data);
    }

    public function gift_search_provider(Request $request)
    {
        // dd($request->all());
        $data = Provider::with('images', 'cities', 'states')->where('listing', 'LIKE', "%{$request->input('query')}%")->orWhere('email', 'LIKE', "%{$request->input('query')}%")->orWhere('id', 'LIKE', "%{$request->input('query')}%")->get();
        return response()->json($data);
    }

    public static function providername($id)
    {
        $p_data = Provider::find($id);
        return $p_data;
    }
}
