<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\{Agent, Country, State, City, Client, Provider, Visiting, Review, Requestok};
use Illuminate\Support\Facades\DB;
use App\Helpers\AgentHelper;
use App\Helpers\AgentImgHelper;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;

use Carbon\Carbon;

class ProfileController extends Controller
{

    
    public function updateAccount()
    {
        $agent = Auth::guard('agent')->user();
        $countries = Country::all();
        $states = State::where(['country_id' => $agent->country])->get();
        $cities = City::where(['state_id' => $agent->state])->get();
        $timezones = DB::table('custom_timezones')->get();

        return view('agent.update-account', compact('agent', 'countries', 'states', 'cities', 'timezones'));
    }

    public function provider_2fa2(Request $request)
    {
        // dd($request->all());
        $ac_system = DB::table('agency_registration')->updateOrInsert(
            ['id' => auth()->guard('agent')->id()],
            [
                'F2A' => "OFF"
            ]
        );
        return redirect()->route('agent.dashboard')->with('message', 'Thank you for sharing this with us.');
    }
    public function provider_2fa(Request $request)
    {
        // dd($request->all());
        $ac_system = DB::table('agency_registration')->updateOrInsert(
            ['id' => auth()->guard('agent')->id()],
            [
                'F2A' => "ON"
            ]
        );
        return redirect()->route('agent.dashboard')->with('message', 'Thank you for sharing this with us.');
    }

    public function post_provider_2fa(Request $request)
    {
        $dataCheck = DB::table('agency_registration')->where(['id' => auth()->guard('agent')->id(), 'otp' => $request->votp])->first();
        if ($dataCheck == null) {
            return redirect('view-agent-2FA')->with('error', 'Invalid otp');
        } else {
            return redirect()->route('agent.dashboard');
        }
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
    public function resend_provider_code_2fa()
    {
        $otp = self::generate_random_string(6);
        $dataCheck = DB::table('agency_registration')->where(['id' => auth()->guard('agent')->id()])->update(['otp' => $otp]);
        $data = ['otp' => $otp, 'name' => auth()->guard('agent')->user()->agency_name];
        // dd($data);
        Mail::send(['text' => 'F2A-provider'], $data, function ($message) {
            $message->to(auth()->guard('agent')->user()->agency_email)->subject('OTP for two factor authentication');
            $message->from('admin@gmail.com', 'Aphrodite Collection');
        });
        return response()->json(["sucess_msg" => "OTP sent successfully"]);
    }

    public function updateAccountPost(Request $request)
    {

        if ($request->ajax()) {
            $agent = Auth::guard('agent')->user();

            Agent::where('id', $agent->id)->update([
                'visible_ads' => $request->visible_ads,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Reference status updated successfully!',
            ]);
        }

        $agent = Auth::guard('agent')->user();
        // dd($request->all());

        Agent::where('id', $agent->id)->update([
            // 'agency_name' => $request->agency_name,
            'agency_contact' => $request->agency_contact,
            'agency_number' => $request->agency_number,
            'agency_email' => $request->agency_email,
            'country' => $request->country,
            'state' => $request->state,
            'city' => $request->city,
            'time_zone' => $request->time_zone,
            'user_id' => $request->user_id,
            'password' => $request->password ? Hash::make($request->password) : $agent->password,
            'cpassword' => $request->cpassword ? Hash::make($request->cpassword) : $agent->password,
            'ques1' => $request->ques1,
            'ans1' => $request->ans1,
            'ques2' => $request->ques2,
            'ans2' => $request->ans2,
            'profile_view' => $request->profile_view,
            'schedule' => $request->schedule,
            'bio' => $request->bio,
            'visible_ads' => $request->visible_ads,
            'show_option' => $request->show_option,
        ]);

        return redirect()->back()->with('success', 'Your Account Updated!');
    }




    public function website_approval()
    {
        $agent = Agent::find(auth()->guard('agent')->id());
        return view('agent.website-approval', compact('agent'));
    }

    public function website_approval2(Request $request)
    {
        $web_site = json_encode($request->web_site);
        $agent = Agent::find(auth()->guard('agent')->id());
        $data = array('p_id' => $agent->id, 'listing' => $agent->agency_name, 'email' => $agent->agency_email, 'mob_no' => $agent->agency_number, 'comment' => $request->web_site[1], 'url' => $request->web_site[0]);
        Mail::send(['text' => 'web-site-mail'], $data, function ($message) use ($agent) {
            $message->to($agent->agency_email)->subject('website approval request');
            $message->from('nbtr420@gmail.com');
        });
        $provider = Agent::where(['id' => auth()->guard('agent')->id()])->update(['agency_website' => $web_site]);
        return redirect()->route('agent.profile.update.account')->with('success', 'Send Successfully');
    }

    public function updateHandle()
    {
        $agent = Auth::guard('agent')->user();
        return view('agent.update-handle', compact('agent'));
    }

    public function updateHandlePost(Request $request)
    {
        $agent = Agent::where('id', $request->id)->first();
        $agent->handle_name = $request->handle_name;
        $agent->save();
        return redirect()->back()->with('success', 'Your AC Handle Name Updated!');
    }

    public function checkHandleName(Request $request)
    {
        $models = [Provider::class, Agent::class, Client::class];
        $exits = false;

        foreach ($models as $model) {
            if ($model::where('handle_name', $request->name)->exists()) {
                $exits = true;
                break;
            }
        }

        return response()->json($exits);
    }

    public function manageActiveProviderView()
    {
        Session::forget('m_id');
        $agent = Agent::find(auth()->guard('agent')->id());
        return view('agent.mange-active-provider',compact('agent'));
    }

    public function manageActiveProvider(Request $request)
    {
        // dd($request->all());
        $id = $request->id;
        Session::put('m_id', $id);
        $provider = Provider::find($id);
        if (!$provider) {
            return redirect()->back()->with('error', 'Provider not found.');
        }
        $states = State::all();
        $cities = City::all();
        $timezones = DB::table('custom_timezones')->get();
        $okays = DB::table('request_ok_client')->where('provider_id', $provider->id)->count();
        $total_points = DB::table('agent_points_table')->where(['agent_id' => auth()->guard('agent')->id()])->first();
        $visiting = Visiting::where('provider_id', $id)->with('v_top_10', 'v_feature_ad', 'v_city', 'v_state', 'total_v_feature_ad', 'total_v_top_10', 'v_upgrade_price')->get();
        $profile = DB::table('upload_images')->where(['provider_id' => $id])->first();
        $gif_upgrade = DB::table('animated_gif')->where(['provider_id' => $id])->first();
        $total_gif_img = DB::table('gifimages')->get();
        $other_price = DB::table('other_upgrades_pricing')->first();
        $reqOk = Requestok::with('client_data', 'client_data.state', 'client_data.cities')
            ->where(['provider_id' => $id])
            ->get();
            $p_id = $request->id;
        Session::put('p_id', $p_id);
        $agent = Agent::find(auth()->guard('agent')->id());


        return view('agent.mange-active-provider', compact('id','p_id','agent', 'provider', 'states', 'cities', 'timezones', 'okays', 'total_points', 'visiting', 'profile', 'gif_upgrade', 'total_gif_img', 'other_price', 'reqOk'));
    }

    public function pro_update_ac_handle(Request $request)
    {
        // dd($request->all());
        $login_id = $request->p_id;
        if ($request->update_handle == 'update_handle') {
            $update_handle = Provider::where(['id' => $login_id])->update(['handle_name' => $request->handle_name]);
            return redirect()->route('agent.dashboard')->with('message', 'Thank you for sharing this with us.');
        } else {
            $models = [Provider::class, Agent::class, Client::class];
            $exits = false;

            foreach ($models as $model) {
                if ($model::where('handle_name', $request->handle_name)->exists()) {
                    $exits = true;
                    break;
                }
            }
            if ($exits) {
                return response()->json(['message1' => 'This name is already exist use different']);
            } else {
                return response()->json(['message3' => $request->handle_name, 'message2' => 'This name is available you can use']);
            }
        }
    }

    public function manageActiveProviderUpdate(Request $request)
    {
        // dd($request->all());
        $id = $request->id;
        $provider = Provider::find($id);
        $mess_sett = DB::table('provider_messaging_system')->where(['provider_id' => $id])->update(['time_zone' => $request->time_zone]);

        if ($request->city != $provider->city) {
            $pier_cings = json_encode($request->piercing);
            $details = json_encode($request->other_details);
            $update = Provider::find($id);
            $update->listing = $request->listing;
            $update->mob_no = $request->mob_no;
            $update->show_option = $request->show_option;
            $update->email = $request->email;
            $update->time_zone = $request->time_zone;
            $update->state = $request->state;
            $update->city = $request->city;
            $update->ac_since = $request->ac_since;
            $update->ok = $request->okays;
            $update->amount = $request->amount;
            $update->time = $request->time;
            $update->currency = $request->currency;
            $update->amount1 = $request->amount1;
            $update->time1 = $request->time1;
            $update->schedule = $request->schedule;
            $update->call = $request->call;
            $update->call_area = $request->call_area;
            $update->out_calls = $request->out_calls;
            $update->out_call_area = $request->out_call_area;
            $update->morning = $request->morning;
            $update->daytime = $request->daytime;
            $update->evening = $request->evening;
            $update->weekend = $request->weekend;
            $update->night = $request->night;
            $update->weekday = $request->weekday;
            $update->profile_view = $request->profile_view;
            $update->age = $request->age;
            $update->bust = $request->bust;
            $update->cup = $request->cup;
            $update->waist = $request->waist;
            $update->hips = $request->hips;
            $update->breast = $request->breast;
            $update->body_type = $request->body_type;
            $update->ethnicity = $request->ethnicity;
            $update->hair_color = $request->hair_color;
            $update->hair_length = $request->hair_length;
            $update->eye_color = $request->eye_color;
            $update->height1 = $request->height1;
            $update->height2 = $request->height2;
            $update->weight = $request->weight;
            $update->tattoos = $request->tattoos;
            $update->smoker = $request->smoker;
            $update->gromming = $request->gromming;
            $update->piercing = $pier_cings;
            $update->education = $request->education;
            $update->drink = $request->drink;
            $update->flower = $request->flower;
            $update->color = $request->color;
            $update->hobbies = $request->hobbies;
            $update->animel = $request->animel;
            $update->fragrance = $request->fragrance;
            $update->personality = $request->personality;
            $update->other_details = $details;
            $update->bio = $request->bio;
            $update->promotion = $request->promotion;
            $update->twitter = $request->twitter;
            $update->protect_image = $request->has('protect_image') ? $request->protect_image : 0;

            $update->save();

            $animated = DB::table('animated_gif')->where(['provider_id' => $id])->delete();
            $animated_images = DB::table('gifimages')->where(['provider_id' => $id])->delete();
            $top_10 = DB::table('top10_placement')->where(['provider_id' => $id])->delete();
            $featured = DB::table('feature_ad')->where(['provider_id' => $id])->delete();
            $vis = DB::table('visiting_ad')->where(['provider_id' => $id])->delete();
            return redirect()->back()->with('message', 'Provider Successfully Edited');
        } else {
            $pier_cings = json_encode($request->piercing);
            $details = json_encode($request->other_details);
            $update = Provider::find($id);
            $update->listing = $request->listing;
            $update->mob_no = $request->mob_no;
            $update->show_option = $request->show_option;
            $update->email = $request->email;
            $update->time_zone = $request->time_zone;
            $update->state = $request->state;
            $update->city = $request->city;
            $update->amount = $request->amount;
            $update->ac_since = $request->ac_since;
            $update->ok = $request->okays;
            $update->time = $request->time;
            $update->currency = $request->currency;
            $update->amount1 = $request->amount1;
            $update->time1 = $request->time1;
            $update->schedule = $request->schedule;
            $update->call = $request->call;
            $update->call_area = $request->call_area;
            $update->out_calls = $request->out_calls;
            $update->out_call_area = $request->out_call_area;
            $update->morning = $request->morning;
            $update->daytime = $request->daytime;
            $update->evening = $request->evening;
            $update->weekend = $request->weekend;
            $update->night = $request->night;
            $update->weekday = $request->weekday;
            $update->profile_view = $request->profile_view;
            $update->age = $request->age;
            $update->bust = $request->bust;
            $update->cup = $request->cup;
            $update->waist = $request->waist;
            $update->hips = $request->hips;
            $update->breast = $request->breast;
            $update->body_type = $request->body_type;
            $update->ethnicity = $request->ethnicity;
            $update->hair_color = $request->hair_color;
            $update->hair_length = $request->hair_length;
            $update->eye_color = $request->eye_color;
            $update->height1 = $request->height1;
            $update->height2 = $request->height2;
            $update->weight = $request->weight;
            $update->tattoos = $request->tattoos;
            $update->smoker = $request->smoker;
            $update->gromming = $request->gromming;
            $update->piercing = $pier_cings;
            $update->education = $request->education;
            $update->drink = $request->drink;
            $update->flower = $request->flower;
            $update->color = $request->color;
            $update->hobbies = $request->hobbies;
            $update->animel = $request->animel;
            $update->fragrance = $request->fragrance;
            $update->personality = $request->personality;
            $update->other_details = $details;
            $update->bio = $request->bio;
            $update->promotion = $request->promotion;
            $update->twitter = $request->twitter;
            $update->protect_image = $request->has('protect_image') ? $request->protect_image : 0;

            $update->save();

            return redirect()->route('agent.dashboard')->with('success', 'Thank you for sharing this with us.');
        }
    }

    public function visitingAdOption()
    {
        Session::forget('v_id');
        return view('agent.visiting-ad-option');
    }

    public function visitingAdOptionGet(Request $request)
    {
        $id = $request->id;
        if ($id == 'agent') {
            $login_id = auth()->guard('agent')->id();
            $data2 = Agent::find($id);
            $total_points = DB::table('agent_points_table')->where(['agent_id' => $login_id])->first();
            $profile = DB::table('agent_upload_images')->where(['agent_id' => $login_id])->first();
            $gif_upgrade = DB::table('animated_gif')->where(['agent_id' => $login_id])->first();
            $visiting = Visiting::where(['agent_id' => $login_id, 'type' => 'agent'])->with('v_top_10', 'v_feature_ad', 'v_city', 'v_state', 'total_v_feature_ad', 'total_v_top_10', 'v_upgrade_price')->get();
            $total_gif_img = DB::table('gifimages')->get();
            $other_price = DB::table('other_upgrades_pricing')->first();
            Session::put('v_id', 'agent');
        } else {
            $visiting = Visiting::where('provider_id', $id)->get();
            $total_points = DB::table('agent_points_table')->where(['agent_id' => auth()->guard('agent')->id()])->first();
            // dd($visiting);
            $total_gif_img = DB::table('gifimages')->get();
            $other_price = DB::table('other_upgrades_pricing')->first();
            Session::put('v_id', $id);
        }
        return view('agent.visiting-ad-option', compact('id', 'visiting', 'total_points', 'total_gif_img', 'other_price'));
    }

    public function createNewVisitingAdShow($id)
    {

        $data2 = Provider::find($id);
        $total_points = DB::table('agent_points_table')->where(['agent_id' => auth()->guard('agent')->id()])->first();
        $visiting = Visiting::where('provider_id', $id)->with('v_top_10', 'v_feature_ad', 'v_city', 'v_state', 'total_v_feature_ad', 'total_v_top_10', 'v_upgrade_price')->get();
        $profile = DB::table('upload_images')->where(['provider_id' => $id])->first();
        $gif_upgrade = DB::table('animated_gif')->where(['provider_id' => $id])->first();
        // $visiting_ad = Visiting::where('provider_id', $id)->with('v_top_10', 'v_feature_ad', 'v_city', 'v_state', 'total_v_feature_ad', 'total_v_top_10', 'v_upgrade_price')->get();
        // dd($visiting_ad);
        $total_gif_img = DB::table('gifimages')->get();
        $other_price = DB::table('other_upgrades_pricing')->first();

        return view('agent.create_new_visiting_ad1', compact('data2', 'visiting', 'total_points', 'profile', 'gif_upgrade', 'total_gif_img', 'other_price'));
    }

    public function createNewVisitingAd($id)
    {
        // dd($id);
        $points = DB::table('agent_points_table')->where('agent_id',auth()->guard('agent')->id())->first();
        $countries = Country::all();
        $states = State::all();
        $cities = City::all();
        if ($id == 'agent') {
            $name = auth()->guard('agent')->user()->agency_name;
            $id = 'agent';
            $provider = auth()->guard('agent')->user();
        } else {
            $provider = Provider::find($id);
            $name = $provider->listing;
            $id = $provider->id;
        }

        return view('agent.create-new-visiting-ad', compact('provider','points', 'name', 'id', 'countries', 'states', 'cities'));
    }

    public function storeCreateNewVisitingAd(Request $request)
    {
        // dd($request->all());
        $id = $request->id;
        if ($id == 'agent') {
            $login_id = auth()->guard('agent')->id();
            $visiting = Visiting::where(['agent_id' => $login_id, 'type' => 'agent'])->get();
            foreach ($visiting as $i) {
                if ($i->city == $request->city) {
                    return back()->with('message', 'You already have ad in this location please find this ad in your visiting ad option and edit it there.');
                }
            }
            $state = State::find($request->state);
            $city = City::find($request->city);
            $create_ad = DB::table('visiting_ad')->insertGetId([
                'agent_id' => $login_id,
                'name' => $request->name,
                'country' => $request->country,
                'state' => $request->state,
                'city' => $request->city,
                'donation_1' => json_encode($request->donation),
                'outcalls_1' => json_encode($request->outcalls_1),
                'outcalls_2' => json_encode($request->outcalls_2),
                'schedule' => json_encode($request->schedule),
                'ad_begins_on' => Carbon::now()->format('m/d/Y'),
                'ad_end_on' => $request->end_on_date,
                'status' => null,
                'points' => null,
                'type' => 'agent',
            ]);
            if ($create_ad) {
                $total_points = DB::table('agent_points_table')->where(['agent_id' => $login_id])->first();
                $insert_points = DB::table('agent_points_history')->insert(
                    [
                        'agent_id' => $login_id,
                        'total_points' => $total_points->points - 20,
                        'description' => '20 points used to purchase Visiting Ad Upgrade',
                        'deducted' => 20,
                        'city' => $request->city,
                        'state' => $request->state
                    ]
                );

                if ($request->schedule[0] == "By These Dates") {
                    $update_calender = DB::table('calendar_provider')->insert(['agent_id' => $login_id, 'visiting_ad_id' => $create_ad, 'title' => $city->name . ',' . $state->name, 'start' => Carbon::parse($request->schedule[1])->format('Y-m-d'), 'end' => Carbon::parse($request->schedule[2])->addDays(1)->format('Y-m-d'), 'color' => "#" . dechex(rand(0, 10000000)), 'type' => 'agent']);
                }

                if ($insert_points) {
                    $update_points = DB::table('agent_points_table')->where(['agent_id' => $login_id])->update(['points' => $total_points->points - 20]);
                }
            }
        } else {
            $login_id = auth()->guard('agent')->id();
            $provider = Provider::find($id);
            $visiting = Visiting::where('provider_id', $id)->get();
            foreach ($visiting as $i) {
                if ($i->city == $request->city) {
                    return back()->with('error', 'You already have ad in this location please find this ad in your visiting ad option and edit it there.');
                }
            }
            $state = State::find($request->state);
            $city = City::find($request->city);
            $create_ad = DB::table('visiting_ad')->insertGetId([
                'provider_id' => $request->id,
                'agent_id' => $login_id,
                'name' => $request->name,
                'country' => $request->country,
                'state' => $request->state,
                'city' => $request->city,
                'donation_1' => json_encode($request->donation),
                'outcalls_1' => json_encode($request->outcalls_1),
                'outcalls_2' => json_encode($request->outcalls_2),
                'schedule' => json_encode($request->schedule),
                'ad_begins_on' => Carbon::now()->format('m/d/Y'),
                'ad_end_on' => $request->end_on_date,
                'status' => null,
                'points' => null,
            ]);
            if ($create_ad) {
                $total_points = DB::table('agent_points_table')->where(['agent_id' => $login_id])->first();
                $insert_points = DB::table('agent_points_history')->insert(
                    [
                        'agent_id' => $login_id,
                        'total_points' => $total_points->points - 20,
                        'description' => '20 points used to purchase Visiting Ad Upgrade ( ' . $provider->listing . ' AC' . $provider->id . ' )',
                        'deducted' => 20,
                        'city' => $request->city,
                        'state' => $request->state
                    ]
                );

                if ($request->schedule[0] == "By These Dates") {
                    $update_calender = DB::table('calendar_provider')->insert(['provider_id' => $request->id, 'agent_id' => $login_id, 'visiting_ad_id' => $create_ad, 'title' => $city->name . ',' . $state->name, 'start' => Carbon::parse($request->schedule[1])->format('Y-m-d'), 'end' => Carbon::parse($request->schedule[2])->addDays(1)->format('Y-m-d'), 'color' => "#" . dechex(rand(0, 10000000))]);
                }

                if ($insert_points) {
                    $update_points = DB::table('agent_points_table')->where(['agent_id' => $login_id])->update(['points' => $total_points->points - 20]);
                }
            }
        }
        return redirect()->route('agent.dashboard')->with('success', 'Visiting Ad Successfully Added !');
    }

    public function createProvider()
    {
        $states = State::all();
        $timezones = DB::table('custom_timezones')->get();

        return view('agent.create-provider', compact('timezones', 'states'));
    }

    public function createProviderStore(Request $request)
    {
        $piercings = json_encode($request->piercing);
        $details = json_encode($request->other_details);
        $webSite = json_encode([$request->web_site, null, "0"]);

        //images
        $pic1 = $request->file('pic1') ? $this->storeImage($request->file('pic1')) : '';
        $pic2 = $request->file('pic2') ? $this->storeImage($request->file('pic2')) : '';
        $pic3 = $request->file('pic3') ? $this->storeImage($request->file('pic3')) : '';
        $pic4 = $request->file('pic4') ? $this->storeImage($request->file('pic4')) : '';

        $providerData = [
            'listing' => $request->listing,
            'agent_id' => auth()->guard('agent')->id(),
            'mob_no' => $request->mob_no,
            'show_option' => $request->show_option,
            'email' => $request->email,
            'time_zone' => $request->time_zone,
            'state' => $request->state,
            'city' => $request->city,
            'ac_since' => $request->ac_since,
            'ok' => $request->okays,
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
            'tattoos' => $request->tattoos,
            'smoker' => $request->smoker,
            'gromming' => $request->gromming,
            'piercing' => $piercings,
            'education' => $request->education,
            'drink' => $request->drink,
            'flower' => $request->flower,
            'color' => $request->color,
            'hobbies' => $request->hobbies,
            'animel' => $request->animel,
            'fragrance' => $request->fragrance,
            'personality' => $request->personality,
            'other_details' => $details,
            'bio' => $request->bio,
            'promotion' => $request->promotion,
            'twitter' => $request->twitter,
            'web_site' => $webSite,
            'pic1' => $pic1,
            'pic2' => $pic2,
            'pic3' => $pic3,
            'pic4' => $pic4,
            'protect_image' => $request->has('protect_image') ? $request->protect_image : 0,
        ];

        $insert = Provider::create($providerData);

        $gifts_points = DB::table('points_table')->insert(['provider_id' => $insert->id, 'points' => 20]);
        $login_id = DB::table('last_login')->insert(['provider_id' => $insert->id]);
        $insert_id = DB::table('upload_images')->insert(['provider_id' => $insert->id]);
        $setting_id = DB::table('provider_messaging_system')->insert(['provider_id' => $insert->id]);

        $data_arr = ['name' => $insert->listing];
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
            // return redirect('upload-images/' . $insert->id)->with('message', 'Provider Successfully Registered');
        }

        return redirect()->route('agent.dashboard')->with('success', 'Provider Successfully Added!');
    }

    public function agent_preview(Request $request)
    {

        // dd($request->id);
        $login_id = $request->id;
        $v_id = $request->v_id;
        $data = Agent::with('a_vis_ad', 'a_vis_ad.v_city')->find($login_id);
        // dd($data);
        $country = Country::find($data->country);
        $state = State::find($data->state);
        $city = City::find($data->city);
        $profile = DB::table('agent_upload_images')->where(['agent_id' => $login_id])->first();
        $provider_online = DB::table('agent_online_status')->where(['agent_id' => $login_id])->first();
        // $okay = DB::table('request_ok_client')->where(['provider_id' => $login_id])->get();
        $visiting = DB::table('visiting_ad')->where(['id' => $v_id])->first();
        // $review = Review::with('review_client')->where(['status' => 1, 'provider_id' => $login_id])->orderBy('created_at', 'DESC')->get();
        $last_login = DB::table('last_login')->where('agent_id', $login_id)->first();
        $provider_data = Provider::where(['agent_id' => $login_id, 'visibility_ad' => 0])->get();
        // dd($provider_data);
        $img=[];
        foreach ($provider_data as $i) {
            $upload_image = DB::table('upload_images')->where(['provider_id' => $i->id])->first();
            if ($upload_image->all_images != null) {
                $img[] = $upload_image;
            }
        }
        if ($login_id && $v_id) {
            // dd($state);
            $v_state = State::find($visiting->state);
            $v_city = City::find($visiting->city);
            return view('agent.agent-preview', compact('data', 'img', 'provider_data', 'state', 'v_state', 'v_city', 'city', 'profile', 'provider_online', 'visiting', 'last_login'));
        } else {
            return view('agent.agent-preview', compact('data', 'img', 'provider_data', 'country', 'state', 'city', 'profile', 'provider_online', 'visiting', 'last_login'));
        }





        // $agent_data = Agent::find(auth()->guard('agent')->id());
        // $provider_data = Provider::where(['agent_id' => auth()->guard('agent')->id(),'visibility_ad'=>0])->get();
        // foreach ($provider_data as $i) {
        //     $upload_image = DB::table('upload_images')->where(['provider_id' => $i->id])->first();
        //     if ($upload_image->all_images != null) {
        //         $img[] = $upload_image;
        //     }
        // }
        // $agent_image = DB::table('agent_upload_images')->where(['agent_id' => auth()->guard('agent')->id()])->first();
        // return view('agent.agent-preview', compact('agent_data', 'provider_data', 'img', 'agent_image'));
    }


    public function public_agent_preview(Request $request)
    {

        // dd($request->id);
        $login_id = $request->id;
        $v_id = $request->v_id;
        $data = Agent::with('a_vis_ad', 'a_vis_ad.v_city')->find($login_id);
        // dd($data);
        $country = Country::find($data->country);
        $state = State::find($data->state);
        $city = City::find($data->city);
        $profile = DB::table('agent_upload_images')->where(['agent_id' => $login_id])->first();
        $provider_online = DB::table('agent_online_status')->where(['agent_id' => $login_id])->first();
        // $okay = DB::table('request_ok_client')->where(['provider_id' => $login_id])->get();
        $visiting = DB::table('visiting_ad')->where(['id' => $v_id])->first();
        // $review = Review::with('review_client')->where(['status' => 1, 'provider_id' => $login_id])->orderBy('created_at', 'DESC')->get();
        $last_login = DB::table('last_login')->where('agent_id', $login_id)->first();
        // dd($state);
        $provider_data = Provider::where(['agent_id' => $login_id, 'visibility_ad' => 0])->get();
        $img = [];
        foreach ($provider_data as $i) {
            if ($i->profile_view == 'Public') {
                $upload_image = DB::table('upload_images')->where(['provider_id' => $i->id])->first();
                if ($upload_image->all_images != null) {
                    $img[] = $upload_image;

                }
            }
        }

        if ($login_id && $v_id) {
            // dd($state);
            $v_state = State::find($visiting->state);
            $v_city = City::find($visiting->city);
            return view('agent.public-agent-preview', compact('data', 'img', 'provider_data', 'state', 'v_state', 'v_city', 'city', 'profile', 'provider_online', 'visiting', 'last_login'));
        } else {
            return view('agent.public-agent-preview', compact('data', 'img', 'provider_data', 'country', 'state', 'city', 'profile', 'provider_online', 'visiting', 'last_login'));
        }
    }



    public function provider_photos_upload_policy(Request $request)
    {
        $p_id = $request->p_id;
        Session::put('p_id', $p_id);
        // dd($p_id);
        return view('agent.provider-photos-upload-policy', compact('p_id'));
    }

    public function update_provider_photos(Request $request)
    {
        $profile = DB::table('upload_images')->where(['provider_id' => Session::get('p_id')])->first();
        // dd($profile);
        return view('agent.update-provider-photos', compact('profile'));
    }

    public function agent_photos_upload_policy(Request $request)
    {
        return view('agent.agent-photos-upload-policy');
    }

    public function agent_update_photos(Request $request)
    {
        $profile = DB::table('agent_upload_images')->where(['agent_id' => auth()->guard('agent')->id()])->first();
        // dd($profile);
        return view('agent.update-agent-photos', compact('profile'));
    }

    // Store images
    protected function storeImage($file)
    {
        $fileName = rand(100000, 999999) . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('aphrodite_images/'), $fileName);
        return $fileName;
    }

    public function provider_img_submit_btn(Request $request)
    {
        // dd($request->all());
        $request->session()->forget('provider_session_file1');
        $request->session()->forget('provider_session_file2');
        $request->session()->forget('provider_session_file3');
        $request->session()->forget('provider_session_file4');
        $request->session()->forget('provider_session_file5');
        $request->session()->forget('provider_session_file6');

        $login_id = Session::get('p_id');
        $status = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['approval_status' => 2, 'file_charge' => 'discharge', 'created_at' => NOW(), 'updated_at' => NOW()]);
        return redirect()->back();
    }


    public function img_submit_btn(Request $request)
    {
        // dd($request->all());
        $request->session()->forget('provider_session_file1');
        $login_id = auth()->guard('agent')->id();
        $status = DB::table('agent_upload_images')->where(['agent_id' => $login_id])->update(['approval_status' => 2, 'file_charge' => 'discharge', 'created_at' => NOW(), 'updated_at' => NOW()]);
        return redirect()->back();
    }

    public function ad_publish_view(Request $request)
    {
        $login_id = $request->id;
        $data = Provider::with('states')->with('cities')->where(['id' => $login_id])->first();
        $profile = DB::table('upload_images')->where(['Provider_id' => $login_id])->first();
        // dd($data);
        return view('agent.ad-publish-view', compact('data', 'profile'));
    }

    public function edit_provider_photos(Request $request)
    {
        // dd('ok');
        // dd(Session::get('p_id'));
        $session = $request->session;
        $login_id = Session::get('p_id');
        // dd($login_id);
        $images = DB::table('upload_images')->where(['Provider_id' => $login_id])->first();
        if ($session == 'yes') {
            $file1 = $images->thumbnail;
            $file2 = $images->file2;
            $file3 = $images->file3;
            $file4 = $images->file4;
            $file5 = $images->file5;
            $file6 = $images->file6;

            Session::put(['provider_session_file1' => $file1]);
            Session::put(['provider_session_file2' => $file2]);
            Session::put(['provider_session_file3' => $file3]);
            Session::put(['provider_session_file4' => $file4]);
            Session::put(['provider_session_file5' => $file5]);
            Session::put(['provider_session_file6' => $file6]);
            $update = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['file_charge' => 'charge', 'approval_status' => 0, 'session_store' => 1]);
        }

        $img = $request->img;
        return view('agent.edit_image', compact('img'));
    }


    public function edit_agent_photos(Request $request)
    {
        // dd('ok');
        // dd($request->all());
        $session = $request->session;
        $login_id = auth()->guard('agent')->id();
        // dd($login_id);
        $images = DB::table('agent_upload_images')->where(['agent_id' => $login_id])->first();
        if ($session == 'yes') {
            $file1 = $images->thumbnail;

            Session::put(['provider_session_file1' => $file1]);
            $update = DB::table('agent_upload_images')->where(['agent_id' => $login_id])->update(['file_charge' => 'charge', 'approval_status' => 0, 'session_store' => 1]);
        }

        $img = $request->img;
        return view('agent.agent_edit_image', compact('img'));
    }

    public function edit_provider_photos2(Request $request)
    {
        $login_id = Session::get('p_id');
        // dd($login_id);
        if ($request->imgNo == 'thumb') {
            $var = AgentHelper::agent_edit_img($request->image_data);
            $insertFile = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['thumbnail' => $var, 'approval_status' => 0, 'file1_status' => '0', 'created_at' => NOW(), 'updated_at' => NOW()]);
        } else {
            $var = AgentHelper::agent_edit_img($request->image_data);
            $insertFile = DB::table('upload_images')->where(['Provider_id' => $login_id])->update([$request->imgNo => $var, 'approval_status' => 0, $request->imgNo . '_status' => '0', 'created_at' => NOW(), 'updated_at' => NOW()]);
        }
        return redirect()->route('agent.profile.provider.photos.update')->with('success', 'Image Successfully Uploaded');
    }


    public function edit_agent_photos2(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('agent')->id();
        // dd($login_id);
        $var = AgentImgHelper::agent_A_edit_img($request->image_data);
        $insertFile = DB::table('agent_upload_images')->where(['agent_id' => $login_id])->update(['thumbnail' => $var, 'approval_status' => 0, 'file1_status' => '0', 'created_at' => NOW(), 'updated_at' => NOW()]);
        return redirect()->route('agent.profile.agent.photos.update')->with('success', 'Image Successfully Uploaded');
    }

    public function remove_provider_images(Request $request)
    {

        $login_id = Session::get('p_id');
        if (($request->image == 1) && ((Session::has('provider_session_file1')))) {
            $delete = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['thumbnail' => Session::get('provider_session_file1'), 'file1_status' => 1]);
            return redirect()->back();
        } elseif ($request->image == 1) {

            $delete = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['thumbnail' => null, 'file1_status' => 1]);
            return redirect()->back();
        }

        if (($request->image == 2) && ((Session::has('provider_session_file2')))) {
            $delete = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['file2' => Session::get('provider_session_file2'), 'file2_status' => 1]);
            return redirect()->back();
        } elseif ($request->image == 2) {
            $delete = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['file2' => null, 'file2_status' => 1]);
            return redirect()->back();
        }

        if (($request->image == 3) && ((Session::has('provider_session_file3')))) {
            $delete = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['file3' => Session::get('provider_session_file3'), 'file3_status' => 1]);
            return redirect()->back();
        } elseif ($request->image == 3) {
            $delete = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['file3' => null, 'file3_status' => 1]);
            return redirect()->back();
        }

        if (($request->image == 4) && ((Session::has('provider_session_file4')))) {
            $delete = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['file4' => Session::get('provider_session_file4'), 'file4_status' => 1]);
            return redirect()->back();
        } elseif ($request->image == 4) {
            $delete = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['file4' => null, 'file4_status' => 1]);
            return redirect()->back();
        }

        if (($request->image == 5) && ((Session::has('provider_session_file5')))) {
            $delete = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['file5' => Session::get('provider_session_file5'), 'file5_status' => 1]);
            return redirect()->back();
        } elseif ($request->image == 5) {
            $delete = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['file5' => null, 'file5_status' => 1]);
            return redirect()->back();
        }

        if (($request->image == 6) && ((Session::has('provider_session_file6')))) {
            $delete = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['file6' => Session::get('provider_session_file6'), 'file6_status' => 1]);
            return redirect()->back();
        } elseif ($request->image == 6) {
            $delete = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['file6' => null, 'file6_status' => 1]);
            return redirect()->back();
        }
    }


    public function remove_agent_images(Request $request)
    {

        $login_id = auth()->guard('agent')->id();
        if (($request->image == 1) && ((Session::has('provider_session_file1')))) {
            $delete = DB::table('agent_upload_images')->where(['agent_id' => $login_id])->update(['thumbnail' => Session::get('provider_session_file1'), 'file1_status' => 1]);
            return redirect()->back();
        } elseif ($request->image == 1) {

            $delete = DB::table('agent_upload_images')->where(['agent_id' => $login_id])->update(['thumbnail' => null, 'file1_status' => 1]);
            return redirect()->back();
        }
    }

    public function provider_preview(Request $request)
    {
        // dd($request->all());
        $login_id = $request->id;
        $v_id = $request->v_id;
        $data = Provider::with('vis_ad', 'vis_ad.v_city')->find($login_id);
        $country = Country::find($data->country);
        $state = State::find($data->state);
        $city = City::find($data->city);
        $profile = DB::table('upload_images')->where(['provider_id' => $login_id])->first();
        $provider_online = DB::table('provider_online_status')->where(['provider_id' => $login_id])->first();
        $okay = DB::table('request_ok_client')->where(['provider_id' => $login_id])->get();
        $visiting = DB::table('visiting_ad')->where(['id' => $v_id])->first();
        $review = Review::with('review_client')->where(['status' => 1, 'provider_id' => $login_id])->orderBy('created_at', 'DESC')->get();
        $last_login = DB::table('last_login')->where('provider_id', $request->id)->first();
        // dd($state);
        if ($login_id && $v_id) {
            // dd($state);
            $v_state = State::find($visiting->state);
            $v_city = City::find($visiting->city);
            return view('agent.provider_preview', compact('data', 'state', 'v_state', 'v_city', 'city', 'profile', 'provider_online', 'okay', 'visiting', 'review', 'last_login'));
        } else {
            return view('agent.provider_preview', compact('data', 'country', 'state', 'city', 'profile', 'provider_online', 'okay', 'visiting', 'review', 'last_login'));
        }
    }

    public function provider_paid_images(Request $request)
    {
        $login_id = Session::get('p_id');
        $provider = Provider::find($login_id);
        $fname = $provider->fname;
        $t_points = DB::table('points_table')->where('provider_id', $login_id)->first();
        return view('agent.provider_paid_images', compact('fname', 't_points'));
    }

    public function provider_paid_images2(Request $request)
    {
        // dd($request->all());
        $login_id = Session::get('p_id');

        $images = DB::table('upload_images')->where(['Provider_id' => $login_id])->first();
        $charge = $request->charge;
        if ($charge == 'charge') {
            $file1 = $images->thumbnail;
            $file2 = $images->file2;
            $file3 = $images->file3;
            $file4 = $images->file4;
            $file5 = $images->file5;
            $file6 = $images->file6;

            Session::put(['provider_session_file1' => $file1]);
            Session::put(['provider_session_file2' => $file2]);
            Session::put(['provider_session_file3' => $file3]);
            Session::put(['provider_session_file4' => $file4]);
            Session::put(['provider_session_file5' => $file5]);
            Session::put(['provider_session_file6' => $file6]);

            $total_points = DB::table('points_table')->where(['provider_id' => $login_id])->first();
            // dd($total_points);
            $update_points = DB::table('points_table')->where(['provider_id' => $login_id])->update(['points' => $total_points->points - 20]);
            if ($update_points) {
                $insert_points = DB::table('points_history')->insert(
                    [
                        'provider_id' => $login_id,
                        'total_points' => $total_points->points - 20,
                        'description' => '20 points used to purchase for Provider Images',
                        'deducted' => 20,
                    ]
                );
                if ($insert_points) {
                    $update = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['file_charge' => $charge, 'approval_status' => 0, 'session_store' => 1]);
                    return redirect()->route('agent.profile.provider.photos.update');
                }
            }
        } else {
            $update = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['file_charge' => $charge]);
            return redirect()->route('agent.profile.provider.photos.update');
        }
    }

    public function agent_paid_images(Request $request)
    {
        $login_id = auth()->guard('agent')->id();
        $provider = Agent::find($login_id);
        $fname = $provider->agency_name;
        $t_points = DB::table('agent_points_table')->where('agent_id', $login_id)->first();
        return view('agent.agent_paid_images', compact('fname', 't_points'));
    }

    public function agent_paid_images2(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('agent')->id();

        $images = DB::table('agent_upload_images')->where(['agent_id' => $login_id])->first();
        $charge = $request->charge;
        if ($charge == 'charge') {
            $file1 = $images->thumbnail;

            Session::put(['provider_session_file1' => $file1]);

            $total_points = DB::table('agent_points_table')->where(['agent_id' => $login_id])->first();
            // dd($total_points);
            $update_points = DB::table('agent_points_table')->where(['agent_id' => $login_id])->update(['points' => $total_points->points - 20]);
            if ($update_points) {
                $insert_points = DB::table('agent_points_history')->insert(
                    [
                        'agent_id' => $login_id,
                        'total_points' => $total_points->points - 20,
                        'description' => '20 points used to purchase for Agent Images',
                        'deducted' => 20,
                    ]
                );
                if ($insert_points) {
                    $update = DB::table('agent_upload_images')->where(['agent_id' => $login_id])->update(['file_charge' => $charge, 'approval_status' => 0, 'session_store' => 1]);
                    return redirect()->route('agent.profile.agent.photos.update');
                }
            }
        } else {
            $update = DB::table('agent_upload_images')->where(['agent_id' => $login_id])->update(['file_charge' => $charge]);
            return redirect()->route('agent.profile.agent.photos.update');
        }
    }

    public function agent_ad_enable(Request $request)
    {
        // dd($request->all());
        $provider = Provider::where('id', $request->p_id)->first();
        // dd($provider);
        $login_id = auth()->guard('agent')->id();

        if ($provider) {
            if ($request->payType == 'paid') {
                $total_points = DB::table('agent_points_table')->where(['agent_id' => $login_id])->first();
                $update_points = DB::table('agent_points_table')->where(['agent_id' => $login_id])->update(['points' => $total_points->points - 10]);
                if ($update_points) {
                    $insert_points = DB::table('agent_points_history')->insert(
                        [
                            'agent_id' => $login_id,
                            'total_points' => $total_points->points - 10,
                            'description' => 'Activation Fee for ' . $provider->listing . '(AC' . $provider->id . ')',
                            'deducted' => 10,
                        ]
                    );
                }
                $provider->visibility_ad = $request->type;
                $provider->visibility_ad_date = Carbon::now()->addMonths(1);
                $provider->save();
                $visiting = DB::table('visiting_ad')->where('provider_id',$request->p_id)->update(['visibility_ad'=>$request->type]);
            } else {
                $provider->visibility_ad = $request->type;
                $provider->save();
                $visiting = DB::table('visiting_ad')->where('provider_id',$request->p_id)->update(['visibility_ad'=>$request->type]);
            }
            // return response()->json(['provider' => $provider]);
        }
        return redirect()->back();
    }
}
