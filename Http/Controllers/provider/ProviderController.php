<?php

namespace App\Http\Controllers\provider;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Session;
use App\Mail\Providers;
use Illuminate\Support\Facades\Mail;
use App\Models\Provider;
use App\Models\Client;
use App\Models\Agent;
use App\Models\Country;
use App\Models\State;
use App\Models\City;
use App\Models\{AnimatedGif, ClientProfile, Upgrade_Pricing, Notes, Visiting, Requestok, Review, blockfavrouiteProvider};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use App\Helpers\Helper;
use Illuminate\Support\Facades\Storage;






class ProviderController extends Controller
{

    public function login()
    {
        // if (Auth::guard('member')->check()) {
        //     return redirect()->route('client.dashbord');
        // }
        // if (Auth::guard('provider')->check()) {
        //     return redirect()->route('provider.dashboard');
        // }
        return view('provider.provider_auth.escort_options');
    }

    public function reset_pass_view()
    {
        return view('provider.provider_auth.reset_pass');
    }

    public function reset_pass(Request $request)
    {
        $providerData = Provider::where('email', $request->username)->first();
        if ($providerData) {
            Mail::to($request->username)->send(new Providers($providerData));
            return view('admin_reset_pass');
        } else {
            return redirect()->route('provider.login')->with('message', 'Email not found');
        }
    }

    public function provider_agent_preview($id)
    {
        // dd($id);
        $agent_data = Agent::find($id);
        $provider_data = Provider::where(['agent_id' => $id, 'visibility_ad' => 0])->get();
        foreach ($provider_data as $i) {
            $upload_image = DB::table('upload_images')->where(['provider_id' => $i->id])->first();
            if ($upload_image->all_images != null) {
                $img[] = $upload_image;
            }
        }
        $agent_image = DB::table('agent_upload_images')->where(['agent_id' => $id])->first();
        return view('provider.agent-preview', compact('agent_data', 'provider_data', 'img', 'agent_image'));
    }

    public function termcond()
    {
        return view('provider.provider_auth.escort_application');
    }
    public function actype()
    {
        return view('provider.provider_auth.escort_account_type');
    }

    public function terms_conditions(Request $request)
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
        return view('provider.provider_auth.terms_cond');
    }

    public function independent_escort_registrationstp3()
    {
        return view('provider.provider_auth.independent_escort_registrationstp3');
    }

    public function escort_upload_images($id = null)
    {
        return view('provider.provider_auth.upload_images', compact('id'));
    }
    public function dashboard()
    {
        $data = auth()->guard('provider')->id();
        $client_refe = Client::all();
        //     $last_client_ref=Client::whereIn('id',[124])->where(function($query){
        //         $query->where('search1_pro_status','=',0)->orwhere('search2_pro_status','=',0)->orwhere('search3_pro_status','=',0);
        //   })->get();
        $client_ref = [];
        foreach ($client_refe as $key => $i) {
            if ($i->search_provider_1 == $data && $i->search1_pro_status == 0) {
                $client_ref[] = $i;
            } elseif ($i->search_provider_2 == $data && $i->search2_pro_status == 0) {
                $client_ref[] = $i;
            } elseif ($i->search_provider_3 == $data && $i->search3_pro_status == 0) {
                $client_ref[] = $i;
            }
        }

        $data2 = Provider::find($data);
        $country = Country::find($data2->country);
        $state = State::find($data2->state);
        $city = City::find($data2->city);
        $profile = DB::table('upload_images')->where(['provider_id' => $data])->get();
        $gif_upgrade = DB::table('animated_gif')->where(['provider_id' => $data])->first();
        $visiting_ad = Visiting::where('provider_id', $data)->where('provider_id', $data)->with('v_top_10', 'v_feature_ad', 'v_city', 'v_state', 'total_v_feature_ad', 'total_v_top_10', 'v_upgrade_price')->get();
        $other_price = DB::table('other_upgrades_pricing')->first();
        $gif_use_images = AnimatedGif::where(['provider_id' => $data])->first();
        $total_gif_img = DB::table('gifimages')->get();
        $total_top10 = DB::table('top10_placement')->where(['city' => $data2->city])->get();
        $total_featured_ad = DB::table('feature_ad')->where(['city' => $data2->city])->get();
        $feature_ad = DB::table('feature_ad')->where(['city' => $data2->city, 'state' => $data2->state, 'provider_id' => $data])->first();
        $top10 = DB::table('top10_placement')->where(['city' => $data2->city, 'state' => $data2->state, 'provider_id' => $data])->first();
        $all_provider = Provider::where(['active_status' => 1, 'status' => 1])->get();
        $provider_online = DB::table('provider_online_status')->get()->count();
        $all_client = Client::where(['active_status' => 1, 'status' => 1])->get();
        $client_online = DB::table('client_online_status')->get()->count();
        $providers = Provider::where(['status' => 1])->get();
        $all_providers = count($providers);
        $clients = Client::where(['status' => 1])->get();
        $all_clients = count($clients);
        $upgrade = Upgrade_Pricing::where(['city' => $city->id])->first();
        if ($upgrade != null) {
            $price = Upgrade_Pricing::where(['city' => $city->id])->first();
        } else {
            $price = DB::table('other_upgrades_pricing')->first();
        }
        $reviewState = State::all();
        $request_ok = Requestok::with('client_data')->where(['provider_id' => $data, 'status' => 0])->where('need_more_info', '!=', 1)->get();
        $update_request_ok = Requestok::with('client_data')->where(['provider_id' => $data, 'status' => 2])->get();
        $okays = DB::table('request_ok_client')->where('provider_id', $data)->count();
        // dd($request_ok);
        return view('provider.dashboard', compact(
            'client_ref',
            'data2',
            'feature_ad',
            'top10',
            'profile',
            'country',
            'state',
            'city',
            'gif_upgrade',
            'visiting_ad',
            'gif_use_images',
            'provider_online',
            'client_online',
            'all_providers',
            'all_clients',
            'price',
            'total_featured_ad',
            'total_top10',
            'total_gif_img',
            'other_price',
            'request_ok',
            'update_request_ok',
            'client_ref',
            'okays',
            'reviewState',
        ));
    }

    public function visiting_ad_enable(Request $request)
    {
        $login_id = auth()->guard('provider')->id();
        $provider = Provider::where('id', $login_id)->update(['visibility_ad' => $request->type]);
        return response()->json(['provider' => $provider]);
    }

    public function view_request(Request $request)
    {
        $request_ok = Requestok::with('client_data', 'provider_data', 'client_data.cities', 'client_data.state')->where(['id' => $request->id])->first();
        // dd($request_ok);
        return view('provider.view_request', compact('request_ok'));
    }

    public function need_more_info(Request $request)
    {
        $request_ok = Requestok::where(['id' => $request->id])->first();
        $client = Client::find($request_ok->client_id);
        $provider = Provider::find($request_ok->provider_id);
        $data = array('p_id' => $provider->id, 'c_id' => $client->id);
        Mail::send(['text' => 'need-more-info'], $data, function ($message) use ($request, $provider, $client) {
            $message->to($provider->email)->subject('Request Okay ( Need More Info )');
            $message->from($client->email);
        });
        $request_ok = Requestok::where(['id' => $request->id])->update(['need_more_info' => 1]);

        return redirect()->route('provider.dashboard')->with('message', 'Mail send Successfully');
    }

    public function reference_view_request(Request $request)
    {
        // dd($request->all());
        $client = Client::with('state', 'cities')->where(['id' => $request->id])->first();
        $provider = Provider::find(auth()->guard('provider')->id());
        // dd($client);
        if ($client->search_provider_1 == $provider->id) {
            $ref = [
                'provider_id' => $provider->listing,
                'met_provider_radio' => $client->radio,
                'session_provider_radio' => $client->radio1,
                'met_date' => $client->visit_date_1,
                'met_location' => $client->provider_meet_1,
                'spark_memory' => $client->discreet_details_1,
                'mess' => $client->notes_1,
            ];
        } elseif ($client->search_provider_2 == $provider->id) {
            $ref = [
                'provider_id' => $provider->listing,
                'met_provider_radio' => $client->radio2,
                'session_provider_radio' => $client->radio3,
                'met_date' => $client->visit_date_2,
                'met_location' => $client->provider_meet_2,
                'spark_memory' => $client->discreet_details_2,
                'mess' => $client->notes_2,
            ];
        } else {
            $ref = [
                'provider_id' => $provider->provider_id,
                'met_provider_radio' => $client->radio4,
                'session_provider_radio' => $client->radio5,
                'met_date' => $client->visit_date_3,
                'met_location' => $client->provider_meet_3,
                'spark_memory' => $client->discreet_details_3,
                'mess' => $client->notes_3,
            ];
        }
        return view('provider.reference-view-request', compact('client', 'provider', 'ref'));
    }


    public function provider_give_referel(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('provider')->id();
        $client = Client::find($request->id);
        $provider = Provider::find($login_id);
        // dd($client);

        if ($client->search_provider_1 == $login_id) {
            $ref = [
                'client_id' => $request->id,
                'provider_id' => $login_id,
                'met_provider_radio' => $client->radio,
                'session_provider_radio' => $client->radio1,
                'phone' => $client->cell_phone,
                'name_handle' => $client->fname2,
                'met_date' => $client->visit_date_1,
                'met_location' => $client->provider_meet_1,
                'spark_memory' => $client->discreet_details_1,
                'message' => $client->notes_1,
                'pro_okay_date' => $request->date,
                'pro_created_okay_date' => Carbon::now(),
                'status' => 1,
                'updated_at' => Carbon::now(),
            ];
            $client_app = Client::where('id', $request->id)->update(['search1_pro_status' => 1]);
        }
        if ($client->search_provider_2 == $login_id) {
            $ref = [
                'client_id' => $request->id,
                'provider_id' => $login_id,
                'met_provider_radio' => $client->radio2,
                'session_provider_radio' => $client->radio3,
                'phone' => $client->cell_phone,
                'name_handle' => $client->fname2,
                'met_date' => $client->visit_date_2,
                'met_location' => $client->provider_meet_2,
                'spark_memory' => $client->discreet_details_2,
                'message' => $client->notes_2,
                'pro_okay_date' => $request->date,
                'pro_created_okay_date' => Carbon::now(),
                'status' => 1,
                'updated_at' => Carbon::now(),
            ];
            $client_app = Client::where('id', $request->id)->update(['search2_pro_status' => 1]);
        }
        if ($client->search_provider_3 == $login_id) {
            $ref = [
                'client_id' => $request->id,
                'provider_id' => $login_id,
                'met_provider_radio' => $client->radio4,
                'session_provider_radio' => $client->radio5,
                'phone' => $client->cell_phone,
                'name_handle' => $client->fname2,
                'met_date' => $client->visit_date_3,
                'met_location' => $client->provider_meet_3,
                'spark_memory' => $client->discreet_details_3,
                'message' => $client->notes_3,
                'pro_okay_date' => $request->date,
                'pro_created_okay_date' => Carbon::now(),
                'status' => 1,
                'updated_at' => Carbon::now(),
            ];
            $client_app = Client::where('id', $request->id)->update(['search3_pro_status' => 1]);
        }
        $gifts_points = DB::table('points_table')->where(['provider_id' => $login_id])->first();
        $add_points = DB::table('points_table')->where(['provider_id' => $login_id])->update(['points' => $gifts_points->points + 5]);
        $points_histry = DB::table('points_history')->insert(
            [
                'provider_id' => $login_id,
                'total_points' => $gifts_points->points + 5,
                'description' => '5 points for approved the OK',
                'added' => 5
            ]
        );

        $request_ok = Requestok::create($ref);

        return redirect()->route('provider.dashboard')->with('message', 'You have successfully approved the Reference.');
    }

    public function reference_delete(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('provider')->id();
        $client = Client::find($request->id);
        $provider = Provider::find($login_id);
        // dd($client);

        if ($client->search_provider_1 == $login_id) {
            $client_app = Client::where('id', $request->id)->update(['search1_pro_status' => 2, 'reference1_decline' => $request->remove_message]);
        }
        if ($client->search_provider_2 == $login_id) {
            $client_app = Client::where('id', $request->id)->update(['search2_pro_status' => 2, 'reference2_decline' => $request->remove_message]);
        }
        if ($client->search_provider_3 == $login_id) {
            $client_app = Client::where('id', $request->id)->update(['search3_pro_status' => 2, 'reference3_decline' => $request->remove_message]);
        }

        return redirect()->route('provider.dashboard')->with('message', 'Remove successfully');
    }

    public function provider_give_ok(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('provider')->id();
        $request_ok = Requestok::where(['id' => $request->id])->update(['pro_okay_date' => $request->date, 'pro_created_okay_date' => Carbon::now(), 'status' => 1]);
        $get_request_ok = Requestok::where(['id' => $request->id])->first();
        // dd($get_request_ok);
        $ok = Requestok::where(['id' => $request->id])->first();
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
            $gifts_points = DB::table('points_table')->where(['provider_id' => $login_id])->first();
            $add_points = DB::table('points_table')->where(['provider_id' => $login_id])->update(['points' => $gifts_points->points + 5]);
            $points_histry = DB::table('points_history')->insert(
                [
                    'provider_id' => $login_id,
                    'total_points' => $gifts_points->points + 5,
                    'description' => '5 points for approved the OK',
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
            return redirect()->route('provider.dashboard')->with('message', 'You have successfully approved the OK.');
        } else {
            if ($client_system_option->okay == 'yes') {
                $data['pro_date'] = $request->date;
                Mail::send(['text' => 'req-update-ok-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($client->email)->subject('Request Okay Update');
                    $message->from($provider->email, "Aphrodite Collection");
                });
            }
            return view('provider.provider-give-ok-last', compact('ok', 'client'));
        }
    }

    public function provider_update_ok(Request $request)
    {
        $request_ok = Requestok::with('client_data', 'provider_data')->find($request->id);
        // dd($request_ok);
        return view('provider.provider-update-ok', compact('request_ok'));
    }

    public function independent_escort_account()
    {
        $country = Country::all();
        $states = State::all();
        $cities = City::all();
        return view('provider.provider_auth.independent_escort_account', compact('country', 'states', 'cities'));
    }
    public function escort_registration_verification()
    {
        return view('provider.provider_auth.independent_escort_registration_verification');
    }
    public function validateuserid(Request $request)
    {

        $data = Provider::where('provider_id', $request->id)->pluck('provider_id');
        if (count($data) > 0) {
            echo 'not_unique';
        } else {
            echo 'unique';
        }
    }
    public function validatehandlename(Request $request)
    {
        // dd('ok');
        $models = [Provider::class, Agent::class, Client::class];
        $exits = false;

        foreach ($models as $model) {
            if ($model::where('handle_name', $request->name)->exists()) {
                $exits = true;
                break;
            }
        }
        if ($exits) {
            return response()->json(['status' => 'not_unique']);
        } else {
            return response()->json(['status' => 'unique']);
        }
    }



    // public function loginprovider(Request $request)
    // {
    //     $credentials = ['provider_id' => $request->username, 'password' => $request->password];
    //     $status_check = Provider::where(['provider_id' => $request->username])->first();
    //     $agent_check = Agent::where(['user_id' => $request->username])->first();
    //     // dd($agent_check);

    //     $var = Auth::guard('provider')->attempt($credentials);
    //     // dd('ok1');
    //     $data_var = Requestok::where(['provider_id' => auth()->guard('provider')->id(), 'status' => 0])->get();
    //     foreach ($data_var as $i) {
    //         if (date('Y/m/d h:i:s', strtotime($i->created_at . ' + 3 days')) < date('Y/m/d h:i:s', time())) {
    //             $p_table = Provider::where(['id' => $i->provider_id])->update(['status' => 2]);
    //             return view('provider.provider_auth.profile_lock');
    //         }
    //     }
    //     if ($var && $status_check->status == 1) {
    //         $status_update = DB::table('provider_online_status')->updateOrInsert(['provider_id' => auth()->guard('provider')->id()], ['status' => 1, 'count' => DB::raw('count+1')]);
    //         $last_login = DB::table('last_login')->where(['provider_id' => $status_check->id])->update(['last_login_time' => Carbon::now()]);
    //         return redirect()->route('provider.dashboard');
    //     } elseif ($var && $status_check->status == 0) {
    //         return redirect()->back()->with('message', 'Provider is not activated yet');
    //     } else {
    //         return redirect()->back()->with('message', 'Wrong Credentials');
    //     }
    // }
    public function loginprovider(Request $request)
    {
        $credentials = ['provider_id' => $request->username, 'password' => $request->password];
        $status_check = Provider::where(['provider_id' => $request->username])->first();
        $agent_check = Agent::where(['user_id' => $request->username])->first();

        if ($status_check) {
            $var = Auth::guard('provider')->attempt($credentials);
            // dd($var);
            $data_var = Requestok::where(['provider_id' => auth()->guard('provider')->id(), 'status' => 0])->get();
            foreach ($data_var as $i) {
                if (date('Y/m/d h:i:s', strtotime($i->updated_at . ' + 3 days')) < date('Y/m/d h:i:s', time())) {
                    $p_table = Provider::where(['id' => $i->provider_id])->update(['status' => 2]);
                    return view('provider.provider_auth.profile_lock');
                }
            }
            // dd($status_check);
            if ($var && $status_check->status == 1) {
                if ($status_check->F2A == 'ON') {
                    self::send_email($status_check->email, $status_check->handle_name);
                    return redirect('view-provider-2FA')->with('success', 'Verification code has been sent to your email :- ' . $status_check->email);
                }
                $status_update = DB::table('provider_online_status')->updateOrInsert(['provider_id' => auth()->guard('provider')->id()], ['status' => 1, 'count' => DB::raw('count+1')]);
                $checklastlogin = DB::table('last_login')->where('provider_id', $status_check->id)->first();
                if ($checklastlogin->provider_id && $checklastlogin->last_login_time == null) {
                    $last_login = DB::table('last_login')->where(['provider_id' => $status_check->id])->update(['last_login_time' => Carbon::now()]);
                    return redirect()->route('messages.setting');
                }
                $last_login = DB::table('last_login')->where(['provider_id' => $status_check->id])->update(['last_login_time' => Carbon::now()]);
                return redirect()->route('provider.dashboard');
            } elseif ($var && $status_check->status == 0) {
                return redirect()->back()->with('message', 'Provider is not activated yet');
            } else {
                return redirect()->back()->with('message', 'Wrong Credentials');
            }
        }

        if ($agent_check) {
            $agentcredentials = ['user_id' => $request->username, 'password' => $request->password];
            $pass = Hash::check($request->password, $agent_check->password);
            if ($pass == true) {
                $var = Auth::guard('agent')->attempt($agentcredentials);
                // $data_var = Requestok::where(['provider_id' => auth()->guard('agent')->id(), 'status' => 0])->get();
                // foreach ($data_var as $i) {
                //     if (date('Y/m/d h:i:s', strtotime($i->created_at . ' + 3 days')) < date('Y/m/d h:i:s', time())) {
                //         $p_table = Provider::where(['id' => $i->provider_id])->update(['status' => 2]);
                //         return view('provider.provider_auth.profile_lock');
                //     }
                // }
                if ($var && $agent_check->status == 1) {
                    if ($agent_check->F2A == 'ON') {
                        self::agent_send_email($agent_check->agency_email, $agent_check->agency_name);
                        // dd('ok');
                        return redirect('view-agent-2FA')->with('success', 'Verification code has been sent to your email :- ' . $agent_check->agency_email);
                    }
                    $last_login = DB::table('last_login')->updateOrInsert(
                        [
                            'agent_id' => $agent_check->id,
                        ],
                        [
                            'last_login_time' => Carbon::now(),
                        ]
                    );

                    $status_update = DB::table('agent_online_status')->updateOrInsert(['agent_id' => auth()->guard('agent')->id()], ['status' => 1, 'count' => DB::raw('count+1')]);
                    // $last_login = DB::table('last_login')->where(['provider_id' => $agent_check->id])->update(['last_login_time' => Carbon::now()]);

                    // $this->timeUpdate($agent_check->id);
                    return redirect()->route('agent.dashboard');
                } elseif ($var && $agent_check->status == 0) {
                    return redirect()->back()->with('message', 'Agent is not activated yet');
                } else {
                    return redirect()->back()->with('message', 'Wrong Credentials');
                }
            }
            return redirect()->back()->with('message', 'Password does not match.');
        }
        return redirect()->back()->with('message', 'Wrong Credentials.');
    }

    public function timeUpdate($id)
    {
        // dd($id);
        $status_update = DB::table('last_login')
            ->updateOrInsert(
                ['agent_id' => $id],
                ['last_login_time' => Carbon::now()]
            );
    }

    public function resend_provider_code_2fa()
    {
        $otp = self::generate_random_string(6);
        $dataCheck = DB::table('providers')->where(['id' => auth()->guard('provider')->id()])->update(['otp' => $otp]);
        $data = ['otp' => $otp, 'name' => auth()->guard('provider')->user()->handle_name];
        Mail::send(['text' => 'F2A-provider'], $data, function ($message) {
            $message->to(auth()->guard('provider')->user()->email)->subject('OTP for two factor authentication');
            $message->from('admin@gmail.com', 'Aphrodite Collection');
        });
        return response()->json(["sucess_msg" => "OTP sent successfully"]);
    }
    public static function generate_random_string($length = 10)
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[mt_rand(0, $charactersLength - 1)];
        }
        return strtoupper($randomString);
    }

    public static function send_email($email = null, $name = null)
    {
        $otp = self::generate_random_string(6);
        $dataCheck = DB::table('providers')->where(['id' => auth()->guard('provider')->id()])->update(['otp' => $otp]);
        $data = ['otp' => $otp, 'name' => $name];
        Mail::send(['text' => 'F2A-provider'], $data, function ($message) use ($email) {
            $message->to($email)->subject('OTP for two factor authentication');
            $message->from('admin@gmail.com', 'Aphrodite Collection');
        });
    }
    public static function agent_send_email($email = null, $name = null)
    {
        $otp = self::generate_random_string(6);
        $dataCheck = DB::table('agency_registration')->where(['id' => auth()->guard('agent')->id()])->update(['otp' => $otp]);
        $data = ['otp' => $otp, 'name' => $name];
        Mail::send(['text' => 'F2A-provider'], $data, function ($message) use ($email) {
            $message->to($email)->subject('OTP for two factor authentication');
            $message->from('admin@gmail.com', 'Aphrodite Collection');
        });
    }
    public function logout()
    {
        $id = auth()->guard('provider')->id();
        Auth::guard('provider')->logout();
        $status_update = DB::table('provider_online_status')->where(['provider_id' => $id])->first();
        $var = $status_update->count;
        if ($var > 1) {
            $status_update2 = DB::table('provider_online_status')->where(['provider_id' => $id])->update(['count' => DB::raw('count-1')]);
            return redirect()->route('client_index');
        } elseif ($var = 1) {
            $status_update2 = DB::table('provider_online_status')->where(['provider_id' => $id])->delete();
            return redirect()->route('client_index');
        }
    }

    public function insert_independent_escort_registrationstp3(Request $request)
    {
        $file1 = $request->file('pic1');
        $file2 = $request->file('pic2');
        $file3 = $request->file('pic3');
        $file4 = $request->file('pic4');
        if ($file1) {
            $filename1 = Helper::ProviderImageEdit($file1, $request->rotate_pic_1);
        }
        if ($file2) {
            $filename2 = Helper::ProviderImageEdit($file2, $request->rotate_pic_2);
        }
        if ($file3) {
            $filename3 = Helper::ProviderImageEdit($file3, $request->rotate_pic_3);
        }
        if ($file4) {
            $filename4 = Helper::ProviderImageEdit($file4, $request->rotate_pic_4);
        }

        Session::put([

            'fname' => $request->fname,
            'lname' => $request->lname,
            'month' => $request->month,
            'pic1' => $filename1 ?? Session::get('pic1'),
            'pic2' => $filename2 ?? Session::get('pic2'),
            'pic3' => $filename3 ?? Session::get('pic3'),
            'pic4' =>  $filename4 ?? Session::get('pic4'),
        ]);
        return redirect()->route('provider.independent-escort-account');
    }


    public function insert_independent_escort_account(Request $request)
    {
        // dd($request->all());
        Session::put([
            'id' => $request->id,
            'password' => $request->password,
            'cpassword' => $request->cpassword,
            'email' => $request->email,
            'cemail' => $request->cemail,
            'ques' => $request->ques,
            'ans' => $request->ans,
            'ques1' => $request->ques1,
            'ans1' => $request->ans1,
            'web_site' => $request->web_site,
            'handle_name' => $request->handle_name,
            'pname' => $request->listing,
            'country' => $request->country,
            'state' => $request->state,
            'city' => $request->city,
            'time_zone' => $request->time_zone,
            'mob_no' => $request->mob_no,
            'show_option' => $request->show_option,
            'listing' => $request->listing,
            'amount' => $request->amount,
            'time' => $request->time,
            'currency' => $request->currency,
            'amount1' => $request->amount1,
            'time1' => $request->time1,
            'schedule' => $request->schedule,
            'call' => $request->call,
            'call_area' => $request->call_area,
            'out_calls' => $request->out_calls,
            'out_call_area' => $request->out_call_area,
            'morning' => $request->morning,
            'daytime' => $request->daytime,
            'evening' => $request->evening,
            'weekend' => $request->weekend,
            'night' => $request->night,
            'weekday' => $request->weekday,
            'profile_view' => $request->profile_view,
            'age' => $request->age,
            'bust' => $request->bust,
            'cup' => $request->cup,
            'waist' => $request->waist,
            'hips' => $request->hips,
            'breast' => $request->breast,
            'body_type' => $request->body_type,
            'ethnicity' => $request->ethnicity,
            'hair_color' => $request->hair_color,
            'hair_length' => $request->hair_length,
            'eye_color' => $request->eye_color,
            'height1' => $request->height1,
            'height2' => $request->height2,
            'weight' => $request->weight,
            'piercing' =>  $request->piercing,
            'Tattoos' => $request->Tattoos,
            'Smoker' => $request->Smoker,
            'Grooming' => $request->Grooming,
            'education' => $request->education,
            'drink' => $request->drink,
            'Flower' => $request->Flower,
            'Color' => $request->Color,
            'Hobbies' => $request->Hobbies,
            'Animal' => $request->Animal,
            'Fragrance' => $request->Fragrance,
            'personality' => $request->personality,
            'other_details' => $request->other_details,
            'review1' => $request->review1,
            'review2' => $request->review2,
            'bio' => $request->bio,
        ]);
        $country = Country::find($request->country);
        $state = State::find($request->state);
        $city = City::find($request->city);
        Session::put([
            'v_state' => $state->name,
            'v_country' => $country->name,
            'v_city' => $city->name,
        ]);
        $request->validate([
            'id' => [
                'required',
                'unique:providers,provider_id'
            ],
            'password' => 'required',
            'cpassword' => 'required|same:password',
            'handle_name' => 'required|unique:providers,handle_name',
        ]);
        return redirect()->route('provider.escort-registration-verification');
    }
    public function escort_registration_verification_insert(Request $request)
    {
        // dd($request->all());
        $web_site1 = [Session::get('web_site'), '', 0];
        $web_site = json_encode($web_site1);
        $pier_cings = json_encode(Session::get('piercing'));
        $details = json_encode(Session::get('other_details'));
        $data = [
            'fname' => Session::get('fname'),
            'lname' => Session::get('lname'),
            'month' => Session::get('month'),
            'pic1' => Session::get('pic1'),
            'pic2' => Session::get('pic2'),
            'pic3' => Session::get('pic3'),
            'pic4' => Session::get('pic4'),
            'provider_id' => Session::get('id'),
            'password' => Hash::make(Session::get('password')),
            'cpassword' => Hash::make(Session::get('cpassword')),
            'email' => Session::get('email'),
            'cemail' => Session::get('cemail'),
            'ques' => Session::get('ques'),
            'ans' => Session::get('ans'),
            'ques1' => Session::get('ques1'),
            'ans1' => Session::get('ans1'),
            'web_site' => $web_site,
            'handle_name' => Session::get('handle_name'),
            'provider_name' => Session::get('provider_name'),
            'country' => Session::get('country'),
            'state' => Session::get('state'),
            'city' => Session::get('city'),
            'time_zone' => Session::get('time_zone'),
            'mob_no' => Session::get('mob_no'),
            'show_option' => Session::get('show_option'),
            'listing' => Session::get('listing'),
            'amount' => Session::get('amount'),
            'time' => Session::get('time'),
            'currency' => Session::get('currency'),
            'amount1' => Session::get('amount1'),
            'time1' => Session::get('time1'),
            'schedule' => Session::get('schedule'),
            'call' => Session::get('call'),
            'call_area' => Session::get('call_area'),
            'out_calls' => Session::get('out_calls'),
            'out_call_area' => Session::get('out_call_area'),
            'morning' => Session::get('morning'),
            'daytime' => Session::get('daytime'),
            'evening' => Session::get('evening'),
            'weekend' => Session::get('weekend'),
            'night' => Session::get('night'),
            'weekday' => Session::get('weekday'),
            'profile_view' => Session::get('profile_view'),
            'age' => Session::get('age'),
            'bust' => Session::get('bust'),
            'cup' => Session::get('cup'),
            'waist' => Session::get('waist'),
            'hips' => Session::get('hips'),
            'breast' => Session::get('breast'),
            'body_type' => Session::get('body_type'),
            'ethnicity' => Session::get('ethnicity'),
            'hair_color' => Session::get('hair_color'),
            'hear_length' => Session::get('hear_length'),
            'eye_color' => Session::get('eye_color'),
            'height1' => Session::get('height1'),
            'height2' => Session::get('height2'),
            'weight' => Session::get('weight'),
            'piercing' => $pier_cings,
            'tattoos' => Session::get('Tattoos'),
            'smoker' => Session::get('Smoker'),
            'gromming' => Session::get('Grooming'),
            'education' => Session::get('education'),
            'drink' => Session::get('drink'),
            'flower' => Session::get('Flower'),
            'color' => Session::get('Color'),
            'hobbies' => Session::get('Hobbies'),
            'animel' => Session::get('Animal'),
            'fragrance' => Session::get('Fragrance'),
            'personality' => Session::get('personality'),
            'other_details' => $details,
            'review1' => Session::get('review1'),
            'review2' => Session::get('review2'),
            'bio' => Session::get('bio'),
        ];
        // dd(Session::has('ref_id'));
        $insert = Provider::create($data);
        $mess_sett = DB::table('provider_messaging_system')->insert(['provider_id' => auth()->guard('provider')->id(), 'time_zone' => Session::get('time_zone')]);
        if ($insert) {
            if (Session::has('ref_id')) {
                // dd('ok');
                $refrel_id = Provider::where(['id' => $insert->id])->update(['ref_id' => Session::get('ref_id'), 'invite_id' => Session::get('invite_id')]);
                $client_invitation = DB::table('client_invitation')->where('id', Session::get('invite_id'))->update(['register_provider_id' => $insert->id]);
            }
            if (Session::has('p_ref_id')) {
                // dd('ok');
                $refrel_id = Provider::where(['id' => $insert->id])->update(['p_ref_id' => Session::get('p_ref_id'), 'invite_id' => Session::get('invite_id')]);
                $client_invitation = DB::table('provider_client_invitation')->where('id', Session::get('invite_id'))->update(['register_provider_id' => $insert->id]);
            }
            if (Session::has('a_ref_id')) {
                // dd('ok');
                $refrel_id = Provider::where(['id' => $insert->id])->update(['a_ref_id' => Session::get('a_ref_id'), 'invite_id' => Session::get('invite_id')]);
                $client_invitation = DB::table('agent_invitation')->where('id', Session::get('invite_id'))->update(['register_provider_id' => $insert->id]);
            }
            Session::forget('ref_id');
            Session::forget('p_ref_id');
            Session::forget('a_ref_id');
            Session::forget('invite_id');

            $gifts_points = DB::table('points_table')->insert(['provider_id' => $insert->id, 'points' => 20]);
            $login_id = DB::table('last_login')->insert(['provider_id' => $insert->id]);
            $insert_id = DB::table('upload_images')->insert(['provider_id' => $insert->id]);
            $setting_id = DB::table('provider_messaging_system')->insert(['provider_id' => $insert->id]);

            $data_arr = ['name' => $insert->handle_name];
            Mail::send(['text' => 'new-request-application-provider'], $data_arr, function ($message) use ($insert) {
                $message->to($insert->email)->subject('Your Aphrodite Collection Application');
                $message->from('admin@gmail.com', "Aphrodite Collection");
            });
            if ($gifts_points) {
                $insert_points = DB::table('points_history')->insert(
                    [
                        'provider_id' => $insert->id,
                        'total_points' => 20,
                        'description' => '20 points for becoming a member',
                        'added' => 20
                    ]
                );
                return redirect('upload-images/' . $insert->id)->with('message', 'your registration has been successfully submitted');
            }
        } else {
            dd('notok');
        }
    }

    public function insert_escort_upload_images(Request $request)
    {
        $random = rand(1111111, 9999999);
        $file = $request->file('name');
        $var = $random . '.' . $file->getClientOriginalExtension();
        $file->move('public/storage/aphrodite_images/' . $request->id, $var);
        $insert = DB::table('upload_images')->updateOrInsert([
            'Provider_id' => $request->id
        ], [
            $request->img => $var,
            'approval_status' => 2
        ]);
        if ($insert) {
            $path = Storage::disk('public')->makeDirectory('/aphrodite_images/' . $request->id);
            $path2 = Storage::disk('public')->makeDirectory('/aphrodite_images/' . $request->id . "/" . 'animated_gif');
        }
    }

    public function contact_us()
    {
        return view('provider.contact_us');
    }

    public function client_visit_history()
    {
        return view('provider.contact_us');
    }
    public function client_search(Request $request)
    {
        $data = Client::where(['fullname' => $request->client_id, 'dob' => $request->dob, 'bcity' => $request->city, 'r_id' => $request->digit_id])->first();
        //    dd($data);
        if ($data) {
            $blo_fav = blockfavrouiteProvider::where(['client_id' => $data->id, 'provider_id' => auth()->guard('provider')->id()])->first();
            $c_country = DB::table('countries')->where(['id' => $data->location])->first();
            $c_state = DB::table('states')->where(['id' => $data->states])->first();
            $c_city = DB::table('cities')->where(['id' => $data->city])->first();
            $client_images = DB::table('client_images')->where(['client_id' => $data->id])->first();
            $client_profile = ClientProfile::where('client_id', $data->id)->first();
            $review = Review::with('review_images', 'review_gif', 'review_provider', 'review_client', 'revStates', 'revCities')->where(['status' => 1, 'client_id' => $data->id])->orderBy('id', 'DESC')->get();
            $mark_client = DB::table('no_see_client')->where(['provider_id' => auth()->guard('provider')->id(), 'client_id' => $data->id])->get();
            $record = Provider::all();
            $check = DB::table('client_messaging_system')->where(['client_id' => $data->id])->first();
            $okay = Requestok::with('provider_data', 'provider_data.cities', 'provider_data.states', 'provider_data.request_ok', 'provider_data.images', 'provider_data.gif')->where('client_id', $data->id)->where('pro_okay_date', '!=', null)->orderby('id', 'desc')->get();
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
            $block_client = DB::table('block_client')->where(['provider_id' => auth()->guard('provider')->id(), 'client_id' => $data->id])->first();
            $data2 = Provider::with('states', 'cities')->find(auth()->guard('provider')->id());
            $data3 = [$data2['cities']['name'], $data2['states']['name']];
            $notes = Notes::with('client_data', 'provider_data')->where(['client_id' => $data->id, 'provider_id' => auth()->guard('provider')->id()])->orderBy('id', 'DESC')->get();

            $client_tracking = DB::table('client_tracking')->insert(['client_id' => $data->id, 'provider_id' => $data2->id, 'location' => json_encode($data3), 'access_date' => Carbon::now()->format('M d,Y')]);

            $update_tracking = DB::table('provider_tracking')->updateOrInsert(
                [
                    'client_id' => $data->id,
                    'provider_id' => auth()->guard('provider')->id(),
                ],
                [
                    'location' => json_encode($data3),
                    'access_date' => Carbon::now()->format('M d,Y'),
                ]
            );
            $tracking = DB::table('client_tracking')->where(['client_id' => $data->id])->first();
            if ($tracking->email == 'yes') {
                $text_msg = array('p_id' => auth()->guard('provider')->id(), 'c_id' => $data->id);
                Mail::send(['text' => 'tracking-mail'], $text_msg, function ($message) use ($data, $data2) {
                    $message->to($data->email)->subject('Client Invitation');
                    $message->from($data2->email, "Aphrodite Collection");
                });
            }
            return view('provider.client_template', compact('data', 'block_client', 'check', 'record', 'data2', 'mark_client', 'okay', 'c_country', 'c_state', 'c_city', 'review', 'client_images', 'notes', 'client_profile', 'blo_fav'));
        } else {
            return redirect()->route('provider.dashboard')->with('warning', 'Zero Client Found');
        }
    }

    public function mark_client(Request $request)
    {
        if ($request->mark == null) {
            $mark_Client = DB::table('no_see_client')->updateOrInsert(['provider_id' => auth()->guard('provider')->id(), 'client_id' => $request->client_Id], ['see_client' => 'null']);
            return response()->json(['message' => 'success']);
        }
        $mark_Client = DB::table('no_see_client')->updateOrInsert(['provider_id' => auth()->guard('provider')->id(), 'client_id' => $request->client_Id], ['see_client' => $request->mark == 'Mark as no See' ? 'Yes' : 'No']);
        return response()->json(['message' => 'success']);
    }

    public function mark_client_blocked(Request $request)
    {
        // dd($request->client_id,$request->status);

        $mark_Client = DB::table('block_client')->updateOrInsert(
            [
                'client_id' => $request->client_id,
                'provider_id' => auth()->guard('provider')->id()
            ],
            [
                'status' => $request->status,
            ]
        );
        return redirect()->back();
        // if ($request->status == 1) {
        //     $mark_Client = DB::table('client_registration')->where(['id' => $request->client_id])->update(['blocked_by' => auth()->guard('provider')->id()]);
        //     return redirect()->back();
        // }
        // $mark_Client = DB::table('client_registration')->where(['id' => $request->client_id])->update(['blocked_by' => null]);
        // return redirect()->back();
    }

    public function post_notes(Request $request, $id)
    {
        $insert = Notes::insert(['client_id' => $id, 'provider_id' => auth()->guard('provider')->id(), 'note' => $request->note, 'type' => 'notes', 'from' => 'provider']);
        $notes = Notes::where(['client_id' => $id, 'provider_id' => auth()->guard('provider')->id(), 'note' => $request->note, 'type' => 'notes', 'from' => 'provider'])->first();

        if ($insert) {
            return response()->json(['date' => Carbon::now()->format('M d, Y'), 'note' => $request->note, 'id' => $notes->id]);
        }
    }
    public function delete_pnotes($id)
    {
        // dd($id);
        $delete_notes = Notes::find($id)->delete();
        return redirect()->back()->with('message', 'Notes deleted successfully');
    }
    public function pass_conpass($id)
    {
        $data = Provider::find($id);
        return view('provider.provider_auth.confirm_reset_password', compact('data'));
    }
    public function change_pass_conpass(Request $request)
    {
        $update_password = Provider::where(['id' => $request->id])->update(['password' => Hash::make($request->password), 'cpassword' => Hash::make($request->cpassword)]);
        return redirect()->route('provider.login');
    }

    public function contact_us2(Request $request)
    {
        // dd($request->all());
        $data = DB::table('provider_contact_us')->insert(['email' => $request->email, 'subject' => $request->subject, 'message' => $request->message]);
        return redirect()->back()->with('message', 'Query Registered Successfully');
    }

    public function provider_review_preview(Request $request)
    {
        $login_id = auth()->guard('provider')->id();
        $rev_id = $request->id;
        $provider = Provider::find($login_id);
        $review = Review::with('review_client')->find($rev_id);
        return view('provider.provider-review-preview', compact('review', 'provider'));
    }

    public function pro_vip_upgarde(Request $request)
    {
        $login_id = auth()->guard('provider')->id();
        $provider = Provider::find($login_id);
        $upgrade = Upgrade_Pricing::where(['city' => $provider->city])->first();
        if ($upgrade == null) {
            $price = DB::table('other_upgrades_pricing')->first();
        } else {
            $price = Upgrade_Pricing::where(['city' => $provider->city])->first();
        }
        $total_points = DB::table('points_table')->where('provider_id', $login_id)->first();
        return view('provider.vip_upgrade', compact('total_points', 'price'));
    }
    public function pro_vip_upgarde1(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('provider')->id();
        // dd($login_id);
        $provider = Provider::where(['id' => $login_id])->update(['vip_upgrade' => Carbon::now()->addMonths(1)]);
        $points = DB::table('points_table')->where('provider_id', $login_id)->first();
        $points_update = DB::table('points_table')->where('provider_id', $login_id)->update(['points' => $points->points - $request->premium]);
        $points_his = DB::table('points_history')->insert([
            'provider_id' => $login_id,
            'total_points' => $points->points - $request->premium,
            'description' => $request->premium . ' points deducted for premium provider upgrade',
            'deducted' => $request->premium
        ]);
        return redirect()->route('provider.dashboard');
    }

    public function pro_vip_upgarde_remove()
    {
        $login_id = auth()->guard('provider')->id();
        $provider = Provider::where('id', $login_id)->update(['vip_upgrade' => NULL, 'vip_auto_renew' => 'off']);
        return redirect()->back();
    }
    public function change_ac_since(Request $request)
    {
        // dd($request->all());
        if ($request->type == "ac_since") {
            $provider = Provider::where(['id' => auth()->guard('provider')->id()])->update(['ac_since' => $request->ac_since]);
        } else {
            $provider = Provider::where(['id' => auth()->guard('provider')->id()])->update(['ok' => $request->ac_since]);
        }
        return response()->json(['provider' => $provider]);
    }

    public function alert(Request $request)
    {

        $alerts = DB::table('alerts')->insert([
            'provider_id' => $request->provider_id,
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
