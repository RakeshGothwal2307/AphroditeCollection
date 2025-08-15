<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\{Client, Country, Agent, State, City, Review, Nonac, AgentInvite};
use App\Mail\Clients;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use LDAP\Result;

class ExtraController extends Controller
{
    public function invite_client() 
    {
        $data= AgentInvite::with('agent_data')->where(['agent_id' => auth()->guard('agent')->id(),'type'=>'client'])->orderby('id','DESC')->get(); 
        return view('agent.invite-client',compact('data'));
    }

    public function invite_link1(Request $request)
    {
        // dd($request->all());
        $provider_data = Agent::find(auth()->guard('agent')->id());
        $arr = [$request->mail1, $request->mail2, $request->mail3, $request->mail4, $request->mail5];
        foreach ($arr as $i) {
            if ($i[0] != null) {
                $data_count = count($i);
                $message = $request->message;
                $vouch=$data_count == 2 ? 'yes' : 'no';
                $invite_submit = AgentInvite::create(['agent_id' => auth()->guard('agent')->id(), 'agent_invites' => $i[0],
                 'message' => $request->message, 'type' => $request->type,'vouch'=>$vouch]); 

                $data = array('msg' => $message, 'vouch' => $data_count == 2 ? $i[1] : 'null', 'agent_id' => auth()->guard('agent')->id(),'invite_id'=>$invite_submit->id);
                Mail::send(['text' => 'agent-client-invite-mail'], $data, function ($message) use ($i, $provider_data) {
                    $message->to($i[0])->subject('Provider Invitation');
                    $message->from($provider_data->agency_email, $provider_data->agency_name);
                });
            }
        }
        

        
        return redirect()->route('agent.dashboard')->with('message', 'Client Invitation Send Successfully');
    }

    public function allow_terms() 
    {
        return view('agent.allow-terms');
    }

    public function ac_terms() 
    {
        return view('agent.ac-terms');
    }

    public function ac_banner() 
    {
        return view('agent.ac-banner');
    }

    public function resourse() 
    {
        return view('agent.resourse');
    }

    public function stats() 
    {
        return view('agent.stats');
    }

    public function serveys() 
    {
        return view('agent.serveys');
    }
    
    public function invite_agent() 
    {
        $data= DB::table('agent_invitation')->where(['agent_id' => auth()->guard('agent')->id(),'type'=>'provider'])->orderby('id','DESC')->get(); 
        return view('agent.invite-agent',compact('data'));
    }

    public function invite_agent1(Request $request)
    {
        // dd($request->all());
        $providerData = Agent::find(auth()->guard('agent')->id());
        $arr = [$request->mail1, $request->mail2, $request->mail3, $request->mail4, $request->mail5];
        foreach ($arr as $i) {
            if ($i[0] != null) {
                $data_count = count($i);
                $message = $request->message;
                $vouch=$data_count == 2 ? 'yes' : 'no';
                $invite_submit = AgentInvite::create(['agent_id' => auth()->guard('agent')->id(), 'agent_invites' => $i[0], 
                'message' => $request->message, 'type' => $request->type,'vouch'=>$vouch]);

                $data = array('msg' => $message, 'vouch' => $data_count == 2 ? $i[1] : 'null', 'agent_id' => auth()->guard('agent')->id(),'invite_id'=>$invite_submit->id);
                Mail::send(['text' => 'agent-invite-provider'], $data, function ($message) use ($i, $providerData) {
                    $message->to($i[0])->subject('Provider Invitation');
                    $message->from($providerData->agency_email, $providerData->agency_name);
                });
            }
        }
        return redirect()->route('agent.dashboard')->with('message', 'Agent Invitation Send Successfully');
    }

}
