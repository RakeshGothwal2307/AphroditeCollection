<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\{AdminMail, Agent, BlogsModel, AgentSent};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Session;
use App\Helpers\ClientHelper;

class MessagingController extends Controller
{

    public function acNotice()
    {
        $blogs = BlogsModel::where('blog_type', 'provider')->orWhere('blog_type', 'both')->orderBy('id', 'DESC')->get();
        return view('agent.acnotice', compact('blogs'));
    }

    public function contact()
    {
        $data = Agent::find(auth()->guard('agent')->id());
        return view('agent.contact');
    }

    public function agent_contact(Request $request)
    {
        $getData = DB::table('admin_mail_manage')->where('folder_name', $request->query_type)->first();
        $random = rand(100000, 999999);

        // Insert agent support message
        DB::table('agent_support')->insert([
            'agent_id' => auth()->guard('agent')->id(),
            'query_type' => $request->query_type,
            'message' => $request->message
        ]);

        // Get agent info
        $agent = Agent::find(auth()->guard('agent')->id());

        // Create admin mail
        $maildata = AdminMail::create([
            'unique_mail_id' => $random,
            'agent_id' => $agent->id,
            'admin' => "admin",
            'subject' => $request->query_type,
            'mail_type' => 'Admin Private Message',
            'msg' => $request->message,
            'reply_id' => $random,
            'folder_status' => 1
        ]);

        // Prepare data for mail body
        $data_arr = [
            'req_type' => $request->query_type,
            'c_name' => 'Admin',
            'p_name' => $agent->handle_name ?? 'Agent'
        ];

        // Send mail to admin
        Mail::send(['text' => 'a_notification_mail'], $data_arr, function ($message) use ($agent) {
            $message->to(ClientHelper::adminData())->subject('Private Message Notification');
            $message->from($agent->agency_email, "Aphrodite Collection");
        });

        // Update mail list in admin_mail_manage
        if ($getData && $getData->mails != null) {
            $arr = json_decode($getData->mails);
            array_push($arr, $maildata->id);
        } else {
            $arr = [$maildata->id];
        }

        // Prepare AgentSent log
        $data = [
            'admin_id' => 'admin',
            'agent_id' => $agent->id,
            'req_type' => 'Admin Private Message',
            'subject' => $request->query_type,
            'message' => $request->message,
        ];

        AgentSent::create([
            'unique_mail_id' => $maildata->unique_mail_id,
            'admin_mail_id' => $maildata->id,
            'agent_id' => $agent->id,
            'admin_id' => 'admin',
            'sender' => 'agent',
            'receiver' => 'admin',
            'message' => json_encode($data),
            'mail_type' => 'Admin Private Message',
        ]);

        DB::table('admin_mail_manage')->where('folder_name', $request->query_type)->update(['mails' => json_encode($arr)]);

        return redirect()->route('agent.dashboard')->with('messege', 'Message sent successfully');
    }
}
