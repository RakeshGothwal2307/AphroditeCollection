<?php

namespace App\Http\Controllers\client;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Client;
use App\Models\{ClientMail, Requestok, ClientProfile, Review, Notes, ClientNotes, ClientSent, Agent, blockfavrouiteProvider, AgentSent};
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
use App\Http\Controllers\TimeZoneController;
use Illuminate\Support\Facades\View;



class ClientProfileController extends Controller
{

    public function get_id()
    {
        $id = auth()->guard('member')->id();
        $data = Client::find($id);

        return $data;
    }
    public function update_ac_account()
    {
        $var = $this->get_id();
        $obj = TimeZoneController::Timezone($var->created_at);
        $country = Country::all();
        $state = State::all();
        // $state = State::where('country_id',$var->location)->get();
        $city = City::where(['state_id' => $var->states])->get();
        $profile = DB::table('client_profile')->where('client_id', $var->id)->first();
        return view('client.update-yo-ac-account', compact('var', 'state', 'country', 'city', 'profile'));
    }
    public function client_agent_preview($id = null)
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

        return view('client.agent-preview', compact('agent_data', 'provider_data', 'img', 'agent_image'));
    }

    public function update_ac_password()
    {
        $var = $this->get_id();
        $ac_system = DB::table('client_system_option')->where(['client_id' => $var->id])->first();
        return view('client.update-yo-ac-password', compact('var', 'ac_system'));
    }
    public function create_new_ques_ans()
    {
        $var = $this->get_id();
        return view('client.create-new-ques-ans', compact('var'));
    }
    public function update_ac_handle()
    {
        $var = ClientProfile::where('client_id', auth()->guard('member')->id())->first();
        return view('client.update-handle', compact('var'));
    }

    public function update_ac_profile()
    {
        $var = $this->get_id();
        $data = ClientProfile::where('client_id', auth()->guard('member')->id())->first();
        $c_profile = Client::with('client_last_login')->find($var->id);
        return view('client.update-yo-ac-profile', compact('var', 'data', 'c_profile'));
    }

    public function update_ac_photos()
    {
        $var = $this->get_id();
        return view('client.upload-photos-yo-profile');
    }
    public function post_update_ac_profile(Request $request)
    {
        // dd($request->all());
        $insert = ClientProfile::updateOrInsert([
            'client_id' => auth()->guard('member')->id()
        ], [
            'name' => $request->name,
            'ethnic' => $request->ethnic,
            'birth_year' => $request->birth_year,
            'twitter' => $request->twitter,
            'contact_method' => json_encode($request->contact_method),
            'personality' => $request->personality,
            'education' => $request->education,
            'employment' => $request->employment,
            'intrests' => $request->intrests,
            'height' => $request->height,
            'body_type' => $request->body_type,
            'facial_hair' => $request->facial_hair,
            'tattoos' => $request->tattoos,
            'genderqueer' => $request->genderqueer,
            'smoking' => $request->smoking,
            'cannabis' => $request->cannabis,
            'alchol_consume' => $request->alcohol_consume,
            'recreational_drugs' => $request->recreational_drugs,
            'health_issue' => $request->health_issue,
            'skin' => $request->skin,
            'c_age' => $request->c_age,
            'others' => $request->others,
            'amputee' => $request->amputee,
            'physical_issue' => $request->physical_issue,
            'overwieght' => $request->overweight,
            'dentist' => $request->dentist,
            'allergies' => $request->allergies,
            'partner_friend' => $request->partner_friend,
            'visit_length' => $request->visit_length,
            'Lightning' => $request->Lightning,
            'music' => $request->music,
            'photo_video' => $request->photo_video,
            'shower_access' => $request->shower_access,
            'shower_prefrences' => $request->shower_prefrences,
            'c_personality' => $request->c_personality,
            'c_body_type' => $request->c_body_type,
            'lotion_perfumes' => $request->lotion_perfumes,
            'companion_clothing_choice' => $request->companion_clothing_choice,
            'companion_shoe_choice' => $request->companion_shoe_choice,
            'bio' => $request->bio,
            'alchol' => $request->alchol,
            'client_review' => $request->client_review
        ]);
        $updateProfileStatus = Client::where('id', auth()->guard('member')->id())->update(['client_profile_status' => 1]);
        if ($request->contact_method[0] == 'phone') {
            $updateclient = Client::where('id', auth()->guard('member')->id())->update(['cell_phone' => $request->contact_method[1]]);
        } elseif ($request->contact_method[0] == 'email') {
            $updateclient = Client::where('id', auth()->guard('member')->id())->update(['email' => $request->contact_method[1]]);
        }
        $var = ClientProfile::where('client_id', auth()->guard('member')->id())->first();
        if ($var->handle == null) {
            return view('client.update-handle', compact('var'));
        }
        return redirect()->route('client.dashbord')->with('message', 'Profile updated Successfully');
    }

    public function update_ac_renew()
    {
        $var = $this->get_id();
        $total_point = DB::table('client_points_table')->where(['client_id' => $var->id])->first();
        return view('client.client-registration-renew', compact('var', 'total_point'));
    }
    public function update_ac_password_2(Request $request)
    {
        $update_password = Client::where(['id' => $this->get_id()->id])->update(['password' => Hash::make($request->password), 'cpassword' => Hash::make($request->confirmpassword)]);
        return redirect()->route('client.dashbord')->with('message', 'Password Changed Successfully');
    }

    public function update_new_ques_ans(Request $request)
    {

        $update_ques = Client::where(['id' => $this->get_id()->id])->update(['s_que' => $request->s_que, 's_ans' => $request->ans, 's_que2' => $request->s_que2, 's_ans2' => $request->ans2]);
        return redirect()->route('client.dashbord')->with('message', 'Thank you for sharing this with us.');
    }
    public function update_ac_account2(Request $request)
    {
        // dd($request->all());
        $update_account = Client::where(['id' => $this->get_id()->id])->update(['email' => $request->email, 'time_zone' => $request->time_zone, 'states' => $request->state, 'city' => $request->city]);
        $var = DB::table('client_messaging_system')->where('client_id', $this->get_id()->id)->update(['time_zone' => $request->time_zone]);

        return redirect()->route('client.dashbord')->with('message', 'Thank you for sharing this with us.');
    }
    public function update_ac_handle2(Request $request)
    {
        // dd('ok');
        if ($request->update_handle == 'update_handle') {
            $update_handle = ClientProfile::where(['client_id' => $this->get_id()->id])->update(['handle' => $request->handle_name]);
            $update_handle = Client::where(['id' => $this->get_id()->id])->update(['handle_name' => $request->handle_name]);
            return redirect()->route('client.dashbord')->with('message', 'Updated Successfully');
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
                return redirect('/update-ac-handle')->with('message1', 'This name is already exist use different');
            } else {
                return redirect('/update-ac-handle')->with(['message3' => $request->handle_name, 'message2' => 'This name is available you can use']);
            }
        }
    }

    public function client_renew_pricing(Request $request)
    {
        // dd($request->all());
        $client = $this->get_id();
        $client_exp = Carbon::createFromFormat('d-m-y', Carbon::parse($client->client_expiration)->format('d-m-y'));
        $diff = Carbon::createFromFormat('d-m-y', Carbon::now()->format('d-m-y'))->diffInDays($client_exp);
        $var = DB::table('renew_table')->where(['renewal_month' => $request->data])->first();
        if ($request->ac_status == "expire") {
            if ($request->data == '1month') {
                $expDate = Carbon::now()->addMonth(1)->format('Y-m-d H:i:s');
            } elseif ($request->data == '3month') {
                $expDate = Carbon::now()->addMonth(3)->format('Y-m-d H:i:s');
            } elseif ($request->data == '6month') {
                $expDate = Carbon::now()->addMonth(6)->format('Y-m-d H:i:s');
            } elseif ($request->data == '1year') {
                $expDate = Carbon::now()->addMonth(12)->format('Y-m-d H:i:s');
            }
        } else {
            if ($request->data == '1month') {
                $diff1 = Carbon::createFromFormat('d-m-y', Carbon::now()->format('d-m-y'))->addMonth(1);
                $expDate = $diff1->addDay($diff)->format('Y-m-d H:i:s');
            } elseif ($request->data == '3month') {
                $diff1 = Carbon::createFromFormat('d-m-y', Carbon::now()->format('d-m-y'))->addMonth(3);
                $expDate = $diff1->addDay($diff)->format('Y-m-d H:i:s');
            } elseif ($request->data == '6month') {
                $diff1 = Carbon::createFromFormat('d-m-y', Carbon::now()->format('d-m-y'))->addMonth(6);
                $expDate = $diff1->addDay($diff)->format('Y-m-d H:i:s');
            } elseif ($request->data == '1year') {
                $diff1 = Carbon::createFromFormat('d-m-y', Carbon::now()->format('d-m-y'))->addMonth(12);
                $expDate = $diff1->addDay($diff)->format('Y-m-d H:i:s');
            }
        }
        $var2 = TimeZoneController::Timezone($expDate);
        // dd($var2);
        return response()->json(['var' => $var, 'var2' => $var2]);
    }
    public function client_renew_vip(Request $request)
    {
        $client = $this->get_id();
        $client_exp = Carbon::createFromFormat('d-m-y', Carbon::parse($client->vip_upgrade)->format('d-m-y'));
        $diff = Carbon::createFromFormat('d-m-y', Carbon::now()->format('d-m-y'))->diffInDays($client_exp);
        $var = DB::table('vip_renew_table')->where(['renewal_period' => $request->data])->first();
        if ($request->ac_status == "expire") {
            if ($request->data == '1day') {
                $expDate = Carbon::now()->addDay(1)->format('Y-m-d H:i:s');
            } elseif ($request->data == '1week') {
                $expDate = Carbon::now()->addDay(7)->format('Y-m-d H:i:s');
            } elseif ($request->data == '1month') {
                $expDate = Carbon::now()->addMonth(1)->format('Y-m-d H:i:s');
            }
        } else {
            if ($request->data == '1day') {
                $diff1 = Carbon::createFromFormat('d-m-y', Carbon::now()->format('d-m-y'))->addDay(1);
                $expDate = $diff1->addDay($diff)->format('Y-m-d H:i:s');
            } elseif ($request->data == '1week') {
                $diff1 = Carbon::createFromFormat('d-m-y', Carbon::now()->format('d-m-y'))->addDay(7);
                $expDate = $diff1->addDay($diff)->format('Y-m-d H:i:s');
            } elseif ($request->data == '1month') {
                $diff1 = Carbon::createFromFormat('d-m-y', Carbon::now()->format('d-m-y'))->addMonth(1);
                $expDate = $diff1->addDay($diff)->format('Y-m-d H:i:s');
            }
        }
        $var2 = TimeZoneController::Timezone($expDate);
        return response()->json(['var' => $var, 'var2' => $var2]);
    }

    public function update_ac_renew1(Request $request)
    {
        // dd($request->all());
        $type = $request->type;
        $total_point = $request->total_points;
        $point = $request->points;
        $expiry_date = $request->expiry_date;
        $duration = $request->duration;
        return view('client.client-registration-renewal2', compact('total_point', 'point', 'expiry_date', 'duration', 'type'));
    }

    public function update_ac_renew1_ajax(Request $request)
    {
        $usd = $request->point - $request->data;
        return response()->json(['usd' => $usd]);
    }

    public function update_ac_renew3(Request $request)
    {
        $login_id = auth()->guard('member')->id();
        $client = Client::find($login_id);
        $duration = $request->duration;
        $expiry_date = $request->expiry_date;
        $tPoint = $request->tPoint;
        $usdPoint = $request->usdPoint;
        $type = $request->type;
        $val = intval(str_replace('month', '', $duration));
        $client_total_points = DB::table('client_points_table')->where(['client_id' => $login_id])->first();
        if ($type == 'membership_extend') {
            $client_points_table = DB::table('client_points_table')->where(['client_id' => $login_id])->update(
                ['points' => $client_total_points->points - $tPoint]
            );
            $client_points_history = DB::table('client_points_history')->insert([
                'client_id' => $login_id,
                'total_points' => $client_total_points->points - $tPoint,
                'description' => 'Points deducted for Membership Renewal for ' . ($duration) . '.',
                'deducted' => $tPoint,
            ]);
            $client_registration = DB::table('client_registration')->where(['id' => $login_id])->update(
                ['client_expiration' => Carbon::parse($expiry_date)->format('Y-m-d H:i:s'), 'account_expire_status' => 0]
            );

            $data = ['expiry_date' => $expiry_date, 'point' => $tPoint, 'c_id' => $client->id, 'type' => 'membership'];
            Mail::send(['text' => 'renew-account-mail'], $data, function ($message) use ($client) {
                $message->to($client->email)->subject('Aphrodite Collection Profile Renew Receipt');
                $message->from('admin@gmail.com', 'Aphrodite Collection');
            });

            return redirect()->route('client.dashbord')->with('message', 'Membership Extend Successfully');
        } elseif ($type == 'okays') {
            $client_points_table = DB::table('client_points_table')->where(['client_id' => $login_id])->update(
                ['points' => $client_total_points->points - $tPoint]
            );
            $client_points_history = DB::table('client_points_history')->insert([
                'client_id' => $login_id,
                'total_points' => $client_total_points->points - $tPoint,
                'description' => 'Points deducted for Vip membership for ' . ($duration) . '.',
                'deducted' => $tPoint,
            ]);
            $client_registration = DB::table('client_registration')->where(['id' => $login_id])->update(
                ['vip_upgrade' => Carbon::parse($expiry_date)->format('Y-m-d H:i:s'), 'vip_upgrade_date' => Carbon::now()->format('Y-m-d H:i:s')]
            );

            $data = ['expiry_date' => $expiry_date, 'point' => $tPoint, 'c_id' => $client->id, 'type' => 'vip'];
            Mail::send(['text' => 'renew-account-mail'], $data, function ($message) use ($client) {
                $message->to($client->email)->subject('Aphrodite Collection VIP Upgrade Receipt');
                $message->from('admin@gmail.com', 'Aphrodite Collection');
            });
            return redirect()->route('client.dashbord')->with('message', 'Vip Membership Extend Successfully');
        } else {
            return view('client.client-registration-renewal3', compact('duration', 'expiry_date', 'tPoint', 'usdPoint', 'usd', 'type'));
            // dd($request->all());
        }
    }


    public function upgrade_ac_account()
    {
        $var = $this->get_id();
        $total_point = DB::table('client_points_table')->where(['client_id' => $var->id])->first();
        return view('client.cleint-membership-renew', compact('var', 'total_point'));
    }

    public function ac_system_options()
    {
        $var = $this->get_id();
        $ac_system = DB::table('client_system_option')->where(['client_id' => $var->id])->first();
        // dd($ac_system);
        return view('client.ac-system-option', compact('var', 'ac_system'));
    }

    public function client_2fa(Request $request)
    {
        $ac_system = DB::table('client_system_option')->updateOrInsert(
            ['client_id' => auth()->guard('member')->id()],
            [
                'client_id' => auth()->guard('member')->id(),
                'F2A' => "ON"
            ]
        );
        return redirect()->route('client.dashbord')->with('message', 'Thank you for sharing this with us.');
    }

    public function client_2fa2(Request $request)
    {
        $ac_system = DB::table('client_system_option')->updateOrInsert(
            ['client_id' => auth()->guard('member')->id()],
            [
                'client_id' => auth()->guard('member')->id(),
                'F2A' => "OFF"
            ]
        );
        return redirect()->route('client.dashbord')->with('message', 'Thank you for sharing this with us.');
    }
    public function post_client_2fa(Request $request)
    {
        $dataCheck = DB::table('client_system_option')->where(['client_id' => auth()->guard('member')->id(), 'otp' => $request->votp])->first();
        if ($dataCheck == null) {
            return redirect('view-client-2FA')->with('error', 'Invalid otp');
        } else {
            return redirect()->route('client.dashbord');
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
    public function resend_code_2fa()
    {
        $otp = self::generate_random_string(6);
        $dataCheck = DB::table('client_system_option')->where(['client_id' => auth()->guard('member')->id()])->update(['otp' => $otp]);
        $data = ['otp' => $otp, 'name' => auth()->guard('member')->user()->handle_name];
        Mail::send(['text' => 'F2A'], $data, function ($message) {
            $message->to(auth()->guard('member')->user()->email)->subject('OTP for two factor authentication');
            $message->from('admin@gmail.com', 'Aphrodite Collection');
        });
        return response()->json(["sucess_msg" => "OTP sent successfully"]);
    }

    public function ac_system_options2(Request $request)
    {
        $var = $this->get_id();
        $ac_system = DB::table('client_system_option')->updateOrInsert(
            ['client_id' => $var->id],
            [
                'client_id' => $var->id,
                'email' => $request->email,
                'pm_email_notification' => $request->email_notification,
                'appointment' => $request->appointment,
                'okay' => $request->okay,
                'trangender' => $request->trangender,
                'online' => $request->online,
                'contact' => $request->contact,
                'visiting' => $request->visiting,
                'execute_visiting' => $request->execute_visiting,
                'booking_agent_individual' => $request->booking_agent_individual,
                'keep_alive' => $request->keep_alive,
            ]
        );
        if ($request->email) {
            $data2 = DB::table('client_tracking')->where(['client_id' => $var->id])->update(['email' => $request->email]);
        }
        if ($request->email_notification) {
            $var = DB::table('client_messaging_system')->updateOrInsert(['client_id' => $var->id], ['pm_email_notification' => $request->email_notification]);
        }
        return redirect()->route('client.dashbord')->with('message', 'Thank you for sharing this with us.');
    }
    public function ac_system_options3(Request $request)
    {
        // dd($request->all());
        $var = $this->get_id();
        $ac_system = DB::table('client_system_option')->updateOrInsert(
            ['client_id' => $var->id],
            [
                'client_id' => $var->id,
                'online' => $request->online,
                'contact' => $request->contact,
                'visiting' => $request->visiting,
                'execute_visiting' => $request->execute_visiting,
                'booking_agent_individual' => $request->booking_agent_individual,
            ]
        );
        if ($request->email) {
            $data2 = DB::table('client_tracking')->where(['client_id' => $var->id])->update(['email' => $request->email]);
        }
        if ($request->email_notification) {
            $var = DB::table('client_messaging_system')->updateOrInsert(['client_id' => $var->id], ['pm_email_notification' => $request->email_notification]);
        }
        return redirect()->route('client.dashbord')->with('message', 'Thank you for sharing this with us.');
    }

    public function request_appointment_by_client($id)
    {
        $var = Provider::with('states', 'cities')->find($id);
        $block_client = DB::table('block_client')
            ->where('client_id', auth()->guard('member')->id())
            ->where('provider_id', $id)
            ->where('status', 1) // Check if status is 0
            ->exists();
        if ($block_client) {
            $name = $var->listing;
            $id = $var->id;
            return view('admirer_alert', compact('name', 'id'));
        }

        $var2 = Client::find($this->get_id()->id);
        // dd($var2->states);
        $state = State::where(['id' => $var2->states])->first();
        $city = City::where(['id' => $var2->city])->first();
        $var3 = DB::table('upload_images')->where(['provider_id' => $id])->first();
        $oks = Requestok::where(['client_id' => $this->get_id()->id])->get()->count();
        $str = "Basic Plus $oks (or greater)";
        $type = "Request Appointment";
        if ($str == $var->profile_view || $var->profile_view == 'Public' || $var->profile_view == "Members Only") {
            return view('client.request-appointment-by-client', compact('var', 'var2', 'var3', 'state', 'city'));
        } else {
            return view('client.contact-opction', compact('var', 'var2', 'var3', 'state', 'city', 'type', 'oks'));
        }
    }

    public function post_request_appointment(Request $request)
    {
        // dd($request->all());
        $provider = Provider::find($request->p_id);
        // dd($provider);
        $client = Client::find(auth()->guard('member')->id());
        $random = rand(100000, 999999);
        $setting = DB::table('provider_messaging_system')->where('provider_id', $request->p_id)->first();
        $ac_system = DB::table('client_system_option')->where(['client_id' => auth()->guard('member')->id()])->first();
        // dd($request->all(), $setting);

        if ($request->req_type == 'Pre-Screening') {
            $data = [
                'client_id' => auth()->guard('member')->id(),
                'provider_id' => $request->p_id,
                'agent_id' => optional($provider)->agent_id,
                'client_full_id' => $request->client_full_id,
                'req_type' => $request->req_type,
                'app_type' => $request->app_type,
                'app_city' => $request->app_city,
                'provider_personal_mess' => $request->provider_personal_mess,
                'contact' => $request->contact,
                'pre_contact' => $request->pre_contact,
                'text_perfer' => $request->text_perfer ?? null,
                'client_name' => $request->client_name,
                'sender' => $client->handle_name,
                'reciever' => $provider->handle_name,
                // 'text_perfer' => $request->text_perfer ?? null,

            ];
            if ($request->submit == 'preview') {
                $mail = Mail::send(['text' => 'prescreening'], $data, function ($message) use ($provider, $client) {
                    $message->to($provider->email)->subject('Pre-Screening Request');
                    $message->from($client->email, 'Aphrodite Collection');
                });
                return redirect()->back()->with('message', 'Preview Mail Send Successfully');
            } else {
                if ($provider->agent_id != null) {
                    $setting = DB::table('provider_messaging_system')->Where('agent_id', $provider->agent_id)->first();
                }
                if ($setting != null && $setting->request_to == "to_email") {
                    // dd('ok');
                    $mail = Mail::send(['text' => 'prescreening'], $data, function ($message) use ($provider, $client) {
                        $message->to($provider->email)->subject('Pre-Screening Request');
                        $message->from($client->email, 'Aphrodite Collection');
                    });
                    return redirect()->route('client.dashbord');
                }
                // dd('ok1');
                if ($setting->allow_email_notify == 'yes' && $setting != null && $setting->request_to == "my_mailbox") {
                    $data_arr = ['req_type' => $request->req_type, 'c_name' => $client->handle_name, 'p_name' => $provider->handle_name, 'p_data' => $provider];
                    Mail::send(['text' => 'new-request-prescreen-provider'], $data_arr, function ($message) use ($provider, $client) {
                        $message->to($provider->email)->subject('Aphrodite Collection Pre-Screening request notification');
                        $message->from($client->email, "Aphrodite Collection");
                    });
                }
                // dd('ok2');
                $check = DB::table('provider_messaging_system')->where('provider_id', $request->p_id)->get();
                $maildata = ClientMail::create(['unique_mail_id' => $random, 'client_id' => auth()->guard('member')->id(), 'provider_id' => $request->p_id, 'agent_id' => optional($provider)->agent_id, 'mail_type' => 'Pre-Screening', 'client_msg' => $data]);

                $newId = $maildata->id;
                $unique_id = $maildata->unique_mail_id;
                // dd($unique_id);
                $client_sent = ClientSent::create([
                    'unique_mail_id' => $unique_id,
                    'client_mail_id' => $newId,
                    'client_id' => auth()->guard('member')->id(),
                    'provider_id' => $request->p_id,
                    'agent_id' => optional($provider)->agent_id,
                    'sender' => 'client',
                    'receiver' => 'provider',
                    'message' => json_encode($data),
                    'mail_type' => $request->req_type,
                ]);

                return redirect()->route('client.dashbord');
            }
        } elseif ($request->req_type == 'Appointment Request') {
            $random = rand(100000, 999999);
            $data = [
                'client_id' => auth()->guard('member')->id(),
                'provider_id' => $request->p_id,
                'client_full_id' => $request->client_full_id,
                'agent_id' => optional($provider)->agent_id,
                'req_type' => $request->req_type,
                'app_date' => $request->app_date,
                'app_time' => $request->app_time,
                'app_length' => $request->app_length,
                'app_type' => $request->app_type,
                'app_city' => $request->app_city,
                'inq_provider_past' => json_encode($request->inq_provider_past_1),
                'vis_provider_past' => json_encode($request->vis_provider_past),
                'client_name' => $request->client_name,
                'residence_city' => $request->residence_city,
                'contact1' => $request->contact1,
                'pre_contact1' => $request->pre_contact1,
                'text_perfer' => $request->text_perfer,
                'message' => $request->message,
                'msgs' => $request->message,
                'sender' => $client->handle_name,
                'reciever' => $provider->handle_name,
            ];
            
            if ($request->submit == 'preview') {
                $maildata = ClientMail::create(['unique_mail_id' => $random, 'client_id' => auth()->guard('member')->id(), 'provider_id' => $request->p_id, 'agent_id' => optional($provider)->agent_id, 'mail_type' => 'Appointment Request', 'client_msg' => $data]);
                $data = ['p_id' => $provider->id, 'c_id' => $client->id, 'mail' => $maildata->id];
                $mail = Mail::send(['text' => 'email-appointment-request-client-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($provider->email)->subject('Appointment Request');
                    $message->from($client->email);
                });
                $delete_mail = DB::table('client_mails')->where(['id' => $maildata->id])->delete();
                
                return redirect()->back()->with('message', 'Preview Mail Send Successfully');
            } else {
                // dd('ok');
                $check = DB::table('provider_messaging_system')->where('provider_id', $request->p_id)->first();
                // dd($data,$setting);
                if ($setting != null && $setting->request_to == "to_email") {
                    // $maildata = ClientMail::create(['unique_mail_id' => $random, 'client_id' => auth()->guard('member')->id(), 'provider_id' => $request->p_id, 'mail_type' => 'Appointment Request', 'client_msg' => $data]);
                    // $data2 = ['odata' => $data, 'msgs' => $data['message']];
                    // dd('ok1');
                    $mail = Mail::send(['text' => 'appointment-request-mail'], $data, function ($message) use ($provider, $client) {
                        $message->to($provider->email)->subject('Appointment Request');
                        $message->from($client->email, 'Aphrodite Collection');
                    });
                    return redirect()->route('client.dashbord');
                }
                // dd($check);
                if ($check->request_to == 'to_email' && $check != null) {
                    dd('ok2');

                    $maildata = ClientMail::create(['unique_mail_id' => $random, 'client_id' => auth()->guard('member')->id(), 'provider_id' => $request->p_id, 'agent_id' => optional($provider)->agent_id, 'mail_type' => 'Appointment Request', 'client_msg' => $data]);
                    $data = ['p_id' => $provider->id, 'c_id' => $client->id, 'mail' => $maildata->id];
                    $mail = Mail::send(['text' => 'email-appointment-request-client-mail'], $data, function ($message) use ($provider, $client) {
                        $message->to($provider->email)->subject('Appointment Request');
                        $message->from($client->email);
                    });
                    $delete_mail = DB::table('client_mails')->where(['id' => $maildata->id])->delete();
                    return redirect()->route('client.dashbord');
                }
                $maildata = ClientMail::create(['unique_mail_id' => $random, 'client_id' => auth()->guard('member')->id(), 'provider_id' => $request->p_id, 'agent_id' => optional($provider)->agent_id, 'mail_type' => 'Appointment Request', 'client_msg' => $data]);
                $newId = $maildata->id;
                $unique_id = $maildata->unique_mail_id;
                $client_sent = ClientSent::create([
                    'unique_mail_id' => $unique_id,
                    'client_mail_id' => $newId,
                    'client_id' => auth()->guard('member')->id(),
                    'provider_id' => $request->p_id,
                    'agent_id' => optional($provider)->agent_id,
                    'sender' => 'client',
                    'receiver' => 'provider',
                    'message' => json_encode($data),
                    'mail_type' => $request->req_type,
                ]);
                // dd($ac_system);
                if ($ac_system->appointment == "yes") {
                    // dd('ok4');

                    if ($setting->allow_email_notify == 'yes' && $setting != null && $setting->request_to == "my_mailbox") {
                        $data_arr = ['req_type' => $request->req_type, 'c_name' => $client->handle_name, 'p_name' => $provider->handle_name, 'p_data' => $provider];
                        Mail::send(['text' => 'new-request-appointment-provider'], $data_arr, function ($message) use ($provider, $client) {
                            $message->to($provider->email)->subject('Aphrodite Collection Appointment Request notification');
                            $message->from($client->email, "Aphrodite Collection");
                        });
                    }
                    $data = ['p_id' => $provider->id, 'c_id' => $client->id, 'mail' => $maildata->id];
                    $mail = Mail::send(['text' => 'email-appointment-request-client-mail'], $data, function ($message) use ($provider, $client) {
                        $message->to($client->email)->subject('Appointment Request');
                        $message->from('admin@gmail.com', 'Aphrodite Collection');
                    });
                }
                // dd('ok5');
                return redirect()->route('client.dashbord');
            }
        } elseif ($request->req_type == 'Private message') {
            // dd('ok');
            if ($setting->allow_email_notify == 'yes' && $setting != null) {
                $data_arr = ['req_type' => $request->req_type, 'c_name' => $provider->handle_name, 'p_name' => $client->handle_name, 'p_data' => $provider];
                Mail::send(['text' => 'provider_notification_mail'], $data_arr, function ($message) use ($provider, $client) {
                    $message->to($provider->email)->subject('Private Message Notification');
                    $message->from($client->email, "Aphrodite Collection");
                });
            }

            // if ($setting->request_to == 'to_email' && $setting != null) {
            //     // dd($provider);
            //     // dd('ok');
            //     $data = ['provider' => $provider->handle_name, 'agent' => $agent_send->handle_name, 'subject' => $request->subject, 'msg' => $request->message, 'to' => 'provider'];

            //     Mail::send(['text' => 'private-message-agent-provider'], $data, function ($message) use ($provider, $agent_send) {
            //         $message->to($agent_send->agency_email)->subject('Private Message');
            //         $message->from($provider->email, $provider->handle_name . '(AC' . $provider->id . ')');
            //     });
            // }
            $random = rand(100000, 999999);
            $data = [
                'client_id' => auth()->guard('member')->id(),
                'provider_id' => $request->p_id,
                'agent_id' => optional($provider)->agent_id,
                'req_type' => $request->req_type,
                'subject' => $request->subject,
                'message' => $request->message,
                'sender' => $client->handle_name,
                'reciever' => $provider->handle_name,
            ];
            $check = DB::table('provider_messaging_system')->where('provider_id', $request->p_id)->get();
            $maildata = ClientMail::create([
                'unique_mail_id' => $random,
                'client_id' => auth()->guard('member')->id(),
                'provider_id' => $request->p_id,
                'agent_id' => optional($provider)->agent_id,
                'subject' => $request->subject,
                'mail_type' => 'Private Message',
                'client_msg' => $data
            ]);

            $newId = $maildata->id;
            $unique_id = $maildata->unique_mail_id;
            $client_sent = ClientSent::create([
                'unique_mail_id' => $unique_id,
                'client_mail_id' => $newId,
                'client_id' => auth()->guard('member')->id(),
                'provider_id' => $request->p_id,
                'agent_id' => optional($provider)->agent_id,
                'sender' => 'client',
                'receiver' => 'provider',
                'message' => json_encode($data),
                'mail_type' => $request->req_type,
            ]);

            return redirect()->route('client.dashbord');
        }
    }


    public function a_request_appointment_by_client($id)
    {
        // dd($id);
        $var = Agent::find($id);
        $providers = Provider::where(['agent_id' => $var->id, 'visibility_ad' => 0])->get();
        // dd($providers);
        $block_client = DB::table('block_client')
            ->where('client_id', auth()->guard('member')->id())
            ->where('agent_id', $id)
            ->where('status', 1) // Check if status is 0
            ->exists();
        if ($block_client) {
            $name = $providers->listing;
            $id = $providers->id;
            return view('admirer_alert', compact('name', 'id'));
        }

        $var2 = Client::find($this->get_id()->id);
        $oks = Requestok::where(['client_id' => $this->get_id()->id])->get()->count();
        $str = "Basic Plus $oks (or greater)";
        $type = "Request Appointment";
        // if ($str == $var->profile_view || $var->profile_view == 'Public' || $var->profile_view == "Members Only") {
        return view('client.a-request-appointment-by-client', compact('var', 'var2', 'providers'));
        // } else {
        //     return view('client.a-contact-opction', compact('var', 'var2', 'type', 'oks','providers'));
        // }
    }

    public function a_post_request_appointment(Request $request)
    {

        // dd($request->all());
        $provider = Agent::find($request->id);
        $client = Client::find(auth()->guard('member')->id());
        $random = rand(100000, 999999);
        $setting = DB::table('provider_messaging_system')->where('agent_id', $request->id)->first();
        $ac_system = DB::table('client_system_option')->where(['client_id' => auth()->guard('member')->id()])->first();
        // dd($request->all(), $setting);

        if ($request->req_type == 'Pre-Screening') {
            $data = [
                'client_id' => auth()->guard('member')->id(),
                'agent_id' => $request->id,
                'client_full_id' => $request->client_full_id,
                'req_type' => $request->req_type,
                'app_type' => $request->app_type,
                'app_city' => $request->app_city,
                'provider_personal_mess' => $request->provider_personal_mess,
                'contact' => $request->contact,
                'pre_contact' => $request->pre_contact,
                'text_perfer' => $request->text_perfer,
                'client_name' => $request->client_name,
                'text_perfer' => $request->text_perfer ?? null,
            ];
            if ($request->submit == 'preview') {
                $mail = Mail::send(['text' => 'a-prescreening'], $data, function ($message) use ($provider, $client) {
                    $message->to($provider->agency_email)->subject('Pre-Screening Request');
                    $message->from($client->email, 'Aphrodite Collection');
                });
                return redirect()->back()->with('message', 'Preview Mail Send Successfully');
            } else {
                // dd($request->all(), $setting,$data);
                if ($setting != null && $setting->request_to == "to_email") {
                    // dd('ok');
                    $mail = Mail::send(['text' => 'a-prescreening'], $data, function ($message) use ($provider, $client) {
                        $message->to($provider->agency_email)->subject('Pre-Screening Request');
                        $message->from($client->email, 'Aphrodite Collection');
                    });
                    return redirect()->route('client.dashbord');
                }
                // dd('ok1');
                if ($setting->allow_email_notify == 'yes' && $setting != null && $setting->request_to == "my_mailbox") {
                    $data_arr = ['req_type' => $request->req_type, 'c_name' => $client->handle_name, 'p_name' => $provider->handle_name, 'p_data' => $provider];
                    Mail::send(['text' => 'a-new-request-prescreen-provider'], $data_arr, function ($message) use ($provider, $client) {
                        $message->to($provider->agency_email)->subject('Aphrodite Collection Pre-Screening request notification');
                        $message->from($client->email, "Aphrodite Collection");
                    });
                }
                // if ($setting != null && $setting->request_to == "to_email") {
                //     // dd('ok');
                //     $mail = Mail::send(['text' => 'prescreening'], $data, function ($message) use ($provider, $client) {
                //         $message->to($provider->email)->subject('Pre-Screening Request');
                //         $message->from($client->email, 'Aphrodite Collection');
                //     });
                //     return redirect()->route('client.dashbord');
                // }
                // dd('ok2');
                $check = DB::table('provider_messaging_system')->where('agent_id', $request->id)->get();
                $maildata = ClientMail::create(['unique_mail_id' => $random, 'client_id' => auth()->guard('member')->id(), 'agent_id' => $request->id, 'mail_type' => 'Pre-Screening', 'client_msg' => $data]);
                $newId = $maildata->id;
                $unique_id = $maildata->unique_mail_id;
                $client_sent = ClientSent::create([
                    'unique_mail_id' => $unique_id,
                    'client_mail_id' => $newId,
                    'client_id' => auth()->guard('member')->id(),
                    'agent_id' => $request->id,
                    'sender' => 'client',
                    'receiver' => 'agent',
                    'message' => json_encode($data),
                    'mail_type' => $request->req_type,
                ]);
                return redirect()->route('client.dashbord')->with('message', 'Pre-Screening Request Send Successfully');
            }
        } elseif ($request->req_type == 'Appointment Request') {
            $provider = Provider::find($request->provider_id);
            $check = DB::table('provider_messaging_system')->where('provider_id', $request->provider_id)->first();
            $random = rand(100000, 999999);
            $data = [
                'client_id' => auth()->guard('member')->id(),
                'provider_id' => $request->provider_id,
                'agent_id' => $request->id,
                'client_full_id' => $request->client_full_id,
                'req_type' => $request->req_type,
                'app_date' => $request->app_date,
                'app_time' => $request->app_time,
                'app_length' => $request->app_length,
                'app_type' => $request->app_type,
                'app_city' => $request->app_city,
                'inq_provider_past' => json_encode($request->inq_provider_past_1),
                'vis_provider_past' => json_encode($request->vis_provider_past),
                'client_name' => $request->client_name,
                'residence_city' => $request->residence_city,
                'contact1' => $request->contact1,
                'pre_contact1' => $request->pre_contact1,
                'text_perfer' => $request->text_perfer,
                'message' => $request->message,
                'msgs' => $request->message,
                'text_perfer' => $request->text_perfer ?? null,

            ];
            if ($request->submit == 'preview') {
                $maildata = ClientMail::create(['unique_mail_id' => $random, 'client_id' => auth()->guard('member')->id(), 'provider_id' => $request->provider_id, 'agent_id' => $request->id, 'mail_type' => 'Appointment Request', 'client_msg' => $data]);
                $data = ['p_id' => $provider->id, 'c_id' => $client->id, 'mail' => $maildata->id];
                $mail = Mail::send(['text' => 'email-appointment-request-client-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($provider->email)->subject('Appointment Request');
                    $message->from($client->email);
                });
                $delete_mail = DB::table('client_mails')->where(['id' => $maildata->id])->delete();

                return redirect()->back()->with('message', 'Preview Mail Send Successfully');
            } else {
                // dd($data,$setting);
                if ($setting != null && $setting->request_to == "to_email") {
                    // $maildata = ClientMail::create(['unique_mail_id' => $random, 'client_id' => auth()->guard('member')->id(), 'provider_id' => $request->p_id, 'mail_type' => 'Appointment Request', 'client_msg' => $data]);
                    $data2 = ['client_id' => $data, 'agent_id' => $data['message']];
                    $mail = Mail::send(['text' => 'appointment-request-mail'], $data, function ($message) use ($provider, $client) {
                        $message->to($provider->email)->subject('Appointment Request');
                        $message->from($client->email, 'Aphrodite Collection');
                    });
                    return redirect()->route('client.dashbord');
                }
                if ($check->request_to == 'to_email' && $check != null) {
                    $maildata = ClientMail::create(['unique_mail_id' => $random, 'client_id' => auth()->guard('member')->id(), 'provider_id' => $request->provider_id, 'agent_id' => $request->id, 'mail_type' => 'Appointment Request', 'client_msg' => $data]);
                    $data = ['p_id' => $provider->id, 'c_id' => $client->id, 'mail' => $maildata->id];
                    $mail = Mail::send(['text' => 'email-appointment-request-client-mail'], $data, function ($message) use ($provider, $client) {
                        $message->to($provider->email)->subject('Appointment Request');
                        $message->from($client->email);
                    });

                    $delete_mail = DB::table('client_mails')->where(['id' => $maildata->id])->delete();
                    return redirect()->route('client.dashbord');
                }
                $maildata = ClientMail::create(['unique_mail_id' => $random, 'client_id' => auth()->guard('member')->id(), 'provider_id' => $request->provider_id, 'agent_id' => $request->id, 'mail_type' => 'Appointment Request', 'client_msg' => $data]);
                $newId = $maildata->id;
                $unique_id = $maildata->unique_mail_id;
                $client_sent = ClientSent::create([
                    'unique_mail_id' => $unique_id,
                    'client_mail_id' => $newId,
                    'client_id' => auth()->guard('member')->id(),
                    'agent_id' => $request->id,
                    'provider_id' => $request->provider_id,
                    'sender' => 'client',
                    'receiver' => 'agent',
                    'message' => json_encode($data),
                    'mail_type' => $request->req_type,
                ]);
                if ($ac_system->appointment == "yes") {
                    if ($setting->allow_email_notify == 'yes' && $setting != null && $setting->request_to == "my_mailbox") {
                        $data_arr = ['req_type' => $request->req_type, 'c_name' => $client->handle_name, 'p_name' => $provider->handle_name, 'p_data' => $provider];
                        Mail::send(['text' => 'new-request-appointment-provider'], $data_arr, function ($message) use ($provider, $client) {
                            $message->to($provider->email)->subject('Aphrodite Collection Appointment Request notification');
                            $message->from($client->email, "Aphrodite Collection");
                        });
                    }
                    $data = ['p_id' => $provider->id, 'c_id' => $client->id, 'mail' => $maildata->id];
                    $mail = Mail::send(['text' => 'email-appointment-request-client-mail'], $data, function ($message) use ($provider, $client) {
                        $message->to($client->email)->subject('Appointment Request');
                        $message->from('admin@gmail.com', 'Aphrodite Collection');
                    });
                }
                return redirect()->route('client.dashbord')->with('message', 'Appointment Request Send Successfully');
            }
        } elseif ($request->req_type == 'Private message') {
            // dd($provider);

            if ($setting->allow_email_notify == 'yes' && $setting != null && $setting->request_to == "my_mailbox") {
                $data_arr = ['req_type' => $request->req_type, 'c_name' => $provider->handle_name, 'p_name' => $client->handle_name, 'p_data' => $provider];
                Mail::send(['text' => 'a_provider_notification_mail'], $data_arr, function ($message) use ($provider, $client) {
                    $message->to($provider->agency_email)->subject('Private Message Notification');
                    $message->from($client->email, "Aphrodite Collection");
                });
            }

            if ($setting->request_to == 'to_email' && $setting != null) {
                // dd($provider);
                // dd('ok');
                $data = ['client' => $client->handle_name, 'agent' => $provider->handle_name, 'subject' => $request->subject, 'msg' => $request->message];

                Mail::send(['text' => 'private-message-agent-client'], $data, function ($message) use ($provider, $client) {
                    $message->to($provider->agency_email)->subject('Private Message');
                    $message->from($client->email, $client->handle_name . '(AC' . $client->id . ')');
                });
                return back()->with('message', 'Private Message Send Successfully');
            }
            // dd($request->all());
            $random = rand(100000, 999999);
            $data = [
                'client_id' => auth()->guard('member')->id(),
                'agent_id' => $request->id,
                'req_type' => $request->req_type,
                'subject' => $request->subject,
                'message' => $request->message,
                'sender' => $client->handle_name,
                'reciever' => $provider->handle_name
            ];
            $check = DB::table('provider_messaging_system')->where('agent_id', $request->id)->get();
            $maildata = ClientMail::create([
                'unique_mail_id' => $random,
                'client_id' => auth()->guard('member')->id(),
                'agent_id' => $request->id,
                'subject' => $request->subject,
                'mail_type' => 'Private Message',
                'client_msg' => $data
            ]);

            $newId = $maildata->id;
            $unique_id = $maildata->unique_mail_id;
            $client_sent = ClientSent::create([
                'unique_mail_id' => $unique_id,
                'client_mail_id' => $newId,
                'client_id' => auth()->guard('member')->id(),
                'agent_id' => $request->id,
                'sender' => 'client',
                'receiver' => 'agent',
                'message' => json_encode($data),
                'mail_type' => $request->req_type,
            ]);

            return redirect()->route('client.dashbord')->with('message', 'Private Message Send Successfully');
        }
    }

    public function view_provider(Request $request)
    {
        // dd($request->all());

        $id = $request->id;
        $v_id = $request->vis_id;
        $var = Provider::with('states', 'cities')->find($id);
        $block_client = DB::table('block_client')
            ->where('client_id', auth()->guard('member')->id())
            ->where('provider_id', $id)
            ->where('status', 1) // Check if status is 0
            ->exists();
        if ($block_client) {
            $name = $var->listing;
            $id = $var->id;
            return view('admirer_alert', compact('name', 'id'));
        }
        $var2 = DB::table('upload_images')->where(['provider_id' => $id])->first();
        $var3 = DB::table('block_favourite_provider')->where(['client_id' => auth()->guard('member')->id(), 'provider_id' => $var->id])->first();
        $online = DB::table('provider_online_status')->where(['provider_id' => $id])->first();
        $okay = DB::table('request_ok_client')->where(['provider_id' => $id])->get();
        $visiting = DB::table('visiting_ad')->where(['id' => $v_id])->first();
        $review = Review::with('review_client')->where(['status' => 1, 'provider_id' => $id])->orderBy('created_at', 'DESC')->get();
        $last_login = DB::table('last_login')->where('provider_id', $request->id)->first();
        // dd($review);
        if ($id && $v_id) {
            $v_state = State::find($visiting->state);
            $v_city = City::find($visiting->city);
            return view('client.provider-preview', compact('var', 'last_login', 'var2', 'var3', 'online', 'okay', 'v_state', 'v_city', 'visiting', 'review'));
        } else {
            return view('client.provider-preview', compact('var', 'last_login', 'var2', 'var3', 'online', 'okay', 'visiting', 'review'));
        }
    }

    public function provider_block($id)
    {
        // dd($id);
        $var = auth()->guard('member')->id();
        $var1 = Client::find($var);
        $var2 = Provider::with('states', 'cities', 'gif', 'images')->find($id);
        // dd($var2);
        return view('client.provider-block', compact('var', 'var1', 'var2'));
    }
    public function provider_block2(Request $request, $id)
    {
        if ($request->block_provider == 'block') {
            $var = DB::table('block_favourite_provider')->updateOrInsert(
                ['client_id' => auth()->guard('member')->id(), 'provider_id' => $id],
                ['block' => 1]
            );
            return redirect()->route('client.dashbord');
        } elseif ($request->block_provider == 'favourite') {
            $var = DB::table('block_favourite_provider')->updateOrInsert(
                ['client_id' => auth()->guard('member')->id(), 'provider_id' => $id],
                ['favrouite' => 1, 'block' => 1, 'excluded' => 0]
            );
            return redirect()->route('client.dashbord');
        } elseif ($request->block_provider == 'excluded') {
            $var = DB::table('block_favourite_provider')->updateOrInsert(
                ['client_id' => auth()->guard('member')->id(), 'provider_id' => $id],
                ['excluded' => 1, 'block' => 1, 'favrouite' => 0]
            );
            return redirect()->route('client.dashbord');
        }
    }

    public function provider_unblock(Request $request)
    {
        // dd($request->all());
        $unblock = DB::table('block_favourite_provider')->updateOrInsert(
            ['client_id' => auth()->guard('member')->id(), 'provider_id' => $request->p_id],
            ['block' => 0]
        );
        return redirect()->back();
    }

    public function a_provider_block($id)
    {
        // dd($id);
        $var = auth()->guard('member')->id();
        $var1 = Client::find($var);
        $var2 = Agent::find($id);
        // dd($var2);
        return view('client.agent-block', compact('var', 'var1', 'var2'));
    }
    public function a_provider_block2(Request $request, $id)
    {
        // dd($request->all(),$id);
        if ($request->block_provider == 'block') {
            $var = DB::table('block_favourite_provider')->updateOrInsert(
                ['client_id' => auth()->guard('member')->id(), 'agent_id' => $id],
                ['block' => 1]
            );
            return redirect()->route('client.dashbord');
        } elseif ($request->block_provider == 'favourite') {
            $var = DB::table('block_favourite_provider')->updateOrInsert(
                ['client_id' => auth()->guard('member')->id(), 'agent_id' => $id],
                ['favrouite' => 1, 'block' => 1, 'excluded' => 0]
            );
            return redirect()->route('client.dashbord');
        } elseif ($request->block_provider == 'excluded') {
            $var = DB::table('block_favourite_provider')->updateOrInsert(
                ['client_id' => auth()->guard('member')->id(), 'agent_id' => $id],
                ['excluded' => 1, 'block' => 1, 'favrouite' => 0]
            );
            return redirect()->route('client.dashbord');
        }
    }

    public function a_provider_unblock(Request $request)
    {
        // dd($request->all());
        $unblock = DB::table('block_favourite_provider')->updateOrInsert(
            ['client_id' => auth()->guard('member')->id(), 'agent_id' => $request->p_id],
            ['block' => 0]
        );
        return redirect()->back();
    }

    public function request_ok_by_client($id)
    {
        $block_client = DB::table('block_client')
            ->where('client_id', auth()->guard('member')->id())
            ->where('provider_id', $id)
            ->where('status', 1) // Check if status is 0
            ->exists();
        $provider = Provider::with('countries', 'states', 'cities', 'gif')->find($id);
        $var = $provider;
        if ($block_client) {
            $name = $provider->listing;
            $id = $provider->id;
            return view('admirer_alert', compact('name', 'id'));
        }
        $login_id = auth()->guard('member')->id();
        $provider = Provider::with('countries', 'states', 'cities', 'gif')->find($id);
        $thumb = DB::table('upload_images')->where(['Provider_id' => $id])->first();
        $client = Client::find($login_id);
        $c_country = Country::where(['id' => $client->location])->first();
        $c_state = State::where(['id' => $client->states])->first();
        $c_city = City::where(['id' => $client->city])->first();
        $check_ok = DB::table('request_ok_client')->where(['client_id' => $login_id, 'provider_id' => $id])->get();
        $type = "Request ok";
        $var = Provider::with('states', 'cities')->find($id);
        $var2 = Client::find($this->get_id()->id);
        $state = State::where(['id' => $var2->states])->first();
        $city = City::where(['id' => $var2->city])->first();
        $oks = Requestok::where(['client_id' => $this->get_id()->id])->get()->count();
        $str = "Basic Plus $oks (or greater)";
        if ($str == $provider->profile_view || $provider->profile_view == 'Public' || $provider->profile_view == "Members Only") {
            return view('client.request-ok-by-client', compact('provider', 'client', 'c_country', 'c_state', 'c_city', 'thumb', 'check_ok'));
        } else {
            return view('client.contact-opction', compact('var', 'var2', 'state', 'city', 'type', 'oks', 'thumb'));
        }
    }

    public function request_ok_by_client2(Request $request)
    {
        // dd($request->all());
        $needMoreInfo = DB::table('request_ok_client')->where([
            'provider_id' => $request->provider_id,
            'client_id' => $request->client_id,
            'need_more_info' => 1
        ])->update(['need_more_info' => 2]);

        $data = [
            'client_id' => $request->client_id,
            'provider_id' => $request->provider_id,
            'met_provider_radio' => $request->met_provider_radio,
            'session_provider_radio' => $request->session_provider_radio,
            'phone' => $request->phone,
            'name_handle' => $request->name_handle,
            'met_date' => $request->met_date,
            'met_location' => $request->met_location,
            'physical_des' => $request->physical_des,
            'spark_memory' => $request->spark_memory,
            'message' => $request->message,
        ];
        $mail_setting = DB::table('provider_messaging_system')->where(['provider_id' => $request->provider_id])->first();
        $client = Client::find($request->client_id);
        $provider = Provider::with('countries', 'states', 'cities', 'gif')->find($request->provider_id);

        $thumb = DB::table('upload_images')->where(['Provider_id' => $request->provider_id])->first();
        if ($request->submit == 'preview') {
            $data['mess'] = $request->message;
            $data['updated_at'] = Carbon::now()->format('M d, Y');
            return view('client.request-okay-preview', compact('data', 'client', 'provider'));
            // dd($request->all());
        } else {
            $mail_data = array('c_id' => $client->id, 'p_id' => $provider->id, 'met_date' => $request->met_date);
            Mail::send(['text' => 'new-request-okay'], $mail_data, function ($message) use ($provider, $client) {
                $message->to($provider->email)->subject('Request Okay');
                $message->from($client->email);
            });
            // if ($mail_setting->request_to == 'to_email') {

            // } else {
            $random = rand(100000, 999999);
            $insert_2 = ClientMail::create(['unique_mail_id' => $random, 'client_id' => $request->client_id, 'provider_id' => $request->provider_id, 'mail_type' => 'Request ok', 'client_msg' => $data]);
            $newId = $insert_2->id;
            $unique_id = $insert_2->unique_mail_id;
            $client_sent = ClientSent::create([
                'unique_mail_id' => $unique_id,
                'client_mail_id' => $newId,
                'client_id' => auth()->guard('member')->id(),
                'provider_id' => $request->provider_id,
                'agent_id' => optional($provider)->agent_id,
                'sender' => 'client',
                'receiver' => 'provider',
                'message' => json_encode($data),
                'mail_type' => 'Request ok',
            ]);
            $data['mail_id'] = $insert_2->id;
            $insert = DB::table('request_ok_client')->updateOrInsert([
                'provider_id' => $request->provider_id,
                'client_id' => $request->client_id,
            ], $data);
            return view('client.request-ok-sent', compact('provider', 'thumb', 'client'));
            // }
        }
    }

    public function a_request_ok_by_client($id)
    {
        // dd($id);
        $block_client = DB::table('block_client')
            ->where('client_id', auth()->guard('member')->id())
            ->where('agent_id', $id)
            ->where('status', 1) // Check if status is 0
            ->exists();
        $provider = Agent::find($id);
        if ($block_client) {
            $name = $provider->agency_name;
            $id = $provider->id;
            return view('admirer_alert', compact('name', 'id'));
        }
        $login_id = auth()->guard('member')->id();
        $client = Client::find($login_id);
        $c_country = Country::where(['id' => $client->location])->first();
        $c_state = State::where(['id' => $client->states])->first();
        $c_city = City::where(['id' => $client->city])->first();
        $check_ok = DB::table('request_ok_client')->where(['client_id' => $login_id, 'agent_id' => $id])->get();
        $type = "Request ok";
        $state = State::where(['id' => $client->states])->first();
        $city = City::where(['id' => $client->city])->first();
        $oks = Requestok::where(['client_id' => $this->get_id()->id])->get()->count();
        $str = "Basic Plus $oks (or greater)";
        // if ($str == $provider->profile_view || $provider->profile_view == 'Public' || $provider->profile_view == "Members Only") {
        return view('client.a-request-ok-by-client', compact('provider', 'client', 'c_country', 'c_state', 'c_city', 'check_ok'));
        // } else {
        //     return view('client.a-contact-opction', compact('provider', 'client', 'state', 'city', 'type', 'oks'));
        // }
    }

    public function a_request_ok_by_client2(Request $request)
    {
        // dd($request->all());
        $needMoreInfo = DB::table('request_ok_client')->where([
            'agent_id' => $request->provider_id,
            'client_id' => $request->client_id,
            'need_more_info' => 1
        ])->update(['need_more_info' => 2]);

        $data = [
            'client_id' => $request->client_id,
            'agent_id' => $request->provider_id,
            'met_provider_radio' => $request->met_provider_radio,
            'session_provider_radio' => $request->session_provider_radio,
            'phone' => $request->phone,
            'name_handle' => $request->name_handle,
            'met_date' => $request->met_date,
            'met_location' => $request->met_location,
            'physical_des' => $request->physical_des,
            'spark_memory' => $request->spark_memory,
            'message' => $request->message,
        ];
        $mail_setting = DB::table('provider_messaging_system')->where(['agent_id' => $request->provider_id])->first();
        $client = Client::find($request->client_id);
        $provider = Agent::find($request->provider_id);
        if ($request->submit == 'preview') {
            $data['mess'] = $request->message;
            $data['updated_at'] = Carbon::now()->format('M d, Y');
            return view('client.a-request-okay-preview', compact('data', 'client', 'provider'));
            // dd($request->all());
        } else {
            $mail_data = array('c_id' => $client->id, 'p_id' => $provider->id, 'met_date' => $request->met_date);
            Mail::send(['text' => 'a-new-request-okay'], $mail_data, function ($message) use ($provider, $client) {
                $message->to($provider->agency_email)->subject('Request Okay');
                $message->from($client->email);
            });
            // if ($mail_setting->request_to == 'to_email') {

            // } else {
            $random = rand(100000, 999999);
            $insert_2 = ClientMail::create(['unique_mail_id' => $random, 'client_id' => $request->client_id, 'agent_id' => $request->provider_id, 'mail_type' => 'Request ok', 'client_msg' => $data]);
            $newId = $insert_2->id;
            $unique_id = $insert_2->unique_mail_id;
            $client_sent = ClientSent::create([
                'unique_mail_id' => $unique_id,
                'client_mail_id' => $newId,
                'client_id' => auth()->guard('member')->id(),
                'agent_id' => $request->provider_id,
                'sender' => 'client',
                'receiver' => 'agent',
                'message' => json_encode($data),
                'mail_type' => 'Request ok',
            ]);
            $data['mail_id'] = $insert_2->id;
            $insert = DB::table('request_ok_client')->updateOrInsert([
                'agent_id' => $request->provider_id,
                'client_id' => $request->client_id,
            ], $data);
            return view('client.a-request-ok-sent', compact('provider', 'client'));
            // }
        }
    }


    public function contact_opction()
    {
        $var = Provider::with('states', 'cities')->find(31);
        $var2 = Client::find($this->get_id()->id);
        // dd($var2->states);
        $state = State::where(['id' => $var2->states])->first();
        $city = City::where(['id' => $var2->city])->first();

        $var3 = DB::table('upload_images')->where(['provider_id' => 31])->first();
        return view('client.contact-opction', compact('var', 'var2', 'var3', 'state', 'city'));
    }



    public function client_wish_list_okay()
    {
        $login_id = auth()->guard('member')->id();

        $data = Requestok::where(['client_id' => $login_id])->where('pro_okay_date', '!=', null)->orderBy('id', 'DESC')->get();
        // dd($data);
        $total_ok = DB::table('request_ok_client')->get();

        return view('client.client-wish-list-okay', compact('data', 'total_ok'));
    }

    public function okay_delete(Request $req)
    {
        // dd($req->all());
        $login_id = auth()->guard('member')->id();
        if ($req->type == 'provider') {
            $delete = Requestok::where(['client_id' => $login_id, 'provider_id' => $req->p_id])->delete();
        } else {
            $delete = Requestok::where(['client_id' => $login_id, 'agent_id' => $req->p_id])->delete();
        }
        return redirect()->back();
    }

    public function okay_update_request(Request $request)
    {
        $login_id = auth()->guard('member')->id();
        $data = DB::table('request_ok_client')
            ->join('providers', 'request_ok_client.provider_id', '=', 'providers.id')
            ->join('upload_images', 'request_ok_client.provider_id', '=', 'upload_images.Provider_id')
            ->join('states', 'providers.state', '=', 'states.id')
            ->join('cities', 'providers.city', '=', 'cities.id')
            ->select(
                'providers.*',
                'request_ok_client.updated_at as okay_date',
                'request_ok_client.mail_id',
                'upload_images.thumbnail',
                'states.name as stateName',
                'cities.name as cityName'
            )->where(['request_ok_client.client_id' => $login_id, 'providers.id' => $request->p_id])->first();
        // dd($data);
        return view('client.okay-update-request', compact('data'));
    }

    public function okay_update_request2(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('member')->id();
        $req_ok = DB::table('request_ok_client')->where('mail_id', $request->mail_id)->first();
        $data = [
            'client_id' => $req_ok->client_id,
            'provider_id' => $req_ok->provider_id,
            'met_provider_radio' => $req_ok->met_provider_radio,
            'session_provider_radio' => $req_ok->session_provider_radio,
            'phone' => $req_ok->phone,
            'name_handle' => $req_ok->name_handle,
            'met_date' => $request->met_date,
            'met_location' => $req_ok->met_location,
            'physical_des' => $req_ok->physical_des,
            'spark_memory' => $req_ok->spark_memory,
            'mess' => $request->message,
            'updated_at' => $req_ok->updated_at,
        ];
        $client = Client::find($login_id);
        $provider = Provider::find($request->p_id);

        if ($request->check == 'check' && $request->submit == 'submit') {
            Mail::send(['text' => 'req_upd_mail'], $data, function ($message) use ($provider, $client) {
                $message->to($provider->email)->subject('Update Okay Request');
                $message->from($client->email, $client->fname2);
            });
            Mail::send(['text' => 'req_upd_mail'], $data, function ($message) use ($provider, $client) {
                $message->to($client->email)->subject('Update Okay Request');
                $message->from($client->email, $client->fname2);
            });
            $update = DB::table('request_ok_client')->where(['client_id' => $login_id, 'provider_id' => $request->p_id])
                ->update(['met_date' => $request->met_date, 'message' => $request->message, 'updated_at' => Carbon::now(), 'status' => 2]);

            $insert_2 = ClientMail::where(['id' => $request->mail_id])->withTrashed()->restore();
            $insert = ClientMail::where(['id' => $request->mail_id])->update(['mail_type' => 'Update Request ok']);
            return redirect()->route('client.wish.list.okay');
        } elseif ($request->submit == 'preview') {
            return view('client.request_ok_mail_preview', compact('data', 'client', 'provider'));
        } else {
            Mail::send(['text' => 'req_upd_mail'], $data, function ($message) use ($provider, $client) {
                $message->to($provider->email)->subject('Update Okay Request');
                $message->from($client->email, $client->fname2);
            });
            $update = DB::table('request_ok_client')->where(['client_id' => $login_id, 'provider_id' => $request->p_id])
                ->update(['met_date' => $request->met_date, 'message' => $request->message, 'updated_at' => Carbon::now(), 'status' => 2]);

            $insert_2 = ClientMail::where(['id' => $request->mail_id])->withTrashed()->restore();
            $insert = ClientMail::where(['id' => $request->mail_id])->update(['mail_type' => 'Update Request ok']);
            return redirect()->route('client.wish.list.okay');
        }
    }

    public function client_update_exc_fav(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('member')->id();
        if ($request->type == 'provider') {
            if ($request->id == 'Excluded') {
                $exc_fav = DB::table('block_favourite_provider')->updateOrInsert(
                    ['client_id' => $login_id, 'provider_id' => $request->p_id],
                    ['excluded' => 1, 'favrouite' => 0]
                );
                return response()->json(['mess' => 'Provider has been marked as a Exclude Provider', 'p_id' => $request->p_id]);
            } elseif ($request->id == 'Favourite') {
                $exc_fav = DB::table('block_favourite_provider')->updateOrInsert(
                    ['client_id' => $login_id, 'provider_id' => $request->p_id],
                    ['excluded' => 0, 'favrouite' => 1]
                );
                return response()->json(['mess' => 'Provider has been marked as a Favorite Provider', 'p_id' => $request->p_id]);
            } elseif ($request->id == null) {
                $exc_fav = DB::table('block_favourite_provider')->updateOrInsert(
                    ['client_id' => $login_id, 'provider_id' => $request->p_id],
                    ['excluded' => 0, 'favrouite' => 0]
                );
                return response()->json(['mess' => 'Provider has been marked as a none', 'p_id' => $request->p_id]);
            }
        } else {
            if ($request->id == 'Excluded') {
                $exc_fav = DB::table('block_favourite_provider')->updateOrInsert(
                    ['client_id' => $login_id, 'agent_id' => $request->p_id],
                    ['excluded' => 1, 'favrouite' => 0]
                );
                return response()->json(['mess' => 'Agent has been marked as a Exclude', 'p_id' => $request->p_id]);
            } elseif ($request->id == 'Favourite') {
                $exc_fav = DB::table('block_favourite_provider')->updateOrInsert(
                    ['client_id' => $login_id, 'agent_id' => $request->p_id],
                    ['excluded' => 0, 'favrouite' => 1]
                );
                return response()->json(['mess' => 'Agent has been marked as a Favorite', 'p_id' => $request->p_id]);
            } elseif ($request->id == null) {
                $exc_fav = DB::table('block_favourite_provider')->updateOrInsert(
                    ['client_id' => $login_id, 'agent_id' => $request->p_id],
                    ['excluded' => 0, 'favrouite' => 0]
                );
                return response()->json(['mess' => 'Agent has been marked as a none', 'p_id' => $request->p_id]);
            }
        }
    }

    public function client_wish_list_exclude()
    {
        $login_id = auth()->guard('member')->id();

        $data = blockfavrouiteProvider::with(
            'provider_data',
            'provider_data.images',
            'provider_data.gif',
            'provider_data.states',
            'provider_data.cities',
            'provider_data.online_status',
            'exeblofav_provider',
            'provider_data.plast_login'
        )->where(['client_id' => $login_id, 'excluded' => 1])->orderBy('id', 'DESC')->get();

        $total_ok = DB::table('request_ok_client')->get();

        return view('client.client-wish-list-exclude', compact('data', 'total_ok'));
    }

    public function exclude_delete(Request $request)
    {
        // dd($request->all());
        $exclude = DB::table('block_favourite_provider')->where(['id' => $request->id])->update(['excluded' => 0]);
        return redirect()->back();
    }

    public function client_wish_list_favourite()
    {
        $login_id = auth()->guard('member')->id();

        $data = blockfavrouiteProvider::where(['client_id' => $login_id, 'favrouite' => 1])->orderBy('id', 'DESC')->get();
        // dd($data);



        //         $data = DB::table('block_favourite_provider')
        //             ->leftJoin('providers', 'block_favourite_provider.provider_id', '=', 'providers.id')
        //             ->leftJoin('upload_images', 'block_favourite_provider.provider_id', '=', 'upload_images.Provider_id')
        //             ->leftJoin('animated_gif', 'block_favourite_provider.provider_id', '=', 'animated_gif.provider_id')
        //             ->leftJoin('states', 'providers.state', '=', 'states.id')
        //             ->leftJoin('cities', 'providers.city', '=', 'cities.id')
        //             ->leftJoin('provider_online_status', 'providers.id', '=', 'provider_online_status.provider_id')
        //             ->select(
        //                 'providers.*',
        //                 'block_favourite_provider.updated_at as okay_date',
        //                 'block_favourite_provider.block as block',
        //                 'block_favourite_provider.excluded as excluded',
        //                 'block_favourite_provider.favrouite as favrouite',
        //                 'block_favourite_provider.provider_id as check_Pid',
        //                 'upload_images.all_images',
        //                 'animated_gif.gif_image',
        //                 'states.name as stateName',
        //                 'cities.name as cityName',
        //                 'provider_online_status.status as online',
        //                 'provider_online_status.updated_at as last_login'
        //             )->where(['block_favourite_provider.client_id' => $login_id, 'favrouite' => 1])->get();
        // dd($data);
        $total_ok = DB::table('request_ok_client')->get();
        $review = Review::with('review_images', 'review_gif', 'review_provider', 'review_client', 'revStates', 'revCities')->get();
        $non_ac_companion = DB::table('non-ac-companion')->where(['client_id' => auth()->guard('member')->id()])->get();
        $notes = ClientNotes::with('client_data', 'provider_data')->where(['client_id' => auth()->guard('member')->id()])->orderBy('id', 'DESC')->get();

        return view('client.client-wish-list-favourite', compact('data', 'total_ok', 'review', 'non_ac_companion', 'notes'));
    }
    public function invite_non_ac($id)
    {
        $non_ac_companion = DB::table('non-ac-companion')->where(['id' => $id])->first();
        $client_data = Client::find($non_ac_companion->client_id);
        // dd($non_ac_companion,$client_data);
        return view('client.invite-view-form', compact('non_ac_companion', 'client_data'));
    }

    public function post_invite_non_ac(Request $request)
    {
        // dd($request->all());
        $client_data = Client::find($request->client_id);
        $non_ac_companion = DB::table('non-ac-companion')->where(['id' => $request->non_ac_id])->first();
        $data = array('id' => $non_ac_companion->id, 'Text_pref' => $request->has('text') == true ? 'Yes' : 'No', 'name' => $non_ac_companion->name, 'client_id' => $request->client_id, 'appointment' => $request->app_date, 'contact' => $request->contact, 'post_contact' => $request->post_contact);
        Mail::send(['text' => 'non-ac-mail'], $data, function ($message) use ($non_ac_companion, $client_data) {
            $message->to($non_ac_companion->email)->subject('Aphrodite Collection request to view an Admirer Profile');
            $message->from($client_data->email, $client_data->fname2);
        });
        $non_ac_req = DB::table('non-ac-requests')->insert(['client_id' => auth()->guard('member')->id(), 'non_req_id' => $non_ac_companion->id]);
        $non_ac_companion_update = DB::table('non-ac-companion')->where(['id' => $request->non_ac_id])->update(['mail_date' => Carbon::now()]);
        return redirect('client-dashbord')->with('message', 'Invited Successfully');
    }

    public function post_mail_non_ac(Request $request)
    {
        $id = $request->id;
        $non_ac_companion = DB::table('non-ac-companion')->where(['id' => $request->id])->first();

        $date1 = Carbon::createFromFormat('m/d/Y H:i:s', Carbon::now()->format('m/d/Y H:i:s'));
        $date2 = Carbon::createFromFormat('m/d/Y H:i:s', Carbon::parse($non_ac_companion->mail_date)->addDays(1)->format('m/d/Y H:i:s'));
        $result = $date2->gte($date1);
        if ($result == true) {
            if ($non_ac_companion->status == 0) {
                $client_data = Client::find($non_ac_companion->client_id);
                $otp = rand(100000, 999999);
                $data = array('otp' => $otp);
                $non_ac = DB::table('non-ac-companion')->where(['id' => $request->id])->update(['otp' => $otp]);
                Mail::send(['text' => 'otp-mail'], $data, function ($message) use ($non_ac_companion, $client_data) {
                    $message->to($non_ac_companion->email)->subject('Aphrodite Collection email verification code');
                    $message->from($client_data->email);
                });

                return view('verify-otp', compact('id'));
            } else {

                $client_data = Client::find($non_ac_companion->client_id);
                $data = Client::find($non_ac_companion->client_id);
                $client_profile = ClientProfile::where('client_id', $data->id)->first();
                $client_images = DB::table('client_images')->where(['client_id' => $data->id])->first();
                $review = Review::with('review_images', 'review_gif', 'review_provider', 'review_client', 'revStates', 'revCities')->where(['status' => 1, 'client_id' => $data->id])->get();
                $okay = DB::table('request_ok_client')
                    ->join('providers', 'request_ok_client.provider_id', '=', 'providers.id')
                    ->join('states', 'providers.state', '=', 'states.id')
                    ->join('cities', 'providers.city', '=', 'cities.id')
                    ->join('upload_images', 'providers.id', '=', 'upload_images.Provider_id')
                    ->select(
                        'providers.*',
                        'request_ok_client.pro_okay_date',
                        'cities.name as ok_city',
                        'states.name as ok_state',
                        'upload_images.thumbnail'
                    )->where(['client_id' => $non_ac_companion->client_id])->get();
                $notes = Notes::with('client_data', 'provider_data')->where(['client_id' => $non_ac_companion->client_id])->orderBy('id', 'DESC')->get();
                $record = Provider::all();
                return view('client-profile-view', compact('client_data', 'record', 'data', 'okay', 'notes', 'client_profile', 'client_images', 'review'));
            }
        } else {
            return view('nonac-expire');
        }
    }

    // public function send_otp_non_ac(Request $request)
    // {

    //     $otp = rand(100000, 999999);
    //     $data = array('otp' => $otp);
    //     $id = $request->id;
    //     $non_ac_companion = DB::table('non-ac-companion')->where(['id' => $request->id])->update(['otp' => $otp]);
    //     Mail::send(['text' => 'otp-mail'], $data, function ($message) use ($request) {
    //         $message->to($request->email)->subject('OTP verification');
    //         $message->from('nbtr420@gmail.com');
    //     });

    //     return view('verify-otp', compact('id'))->with('successMsg', 'Otp has been to your email check your inbox');
    // }

    public function verify_otp_non_ac(Request $request)
    {
        // dd($request->all());
        $non_ac_companion = DB::table('non-ac-companion')->where(['id' => $request->id, 'otp' => $request->otp])->first();
        $update_status = DB::table('non-ac-companion')->where(['id' => $non_ac_companion->id])->update(['status' => 1]);
        $client = Client::find($non_ac_companion->client_id);

        if ($non_ac_companion) {
            $data = array('id' => $non_ac_companion->id, 'name' => $non_ac_companion->name, 'client_id' => $non_ac_companion->client_id, 'exp-date' => $non_ac_companion);
            Mail::send(['text' => 'nonac-client-mail'], $data, function ($message) use ($non_ac_companion, $client) {
                $message->to($client->email, $client->fname2)->subject('non ac view your profile');
                $message->from($non_ac_companion->email);
            });
            $non_ac_req = DB::table('non-ac-requests')->where(['non_req_id' => $non_ac_companion->id])->update(['date_accessed' => Carbon::now()]);
            $data = Client::find($non_ac_companion->client_id);
            $client_profile = ClientProfile::where('client_id', $data->id)->first();
            $client_images = DB::table('client_images')->where(['client_id' => $data->id])->first();
            $review = Review::with('review_images', 'review_gif', 'review_provider', 'review_client', 'revStates', 'revCities')->where(['status' => 1, 'client_id' => $data->id])->get();
            $okay = DB::table('request_ok_client')
                ->join('providers', 'request_ok_client.provider_id', '=', 'providers.id')
                ->join('states', 'providers.state', '=', 'states.id')
                ->join('cities', 'providers.city', '=', 'cities.id')
                ->join('upload_images', 'providers.id', '=', 'upload_images.Provider_id')
                ->select(
                    'providers.*',
                    'request_ok_client.pro_okay_date',
                    'cities.name as ok_city',
                    'states.name as ok_state',
                    'upload_images.thumbnail'
                )->where(['client_id' => $non_ac_companion->client_id])->get();
            $notes = Notes::with('client_data', 'provider_data')->where(['client_id' => $non_ac_companion->client_id])->orderBy('id', 'DESC')->get();
            $update_tracking = DB::table('non-ac-track')->insert(['client_id' => $data->id, 'non_req_id' => $non_ac_companion->id]);
            // $non_ac_req = DB::table('non-ac-requests')->insert(['client_id'=>$data->id,'non_req_id' => $non_ac_companion->id]);
            $record = Provider::all();
            return view('client-profile-view', compact('data', 'record', 'okay', 'notes', 'client_profile', 'client_images', 'review'));
        }
        return 'invalid otp';
    }

    public function non_ac_delete($id)
    {
        // dd($id);
        $delete = DB::table('non-ac-companion')->where('id', $id)->delete();
        $item = DB::table('non-ac-requests')->where('non_req_id', $id)->delete();
        return redirect('client-dashbord')->with('message', 'Deleted Successfully');
    }

    public function fav_delete(Request $request)
    {
        // dd($request->all());
        $exclude = DB::table('block_favourite_provider')->where(['id' => $request->id])
            ->update(['favrouite' => 0]);
        return redirect()->back();
    }

    public function client_wish_list_block()
    {
        $login_id = auth()->guard('member')->id();
        $data = blockfavrouiteProvider::with(
            'provider_data',
            'provider_data.images',
            'provider_data.gif',
            'provider_data.states',
            'provider_data.cities',
            'provider_data.online_status',
            'exeblofav_provider',
            'provider_data.plast_login'
        )->where(['client_id' => $login_id, 'block' => 1])->orderBy('id', 'DESC')->get();

        $total_ok = DB::table('request_ok_client')->get();
        // dd($data);
        return view('client.client-wish-list-block', compact('data', 'total_ok'));
    }

    public function block_delete(Request $request)
    {
        $exclude = DB::table('block_favourite_provider')->where(['id' => $request->id, 'client_id' => auth()->guard('member')->id()])
            ->update(['block' => 0]);
        return redirect()->back();
    }

    public function client_wish_list_received_alert()
    {
        return view('client.client-wish-list-received-alert');
    }

    public function client_wish_list_review_posted()
    {
        $login_id = auth()->guard('member')->id();
        $review = Review::with('review_images', 'review_gif', 'review_provider', 'a_review_images', 'a_review_gif', 'review_agent', 'review_client', 'revStates', 'revCities')->where(['status' => 1, 'client_id' => $login_id])->orderby('id', 'DESC')->get();
        return view('client.client-wish-list-review-posted', compact('review'));
    }
}
