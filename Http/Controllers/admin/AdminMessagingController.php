<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Models\{BlogsModel, Country, AdminSent, Provider, Client, ClientMail, ProviderMail, AdminMail, Agent, AgentSent, ClientSent, ProviderSent};
use App\Traits\Common_trait;
use Illuminate\Support\Facades\Cookie;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;




class AdminMessagingController extends Controller
{
    // use Common_trait;

    public function user_list()
    {
        $country = Country::all();
        $providers = Provider::with('countries', 'states', 'cities')->get();
        $clients = Client::with('countries', 'state', 'cities')->get();
        $agents = Agent::get();
        // dd($clients);  
        return view('admin.messaging.user-list', compact('country', 'providers', 'clients', 'agents'));
    }
    public function index_admin()
    {
        $all_mails = AdminMail::where(['deletes' => 0, 'folder_status' => 0])->orderby('mail_open_date', 'DESC')->get();
        $trash_mails = AdminMail::where(['deletes' => 1])->count();
        $client_Data = ProviderMail::where('provider_id', null)->get()->toArray();
        $provider_Data = ClientMail::where('client_id', null)->get()->toArray();
        $array_Merge = collect(array_merge($client_Data, $provider_Data));
        $manage_folder = DB::table('admin_mail_manage')->get();
        $inbox = AdminMail::where(['deletes' => 0, 'folder_status' => 0, 'status' => 0])->get();
        $admin_sent = AdminSent::orderBy('id', 'desc')->get();

        return view('admin.messaging.admin-mailbox', ["admin_sent" => $admin_sent, "all_mails" => $all_mails, "inbox" => $inbox, "trash_mails" => $trash_mails, "sent_mails" => $array_Merge, "manage_folder" => $manage_folder]);
    }

    public function admin_pm()
    {
        return view('admin.messaging.admin-pm');
    }

    public function admin_provider_search(Request $request)
    {
        $country = Country::all();
        $clients = Client::with('countries', 'state', 'cities')->get();
        $agents = Agent::get();
        if (
            ($request->country == "all_country" && $request->state == null && $request->city == null) || ($request->country == "all_country" && $request->state == "all_state" && $request->city == null) ||
            ($request->country == "all_country" && $request->state == "all_state" && $request->city == "all_city")
        ) {
            $providers = Provider::with('countries', 'states', 'cities')->get();
            return view('admin.messaging.user-list', compact('country', 'providers', 'clients', 'agents'));
        } elseif (
            ($request->country != null && $request->state == null && $request->city == null) ||
            ($request->country != null && $request->state == "all_state" && $request->city == null) ||
            ($request->country != null && $request->state == "all_state" && $request->city == "all_city")
        ) {
            $providers = Provider::where('country', $request->country)->with('countries', 'states', 'cities')->get();
            return view('admin.messaging.user-list', compact('country', 'providers', 'clients', 'agents'));
        } elseif (
            ($request->country != null && $request->state != null && $request->city == "all_city") ||
            ($request->country != null && $request->state != null && $request->city == null)
        ) {
            $providers = Provider::where(['country' => $request->country, 'state' => $request->state])->with('countries', 'states', 'cities')->get();
            return view('admin.messaging.user-list', compact('country', 'providers', 'clients', 'agents'));
        } elseif (($request->country != null && $request->state != null && $request->city != null)) {
            $providers = Provider::where(['country' => $request->country, 'state' => $request->state, 'city' => $request->city])->with('countries', 'states', 'cities')->get();
            return view('admin.messaging.user-list', compact('country', 'providers', 'clients', 'agents'));
        }
    }
    public function admin_client_search(Request $request)
    {
        // dd($request->all());
        $country = Country::all();
        $providers = Provider::with('countries', 'states', 'cities')->get();
        $agents = Agent::get();
        if (
            ($request->country == "all_country" && $request->state == null && $request->city == null) || ($request->country == "all_country" && $request->state == "all_state" && $request->city == null) ||
            ($request->country == "all_country" && $request->state == "all_state" && $request->city == "all_city")
        ) {
            $clients = Client::with('countries', 'state', 'cities')->get();
            return view('admin.messaging.user-list', compact('country', 'providers', 'clients', 'agents'));
        } elseif (
            ($request->country != null && $request->state == null && $request->city == null) ||
            ($request->country != null && $request->state == "all_state" && $request->city == null)
        ) {
            $clients = Client::where('location', $request->country)->with('countries', 'state', 'cities')->get();
            return view('admin.messaging.user-list', compact('country', 'providers', 'clients', 'agents'));
        } elseif (
            ($request->country != null && $request->state != null && $request->city == "all_city") ||
            ($request->country != null && $request->state != null && $request->city == null)
        ) {
            $clients = Client::where(['location' => $request->country, 'states' => $request->state])->with('countries', 'state', 'cities')->get();
            return view('admin.messaging.user-list', compact('country', 'providers', 'clients', 'agents'));
        } elseif (($request->country != null && $request->state != null && $request->city != null)) {
            $clients = Client::where(['location' => $request->country, 'states' => $request->state, 'city' => $request->city])->with('countries', 'state', 'cities')->get();
            return view('admin.messaging.user-list', compact('country', 'providers', 'clients', 'agents'));
        }
    }

    public function admin_agent_search(Request $request)
    {
        // dd($request->all());
        $country = Country::all();
        $clients = Client::with('countries', 'state', 'cities')->get();
        $providers = Provider::get();
        if (
            ($request->country == "all_country" && $request->state == null && $request->city == null) || ($request->country == "all_country" && $request->state == "all_state" && $request->city == null) ||
            ($request->country == "all_country" && $request->state == "all_state" && $request->city == "all_city")
        ) {
            $agents = Agent::get();
            return view('admin.messaging.user-list', compact('country', 'providers', 'clients', 'agents'));
        } elseif (
            ($request->country != null && $request->state == null && $request->city == null) ||
            ($request->country != null && $request->state == "all_state" && $request->city == null) ||
            ($request->country != null && $request->state == "all_state" && $request->city == "all_city")
        ) {
            $agents = Agent::where('country', $request->country)->get();
            return view('admin.messaging.user-list', compact('country', 'providers', 'clients', 'agents'));
        } elseif (
            ($request->country != null && $request->state != null && $request->city == "all_city") ||
            ($request->country != null && $request->state != null && $request->city == null)
        ) {
            $agents = Agent::where(['country' => $request->country, 'state' => $request->state])->get();
            return view('admin.messaging.user-list', compact('country', 'providers', 'clients', 'agents'));
        } elseif (($request->country != null && $request->state != null && $request->city != null)) {
            $agents = Agent::where(['country' => $request->country, 'state' => $request->state, 'city' => $request->city])->get();
            return view('admin.messaging.user-list', compact('country', 'providers', 'clients', 'agents'));
        }
    }

    public function provider_admin_mail(Request $request)
    {
        // dd($request->all());
        $p_ids = json_encode($request->ids, true);
        $provider_mail = Provider::with('countries', 'states', 'cities')->whereIn('id', $request->ids)->pluck('handle_name');
        if ($provider_mail) {
            $prod = json_encode($provider_mail, true);
            setcookie('products', $provider_mail);
            setcookie('p_ids', $p_ids);
            setcookie('type', "provider");
            return response()->json(['status' => 200, 'data' => $provider_mail]);
        }
    }
    public function client_admin_mail(Request $request)
    {
        $p_ids = json_encode($request->ids, true);
        $client_mail = Client::with('countries', 'states', 'cities')->whereIn('id', $request->ids)->pluck('handle_name');
        if ($client_mail) {
            $prod = json_encode($client_mail, true);
            setcookie('products', $client_mail);
            setcookie('p_ids', $p_ids);
            setcookie('type', "client");
            return response()->json(['status' => 200, 'data' => $client_mail]);
        }
    }

    public function agent_admin_mail(Request $request)
    {
        $p_ids = json_encode($request->ids, true);
        $agent_mail = Agent::whereIn('id', $request->ids)->pluck('handle_name');
        if ($agent_mail) {
            $prod = json_encode($agent_mail, true);
            setcookie('products', $agent_mail);
            setcookie('p_ids', $p_ids);
            setcookie('type', "agent");
            return response()->json(['status' => 200, 'data' => $agent_mail]);
        }
    }

    public function send_admin_pm(Request $request)
    {
        // dd($request->all(), json_decode(json_decode(json_encode($request->to_ids))[0]));
        $ids = json_decode(json_decode(json_encode($request->to_ids))[0]);
        if ($request->type == "provider") {
            // dd($request->all(),'s1');
            foreach ($ids as $key => $i) {
                $setting = DB::table('provider_messaging_system')->where('provider_id', $i)->first();
                $var2 = Provider::find($i);
                if ($setting != null && $setting->allow_email_notify == "yes") {
                    $data_arr = ['req_type' => 'Admin Private Message', 'c_name' => $var2->handle_name, 'p_name' => "Admin", 'p_data' => $var2];
                    Mail::send(['text' => 'provider_notification_mail'], $data_arr, function ($message) use ($var2) {
                        $message->to($var2->email)->subject('Private Message Notification');
                        $message->from("admin@gmail.com", "Aphrodite Collection");
                    });
                }
                $random = rand(100000, 999999);
                $data = [
                    'client_id' => null,
                    'agent_id' => $var2->agent_id ?? null,
                    'provider_id' => $i,
                    'req_type' => "Admin Private Message",
                    'subject' => $request->subject,
                    'message' => $request->message,
                ];

                $maildata = ClientMail::create([
                    'unique_mail_id' => $random,
                    'client_id' => null,
                    'agent_id' => $var2->agent_id ?? null,
                    'provider_id' => $i,
                    'subject' => $request->subject,
                    'mail_type' => 'Admin Private Message',
                    'client_msg' => $data,
                    'reply_id' => $random
                ]);
                $client_sent = AdminSent::create([
                    'unique_mail_id' => $maildata->unique_mail_id,
                    'client_mail_id' => $maildata->id,
                    'provider_id' => $i,
                    'agent_id' => $var2->agent_id ?? null,
                    'sender' => 'admin',
                    'receiver' => $request->a_id ? 'agent' : 'provider',
                    'message' => json_encode($data),
                    'mail_type' => 'Admin Private Message',
                ]);
            }
            unset($_COOKIE['p_ids']);
            return redirect()->route('user.list');
        } elseif ($request->type == "agent") {
            // dd($request->all(),'s2');

            // dd('work is processing');
            foreach ($ids as $key => $i) {
                $setting = DB::table('provider_messaging_system')->where('agent_id', $i)->first();
                $var2 = Agent::find($i);
                // dd($var2);
                if ($setting != null && $setting->allow_email_notify == "yes") {
                    $data_arr = ['req_type' => 'Admin Private Message', 'c_name' => $var2->handle_name, 'p_name' => "Admin", 'p_data' => $var2];
                    Mail::send(['text' => 'agent_notification_mail'], $data_arr, function ($message) use ($var2) {
                        $message->to($var2->agency_email)->subject('Private Message Notification');
                        $message->from("admin@gmail.com", "Aphrodite Collection");
                    });
                }
                $random = rand(100000, 999999);
                $data = [
                    'client_id' => null,
                    'agent_id' => $i,
                    'req_type' => "Admin Private Message",
                    'subject' => $request->subject,
                    'message' => $request->message,
                ];
                $maildata = ClientMail::create([
                    'unique_mail_id' => $random,
                    'client_id' => null,
                    'agent_id' => $i,
                    'subject' => $request->subject,
                    'mail_type' => 'Admin Private Message',
                    'client_msg' => $data,
                    'reply_id' => $random
                ]);
                $client_sent = AdminSent::create([
                    'unique_mail_id' => $maildata->unique_mail_id,
                    'client_mail_id' => $maildata->id,
                    'agent_id' => $i,
                    'sender' => 'admin',
                    'receiver' => 'agent',
                    'message' => json_encode($data),
                    'mail_type' => 'Admin Private Message',
                ]);
            }
            unset($_COOKIE['p_ids']);
            return redirect()->route('user.list');
        } else {
            // dd($request->all(),'s3');

            foreach ($ids as $key => $i) {
                // dd($i);
                $setting = DB::table('client_messaging_system')->where('client_id', $i)->first();
                $client = Client::find($i);

                if ($setting != null && $setting->pm_email_notification == 'yes') {
                    $data_arr = ['req_type' => "Admin Private Message", 'c_name' => $client, 'p_name' => "Admin"];
                    Mail::send(['text' => 'notification_mail'], $data_arr, function ($message) use ($client) {
                        $message->to($client->email)->subject('Private Message Notification');
                        $message->from("admin@gmail.com", "admin");
                    });
                }
                $random = rand(100000, 999999);
                $data = [
                    'client_id' => $i,
                    'provider_id' => null,
                    'req_type' => "Admin Private Message",
                    'subject' => $request->subject,
                    'message' => $request->message,
                ];
                $maildata = ProviderMail::create([
                    'unique_mail_id' => $random,
                    'client_id' => $i,
                    'provider_id' => null,
                    'subject' => $request->subject,
                    'mail_type' => 'Admin Private Message',
                    'message' => $data,
                    'reply_id' => $random
                ]);
                // dd($maildata);
                $client_sent = AdminSent::create([
                    'unique_mail_id' => $maildata->unique_mail_id,
                    'provider_mail_id' => $maildata->id,
                    'client_id' => $i,
                    'sender' => 'admin',
                    'receiver' => 'client',
                    'message' => json_encode($data),
                    'mail_type' => 'Admin Private Message',
                ]);
            }
            unset($_COOKIE['p_ids']);
            return redirect()->route('user.list');
        }
    }
    public function admin_request_mail($id = null)
    {
        // dd('ok');
        $check_mail = AdminMail::where('id', $id)->with('client_data', 'provider_data', 'provider_data.images', 'provider_data.gif')->first();
        $agent_sent = AgentSent::where('unique_mail_id', $check_mail->unique_mail_id)->first();
        $client_sent = ClientSent::where('unique_mail_id', $check_mail->unique_mail_id)->first();
        $provider_sent = ProviderSent::where('unique_mail_id', $check_mail->unique_mail_id)->first();

        if ($agent_sent != null) {
            $agent_sent->update(['status' => 1, 'open_date' => Carbon::now()]);
        }
        if ($provider_sent != null) {
            $provider_sent->update(['status' => 1, 'open_date' => Carbon::now()]);
        }
        if ($client_sent != null) {
            $client_sent->update(['status' => 1, 'open_date' => Carbon::now()]);
        } else {
            $check_mail->update(['status' => 1, 'open_date' => Carbon::now()]);
            // $agent_sent->update(['status' => 1, 'open_date' => Carbon::now()]);
        }
        $replymail = DB::table('mails_reply')->where(['reply_id' => $check_mail->reply_id])->orderby('id', 'DESC')->get();

        return view('admin.messaging.admin_private_message', compact('check_mail', 'replymail'));
    }
    public function admin_mail_reply($type, $c_id, $p_id, $reply_id, Request $request)
    {
        $random = rand(100000, 999999);
        $var2 = DB::table('client_profile')->where(['client_id' => $c_id])->first();
        $check = ClientMail::where(['unique_mail_id' => $reply_id])->first();
        $check2 = ProviderMail::where(['unique_mail_id' => $reply_id])->first();
        $admincheck = AdminMail::where(['unique_mail_id' => $reply_id])->first();
        $client = Client::find($request->c_id);

        $setting = DB::table('client_messaging_system')->where('client_id', $request->c_id)->first();

        if ($setting->pm_email_notification == 'yes' && $setting != null) {
            $data_arr = ['req_type' => $type, 'c_name' => $client, 'p_name' => "Admin"];
            Mail::send(['text' => 'notification_mail'], $data_arr, function ($message) use ($client) {
                $message->to($client->email)->subject('Private Message Notification');
                $message->from("admin@gmail.com", "admin");
            });
        }
        if ($check2 == null) {
            $data = [
                'client_id' => $admincheck->client_id,
                'provider_id' => null,
                'req_type' => $admincheck->mail_type,
                'subject' => $admincheck->subject,
                'message' => $admincheck->msg,
            ];
            $client_mail = ProviderMail::create(['unique_mail_id' => $admincheck->unique_mail_id, 'client_id' => $c_id, 'mail_type' => $type, 'message' => $data, 'reply_id' => $admincheck->unique_mail_id]);
            $reply = DB::table('mails_reply')->insert(['to' => $var2->handle, 'from' => "admin", 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $admincheck->unique_mail_id]);
            return redirect()->back();
        }
        $admin_sent = AdminSent::where('unique_mail_id', $reply_id)->update(['status' => 0, 'open_date' => null]);
        $reply_mail = ProviderMail::where(['reply_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
        $reply = DB::table('mails_reply')->insert(['to' => $var2->handle, 'from' => "admin", 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
        return redirect()->back();
    }
    public function admin_mail_provider_reply($type, $c_id, $p_id, $reply_id, Request $request)
    {
        // dd($type, $request->all(), $p_id);
        $var2 = Provider::find($p_id);
        $check = ClientMail::where(['unique_mail_id' => $reply_id])->first();
        $check2 = AdminMail::where(['unique_mail_id' => $reply_id])->first();
        // dd($check, $check2);
        $useProvider = ($p_id !== null && $p_id !== 'null');

        $value  = $useProvider ? $p_id : (($request->a_id !== null && $request->a_id !== 'null') ? $request->a_id : null);
        $column = $useProvider ? 'provider_id' : 'agent_id';

        $data = ['client_id' => null, 'provider_id' => $check2->provider_id, 'req_type' => $type, 'subject' => $check2->subject, 'message' => $request->message];

        $setting = DB::table('provider_messaging_system')->where($column, $value)->first();
        // dd($setting, $value, $column);
        $var3 = Agent::find($request->a_id);
        $toName = ($p_id === null || $p_id === 'null') ? $var3->handle_name : $var2->handle_name;

        if ($request->a_id != null) {
            // dd($p_id);
            // dd($var3);
            if ($check == null) {
                $maildata = ClientMail::create([
                    'unique_mail_id' => $reply_id,
                    'client_id' => null,
                    'agent_id' => $request->a_id,
                    'provider_id' => $p_id == 'null' || $p_id == null ? null : $p_id,
                    'subject' => $check2->subject,
                    'mail_type' => 'Admin Private Message',
                    'client_msg' => $data,
                    'reply_id' => $reply_id
                ]);

                $reply = DB::table('mails_reply')->insert([
                    'to' => $toName,
                    'from' => 'admin',
                    'mail_type' => $type,
                    'message' => $request->message,
                    'reply_id' => $reply_id,
                ]);
                return redirect()->back();
            } else {
                $admin_sent = AdminSent::where('unique_mail_id', $reply_id)->update(['status' => 0, 'open_date' => null]);
                $reply_mail = ClientMail::where(['reply_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
                $reply = DB::table('mails_reply')->insert(['to' => $toName, 'from' => "admin", 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
                return redirect()->back();
            }
        }
        if ($setting->allow_email_notify == 'yes' && $setting != null) {
            $data_arr = ['req_type' => $type, 'c_name' => $var2->handle_name, 'p_name' => "Admin", 'p_data' => $var2];
            Mail::send(['text' => 'provider_notification_mail'], $data_arr, function ($message) use ($var2) {
                $message->to($var2->email)->subject('Private Message Notification');
                $message->from("admin@gmail.com", 'Admin');
            });
        }
        if ($check == null) {
            $maildata = ClientMail::create([
                'unique_mail_id' => $reply_id,
                'client_id' => null,
                'provider_id' => $p_id,
                'subject' => $check2->subject,
                'mail_type' => 'Admin Private Message',
                'client_msg' => $data,
                'reply_id' => $reply_id
            ]);
            $reply = DB::table('mails_reply')->insert(['to' => $var2->handle_name, 'from' => "admin", 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
            return redirect()->back();
        }
        $admin_sent = AdminSent::where('unique_mail_id', $reply_id)->update(['status' => 0, 'open_date' => null]);
        $reply_mail = ClientMail::where(['reply_id' => $reply_id])->update(['status' => 0, 'mail_open_date' => Carbon::now(), 'open_date' => null]);
        $reply = DB::table('mails_reply')->insert(['to' => $var2->handle_name, 'from' => "admin", 'mail_type' => $type, 'message' => $request->message, 'reply_id' => $reply_id]);
        return redirect()->back();
    }
    public function admin_mail_restore(Request $request)
    {
        if ($request->action == 'restore') {
            AdminMail::whereIn('id', $request->ids)->update(['deletes' => 0, 'trash_date' => null]);
            $trash_mails = AdminMail::where(['deletes' => 1])->count();
            $all_mails = AdminMail::where(['deletes' => 0])->count();
            return response()->json(['status' => 'delete', 'all_mails' => $all_mails, 'trash_mails' => $trash_mails]);
        } elseif ($request->action == 'p_delete') {
            AdminMail::whereIn('id', $request->ids)->update(['deletes' => 2, 'status' => 1]);
            $trash_mails = AdminMail::where(['deletes' => 1])->count();
            return response()->json(['status' => 'p_delete', 'trash_mails' => $trash_mails]);
        }
    }
    public function admin_trash_emails()
    {
        // $sent_mails = ProviderMail::where(['delete_status' => 0])->with('client_data')->orderby('id', 'DESC')->get();
        $trash_mails = AdminMail::where(['deletes' => 1])->with('client_data')->orderby('id', 'DESC')->get();
        $all_mails = AdminMail::where(['deletes' => 0, 'folder_status' => 0])->count();
        // $count_mails = ClientMail::where(['provider_id' => $login_id, 'status' => 0])->get()->count();
        // $manage_folder = DB::table('provider_mail_manage')->where(['provider_id' => $login_id])->get();
        $client_Data = ProviderMail::where('provider_id', null)->get()->toArray();
        $provider_Data = ClientMail::where('client_id', null)->get()->toArray();
        $array_Merge = collect(array_merge($client_Data, $provider_Data));
        $manage_folder = DB::table('admin_mail_manage')->get();
        $admin_sent = AdminSent::orderBy('id', 'desc')->get();


        return view('admin.messaging.admin_messaging_trash', compact('admin_sent', 'all_mails', 'trash_mails', 'array_Merge', 'manage_folder'));
    }
    public function admin_sent_emails()
    {
        $trash_mails = AdminMail::where(['deletes' => 1])->with('client_data')->orderby('id', 'DESC')->get();
        $all_mails = AdminMail::where(['deletes' => 0, 'folder_status' => 0])->count();
        $client_Data = ProviderMail::where('provider_id', null)->where('delete_status', 0)->get()->toArray();
        $provider_Data = ClientMail::where(['client_id' => null])->where('delete_status', 0)->get()->toArray();
        $agent_Data = ClientMail::where(['agent_id' => null, 'provider_id' => null])->where('delete_status', 0)->get()->toArray();
        $array_Merge = collect(array_merge($client_Data, $provider_Data, $agent_Data));
        $collection = $array_Merge->sortByDesc('created_at');
        $manage_folder = DB::table('admin_mail_manage')->get();
        $admin_sent = AdminSent::orderBy('id', 'desc')->get();
        // dd('ok',$client_Data,$provider_Data,$array_Merge,$collection);
        return view('admin.messaging.admin_messaging_sent', compact('all_mails', 'trash_mails', 'collection', 'manage_folder', 'admin_sent'));
    }
    public function admin_mail(Request $request)
    {
        // dd($request->all());
        if ($request->action == 'delete') {
            AdminMail::whereIn('id', $request->ids)->update(['deletes' => 1, 'trash_date' => Carbon::now()]);
            $login_id = auth()->guard('provider')->id();
            $trash_mails = AdminMail::where(['deletes' => 1])->count();
            $all_mails = AdminMail::where(['deletes' => 0])->count();
            return response()->json(['status' => 'delete', 'all_mails' => $all_mails, 'trash_mails' => $trash_mails]);
        }
        if ($request->action == 'read') {
            AdminMail::whereIn('id', $request->ids)->update(['status' => '1', 'open_date' => Carbon::now()]);
            return response()->json(['status' => 'read']);
        } else {
            AdminMail::whereIn('id', $request->ids)->update(['status' => '0', 'open_date' => null]);
            return response()->json(['status' => 'unread']);
        }
    }
    public function open_admin_appointment_request_mail($id = null, $check = null)
    {
        // dd($id, $check);
        if ($check == "c_id") {
            $check_mail = AdminSent::where('id', $id)->with('client_data', 'provider_data', 'provider_data.images', 'provider_data.gif')->first();
            $replymail = DB::table('mails_reply')->where(['reply_id' => $check_mail->reply_id])->orderby('id', 'DESC')->get();
            // dd($check_mail, $replymail);
            return view('admin.messaging.sent_admin_private_message', compact('check_mail', 'replymail'));
        } elseif ($check == "a_id") {
            $check_mail = AdminSent::where('id', $id)->with('client_data', 'provider_data', 'provider_data.images', 'provider_data.gif')->first();
            // dd($check_mail); 
            $p_data = Agent::with('stet', 'citi', 'a_images')->find($check_mail->agent_id);
            $var = DB::table('provider_messaging_system')->where('agent_id', $check_mail->agent_id)->first();
            $replymail = DB::table('mails_reply')->where(['reply_id' => $check_mail->unique_mail_id])->orderby('id', 'DESC')->get();
            $manage_folder = DB::table('provider_mail_manage')->where(['agent_id' => $check_mail->agent_id])->get();
            if ($check_mail->client_id != null) {
                $notes = DB::table('provider_notes')->where(['client_id' => $check_mail->client_id, 'agent_id' => $check_mail->agent_id])->latest()->first();
                $client_profile = DB::table('client_profile')->where(['client_id' => $check_mail->client_id])->first();
                $okay = DB::table('request_ok_client')->where(['client_id' => $check_mail->client_data->id])->count();
            } else {
                $notes = null;
                $client_profile = null;
                $okay = null;
            }

            $type = $check_mail->mail_type;
            return view('admin.messaging.sent_admin_private_message', compact('check_mail', 'p_data', 'notes', 'replymail', 'manage_folder', 'client_profile', 'okay'));
        } else {
            $check_mail = AdminSent::where('id', $id)->with('client_data', 'provider_data', 'client_data.cities', 'client_data.client_image')->first();
            $p_data = Provider::with('states', 'cities', 'images')->find($check_mail->provider_id);
            $var = DB::table('provider_messaging_system')->where('provider_id', $check_mail->provider_id)->first();
            $replymail = DB::table('mails_reply')->where(['reply_id' => $check_mail->unique_mail_id])->orderby('id', 'DESC')->get();
            $manage_folder = DB::table('provider_mail_manage')->where(['provider_id' => $check_mail->provider_id])->get();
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

            return view('admin.messaging.sent_admin_private_message', compact('check_mail', 'p_data', 'notes', 'replymail', 'manage_folder', 'client_profile', 'okay'));
        }
    }
    public function admin_sent_mail(Request $request)
    {
        if ($request->action == 'delete') {
            ProviderMail::whereIn('id', $request->ids)->update(['delete_status' => 1]);
            return response()->json(['status' => 'delete']);
        }
    }
    public function admin_provider_sent_mail(Request $request)
    {
        if ($request->action == 'delete') {
            ClientMail::whereIn('id', $request->ids)->update(['delete_status' => 1]);
            return response()->json(['status' => 'delete']);
        }
    }
    public function admin_manage()
    {
        $mail_folder = DB::table('admin_mail_manage')->get();
        return view('admin.messaging.admin_manage', compact('mail_folder'));
    }
    public function admin_create_manage_folder(Request $request)
    {
        // dd($request->all());
        $folder_check = DB::table('admin_mail_manage')->get();
        foreach ($folder_check as $key => $value) {
            if ($value->folder_name === $request->folder_name) {
                return response()->json([
                    'details' => '0'
                ]);
            }
        }
        $mail_manage_folder = DB::table('admin_mail_manage')->insert(['folder_name' => $request->folder_name]);
        return response()->json([
            'details' => $request->folder_name
        ]);
    }
    public function admin_edit_manage_folder(Request $request)
    {
        // dd($request->all());
        $mail_manage_folder = DB::table('admin_mail_manage')->where('id', $request->id)->update(['folder_name' => $request->folder_name]);
        return redirect()->back();
    }

    public function admin_manage_remove(Request $request)
    {
        $mail_manage_folder = DB::table('admin_mail_manage')->where('id', $request->id)->delete();
        return redirect()->back();
    }

    public function admin_manage_remove_all()
    {
        $mail_manage_folder = DB::table('provider_mail_manage')->where('provider_id', auth()->guard('provider')->id())->delete();
        return redirect()->back();
    }
    public function admin_folder_mailbox(Request $request)
    {
        // dd($request->all());
        $folder_id = $request->id;
        $folder = DB::table('admin_mail_manage')->where('id', $request->id)->first();

        // $all_mails = AdminMail::where(['deletes' => 0, 'folder_status' => 0])->orderby('mail_open_date', 'DESC')->get();
        // $trash_mails = AdminMail::where(['deletes' => 1])->count();
        // $client_Data = ProviderMail::where('provider_id', null)->get()->toArray();
        // $provider_Data = ClientMail::where('client_id', null)->get()->toArray();
        // $array_Merge = collect(array_merge($client_Data, $provider_Data));


        $manage_folder = DB::table('admin_mail_manage')->get();
        if ($folder != null && $folder->mails != null) {
            $arr_ids = json_decode($folder->mails);
            $all_mails = AdminMail::where(['deletes' => 0, 'folder_status' => 1])->whereIn('id', $arr_ids)->with('provider_data')->orderby('mail_open_date', 'DESC')->get();
            $all_inbox = AdminMail::where(['deletes' => 0, 'folder_status' => 0])->get();
            $trash_mails = AdminMail::where(['deletes' => 1])->count();
            $client_Data = ProviderMail::where('provider_id', null)->get()->toArray();
            $provider_Data = ClientMail::where('client_id', null)->get()->toArray();
            $sent_mails = collect(array_merge($client_Data, $provider_Data));
            $manage_folder = DB::table('admin_mail_manage')->get();
            $inbox = AdminMail::where(['deletes' => 0, 'folder_status' => 0, 'status' => 0])->get();
            $admin_sent = AdminSent::orderBy('id', 'desc')->get();


            return view('admin.messaging.messaging_mailbox_folder', compact('admin_sent', 'all_mails', 'inbox', 'all_inbox', 'trash_mails', 'sent_mails', 'folder_id', 'manage_folder'));
        } else {
            // $sent_mails = ClientMail::where(['client_id' => $login_id, 'delete_status' => 0])->with('provider_data')->orderby('id', 'DESC')->get();
            $all_mails = [];
            $all_inbox = AdminMail::where(['deletes' => 0, 'folder_status' => 0])->get();
            $trash_mails = AdminMail::where(['deletes' => 1])->count();
            $client_Data = ProviderMail::where('provider_id', null)->get()->toArray();
            $provider_Data = ClientMail::where('client_id', null)->get()->toArray();
            $sent_mails = collect(array_merge($client_Data, $provider_Data));
            $manage_folder = DB::table('admin_mail_manage')->get();
            $inbox = AdminMail::where(['deletes' => 0, 'folder_status' => 0, 'status' => 0])->get();
            $admin_sent = AdminSent::orderBy('id', 'desc')->get();

            return view('admin.messaging.messaging_mailbox_folder', compact('admin_sent', 'all_mails', 'inbox', 'trash_mails', 'all_inbox', 'sent_mails', 'manage_folder', 'folder_id'));
        }
    }
}
