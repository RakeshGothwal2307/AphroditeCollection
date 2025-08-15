<?php

namespace App\Http\Controllers\provider;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Session;


use App\Models\Provider;
use App\Models\Review;
use App\Models\{Country,ProviderInvite};
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Auth;




class ExtrasController extends Controller
{
    public function invite_link()
    {
        $data= ProviderInvite::with('provider_data')->where(['provider_id' => auth()->guard('provider')->id(),'type'=>'client'])->orderby('id','DESC')->get(); 

        return view('provider.client_invite',compact('data'));
    }

    public function invite_link1(Request $request)
    {
        $provider_data = Provider::find(auth()->guard('provider')->id());
        $arr = [$request->mail1, $request->mail2, $request->mail3, $request->mail4, $request->mail5];
        foreach ($arr as $i) {
            if ($i[0] != null) {
                $data_count = count($i);
                $message = $request->message;
                $vouch=$data_count == 2 ? 'yes' : 'no';
                $invite_submit = ProviderInvite::create(['provider_id' => auth()->guard('provider')->id(), 'provider_invites' => $i[0],
                 'message' => $request->message, 'type' => $request->type,'vouch'=>$vouch]); 

                $data = array('msg' => $message, 'vouch' => $data_count == 2 ? $i[1] : 'null', 'provider_id' => auth()->guard('provider')->id(),'invite_id'=>$invite_submit->id);
                Mail::send(['text' => 'provider-client-invite-mail'], $data, function ($message) use ($i, $provider_data) {
                    $message->to($i[0])->subject('Provider Invitation');
                    $message->from($provider_data->email, $provider_data->listing);
                });
            }
        }
        

        
        return redirect()->route('provider.dashboard')->with('message', 'Provider Invitation Send Successfully');
    }

    public function allowed_term()
    {
        return view('provider.allowed_terms');
    }
    public function ac_terms()
    {
        return view('provider.aphrodite_collection_terms_and_conditions');
    }
    public function ac_banners()
    {
        return view('provider.ac_banners');
    }
    public function provider_resource()
    {
        return view('provider.provider_resources');
    }
    public function ac_url()
    {
        return view('provider.ac_url');
    }
    public function stats()
    {
        return view('provider.provider_stats');
    }
    public function surveys()
    {
        return view('provider.ac_url');
    }
    public function invite_provider()
    {
        $data= DB::table('provider_client_invitation')->where(['provider_id' => auth()->guard('provider')->id(),'type'=>'provider'])->orderby('id','DESC')->get(); 
        return view('provider.invite_provider',compact('data'));
    }

    public function invite_provider1(Request $request)
    {
        // dd($request->all());
        $providerData = Provider::find(auth()->guard('provider')->id());
        $arr = [$request->mail1, $request->mail2, $request->mail3, $request->mail4, $request->mail5];
        foreach ($arr as $i) {
            if ($i[0] != null) {
                $data_count = count($i);
                $message = $request->message;
                $vouch=$data_count == 2 ? 'yes' : 'no';
                $invite_submit = ProviderInvite::create(['provider_id' => auth()->guard('provider')->id(), 'provider_invites' => $i[0], 
                'message' => $request->message, 'type' => $request->type,'vouch'=>$vouch]);
                $data = array('msg' => $message, 'vouch' => $data_count == 2 ? $i[1] : 'null', 'provider_id' => auth()->guard('provider')->id(),'invite_id'=>$invite_submit->id);

                Mail::send(['text' => 'provider-invite-provider'], $data, function ($message) use ($i, $providerData) {
                    $message->to($i[0])->subject('Provider Invitation');
                    $message->from($providerData->email, $providerData->listing);
                });
            }
        }
        return redirect()->route('provider.dashboard')->with('message', 'Provider Invitation Send Successfully');
    }

    public function purchase_point()
    {
        $login_id = auth()->guard('provider')->id();
        $total_points = DB::table('points_table')->where(['provider_id'=>$login_id])->first();
        return view('provider.purchase-points',compact('total_points'));
    }

    public function go_to_payment_opction(Request $request){
        if ($request->point==0) {
            return redirect()->back()->with('message', 'Please Fill the Amount.');
        }
        elseif ($request->point<= 19) {
            return redirect()->back()->with('message', 'Please Purchase minimum $20 dollers points.');
        }
        elseif ($request->point>=20 && $request->point<=300) {
            $amount=$request->point;
            $points=$request->point;
            $total_points = $request->total_points;
            return view('provider.purchase-points2',compact('amount','points','total_points'));
        }
        elseif ($request->point>=301 && $request->point<=700) {
            $points = $request->point*10/100;
            $points = $points+$request->point;
            $amount=$request->point;
            $total_points = $request->total_points;
            return view('provider.purchase-points2',compact('amount','points','total_points'));
        }
        elseif ($request->point>=701 && $request->point<=1000) {
            $points = $request->point*15/100;
            $points = $points+$request->point;
            $amount=$request->point;
            $total_points = $request->total_points;
            return view('provider.purchase-points2',compact('amount','points','total_points'));
        }
        elseif ($request->point>=1001 && $request->point<=1200) {
            $points = $request->point*20/100;
            $points = $points+$request->point;
            $amount=$request->point;
            $total_points = $request->total_points;
            return view('provider.purchase-points2',compact('amount','points','total_points'));
        }
        elseif ($request->point>=1201 && $request->point<=2500) {
            $points = $request->point*25/100;
            $points = $points+$request->point;
            $amount=$request->point;
            $total_points = $request->total_points;
            return view('provider.purchase-points2',compact('amount','points','total_points'));
        }
        elseif ($request->point>= 2501) {
            return redirect()->back()->with('message', 'Sorry, You can Purchase maximum $2500 dollers points.');
        }
    }

    public function purchase_point2_post(Request $request){
        $login_id = auth()->guard('provider')->id();
        $total_points = DB::table('points_table')->where(['provider_id' => $login_id])->first();
        // dd($request->all());
        $update_points = DB::table('points_table')->where(['provider_id' => $login_id])->update(['points' => $request->points + $total_points->points]);

        $insert_points = DB::table('points_history')->insert(
            [
                'provider_id' => $login_id, 'total_points' => $request->points + $total_points->points,
                'description' => $request->points . ' Purchase Points', 'added' => $request->points,
            ]
        );
        return redirect()->route('provider.dashboard')->with('message', ' We’re glad to inform you that we have confirmed your payment. Thank you!');
    }

    public function review(Request $request)
    {
        $rev_id = $request->id;
        $review = Review::with('review_client', 'review_provider', 'revCities')->find($rev_id);
        $provider = Provider::find(auth()->guard('provider')->id());
        return view('provider.provider-review', compact('review', 'provider'));
    }


   
}
