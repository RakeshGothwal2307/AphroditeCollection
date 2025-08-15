<?php

namespace App\Http\Controllers\provider;

use App\Http\Controllers\Controller;
use App\Models\Provider;
use App\Models\Country;
use App\Models\{State, Visiting, Review,Agent,Client};
use App\Models\City;
use ProviderHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use App\Console\Commands\UploadImage;



class ProfileController extends Controller
{
    public function update_provider_account()
    {
        $login_id = auth()->guard('provider')->id();
        $data = Provider::find($login_id);
        return view('provider.update_provider_account', compact('data'));
    }

    public function update_provider_account2(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('provider')->id();
        if ($request->update == 'update_security') {
            $data = Provider::find($login_id)->update([
                'ques' => $request->ques,
                'ans' => $request->ans,
                'ques1' => $request->ques1,
                'ans1' => $request->ans1,
            ]);
            return redirect()->route('provider.dashboard')->with('message', 'Thank you for sharing this with us.');
        } else {
            if ($request->password != null) {
                if ($request->password == $request->cpassword) {
                    $data = Provider::find($login_id)->update([
                        'provider_id' => $request->fname,
                        'password' => Hash::make($request->password),
                        'cpassword' => Hash::make($request->cpassword),
                        'status' => $request->status,
                        'time_zone' => $request->time_zone,
                        'profile_view' => $request->profile_view,
                    ]);
                    return redirect()->route('provider.dashboard')->with('message', 'Thank you for sharing this with us.');
                } else {
                    return redirect()->back()->with('message', 'The password and confirmation password do not match.');
                }
            } else {
                $data = Provider::find($login_id)->update([
                    'provider_id' => $request->fname,
                    'time_zone' => $request->time_zone,
                    'profile_view' => $request->profile_view
                ]);
                return redirect()->route('provider.dashboard')->with('message', 'Thank you for sharing this with us.');
            }
        }
    }

    public function keep_alive_provider(Request $request)
    {
        // dd($request->all());
        $data = Provider::where('id', auth()->guard('provider')->id())->update([
            'keep_alive' => $request->keep_alive
        ]);
        return redirect()->back();
    }

    public function pro_update_ac_handle(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('provider')->id();
        if ($request->update_handle == 'update_handle') {
            $update_handle = Provider::where(['id' => $login_id])->update(['handle_name' => $request->handle_name]);
            return redirect()->route('provider.dashboard')->with('message', 'Thank you for sharing this with us.');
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

    public function create_new_visiting_ad_2()
    {
        $login_id = auth()->guard('provider')->id();
        $data = Provider::with('images')->find($login_id);
        $data2 = DB::table('upload_images')->where(['provider_id' => $login_id])->get();
        $all_country = Country::all();
        $country = Country::find($data->country);
        $state = State::find($data->state);
        $all_state = State::all();
        $city = City::find($data->city);
        $all_city = City::where('state_id', $data->state)->get();
        $okays = DB::table('request_ok_client')->where('provider_id', $login_id)->count();
        $feature_ad = DB::table('feature_ad')->where(['city' => $data->city, 'state' => $data->state, 'provider_id' => $login_id])->first();
        $top10 = DB::table('top10_placement')->where(['city' => $data->city, 'state' => $data->state, 'provider_id' => $login_id])->first();
        $gif_upgrade = DB::table('animated_gif')->where(['provider_id' => $login_id])->first();
        return view('provider.create_new_visiting_ad_2', compact('data', 'data2', 'country', 'state', 'city', 'gif_upgrade', 'all_country', 'all_state', 'all_city', 'okays', 'feature_ad', 'top10'));
    }

    public function visiting_ad_2_post(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('provider')->id();
        $provider = Provider::find($login_id);
        $mess_sett = DB::table('provider_messaging_system')->where(['provider_id' => $login_id])->update(['time_zone' => $request->time_zone]);

        if ($request->city != $provider->city) {
            $login_id = auth()->guard('provider')->id();
            $pier_cings = json_encode($request->piercing);
            $details = json_encode($request->other_details);
            $update = Provider::find($login_id);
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
            $animated = DB::table('animated_gif')->where(['provider_id' => $login_id])->delete();
            $animated_images = DB::table('gifimages')->where(['provider_id' => $login_id])->delete();
            $top_10 = DB::table('top10_placement')->where(['provider_id' => $login_id])->delete();
            $featured = DB::table('feature_ad')->where(['provider_id' => $login_id])->delete();
            $vis = DB::table('visiting_ad')->where(['provider_id' => $login_id])->delete();
            return redirect()->back()->with('message', 'Provider Successfully Edited');
        } else {
            $login_id = auth()->guard('provider')->id();
            $pier_cings = json_encode($request->piercing);
            $details = json_encode($request->other_details);
            $update = Provider::find($login_id);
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

            return redirect()->route('provider.dashboard')->with('message', 'Thank you for sharing this with us.');
        }
    }

    public function provider_photos_upload_policy()
    {
        return view('provider.provider_photos_upload_policy');
    }

    public function payment_history()
    {
        return view('provider.payment_history');
    }

    public function ad_publish_view()
    {
        $login_id = auth()->guard('provider')->id();
        $data = Provider::with('states')->with('cities')->where(['id' => $login_id])->first();
        $profile = DB::table('upload_images')->where(['Provider_id' => $login_id])->first();
        // dd($data);
        return view('provider.ad-publish-view', compact('data', 'profile'));
    }


    public function create_new_visiting_ad_2_1()
    {
        $id = auth()->guard('provider')->id();
        $data = Provider::find($id);
        $country = Country::all();
        $lastDate = Visiting::where('provider_id', $id)->latest()->first();
        return view('provider.create-new-visiting-ad-2-1', compact('data', 'country', 'lastDate'));
    }
    public function store_create_new_visiting_ad_2_1(Request $request)
    {
        $login_id = auth()->guard('provider')->id();
        $visiting = Visiting::where('provider_id', $login_id)->get();
        foreach ($visiting as $i) {
            if ($i->city == $request->city) {
                return back()->with('message', 'You already have ad in this location please find this ad in your visiting ad option and edit it there.');
            }
        }
        $state = State::find($request->state);
        $city = City::find($request->city);
        $create_ad = DB::table('visiting_ad')->insertGetId([
            'provider_id' => $request->id,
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
            $total_points = DB::table('points_table')->where(['provider_id' => $login_id])->first();
            $insert_points = DB::table('points_history')->insert(
                [
                    'provider_id' => $login_id,
                    'total_points' => $total_points->points - 20,
                    'description' => '20 points used to purchase Visiting Ad Upgrade',
                    'deducted' => 20,
                    'city' => $request->city,
                    'state' => $request->state
                ]
            );

            if ($request->schedule[0] == "By These Dates") {
                $update_calender = DB::table('calendar_provider')->insert(['provider_id' => $request->id, 'visiting_ad_id' => $create_ad, 'title' => $city->name . ',' . $state->name, 'start' => Carbon::parse($request->schedule[1])->format('Y-m-d'), 'end' => Carbon::parse($request->schedule[2])->addDays(1)->format('Y-m-d'), 'color' => "#" . dechex(rand(0, 10000000))]);
            }

            if ($insert_points) {
                $update_points = DB::table('points_table')->where(['provider_id' => $login_id])->update(['points' => $total_points->points - 20]);
            }
        }
        return redirect()->route('provider.dashboard')->with('ad_message', 'visiting ad successfully added');
    }

    public function edit_image()
    {
        return view('provider.edit_image');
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
            return view('provider.provider_preview', compact('data', 'state', 'v_state', 'v_city', 'city', 'profile', 'provider_online', 'okay', 'visiting', 'review', 'last_login'));
        } else {
            return view('provider.provider_preview', compact('data', 'country', 'state', 'city', 'profile', 'provider_online', 'okay', 'visiting', 'review', 'last_login'));
        }
    }



    public function update_provider_photos()
    {
        $login_id = auth()->guard('provider')->id();
        $profile = DB::table('upload_images')->where(['provider_id' => $login_id])->first();
        return view('provider.update-provider-photos', compact('profile'));
    }

    public function edit_provider_photos(Request $request)
    {
        // dd($request->all());
        $session = $request->session;
        $login_id = auth()->guard('provider')->id();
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
        return view('provider.edit_image', compact('img'));
    }

    public function edit_provider_photos2(Request $request)
    {
        // dd('ok22');
        $login_id = auth()->guard('provider')->id();
        if ($request->imgNo == 'thumb') {
            $var = ProviderHelper::provider_edit_img($request->image_data);
            $insertFile = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['thumbnail' => $var, 'approval_status' => 0, 'file1_status' => '0', 'created_at' => NOW(), 'updated_at' => NOW()]);
        } else {
            $var = ProviderHelper::provider_edit_img($request->image_data);
            $insertFile = DB::table('upload_images')->where(['Provider_id' => $login_id])->update([$request->imgNo => $var, 'approval_status' => 0, $request->imgNo . '_status' => '0', 'created_at' => NOW(), 'updated_at' => NOW()]);
        }
        return redirect()->route('update.provider.photos')->with('success', 'Image Successfully Uploaded');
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

        $login_id = auth()->guard('provider')->id();
        $status = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['approval_status' => 2, 'file_charge' => 'discharge', 'created_at' => NOW(), 'updated_at' => NOW()]);
        return redirect()->back();
    }

    public function provider_paid_images(Request $request)
    {
        $login_id = auth()->guard('provider')->id();
        $provider = Provider::find($login_id);
        $fname = $provider->fname;
        $t_points = DB::table('points_table')->where('provider_id', $login_id)->first();
        return view('provider.provider_paid_images', compact('fname', 't_points'));
    }

    public function provider_paid_images2(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('provider')->id();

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
                    return redirect()->route('update.provider.photos');
                }
            }
        } else {
            $update = DB::table('upload_images')->where(['Provider_id' => $login_id])->update(['file_charge' => $charge]);
            return redirect()->route('update.provider.photos');
        }
    }

    public function remove_provider_images(Request $request)
    {

        $login_id = auth()->guard('provider')->id();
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

    public function provider_2fa2(Request $request)
    {
        // dd($request->all());
        $ac_system = DB::table('providers')->updateOrInsert(
            ['id' => auth()->guard('provider')->id()],
            [
                'F2A' => "OFF"
            ]
        );
        return redirect()->route('provider.dashboard')->with('message', 'Thank you for sharing this with us.');
    }
    public function provider_2fa(Request $request)
    {
        // dd($request->all());
        $ac_system = DB::table('providers')->updateOrInsert(
            ['id' => auth()->guard('provider')->id()],
            [
                'F2A' => "ON"
            ]
        );
        return redirect()->route('provider.dashboard')->with('message', 'Thank you for sharing this with us.');
    }

    public function post_provider_2fa(Request $request)
    {
        $dataCheck = DB::table('providers')->where(['id' => auth()->guard('provider')->id(), 'otp' => $request->votp])->first();
        if ($dataCheck == null) {
            return redirect('view-provider-2FA')->with('error', 'Invalid otp');
        } else {
            return redirect()->route('provider.dashboard');
        }
    }

    public function website_approval()
    {
        $provider = Provider::find(auth()->guard('provider')->id());
        return view('provider.website-approval', compact('provider'));
    }

    public function website_approval2(Request $request)
    {
        // dd($request->web_site[0]);
        $web_site = json_encode($request->web_site);
        $provider = Provider::find(auth()->guard('provider')->id());
        $data = array('p_id' => $provider->id, 'listing' => $provider->listing, 'email' => $provider->email, 'mob_no' => $provider->mob_no, 'comment' => $request->web_site[1], 'url' => $request->web_site[0]);
        Mail::send(['text' => 'web-site-mail'], $data, function ($message) use ($provider) {
            $message->to($provider->email)->subject('website approval request');
            $message->from('nbtr420@gmail.com');
        });
        $provider = Provider::where(['id' => auth()->guard('provider')->id()])->update(['web_site' => $web_site]);
        return redirect()->route('create.new.visiting.ad.2')->with('message', 'Send Successfully');
    }
}
