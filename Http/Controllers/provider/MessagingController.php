<?php

namespace App\Http\Controllers\provider;

use App\Http\Controllers\Controller;
use App\Models\{AdminMail, ClientMail, ProviderMail, Client, Country, State, City, BlogsModel, Available_now, AnimatedGif, Agent, AgentSent,AdminSent, ClientSent, ProviderSent};
use App\Models\Provider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use App\Helpers\ClientHelper;
use Session;

class MessagingController extends Controller
{
    public function messaging_mailbox()
    {
        $login_id = auth()->guard('provider')->id();
        $all_mails = ClientMail::where(['provider_id' => $login_id, 'deletes' => 0, 'folder_status' => 0])->with('client_data')->orderby('mail_open_date', 'DESC')->get();
        // $sent_mails = ProviderMail::where(['provider_id' => $login_id, 'delete_status' => 0])->with('client_data')->orderby('id', 'DESC')->get();
        $sent_mails = ProviderSent::where(['provider_id' => $login_id, 'delete_status' => 0])->orderby('id', 'DESC')->get();
        $count_mails = ClientMail::where(['provider_id' => $login_id, 'status' => 0, 'folder_status' => 0])->get()->count();
        $trash_mails = ClientMail::where(['provider_id' => $login_id, 'deletes' => 1])->count();
        $manage_folder = DB::table('provider_mail_manage')->where(['provider_id' => $login_id])->get();
        return view('provider.messaging_mailbox', compact('all_mails', 'trash_mails', 'count_mails', 'sent_mails', 'manage_folder'));
    }

    public function a_messaging_mailbox()
    {
        // dd('ok');
        $login_id = auth()->guard('agent')->id();
        $all_mails = ClientMail::where(['agent_id' => $login_id, 'deletes' => 0, 'folder_status' => 0])->with('client_data')->orderby('mail_open_date', 'DESC')->get();
        $sent_mails = AgentSent::where(['agent_id' => $login_id, 'delete_status' => 0])->orderBy('id', 'desc')->get();
        $count_mails = ClientMail::where(['agent_id' => $login_id, 'status' => 0, 'folder_status' => 0])->get()->count();
        $trash_mails = ClientMail::where(['agent_id' => $login_id, 'deletes' => 1])->count();
        $manage_folder = DB::table('provider_mail_manage')->where(['agent_id' => $login_id])->get();
        // dd($manage_folder);
        return view('agent.messaging_mailbox', compact('all_mails', 'trash_mails', 'count_mails', 'sent_mails', 'manage_folder'));
    }

    public function clients_mail(Request $request)
    {
        if ($request->action == 'delete') {
            ClientMail::whereIn('id', $request->ids)->update(['deletes' => 1, 'trash_date' => Carbon::now()]);
            $login_id = auth()->guard('provider')->id();
            $trash_mails = ClientMail::where(['provider_id' => $login_id, 'deletes' => 1])->count();
            $all_mails = ClientMail::where(['provider_id' => $login_id, 'deletes' => 0])->count();
            return response()->json(['status' => 'delete', 'all_mails' => $all_mails, 'trash_mails' => $trash_mails]);
        }
        if ($request->action == 'read') {
            ClientMail::whereIn('id', $request->ids)->update(['status' => '1', 'open_date' => Carbon::now()]);
            return response()->json(['status' => 'read']);
        } else {
            ClientMail::whereIn('id', $request->ids)->update(['status' => '0', 'open_date' => null]);
            return response()->json(['status' => 'unread']);
        }
    }

    public function a_clients_mail(Request $request)
    {
        // dd($request->all());
        if ($request->action == 'delete') {
            ClientMail::whereIn('id', $request->ids)->update(['deletes' => 1, 'trash_date' => Carbon::now()]);
            $login_id = auth()->guard('agent')->id();
            $trash_mails = ClientMail::where(['agent_id' => $login_id, 'deletes' => 1])->count();
            $all_mails = ClientMail::where(['agent_id' => $login_id, 'deletes' => 0])->count();
            return response()->json(['status' => 'delete', 'all_mails' => $all_mails, 'trash_mails' => $trash_mails]);
        }
        if ($request->action == 'read') {
            ClientMail::whereIn('id', $request->ids)->update(['status' => '1', 'open_date' => Carbon::now()]);
            return response()->json(['status' => 'read']);
        } else {
            ClientMail::whereIn('id', $request->ids)->update(['status' => '0', 'open_date' => null]);
            return response()->json(['status' => 'unread']);
        }
    }

    public function clients_sent_mail(Request $request)
    {
        if ($request->action == 'delete') {
            $clientSent = ClientSent::where('id', $request->ids)->first();
            $clientSent->update(['delete_status' => 1]);
            // ClientMail::whereIn('id', $clientSent->client_mail_id)->update(['delete_status' => 1]);
            return response()->json(['status' => 'delete']);
        }
    }

    public function provider_sent_mail(Request $request)
    {
        if ($request->action == 'delete') {
            $clientSent = ProviderSent::where('id', $request->ids)->first();
            $clientSent->update(['delete_status' => 1]);
            // ProviderMail::whereIn('id', $request->ids)->update(['delete_status' => 1]);
            return response()->json(['status' => 'delete']);
        }
    }

    public function agent_sent_mail(Request $request)
    {
        // dd($request->all());
        if ($request->action == 'delete') {
            $agentSent = AgentSent::where(['id' => $request->ids])->update(['delete_status' => 1]);
            // $providerMails = ProviderMail::whereIn('id', $request->ids)->update(['delete_status' => 1]);
            return response()->json(['status' => 'delete']);
        }
    }
    public function admin_sent_mail(Request $request)
    {
        if ($request->action == 'delete') {
            AdminMail::whereIn('id', $request->ids)->update(['delete_status' => 1]);
            return response()->json(['status' => 'delete']);
        }
    }
    public function provider_trash_emails()
    {
        $login_id = auth()->guard('provider')->id();
        // $sent_mails = ProviderMail::where(['provider_id' => $login_id, 'delete_status' => 0])->with('client_data')->orderby('id', 'DESC')->get();
        $sent_mails = ProviderSent::where(['provider_id' => $login_id, 'delete_status' => 0])->orderby('id', 'DESC')->get();
        $trash_mails = ClientMail::where(['provider_id' => $login_id, 'deletes' => 1])->with('client_data')->orderby('id', 'DESC')->get();
        $all_mails = ClientMail::where(['provider_id' => $login_id, 'deletes' => 0])->count();
        $count_mails = ClientMail::where(['provider_id' => $login_id, 'status' => 0])->get()->count();
        $manage_folder = DB::table('provider_mail_manage')->where(['provider_id' => $login_id])->get();
        return view('provider.messaging_trash', compact('all_mails', 'trash_mails', 'sent_mails', 'count_mails', 'manage_folder'));
    }

    public function a_provider_trash_emails()
    {
        $login_id = auth()->guard('agent')->id();
        $sent_mails = AgentSent::where(['agent_id' => $login_id, 'delete_status' => 0])->orderBy('id', 'desc')->get();
        $trash_mails = ClientMail::where(['agent_id' => $login_id, 'deletes' => 1])->with('client_data')->orderby('id', 'DESC')->get();
        $all_mails = ClientMail::where(['agent_id' => $login_id, 'deletes' => 0])->count();
        $count_mails = ClientMail::where(['agent_id' => $login_id, 'status' => 0])->get()->count();
        $manage_folder = DB::table('provider_mail_manage')->where(['agent_id' => $login_id])->get();
        return view('agent.messaging_trash', compact('all_mails', 'trash_mails', 'sent_mails', 'count_mails', 'manage_folder'));
    }

    public function provider_sent_emails()
    {
        $login_id = auth()->guard('provider')->id();
        // $sent_mails = ProviderMail::where(['provider_id' => $login_id, 'delete_status' => 0])->with('client_data')->orderby('mail_open_date', 'DESC')->get();
        $sent_mails = ProviderSent::where(['provider_id' => $login_id, 'delete_status' => 0])->orderby('id', 'DESC')->get();
        $trash_mails = ClientMail::where(['provider_id' => $login_id, 'deletes' => 1])->with('client_data')->orderby('id', 'DESC')->get();
        $all_mails = ClientMail::where(['provider_id' => $login_id, 'deletes' => 0])->count();
        $count_mails = ClientMail::where(['provider_id' => $login_id, 'status' => 0])->get()->count();
        $manage_folder = DB::table('provider_mail_manage')->where(['provider_id' => $login_id])->get();

        $provider_mail = ClientMail::where(['to_provider' => auth()->guard('provider')->id(), 'delete_status' => 0])->with('provider_data')->orderby('mail_open_date', 'DESC')->get();
        // dd($provider_mail);
        return view('provider.messaging_sent', compact('all_mails', 'trash_mails', 'sent_mails', 'count_mails', 'manage_folder', 'provider_mail'));
    }

    public function a_provider_sent_emails()
    {
        // dd('ok');
        $login_id = auth()->guard('agent')->id();
        $sent_mails = AgentSent::where(['agent_id' => $login_id, 'delete_status' => 0])->orderBy('id', 'desc')->get();
        $trash_mails = ClientMail::where(['agent_id' => $login_id, 'deletes' => 1])->with('client_data')->orderby('id', 'DESC')->get();
        $all_mails = ClientMail::where(['agent_id' => $login_id, 'deletes' => 0])->count();
        $count_mails = ClientMail::where(['agent_id' => $login_id, 'status' => 0])->get()->count();
        $manage_folder = DB::table('provider_mail_manage')->where(['agent_id' => $login_id])->get();

        $provider_mail = ClientMail::where(['to_provider' => $login_id, 'delete_status' => 0])->with('provider_data')->orderby('mail_open_date', 'DESC')->get();
        $agent_sent = AgentSent::where(['agent_id' => $login_id, 'delete_status' => 0])->orderBy('id', 'desc')->get();
        // dd($agent_sent);

        return view('agent.messaging_sent', compact('all_mails', 'agent_sent', 'trash_mails', 'sent_mails', 'count_mails', 'manage_folder', 'provider_mail'));
    }

    public function provider_mail_restore(Request $request)
    {
        $login_id = auth()->guard('provider')->id();
        if ($request->action == 'restore') {
            ClientMail::whereIn('id', $request->ids)->update(['deletes' => 0, 'trash_date' => null]);
            $trash_mails = ClientMail::where(['provider_id' => $login_id, 'deletes' => 1])->count();
            $all_mails = ClientMail::where(['provider_id' => $login_id, 'delete' => 0])->count();
            return response()->json(['status' => 'delete', 'all_mails' => $all_mails, 'trash_mails' => $trash_mails]);
        } elseif ($request->action == 'p_delete') {
            ClientMail::whereIn('id', $request->ids)->update(['deletes' => 2, 'status' => 1]);
            $trash_mails = ClientMail::where(['provider_id' => $login_id, 'deletes' => 1])->count();
            return response()->json(['status' => 'p_delete', 'trash_mails' => $trash_mails]);
        }
    }

    public function a_provider_mail_restore(Request $request)
    {
        $login_id = auth()->guard('agent')->id();
        if ($request->action == 'restore') {
            ClientMail::whereIn('id', $request->ids)->update(['deletes' => 0, 'trash_date' => null]);
            $trash_mails = ClientMail::where(['agent_id' => $login_id, 'deletes' => 1])->count();
            $all_mails = ClientMail::where(['agent_id' => $login_id, 'delete' => 0])->count();
            return response()->json(['status' => 'delete', 'all_mails' => $all_mails, 'trash_mails' => $trash_mails]);
        } elseif ($request->action == 'p_delete') {
            ClientMail::whereIn('id', $request->ids)->update(['deletes' => 2, 'status' => 1]);
            $trash_mails = ClientMail::where(['agent_id' => $login_id, 'deletes' => 1])->count();
            return response()->json(['status' => 'p_delete', 'trash_mails' => $trash_mails]);
        }
    }

    public function available_now()
    {
        $id = auth()->guard('provider')->id();
        $available_now = DB::table('available_now')->where(['provider_id' => $id])->get();
        $data = DB::table('available_now')
            ->leftjoin('cities', 'available_now.city', '=', 'cities.id')
            ->leftjoin('states', 'available_now.state', '=', 'states.id')
            ->leftjoin('providers', 'available_now.provider_id', '=', 'providers.id')
            ->leftjoin('upload_images', 'available_now.provider_id', '=', 'upload_images.Provider_id')
            ->leftjoin('animated_gif', 'available_now.provider_id', '=', 'animated_gif.provider_id')
            ->select('providers.listing as p_name', 'available_now.*', 'cities.name as city', 'states.name as state', 'upload_images.all_images', 'animated_gif.gif_image')->orderBy('id', 'DESC')->get();
        return view('provider.available_now', compact('data', 'available_now'));
    }

    public function delete_avl_now()
    {
        $id = auth()->guard('provider')->id();
        $delete = DB::table('available_now')->where(['provider_id' => $id])->delete();
        return redirect()->back();
    }

    public function re_post_available_now(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('provider')->id();
        $profile = DB::table('upload_images')->where(['provider_id' => $login_id])->first();
        $country = Country::all();
        $data = Provider::where(['id' => $login_id])->first();
        $available_now = DB::table('available_now')->where(['provider_id' => $login_id])->first();
        $state = State::where(['country_id' => $available_now->country])->get();
        $city = City::where(['state_id' => $available_now->state])->get();

        // dd($state);
        return view('provider.re-post-available-now', compact('profile', 'country', 'data', 'available_now', 'state', 'city'));
    }

    public function notices()
    {
        $blogs = BlogsModel::where('blog_type', 'provider')->orWhere('blog_type', 'both')->orderBy('id', 'DESC')->get();
        return view('provider.notices', compact('blogs'));
    }

    public function provider_support()
    {
        return view('provider.support');
    }

    public function provider_support2(Request $request)
    {
        if (auth()->guard('provider')->check()) {
            $providerId = auth()->guard('provider')->id();

            // Insert provider support message
            // DB::table('provider_support')->insert([
            //     'provider_id' => $providerId,
            //     'query_type' => $request->query_type,
            //     'message' => $request->message
            // ]);

            // Fetch admin mail manage entry
            $getData = DB::table('admin_mail_manage')->where('folder_name', $request->query_type)->first();
            $random = rand(1000, 9999);

            $provider = Provider::find($providerId);

            // Create admin mail entry
            $maildata = AdminMail::create([
                'unique_mail_id' => $random,
                'provider_id' => $providerId,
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
                'p_name' => $provider->handle_name
            ];

            Mail::send(['text' => 'a_notification_mail'], $data_arr, function ($message) use ($provider) {
                $message->to(ClientHelper::adminData())->subject('Private Message Notification');
                $message->from($provider->email, "Aphrodite Collection");
            });

            // Update mail list in admin_mail_manage
            if ($getData && $getData->mails != null) {
                $arr = json_decode($getData->mails);
                array_push($arr, $maildata->id);
            } else {
                $arr = [$maildata->id];
            }

            DB::table('admin_mail_manage')
                ->where('folder_name', $request->query_type)
                ->update(['mails' => json_encode($arr)]);

            // Create entry in ProviderSent
            $data = [
                'admin_id' => 'admin',
                'provider_id' => $provider->id,
                'req_type' => 'Admin Private Message',
                'subject' => $request->query_type,
                'message' => $request->message,
            ];

            ProviderSent::create([
                'unique_mail_id' => $maildata->unique_mail_id,
                'admin_mail_id' => $maildata->id,
                'provider_id' => $provider->id,
                'admin_id' => 'admin',
                'sender' => 'provider',
                'receiver' => 'admin',
                'message' => json_encode($data),
                'mail_type' => 'Admin Private Message',
            ]);

            return redirect()->route('provider.dashboard')->with('message', 'Complaint registered successfully');
        } elseif (auth()->guard('member')->check()) {
            // Handle client/member support logic here if needed.
        } else {
            // Unauthenticated email support fallback
            $mail = $request->email;
            $data_arr = [
                'email' => $request->email,
                'subject' => $request->query_type,
                'msg' => $request->message
            ];

            Mail::send(['text' => 'support-mail'], $data_arr, function ($message) use ($mail) {
                $message->to($mail)->subject('Customer Support');
                $message->from('admin@gmail.com', "Aphrodite Collection");
            });

            return back()->with('message', 'Email sent successfully');
        }
    }


    public function messages_setting()
    {
        $data = Provider::find(auth()->guard('provider')->id());
        $data2 = DB::table('provider_messaging_system')->where('provider_id', auth()->guard('provider')->id())->first();
        return view('provider.message-setting', compact('data', 'data2'));
    }

    public function update_messages_setting(Request $request)
    {
        // dd($request->all());
        $var = DB::table('provider_messaging_system')->updateOrInsert(['provider_id' => auth()->guard('provider')->id()], ['enable_pm' => $request->enable_pm, 'allow_email_notify' => $request->email_notify, 'time_zone' => $request->time_zone, 'request_to' => $request->request_to]);
        $provider = Provider::where('id', auth()->guard('provider')->id())->update(['time_zone' => $request->time_zone]);
        return redirect()->route('provider.dashboard')->with('message', 'Request and Notification delivery settings updated!');
    }

    public function a_messages_setting()
    {
        $data = Agent::find(auth()->guard('agent')->id());
        $data2 = DB::table('provider_messaging_system')->where('agent_id', auth()->guard('agent')->id())->first();
        return view('agent.message-setting', compact('data', 'data2'));
    }

    public function a_update_messages_setting(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('agent')->id();
        $providers = Provider::where('agent_id', $login_id)->get();
        if ($providers->count() != 0) {
            foreach ($providers as $provider) {
                $provider_setting = DB::table('provider_messaging_system')->updateOrInsert(['provider_id' => $provider->id], ['enable_pm' => $request->enable_pm, 'allow_email_notify' => $request->email_notify, 'time_zone' => $request->time_zone, 'request_to' => $request->request_to]);
            }
        }
        $var = DB::table('provider_messaging_system')->updateOrInsert(['agent_id' => $login_id], ['enable_pm' => $request->enable_pm, 'allow_email_notify' => $request->email_notify, 'time_zone' => $request->time_zone, 'request_to' => $request->request_to]);
        $provider = Agent::where('id', $login_id)->update(['time_zone' => $request->time_zone]);
        return redirect()->route('agent.dashboard')->with('message', 'Request and Notification delivery settings updated!');
    }

    public function appointment_request_mail($id = null, $check = null)
    {
        // dd($check);
        $check_mail = ClientMail::where('id', $id)->with('client_data', 'provider_data', 'client_data.cities', 'client_data.client_image', 'req_okay')->first();
        $agent_sent = AgentSent::where('unique_mail_id', $check_mail->unique_mail_id)->first();
        $client_sent = ClientSent::where('unique_mail_id', $check_mail->unique_mail_id)->first();
        $provider_sent = ProviderSent::where('unique_mail_id', $check_mail->unique_mail_id)->first();
        $admin_sent = AdminSent::where('unique_mail_id', $check_mail->unique_mail_id)->first();

        // dd($check_mail);
        if ($agent_sent != null) {
            $agent_sent->update(['status' => 1, 'open_date' => Carbon::now()]);
        }
        if ($provider_sent != null) {
            $provider_sent->update(['status' => 1, 'open_date' => Carbon::now()]);
        }
        if ($client_sent != null) {
            $client_sent->update(['status' => 1, 'open_date' => Carbon::now()]);
        }
        if ($admin_sent != null) {
            $admin_sent->update(['status' => 1, 'open_date' => Carbon::now()]);
        }
        if ($check == null) {
            $check_mail->update(['status' => 1, 'open_date' => Carbon::now()]);
            // $agent_sent->update(['status' => 1, 'open_date' => Carbon::now()]);
        }
        $p_data = Provider::with('states', 'cities', 'images')->find(auth()->guard('provider')->id());
        $var = DB::table('provider_messaging_system')->where('provider_id', $check_mail->provider_id)->first();
        $reply_mail = DB::table('mails_reply')->where(['reply_id' => $check_mail->unique_mail_id])->orderby('id', 'DESC')->get();
        $manage_folder = DB::table('provider_mail_manage')->where(['provider_id' => auth()->guard('provider')->id()])->get();
        if ($check_mail->client_id != null) {
            $notes = DB::table('provider_notes')->where(['client_id' => $check_mail->client_id, 'provider_id' => $check_mail->provider_id])->latest()->first();
            $client_profile = DB::table('client_profile')->where(['client_id' => $check_mail->client_id])->first();
            $okay = DB::table('request_ok_client')->where(['client_id' => $check_mail->client_data->id])->count();
        } else {
            $notes = null;
            $client_profile = null;
            $okay = null;
        }
        $type = $check_mail->mail_type;
        // dd($type);
        switch ($type) {
            case "Appointment Request":
                return view('provider.admin-appointment-request', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                break;
            case "Pre-Screening":
                return view('provider.request-a-pre-screening', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                break;
            case "Private Message":
                return view('provider.reply_private_message', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                break;
            case "Admin Private Message":
                return view('provider.admin_private_message', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                break;
            case "Provider Private Message":
                return view('provider.client_private_message', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                break;
            case "Provider Provider Private Message":
                return view('provider.provider_provider_private_message', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                break;
            case "Agent Private message":
                $agentdata = Agent::find($check_mail->f_agent_id);
                return view('provider.agent_reply_provider_private_message_provider', compact('check_mail', 'agentdata', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                break;
            default:
                return view('provider.message-request-okay', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
        }
    }
    
    public function a_appointment_request_mail($id = null, $check = null)
    {
        $check_mail = ClientMail::where('id', $id)->with('client_data', 'agent_data', 'client_data.cities', 'client_data.client_image', 'req_okay')->first();
        // dd($check_mail);
        $agent_sent = AgentSent::where('unique_mail_id', $check_mail->unique_mail_id)
            ->where('client_mail_id', $check_mail->id)
            ->update([
                'status' => 1,
                'open_date' => now()
            ]);
        if ($check == null) {
            $check_mail->update(['status' => 1, 'open_date' => Carbon::now()]);
        }
        $agent_sent = AgentSent::where('unique_mail_id', $check_mail->unique_mail_id)->first();
        $client_sent = ClientSent::where('unique_mail_id', $check_mail->unique_mail_id)->first();
        $provider_sent = ProviderSent::where('unique_mail_id', $check_mail->unique_mail_id)->first();
        $admin_sent = AdminSent::where('unique_mail_id', $check_mail->unique_mail_id)->first();
        // dd($check_mail);
        if ($agent_sent != null) {
            $agent_sent->update(['status' => 1, 'open_date' => Carbon::now()]);
        }
        if ($provider_sent != null) {
            $provider_sent->update(['status' => 1, 'open_date' => Carbon::now()]);
        }
        if ($client_sent != null) {
            $client_sent->update(['status' => 1, 'open_date' => Carbon::now()]);
        }
        if ($admin_sent != null) {
            $admin_sent->update(['status' => 1, 'open_date' => Carbon::now()]);
        }
        // dd($check_mail);
        $p_data = Agent::find(auth()->guard('agent')->id());
        $var = DB::table('provider_messaging_system')->where('agent_id', $check_mail->agent_id)->first();
        $reply_mail = DB::table('mails_reply')->where(['reply_id' => $check_mail->unique_mail_id])->orderby('id', 'DESC')->get();
        $manage_folder = DB::table('provider_mail_manage')->where(['agent_id' => auth()->guard('agent')->id()])->get();
        if ($check_mail->client_id != null) {
            $notes = DB::table('provider_notes')->where(['client_id' => $check_mail->client_id, 'agent_id' => $check_mail->provider_id])->latest()->first();
            $client_profile = DB::table('client_profile')->where(['client_id' => $check_mail->client_id])->first();
            $okay = DB::table('request_ok_client')->where(['client_id' => $check_mail->client_data->id])->count();
        } else {
            $notes = null;
            $client_profile = null;
            $okay = null;
        }
        $type = $check_mail->mail_type;
        // dd($check_mail);
        // dd($type,$check_mail);
        switch ($type) {
            case "Appointment Request":
                return view('agent.a-admin-appointment-request', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                break;
            case "Pre-Screening":
                return view('agent.a-request-a-pre-screening', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                break;
            case "Private Message":
                return view('agent.a_reply_private_message', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                break;
            case "Admin Private Message":
                if ($check_mail->provider_id != null && $check_mail->agent_id != null) {
                    return view('agent.a_provider_admin_private_message', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                } else {
                    return view('agent.a_admin_private_message', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                }
                break;
            case "Provider Private Message":
                return view('agent.a_client_private_message', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                break;
            case "Provider Provider Private Message":
                return view('agent.a_provider_provider_private_message', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                break;
            case "Agent Private message":
                if ($check_mail->f_agent_id != null && $check_mail->provider_id != null && $check_mail->agent_id != null) {
                    return view('agent.agent_Agentprovider_private_message', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                } else {
                    return view('agent.agent_provider_private_message', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                }
                break;
            case "fAgent Private message":
                return view('agent.fagent_Agentprovider_private_message', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                break;
            case "Agent to Agent Private message":
                return view('agent.agent_agent_private_message', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
                break;
            default:
                return view('agent.a-message-request-okay', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'manage_folder', 'client_profile', 'okay'));
        }
    }

    public function provider_mail_reply($type, $c_id, $p_id, $reply_id, Request $request)
    {
        // dd('ok', $request->all(), $reply_id, $type, $p_id);
        $random = rand(100000, 999999);
        $check = ProviderMail::where(['reply_id' => $reply_id])->first();
        $check2 = ClientMail::where(['unique_mail_id' => $reply_id])->first();
        $var1 = Provider::find($request->to_pid);
        $var_provider = Provider::find($p_id);
        // dd($request->all(), $to_pid, $p_id, $check2, $type);
        if ($request->has('a_id') && $request->a_id != 'null') {
            // dd('okkkk');
            $agentSetting = DB::table('provider_messaging_system')->where('agent_id', $request->a_id)->first();
            $provider = Provider::find(auth()->guard('provider')->id());

            $agent = Agent::find($request->a_id);
            $same_check = ClientMail::where(['unique_mail_id' => $reply_id, 'agent_id' => $request->a_id])->first();
            if ($same_check == null) {
                $data = (array) json_decode(json_encode($check2->client_msg));
                $maildata = ClientMail::create([
                    'unique_mail_id' => $reply_id,
                    'agent_id' => $request->a_id,
                    'f_provider_id' => auth()->guard('provider')->id(),
                    'subject' => $request->subject,
                    'mail_type' => $type,
                    'client_msg' => $data,
                    'reply_id' => $reply_id
                ]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => $agent->handle_name, 'from' => auth()->guard('provider')->user()->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                $newId = $maildata->id;
                $unique_id = $maildata->unique_mail_id;
                // dd($unique_id);
                $agent_sent = ProviderSent::create([
                    'unique_mail_id' => $unique_id,
                    'client_mail_id' => $newId,
                    'provider_id' => auth()->guard('provider')->id(),
                    'agent_id' => $request->a_id,
                    'sender' => 'provider',
                    'receiver' => 'agent',
                    'message' => json_encode($maildata->client_msg),
                    'mail_type' => $type,
                ]);

                if ($agentSetting->allow_email_notify == 'yes' && $agentSetting != null) {
                    $data_arr = ['req_type' => $request->req_type, 'a_data' => $agent, 'p_name' => $provider->handle_name, 'a_name' => $agent->handle_name];
                    Mail::send(['text' => 'provider_agent_notification_mail'], $data_arr, function ($message) use ($provider, $agent) {
                        $message->to($agent->agency_email)->subject('Private Message Notification');
                        $message->from($provider->email, "Aphrodite Collection");
                    });
                }
                return redirect()->route('messaging.mailbox');
            } else {
                // dd('okee');
                if ($agentSetting->allow_email_notify == 'yes' && $agentSetting != null) {
                    $data_arr = ['req_type' => $request->req_type, 'a_data' => $agent, 'p_name' => $provider->handle_name, 'a_name' => $agent->handle_name];
                    Mail::send(['text' => 'provider_agent_notification_mail'], $data_arr, function ($message) use ($provider, $agent) {
                        $message->to($agent->agency_email)->subject('Private Message Notification');
                        $message->from($provider->email, "Aphrodite Collection");
                    });
                }
                $reply_mail = ClientMail::where(['unique_mail_id' => $reply_id, 'f_provider_id' => auth()->guard('provider')->id()])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
                $agent_sent = ProviderSent::where('unique_mail_id', $reply_id)->update(['status' => 0, 'open_date' => null]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => $agent->handle_name, 'from' => auth()->guard('provider')->user()->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                return redirect()->route('messaging.mailbox');
            }
        }
        if ($c_id == "null" && $request->to_pid != "null" && $type != "Admin Private Message") {
            // dd('ok');
            $rec_provider = Provider::find($request->to_pid);
            $same_check = ClientMail::where(['unique_mail_id' => $reply_id, 'provider_id' => $request->to_pid])->first();
            $setting = DB::table('provider_messaging_system')->where('provider_id', $request->to_pid)->first();

            if ($same_check == null) {
                $data = (array) json_decode(json_encode($check2->client_msg));
                $maildata = ClientMail::create([
                    'unique_mail_id' => $reply_id,
                    'to_provider' => auth()->guard('provider')->id(),
                    'provider_id' => $request->to_pid,
                    'subject' => $request->subject,
                    'mail_type' => 'Provider Provider Private Message',
                    'client_msg' => $data,
                    'reply_id' => $reply_id
                ]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => $rec_provider->handle_name, 'from' => auth()->guard('provider')->user()->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                $newId = $maildata->id;
                $unique_id = $maildata->unique_mail_id;
                // dd($unique_id);
                $agent_sent = ProviderSent::create([
                    'unique_mail_id' => $unique_id,
                    'client_mail_id' => $newId,
                    'provider_id' => auth()->guard('provider')->id(),
                    'to_provider_id' => $rec_provider->id,
                    'sender' => 'provider',
                    'receiver' => 'provider',
                    'message' => json_encode($maildata->client_msg),
                    'mail_type' => $type,
                ]);
                if ($setting->allow_email_notify == 'yes' && $setting != null) {
                    $data_arr = ['req_type' => 'Provider Provider Private Message', 'c_name' => $rec_provider->handle_name, 'p_name' => $var_provider->handle_name, 'p_data' => $rec_provider];
                    Mail::send(['text' => 'provider_notification_mail'], $data_arr, function ($message) use ($rec_provider, $var_provider) {
                        $message->to($rec_provider->email)->subject('Private Message Notification');
                        $message->from($var_provider->email, "Aphrodite Collection");
                    });
                }
                return redirect()->route('messaging.mailbox');
            } elseif ($type != "Admin Private Message") {
                $reply_mail = ClientMail::where(['unique_mail_id' => $reply_id, 'to_provider' => $p_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
                $agent_sent = ProviderSent::where('unique_mail_id', $reply_id)->update(['status' => 0, 'open_date' => null]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => $rec_provider->handle_name, 'from' => auth()->guard('provider')->user()->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                if ($setting->allow_email_notify == 'yes' && $setting != null) {
                    $data_arr = ['req_type' => 'Provider Provider Private Message', 'c_name' => $rec_provider->handle_name, 'p_name' => $var_provider->handle_name, 'p_data' => $rec_provider];
                    Mail::send(['text' => 'provider_notification_mail'], $data_arr, function ($message) use ($rec_provider, $var_provider) {
                        $message->to($rec_provider->email)->subject('Private Message Notification');
                        $message->from($var_provider->email, "Aphrodite Collection");
                    });
                }
                return redirect()->route('messaging.mailbox');
            }
        }
        $setting = DB::table('client_messaging_system')->where('client_id', $c_id)->first();
        $client = Client::find($c_id);
        // dd($check2,$var1);
        $admincheck = AdminMail::where(['unique_mail_id' => $reply_id])->first();
        if ($c_id == "null") {
            // $reply_mail = ProviderMail::where(['reply_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
            if ($admincheck == null) {
                $maildata = AdminMail::create([
                    'unique_mail_id' => $reply_id,
                    'provider_id' => auth()->guard('provider')->id(),
                    'admin' => "admin",
                    'subject' => $check2->subject,
                    'mail_type' => 'Admin Private Message',
                    'msg' => $check2->client_msg->message,
                    'reply_id' => $reply_id
                ]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => "admin", 'from' => $var_provider->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                $newId = $maildata->id;
                $unique_id = $maildata->unique_mail_id;
                // dd($unique_id);
                $agent_sent = ProviderSent::create([
                    'unique_mail_id' => $unique_id,
                    'client_mail_id' => $newId,
                    'provider_id' => auth()->guard('provider')->id(),
                    'sender' => 'provider',
                    'receiver' => 'admin',
                    'message' => json_encode($check2->client_msg),
                    'mail_type' => $type,
                    // 'status' => 0,
                ]);
                $data_arr = [
                    'req_type' => $request->req_type,
                    'c_name' => 'Admin',
                    'p_name' => $var_provider->handle_name
                ];

                Mail::send(['text' => 'a_notification_mail'], $data_arr, function ($message) use ($var_provider) {
                    $message->to(ClientHelper::adminData())->subject('Private Message Notification');
                    $message->from($var_provider->email, "Aphrodite Collection");
                });
                return redirect()->route('messaging.mailbox');
            } else {
                $agent_sent = ProviderSent::where('unique_mail_id', $reply_id)->update(['status' => 0, 'open_date' => null]);
                $reply_mail = AdminMail::where(['unique_mail_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => "admin", 'from' => $var_provider->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                $data_arr = [
                    'req_type' => $request->req_type,
                    'c_name' => 'Admin',
                    'p_name' => $var_provider->handle_name
                ];

                Mail::send(['text' => 'a_notification_mail'], $data_arr, function ($message) use ($var_provider) {
                    $message->to(ClientHelper::adminData())->subject('Private Message Notification');
                    $message->from($var_provider->email, "Aphrodite Collection");
                });
                return redirect()->route('messaging.mailbox');
            }
        }
        $var2 = DB::table('client_profile')->where(['client_id' => $c_id])->first();
        if ($setting->pm_email_notification == 'yes' && $setting != null) {
            // dd('ok');
            $data_arr = ['req_type' => $type, 'c_name' => $client, 'p_name' => $var_provider->handle_name];
            Mail::send(['text' => 'notification_mail'], $data_arr, function ($message) use ($var_provider, $client) {
                $message->to($client->email)->subject('Private Message Notification');
                $message->from($var_provider->email, "Aphrodite Collection");
            });
        }
        if ($check == null) {
            // dd('ok');
            $var = ClientMail::where(['unique_mail_id' => $reply_id])->pluck('client_msg')->first();
            $reply_mail = ProviderMail::create(['unique_mail_id' => $random, 'client_id' => $c_id, 'provider_id' => $p_id, 'mail_type' => $type, 'message' => $var, 'reply_id' => $reply_id]);
            $reply_mail2 = ProviderMail::where(['reply_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
            $reply = DB::table('mails_reply')->insert(['to' => $var2->handle, 'from' => $var_provider->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);

            $newId = $reply_mail->id;
            $unique_id = $reply_mail->unique_mail_id;
            $provider_sent = ProviderSent::create([
                'unique_mail_id' => $unique_id,
                'provider_mail_id' => $newId,
                'provider_id' => auth()->guard('provider')->id(),
                'client_id' => $c_id,
                'sender' => 'provider',
                'receiver' => 'client',
                'message' => json_encode($reply_mail->message),
                'mail_type' => $type,
                'status' => 0,
            ]);
            return redirect()->route('messaging.mailbox');
        } else {
            // dd('ok1');
            $agent_sent = ProviderSent::where('unique_mail_id', $reply_id)->update(['status' => 0, 'open_date' => null]);
            $reply_mail = ProviderMail::where(['reply_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
            $reply = DB::table('mails_reply')->insert(['to' => $var2->handle, 'from' => $var_provider->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
            return redirect()->route('messaging.mailbox');
        }
    }

    public function a_provider_mail_reply($type, $c_id, $p_id, $reply_id, Request $request)
    {
        // dd($type, $c_id, $p_id, $reply_id, $request->to_pid, $request->all(), $request->p_id);
        $random = rand(100000, 999999);
        $check = ProviderMail::where(['reply_id' => $reply_id])->first();
        $check2 = ClientMail::where(['unique_mail_id' => $reply_id])->first();
        $check3 = ClientMail::where(['unique_mail_id' => $reply_id, 'provider_id' => $p_id, 'f_agent_id' => $request->a_id])->first();
        $check4 = ClientMail::where(['unique_mail_id' => $reply_id, 'agent_id' => $request->f_a_id])->first();
        $check5 = ClientMail::where(['unique_mail_id' => $reply_id, 'agent_id' => $request->a_id])->first();
        $check6 = ClientMail::where(['unique_mail_id' => $reply_id, 'provider_id' => $request->to_pid])->first();
        $check7 = ClientMail::where(['unique_mail_id' => $reply_id, 'f_provider_id' => $p_id, 'f_agent_id' => $request->a_id])->first();

        // dd($check4, $check6,$request->all());
        $var1 = Provider::find($request->to_pid);
        $var_provider = Provider::find($p_id);
        $agentdata = Agent::find($request->a_id);
        $agentdata2 = Agent::find($request->f_a_id);
        $var_provider2 = Provider::find($request->check);


        // dd($check,$check2,$var_provider2);

        // dd($p_id, $reply_id, $check, $c_id, $request->a_id);

        // dd($request->all(), $to_pid, $p_id, $check2, $type);
        if ($type == 'Agent Private message' && $request->mode == 'a_to_ap') {
            // dd('ok');
            if ($check7 == null && $request->check == 'null') {
                // dd('ok');
                $reply_mail = ClientMail::create(['unique_mail_id' => $reply_id, 'f_provider_id' => $p_id, 'f_agent_id' => $request->a_id, 'agent_id' => $request->f_a_id, 'subject' => $request->subject, 'mail_type' => $type, 'client_msg' => $check2->client_msg, 'reply_id' => $reply_id]);
                $reply = DB::table('mails_reply')->insert(['to' => $var_provider2->handle_name, 'from' => auth()->guard('agent')->user()->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                return redirect()->route('agent.messaging.mailbox');
            } else {
                // dd('ok1',$request->check);
                $reply_mail = ClientMail::where(['unique_mail_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
                $reply = DB::table('mails_reply')->insert(['to' => $var_provider2->handle_name, 'from' => auth()->guard('agent')->user()->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                return redirect()->route('agent.messaging.mailbox');
            }
        }

        if ($type == 'Agent Private message' && $request->mode == 'ap_to_a') {
            // dd('ok1');
            $agentSetting = DB::table('provider_messaging_system')->where('agent_id', $request->a_id)->first();

            if ($check7 == null && $request->check == 'null') {
                // dd('ok');
                $reply_mail = ClientMail::create(['unique_mail_id' => $reply_id, 'f_provider_id' => $p_id, 'f_agent_id' => $request->a_id, 'agent_id' => $request->f_a_id, 'subject' => $request->subject, 'mail_type' => $type, 'client_msg' => $check2->client_msg, 'reply_id' => $reply_id]);
                $reply = DB::table('mails_reply')->insert(['to' => $agentdata2->handle_name, 'from' => $var_provider->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                $newId = $reply_mail->id;
                $unique_id = $reply_mail->unique_mail_id;
                $agent_sent = AgentSent::create([
                    'unique_mail_id' => $unique_id,
                    'client_mail_id' => $newId,
                    'agent_id' => $agentdata->id,
                    'f_agent_id' => $agentdata2->id,
                    'provider_id' => $var_provider->id,
                    'sender' => 'provider',
                    'receiver' => 'agent',
                    'message' => json_encode($check2->client_msg),
                    'mail_type' => $type,
                ]);
                if ($agentSetting->allow_email_notify == 'yes' && $agentSetting != null) {
                    $data_arr = ['req_type' => $request->req_type, 'a_data' => $agentdata2, 'p_name' => $var_provider->handle_name, 'a_name' => $agentdata2->handle_name];
                    Mail::send(['text' => 'provider_agent_notification_mail'], $data_arr, function ($message) use ($var_provider, $agentdata2) {
                        $message->to($agentdata2->agency_email)->subject('Private Message Notification');
                        $message->from($var_provider->email, "Aphrodite Collection");
                    });
                }
                return redirect()->route('agent.messaging.mailbox');
            } else {
                $reply_mail = ClientMail::where(['reply_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
                $reply = DB::table('mails_reply')->insert(['to' => $agentdata2->handle_name, 'from' => $request->check == "null" || $agentdata2->handle_name ? $var_provider->handle_name : $agentdata2->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                if ($agentSetting->allow_email_notify == 'yes' && $agentSetting != null) {
                    $data_arr = ['req_type' => $request->req_type, 'a_data' => $agentdata2, 'p_name' => $var_provider->handle_name, 'a_name' => $agentdata2->handle_name];
                    Mail::send(['text' => 'provider_agent_notification_mail'], $data_arr, function ($message) use ($var_provider, $agentdata2) {
                        $message->to($agentdata2->agency_email)->subject('Private Message Notification');
                        $message->from($var_provider->email, "Aphrodite Collection");
                    });
                }
                return redirect()->route('agent.messaging.mailbox');
            }
        }
        if ($type == 'Provider Provider Private Message') {
            // dd('ok',$check6,$request->all());
            $agentSetting = DB::table('provider_messaging_system')->where('agent_id', $request->a_id)->first();

            $agentdata2 = Agent::find($request->a_id);
            if ($check6 == null) {

                $reply_mail = ClientMail::create(['unique_mail_id' => $reply_id, 'provider_id' => $request->to_pid, 'to_provider' => $p_id, 'subject' => $request->subject, 'mail_type' => $type, 'client_msg' => $check2->client_msg, 'reply_id' => $reply_id]);
                $reply = DB::table('mails_reply')->insert(['to' => $var1->handle_name, 'from' => $var_provider->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                $agent_sent = AgentSent::create([
                    'unique_mail_id' => $reply_id,
                    'client_mail_id' => $reply_mail->id,  //$check5
                    'agent_id' => $request->a_id,
                    'provider_id' => $p_id,
                    'to_provider' => $request->to_pid,
                    'sender' => 'provider',
                    'receiver' => 'provider',
                    'message' => json_encode($check2->client_msg),
                    'mail_type' => $type,
                ]);
                // dd($var1, $var_provider, $request->all(), $agentSetting);
                if ($agentSetting->allow_email_notify == 'yes' && $agentSetting != null) {
                    $data_arr = ['req_type' => 'Provider Provider Private Message', 'c_name' => $var1->handle_name, 'p_name' => $var_provider->handle_name, 'p_data' => $var1];
                    Mail::send(['text' => 'provider_notification_mail'], $data_arr, function ($message) use ($var1, $var_provider) {
                        $message->to($var1->email)->subject('Private Message Notification');
                        $message->from($var_provider->email, "Aphrodite Collection");
                    });
                }
                return redirect()->route('agent.messaging.mailbox');
            } else {
                // dd($request->to_pid,$request->all(),$p_id);
                $reply_mail = ClientMail::where(['reply_id' => $reply_id, 'to_provider' => $p_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
                $reply = DB::table('mails_reply')->insert(['to' => $var1->handle_name, 'from' => $var_provider->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                if ($agentSetting->allow_email_notify == 'yes' && $agentSetting != null) {
                    $data_arr = ['req_type' => 'Provider Provider Private Message', 'c_name' => $var1->handle_name, 'p_name' => $var_provider->handle_name, 'p_data' => $var1];
                    Mail::send(['text' => 'provider_notification_mail'], $data_arr, function ($message) use ($var1, $var_provider) {
                        $message->to($var1->email)->subject('Private Message Notification');
                        $message->from($var_provider->email, "Aphrodite Collection");
                    });
                }
                return redirect()->route('agent.messaging.mailbox');
            }
        }
        if ($type == 'Agent to Agent Private message') {
            // dd('ok', $agentdata->id);
            $agentSetting = DB::table('provider_messaging_system')->where('agent_id', $request->a_id)->first();
            $agentdata2 = Agent::find($request->f_a_id);
            // dd($agentdata2,$agentdata);
            if ($check4 == null) {
                // dd('ok',$check4,$request->all());
                $reply_mail = ClientMail::create(['unique_mail_id' => $reply_id, 'agent_id' => $request->f_a_id, 'f_agent_id' => $request->a_id, 'subject' => $check2->subject, 'mail_type' => $type, 'client_msg' => $check2->client_msg, 'reply_id' => $reply_id]);
                $reply = DB::table('mails_reply')->insert(['to' => $agentdata2->handle_name, 'from' => $agentdata->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                $agent_sent = AgentSent::create([
                    'unique_mail_id' => $reply_id,
                    'client_mail_id' => $reply_mail->id,  //$check5
                    'agent_id' => $request->a_id,
                    'f_agent_id' => $request->f_a_id,
                    'sender' => 'agent',
                    'receiver' => 'agent',
                    'message' => json_encode($check2->client_msg),
                    // 'status' => 0,
                    'mail_type' => $type,
                ]);
                if ($agentSetting->allow_email_notify == 'yes' && $agentSetting != null) {
                    $data_arr = ['req_type' => $request->req_type, 'c_name' => $agentdata2->handle_name, 'p_name' => $agentdata->handle_name, 'p_data' => $agentdata2];
                    Mail::send(['text' => 'agent_notification_mail'], $data_arr, function ($message) use ($agentdata2, $agentdata) {
                        $message->to($agentdata2->agency_email)->subject('Private Message Notification');
                        $message->from($agentdata->agency_email, "Aphrodite Collection");
                    });
                }
                return redirect()->route('agent.messaging.mailbox');
            } else {
                // dd($reply_id, $check4, $request->all());
                $reply_mail = ClientMail::where(['reply_id' => $reply_id, 'f_agent_id' => auth()->guard('agent')->id()])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
                $reply = DB::table('mails_reply')->insert(['to' => $agentdata2->handle_name, 'from' => $agentdata->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                $updateStatus = AgentSent::where('unique_mail_id', $reply_id)->where('agent_id', $agentdata->id)->update([
                    'status' => 0
                ]);
                if ($agentSetting->allow_email_notify == 'yes' && $agentSetting != null) {
                    $data_arr = ['req_type' => $request->req_type, 'c_name' => $agentdata2->handle_name, 'p_name' => $agentdata->handle_name, 'p_data' => $agentdata2];
                    Mail::send(['text' => 'agent_notification_mail'], $data_arr, function ($message) use ($agentdata2, $agentdata) {
                        $message->to($agentdata2->agency_email)->subject('Private Message Notification');
                        $message->from($agentdata->agency_email, "Aphrodite Collection");
                    });
                }
                return redirect()->route('agent.messaging.mailbox');
            }
        }
        // dd('ok');
        if ($check3 == null && $request->has('comute')) {
            // dd($type, $c_id, $p_id, $reply_id, $request->to_pid, $request->all(), $request->p_id, 'okk');
            $providerSetting = DB::table('provider_messaging_system')->where('provider_id', $request->p_id)->first();

            $reply_mail = ClientMail::create(['unique_mail_id' => $reply_id, 'provider_id' => $p_id, 'f_agent_id' => $request->a_id, 'subject' => $check2->subject, 'mail_type' => $type, 'client_msg' => $check2->client_msg, 'reply_id' => $reply_id]);
            $reply = DB::table('mails_reply')->insert(['to' => $var_provider->handle_name, 'from' => $agentdata->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
            $agent_sent = AgentSent::create([
                'unique_mail_id' => $reply_id,
                'client_mail_id' => $check2->id,
                'agent_id' => auth()->guard('agent')->id(),
                'provider_id' => $request->p_id,
                'sender' => 'agent',
                'receiver' => 'provider',
                'message' => json_encode($check2->client_msg),
                'mail_type' => 'Agent Private Message',
                'status' => 0
            ]);
            if ($providerSetting->allow_email_notify == 'yes' && $providerSetting != null) {
                $data_arr = ['req_type' => $request->req_type, 'p_name' => $var_provider->handle_name, 'a_name' => $agentdata->handle_name, 'a_data' => $agentdata];
                Mail::send(['text' => 'agent_provider_notification_mail'], $data_arr, function ($message) use ($var_provider, $agentdata) {
                    $message->to($var_provider->email)->subject('Private Message Notification');
                    $message->from($agentdata->agency_email, "Aphrodite Collection");
                });
            }
            return redirect()->route('agent.messaging.mailbox');
        } elseif ($check3 != null && $request->has('comute')) {
            // dd($type, $c_id, $p_id, $reply_id, $request->to_pid, $request->all(), $request->p_id);

            $reply_mail = ClientMail::where(['unique_mail_id' => $reply_id, 'f_agent_id' => auth()->guard('agent')->id()])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
            $reply = DB::table('mails_reply')->insert(['to' => $var_provider->handle_name, 'from' => $agentdata->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
            $updateStatus = AgentSent::where('unique_mail_id', $reply_id)->where('agent_id', $agentdata->id)->update([
                'status' => 0
            ]);
            $providerSetting = DB::table('provider_messaging_system')->where('provider_id', $request->p_id)->first();
            if ($providerSetting->allow_email_notify == 'yes' && $providerSetting != null) {
                $data_arr = ['req_type' => $request->req_type, 'p_name' => $var_provider->handle_name, 'a_name' => $agentdata->handle_name, 'a_data' => $agentdata];
                Mail::send(['text' => 'agent_provider_notification_mail'], $data_arr, function ($message) use ($var_provider, $agentdata) {
                    $message->to($var_provider->email)->subject('Private Message Notification');
                    $message->from($agentdata->agency_email, "Aphrodite Collection");
                });
            }

            return redirect()->route('agent.messaging.mailbox');
        }
        if ($c_id == "null" && $request->to_pid != "null" && $request->to_pid != null) {
            // dd('okk');
            $rec_provider = Provider::find($request->to_pid);
            $same_check = ClientMail::where(['unique_mail_id' => $reply_id, 'provider_id' => $request->to_pid])->first();
            if ($same_check == null) {
                $data = (array) json_decode(json_encode($check2->client_msg));
                $maildata = ClientMail::create([
                    'unique_mail_id' => $reply_id,
                    'to_provider' => auth()->guard('provider')->id(),
                    'provider_id' => $request->to_pid,
                    'subject' => $request->subject,
                    'mail_type' => 'Provider Provider Private Message',
                    'client_msg' => $data,
                    'reply_id' => $reply_id
                ]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => $rec_provider->handle_name, 'from' => auth()->guard('provider')->user()->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                return redirect()->route('agent.messaging.mailbox');
            } else {
                $reply_mail = ClientMail::where(['unique_mail_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => $rec_provider->handle_name, 'from' => auth()->guard('provider')->user()->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                return redirect()->route('agent.messaging.mailbox');
            }
        }
        $setting = DB::table('client_messaging_system')->where('client_id', $c_id)->first();
        $client = Client::find($c_id);


        // dd($check2,$var1);

        $admincheck = AdminMail::where(['unique_mail_id' => $reply_id])->first();

        if ($type == 'Admin Private Message') {
            // dd($type, $c_id, $p_id, $reply_id, $request->to_pid, $request->all(), $request->p_id);
            if ($admincheck == null && $p_id != null && $p_id != 'null') {
                // dd('hi');
                $maildata = AdminMail::create([
                    'unique_mail_id' => $reply_id,
                    'agent_id' => auth()->guard('agent')->id(),
                    'provider_id' => $p_id,
                    'admin' => "admin",
                    'subject' => $check2->subject,
                    'mail_type' => 'Admin Private Message',
                    'msg' => $check2->client_msg->message,
                    'reply_id' => $reply_id
                ]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => "admin", 'from' => $var_provider->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                $newId = $maildata->id;
                $unique_id = $maildata->unique_mail_id;
                // dd($unique_id);
                $agent_sent = AgentSent::create([
                    'unique_mail_id' => $unique_id,
                    'client_mail_id' => $newId,
                    'provider_id' => $p_id,
                    'sender' => 'provider',
                    'receiver' => 'admin',
                    'message' => json_encode($check2->client_msg),
                    'mail_type' => $type,
                ]);
                $data_arr = [
                    'req_type' => $request->query_type,
                    'c_name' => 'Admin',
                    'p_name' => $var_provider->handle_name ?? 'Agent'
                ];

                // Send mail to admin
                Mail::send(['text' => 'a_notification_mail'], $data_arr, function ($message) use ($var_provider) {
                    $message->to(ClientHelper::adminData())->subject('Private Message Notification');
                    $message->from($var_provider->email, "Aphrodite Collection");
                });
                return redirect()->route('agent.messaging.mailbox');
            } elseif ($admincheck != null && $p_id != null && $p_id != 'null') {
                // dd('ok');
                $data_arr = [
                    'req_type' => $request->query_type,
                    'c_name' => 'Admin',
                    'p_name' => $var_provider->handle_name ?? 'Agent'
                ];

                // Send mail to admin
                Mail::send(['text' => 'a_notification_mail'], $data_arr, function ($message) use ($var_provider) {
                    $message->to(ClientHelper::adminData())->subject('Private Message Notification');
                    $message->from($var_provider->email, "Aphrodite Collection");
                });
                $reply_mail = AdminMail::where(['unique_mail_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => "admin", 'from' => $var_provider->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                $updateStatus = AgentSent::where('unique_mail_id', $reply_id)->where('provider_id', $var_provider->id)->update([
                    'status' => 0
                ]);
                return redirect()->route('agent.messaging.mailbox');
            }
            // $reply_mail = ProviderMail::where(['reply_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
            if ($admincheck == null) {
                // dd('ok1');
                $maildata = AdminMail::create([
                    'unique_mail_id' => $reply_id,
                    'agent_id' => auth()->guard('agent')->id(),
                    'admin' => "admin",
                    'subject' => $check2->subject,
                    'mail_type' => 'Admin Private Message',
                    'msg' => $check2->client_msg->message,
                    'reply_id' => $reply_id
                ]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => "admin", 'from' => $agentdata->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                $newId = $maildata->id;
                $unique_id = $maildata->unique_mail_id;
                // dd($unique_id);
                $agent_sent = AgentSent::create([
                    'unique_mail_id' => $unique_id,
                    'client_mail_id' => $newId,
                    'agent_id' => auth()->guard('agent')->id(),
                    'sender' => 'agent',
                    'receiver' => 'admin',
                    'message' => json_encode($check2->client_msg),
                    'mail_type' => $type,
                ]);
                $data_arr = [
                    'req_type' => $request->query_type,
                    'c_name' => 'Admin',
                    'p_name' => $agentdata->handle_name ?? 'Agent'
                ];

                // Send mail to admin
                Mail::send(['text' => 'a_notification_mail'], $data_arr, function ($message) use ($agentdata) {
                    $message->to(ClientHelper::adminData())->subject('Private Message Notification');
                    $message->from($agentdata->agency_email, "Aphrodite Collection");
                });
                return redirect()->route('agent.messaging.mailbox');
            } else {
                // dd('ok2');
                $updateStatus = AgentSent::where('unique_mail_id', $reply_id)->update([
                    'status' => 0
                ]);
                $reply_mail = AdminMail::where(['unique_mail_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => "admin", 'from' => $agentdata->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);

                $data_arr = [
                    'req_type' => $request->query_type,
                    'c_name' => 'Admin',
                    'p_name' => $agentdata->handle_name ?? 'Agent'
                ];

                // Send mail to admin
                Mail::send(['text' => 'a_notification_mail'], $data_arr, function ($message) use ($agentdata) {
                    $message->to(ClientHelper::adminData())->subject('Private Message Notification');
                    $message->from($agentdata->agency_email, "Aphrodite Collection");
                });
                return redirect()->route('agent.messaging.mailbox');
            }
        }
        $var2 = DB::table('client_profile')->where(['client_id' => $c_id])->first();
        // if ($setting->pm_email_notification == 'yes' && $setting != null) {
        //     $data_arr = ['req_type' => $type, 'c_name' => $client, 'p_name' => $var_provider->handle_name];
        //     Mail::send(['text' => 'notification_mail'], $data_arr, function ($message) use ($var_provider, $client) {
        //         $message->to($client->email)->subject('Private Message Notification');
        //         $message->from($var_provider->email, "Aphrodite Collection");
        //     });
        // }
        if ($check == null) {
            // dd($reply_id);
            if ($request->has('a_id') && $request->a_id != "null") {
                // dd('hiiii',$p_id);
                $var = ClientMail::where(['unique_mail_id' => $reply_id])->pluck('client_msg')->first();
                $reply_mail = ProviderMail::create([
                    'unique_mail_id' => $reply_id,
                    'client_id' => $c_id,
                    'provider_id' => ($p_id !== null && $p_id !== "null") ? $p_id : ($type == 'Appointment Request' ? $var->provider_id : null),
                    'agent_id' => $request->a_id,
                    'mail_type' => $type,
                    'message' => $var,
                    'reply_id' => $reply_id,
                ]);

                $reply_mail2 = ProviderMail::where(['reply_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
                $reply = DB::table('mails_reply')->insert(['to' => $var2->handle, 'from' => ($p_id === "null" || $p_id === null) ? $agentdata->handle_name : $var_provider->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                $agent_sent = AgentSent::create([
                    'unique_mail_id' => $reply_id,
                    'provider_mail_id' => $reply_mail->id,
                    'agent_id' => auth()->guard('agent')->id(),
                    'client_id' => $c_id,
                    'provider_id' => $type == 'Appointment Request' ? $var->provider_id : null,
                    'sender' => 'agent',
                    'receiver' => 'client',
                    'message' => json_encode($reply_mail->message),
                    'mail_type' => $type,
                ]);
                if ($setting->pm_email_notification == 'yes' && $setting != null) {
                    $data_arr = ['req_type' => $request->req_type, 'c_name' => $client->handle_name, 'c_id' => $client->id, 'p_name' => $agentdata->handle_name];
                    Mail::send(['text' => 'a_notification_mail'], $data_arr, function ($message) use ($agentdata, $client) {
                        $message->to($client->email)->subject('Private Message Notification');
                        $message->from($agentdata->agency_email, "Aphrodite Collection");
                    });
                }
                // dd('ok3');client.
                return redirect()->route('agent.messaging.mailbox');
            }
            $var = ClientMail::where(['unique_mail_id' => $reply_id])->pluck('client_msg')->first();
            $reply_mail = ProviderMail::create(['unique_mail_id' => $random, 'client_id' => $c_id, 'provider_id' => $p_id, 'mail_type' => $type, 'message' => $var, 'reply_id' => $reply_id]);
            $reply_mail2 = ProviderMail::where(['reply_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
            $reply = DB::table('mails_reply')->insert(['to' => $var2->handle, 'from' => $var_provider->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
            if ($setting->pm_email_notification == 'yes' && $setting != null) {
                $data_arr = ['req_type' => $request->req_type, 'c_name' => $client->handle_name, 'c_id' => $client->id, 'p_name' => $agentdata->handle_name];
                Mail::send(['text' => 'a_notification_mail'], $data_arr, function ($message) use ($agentdata, $client) {
                    $message->to($client->email)->subject('Private Message Notification');
                    $message->from($agentdata->agency_email, "Aphrodite Collection");
                });
            }
            return redirect()->route('agent.messaging.mailbox');
        } else {
            $test = ProviderMail::where(['reply_id' => $reply_id])->get();
            // dd($test);
            // dd($type, $c_id, $p_id, $reply_id, $request->to_pid, $request->all(), $request->p_id,$var_provider);


            // if()
            if ($request->has('a_id') && $request->a_id != "null") {
                // dd('ok4');
                $reply_mail2 = ProviderMail::where(['reply_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
                $reply = DB::table('mails_reply')->insert(['to' => $var2->handle, 'from' => $p_id == 'null' ? $agentdata->handle_name : $var_provider->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                // $agent_sent = AgentSent::create([
                //     'unique_mail_id' => $reply_id,
                //     'provider_mail_id' => $check->id,
                //     'agent_id' => auth()->guard('agent')->id(),
                //     'client_id' => $c_id,
                //     'provider_id' => "null",
                //     'sender' => 'agent',
                //     'receiver' => 'client',
                //     'message' => json_encode($check->message),
                //     'mail_type' => $type,
                // ]);
                if ($setting->pm_email_notification == 'yes' && $setting != null) {
                    $data_arr = ['req_type' => $request->req_type, 'c_name' => $client->handle_name, 'c_id' => $client->id, 'p_name' => $p_id == 'null' ? $agentdata->handle_name : $var_provider->handle_name];
                    Mail::send(['text' => 'a_notification_mail'], $data_arr, function ($message) use ($agentdata, $client) {
                        $message->to($client->email)->subject('Private Message Notification');
                        $message->from($agentdata->agency_email, "Aphrodite Collection");
                    });
                }
                return redirect()->route('agent.messaging.mailbox');
            }
            if ($setting->pm_email_notification == 'yes' && $setting != null) {
                $data_arr = ['req_type' => $request->req_type, 'c_name' => $client->handle_name, 'c_id' => $client->id, 'p_name' => $var_provider->handle_name];
                Mail::send(['text' => 'a_notification_mail'], $data_arr, function ($message) use ($var_provider, $client) {
                    $message->to($client->email)->subject('Private Message Notification');
                    $message->from($var_provider->email, "Aphrodite Collection");
                });
            }
            $reply_mail = ProviderMail::where(['reply_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
            $reply = DB::table('mails_reply')->insert(['to' => $var2->handle, 'from' => $var_provider->handle_name, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
            return redirect()->route('agent.messaging.mailbox');
        }
    }
    public function provider_request_pm(Request $request)
    {
        // dd($request->all());
        $random = rand(100000, 999999);
        $provider = Provider::find(auth()->guard('provider')->id());
        $client = Client::find($request->c_id);
        $setting = DB::table('client_messaging_system')->where('client_id', $request->c_id)->first();
        if ($request->req_type == 'Private message') {
            // dd('ok');
            $random = rand(100000, 999999);
            $data = [
                'client_id' => $request->c_id,
                'provider_id' => auth()->guard('provider')->id(),
                'req_type' => 'Provider Private Message',
                'subject' => $request->subject,
                'message' => $request->message,
            ];
            $maildata = ProviderMail::create([
                'unique_mail_id' => $random,
                'client_id' => $request->c_id,
                'provider_id' => auth()->guard('provider')->id(),
                'subject' => $request->subject,
                'mail_type' => 'Provider Private Message',
                'message' => $data,
                'reply_id' => $random
            ]);

            $newId = $maildata->id;
            $unique_id = $maildata->unique_mail_id;
            $provider_sent = ProviderSent::create([
                'unique_mail_id' => $unique_id,
                'provider_mail_id' => $newId,
                'provider_id' => auth()->guard('provider')->id(),
                'client_id' => $request->c_id,
                'sender' => 'provider',
                'receiver' => 'client',
                'message' => json_encode($data),
                'mail_type' => 'Provider Private Message',
            ]);

            if ($setting->pm_email_notification == 'yes' && $setting != null) {
                $data_arr = ['req_type' => $request->req_type, 'c_name' => $client, 'p_name' => $provider->handle_name];
                Mail::send(['text' => 'notification_mail'], $data_arr, function ($message) use ($provider, $client) {
                    $message->to($client->email)->subject('Private Message Notification');
                    $message->from($provider->email, "Aphrodite Collection");
                });
            }
            return redirect()->route('provider.dashboard')->with('message', 'Private message send successfullly');
            // return 'success';
        }
    }

    public function a_provider_request_pm(Request $request)
    {
        $random = rand(100000, 999999);
        $provider = Agent::find(auth()->guard('agent')->id());
        $client = Client::find($request->c_id);
        $setting = DB::table('client_messaging_system')->where('client_id', $request->c_id)->first();
        if ($request->req_type == 'Private message') {
            // dd('ok');
            $random = rand(100000, 999999);
            $data = [
                'client_id' => $request->c_id,
                'agent_id' => auth()->guard('agent')->id(),
                'req_type' => 'Provider Private Message',
                'subject' => $request->subject,
                'message' => $request->message,
                'sender' => $provider->handle_name,
                'reciever' => $client->handle_name
            ];
            $maildata = ProviderMail::create([
                'unique_mail_id' => $random,
                'client_id' => $request->c_id,
                'agent_id' => auth()->guard('agent')->id(),
                'subject' => $request->subject,
                'mail_type' => 'Provider Private Message',
                'message' => $data,
                'reply_id' => $random
            ]);
            if ($setting->pm_email_notification == 'yes' && $setting != null) {
                $data_arr = ['req_type' => $request->req_type, 'c_name' => $client->handle_name, 'c_id' => $client->id, 'p_name' => $provider->handle_name];
                Mail::send(['text' => 'a_notification_mail'], $data_arr, function ($message) use ($provider, $client) {
                    $message->to($client->email)->subject('Private Message Notification');
                    $message->from($provider->agency_email, "Aphrodite Collection");
                });
            }

            $newId = $maildata->id;
            $unique_id = $maildata->unique_mail_id;
            // dd($unique_id);
            $agent_sent = AgentSent::create([
                'unique_mail_id' => $unique_id,
                'provider_mail_id' => $newId,
                'agent_id' => auth()->guard('agent')->id(),
                'client_id' => $request->c_id,
                'sender' => 'agent',
                'receiver' => 'client',
                'message' => json_encode($data),
                'mail_type' => 'Provider Private Message',
            ]);
            return redirect()->route('agent.dashboard');
            // return 'success';
        }
    }

    public function provider_prm_provider_post(Request $request)
    {
        // dd($request->all());
        $random = rand(100000, 999999);
        $provider_send = Provider::find($request->p_id);
        $provider = Provider::find(auth()->guard('provider')->id());
        $random = rand(100000, 999999);
        if ($provider_send->agent_id == null) {
            // $setting = DB::table('client_messaging_system')->where('client_id', $request->c_id)->first();
            // dd('ok');
            $setting = DB::table('provider_messaging_system')->where('provider_id', $request->p_id)->first();

            if ($request->req_type == 'Provider Provider Private message') {
                // if ($setting->request_to == 'to_email' && $setting != null) {
                //     // dd($provider);
                //     // dd('ok');
                //     $data = ['provider' => $provider->handle_name, 'agent' => $provider_send->handle_name, 'subject' => $request->subject, 'msg' => $request->message, 'to' => 'provider'];

                //     Mail::send(['text' => 'private-message-agent-provider'], $data, function ($message) use ($provider, $provider_send) {
                //         $message->to($provider_send->email)->subject('Private Message');
                //         $message->from($provider->email, $provider->handle_name . '(AC' . $provider->id . ')');
                //     });
                // } else {
                    $data = [
                        'reciever_provider_id' => auth()->guard('provider')->id(),
                        'provider_id' => $request->p_id,
                        'req_type' => 'Provider Provider Private Message',
                        'subject' => $request->subject,
                        'message' => $request->message,
                    ];
                    $maildata = ClientMail::create([
                        'unique_mail_id' => $random,
                        'to_provider' => auth()->guard('provider')->id(),
                        'provider_id' => $request->p_id,
                        'subject' => $request->subject,
                        'mail_type' => 'Provider Provider Private Message',
                        'client_msg' => $data,
                        'reply_id' => $random
                    ]);

                    $newId = $maildata->id;
                    $unique_id = $maildata->unique_mail_id;
                    // dd($unique_id);
                    $agent_sent = ProviderSent::create([
                        'unique_mail_id' => $unique_id,
                        'client_mail_id' => $newId,
                        'provider_id' => auth()->guard('provider')->id(),
                        'to_provider_id' => $request->p_id,
                        'sender' => 'provider',
                        'receiver' => 'provider',
                        'message' => json_encode($data),
                        'mail_type' => 'Provider Provider Private Message',
                    ]);
                // }

                if ($setting->allow_email_notify == 'yes' && $setting != null) {
                    $data_arr = ['req_type' => 'Provider Provider Private Message', 'c_name' => $provider_send->handle_name, 'p_name' => $provider->handle_name, 'p_data' => $provider_send];
                    Mail::send(['text' => 'provider_notification_mail'], $data_arr, function ($message) use ($provider_send, $provider) {
                        $message->to($provider_send->email)->subject('Private Message Notification');
                        $message->from($provider->email, "Aphrodite Collection");
                    });
                }
                // if ($setting->pm_email_notification == 'yes' && $setting != null) {
                //     $data_arr = ['req_type' => $request->req_type, 'c_name' => $provider_send, 'p_name' => $provider->handle_name];
                //     Mail::send(['text' => 'notification_mail'], $data_arr, function ($message) use ($provider, $provider_send) {
                //         $message->to($provider_send->email)->subject('Private Message Notification');
                //         $message->from($provider->email, "Aphrodite Collection");
                //     });
                // }
                // return 'success';
            }
        } else {
            // dd('ok2');
            $agent = Agent::find($provider_send->agent_id);
            // dd($agent);
            $setting = DB::table('provider_messaging_system')->where('agent_id', $agent->id)->first();


            if ($request->req_type == 'Provider Provider Private message') {
                if ($setting->request_to == 'to_email' && $setting != null) {
                    // dd($provider);
                    // dd('ok');
                    $data = ['provider' => $provider_send->handle_name, 'agent' => $provider->handle_name, 'subject' => $request->subject, 'msg' => $request->message, 'to' => 'provider'];

                    Mail::send(['text' => 'private-message-agent-provider'], $data, function ($message) use ($provider, $provider_send) {
                        $message->to($provider_send->email)->subject('Private Message');
                        $message->from($provider->email, $provider->handle_name . '(AC' . $provider->id . ')');
                    });
                } else {
                    $data = [
                        'reciever_provider_id' => auth()->guard('provider')->id(),
                        'provider_id' => $request->p_id,
                        'req_type' => 'Provider Provider Private Message',
                        'subject' => $request->subject,
                        'message' => $request->message,
                    ];
                    $maildata = ClientMail::create([
                        'unique_mail_id' => $random,
                        'to_provider' => auth()->guard('provider')->id(),
                        'provider_id' => $request->p_id,
                        'agent_id' => $agent->id,
                        'subject' => $request->subject,
                        'mail_type' => 'Provider Provider Private Message',
                        'client_msg' => $data,
                        'reply_id' => $random
                    ]);

                    $newId = $maildata->id;
                    $unique_id = $maildata->unique_mail_id;
                    // dd($unique_id);
                    $agent_sent = ProviderSent::create([
                        'unique_mail_id' => $unique_id,
                        'client_mail_id' => $newId,
                        'provider_id' => auth()->guard('provider')->id(),
                        'to_provider_id' => $request->p_id,
                        'agent_id' => $agent->id,
                        'sender' => 'provider',
                        'receiver' => 'provider',
                        'message' => json_encode($data),
                        'mail_type' => 'Provider Provider Private Message',
                    ]);
                }

                if ($setting->allow_email_notify == 'yes' && $setting != null) {
                    $data_arr = ['req_type' => 'Provider Provider Private Message', 'c_name' => $provider_send->handle_name, 'p_name' => $provider->handle_name, 'p_data' => $provider_send];
                    Mail::send(['text' => 'provider_notification_mail'], $data_arr, function ($message) use ($provider_send, $provider) {
                        $message->to($provider_send->email)->subject('Private Message Notification');
                        $message->from($provider->email, "Aphrodite Collection");
                    });
                }
            }
        }
        return redirect()->route('provider.dashboard')->with('message', 'Private message send successfully');
    }

    public function a_provider_prm_provider_post(Request $request)
    {
        // dd("work under processing....about to complete",$request->all());
        $random = rand(100000, 999999);
        $provider = Provider::find(auth()->guard('provider')->id());
        $agent_send = Agent::find($request->a_id);
        // $setting = DB::table('client_messaging_system')->where('client_id', $request->c_id)->first();
        $setting = DB::table('provider_messaging_system')->where('agent_id', $request->a_id)->first();

        if ($request->req_type == 'Agent Private message') {
            if ($setting->request_to == 'to_email' && $setting != null) {
                // dd($provider);
                // dd('ok');
                $data = ['provider' => $provider->handle_name, 'agent' => $agent_send->handle_name, 'subject' => $request->subject, 'msg' => $request->message, 'to' => 'provider'];

                Mail::send(['text' => 'private-message-agent-provider'], $data, function ($message) use ($provider, $agent_send) {
                    $message->to($agent_send->agency_email)->subject('Private Message');
                    $message->from($provider->email, $provider->handle_name . '(AC' . $provider->id . ')');
                });
            } else {
                // dd($request->req_type);
                $random = rand(100000, 999999);
                $data = [
                    'f_provider_id' => auth()->guard('provider')->id(),
                    'agent_id' => $request->a_id,
                    'req_type' => $request->req_type,
                    'subject' => $request->subject,
                    'message' => $request->message,
                ];
                $maildata = ClientMail::create([
                    'unique_mail_id' => $random,
                    'f_provider_id' => auth()->guard('provider')->id(),
                    'agent_id' => $request->a_id,
                    'subject' => $request->subject,
                    'mail_type' => $request->req_type,
                    'client_msg' => $data,
                    'reply_id' => $random
                ]);

                $newId = $maildata->id;
                $unique_id = $maildata->unique_mail_id;
                // dd($unique_id);
                $agent_sent = ProviderSent::create([
                    'unique_mail_id' => $unique_id,
                    'client_mail_id' => $newId,
                    'provider_id' => auth()->guard('provider')->id(),
                    'agent_id' => $request->a_id,
                    'sender' => 'provider',
                    'receiver' => 'agent',
                    'message' => json_encode($data),
                    'mail_type' => $request->req_type,
                ]);
            }

            if ($setting->allow_email_notify == 'yes' && $setting != null) {
                $data_arr = ['req_type' => $request->req_type, 'a_data' => $agent_send, 'p_name' => $provider->handle_name, 'a_name' => $agent_send->handle_name];
                Mail::send(['text' => 'provider_agent_notification_mail'], $data_arr, function ($message) use ($provider, $agent_send) {
                    $message->to($agent_send->agency_email)->subject('Private Message Notification');
                    $message->from($provider->email, "Aphrodite Collection");
                });
            }
            return redirect()->route('provider.dashboard')->with('message', 'Private message send successfully');
            // return 'success';
        }
    }


    public function agent_provider_prm_provider_post(Request $request)
    {
        dd("work under processing....about to complete", $request->all());
        $random = rand(100000, 999999);
        $provider = Provider::find(auth()->guard('provider')->id());
        $provider_send = Provider::find($request->p_id);
        // $setting = DB::table('client_messaging_system')->where('client_id', $request->c_id)->first();
        $setting = DB::table('provider_messaging_system')->where('provider_id', $request->p_id)->first();

        if ($request->req_type == 'Provider Provider Private message') {
            // dd('ok');
            $random = rand(100000, 999999);
            $data = [
                'reciever_provider_id' => auth()->guard('provider')->id(),
                'provider_id' => $request->p_id,
                'req_type' => 'Provider Provider Private Message',
                'subject' => $request->subject,
                'message' => $request->message,
            ];
            $maildata = ClientMail::create([
                'unique_mail_id' => $random,
                'to_provider' => auth()->guard('provider')->id(),
                'provider_id' => $request->p_id,
                'subject' => $request->subject,
                'mail_type' => 'Provider Provider Private Message',
                'client_msg' => $data,
                'reply_id' => $random
            ]);

            if ($setting->allow_email_notify == 'yes' && $setting != null) {
                $data_arr = ['req_type' => 'Provider Provider Private Message', 'c_name' => $provider_send->handle_name, 'p_name' => $provider->handle_name, 'p_data' => $provider_send];
                Mail::send(['text' => 'provider_notification_mail'], $data_arr, function ($message) use ($provider_send, $provider) {
                    $message->to($provider_send->email)->subject('Private Message Notification');
                    $message->from($provider->email, "Aphrodite Collection");
                });
            }
            // if ($setting->pm_email_notification == 'yes' && $setting != null) {
            //     $data_arr = ['req_type' => $request->req_type, 'c_name' => $provider_send, 'p_name' => $provider->handle_name];
            //     Mail::send(['text' => 'notification_mail'], $data_arr, function ($message) use ($provider, $provider_send) {
            //         $message->to($provider_send->email)->subject('Private Message Notification');
            //         $message->from($provider->email, "Aphrodite Collection");
            //     });
            // }
            return redirect()->route('provider.dashboard');
            // return 'success';
        }
    }

    public function client_mail_reply($type, $c_id, $p_id, $reply_id, Request $request)
    {
        // dd($request->all(), $c_id, $p_id, $reply_id, $type);
        $random = rand(100000, 999999);
        $var2 = DB::table('client_profile')->where(['client_id' => $c_id])->first();
        // dd($var2);
        $check = ClientMail::where(['unique_mail_id' => $reply_id])->first();
        $check2 = ProviderMail::where(['unique_mail_id' => $reply_id])->first();
        $admincheck = AdminMail::where(['unique_mail_id' => $reply_id])->first();
        $client = Client::find($c_id);
        $agentSetting = DB::table('provider_messaging_system')->where('agent_id', $request->id)->first();

        // dd($check,$check2);
        if ($request->has('a_id') && $request->a_id != "null" && $request->a_id != null) {
            // dd('ok', $reply_id);
            $agentdata = Agent::find($request->a_id);

            if ($check == null) {
                $data = (array) json_decode(json_encode($check2->message));

                $maildata = ClientMail::create([
                    'unique_mail_id' => $reply_id,
                    'client_id' => auth()->guard('member')->id(),
                    'provider_id' => $p_id == "null" ? null : $p_id,
                    'agent_id' => $request->a_id ?? null,
                    'subject' => $request->subject,
                    'mail_type' => 'Private Message',
                    'client_msg' => $data
                ]);
                $client_sent = ClientSent::create([
                    'unique_mail_id' => $maildata->unique_mail_id,
                    'client_mail_id' => $maildata->id,
                    'client_id' => auth()->guard('member')->id(),
                    'provider_id' => ($p_id === "null" || $p_id === null) ? null : $p_id,
                    'agent_id' => $request->a_id ?? optional($p_id)->agent_id,
                    'sender' => 'client',
                    'receiver' => $request->a_id ? 'agent' : 'provider',
                    'message' => json_encode($data),
                    'mail_type' => $type,
                ]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => $agentdata->handle_name, 'from' => $var2->handle, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                if ($agentSetting->allow_email_notify == 'yes' && $agentSetting != null && $agentSetting->request_to == "my_mailbox") {
                    switch ($type) {
                        case 'Private message':
                            $data_arr = [
                                'req_type' => $type,
                                'c_name' => $agentdata->handle_name,
                                'p_name' => $client->handle_name,
                                'p_data' => $agentdata
                            ];

                            Mail::send(['text' => 'a_provider_notification_mail'], $data_arr, function ($message) use ($agentdata, $client) {
                                $message->to($agentdata->agency_email)->subject('Private Message Notification');
                                $message->from($client->email, "Aphrodite Collection");
                            });
                            break;

                        case 'Private Message':
                            $data_arr = [
                                'req_type' => $type,
                                'c_name' => $agentdata->handle_name,
                                'p_name' => $client->handle_name,
                                'p_data' => $agentdata
                            ];

                            Mail::send(['text' => 'a_provider_notification_mail'], $data_arr, function ($message) use ($agentdata, $client) {
                                $message->to($agentdata->agency_email)->subject('Private Message Notification');
                                $message->from($client->email, "Aphrodite Collection");
                            });
                            break;

                        case 'Appointment Request':
                            $data_arr = [
                                'req_type' => $type,
                                'c_name' => $agentdata->handle_name,
                                'p_name' => $client->handle_name,
                                'p_data' => $agentdata
                            ];

                            Mail::send(['text' => 'new-request-appointment-provider'], $data_arr, function ($message) use ($agentdata, $client) {
                                $message->to($agentdata->agency_email)->subject('Aphrodite Collection Appointment Request notification');
                                $message->from($client->email, "Aphrodite Collection");
                            });
                            break;
                        case 'Pre-Screening':
                            $data_arr = [
                                'req_type' => $type,
                                'c_name' => $agentdata->handle_name,
                                'p_name' => $client->handle_name,
                                'p_data' => $agentdata
                            ];
                            Mail::send(['text' => 'a-new-request-prescreen-provider'], $data_arr, function ($message) use ($agentdata, $client) {
                                $message->to($agentdata->agency_email)->subject('Aphrodite Collection Pre-Screening request notification');
                                $message->from($client->email, "Aphrodite Collection");
                            });
                            break;
                        default:
                            // Unknown type
                            break;
                    }
                }

                return redirect()->route('request.provider.mail.details');
            } else {
                if ($agentSetting->allow_email_notify == 'yes' && $agentSetting != null && $agentSetting->request_to == "my_mailbox") {
                    switch ($type) {
                        case 'Private message':
                            $data_arr = [
                                'req_type' => $type,
                                'c_name' => $agentdata->handle_name,
                                'p_name' => $client->handle_name,
                                'p_data' => $agentdata
                            ];

                            Mail::send(['text' => 'a_provider_notification_mail'], $data_arr, function ($message) use ($agentdata, $client) {
                                $message->to($agentdata->agency_email)->subject('Private Message Notification');
                                $message->from($client->email, "Aphrodite Collection");
                            });
                            break;
                        case 'Private Message':
                            $data_arr = [
                                'req_type' => $type,
                                'c_name' => $agentdata->handle_name,
                                'p_name' => $client->handle_name,
                                'p_data' => $agentdata
                            ];

                            Mail::send(['text' => 'a_provider_notification_mail'], $data_arr, function ($message) use ($agentdata, $client) {
                                $message->to($agentdata->agency_email)->subject('Private Message Notification');
                                $message->from($client->email, "Aphrodite Collection");
                            });
                            break;
                        case 'Appointment Request':
                            $data_arr = [
                                'req_type' => $type,
                                'c_name' => $agentdata->handle_name,
                                'p_name' => $client->handle_name,
                                'p_data' => $agentdata
                            ];

                            Mail::send(['text' => 'new-request-appointment-provider'], $data_arr, function ($message) use ($agentdata, $client) {
                                $message->to($agentdata->agency_email)->subject('Aphrodite Collection Appointment Request notification');
                                $message->from($client->email, "Aphrodite Collection");
                            });
                            break;

                        case 'Pre-Screening':
                            $data_arr = [
                                'req_type' => $type,
                                'c_name' => $agentdata->handle_name,
                                'p_name' => $client->handle_name,
                                'p_data' => $agentdata
                            ];
                            Mail::send(['text' => 'a-new-request-prescreen-provider'], $data_arr, function ($message) use ($agentdata, $client) {
                                $message->to($agentdata->agency_email)->subject('Aphrodite Collection Pre-Screening request notification');
                                $message->from($client->email, "Aphrodite Collection");
                            });
                            break;
                        default:
                            // Unknown type
                            break;
                    }
                }
                $reply_mail_sent = ClientSent::where(['unique_mail_id' => $reply_id])->update(['status' => 0, 'open_date' => null]);
                $reply_mail = ClientMail::where(['unique_mail_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => $agentdata->handle_name, 'from' => $var2->handle, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                return redirect()->route('request.provider.mail.details');
            }
        }
        if ($p_id != "null") {
            // dd('ok2', $p_id);
            $var = Provider::find($p_id);
            $block_client = DB::table('block_client')
                ->where('client_id', auth()->guard('member')->id())
                ->where('provider_id', $var->id)
                ->where('status', 1) // Check if status is 0
                ->exists();
            if ($block_client) {
                $name = $var->listing;
                $id = $var->id;
                return view('admirer_alert', compact('name', 'id'));
            }
            $setting = DB::table('provider_messaging_system')->where('provider_id', $p_id)->first();

            $var1 = Provider::find($p_id);
            if ($setting->allow_email_notify == 'yes' && $setting != null) {
                $data_arr = ['req_type' => $type, 'c_name' => $var1->handle_name, 'p_name' => $client->handle_name, 'p_data' => $var1];
                Mail::send(['text' => 'provider_notification_mail'], $data_arr, function ($message) use ($var1, $client) {
                    $message->to($var1->email)->subject('Private Message Notification');
                    $message->from($client->email, "Aphrodite Collection");
                });
            }
            if ($check == null) {
                // dd('ok');
                $data = (array) json_decode(json_encode($check2->message));
                if ($request->has('id_check')) {
                    // dd($data);
                    $maildata = ClientMail::create([
                        'unique_mail_id' => $reply_id,
                        'client_id' => auth()->guard('member')->id(),
                        'provider_id' => $p_id,
                        'subject' => $request->subject,
                        'mail_type' => 'Provider Private Message',
                        'client_msg' => $data,
                        'reply_id' => $reply_id
                    ]);
                    $reply_mail2 = DB::table('mails_reply')->insert(['to' => $var1->handle_name, 'from' => $var2->handle, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                    $client_sent = ClientSent::create([
                        'unique_mail_id' => $maildata->unique_mail_id,
                        'client_mail_id' => $maildata->id,
                        'client_id' => auth()->guard('member')->id(),
                        'provider_id' => $p_id,
                        'agent_id' => optional($p_id)->agent_id,
                        'sender' => 'client',
                        'receiver' => 'provider',
                        'message' => json_encode($data),
                        'mail_type' => $type,
                    ]);
                    return redirect()->route('request.provider.mail.details');
                }
                $maildata = ClientMail::create([
                    'unique_mail_id' => $random,
                    'client_id' => auth()->guard('member')->id(),
                    'provider_id' => $p_id,
                    'subject' => $request->subject,
                    'mail_type' => 'Provider Private Message',
                    'client_msg' => $data
                ]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => $var1->handle_name, 'from' => $var2->handle, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $random]);
                return redirect()->route('request.provider.mail.details');
            } else {
                // dd($var1, $var2, $type, $reply_id, $request->message);
                $data_arr = [
                    'req_type' => $type,
                    'c_name' => $var1->handle_name,
                    'p_name' => $var2->handle,
                    'p_data' => $var1
                ];
                switch ($request->req_type) {
                    case 'Private message':
                        if ($setting->allow_email_notify == 'yes' && $setting != null) {

                            Mail::send(['text' => 'provider_notification_mail'], $data_arr, function ($message) use ($var1, $var2) {
                                $message->to($var1->email)->subject('Private Message Notification');
                                $message->from($var2->email, "Aphrodite Collection");
                            });
                        }
                        break;

                    case 'Appointment Request':
                        if ($setting->allow_email_notify == 'yes' && $setting != null) {
                            Mail::send(['text' => 'new-request-appointment-provider'], $data_arr, function ($message) use ($var1, $var2) {
                                $message->to($var1->email)->subject('Aphrodite Collection Appointment Request notification');
                                $message->from($var2->email, "Aphrodite Collection");
                            });
                        }
                        break;

                    case 'Pre-Screening':
                        if ($setting->allow_email_notify == 'yes' && $setting != null) {
                            Mail::send(['text' => 'new-request-prescreen-provider'], $data_arr, function ($message) use ($var1, $var2) {
                                $message->to($var1->email)->subject('Aphrodite Collection Pre-Screening request notification');
                                $message->from($var2->email, "Aphrodite Collection");
                            });
                        }
                        break;

                    default:
                        // Optionally handle unknown request types
                        break;
                }
                $reply_mail_sent = ClientSent::where(['unique_mail_id' => $reply_id])->update(['status' => 0, 'open_date' => null]);

                $reply_mail = ClientMail::where(['unique_mail_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => $var1->handle_name, 'from' => $var2->handle, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                return redirect()->route('request.provider.mail.details');
            }
        }
        if ($p_id == "null") {
            // dd('ok3');
            if ($admincheck == null) {
                $maildata = AdminMail::create([
                    'unique_mail_id' => $reply_id,
                    'client_id' => auth()->guard('member')->id(),
                    'admin' => "admin",
                    'subject' => $request->subject,
                    'mail_type' => 'Admin Private Message',
                    'msg' => $check2->message->message,
                    'reply_id' => $reply_id
                ]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => "admin", 'from' => $var2->handle, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                $client_sent = ClientSent::create([
                    'unique_mail_id' => $maildata->unique_mail_id,
                    'client_mail_id' => $maildata->id,
                    'client_id' => auth()->guard('member')->id(),
                    'provider_id' => ($p_id === "null" || $p_id === null) ? null : $p_id,
                    'agent_id' => $request->a_id ?? optional($p_id)->agent_id,
                    'sender' => 'client',
                    'receiver' => $request->a_id ? 'agent' : 'provider',
                    'message' => json_encode($maildata),
                    'mail_type' => $type,
                    'status' => 0,
                ]);

                $data_arr = [
                    'req_type' => $request->req_type,
                    'c_name' => 'Admin',
                    'p_name' => $var2->handle ?? 'Client'
                ];

                Mail::send(['text' => 'a_notification_mail'], $data_arr, function ($message) use ($client) {
                    $message->to(ClientHelper::adminData())->subject('Private Message Notification');
                    $message->from($client->email, "Aphrodite Collection");
                });
                return redirect()->route('request.provider.mail.details');
            } else {
                $data_arr = [
                    'req_type' => $request->req_type,
                    'c_name' => 'Admin',
                    'p_name' => $var2->handle ?? 'Client'
                ];
                Mail::send(['text' => 'a_notification_mail'], $data_arr, function ($message) use ($client) {
                    $message->to(ClientHelper::adminData())->subject('Private Message Notification');
                    $message->from($client->email, "Aphrodite Collection");
                });
                $reply_mail_sent = ClientSent::where(['unique_mail_id' => $reply_id])->update(['status' => 0, 'open_date' => null]);
                $reply_mail = AdminMail::where(['unique_mail_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
                $reply_mail2 = DB::table('mails_reply')->insert(['to' => "admin", 'from' => $var2->handle, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                return redirect()->route('request.provider.mail.details');
            }
            // $reply_mail = ClientMail::where(['unique_mail_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);

            // $reply_mail2 = DB::table('mails_reply')->insert(['to' => null,'admin'=>"admin",'from' => $var2->handle, 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
            // return redirect()->back();
        }
    }

    //----------------------Client Mail Inbox---------------------//
    public function provider_pm()
    {
        return view('provider.private_message');
    }
    public function provider_prm(Client $id)
    {
        $check = DB::table('client_messaging_system')->where(['client_id' => $id->id])->get();
        if ($check[0]->enable_pm == "no" || $check[0]->enable_pm == null) {
            return view('provider.provider_private_message', ['id' => $id]);
        }
        $data = Provider::find(auth()->guard('provider')->id());
        return view('provider.private_message_provider', compact('id', 'data'));
    }

    public function a_provider_prm(Client $id)
    {
        // dd($id);
        $check = DB::table('client_messaging_system')->where(['client_id' => $id->id])->get();
        if ($check[0]->enable_pm == "no" || $check[0]->enable_pm == null) {
            return view('agent.provider_private_message', ['id' => $id]);
        }
        $data = Agent::find(auth()->guard('agent')->id());
        return view('agent.private_message_provider', compact('id', 'data'));
    }
    public function provider_prm_provider(Provider $id)
    {
        $data = Provider::find(auth()->guard('provider')->id());
        return view('provider.provider_provider_private_message_provider', compact('id', 'data'));
    }

    public function a_Pro_provider_prm_provider(Agent $id)
    {
        // dd($id);
        $data = Provider::find(auth()->guard('provider')->id());
        return view('provider.agent_provider_provider_private_message_provider', compact('id', 'data'));
    }

    public function agent_provider_prm_provider(Provider $id)
    {
        // dd($id->id);
        $data = Provider::find($id->id);
        return view('agent.provider_provider_private_message_provider', compact('id', 'data'));
    }

    public function agent_agent_pm(Agent $id)
    {
        // dd($id->id);
        if ($id->id == auth()->guard('agent')->id()) {
            return redirect()->back()->with('message', 'Please note that you are trying to reach yourself. Therefore, kindly select a different Agent..');
        }
        $data = Agent::find(auth()->guard('agent')->id());
        return view('agent.agent-agent-private-message', compact('id', 'data'));
    }

    public function agent_agent_pm_post(Request $request)
    {
        // dd("work under processing....about to complete", $request->all());
        $random = rand(100000, 999999);
        $provider = Agent::find(auth()->guard('agent')->id());
        $provider_send = Agent::find($request->p_id);
        $setting = DB::table('provider_messaging_system')->where('agent_id', $request->p_id)->first();

        if ($request->req_type == 'Agent to Agent Private message') {
            if ($setting->request_to == 'to_email' && $setting != null) {
                // dd($provider);
                // dd('ok');
                $data = ['provider' => $provider_send->handle_name, 'agent' => $provider->handle_name, 'subject' => $request->subject, 'msg' => $request->message, 'to' => 'provider'];

                Mail::send(['text' => 'private-message-agent-provider'], $data, function ($message) use ($provider, $provider_send) {
                    $message->to($provider_send->agency_email)->subject('Private Message');
                    $message->from($provider->agency_email, $provider->handle_name . '(AC' . $provider->id . ')');
                });
            } else {
                // dd('ok');
                $random = rand(100000, 999999);
                $data = [
                    'reciever_agent_id' => $request->p_id,
                    'agent_id' => auth()->guard('agent')->id(),
                    'req_type' => $request->req_type,
                    'subject' => $request->subject,
                    'message' => $request->message,
                    'sender' => auth()->guard('agent')->id(),
                    'reciever' => $request->p_id
                ];
                $maildata = ClientMail::create([
                    'unique_mail_id' => $random,
                    'f_agent_id' => auth()->guard('agent')->id(),
                    'agent_id' => $request->p_id,
                    'subject' => $request->subject,
                    'mail_type' => $request->req_type,
                    'client_msg' => $data,
                    'reply_id' => $random
                ]);

                $newId = $maildata->id;
                $unique_id = $maildata->unique_mail_id;
                // dd($unique_id);
                $agent_sent = AgentSent::create([
                    'unique_mail_id' => $unique_id,
                    'client_mail_id' => $newId,
                    'f_agent_id' => $request->p_id,
                    'agent_id' => auth()->guard('agent')->id(),
                    'sender' => 'agent',
                    'receiver' => 'agent',
                    'message' => json_encode($data),
                    'mail_type' => $request->req_type,
                ]);
            }
            if ($setting->allow_email_notify == 'yes' && $setting != null) {
                $data_arr = ['req_type' => $request->req_type, 'c_name' => $provider_send->handle_name, 'p_name' => $provider->handle_name, 'p_data' => $provider_send];
                Mail::send(['text' => 'agent_notification_mail'], $data_arr, function ($message) use ($provider_send, $provider) {
                    $message->to($provider_send->agency_email)->subject('Private Message Notification');
                    $message->from($provider->agency_email, "Aphrodite Collection");
                });
            }
            // if ($setting->pm_email_notification == 'yes' && $setting != null) {
            //     $data_arr = ['req_type' => $request->req_type, 'c_name' => $provider_send, 'p_name' => $provider->handle_name];
            //     Mail::send(['text' => 'notification_mail'], $data_arr, function ($message) use ($provider, $provider_send) {
            //         $message->to($provider_send->email)->subject('Private Message Notification');
            //         $message->from($provider->email, "Aphrodite Collection");
            //     });
            // }
            return redirect()->route('agent.dashboard')->with('message', 'Private Message Send Successfully');
            // return 'success';
        }
    }

    public function provider_provider_prm(Provider $id)
    {
        $data = Provider::find(auth()->guard('provider')->id());
        return view('provider.private_message_provider', compact('id', 'data'));
    }

    public function client_pm($id)
    {
        $var = Provider::find($id);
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
        $check = DB::table('provider_messaging_system')->where(['provider_id' => $id])->get();
        if ($check[0]->enable_pm == "no" || $check[0]->enable_pm == null) {
            return view('client.disable_private_message', ['id' => $id]);
        }
        $data = Provider::find($id);
        $data2 = Client::find(auth()->guard('member')->id());
        return view('client.private_message', compact('data', 'data2'));
    }

    public function a_client_pm($id)
    {
        // dd($id);
        $data = Agent::find($id);
        $block_client = DB::table('block_client')
            ->where('client_id', auth()->guard('member')->id())
            ->where('agent_id', $id)
            ->where('status', 1) // Check if status is 0
            ->exists();
        if ($block_client) {
            $name = $data->listing;
            $id = $data->id;
            return view('admirer_alert', compact('name', 'id'));
        }
        $check = DB::table('provider_messaging_system')->where(['agent_id' => $id])->get();
        if ($check[0]->enable_pm == "no" || $check[0]->enable_pm == null) {
            return view('client.a_disable_private_message', ['id' => $id]);
        }
        $data2 = Client::find(auth()->guard('member')->id());
        return view('client.a_private_message', compact('data', 'data2'));
    }

    public function agent_to_provider_pm($id)
    {
        $data1 = Provider::where(['agent_id' => auth()->guard('agent')->id(), 'id' => $id])->first();
        if ($data1 != null) {
            return back()->with('message', 'Please note that you are trying to reach your current provider. Therefore, kindly select a different provider.');
        } else {
            $data = Provider::find($id);
            $block_client = DB::table('block_client')
                ->where('agent_id', auth()->guard('agent')->id())
                ->where('provider_id', $id)
                ->where('status', 1) // Check if status is 0
                ->exists();
            if ($block_client) {
                $name = $data->listing;
                $id = $data->id;
                return view('admirer_alert', compact('name', 'id'));
            }
            // $check = DB::table('provider_messaging_system')->where(['provider_id' => $id])->get();
            // if ($check[0]->enable_pm == "no" || $check[0]->enable_pm == null) {
            //     return view('client.a_disable_private_message', ['id' => $id]);
            // }
            $data2 = Agent::find(auth()->guard('agent')->id());
            return view('agent.a_private_message', compact('data', 'data2'));
        }
    }

    public function post_agent_to_provider_pm(Request $request)
    {
        // dd($request->all());
        $provider = Provider::find($request->id);
        $client = Agent::find(auth()->guard('agent')->id());
        $random = rand(100000, 999999);
        $setting = DB::table('provider_messaging_system')->where('provider_id', $request->id)->first();
        // dd($request->all(), $setting);
        if ($request->req_type == 'Agent Private message') {
            if ($setting->request_to == 'to_email' && $setting != null) {
                // dd($provider);
                // dd('ok');
                $data = ['provider' => $provider->handle_name, 'agent' => $client->handle_name, 'subject' => $request->subject, 'msg' => $request->message, 'to' => 'agent'];

                Mail::send(['text' => 'private-message-agent-provider'], $data, function ($message) use ($provider, $client) {
                    $message->to($provider->email)->subject('Private Message');
                    $message->from($client->agency_email, $client->handle_name . '(AC' . $client->id . ')');
                });
            } else {
                // dd('ok1');   

                // dd($request->all());
                $data = [
                    'agent_id' => auth()->guard('agent')->id(),
                    'provider_id' => $request->id,
                    'req_type' => 'Agent Private message',
                    'subject' => $request->subject,
                    'message' => $request->message,
                    'sender' => auth()->guard('agent')->id(),
                    'receiver' => $request->id,
                ];
                $check = DB::table('provider_messaging_system')->where('agent_id', auth()->guard('agent')->id())->get();
                $maildata = ClientMail::create([
                    'unique_mail_id' => $random,
                    'agent_id' => optional($provider)->agent_id,
                    'f_agent_id' => auth()->guard('agent')->id(),
                    'provider_id' => $request->id,
                    'subject' => $request->subject,
                    'mail_type' => 'Agent Private message',
                    'client_msg' => $data
                ]);

                $newId = $maildata->id;
                $unique_id = $maildata->unique_mail_id;
                // dd($unique_id);
                $agent_sent = AgentSent::create([
                    'unique_mail_id' => $unique_id,
                    'client_mail_id' => $newId,
                    'agent_id' => auth()->guard('agent')->id(),
                    'provider_id' => $request->id,
                    'sender' => 'agent',
                    'receiver' => 'provider',
                    'message' => json_encode($data),
                    'mail_type' => 'Agent Private message',
                ]);
            }
            if ($setting->allow_email_notify == 'yes' && $setting != null) {
                $data_arr = ['req_type' => $request->req_type, 'p_name' => $provider->handle_name, 'a_name' => $client->handle_name, 'a_data' => $client];
                Mail::send(['text' => 'agent_provider_notification_mail'], $data_arr, function ($message) use ($provider, $client) {
                    $message->to($provider->email)->subject('Private Message Notification');
                    $message->from($client->agency_email, "Aphrodite Collection");
                });
            }

            return redirect()->route('agent.dashboard')->with('message', 'Private Message Send Successfully');
        }
    }

    public function client_messaging_mailbox()
    {
        $login_id = auth()->guard('member')->id();
        $all_mails = ProviderMail::where(['client_id' => $login_id, 'deletes' => 0, 'folder_status' => 0])->with('provider_data')->orderby('mail_open_date', 'DESC')->get();
        $inbox = ProviderMail::where(['client_id' => $login_id, 'status' => 0, 'folder_status' => 0])->get();
        $trash_mails = ProviderMail::where(['client_id' => $login_id, 'deletes' => 1])->count();
        $manage_folder = DB::table('mail_manage_folder')->where(['client_id' => $login_id])->get();
        $sent_mails = ClientSent::where(['client_id' => $login_id, 'delete_status' => 0])->get();
        // $new_status=
        // dd($all_mails);
        return view('client.messaging_mailbox', compact('all_mails', 'trash_mails', 'inbox', 'sent_mails', 'manage_folder'));
    }

    public function open_client_sent_emails($id = null, $p_id)
    {
        // dd($id,$p_id);
        $check_mail = ClientSent::where('id', $id)->first();
        // dd($check_mail);
        $client_profile = DB::table('client_profile')->where(['client_id' => $check_mail->client_id])->first();
        // dd($check_mail);
        if ($check_mail->provider_mail_id != null) {
            if ($check_mail->unique_mail_id != null) {
                $var = ProviderMail::where('id', $check_mail->provider_mail_id)->with('client_data', 'provider_data', 'provider_data.images')->first();
                // dd($var,'ok1');
                $p_data = Client::with('state', 'cities')->find($var->client_id);
                $reply_mail = DB::table('mails_reply')->where(['reply_id' => $var->reply_id])->orderby('id', 'DESC')->get();
            } else {
                $reply_mail = null;
            }
        } elseif ($check_mail->client_mail_id != null) {
            if ($check_mail->unique_mail_id != null) {
                $var = ClientMail::with('client_data', 'provider_data')->where(['id' => $check_mail->client_mail_id])->first();
                // dd($var,'ok2');
                $p_data = Client::with('state', 'cities')->find($check_mail->client_id);
                $reply_mail = DB::table('mails_reply')->where(['reply_id' => $check_mail->unique_mail_id])->orderby('id', 'DESC')->get();
            } else {
                $reply_mail = null;
            }
        } elseif ($check_mail->admin_mail_id != null) {
            if ($check_mail->unique_mail_id != null) {
                $var = AdminMail::with('client_data', 'provider_data')->where(['id' => $check_mail->admin_mail_id])->first();
                // dd($var,'ok3');
                $p_data = 'admin';
                $reply_mail = DB::table('mails_reply')->where(['reply_id' => $var->reply_id])->orderby('id', 'DESC')->get();
            } else {
                $reply_mail = null;
            }
        }

        $type = $check_mail->mail_type;
        $okay = DB::table('request_ok_client')->where(['client_id' => $check_mail->client_id])->count();
        $notes = DB::table('my_notes')->where(['client_id' => $check_mail->client_id, 'provider_id' => $check_mail->provider_id])->latest()->first();

        // dd($type, $check_mail);
        switch ($type) {
            case "Appointment Request":
                return view('client.sent-admin-appointment-request', compact('check_mail', 'p_data', 'reply_mail', 'notes', 'client_profile', 'okay'));
                break;
            case "Pre-Screening":
                if ($check_mail->provider_id != null) {
                    return view('client.sent-request-a-pre-screening', compact('check_mail', 'p_data', 'reply_mail', 'notes', 'client_profile', 'okay'));
                } else {
                    return view('client.sent-a-request-a-pre-screening', compact('check_mail', 'p_data', 'reply_mail', 'notes', 'client_profile', 'okay'));
                }
                break;
            case "Private message":
                // dd($check_mail,$reply_mail);
                if ($check_mail->provider_id != null) {
                    return view('client.sent_reply_private_message', compact('check_mail', 'p_data', 'reply_mail', 'notes', 'client_profile', 'okay'));
                } else {
                    return view('client.sent_a_reply_private_message', compact('check_mail', 'p_data', 'reply_mail', 'notes', 'client_profile', 'okay'));
                }
                break;
            case "Private Message":
                // dd($check_mail,$reply_mail);
                if ($check_mail->provider_id != null) {
                    return view('client.sent_reply_private_message', compact('check_mail', 'p_data', 'reply_mail', 'notes', 'client_profile', 'okay'));
                } else {
                    return view('client.sent_a_reply_private_message', compact('check_mail', 'p_data', 'reply_mail', 'notes', 'client_profile', 'okay'));
                }
                break;
            case "Provider Private Message":
                // dd('This page is panding');
                return view('client.sent_client_private_message', compact('check_mail', 'p_data', 'reply_mail', 'notes', 'client_profile', 'okay'));
                break;
            case "Request ok":
                if ($check_mail->provider_id != null) {
                    return view('client.sent-message-request-okay', compact('check_mail', 'p_data', 'reply_mail', 'notes', 'client_profile', 'okay'));
                } else {
                    return view('client.sent-a-message-request-okay', compact('check_mail', 'p_data', 'reply_mail', 'notes', 'client_profile', 'okay'));
                }
                break;
            case "Admin Private Message":
                return view('client.sent_client_to_admin_pm', compact('check_mail', 'reply_mail', 'notes', 'okay'));
                break;
            default:
                dd('okkk');
        }

        // if ($p_id == "null") {
        //     $check_mail = AdminMail::where('id', $id)->with('client_data', 'provider_data', 'client_data.cities')->first();
        //     $replymail = DB::table('mails_reply')->where(['reply_id' => $check_mail->unique_mail_id])->orderby('id', 'DESC')->get();
        //     $client_profile = DB::table('client_profile')->where(['client_id' => $check_mail->client_id])->first();
        //     // dd($check_mail,$replymail,$client_profile);
        //     return view('client.admin_sent_private_message', compact('check_mail', 'replymail', 'client_profile'));
        // }
        // $check_mail = ClientMail::where('id', $id)->with('client_data', 'provider_data', 'client_data.cities')->first();
        // $p_data = Provider::with('states', 'cities', 'images')->find($check_mail->provider_id);
        // $var = DB::table('provider_messaging_system')->where('provider_id', $check_mail->provider_id)->first();
        // $reply_mail = DB::table('mails_reply')->where(['reply_id' => $check_mail->unique_mail_id])->orderby('id', 'DESC')->get();
        // $notes = DB::table('provider_notes')->where(['client_id' => $check_mail->client_id, 'provider_id' => $check_mail->provider_id])->latest()->first();
        // $client_profile = DB::table('client_profile')->where(['client_id' => $check_mail->client_id])->first();
        // $okay = DB::table('request_ok_client')->where(['client_id' => $check_mail->client_data->id])->count();
        // $type = $check_mail->mail_type;
        // // dd($type);
        // switch ($type) {
        //     case "Appointment Request":
        //         return view('provider.admin-appointment-request', compact('check_mail', 'p_data', 'reply_mail', 'notes', 'client_profile', 'okay'));
        //         break;
        //     case "Pre-Screening":
        //         return view('provider.request-a-pre-screening', compact('check_mail', 'p_data', 'reply_mail', 'notes', 'client_profile', 'okay'));
        //         break;
        //     case "Private Message":
        //         return view('provider.reply_private_message', compact('check_mail', 'p_data', 'reply_mail', 'notes', 'client_profile', 'okay'));
        //         break;
        //     case "Provider Private Message":
        //         return view('provider.client_private_message', compact('check_mail', 'p_data', 'reply_mail', 'notes', 'client_profile', 'okay'));
        //         break;
        //     default:
        //         return view('provider.message-request-okay', compact('check_mail', 'p_data', 'reply_mail', 'notes', 'client_profile', 'okay'));
        // }
    }

    public function provider_mail(Request $request)
    {
        if ($request->action == 'delete') {
            ProviderMail::whereIn('id', $request->ids)->update(['deletes' => 1, 'trash_date' => Carbon::now()]);
            $login_id = auth()->guard('member')->id();
            $trash_mails = ProviderMail::where(['client_id' => $login_id, 'deletes' => 1])->count();
            $all_mails = ProviderMail::where(['client_id' => $login_id, 'deletes' => 0])->count();
            return response()->json(['status' => 'delete', 'all_mails' => $all_mails, 'trash_mails' => $trash_mails]);
        }
        if ($request->action == 'read') {
            ProviderMail::whereIn('id', $request->ids)->update(['status' => '1', 'open_date' => Carbon::now()]);
            return response()->json(['status' => 'read']);
        } else {
            ProviderMail::whereIn('id', $request->ids)->update(['status' => '0', 'open_date' => null]);
            return response()->json(['status' => 'unread']);
        }
    }

    public function client_trash_emails()
    {
        $login_id = auth()->guard('member')->id();
        $trash_mails = ProviderMail::where(['client_id' => $login_id, 'deletes' => 1])->with('provider_data')->orderby('id', 'DESC')->get();
        $sent_mails = ClientSent::where(['client_id' => $login_id, 'delete_status' => 0])->get();
        $inbox = ProviderMail::where(['client_id' => $login_id, 'status' => 0])->get();
        $all_mails = ProviderMail::where(['client_id' => $login_id, 'deletes' => 0])->count();
        $manage_folder = DB::table('mail_manage_folder')->where(['client_id' => $login_id])->get();
        return view('client.messaging_trash', compact('all_mails', 'trash_mails', 'sent_mails', 'inbox', 'manage_folder'));
    }

    public function client_sent_emails()
    {
        $login_id = auth()->guard('member')->id();
        $admin_mail = AdminMail::where(['client_id' => $login_id, 'delete_status' => 0])->get()->toArray();
        $provider_mail = ClientMail::where(['client_id' => $login_id, 'delete_status' => 0])->with('provider_data')->orderby('mail_open_date', 'DESC')->get()->toArray();
        $array_Merge = collect(array_merge($admin_mail, $provider_mail));
        $sent_mails = ClientSent::where(['client_id' => $login_id, 'delete_status' => 0])->get();        // dd($sent_mails);

        $all_mails = ProviderMail::where(['client_id' => $login_id, 'deletes' => 0])->with('provider_data')->orderby('id', 'DESC')->get();
        $trash_mails = ProviderMail::where(['client_id' => $login_id, 'deletes' => 1])->count();
        $inbox = ProviderMail::where(['client_id' => $login_id, 'status' => 0])->get();
        $manage_folder = DB::table('mail_manage_folder')->where(['client_id' => $login_id])->get();
        $client_sent = ClientSent::where(['client_id' => $login_id, 'delete_status' => 0])->orderBy('id', 'desc')->get();

        return view('client.messaging_sent', compact('all_mails', 'sent_mails', 'trash_mails', 'inbox', 'manage_folder', 'client_sent'));
    }

    public function client_mail_restore(Request $request)
    {
        $login_id = auth()->guard('member')->id();
        if ($request->action == 'restore') {
            ProviderMail::whereIn('id', $request->ids)->update(['deletes' => 0, 'trash_date' => null]);
            $trash_mails = ProviderMail::where(['client_id' => $login_id, 'deletes' => 1])->count();
            $all_mails = ProviderMail::where(['client_id' => $login_id, 'deletes' => 0])->count();
            return response()->json(['status' => 'restore', 'all_mails' => $all_mails, 'trash_mails' => $trash_mails]);
        } else {
            ProviderMail::whereIn('id', $request->ids)->update(['deletes' => 2, 'status' => 1]);
            $trash_mails = ProviderMail::where(['client_id' => $login_id, 'deletes' => 1])->count();
            return response()->json(['status' => 'p_delete', 'trash_mails' => $trash_mails]);
        }
    }

    public function p_appointment_request_mail($id = null)
    {
        // dd('ok');
        $check_mail = ProviderMail::where('id', $id)->with('client_data', 'provider_data', 'provider_data.images', 'provider_data.gif')->first();
        // dd($check_mail);
        $check_mail->update(['status' => 1, 'open_date' => Carbon::now()]);
        $agent_sent = AgentSent::where('unique_mail_id', $check_mail->unique_mail_id)->first();
        // dd($agent_sent);
        $client_sent = ClientSent::where('unique_mail_id', $check_mail->unique_mail_id)->first();
        $provider_sent = ProviderSent::where('unique_mail_id', $check_mail->unique_mail_id)->first();
        $admin_sent = AdminSent::where('unique_mail_id', $check_mail->unique_mail_id)->first();
        // dd($check_mail);
        if ($agent_sent != null) {
            $agent_sent->update(['status' => 1, 'open_date' => Carbon::now()]);
        }
        if ($provider_sent != null) {
            $provider_sent->update(['status' => 1, 'open_date' => Carbon::now()]);
        }
        if ($client_sent != null) {
            $client_sent->update(['status' => 1, 'open_date' => Carbon::now()]);
        }
        if ($admin_sent != null) {
            $admin_sent->update(['status' => 1, 'open_date' => Carbon::now()]);
        }
        $manage_folder = DB::table('mail_manage_folder')->where(['client_id' => auth()->guard('member')->id()])->get();
        if ($check_mail->mail_type == "Admin Private Message" && $check_mail->reply_id != null) {
            $replymail = DB::table('mails_reply')->where(['reply_id' => $check_mail->reply_id])->orderby('id', 'DESC')->get();
            return view('client.admin_private_message', compact('check_mail', 'replymail', 'manage_folder'));
        }

        if ($check_mail->reply_id != null) {
            $var = ClientMail::with('client_data', 'provider_data')->where(['unique_mail_id' => $check_mail->reply_id])->first();
            $p_data = Client::with('state', 'cities')->find($check_mail->client_id);
            $reply_mail = DB::table('mails_reply')->where(['reply_id' => $check_mail->reply_id])->orderby('id', 'DESC')->get();
        } else {

            $reply_mail = null;
        }
        if ($check_mail->client_id != null) {

            $okay = DB::table('request_ok_client')->where(['client_id' => $check_mail->client_id])->count();
            $notes = DB::table('my_notes')->where(['client_id' => $check_mail->client_id, 'provider_id' => $check_mail->provider_id])->latest()->first();
        } else {
            $okay = null;
            $notes = null;
        }
        $type = $check_mail->mail_type;
        // dd($type);
        switch ($type) {
            case "Appointment Request":
                return view('client.admin-appointment-request', compact('check_mail', 'p_data', 'notes', 'var', 'reply_mail', 'manage_folder', 'okay'));
                break;
            case "Pre-Screening":
                if ($check_mail->provider_id != null) {
                    return view('client.request-a-pre-screening', compact('check_mail', 'p_data', 'notes', 'var', 'reply_mail', 'manage_folder', 'okay'));
                } else {
                    return view('client.a-request-a-pre-screening', compact('check_mail', 'p_data', 'notes', 'var', 'reply_mail', 'manage_folder', 'okay'));
                }
                break;
            case "Private Message":
                if ($check_mail->provider_id != null) {
                    return view('client.reply_private_message', compact('check_mail', 'p_data', 'notes', 'var', 'reply_mail', 'manage_folder', 'okay'));
                } else {
                    return view('client.a_reply_private_message', compact('check_mail', 'p_data', 'notes', 'var', 'reply_mail', 'manage_folder', 'okay'));
                }
                break;
            case "Provider Private Message":
                if ($check_mail->agent_id != null) {
                    return view('client.provider_private_message', compact('check_mail', 'reply_mail', 'notes', 'manage_folder', 'okay'));
                } else {
                    return view('client.provider_private_message_two', compact('check_mail', 'reply_mail', 'notes', 'manage_folder', 'okay'));
                }
                break;
            default:
                // dd('okkk');
                return view('client.message-request-okay', compact('check_mail', 'p_data', 'var', 'notes', 'reply_mail', 'manage_folder', 'okay'));
        }
    }

    public function forword_to_mail(Request $request)
    {
        // dd($request->all());
        if ($request->p_id != null) {
            $provider = Provider::find($request->p_id);
            $client = Client::find($request->c_id);
            $data = ['p_id' => $provider->id, 'c_id' => $client->id, 'mails' => $request->mail_id];
        } else {
            $client = Client::find($request->c_id);
            $data = ['p_id' => "admin", 'c_id' => $client->id, 'mails' => $request->mail_id];
        }
        switch ($request->type) {
            case "Appointment Request":
                Mail::send(['text' => 'forword-appointment-request-client-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($client->email)->subject('Appointment Request');
                    $message->from($provider->email, $provider->handle_name . ' (AC' . $provider->id . ')');
                });
                return response()->json(['data' => 'Mail Send Successfully']);
                break;
            case "Pre-Screening":
                Mail::send(['text' => 'forword-pre-screening-client-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($client->email)->subject('Pre-Screening');
                    $message->from($provider->email, $provider->handle_name . ' (AC' . $provider->id . ')');
                });
                return response()->json(['data' => 'Mail Send Successfully']);
                break;

            case "Private Message":
                Mail::send(['text' => 'forword-private-message-client-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($client->email)->subject('Private Message');
                    $message->from($provider->email, $provider->handle_name . ' (AC' . $provider->id . ')');
                });
                return response()->json(['data' => 'Mail Send Successfully']);
                break;
            case "Admin Private Message";
                Mail::send(['text' => 'forword-admin-private-message-client-mail'], $data, function ($message) use ($client) {
                    $message->to($client->email)->subject('Private Message');
                    $message->from("admin@gmail.com", "amdin");
                });
                return response()->json(['data' => 'Mail Send Successfully']);
                break;

            case "Provider Private Message":
                Mail::send(['text' => 'forword-provider-private-message-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($client->email)->subject('Private Message');
                    $message->from($provider->email, $provider->handle_name . ' (AC' . $provider->id . ')');
                });
                return response()->json(['data' => 'Mail Send Successfully']);
                break;

            default:
                Mail::send(['text' => 'forword-request-okay-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($client->email)->subject('Request Okay');
                    $message->from($provider->email, $provider->handle_name . ' (AC' . $provider->id . ')');
                });
                return response()->json(['data' => 'Mail Send Successfully']);
        }
    }

    public function open_p_appointment_request_mail($id = null)
    {
        // dd($id);

        // $check_mail = ProviderMail::where('id', $id)->with('client_data', 'provider_data', 'provider_data.images')->first();
        $check_mail = ProviderSent::where('id', $id)->first();
        // dd($check_mail);
        // if ($check_mail->unique_mail_id != null) {
        //     $var = ProviderMail::where(['unique_mail_id' => $check_mail->unique_mail_id])->first();
        //     // dd($var);
        //     $p_data = Client::with('state', 'cities')->find($var->client_id);
        //     $reply_mail = DB::table('mails_reply')->where(['reply_id' => $check_mail->unique_mail_id])->orderby('id', 'DESC')->get();
        // } else {
        //     $reply_mail = null;
        // }

        if ($check_mail->provider_mail_id != null) {
            if ($check_mail->unique_mail_id != null) {
                $var = ProviderMail::where('id', $check_mail->provider_mail_id)->with('client_data', 'provider_data', 'provider_data.images')->first();
                // dd($var,'ok1');
                $p_data = Client::with('state', 'cities')->find($var->client_id);
                $reply_mail = DB::table('mails_reply')->where(['reply_id' => $var->reply_id])->orderby('id', 'DESC')->get();
            } else {
                $reply_mail = null;
            }
        } elseif ($check_mail->client_mail_id != null) {
            if ($check_mail->unique_mail_id != null) {
                $var = ClientMail::with('client_data', 'provider_data')->where(['unique_mail_id' => $check_mail->unique_mail_id])->first();
                // dd($var,'ok2');
                $p_data = Client::with('state', 'cities')->find($var->client_id);
                $reply_mail = DB::table('mails_reply')->where(['reply_id' => $var->reply_id])->orderby('id', 'DESC')->get();
            } else {
                $reply_mail = null;
            }
        } elseif ($check_mail->admin_mail_id != null) {
            if ($check_mail->unique_mail_id != null) {
                $var = AdminMail::with('client_data', 'provider_data')->where(['unique_mail_id' => $check_mail->unique_mail_id])->first();
                // dd($var,'ok3');
                $p_data = 'admin';
                $reply_mail = DB::table('mails_reply')->where(['reply_id' => $var->reply_id])->orderby('id', 'DESC')->get();
            } else {
                $reply_mail = null;
            }
        }

        $type = $check_mail->mail_type;
        $okay = DB::table('request_ok_client')->where(['client_id' => $check_mail->client_id])->count();
        $notes = DB::table('my_notes')->where(['client_id' => $check_mail->client_id, 'provider_id' => $check_mail->provider_id])->latest()->first();
        // dd($type, $check_mail);

        switch ($type) {
            case "Appointment Request":
                return view('provider.sent-admin-appointment-request', compact('check_mail', 'p_data', 'var', 'reply_mail', 'notes', 'okay'));
                break;
            case "Pre-Screening":
                return view('provider.sent-request-a-pre-screening', compact('check_mail', 'p_data', 'var', 'reply_mail', 'notes', 'okay'));
                break;
            case "Private Message":
                // dd('working this page');
                return view('provider.sent_reply_private_message', compact('check_mail', 'p_data', 'var', 'reply_mail', 'notes', 'okay'));
                break;
            case "Provider Private Message":
                return view('provider.sent_provider_private_message', compact('check_mail', 'reply_mail', 'notes', 'okay'));
                break;
            case "Provider Provider Private Message":
                return view('provider.sent_provider_provider_private_message', compact('check_mail', 'reply_mail', 'notes', 'okay'));
                break;
            case "Agent Private message":
                return view('provider.sent_agent_provider_private_message', compact('check_mail', 'reply_mail', 'notes', 'okay'));
                break;
            case "Admin Private Message":
                return view('provider.sent_provider_to_admin_pm', compact('check_mail', 'reply_mail', 'notes', 'okay'));
                break;
            default:
                return view('provider.sent-message-request-okay', compact('check_mail', 'p_data', 'var', 'reply_mail', 'notes', 'okay'));
        }
    }

    public function a_open_p_appointment_request_mail($id = null)
    {
        $check_mail = AgentSent::where('id', $id)->first();
        // dd($check_mail);
        if ($check_mail->provider_mail_id != null) {
            if ($check_mail->unique_mail_id != null) {
                $var = ProviderMail::where('id', $check_mail->provider_mail_id)->with('client_data', 'provider_data', 'provider_data.images')->first();
                // dd($var);
                // $var = ClientMail::with('client_data', 'provider_data')->where(['unique_mail_id' => $check_mail->unique_mail_id])->first();
                // dd($var,'ok1');
                $p_data = Client::with('state', 'cities')->find($var->client_id);
                $reply_mail = DB::table('mails_reply')->where(['reply_id' => $var->reply_id])->orderby('id', 'DESC')->get();
            } else {
                $reply_mail = null;
            }
        } elseif ($check_mail->client_mail_id != null) {
            if ($check_mail->unique_mail_id != null) {
                // $var = ProviderMail::where('id', $check_mail->provider_mail_id)->with('client_data', 'provider_data', 'provider_data.images')->first();
                $var = ClientMail::with('client_data', 'provider_data')->where(['unique_mail_id' => $check_mail->unique_mail_id])->first();
                // dd($var,'ok2');
                if ($var->client_id != null) {
                    $p_data = Client::with('state', 'cities')->find($var->client_id);
                } else {
                    $p_data = Agent::with('stet', 'citi')->find($var->agent_id);
                }
                $reply_mail = DB::table('mails_reply')->where(['reply_id' => $var->reply_id])->orderby('id', 'DESC')->get();
            } else {
                $reply_mail = null;
            }
        } elseif ($check_mail->admin_mail_id != null) {
            if ($check_mail->unique_mail_id != null) {
                $var = AdminMail::with('client_data', 'provider_data')->where(['unique_mail_id' => $check_mail->unique_mail_id])->first();
                // dd($var,'ok3');
                $p_data = 'admin';
                $reply_mail = DB::table('mails_reply')->where(['reply_id' => $var->reply_id])->orderby('id', 'DESC')->get();
            } else {
                $reply_mail = null;
            }
        }
        // dd($reply_mail);
        $type = $check_mail->mail_type;
        $okay = DB::table('request_ok_client')->where(['client_id' => $check_mail->client_id])->count();
        $notes = DB::table('my_notes')->where(['client_id' => $check_mail->client_id, 'provider_id' => $check_mail->provider_id])->latest()->first();

        // dd($type);
        switch ($type) {
            case "Appointment Request":
                return view('agent.agent-admin-appointment-request', compact('check_mail', 'p_data', 'var', 'reply_mail', 'notes', 'okay'));
                break;
            case "Pre-Screening":
                return view('agent.agent-request-a-pre-screening', compact('check_mail', 'p_data', 'var', 'reply_mail', 'notes', 'okay'));
                break;
            case "Private Message":
                return view('agent.agent_reply_private_message', compact('check_mail', 'p_data', 'var', 'reply_mail', 'notes', 'okay'));
                break;
            case "Provider Private Message":
                return view('agent.sent_agent_to_client_pm', compact('check_mail', 'reply_mail', 'notes', 'okay'));
                break;
            // both Agent Private Message and Agent Private message pages are same but type is diff
            case "Agent Private Message":
                return view('agent.sent_agent_to_provider_pm', compact('check_mail', 'reply_mail', 'notes', 'okay'));
                break;
            case "Agent to Agent Private message":
                return view('agent.sent_agent_to_agent_pm', compact('check_mail', 'reply_mail', 'notes', 'okay'));
                break;
            case "Agent Private message":
                return view('agent.sent_agent_to_provider_pm', compact('check_mail', 'reply_mail', 'notes', 'okay'));
                break;
            case "fAgent Private message":
                return view('agent.sent_fagent_Agentprovider_private_message', compact('check_mail', 'reply_mail', 'notes', 'okay'));
                break;
            case "Provider Provider Private Message":
                return view('agent.sent_a_provider_provider_private_message', compact('check_mail', 'p_data', 'notes', 'reply_mail', 'okay'));
                break;
            // =================
            case "Admin Private Message":
                return view('agent.sent_agent_to_admin_pm', compact('check_mail', 'reply_mail', 'notes', 'okay'));
                break;
            default:
                return view('agent.agent-message-request-okay', compact('check_mail', 'p_data', 'var', 'reply_mail', 'notes', 'okay'));
        }
    }

    public function available_now_form()
    {
        $login_id = auth()->guard('provider')->id();
        $profile = DB::table('upload_images')->where(['provider_id' => $login_id])->first();
        // dd($profile);
        $country = Country::all();
        $data = Provider::where(['id' => $login_id])->first();
        $tPoints = DB::table('points_table')->where(['provider_id' => $login_id])->first();
        return view('provider.available-now-form', compact('country', 'data', 'profile', 'tPoints'));
    }

    public function available_now_form2(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('provider')->id();
        $provider = Provider::find($login_id);
        $available_today = json_encode($request->available_today);
        $ad_opction = json_encode($request->ad_opction);
        if ($request->donation == 'Entered') {
            $donation = '$' . $request->amount . ' for ' . $request->time . ' or $' . $request->amount1 . ' for ' . $request->time1 . ' ' . $request->currency;
        } else {
            $donation = $request->donation;
        }
        $state = State::find($request->state);
        $city = City::find($request->city);
        Session::put([
            'provider_id' => $login_id,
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
        $type = 'insert';
        if ($provider->vip_upgrade != null) {
            return redirect()->route('available.now.purchase');
        } else {

            return view('provider.available-now-purchase', compact('state', 'city', 'provider', 'type'));
        }
    }

    public function re_post_available_now2(Request $request)
    {
        // dd($request->all());

        $login_id = auth()->guard('provider')->id();
        $available_now = DB::table('available_now')->where(['provider_id' => $login_id])->first();
        $provider = Provider::find($login_id);
        $available_today = json_encode($request->available_today);
        $ad_opction = json_encode($request->ad_opction);
        if ($request->amount != null) {
            $donation = '$' . $request->amount . ' for ' . $request->time . ' or $' . $request->amount1 . ' for ' . $request->time1 . ' ' . $request->currency;
        } elseif ($request->donation == 'Entered' && $request->amount == null) {
            $donation = $available_now->donation;
        } else {
            $donation = $request->donation;
        }
        $state = State::find($request->state);
        $city = City::find($request->city);
        Session::put([
            'provider_id' => $login_id,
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
        $type = 'update';
        if ($provider->vip_upgrade != null) {
            return redirect()->route('available.now.purchase');
        } else {
            return view('provider.available-now-purchase', compact('state', 'city', 'provider', 'type'));
        }
    }


    public function available_now_purchase(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('provider')->id();

        $insert = DB::table('available_now')->where(['provider_id' => $login_id])->delete();
        $provider = Provider::find($login_id);

        if ($provider->vip_upgrade == null) {
            $tPoints = DB::table('points_table')->where(['provider_id' => $login_id])->first();
            $point_history = DB::table('points_history')->insert([
                'provider_id' => $provider->id,
                'total_points' => $tPoints->points - 1,
                'description' => '1 points used to purchase available now ad',
                'deducted' => '1',
                'city' => session()->get('city'),
                'state' => session()->get('state')
            ]);
            $update_tPoints = DB::table('points_table')->where(['provider_id' => $login_id])->update(['points' => $tPoints->points - 1]);
        }
        $insert = DB::table('available_now')->insert([
            'provider_id' => $login_id,
            'country' => Session::get('country'),
            'state' => Session::get('state'),
            'city' => Session::get('city'),
            'visiting' => Session::get('visiting'),
            'donation' => Session::get('donation'),
            'incall' => Session::get('incall'),
            'incall_location' => Session::get('incall_location'),
            'outcall' => Session::get('outcall'),
            'outcall_location' => Session::get('outcall_location'),
            'available_today' => Session::get('available_today'),
            'ad_opction' => Session::get('ad_opction'),
            'my_website' => Session::get('my_website'),
            'show_photos' => Session::get('show_photos'),
        ]);
        session()->forget('incall_location');
        session()->forget('outcall_location');
        return redirect()->route('available.now')->with('message', 'Available Now Ad Added Successfully');
    }


    public function available_ad_view(Request $request)
    {
        $id = auth()->guard('provider')->id();
        $avl_id = $request->id;
        $available_now = DB::table('available_now')->where(['id' => $avl_id])->first();
        $provider = Provider::with('states', 'cities')->find($available_now->provider_id);
        $thumb = DB::table('upload_images')->where(['provider_id' => $provider->id])->first();
        $avail_city = DB::table('cities')->where(['id' => $available_now->city])->first();
        $avail_state = DB::table('states')->where(['id' => $available_now->state])->first();
        $gif_use_images = DB::table('animated_gif')->where(['provider_id' => $provider->id])->first();

        // dd($avail_city);
        return view('provider.available-ad-view', compact('provider', 'thumb', 'available_now', 'avail_city', 'avail_state', 'gif_use_images'));
    }

    public function admin_re_payment()
    {
        return view('provider.admin-re-payment');
    }
    public function client_message_setting()
    {
        $data = Client::find(auth()->guard('member')->id());
        $data2 = DB::table('client_messaging_system')->where('client_id', auth()->guard('member')->id())->get();
        return view('client.client_message_setting', compact('data', 'data2'));
    }

    public function client_update_messages_setting(Request $request)
    {
        // dd($request->all());
        $var = DB::table('client_messaging_system')->updateOrInsert(['client_id' => auth()->guard('member')->id()], ['enable_pm' => $request->enable_pm, 'pm_email_notification' => $request->pm_email_notification, 'okay_insruction' => $request->okay_insruction, 'time_zone' => $request->time_zone]);
        $client = Client::find(auth()->guard('member')->id())->update(['time_zone' => $request->time_zone]);
        $ac_system = DB::table('client_system_option')->updateOrInsert(
            ['client_id' => auth()->guard('member')->id()],
            [
                'client_id' => auth()->guard('member')->id(),
                'pm_email_notification' => $request->pm_email_notification,
            ]
        );
        return redirect()->route('client.dashbord')->with('message', 'Mail Setting Updated!!');
    }

    public function client_mails_move(Request $request)
    {
        // dd($request->all());
        if ($request->has('id') == true) {
            $folder = DB::table('mail_manage_folder')->where(['id' => $request->id])->first();
            if ($request->folder_name == 'inbox') {
                $arr3 = json_decode($folder->mails);
                foreach ($request->mails as $i) {
                    $index = array_search($i, $arr3);
                    unset($arr3[$index]);
                }
                $array = array_values($arr3);
                $update_status = ProviderMail::whereIn('id', $request->mails)->update(['folder_status' => 0]);
                $folder_update = DB::table('mail_manage_folder')->where(['id' => $request->id])->update(['mails' => json_encode($array)]);
                return response()->json([
                    'data' => $request->folder_name
                ]);
            }
            if ($request->id == $request->folder_name) {
                $arr3 = json_decode($folder->mails);
                $mail_manage_folder = DB::table('mail_manage_folder')->where(['id' => $request->folder_name])->update(['mails' => json_encode($arr3)]);
                $update_status = ProviderMail::whereIn('id', $request->mails)->update(['folder_status' => 1]);
                return response()->json([
                    'data' => $request->folder_name
                ]);
            }
            if ($folder != null) {
                $arr = json_decode($folder->mails);
                foreach ($request->mails as $i) {
                    $index = array_search($i, $arr);
                    unset($arr[$index]);
                }
                if (count($arr) == 0) {
                    $array = null;
                } else {
                    $array = json_encode(array_values($arr));
                }
                $exist_folder = DB::table('mail_manage_folder')->where(['id' => $request->folder_name])->first();
                if ($exist_folder->mails == null) {
                    $mail_manage_folder = DB::table('mail_manage_folder')->where(['id' => $request->folder_name])->update(['mails' => json_encode($request->mails)]);
                } else {
                    $arr1 = json_decode($exist_folder->mails);
                    $arr2 = array_merge($arr1, $request->mails);
                    $mail_manage_folder = DB::table('mail_manage_folder')->where(['id' => $request->folder_name])->update(['mails' => json_encode($arr2)]);
                }
                $folder_update = DB::table('mail_manage_folder')->where(['id' => $request->id])->update(['mails' => $array]);
                $update_status = ProviderMail::whereIn('id', $request->mails)->update(['folder_status' => 1]);
                return response()->json([
                    'data' => $request->folder_name
                ]);
            }
        }
        $folder = DB::table('mail_manage_folder')->where(['id' => $request->folder_name])->first();
        if ($folder != null) {
            $arr = json_decode($folder->mails);
            if ($arr == null) {
                $arr = $request->mails;
            } else {
                foreach ($request->mails as $i) {
                    $arr[] = $i;
                }
            }
            $mail_manage_folder = DB::table('mail_manage_folder')->where(['id' => $folder->id])->update(['mails' => json_encode($arr)]);
            $update_status = ProviderMail::whereIn('id', $request->mails)->update(['folder_status' => 1]);
            return response()->json([
                'data' => $request->folder_name
            ]);
        }
    }

    public function provider_mails_move(Request $request)
    {
        if ($request->has('id') == true) {
            $folder = DB::table('provider_mail_manage')->where(['id' => $request->id])->first();
            if ($request->folder_name == 'inbox') {
                $arr3 = json_decode($folder->mails);
                foreach ($request->mails as $i) {
                    $index = array_search($i, $arr3);
                    unset($arr3[$index]);
                }
                $array = array_values($arr3);
                $update_status = ClientMail::whereIn('id', $request->mails)->update(['folder_status' => 0]);
                $folder_update = DB::table('provider_mail_manage')->where(['id' => $request->id])->update(['mails' => json_encode($array)]);
                return response()->json([
                    'data' => $request->folder_name
                ]);
            }
            if ($request->id == $request->folder_name) {

                $arr3 = json_decode($folder->mails);
                $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode($arr3)]);
                $update_status = ClientMail::whereIn('id', $request->mails)->update(['folder_status' => 1]);
                return response()->json([
                    'data' => $request->folder_name
                ]);
            }
            if ($folder != null) {
                // dd('ok3');

                $arr = json_decode($folder->mails);
                foreach ($request->mails as $i) {
                    $index = array_search($i, $arr);
                    unset($arr[$index]);
                }
                if (count($arr) == 0) {
                    $array = null;
                } else {
                    $array = json_encode(array_values($arr));
                }
                $exist_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->first();
                if ($exist_folder->mails == null) {
                    $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode($request->mails)]);
                } else {
                    $arr1 = json_decode($exist_folder->mails);
                    $arr2 = array_merge($arr1, $request->mails);
                    $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode($arr2)]);
                }
                $folder_update = DB::table('provider_mail_manage')->where(['id' => $request->id])->update(['mails' => $array]);
                $update_status = ClientMail::whereIn('id', $request->mails)->update(['folder_status' => 1]);
                return response()->json([
                    'data' => $request->folder_name
                ]);
            }
        }


        $folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->first();
        if ($folder != null) {

            $arr = json_decode($folder->mails);
            if ($arr == null) {
                $arr = $request->mails;
            } else {
                foreach ($request->mails as $i) {
                    $arr[] = $i;
                }
            }
            $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $folder->id])->update(['mails' => json_encode($arr)]);
            $update_status = DB::table('client_mails')->whereIn('id', $request->mails)->update(['folder_status' => 1]);
            return response()->json([
                'data' => $request->folder_name
            ]);
        }
    }

    public function a_provider_mails_move(Request $request)
    {
        // dd($request->all());
        if ($request->has('id') == true) {
            $folder = DB::table('provider_mail_manage')->where(['id' => $request->id])->first();
            if ($request->folder_name == 'inbox') {
                $arr3 = json_decode($folder->mails);
                foreach ($request->mails as $i) {
                    $index = array_search($i, $arr3);
                    unset($arr3[$index]);
                }
                $array = array_values($arr3);
                $update_status = ClientMail::whereIn('id', $request->mails)->update(['folder_status' => 0]);
                $folder_update = DB::table('provider_mail_manage')->where(['id' => $request->id])->update(['mails' => json_encode($array)]);
                return response()->json([
                    'data' => $request->folder_name
                ]);
            }
            if ($request->id == $request->folder_name) {

                $arr3 = json_decode($folder->mails);
                $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode($arr3)]);
                $update_status = ClientMail::whereIn('id', $request->mails)->update(['folder_status' => 1]);
                return response()->json([
                    'data' => $request->folder_name
                ]);
            }
            if ($folder != null) {
                // dd('ok3');

                $arr = json_decode($folder->mails);
                foreach ($request->mails as $i) {
                    $index = array_search($i, $arr);
                    unset($arr[$index]);
                }
                if (count($arr) == 0) {
                    $array = null;
                } else {
                    $array = json_encode(array_values($arr));
                }
                $exist_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->first();
                if ($exist_folder->mails == null) {
                    $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode($request->mails)]);
                } else {
                    $arr1 = json_decode($exist_folder->mails);
                    $arr2 = array_merge($arr1, $request->mails);
                    $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode($arr2)]);
                }
                $folder_update = DB::table('provider_mail_manage')->where(['id' => $request->id])->update(['mails' => $array]);
                $update_status = ClientMail::whereIn('id', $request->mails)->update(['folder_status' => 1]);
                return response()->json([
                    'data' => $request->folder_name
                ]);
            }
        }


        $folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->first();
        if ($folder != null) {

            $arr = json_decode($folder->mails);
            if ($arr == null) {
                $arr = $request->mails;
            } else {
                foreach ($request->mails as $i) {
                    $arr[] = $i;
                }
            }
            $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $folder->id])->update(['mails' => json_encode($arr)]);
            $update_status = DB::table('client_mails')->whereIn('id', $request->mails)->update(['folder_status' => 1]);
            return response()->json([
                'data' => $request->folder_name
            ]);
        }
    }

    public function single_mails_move(Request $request)
    {
        if ($request->folder_name == 'inbox') {
            $exist_folder = DB::table('mail_manage_folder')->where(['client_id' => auth()->guard('member')->id()])->get();
            foreach ($exist_folder as $key => $i) {
                $arr = [];
                $arr = json_decode($i->mails);
                $index = in_array($request->mails, $arr);
                // dd($request->mails,$arr,$index);
                if ($index == true) {
                    $row_index = $i;
                    $row_index1 = json_decode($row_index->mails);
                    $index_key = array_search($request->mails, $row_index1);
                    unset($row_index1[$index_key]);
                    $array = array_values($row_index1);
                    $folder = DB::table('mail_manage_folder')->where(['id' => $request->folder_name])->first();
                    $update_status = ProviderMail::where('id', $request->mails)->update(['folder_status' => 0]);
                    $folder_update = DB::table('mail_manage_folder')->where(['id' => $row_index->id])->update(['mails' => json_encode($array)]);
                    // $folder_update2 = DB::table('mail_manage_folder')->where(['id' => $request->folder_name])->update(['mails' => json_encode($array_merge)]);

                    return response()->json([
                        'data' => $request->folder_name
                    ]);
                }
            }
        }
        $data = ProviderMail::where('id', $request->mails)->pluck('folder_status');

        if ($data[0] == 0) {
            $exist_folder = DB::table('mail_manage_folder')->where(['id' => $request->folder_name])->first();
            if ($exist_folder->mails == null) {
                $mail_manage_folder = DB::table('mail_manage_folder')->where(['id' => $request->folder_name])->update(['mails' => json_encode([$request->mails])]);
            } else {
                $arr1 = json_decode($exist_folder->mails);
                $arr2 = array_merge($arr1, [$request->mails]);
                $mail_manage_folder = DB::table('mail_manage_folder')->where(['id' => $request->folder_name])->update(['mails' => json_encode($arr2)]);
            }
            $update_status = ProviderMail::where('id', $request->mails)->update(['folder_status' => 1]);
            return response()->json([
                'data' => $request->folder_name
            ]);
        } else {
            // dd('ok1',$request->all());
            $exist_folder = DB::table('mail_manage_folder')->where(['client_id' => auth()->guard('member')->id()])->get();
            foreach ($exist_folder as $key => $i) {
                $arr = [];
                $arr = json_decode($i->mails);

                $index = $arr != null ? in_array($request->mails, $arr) : false;
                if ($index == true) {
                    $row_index = $i;
                    $row_index1 = json_decode($row_index->mails);
                    $index_key = array_search($request->mails, $row_index1);
                    unset($row_index1[$index_key]);
                    $array = array_values($row_index1);
                    $folder = DB::table('mail_manage_folder')->where(['id' => $request->folder_name])->first();
                    $array_merge = $folder->mails != null || json_decode($folder->mails) != [] || json_decode($folder->mails) != null ? array_merge([$request->mails], json_decode($folder->mails)) : [$request->mails];
                    $update_status = ProviderMail::where('id', $request->mails)->update(['folder_status' => 1]);
                    $folder_update = DB::table('mail_manage_folder')->where(['id' => $row_index->id])->update(['mails' => json_encode($array)]);
                    $folder_update2 = DB::table('mail_manage_folder')->where(['id' => $request->folder_name])->update(['mails' => json_encode($array_merge)]);

                    return response()->json([
                        'data' => $request->folder_name
                    ]);
                }
            }
        }
    }

    public function provider_single_mails_move(Request $request)
    {
        if ($request->folder_name == 'inbox') {
            $exist_folder = DB::table('provider_mail_manage')->where(['provider_id' => auth()->guard('provider')->id()])->get();
            foreach ($exist_folder as $key => $i) {
                $arr = [];
                $arr = json_decode($i->mails);
                $index = in_array($request->mails, $arr);
                // dd($request->mails,$arr,$index);
                if ($index == true) {
                    $row_index = $i;
                    $row_index1 = json_decode($row_index->mails);
                    $index_key = array_search($request->mails, $row_index1);
                    unset($row_index1[$index_key]);
                    $array = array_values($row_index1);
                    $folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->first();
                    $update_status = ClientMail::where('id', $request->mails)->update(['folder_status' => 0]);
                    $folder_update = DB::table('provider_mail_manage')->where(['id' => $row_index->id])->update(['mails' => json_encode($array)]);
                    // $folder_update2 = DB::table('mail_manage_folder')->where(['id' => $request->folder_name])->update(['mails' => json_encode($array_merge)]);

                    return response()->json([
                        'data' => $request->folder_name
                    ]);
                }
            }
        }
        $data = ClientMail::where('id', $request->mails)->pluck('folder_status');

        if ($data[0] == 0) {
            $exist_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->first();
            if ($exist_folder->mails == null) {
                $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode([$request->mails])]);
            } else {
                $arr1 = json_decode($exist_folder->mails);
                $arr2 = array_merge($arr1, [$request->mails]);
                $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode($arr2)]);
            }
            $update_status = ClientMail::where('id', $request->mails)->update(['folder_status' => 1]);
            return response()->json([
                'data' => $request->folder_name
            ]);
        } else {
            // dd('ok1',$request->all());
            $exist_folder = DB::table('provider_mail_manage')->where(['provider_id' => auth()->guard('provider')->id()])->get();
            foreach ($exist_folder as $key => $i) {
                $arr = [];
                $arr = json_decode($i->mails);

                $index = $arr != null ? in_array($request->mails, $arr) : false;
                if ($index == true) {
                    $row_index = $i;
                    $row_index1 = json_decode($row_index->mails);
                    $index_key = array_search($request->mails, $row_index1);
                    unset($row_index1[$index_key]);
                    $array = array_values($row_index1);
                    $folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->first();
                    $array_merge = $folder->mails != null || json_decode($folder->mails) != [] || json_decode($folder->mails) != null ? array_merge([$request->mails], json_decode($folder->mails)) : [$request->mails];
                    $update_status = ClientMail::where('id', $request->mails)->update(['folder_status' => 1]);
                    $folder_update = DB::table('provider_mail_manage')->where(['id' => $row_index->id])->update(['mails' => json_encode($array)]);
                    $folder_update2 = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode($array_merge)]);

                    return response()->json([
                        'data' => $request->folder_name
                    ]);
                }
            }
        }
    }

    public function a_provider_single_mails_move(Request $request)
    {
        // dd($request->all());
        if ($request->folder_name == 'inbox') {
            $exist_folder = DB::table('provider_mail_manage')->where(['agent_id' => auth()->guard('agent')->id()])->get();
            foreach ($exist_folder as $key => $i) {
                $arr = [];
                $arr = json_decode($i->mails);
                $index = in_array($request->mails, $arr);
                // dd($request->mails,$arr,$index);
                if ($index == true) {
                    $row_index = $i;
                    $row_index1 = json_decode($row_index->mails);
                    $index_key = array_search($request->mails, $row_index1);
                    unset($row_index1[$index_key]);
                    $array = array_values($row_index1);
                    $folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->first();
                    $update_status = ClientMail::where('id', $request->mails)->update(['folder_status' => 0]);
                    $folder_update = DB::table('provider_mail_manage')->where(['id' => $row_index->id])->update(['mails' => json_encode($array)]);
                    // $folder_update2 = DB::table('mail_manage_folder')->where(['id' => $request->folder_name])->update(['mails' => json_encode($array_merge)]);

                    return response()->json([
                        'data' => $request->folder_name
                    ]);
                }
            }
        }
        $data = ClientMail::where('id', $request->mails)->pluck('folder_status');

        if ($data[0] == 0) {
            $exist_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->first();
            if ($exist_folder->mails == null) {
                $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode([$request->mails])]);
            } else {
                $arr1 = json_decode($exist_folder->mails);
                $arr2 = array_merge($arr1, [$request->mails]);
                $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode($arr2)]);
            }
            $update_status = ClientMail::where('id', $request->mails)->update(['folder_status' => 1]);
            return response()->json([
                'data' => $request->folder_name
            ]);
        } else {
            // dd('ok1',$request->all());
            $exist_folder = DB::table('provider_mail_manage')->where(['agent_id' => auth()->guard('agent')->id()])->get();
            foreach ($exist_folder as $key => $i) {
                $arr = [];
                $arr = json_decode($i->mails);

                $index = $arr != null ? in_array($request->mails, $arr) : false;
                if ($index == true) {
                    $row_index = $i;
                    $row_index1 = json_decode($row_index->mails);
                    $index_key = array_search($request->mails, $row_index1);
                    unset($row_index1[$index_key]);
                    $array = array_values($row_index1);
                    $folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->first();
                    $array_merge = $folder->mails != null || json_decode($folder->mails) != [] || json_decode($folder->mails) != null ? array_merge([$request->mails], json_decode($folder->mails)) : [$request->mails];
                    $update_status = ClientMail::where('id', $request->mails)->update(['folder_status' => 1]);
                    $folder_update = DB::table('provider_mail_manage')->where(['id' => $row_index->id])->update(['mails' => json_encode($array)]);
                    $folder_update2 = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode($array_merge)]);

                    return response()->json([
                        'data' => $request->folder_name
                    ]);
                }
            }
        }
    }
    public function client_folder_mailbox(Request $request)
    {
        $folder_id = $request->id;
        $login_id = auth()->guard('member')->id();
        $folder = DB::table('mail_manage_folder')->where('id', $request->id)->first();
        if ($folder != null && $folder->mails != null) {
            $arr_ids = json_decode($folder->mails);
            $all_mails = ProviderMail::where(['client_id' => $login_id, 'deletes' => 0])->whereIn('id', $arr_ids)->with('provider_data')->orderby('mail_open_date', 'DESC')->get();
            $sent_mails = ClientSent::where(['client_id' => $login_id, 'delete_status' => 0])->get();
            $inbox = ProviderMail::where(['client_id' => $login_id, 'status' => 0, 'folder_status' => 0])->get();
            $trash_mails = ProviderMail::where(['client_id' => $login_id, 'deletes' => 1])->count();
            $manage_folder = DB::table('mail_manage_folder')->where(['client_id' => $login_id])->get();
            return view('client.messaging_mailbox_folder', compact('all_mails', 'trash_mails', 'inbox', 'sent_mails', 'folder_id', 'manage_folder'));
        } else {
            $sent_mails = ClientSent::where(['client_id' => $login_id, 'delete_status' => 0])->get();
            $inbox = ProviderMail::where(['client_id' => $login_id, 'status' => 0, 'folder_status' => 0])->get();
            $trash_mails = ProviderMail::where(['client_id' => $login_id, 'deletes' => 1])->count();
            $manage_folder = DB::table('mail_manage_folder')->where(['client_id' => $login_id])->get();

            return view('client.messaging_mailbox_folder', compact('trash_mails', 'inbox', 'sent_mails', 'manage_folder', 'folder_id'));
        }
    }

    public function provider_folder_mailbox(Request $request)
    {
        $folder_id = $request->id;
        $login_id = auth()->guard('provider')->id();
        $folder = DB::table('provider_mail_manage')->where('id', $request->id)->first();
        if ($folder != null && $folder->mails != null) {
            $arr_ids = json_decode($folder->mails);
            $all_mails = ClientMail::where(['provider_id' => $login_id, 'deletes' => 0])->whereIn('id', $arr_ids)->with('client_data')->orderby('mail_open_date', 'DESC')->get();
            // $sent_mails = ProviderMail::where(['provider_id' => $login_id, 'delete_status' => 0])->with('client_data')->orderby('id', 'DESC')->get();
            $sent_mails = ProviderSent::where(['provider_id' => $login_id, 'delete_status' => 0])->orderby('id', 'DESC')->get();
            $count_mails = ClientMail::where(['provider_id' => $login_id, 'status' => 0, 'folder_status' => 0])->get()->count();
            $trash_mails = ClientMail::where(['provider_id' => $login_id, 'deletes' => 1])->count();
            $manage_folder = DB::table('provider_mail_manage')->where(['provider_id' => $login_id])->get();
            return view('provider.messaging_mailbox_folder', compact('all_mails', 'trash_mails', 'folder_id', 'count_mails', 'sent_mails', 'manage_folder'));
        } else {
            // $sent_mails = ProviderMail::where(['provider_id' => $login_id, 'delete_status' => 0])->with('client_data')->orderby('id', 'DESC')->get();
            $sent_mails = ProviderSent::where(['provider_id' => $login_id, 'delete_status' => 0])->orderby('id', 'DESC')->get();
            $count_mails = ClientMail::where(['provider_id' => $login_id, 'status' => 0, 'folder_status' => 0])->get()->count();
            $trash_mails = ClientMail::where(['provider_id' => $login_id, 'deletes' => 1])->count();
            $manage_folder = DB::table('provider_mail_manage')->where(['provider_id' => $login_id])->get();
            return view('provider.messaging_mailbox_folder', compact('trash_mails', 'count_mails', 'folder_id', 'sent_mails', 'manage_folder'));
        }
    }

    public function a_provider_folder_mailbox(Request $request)
    {
        $folder_id = $request->id;
        $login_id = auth()->guard('agent')->id();
        $folder = DB::table('provider_mail_manage')->where('id', $request->id)->first();
        if ($folder != null && $folder->mails != null) {
            $arr_ids = json_decode($folder->mails);
            $all_mails = ClientMail::where(['agent_id' => $login_id, 'deletes' => 0])->whereIn('id', $arr_ids)->with('client_data')->orderby('mail_open_date', 'DESC')->get();
            $sent_mails = AgentSent::where(['agent_id' => $login_id, 'delete_status' => 0])->orderBy('id', 'desc')->get();
            $count_mails = ClientMail::where(['agent_id' => $login_id, 'status' => 0, 'folder_status' => 0])->get()->count();
            $trash_mails = ClientMail::where(['agent_id' => $login_id, 'deletes' => 1])->count();
            $manage_folder = DB::table('provider_mail_manage')->where(['agent_id' => $login_id])->get();
            return view('agent.messaging_mailbox_folder', compact('all_mails', 'trash_mails', 'folder_id', 'count_mails', 'sent_mails', 'manage_folder'));
        } else {
            $sent_mails = AgentSent::where(['agent_id' => $login_id, 'delete_status' => 0])->orderBy('id', 'desc')->get();
            $count_mails = ClientMail::where(['agent_id' => $login_id, 'status' => 0, 'folder_status' => 0])->get()->count();
            $trash_mails = ClientMail::where(['agent_id' => $login_id, 'deletes' => 1])->count();
            $manage_folder = DB::table('provider_mail_manage')->where(['agent_id' => $login_id])->get();
            return view('agent.messaging_mailbox_folder', compact('trash_mails', 'count_mails', 'folder_id', 'sent_mails', 'manage_folder'));
        }
    }
}
