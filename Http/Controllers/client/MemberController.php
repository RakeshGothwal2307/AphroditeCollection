<?php

namespace App\Http\Controllers\client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\{Event, Agent, ClientTracking, UploadImages, Agentonline, ClientSent, Client, AdminMail, Review, Top10, ClientMail, Provider, State, City, Requestappointment, Notes, Requestok, Online_Status, Visiting, Defaultview, Country, ClientProfile, blockfavrouiteProvider, BlogsModel, Nonac};
use App\Mail\Clients;
use App\Http\Controllers\client\ClientProfileController;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Helpers\ClientHelper;
use Session;




class MemberController extends Controller
{

    public function client_calender(Request $request)
    {
        $login_id = $_GET['id'];
        // $login_id = $request->id;
        if ($request->ajax()) {
            $data = Event::whereDate('start', '>=', $request->start)
                ->whereDate('end', '<=', $request->end)->where(['provider_id' => $login_id])
                ->get(['id', 'title', 'start', 'end']);

            return response()->json($data);
        }
        return view('client.client-calender');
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
        $dataCheck = DB::table('client_system_option')->where(['client_id' => auth()->guard('member')->id()])->update(['otp' => $otp]);
        $data = ['otp' => $otp, 'name' => $name];
        Mail::send(['text' => 'F2A'], $data, function ($message) use ($email) {
            $message->to($email)->subject('OTP for two factor authentication');
            $message->from('admin@gmail.com', 'Aphrodite Collection');
        });
    }
    public function login(Request $request)
    {
        $credentials = ['fullname' => $request->fullname, 'dob' => $request->dob, 'bcity' => $request->city, 'r_id' => $request->code_id, 'password' => $request->password];
        $status_check = Client::where(['fullname' => $request->fullname, 'dob' => $request->dob, 'bcity' => $request->city, 'r_id' => $request->code_id])->first();
        // dd($status_check);

        $var = Auth::guard('member')->attempt($credentials);
        if ($var && $status_check['status'] == 1) {
            $date1 = Carbon::createFromFormat('Y/m/d', Carbon::now()->format('Y/m/d'));
            $date2 = Carbon::createFromFormat('Y/m/d', Carbon::parse($status_check->client_expiration)->format('Y/m/d'));

            if ($date1->gte($date2)) {
                $status = DB::table('client_online_status')->updateOrInsert(['client_id' => auth()->guard('member')->id()], ['status' => 1, 'count' => DB::raw('count+1')]);
                return redirect()->route('update.ac.renew');
            } else {
                $status = DB::table('client_online_status')->updateOrInsert(['client_id' => auth()->guard('member')->id()], ['status' => 1, 'count' => DB::raw('count+1')]);
                $last_login = DB::table('client_last_login')->where(['client_id' => $status_check['id']])->update(['last_login_time' => Carbon::now()]);
                $id_data = Client::where(['id' => auth()->guard('member')->id()])->first();
                // dd($id_data);
                if ($id_data->client_profile_status == 0) {
                    // dd('ok');
                    $var = Client::find(auth()->guard('member')->id());
                    $data = ClientProfile::where('client_id', auth()->guard('member')->id())->first();
                    $c_profile = Client::with('client_last_login')->find($var->id);
                    return view('client.update-yo-ac-profile', compact('var', 'data', 'c_profile'));
                } else {
                    $dataCheck = DB::table('client_system_option')->where(['client_id' => auth()->guard('member')->id()])->first();
                    if ($dataCheck->F2A == "ON") {
                        self::send_email($status_check->email, $status_check->handle_name);
                        return redirect('view-client-2FA')->with('success', 'Verification code has been sent to your email :- ' . $status_check->email);
                    } else {
                        return redirect()->route('client.dashbord');
                    }
                }
            }
        } elseif ($var && $status_check['status'] == 0) {
            return redirect()->route('client-login')->with('message', 'Client is not activated yet');
        } else {
            return redirect()->route('client-login')->with('message', 'Wrong Credentials');
        }
    }


    public function client_logout()
    {
        $id = auth()->guard('member')->id();
        Auth::guard('member')->logout();
        $status_update = DB::table('client_online_status')->where(['client_id' => $id])->first();
        $var = $status_update->count;
        if ($var > 1) {
            $status_update2 = DB::table('client_online_status')->where(['client_id' => $id])->update(['count' => DB::raw('count-1')]);
            return redirect()->route('client_index');
        } elseif ($var = 1) {
            $status_update2 = DB::table('client_online_status')->where(['client_id' => $id])->delete();
            return redirect()->route('client_index');
        }

        return redirect()->route('client-login');
    }
    public function client_reset_pass(Request $request)
    {
        $memberData = Client::where('email', $request->email)->first();
        if ($memberData) {
            $email = $request->email;
            $data = ['member_data' => $memberData];
            Mail::send(['text' => 'client_ac_id'], $data, function ($message) use ($email) {
                $message->to($email)->subject('Your Aphrodite Collection Id');
                $message->from('admin@gmail.com', 'Aphrodite Collection');
            });
            return redirect()->route('client.reset.pass.view')->with('message', 'Your ac id has been sent to your email');
        } else {
            return redirect()->route('client-login')->with('message', 'email not found');
        }
    }
    public function client_pass_conpass($id)
    {
        $data = Client::find($id);
        return view('client.auth.confirm_reset_password', compact('data'));
    }
    public function default_search()
    {
        $state = State::all();
        $data = Defaultview::with('state', 'cities')->where(['client_id' => auth()->guard('member')->id()])->get();
        $ac_system = DB::table('client_system_option')->where(['client_id' => auth()->guard('member')->id()])->first();

        // dd($data);
        return view('client.default-view', compact('state', 'data', 'ac_system'));
    }

    public function post_default_search(Request $request)
    {
        // dd($request->all());
        $insert = Defaultview::Insert(['client_id' => auth()->guard('member')->id(), 'states' => $request->state, 'city' => $request->city]);
        return redirect()->route('client.dashbord')->with('message', 'Default View Updated Successfully');
    }

    public function delete_default_search(Defaultview $id)
    {
        $id->delete();
        return redirect()->route('client.dashbord')->with('message', 'Deleted Successfully');

        // $delete_data=
    }

    public function validateusername(Request $request)
    {
        // dd($request->all());
        $data = Client::where('fullname', $request->username)->pluck('fullname');
        if (count($data) > 0) {
            echo 'not_unique';
        } else {
            echo 'unique';
        }
    }
    public function client_change_pass_conpass(Request $request)
    {
        $update_password = Client::where(['id' => $request->id])->update(['password' => Hash::make($request->password), 'cpassword' => Hash::make($request->cpassword)]);
        return redirect()->route('client-login');
    }
    public function reset_pass_client()
    {
        return view('client.auth.client_reset_pass2');
    }
    public function client_reset(Request $request)
    {
        $memberData = Client::where(['fullname' => $request->c_id, 'dob' => $request->dob, 'bcity' => $request->alphabet, 'r_id' => $request->r_id])->first();
        // dd($memberData);
        if ($memberData) {
            $email = $memberData->email;
            Mail::to($memberData->email)->send(new Clients($memberData));
            return view('admin_reset_pass', compact('email'));
        }
    }

    public function client_adsearch(Request $request)
    {
        // dd($request->all()); 
        $request->has('visiting_ad') ? session()->put('vis_ad', '1') : session()->put('vis_ad', '0');

        $login_id = auth()->guard('member')->id();
        $s_state = $request->state;
        $s_city = $request->city;
        $ads_display = DB::table('ads_display_area')->where('client_id', $login_id)->first();
        $exclude = blockfavrouiteProvider::where(['client_id' => auth()->guard('member')->id(), 'excluded' => 1])->whereNotNull('provider_id')->pluck('provider_id');
        $excludeAgent = blockfavrouiteProvider::where(['client_id' => auth()->guard('member')->id(), 'excluded' => 1])->whereNotNull('agent_id')->pluck('agent_id');
        $oks = Requestok::where(['client_id' => $login_id])->get()->count();
        $ac_system = DB::table('client_system_option')->where(['client_id' => $login_id])->first();
        $online_prov = Online_Status::pluck('provider_id');
        // dd($ac_system,$online_prov);
        $str = "Basic Plus $oks (or greater)";
        if ($request->p_id != null) {
            $record = Provider::IsAd('0')->with('top_ten', 'featured_ad', 'featured_ad.f_state', 'featured_ad.f_city', 'images', 'gif', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city')->where(['id' => substr($request->p_id, 2)])->get();
            $state = State::all();
            $request_state = null;
            $request_city = null;
            return view('client.adsearch', compact('record', 'state', 'request_state', 'request_city', 'ads_display', 'ac_system'));
        } else {
            if ($request->p_id == null && $request->state == null && $request->city == null && $request->has('online_providers') == false && $request->has('last_days') == false && $request->has('visiting_ad') == false) {
                $record = Provider::IsAd('0')->with('top_ten', 'featured_ad', 'featured_ad.f_state', 'agent.a_online_status', 'featured_ad.f_city', 'images', 'gif', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city')->whereNotIn('id', $exclude)->get();
                $agent = Agent::IsAd('0')->with('top10_a', 'a_online_status')->whereNotIn('id', $excludeAgent)->get();
                // $baseAgent=Agent::
                $state = State::all();
                $request_state = null;
                $request_city = null;

                if ($ac_system->trangender == "yes") {
                    $org_Temp = $record;
                    foreach ($org_Temp as $keys => $a) {
                        if (in_array('transgender', json_decode($a->other_details)) == false) {
                            $Arr[] = $a;
                        }
                    }
                    $record = $Arr;
                    return view('client.adsearch', compact('record', 'state', 'request_state', 'request_city', 'ads_display', 'ac_system', 'agent'));
                }
                return view('client.adsearch', compact('record', 'state', 'request_state', 'request_city', 'ads_display', 'ac_system', 'agent'));
            } elseif ($request->p_id == null && $request->state == 'all' && $request->city == null) {
                $record = Provider::IsAd('0')->with('top_ten', 'agent.a_online_status', 'featured_ad', 'featured_ad.f_state', 'featured_ad.f_city', 'images', 'gif', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city', 'online_status')
                    ->where(function ($query) use ($request, $str) {
                        if ($request->online_providers) {
                            $query->whereHas('online_status');
                        }
                        if ($request->visiting_ad) {
                            $query->whereHas('vis_ad');
                        }
                        if ($request->last_days) {
                            $query->where('created_at', '>', Carbon::now()->subDays(7));
                        }
                        if ($request->contact_possible) {
                            $query->where('profile_view', 'Public')->orwhere('profile_view', 'Members Only')->orwhere('profile_view', $str)->get();
                        }
                    })
                    ->whereNotIn('id', $exclude)->get();
                $agent = Agent::IsAd('0')->with('top10_a', 'a_online_status')->where(function ($query) use ($request, $str) {
                    if ($request->online_providers) {
                        $query->whereHas('online_status_a');
                    }
                    if ($request->visiting_ad) {
                        $query->whereHas('a_vis_ad');
                    }
                    if ($request->last_days) {
                        $query->where('created_at', '>', Carbon::now()->subDays(7));
                    }
                    // if ($request->contact_possible) {
                    //     $query->where('profile_view', 'Public')->orwhere('profile_view', 'Members Only')->orwhere('profile_view', $str)->get();
                    // }
                })->whereNotIn('id', $excludeAgent)->get();
                $state = State::all();
                $request_state = 'All';
                $request_city = 'All';

                if ($ac_system->trangender == "yes") {
                    $org_Temp = $record;
                    foreach ($org_Temp as $keys => $a) {
                        if (in_array('transgender', json_decode($a->other_details)) == false) {
                            $Arr[] = $a;
                        }
                    }
                    $record = $Arr;
                    return view('client.adsearch', compact('record', 'agent', 'state', 'request_state', 'request_city', 'ads_display', 'ac_system'));
                }
                return view('client.adsearch', compact('record', 'state', 'agent', 'request_state', 'request_city', 'ads_display'));
            } elseif ($request->p_id == null && $request->state == 'all' && $request->city == 'all') {
                $record = Provider::IsAd('0')->with('top_ten', 'agent', 'agent.a_online_status', 'featured_ad', 'featured_ad.f_state', 'featured_ad.f_city', 'images', 'gif', 'vis_ad.v_state', 'vis_ad.v_city', 'top_ten.t_state', 'top_ten.t_city', 'online_status')
                    ->where(function ($query) use ($request, $str) {
                        if ($request->online_providers) {
                            $query->whereHas('online_status');
                        }
                        if ($request->visiting_ad) {
                            $query->whereHas('vis_ad');
                        }
                        if ($request->last_days) {
                            $query->where('created_at', '>', Carbon::now()->subDays(7));
                        }
                        if ($request->contact_possible) {
                            $query->where('profile_view', 'Public')->orwhere('profile_view', 'Members Only')->orwhere('profile_view', $str)->get();
                        }
                    })
                    ->whereNotIn('id', $exclude)->get();

                $agent = Agent::IsAd('0')->with('top10_a', 'a_online_status')->where(function ($query) use ($request, $str) {
                    if ($request->online_providers) {
                        // dd('okkkkk');
                        $query->whereHas('online_status_a');
                    }
                    if ($request->visiting_ad) {
                        $query->whereHas('a_vis_ad');
                    }
                    if ($request->last_days) {
                        $query->where('created_at', '>', Carbon::now()->subDays(7));
                    }
                    // if ($request->contact_possible) {
                    //     $query->where('profile_view', 'Public')->orwhere('profile_view', 'Members Only')->orwhere('profile_view', $str)->get();
                    // }
                })->whereNotIn('id', $excludeAgent)->get();
                $state = State::all();
                $request_state = 'All';
                $request_city = 'All';
                if ($ac_system->trangender == "yes") {
                    $org_Temp = $record;
                    foreach ($org_Temp as $keys => $a) {
                        if (in_array('transgender', json_decode($a->other_details)) == false) {
                            $Arr[] = $a;
                        }
                    }
                    $record = $Arr;
                    return view('client.adsearch', compact('record', 'state', 'agent', 'request_state', 'request_city', 'ads_display', 'ac_system'));
                }
                return view('client.adsearch', compact('record', 'state', 'agent', 'request_state', 'request_city', 'ads_display'));
            } elseif (($request->p_id == null && $request->state != null && $request->city == 'all') || ($request->p_id == null && $request->state != null && $request->city == null)) {
                // dd('ok');
                $online = '';
                $visiting = '';
                $visiting_a = '';
                $online_a = '';
                $state = State::all();
                $client_data = Client::find(auth()->guard('member')->id());
                if ($request->online_providers) {
                    $online = Online_Status::pluck('provider_id');
                    $online_a = Agentonline::pluck('agent_id');
                    // dd($online_a);
                }
                if ($request->visiting_ad) {
                    $visiting = Visiting::where('ad_end_on', '>', Carbon::now()->format('m/d/Y'))->pluck('provider_id');
                    $visiting_a = Visiting::where('ad_end_on', '>', Carbon::now()->format('m/d/Y'))->where('type', 'agent')->pluck('agent_id');
                }
                $agent = Agent::IsAd('0')
                    ->whereNotIn('id', $excludeAgent) // Move to the very start
                    ->with('top10_a', 'a_online_status')
                    ->where('state', $request->state)
                    ->where(function ($query) use ($request, $str, $visiting_a, $online_a) {
                        if ($request->online_providers) {
                            $query->whereHas('online_status_a', function ($query) use ($online_a) {
                                $query->whereIn('agent_id', $online_a);
                            });
                        }
                        if ($request->visiting_ad) {
                            $query->whereHas('online_status_a', function ($query) use ($visiting_a) {
                                $query->whereIn('agent_id', $visiting_a);
                            });
                        }
                        if ($request->last_days) {
                            $query->where('created_at', '>', Carbon::now()->subDays(7));
                        }
                    })
                    ->orWhere(function ($query) use ($request) {
                        if (!$request->last_days) {
                            $query->whereHas('a_vis_ad', function ($query) use ($request) {
                                $query->where('state', $request->state);
                            });
                        }
                    })
                    ->with([
                        'top10_a' => function ($query) use ($s_state) {
                            $query->where('state', $s_state);
                        },
                        'featured_ad_a',
                        'featured_ad_a.f_state',
                        'featured_ad_a.f_city',
                        'a_images',
                        'a_gif',
                        'a_vis_ad.v_state',
                        'a_vis_ad.v_city',
                    ]);

                $dataAgents = $agent->get();
                $users = Provider::IsAd('0')->where(function ($query) use ($request, $online, $visiting, $str) {
                    if ($request->state && !$request->visiting_ad) {
                        $query->Where('state', $request->state);
                    }
                    if ($request->online_providers) {
                        $query->whereHas('online_status', function ($query) use ($online) {
                            $query->whereIn('provider_id', $online);
                        });
                    }
                    if ($request->visiting_ad) {
                        $query->whereHas('online_status', function ($query) use ($visiting) {
                            $query->whereIn('provider_id', $visiting);
                        });
                    }
                    if ($request->last_days) {
                        $query->where('created_at', '>', Carbon::now()->subDays(7))->get();
                    }
                    if ($request->contact_possible) {
                        $query->where('profile_view', 'Public')->orwhere('profile_view', 'Members Only')->orwhere('profile_view', $str)->get();
                    }
                })->orWhere(function ($query) use ($request) {
                    if (!$request->last_days) {
                        $query->whereHas('vis_ad', function ($query) use ($request) {
                            $query->where('state', $request->state);
                        });
                    }
                });
                Session::put('visiting_add', '');

                $users->with([
                    'top_ten' => function ($query) use ($s_state) {
                        $query->where('state', $s_state);
                    },
                    'featured_ad',
                    'agent.a_online_status',
                    'featured_ad.f_state',
                    'featured_ad.f_city',
                    'images',
                    'gif',
                    'vis_ad.v_state',
                    'vis_ad.v_city'
                ]);
                if ($request->visiting_ad) {
                    if ($request->state || $request->ok_city) {
                        $users->whereHas('vis_ad', function ($query) use ($request) {
                            $query->where('state', $request->state);
                        });
                    }
                    $users->whereHas('vis_ad');
                    Session::put('visiting_add', 'visiting_add');
                }
                // dd($users->get());
                $pluck_ids = $users->get()->pluck('id');
                $r_state = State::find($s_state);
                $request_state = $r_state != null ? $r_state->name : '';
                $request_city = 'all';
                $data_Org = $users->whereIn('id', $pluck_ids)->get();
                // dd($data_Org,'ok');
                if ($ac_system->trangender == "yes") {
                    $Arr = [];
                    $org_Temp = $data_Org;
                    if (count($org_Temp) != 0) {
                        foreach ($org_Temp as $keys => $a) {
                            if (in_array('transgender', json_decode($a->other_details)) == false) {
                                $Arr[] = $a;
                            }
                        }
                    }
                    $data_Org = $Arr;
                }
                $convertedArray = collect($exclude)->map(function ($item) {
                    return (int) $item;
                })->toArray();
                $data = [];
                if (count($data_Org) != 0) {
                    foreach ($data_Org as $k => $i) {
                        if (in_array($i->id, $convertedArray) != true) {
                            $data[] = $i;
                        }
                    }
                }
                // dd('ok');
                return view('client.adsearch', compact('data', 'state', 's_state', 'dataAgents', 's_city', 'request_state', 'ac_system', 'request_city', 'ads_display'));
            } else {
                $online = '';
                $visiting = '';
                $visiting_a = '';
                $online_a = '';
                $state = State::all();
                $client_data = Client::find(auth()->guard('member')->id());
                if ($request->online_providers) {
                    $online = Online_Status::pluck('provider_id');
                    $online_a = Agentonline::pluck('agent_id');
                }
                if ($request->visiting_ad) {
                    $visiting = Visiting::where('ad_end_on', '>', Carbon::now()->format('m/d/Y'))->pluck('provider_id');
                    $visiting_a = Visiting::where('ad_end_on', '>', Carbon::now()->format('m/d/Y'))->where('type', 'agent')->pluck('agent_id');
                }
                $agent = Agent::IsAd('0')
                    ->whereNotIn('id', $excludeAgent) // Add whereNotIn at the base query
                    ->with('top10_a', 'a_online_status')
                    ->where('state', $request->state)
                    ->where(function ($query) use ($request, $str, $visiting_a, $online_a) {
                        if ($request->state && !$request->visiting_ad) {
                            $query->where('state', $request->state);
                        }
                        if ($request->city && !$request->visiting_ad) {
                            $query->where('city', $request->city);
                        }
                        if ($request->online_providers) {
                            $query->whereHas('online_status_a', function ($query) use ($online_a) {
                                $query->whereIn('agent_id', $online_a);
                            });
                        }
                        if ($request->visiting_ad) {
                            $query->whereHas('online_status_a', function ($query) use ($visiting_a) {
                                $query->whereIn('agent_id', $visiting_a);
                            });
                        }
                        if ($request->city && !$request->visiting_ad) {
                            $query->where('city', $request->city);
                        }
                        if ($request->last_days) {
                            $query->where('created_at', '>', Carbon::now()->subDays(7));
                        }
                    })
                    ->orWhere(function ($query) use ($request) {
                        if (!$request->last_days) {
                            $query->whereHas('a_vis_ad', function ($query) use ($request) {
                                $query->where('state', $request->state)
                                    ->orWhere('city', $request->city);
                            });
                        }
                    })
                    ->with([
                        'top10_a' => function ($query) use ($s_state, $s_city) {
                            $query->where('state', $s_state)->where('city', $s_city);
                        },
                        'featured_ad_a',
                        'featured_ad_a.f_state',
                        'featured_ad_a.f_city',
                        'a_images',
                        'a_gif',
                        'a_vis_ad.v_state',
                        'a_vis_ad.v_city',
                    ]);

                if ($request->visiting_ad) {
                    if ($request->state || $request->city) {
                        $agent->whereHas('a_vis_ad', function ($query) use ($request) {
                            $query->where('state', $request->state)
                                ->orWhere('city', $request->city);
                        });
                    }
                    $agent->whereHas('a_vis_ad'); // Ensure this condition is met
                    Session::put('visiting_add', 'visiting_add');
                }

                $dataAgents = $agent->get(); // Fetch the data

                // dd($dataAgents);
                $users = Provider::IsAd('0')->where(function ($query) use ($request, $online, $visiting, $str, $visiting_a, $online_a) {
                    if ($request->state && !$request->visiting_ad) {
                        $query->Where('state', $request->state);
                    }
                    if ($request->city && !$request->visiting_ad) {
                        $query->Where('city', $request->city);
                    }
                    if ($request->online_providers) {
                        $query->whereHas('online_status', function ($query) use ($online) {
                            $query->whereIn('provider_id', $online);
                        });
                    }
                    if ($request->visiting_ad) {
                        $query->whereHas('online_status', function ($query) use ($visiting) {
                            $query->whereIn('provider_id', $visiting);
                        });
                    }
                    if ($request->last_days) {
                        $query->where('created_at', '>', Carbon::now()->subDays(7))->get();
                    }
                    if ($request->contact_possible) {
                        $query->where('profile_view', 'Public')->orwhere('profile_view', 'Members Only')->orwhere('profile_view', $str)->get();
                    }
                })->orWhere(function ($query) use ($request) {
                    if (!$request->last_days) {
                        $query->whereHas('vis_ad', function ($query) use ($request) {
                            $query->where('state', $request->state)
                                ->orWhere('city', $request->city);
                        });
                    }
                });

                Session::put('visiting_add', '');
                $users->with([
                    'top_ten' => function ($query) use ($s_state, $s_city) {
                        $query->where('state', $s_state)->where('city', $s_city);
                    },
                    'featured_ad',
                    'agent.a_online_status',
                    'featured_ad.f_state',
                    'featured_ad.f_city',
                    'images',
                    'gif',
                    'vis_ad.v_state',
                    'vis_ad.v_city'
                ])->whereNotIn('id', $exclude);
                if ($request->visiting_ad) {
                    if ($request->state || $request->ok_city) {
                        $users->whereHas('vis_ad', function ($query) use ($request) {
                            $query->where('state', $request->state)
                                ->orWhere('city', $request->city);
                        });
                    }
                    $users->whereHas('vis_ad');
                    Session::put('visiting_add', 'visiting_add');
                }
                $r_state = State::find($s_state);
                $r_city = City::find($s_city);
                $request_state = $r_state != null ? $r_state->name : '';
                $request_city = $r_city != null ? $r_city->name : '';
                $data_Org = $users->get();
                if ($ac_system->contact == "yes") {

                    $org_Temp = $users->where('profile_view', 'Public')->orwhere('profile_view', 'Members Only')->orwhere('profile_view', $str)->get();
                    $data_Org = $org_Temp;
                    // dd($data_Org);
                }
                if ($ac_system->trangender == "yes") {
                    $Arr = [];
                    $org_Temp = $data_Org;
                    foreach ($org_Temp as $keys => $a) {
                        if (in_array('transgender', json_decode($a->other_details)) == false) {
                            $Arr[] = $a;
                        }
                    }
                    $data_Org = $Arr;
                }

                $convertedArray = collect($exclude)->map(function ($item) {
                    return (int) $item;
                })->toArray();
                if (count($data_Org) != 0) {
                    foreach ($data_Org as $k => $i) {
                        if (in_array($i->id, $convertedArray) != true) {
                            $data[] = $i;
                        }
                    }
                } else {
                    $data = [];
                }
                // dd($data);

                return view('client.adsearch', compact('data', 'dataAgents', 'state', 's_state', 's_city', 'ac_system', 'request_state', 'request_city', 'ads_display'));
            }
        }
        //---------------------------------------------------------------------------------//
    }

    public function ads_display_area()
    {
        $login_id = auth()->guard('member')->id();
        $ads_display = DB::table('ads_display_area')->where('client_id', $login_id)->first();
        return view('client.ads-display-area', compact('ads_display'));
    }

    public function ads_display_area1(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('member')->id();
        $ads_display_area = DB::table('ads_display_area')->where('client_id', $login_id)->update([$request->num => $request->type]);
        return response()->json(['status' => $request->num, 'type' => $request->type]);
    }


    public function gift_point(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('member')->id();
        $data = Provider::with('cities', 'states', 'images', 'gif')->where(['id' => $request->id])->first();

        $block_client = DB::table('block_client')
            ->where('client_id', auth()->guard('member')->id())
            ->where('provider_id', $request->id)
            ->where('status', 1) // Check if status is 0
            ->exists();
        if ($block_client) {
            $name = $data->listing;
            $id = $data->id;
            return view('admirer_alert', compact('name', 'id'));
        }
        $c_points = DB::table('client_points_table')->where(['client_id' => $login_id])->first();
        // dd($data);
        return view('client.gift-points', compact('data', 'c_points'));
    }


    public function a_gift_point(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('member')->id();
        $data = Agent::where(['id' => $request->id])->first();

        $block_client = DB::table('block_client')
            ->where('client_id', auth()->guard('member')->id())
            ->where('agent_id', $request->id)
            ->where('status', 1) // Check if status is 0
            ->exists();
        if ($block_client) {
            $name = $data->agency_name;
            $id = $data->id;
            return view('admirer_alert', compact('name', 'id'));
        }
        $c_points = DB::table('client_points_table')->where(['client_id' => $login_id])->first();
        // dd($data);
        return view('client.a-gift-points', compact('data', 'c_points'));
    }


    public function a_gift_point2(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('member')->id();
        $client_data = Client::find($login_id);
        $p_id = $request->p_id;
        $pro_data = Agent::find($p_id);
        $gift_points = $request->gift_points;
        $note_for_provider = $request->note_for_provider;
        $note_for_self = $request->note_for_self;
        $t_points = $request->t_points;
        $provider_points = DB::table('agent_points_table')->where('agent_id', $p_id)->first();
        // dd($provider_points);
        if ($gift_points > $t_points) {
            return redirect()->back()->with('message', 'You Dont have sufficient balance please Purchase point');
        } else {
            $c_points_histry = DB::table('client_points_history')->insert([
                'client_id' => $login_id,
                'agent_id' => $p_id,
                'total_points' => $t_points - $gift_points,
                'description' => $note_for_self != null ? 'Gave a gift points to ' . $pro_data->agency_name . ' AC' . $pro_data->id . ' ( ' . $note_for_self . ' ) ' : 'Gave a gift points to ' . $pro_data->agency_name . ' AC' . $pro_data->id,
                'deducted' => $gift_points,
                'gift' => 'yes'
            ]);

            $c_total_points = DB::table('client_points_table')->where('client_id', $login_id)->update(['points' => $t_points - $gift_points]);
            $p_points_histry = DB::table('agent_points_history')->insert([
                'agent_id' => $p_id,
                'total_points' => $provider_points->points + $gift_points,
                'description' => $note_for_provider != null ? 'Gift points from ' . $client_data->fullname . '-' . $client_data->dob . '-' . $client_data->bcity . '-' . $client_data->r_id . ' ( ' . $note_for_provider . ' ) ' : 'Gift points from ' . $client_data->fullname . '-' . $client_data->dob . '-' . $client_data->bcity . '-' . $client_data->r_id,
                'added' => $gift_points,
                'gift' => 'yes'
            ]);

            $p_total_points = DB::table('agent_points_table')->where('agent_id', $p_id)->update(['points' => $provider_points->points + $gift_points]);
            $data = ['p_Name' => $pro_data->agency_name, 'c_Name' => $client_data->fullname, 'msg' => $note_for_self, 'point' => $gift_points, 'p_id' => $pro_data->id];
            Mail::send(['text' => 'gift-purchase-mail'], $data, function ($message) use ($client_data) {
                $message->to($client_data->email)->subject('Gift Point Reciept');
                $message->from('admin@gmail.com');
            });
            $data2 = ['name' => $pro_data->agency_name, 'c_Name' => $client_data, 'point' => $gift_points, 'msg' => $note_for_provider];
            Mail::send(['text' => 'gifts-purchase-mail'], $data2, function ($message) use ($client_data, $pro_data) {
                $message->to($pro_data->agency_email)->subject('Gift Point Credited');
                $message->from($client_data->email);
            });
            return redirect()->route('client.dashbord')->with('message', 'Gift point send successfully');
            // dd('ok');
        }
    }


    public function advance_search()
    {
        $country = State::get();
        return view('client.advanced-search', compact('country'));
    }

    public function post_advance_search(Request $request)
    {
        // dd($request->all());
        $state = State::all();
        $s_country = $request->country;
        $s_state = $request->state;
        $s_city = $request->city;

        $users = Provider::where(function ($query) use ($request) {
            if ($request->has('email') && !empty($request->email)) {
                $query->where('email', 'like', '%' . $request->email . '%')->orwhere('listing', $request->email)->orwhere('mob_no', $request->email);
            }

            if ($request->has('provider_id') && !empty($request->provider_id)) {
                $query->where('id', substr($request->provider_id, 2));
            }

            if ($request->has('state') && !empty($request->state)) {
                $query->where('state', $request->state);
            }

            if ($request->has('city') && !empty($request->city)) {
                $query->where('city', $request->city);
            }

            if ($request->has('amount') && $request->has('amount_to') && !empty($request->amount && !empty($request->amount_to)) && $request->has('time') && !empty($request->time)) {
                $query->whereBetween('amount', [$request->amount, $request->amount_to])->orwhere('time', $request->time);
            }

            if ($request->has('amount1') && $request->has('amount1_to') && !empty($request->amount1 && !empty($request->amount1_to)) && $request->has('time1') && !empty($request->time1)) {
                $query->whereBetween('amount1', [$request->amount1, $request->amount1_to])->orwhere('time1', $request->time1);
            }

            if ($request->has('availablity') && !empty($request->availablity)) {
                $query->where($request->availablity, 'yes');
            }

            if ($request->has('call') && !empty($request->call)) {
                if ($request->call == 'incall') {
                    $query->where('call', 'Yes');
                } elseif ($request->call == 'outcall') {
                    $query->where('out_calls', 'Yes');
                } else {
                    $query->where('out_calls', 'Yes')->orwhere('call', 'Yes');
                }
            }

            if ($request->has('ethnicity') && !empty($request->ethnicity)) {
                $query->where('ethnicity', $request->ethnicity);
            }

            if ($request->has('body_type') && !empty($request->body_type)) {
                $query->where('body_type', $request->body_type);
            }

            if ($request->has('breast') && !empty($request->breast)) {
                $query->where('breast', $request->breast);
            }

            if ($request->has('height1') && $request->has('height2') && $request->has('inch1') && $request->has('inch2') && !empty($request->height1 && !empty($request->height2) && !empty($request->inch1) && !empty($request->inch2))) {
                $query->whereBetween('height1', [$request->height1, $request->height2]);
                $query->whereBetween('height2', [$request->inch1, $request->inch2]);
            }

            if ($request->has('hair_color') && !empty($request->hair_color)) {
                $query->where('hair_color', $request->hair_color);
            }

            if ($request->has('eye_color') && !empty($request->eye_color)) {
                $query->where('eye_color', $request->eye_color);
            }

            if ($request->has('tattoos') && !empty($request->tattoos)) {
                $query->where('tattoos', $request->tattoos);
            }

            if ($request->has('piercing') && !empty($request->piercing)) {
                $query->where('piercing', $request->piercing);
            }

            if ($request->has('gromming') && !empty($request->gromming)) {
                $query->where('gromming', $request->gromming);
            }

            if ($request->has('smoker') && !empty($request->smoker)) {
                $query->where('smoker', $request->smoker);
            }

            if ($request->has('age') && !empty($request->age && !empty($request->age1))) {
                $query->whereBetween('age', [$request->age, $request->age1]);
            }

            if ($request->has('hair_color') && !empty($request->hair_color)) {
                $query->whereIn('hair_color', $request->hair_color);
            }

            if ($request->has('eye_color') && !empty($request->eye_color)) {
                $query->whereIn('eye_color', $request->eye_color);
            }

            if ($request->has('tattoos') && !empty($request->tattoos)) {
                $query->whereIn('tattoos', $request->tattoos);
            }

            if ($request->has('piercing') && !empty($request->piercing)) {
                $query->whereIn('piercing', $request->piercing);
            }

            if ($request->has('gromming') && !empty($request->gromming)) {
                $query->whereIn('gromming', $request->gromming);
            }

            if ($request->has('smoker') && !empty($request->smoker)) {
                $query->whereIn('smoker', $request->smoker);
            }

            if ($request->has('other_details') && !empty($request->other_details)) {
                $query->where(function ($query) use ($request) {
                    foreach ($request->other_details as $detail) {
                        $query->orWhereJsonContains('other_details', $detail);
                    }
                });
            }


            // if ($request->has('other_details') && !empty($request->other_details)) {
            //     foreach ($request->other_details as $detail) {
            //         $query->whereJsonContains('other_details', $detail);
            //     }
            // }

            // dd($request->all());
            if ($request->has('favorite') && !empty($request->favorite) && $request->favorite == "only_fav") {
                $fav = blockfavrouiteProvider::where(['client_id' => auth()->guard('member')->id(), 'favrouite' => 1])->pluck('provider_id');
                $query->whereHas('online_status', function ($query) use ($fav) {
                    $query->whereIn('provider_id', $fav);
                });
            }
            // dd($request->all());
            if ($request->has('visitingAds') && !empty($request->visitingAds) && $request->visitingAds == "visitingOnly") {
                session()->put('visiting_ad', '1');
                $visiting = Visiting::where('ad_end_on', '>=', Carbon::now()->format('m/d/Y'))->pluck('provider_id');
                $query->whereHas('vis_ad', function ($query) use ($visiting) {
                    $query->whereIn('provider_id', $visiting);
                });
            }
            if ($request->has('accptContact') && !empty($request->accptContact) && $request->accptContact === 'All_Members') {
                $query->where('profile_view', 'Public')->orwhere('profile_view', 'Members Only');
            }
            if ($request->has('newpvdr') && $request->newpvdr === 'yes') {
                $query->where('created_at', '>', Carbon::now()->subDays(7));
            }
            if ($request->has('showPic') && $request->showPic === 'yes') {
                $images = UploadImages::where('all_images', '<>', null)->pluck('provider_id');
                $query->whereHas('images', function ($query) use ($images) {
                    $query->whereIn('provider_id', $images);
                });
            }
            if ($request->has('Online') && $request->Online === 'yes') {
                $online = Online_Status::pluck('provider_id');
                $query->whereHas('online_status', function ($query) use ($online) {
                    $query->whereIn('provider_id', $online);
                });
            }
        });
        $providers = $users->get();
        // dd($providers);
        $ads_display = DB::table('ads_display_area')->where('client_id', auth()->guard('member')->id())->first();
        return view('client.advance-search-result', compact('providers', 'ads_display', 'state', 's_country', 's_state', 's_city'));
    }

    public function gift_point2(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('member')->id();
        $client_data = Client::find($login_id);
        $p_id = $request->p_id;
        $pro_data = Provider::find($p_id);
        $gift_points = $request->gift_points;
        $note_for_provider = $request->note_for_provider;
        $note_for_self = $request->note_for_self;
        $t_points = $request->t_points;
        $provider_points = DB::table('points_table')->where('provider_id', $p_id)->first();
        // dd($provider_points);
        if ($gift_points > $t_points) {
            return redirect()->back()->with('message', 'You Dont have sufficient balance please Purchase point');
        } else {
            $c_points_histry = DB::table('client_points_history')->insert([
                'client_id' => $login_id,
                'provider_id' => $p_id,
                'total_points' => $t_points - $gift_points,
                'description' => $note_for_self != null ? 'Gave a gift points to ' . $pro_data->listing . ' AC' . $pro_data->id . ' ( ' . $note_for_self . ' ) ' : 'Gave a gift points to ' . $pro_data->listing . ' AC' . $pro_data->id,
                'deducted' => $gift_points,
                'gift' => 'yes'
            ]);

            $c_total_points = DB::table('client_points_table')->where('client_id', $login_id)->update(['points' => $t_points - $gift_points]);
            $p_points_histry = DB::table('points_history')->insert([
                'provider_id' => $p_id,
                'total_points' => $provider_points->points + $gift_points,
                'description' => $note_for_provider != null ? 'Gift points from ' . $client_data->fullname . '-' . $client_data->dob . '-' . $client_data->bcity . '-' . $client_data->r_id . ' ( ' . $note_for_provider . ' ) ' : 'Gift points from ' . $client_data->fullname . '-' . $client_data->dob . '-' . $client_data->bcity . '-' . $client_data->r_id,
                'added' => $gift_points,
                'gift' => 'yes'
            ]);

            $p_total_points = DB::table('points_table')->where('provider_id', $p_id)->update(['points' => $provider_points->points + $gift_points]);
            $data = ['p_Name' => $pro_data->listing, 'c_Name' => $client_data->fullname, 'msg' => $note_for_self, 'point' => $gift_points, 'p_id' => $pro_data->id];
            Mail::send(['text' => 'gift-purchase-mail'], $data, function ($message) use ($client_data) {
                $message->to($client_data->email)->subject('Gift Point Reciept');
                $message->from('admin@gmail.com');
            });
            $data2 = ['name' => $pro_data->listing, 'c_Name' => $client_data, 'point' => $gift_points, 'msg' => $note_for_provider];
            Mail::send(['text' => 'gifts-purchase-mail'], $data2, function ($message) use ($client_data, $pro_data) {
                $message->to($pro_data->email)->subject('Gift Point Credited');
                $message->from($client_data->email);
            });
            return redirect()->route('client.dashbord')->with('message', 'Gift point send successfully');
            // dd('ok');
        }
    }

    public function advance_my_profile()
    {
        $data = Client::find(auth()->guard('member')->id());
        return view('client.my-profile', compact('data'));
    }

    public function advance_my_request(Request $request)
    {
        $data = [];
        if ($request->has('value') == true ? $request->value == 'date' : $request->has('value') == false) {
            $var = ClientMail::with('client_data', 'req_okay', 'provider_data.gif', 'provider_data.images', 'provider_data.online_status', 'provider_data.cities', 'provider_data.plast_login', 'provider_data.request_ok', 'provider_data.blo_fav')
                ->where(['client_id' => auth()->guard('member')->id()])->where('mail_type', 'Pre-Screening')->orwhere('mail_type', 'Appointment Request')->orwhere('mail_type', 'Request ok')->orwhere('mail_type', 'Update Request ok')->orderby('created_at', 'DESC')->get();

            $data2 = DB::table('non-ac-requests')->where(['client_id' => auth()->guard('member')->id()])->orderby('id', 'DESC')->get();
            foreach ($var as $i) {
                if ($i->client_id == auth()->guard('member')->id()) {
                    $data[] = $i;
                }
            }
            if ($request->has('value') == true) {
                return response()->json(['html' => view('client.render_request')->with(compact('data', 'data2'))->render()]);
            }
            // dd($data);
            return view('client.my-requests', compact('data', 'data2'));
        } elseif ($request->has('value') != false) {
            $var = ClientMail::with('client_data', 'req_okay', 'provider_data.images', 'provider_data.gif', 'provider_data.online_status', 'provider_data.cities', 'provider_data.plast_login', 'provider_data.request_ok', 'provider_data.blo_fav')
                ->where(['client_id' => auth()->guard('member')->id()])->where('mail_type', 'Pre-Screening')->orwhere('mail_type', 'Appointment Request')->orwhere('mail_type', 'Request ok')->orwhere('mail_type', 'Update Request ok')->orderby($request->value)->get();
            $data2 = DB::table('non-ac-requests')->where(['client_id' => auth()->guard('member')->id()])->orderby('id', 'DESC')->get();
            foreach ($var as $i) {
                if ($i->client_id == auth()->guard('member')->id()) {
                    $data[] = $i;
                }
            }

            return response()->json(['html' => view('client.render_request')->with(compact('data', 'data2'))->render()]);
        }
    }

    public function advance_my_request_delete(Request $request, $id)
    {
        // dd($id);
        $data = ClientMail::where('client_id', $id)->where('mail_type', 'Pre-Screening')->orwhere('mail_type', 'Request ok')->orwhere('mail_type', 'Appointment Request')->orwhere('mail_type', 'Update Request ok')->pluck('id');
        foreach ($data as $i) {
            $delete = ClientMail::find($i);
            $delete->delete();
        }
        return redirect()->route('client.dashbord')->with('message', 'Request Deleted Successfully');
    }

    public function non_ac_request_delete(Request $request, $id)
    {
        $update_status = Nonac::where(['id' => $id])->first();
        $update_status->delete();
        $data2_delete = DB::table('non-ac-requests')->where(['non_req_id' => $id])->delete();

        return redirect()->route('client.dashbord')->with('message', 'Request Deleted Successfully');
    }


    public function client_appointment_request_mail($id = null)
    {
        // dd($id);
        $check_mail = ClientMail::where('id', $id)->with('client_data', 'provider_data', 'client_data.cities')->first();
        $check_mail->update(['status' => 1]);
        $p_data = Provider::with('states', 'cities', 'images')->find($check_mail->provider_id);
        $var = DB::table('provider_messaging_system')->where('provider_id', $check_mail->provider_id)->first();
        $reply_mail = DB::table('mails_reply')->where(['reply_id' => $check_mail->unique_mail_id])->orderby('id', 'DESC')->get();
        $type = $check_mail->mail_type;
        $okay = DB::table('request_ok_client')->where(['client_id' => auth()->guard('member')->id(), 'status' => 1])->count();
        // dd($type);
        switch ($type) {
            case "Appointment Request":
                return view('client.cli-admin-appointment-request', compact('check_mail', 'p_data', 'reply_mail', 'okay'));
                break;
            case "Pre-Screening":
                return view('client.cli-request-a-pre-screening', compact('check_mail', 'p_data', 'reply_mail', 'okay'));
                break;
            case "Update Request ok":
                $req_ok = DB::table('request_ok_client')->where('mail_id', $id)->first();
                $data = [
                    'client_id' => $req_ok->client_id,
                    'provider_id' => $req_ok->provider_id,
                    'met_provider_radio' => $req_ok->met_provider_radio,
                    'session_provider_radio' => $req_ok->session_provider_radio,
                    'phone' => $req_ok->phone,
                    'name_handle' => $req_ok->name_handle,
                    'met_date' => $req_ok->met_date,
                    'met_location' => $req_ok->met_location,
                    'physical_des' => $req_ok->physical_des,
                    'spark_memory' => $req_ok->spark_memory,
                    'mess' => $req_ok->message,
                    'updated_at' => $req_ok->updated_at,
                ];
                $client = Client::find($req_ok->client_id);
                $provider = Provider::find($req_ok->provider_id);
                return view('client.request_ok_mail_preview', compact('data', 'client', 'provider'));
                break;
            default:
                return view('client.cli-message-request-okay', compact('check_mail', 'p_data', 'reply_mail', 'okay'));
        }
    }

    public function a_client_appointment_request_mail($id = null)
    {
        // dd($id);
        $check_mail = ClientMail::where('id', $id)->with('client_data', 'agent_data', 'client_data.cities')->first();
        $check_mail->update(['status' => 1]);
        $p_data = Agent::find($check_mail->agent_id);
        $var = DB::table('provider_messaging_system')->where('agent_id', $check_mail->agent_id)->first();
        $reply_mail = DB::table('mails_reply')->where(['reply_id' => $check_mail->unique_mail_id])->orderby('id', 'DESC')->get();
        $type = $check_mail->mail_type;
        $okay = DB::table('request_ok_client')->where(['client_id' => auth()->guard('member')->id(), 'status' => 1])->count();
        // dd($type);
        switch ($type) {
            case "Appointment Request":
                return view('client.a-cli-admin-appointment-request', compact('check_mail', 'p_data', 'reply_mail', 'okay'));
                break;
            case "Pre-Screening":
                return view('client.a-cli-request-a-pre-screening', compact('check_mail', 'p_data', 'reply_mail', 'okay'));
                break;
            case "Update Request ok":
                $req_ok = DB::table('request_ok_client')->where('mail_id', $id)->first();
                $data = [
                    'client_id' => $req_ok->client_id,
                    'agent_id' => $req_ok->agent_id,
                    'met_provider_radio' => $req_ok->met_provider_radio,
                    'session_provider_radio' => $req_ok->session_provider_radio,
                    'phone' => $req_ok->phone,
                    'name_handle' => $req_ok->name_handle,
                    'met_date' => $req_ok->met_date,
                    'met_location' => $req_ok->met_location,
                    'physical_des' => $req_ok->physical_des,
                    'spark_memory' => $req_ok->spark_memory,
                    'mess' => $req_ok->message,
                    'updated_at' => $req_ok->updated_at,
                ];
                $client = Client::find($req_ok->client_id);
                $provider = Agent::find($req_ok->agent_id);
                return view('client.a-request_ok_mail_preview', compact('data', 'client', 'provider'));
                break;
            default:
                return view('client.a-cli-message-request-okay', compact('check_mail', 'p_data', 'reply_mail', 'okay'));
        }
    }

    public function advance_my_notes()
    {
        $data = Client::find(auth()->guard('member')->id());
        $providerIds = DB::table('my_notes')
            ->where('client_id', auth()->guard('member')->id())
            ->pluck('provider_id');
        $agentIds = DB::table('my_notes')
            ->where('client_id', auth()->guard('member')->id())
            ->pluck('agent_id');
        $provider = Provider::whereIn('id', $providerIds)->get();
        $agent = Agent::whereIn('id', $agentIds)->get();

        // dd($data2);
        return view('client.my-notes', compact('data', 'provider', 'agent'));
    }

    public function advance_my_notes1(Request $request)
    {
        $var = Provider::find($request->id);
        $block_client = DB::table('block_client')
            ->where('client_id', auth()->guard('member')->id())
            ->where('provider_id', $request->id)
            ->where('status', 1) // Check if status is 0
            ->exists();
        if ($block_client) {
            $name = $var->listing;
            $id = $var->id;
            return view('admirer_alert', compact('name', 'id'));
        }
        $pdata = DB::table('providers')->leftjoin('upload_images', 'providers.id', '=', 'upload_images.provider_id')->leftjoin('animated_gif', 'providers.id', '=', 'animated_gif.provider_id')->where('providers.id', $request->id)->select('providers.*', 'upload_images.thumbnail', 'upload_images.all_images', 'animated_gif.gif_image')->first();
        $city = DB::table('cities')->where(['id' => $pdata->city])->first();
        $state = DB::table('states')->where(['id' => $pdata->state])->first();
        $reqApp = Requestappointment::where(['provider_id' => $request->id])->get()->count();
        $reqOk = Requestok::where(['provider_id' => $request->id])->get()->count();
        $all_notes = DB::table('my_notes')->where(['client_id' => auth()->guard('member')->id(), 'provider_id' => $request->id])->orderBy('id', 'DESC')->get();
        $private_mess = DB::table('provider_mails')->where(['mail_type' => 'Private Message', 'provider_id' => $request->id])->count();
        return view('client.notices_provider', compact('pdata', 'reqApp', 'reqOk', 'all_notes', 'city', 'state', 'private_mess'));
    }

    public function a_advance_my_notes1(Request $request)
    {
        $pdata = Agent::find($request->id);
        $block_client = DB::table('block_client')
            ->where('client_id', auth()->guard('member')->id())
            ->where('agent_id', $request->id)
            ->where('status', 1) // Check if status is 0
            ->exists();
        if ($block_client) {
            $name = $pdata->agency_name;
            $id = $pdata->id;
            return view('admirer_alert', compact('name', 'id'));
        }
        $reqOk = Requestok::where(['agent_id' => $request->id])->get()->count();
        $all_notes = DB::table('my_notes')->where(['client_id' => auth()->guard('member')->id(), 'agent_id' => $request->id])->orderBy('id', 'DESC')->get();
        // now both are panding =========
        $reqApp = Requestappointment::where(['provider_id' => $request->id])->get()->count();
        $private_mess = DB::table('provider_mails')->where(['mail_type' => 'Private Message', 'provider_id' => $request->id])->count();
        // ===========
        return view('client.a-notice-agent', compact('pdata', 'reqApp', 'reqOk', 'all_notes', 'private_mess'));
    }

    public function search_my_notes(Request $request)
    {
        // dd($request->all());
        if ($request->type == 'provider') {
            $pdata = DB::table('providers')->leftjoin('upload_images', 'providers.id', '=', 'upload_images.provider_id')->leftjoin('animated_gif', 'providers.id', '=', 'animated_gif.provider_id')->where('providers.id', $request->id)->select('providers.*', 'upload_images.thumbnail', 'upload_images.all_images', 'animated_gif.gif_image')->get();
            $city = DB::table('cities')->where(['id' => $pdata[0]->city])->first();
            $state = DB::table('states')->where(['id' => $pdata[0]->state])->first();
            $data2 = Requestappointment::where(['provider_id' => $request->id])->get()->count();
            $data3 = Requestok::where(['provider_id' => $request->id])->get()->count();
            $all_notes = DB::table('my_notes')->where(['client_id' => auth()->guard('member')->id(), 'provider_id' => $request->id])->get();
            $private_mess = DB::table('provider_mails')->where(['mail_type' => 'Private Message', 'provider_id' => $request->id])->count();
            //    dd($pdata);
        } else {
            $pdata = DB::table('agency_registration')->leftjoin('agent_upload_images', 'agency_registration.id', '=', 'agent_upload_images.agent_id')->leftjoin('animated_gif', 'agency_registration.id', '=', 'animated_gif.agent_id')->where('agency_registration.id', $request->id)->select('agency_registration.*', 'agent_upload_images.thumbnail', 'agent_upload_images.all_images', 'animated_gif.gif_image')->get();
            // dd($pdata);
            $city = DB::table('cities')->where(['id' => $pdata[0]->city])->first();
            $state = DB::table('states')->where(['id' => $pdata[0]->state])->first();
            $data2 = Requestappointment::where(['provider_id' => $request->id])->get()->count();
            $data3 = Requestok::where(['agent_id' => $request->id])->get()->count();
            $all_notes = DB::table('my_notes')->where(['client_id' => auth()->guard('member')->id(), 'agent_id' => $request->id])->get();
            $private_mess = DB::table('provider_mails')->where(['mail_type' => 'Private Message', 'provider_id' => $request->id])->count();
        }
        return response()->json(['type' => $request->type, 'pdata' => $pdata, 'data2' => $data2, 'data3' => $data3, 'data4' => $all_notes, 'city' => $city, 'state' => $state, 'private_mess' => $private_mess]);
        // return redirect()->route('advsearch.my-notes')->with(['data' => $data,'data2'=>$data2,'data3'=>$data3]);
    }

    public function add_my_notes(Request $request)
    {
        // dd($request->all());
        $insert = DB::table('my_notes')->insert(['client_id' => auth()->guard('member')->id(), 'provider_id' => $request->p_id, 'note' => $request->note, 'type' => "note", 'from' => "client"]);
        return response()->json(['message' => 'Successfully Added']);
    }

    public function a_add_my_notes(Request $request)
    {
        // dd($request->all());
        $insert = DB::table('my_notes')->insert(['client_id' => auth()->guard('member')->id(), 'agent_id' => $request->p_id, 'note' => $request->note, 'type' => "note", 'from' => "client"]);
        return response()->json(['message' => 'Successfully Added']);
    }

    public function delete_my_notes()
    {
        $delete_notes = DB::table('my_notes')->where(['client_id' => auth()->guard('member')->id()])->delete();
        return redirect()->route('client.dashbord')->with('message', 'Notes Deleted Successfully');
    }
    public function delete_notes(Request $request)
    {
        $delete_notes = DB::table('my_notes')->where(['id' => $request->id])->delete();
        return redirect()->route('client.dashbord')->with('message', 'Notes Deleted Successfully');
    }

    public function a_delete_notes(Request $request)
    {
        $delete_notes = DB::table('my_notes')->where(['id' => $request->id])->delete();
        return redirect()->route('client.dashbord')->with('message', 'Notes Deleted Successfully');
    }

    public function advance_my_payments()
    {
        $data = Client::find(auth()->guard('member')->id());
        $payments = DB::table('payment')->where(['client_id' => auth()->guard('member')->id(), 'type' => 'client'])->get();
        return view('client.my-payments', compact('data', 'payments'));
    }

    public function advance_client_tracking()
    {
        $data = Client::find(auth()->guard('member')->id());
        $data2 = DB::table('client_tracking')->where(['client_id' => auth()->guard('member')->id()])->get();
        // $data3 = DB::table('client_tracking')
        //     ->join('upload_images', 'client_tracking.provider_id', '=', 'upload_images.Provider_id')
        //     ->leftjoin('animated_gif', 'client_tracking.provider_id', '=', 'animated_gif.provider_id')
        //     ->join('providers', 'client_tracking.provider_id', '=', 'providers.id')
        //     ->select('upload_images.all_images', 'client_tracking.*', 'providers.listing', 'animated_gif.gif_image')->where('client_tracking.client_id', '=', auth()->guard('member')->id())->orderBy('id', 'DESC')->get();
        $data4 = DB::table('non-ac-track')->where(['client_id' => auth()->guard('member')->id()])->orderby('id', 'DESC')->get();
        $data3 = ClientTracking::where(['client_id' => auth()->guard('member')->id()])->orderBy('id', 'DESC')->get();
        $ac_system = DB::table('client_system_option')->where(['client_id' => auth()->guard('member')->id()])->first();
        return view('client.client-tracking', ['data' => $data, 'data2' => $data2, 'data3' => $data3, 'data4' => $data4, 'ac_system' => $ac_system]);
    }

    public function tracking_email(Request $request)
    {
        $ac_system = DB::table('client_system_option')->updateOrInsert(
            ['client_id' => auth()->guard('member')->id()],
            [
                'email' => $request->email,
            ]
        );
        return redirect()->back();
    }

    public function advance_client_extra()
    {
        $data = Client::find(auth()->guard('member')->id());
        return view('client.client-extra', compact('data'));
    }
    public function dashboard_messaging_menu_contact_support()
    {
        $data = Client::find(auth()->guard('member')->id());
        return view('client.contact-support', compact('data'));
    }
    public function post_client_support(Request $request)
    {
        $getData = DB::table('admin_mail_manage')->where('folder_name', $request->query_type)->first();
        $random = rand(1000, 9999);

        // Insert into client_support
        DB::table('client_support')->insert([
            'client_id' => auth()->guard('member')->id(),
            'query_type' => $request->query_type,
            'message' => $request->message
        ]);

        $client = Client::find(auth()->guard('member')->id());

        // Create AdminMail entry
        $maildata = AdminMail::create([
            'unique_mail_id' => $random,
            'client_id' => $client->id,
            'admin' => "admin",
            'subject' => $request->query_type,
            'mail_type' => 'Admin Private Message',
            'msg' => $request->message,
            'reply_id' => $random,
            'folder_status' => 1
        ]);

        // Send mail to admin
        $data_arr = [
            'req_type' => $request->req_type,
            'c_name' => 'Admin',
            'p_name' => $client->handle_name ?? 'Client'
        ];

        Mail::send(['text' => 'a_notification_mail'], $data_arr, function ($message) use ($client) {
            $message->to(ClientHelper::adminData())->subject('Private Message Notification');
            $message->from($client->email, "Aphrodite Collection");
        });

        // Update mail IDs in admin_mail_manage
        if ($getData && $getData->mails != null) {
            $arr = json_decode($getData->mails);
            array_push($arr, $maildata->id);
        } else {
            $arr = [$maildata->id];
        }

        DB::table('admin_mail_manage')->where('folder_name', $request->query_type)->update(['mails' => json_encode($arr)]);

        // Create entry in ClientSent
        $data = [
            'admin_id' => 'admin',
            'client_id' => $client->id,
            'req_type' => 'Admin Private Message',
            'subject' => $request->query_type,
            'message' => $request->message,
        ];

        ClientSent::create([
            'unique_mail_id' => $maildata->unique_mail_id,
            'admin_mail_id' => $maildata->id,
            'client_id' => $client->id,
            'admin_id' => 'admin',
            'sender' => 'client',
            'receiver' => 'admin',
            'message' => json_encode($data),
            'mail_type' => 'Admin Private Message',
        ]);

        return redirect('/advance-messaging')->with('msg', 'Message sent successfully');
    }

    public function client_profile_view()
    {
        $id = auth()->guard('member')->id();
        $data = Client::find($id);
        $client_profile = ClientProfile::where('client_id', $data->id)->first();
        $client_images = DB::table('client_images')->where(['client_id' => $data->id])->first();
        $review = Review::with('review_images', 'review_gif', 'review_provider', 'review_client', 'revStates', 'revCities')->where(['status' => 1, 'client_id' => $data->id])->orderBy('id', 'DESC')->get();
        $record = Provider::all();
        $okay = Requestok::with('provider_data', 'provider_data.cities', 'provider_data.states', 'provider_data.request_ok', 'provider_data.images', 'provider_data.gif')->where('client_id', $data->id)->where('pro_okay_date', '!=', null)->orderby('id', 'desc')->get();

        // $okay = DB::table('request_ok_client')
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
        //     )->where(['client_id' => $id])->get();
        // dd($okay);    
        $notes = Notes::with('client_data', 'provider_data')->where(['client_id' => $id])->orderBy('id', 'DESC')->get();
        return view('client.client_view', compact('data', 'okay', 'notes', 'client_profile', 'client_images', 'review', 'record'));
    }
    public function client_photos_upload()
    {
        $points = DB::table('client_points_table')->where('client_id', auth()->guard('member')->id())->first();
        $images = DB::table('client_images')->where(['client_id' => auth()->guard('member')->id()])->first();
        return view('client.client-photos-upload', compact('points', 'images'));
    }

    public function delete_client_tracking()
    {
        $var = DB::table('client_tracking')->delete();
        return redirect()->route('client.dashbord');
    }

    public function removeItem(Request $req)
    {
        $Id = $req->id;
        $item = ClientMail::where('id', $Id)->delete();
        return redirect()->back();
    }

    public function default_view()
    {
        $login_id = auth()->guard('member')->id();
        $check_view = Defaultview::where('client_id', $login_id)->get();
        $ads_display = DB::table('ads_display_area')->where('client_id', $login_id)->first();
        $exclude = blockfavrouiteProvider::where(['client_id' => auth()->guard('member')->id(), 'excluded' => 1])->whereNotNull('provider_id')->pluck('provider_id');
        $excludeAgent = blockfavrouiteProvider::where(['client_id' => auth()->guard('member')->id(), 'excluded' => 1])->whereNotNull('agent_id')->pluck('agent_id');
        $ac_system = DB::table('client_system_option')->where(['client_id' => $login_id])->first();
        $online_prov = Online_Status::pluck('provider_id');
        $oks = Requestok::where(['client_id' => $login_id])->get()->count();
        $str = "Basic Plus $oks (or greater)";

        // dd($ac_system);
        if (count($check_view) == 0) {
            $var = Client::with('state', 'cities')->find(auth()->guard('member')->id());
            $data = Provider::IsAd('0')->with('top_ten', 'featured_ad', 'images', 'fav_blo')->where(['state' => $var->states, 'city' => $var->city])->whereNotIn('id', $exclude)->get();
            $agents = Agent::where(['state' => $var->states, 'city' => $var->city])->whereNotIn('id', $excludeAgent)->get();
            $top10_a = Top10::with(
                'agent_data',
                't_state',
                't_city',
                'agent_data.a_images',
                'agent_data.online_status_a',
                'agent_data.a_gif'
            )
                ->where(['state' => $var->states, 'city' => $var->city])
                ->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->whereNotIn('agent_id', $excludeAgent) // Exclude agent IDs here
                ->get();

            $visiting_a = Visiting::with(
                'agent_data',
                'agent_data.a_images',
                'agent_data.online_status_a',
                'agent_data.a_gif'
            )
                ->where(['state' => $var->states, 'city' => $var->city])
                ->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->whereNotIn('agent_id', $excludeAgent) // Exclude agent IDs here
                ->get();

            if ($ac_system->booking_agent_individual == "yes") {
                $data = Provider::IsAd('0')
                    ->with(['top_ten', 'featured_ad', 'images', 'fav_blo'])
                    ->whereNull('agent_id')
                    ->where('state', $var->states)
                    ->where('city', $var->city)
                    ->whereNotIn('id', $exclude)
                    ->get();

                $agents = $top10_a = $visiting_a = [];
            }
            $top10 = Top10::with('provider_data', 't_state', 't_city', 'provider_data.agent', 'provider_data.images', 'provider_data.fav_blo', 'provider_data.online_status')->where(['state' => $var->states, 'city' => $var->city])->whereNotIn('provider_id', $exclude)->where(['type' => 'provider'])->get();
            $visiting = Visiting::with('provider_data', 'provider_data.agent', 'v_state', 'v_city', 'provider_data.images', 'provider_data.fav_blo', 'provider_data.online_status')->where(['state' => $var->states, 'city' => $var->city])->whereNotIn('provider_id', $exclude)->where(['type' => 'provider'])->get();
            $state = State::all();
            $state_name = State::find($var->state);
            $stat = [$var->state->name];
            $city = [$var->cities->name];
            if ($ac_system->contact == "yes") {
                $Arr = [];
                $data_Org = $data;
                foreach ($data_Org as $keys => $a) {
                    if ($a->profile_view == 'Members Only' || $a->profile_view == $str || $a->profile_view == 'Public') {
                        $Arr[] = $a;
                    }
                }
                $data = $Arr;
            }
            if ($ac_system->trangender == "yes") {
                $org_Temp = $data;
                foreach ($org_Temp as $keys => $a) {
                    if (in_array('transgender', json_decode($a->other_details)) == false) {
                        $Arr[] = $a;
                    }
                }
                $data = $Arr;
            }
            if ($ac_system->online == "yes" || $ac_system->visiting == "yes") {
                $visiting_Org = Visiting::pluck('provider_id');
                $record_Org = $data;
                $convertedArray = $ac_system->online == "yes" ? collect($online_prov)->map(function ($item) {
                    return (int) $item;
                })->toArray() : [];
                if ($ac_system->visiting == "yes") {
                    $temp = $convertedArray;
                    $visitingArray = collect($visiting_Org)->map(function ($item) {
                        return (int) $item;
                    })->toArray();
                    $result = count($temp) > 0 ? array_intersect($temp, array_unique($visitingArray)) : array_unique($visitingArray);
                    $convertedArray = array_values($result);
                }
                $arr = [];
                foreach ($data as $keys => $i) {
                    if (in_array($i->id, $convertedArray) == true) {
                        $arr[] = $i;
                    }
                }
                $data = $arr;
                return view('client.default_page', compact('data', 'top10_a', 'visiting_a', 'agents', 'state', 'top10', 'visiting', 'ads_display', 'stat', 'city', 'ac_system'));
            }
            return view('client.default_page', compact('data', 'top10_a', 'visiting_a', 'agents', 'state', 'top10', 'visiting', 'ads_display', 'stat', 'city', 'ac_system'));
        } else {
            // dd('ok1');

            foreach ($check_view as $i) {
                $states[] = $i->states;
                $cities[] = $i->city;
            }
            // dd($states);
            $data = Provider::IsAd('0')->with('top_ten', 'featured_ad', 'images', 'fav_blo')->whereIn('state', $states)->whereIn('city', $cities)->whereNotIn('id', $exclude)->get();
            $top10 = Top10::with('provider_data', 't_state', 'provider_data.agent', 't_city', 'provider_data.images', 'provider_data.fav_blo', 'provider_data.online_status')->whereIn('state', $states)->whereIn('city', $cities)->whereNotIn('provider_id', $exclude)->where(['type' => 'provider'])->get();
            $visiting = Visiting::with('provider_data', 'provider_data.agent', 'v_state', 'v_city', 'provider_data.images', 'provider_data.fav_blo', 'provider_data.online_status')
                ->whereIn('state', $states)->whereIn('city', $cities)->whereNotIn('provider_id', $exclude)->where(['type' => 'provider'])->get();

            $top10_a = Top10::with(
                'agent_data',
                't_state',
                't_city',
                'agent_data.a_images',
                'agent_data.online_status_a',
                'agent_data.a_gif'
            )
                ->whereIn('state', $states)
                ->whereIn('city', $cities)
                ->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->whereNotIn('agent_id', $excludeAgent) // Exclude agent IDs here
                ->get();

            // dd($top10_a);

            $visiting_a = Visiting::with(
                'agent_data',
                'agent_data.a_images',
                'agent_data.online_status_a',
                'agent_data.a_gif'
            )
                ->whereIn('state', $states)
                ->whereIn('city', $cities)
                ->whereNull('provider_id')
                ->whereNotNull('agent_id')
                ->whereNotIn('agent_id', $excludeAgent) // Exclude agent IDs here
                ->get();

            $agents = Agent::with('a_images')->whereNotIn('id', $excludeAgent)->whereIn('state', $states)
                ->whereIn('city', $cities)
                ->get();
            if ($ac_system->booking_agent_individual == "yes") {
                $data = Provider::IsAd('0')
                    ->with('top_ten', 'featured_ad', 'images', 'fav_blo')
                    ->whereNull('agent_id')
                    ->whereIn('state', $states)->whereIn('city', $cities)
                    ->whereNotIn('id', $exclude)
                    ->get();

                $agents = [];
                $top10_a = [];
                $visiting_a = [];
            }
            $state = State::all();
            $stat = [State::find($states)->pluck('name')];
            $city = [City::find($cities)->pluck('name')];
            if ($ac_system->contact == "yes") {
                $Arr = [];
                $data_Org = $data;
                foreach ($data_Org as $keys => $a) {
                    if ($a->profile_view == 'Members Only' || $a->profile_view == $str || $a->profile_view == 'Public') {
                        $Arr[] = $a;
                    }
                }
                $data = $Arr;
            }
            if ($ac_system->trangender == "yes") {
                $org_Temp = $data;
                foreach ($org_Temp as $keys => $a) {
                    if (in_array('transgender', json_decode($a->other_details)) == false) {
                        $Arr[] = $a;
                    }
                }
                $data = $Arr;
            }
            if ($ac_system->online == "yes" || $ac_system->visiting == "yes") {
                $visiting_Org = Visiting::pluck('provider_id');
                $record_Org = $data;
                $convertedArray = $ac_system->online == "yes" ? collect($online_prov)->map(function ($item) {
                    return (int) $item;
                })->toArray() : [];
                if ($ac_system->visiting == "yes") {
                    $temp = $convertedArray;
                    $visitingArray = collect($visiting_Org)->map(function ($item) {
                        return (int) $item;
                    })->toArray();
                    $result = count($temp) > 0 ? array_intersect($temp, array_unique($visitingArray)) : array_unique($visitingArray);
                    $convertedArray = array_values($result);
                }
                $arr = [];
                foreach ($data as $keys => $i) {
                    if (in_array($i->id, $convertedArray) == true) {
                        $arr[] = $i;
                    }
                }
                $data = $arr;
                return view('client.default_page', compact('data', 'top10_a', 'visiting_a', 'agents', 'state', 'top10', 'visiting', 'ads_display', 'stat', 'city', 'ac_system'));
            }
            return view('client.default_page', compact('data', 'top10_a', 'visiting_a', 'agents', 'state', 'top10', 'visiting', 'ads_display', 'stat', 'city', 'ac_system'));
        }
    }
    public function blog_client()
    {
        $blogs = BlogsModel::where('blog_type', 'client')->orWhere('blog_type', 'both')->orderBy('id', 'DESC')->get();
        return view('client.blog-client', compact('blogs'));
    }
}
