<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Session;
use Illuminate\Support\Facades\Hash;
use App\Models\{Country, State, City, Agent};
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;




class RegistrationController extends Controller
{
    public function booking_agent_signup()
    {
        return view('agent.auth.booking-agent-signup');
    }

    public function agency_registration(Request $request)
    {
        if ($request->has('a_referel_id')) {
            Session::put('a_ref_id', $request->a_referel_id);
            Session::put('invite_id', $request->invite_id);
        }
        $country = Country::all();
        return view('agent.auth.agency-registration', compact('country'));
    }

    public function agency_registration2(Request $request)
    {
        $referal1 = $request->ref1;
        $referal1[] = $referal1[0] = $request->search_provider_1;
        $referal2 = $request->ref2;
        $referal2[] = $referal2[0] = $request->search_provider_2;
        $referal3 = $request->ref3;
        $referal3[] = $referal3[0] = $request->search_provider_3;
        $webSite = json_encode([$request->agency_website, null, "0"]);

        $data = [
            'agency_name' => $request->agency_name,
            'agency_contact' => $request->agency_contact,
            'agency_number' => $request->agency_number,
            'agency_email' => $request->agency_email,
            'agency_website' => $webSite,
            'country' => $request->country,
            'state' => $request->state,
            'city' => $request->city,
            'time_zone' => $request->time_zone,
            'user_id' => $request->user_id,
            'agency_password' => Hash::make($request->agency_password),
            'agency_cpassword' => Hash::make($request->agency_cpassword),
            'ques1' => $request->ques1,
            'ans1' => $request->ans1,
            'ques2' => $request->ques2,
            'ans2' => $request->ans2,
            'ref1' => json_encode($referal1),
            'ref2' => json_encode($referal2),
            'ref3' => json_encode($referal3),
            'bio' => $request->bio,
        ];
        $var = Agent::create($data);
        // dd($var->id);
        if (Session::has('a_ref_id')) {
            $refrel_id = Agent::where(['id' => $var->id])->update(['a_ref_id' => Session::get('a_ref_id'), 'invite_id' => Session::get('invite_id')]);
            $client_invitation = DB::table('agent_invitation')->where('id', Session::get('invite_id'))->update(['register_agent_id' => $var->id]);
        }
        Session::forget('a_ref_id');
        Session::forget('invite_id');

        return redirect()->route('client_index')->with('message', 'Agent Successfully Registered');
    }

    public function agent_logout()
    {
        $id = auth()->guard('agent')->id();
        Auth::guard('agent')->logout();
        $status_update = DB::table('agent_online_status')->where(['agent_id' => $id])->first();
        $var = $status_update->count;
        if ($var > 1) {
            $status_update2 = DB::table('agent_online_status')->where(['agent_id' => $id])->update(['count' => DB::raw('count-1')]);
            return redirect()->route('client_index');
        } elseif ($var = 1) {
            $status_update2 = DB::table('agent_online_status')->where(['agent_id' => $id])->delete();
            return redirect()->route('client_index');
        }
    }
}
