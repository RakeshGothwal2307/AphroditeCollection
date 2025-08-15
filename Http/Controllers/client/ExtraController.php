<?php

namespace App\Http\Controllers\client;

use App\Http\Controllers\Controller;
use App\Models\{Client, Country, Provider, State, City, Review, Nonac, ClientInvite, Agent};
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
    public function client_available_now()
    {
        $available_now = DB::table('available_now')->where(['status' => 0])->update(['status' => 1]);

        $data = DB::table('available_now')
            ->leftjoin('cities', 'available_now.city', '=', 'cities.id')
            ->leftjoin('states', 'available_now.state', '=', 'states.id')
            ->leftjoin('providers', 'available_now.provider_id', '=', 'providers.id')
            ->leftjoin('upload_images', 'available_now.provider_id', '=', 'upload_images.Provider_id')
            ->leftjoin('animated_gif', 'available_now.provider_id', '=', 'animated_gif.provider_id')
            ->select('providers.listing as p_name', 'available_now.*', 'cities.name as city', 'states.name as state', 'upload_images.all_images', 'animated_gif.gif_image')->get();
        // dd($data);
        return view('client.available_now_client', compact('data'));
    }

    public function client_available_ad_view(Request $request)
    {
        $id = $request->p_id;
        $avail_id = $request->id;
        $provider = Provider::with('states', 'cities')->find($id);
        $thumb = DB::table('upload_images')->where(['provider_id' => $id])->first();
        $block_fav = DB::table('block_favourite_provider')->where(['client_id' => auth()->guard('member')->id(), 'provider_id' => $provider->id])->first();
        $online = DB::table('provider_online_status')->where(['provider_id' => $id])->get();
        $available_now = DB::table('available_now')->where(['id' => $avail_id])->first();
        $avail_city = DB::table('cities')->where(['id' => $available_now->city])->first();
        $avail_state = DB::table('states')->where(['id' => $available_now->state])->first();
        // dd($avail_city);
        $gif_use_images = DB::table('animated_gif')->where(['provider_id' => $id])->first();

        return view('client.available-ad-view', compact('provider', 'thumb', 'block_fav', 'available_now', 'avail_city', 'avail_state', 'gif_use_images'));
    }

    public function client_terms_review()
    {
        return view('client.client-terms-review');
    }
    public function client_post_review(Request $request)
    {
        // dd($request->all());

        $login_id = auth()->guard('member')->id();
        $country = Country::all();
        $client = Client::find($login_id);
        $provider = Provider::where('id', $request->id)->first();
        $client_profile = DB::table('client_profile')->where(['client_id' => $client->id])->first();
        return view('client.client-post-review', compact('client', 'provider', 'country', 'client_profile'));
    }
    public function client_review(Request $request)
    {
        // dd($request->all());
        $data = [
            'client_id' => auth()->guard('member')->id(),
            'country' => $request->country,
            'state' => $request->state,
            'city' => $request->city,
            'other_city' => $request->other_city,
            'session_location' => $request->session_location,
            'phone_no' => $request->phone_no,
            'phone_serve' => $request->phone_serve,
            'email' => $request->email,
            'language' => json_encode($request->language),
            'agency' => json_encode($request->agency),
            'sex' => $request->sex,
            'massage' => $request->massage,
            's_and_m' => $request->s_and_m,
            'blowjob' => $request->blowjob,
            'cum' => $request->cum,
            'touch_pussy' => $request->touch_pussy,
            'lick_pussy' => $request->lick_pussy,
            'kiss' => $request->kiss,
            'anal' => $request->anal,
            'action' => $request->action,
            'action2' => $request->action2,
            'session' => $request->session,
            'quality' => $request->quality,
            'provider' => $request->provider,
            'mpops' => $request->mpops,
            'rimming' => $request->rimming,
            'squirt' => $request->squirt,
            'picture' => $request->picture,
            'condom' => $request->condom,
            'other_services' => $request->other_services,
            'services1' => json_encode($request->services1),
            'services2' => json_encode($request->services2),
            'services3' => json_encode($request->services3),
            'photos' => $request->photos,
            'build' => $request->build,
            'height' => $request->height,
            'age' => $request->age,
            'eye_color' => $request->eye_color,
            'hair_color' => $request->hair_color,
            'hair_type' => $request->hair_type,
            'hair_length' => $request->hair_length,
            'breast_size' => $request->breast_size,
            'breast_cup' => $request->breast_cup,
            'breast_implants' => $request->breast_implants,
            'breast_appereance' => $request->breast_appereance,
            'piercing' => $request->piercing,
            'tattoos' => $request->tattoos,
            'ethinicity' => $request->ethinicity,
            'pussy' => $request->pussy,
            'transsexual' => $request->transsexual,
            'smokes' => $request->smokes,
            'looks' => $request->looks,
            'attitude' => $request->attitude,
            'atmoshere' => $request->atmoshere,
            'performance' => $request->performance,
            'chemistry_star' => $request->chemistry_star,
            'in_call_star' => $request->in_call_star,
            'service_delivered' => $request->service_delivered,
            'on_time' => $request->on_time,
            'date' => json_encode($request->date),
            'general_details' => $request->general_details,
            'juicy_details' => $request->juicy_details
        ];
        if ($request->type == 'provider') {
            $data['provider_id'] = $request->provider_id;
        } else {
            $data['agent_id'] = $request->provider_id;
        }
        // dd($data);
        $insert = Review::create($data);
        return redirect()->route('client.dashbord')->with('message', 'Review Send Successfully');
    }

    public function review_preview(Request $request)
    {
        $rev_id = $request->id;
        $review = Review::with('review_client', 'review_agent','review_provider', 'revCities')->find($rev_id);
        $client = Client::find(auth()->guard('member')->id());
        return view('client.review-preview', compact('review', 'client'));
    }
    public function review_preview_final(Request $request)
    {
        return view('client.review-preview-details');
    }

    public function review_preview_typehead(Request $request)
    {
        $query = $request->input('query');
        $providers = Provider::with('images', 'cities')
            ->where('listing', 'LIKE', "%{$query}%")
            ->get()
            ->map(function ($provider) {
                return [
                    'id' => $provider->id,
                    'name' => $provider->listing,
                    'image' => $provider->images->thumbnail ?? 'default.jpg',
                    'city' => $provider->cities->name ?? 'N/A',
                    'type' => 'provider',
                ];
            });

        $agents = Agent::with('a_images', 'citi')
            ->where('agency_name', 'LIKE', "%{$query}%")
            ->get()
            ->map(function ($agent) {
                return [
                    'id' => $agent->id,
                    'name' => $agent->agency_name,
                    'image' => $agent->a_images->thumbnail ?? 'default.jpg',
                    'city' => $agent->citi->name ?? 'N/A',
                    'type' => 'agent',
                ];
            });

        $data = $providers->merge($agents);
        // dd($data);

        return response()->json($data);


    }

    public function client_earn_points()
    {
        return view('client.earn-points');
    }

    public function client_invite()
    {
        $data = ClientInvite::with('client_data')->where(['client_id' => auth()->guard('member')->id(), 'type' => 'client'])->orderby('id', 'DESC')->get();
        // dd($data);
        return view('client.client-invite', compact('data'));
    }

    public function client_invite1(Request $request)
    {
        // dd($request->all());
        $client_Data = Client::find(auth()->guard('member')->id());
        $arr = [$request->mail1, $request->mail2, $request->mail3, $request->mail4, $request->mail5];
        foreach ($arr as $i) {
            if ($i[0] != null) {
                $data_count = count($i);
                $message = $request->message;
                $vouch = $data_count == 2 ? 'yes' : 'no';
                $invite_submit = ClientInvite::create(['client_id' => auth()->guard('member')->id(), 'client_invites' => $i[0], 'message' => $request->message, 'type' => $request->type, 'vouch' => $vouch]);
                $data = array('msg' => $message, 'vouch' => $data_count == 2 ? $i[1] : 'null', 'client_id' => auth()->guard('member')->id(), 'invite_id' => $invite_submit->id);
                Mail::send(['text' => 'client-invite-mail'], $data, function ($message) use ($i, $client_Data) {
                    $message->to($i[0])->subject('Client Invitation');
                    $message->from($client_Data->email, $client_Data->fname2);
                });
            }
        }
        return redirect()->route('client.dashbord')->with('message', 'Client Invitation Send Successfully');
    }

    public function client_invite_provider()
    {
        $data = DB::table('client_invitation')->where(['client_id' => auth()->guard('member')->id(), 'type' => 'provider'])->orderby('id', 'DESC')->get();
        return view('client.invite-provider', compact('data'));
    }

    public function client_invite_provider1(Request $request)
    {
        // dd($request->all());

        $client_Data = Client::find(auth()->guard('member')->id());
        $arr = [$request->mail1, $request->mail2, $request->mail3, $request->mail4, $request->mail5];
        foreach ($arr as $i) {
            if ($i[0] != null) {
                $data_count = count($i);
                $message = $request->message;
                $vouch = $data_count == 2 ? 'yes' : 'no';
                $invite_submit = ClientInvite::create([
                    'client_id' => auth()->guard('member')->id(),
                    'client_invites' => $i[0],
                    'message' => $request->message,
                    'type' => $request->type,
                    'vouch' => $vouch
                ]);
                $data = array('msg' => $message, 'vouch' => $data_count == 2 ? $i[1] : 'null', 'client_id' => auth()->guard('member')->id(), 'invite_id' => $invite_submit->id);

                Mail::send(['text' => 'provider-invite-mail'], $data, function ($message) use ($i, $client_Data) {
                    $message->to($i[0])->subject('Client Invitation');
                    $message->from($client_Data->email, $client_Data->fname2);
                });
            }
        }
        // $invite_submit = DB::table('client_invitation')->insert(['client_id' => auth()->guard('member')->id(), 'client_invites' => json_encode($arr), 'message' => $request->message, 'type' => $request->type]);
        return redirect()->route('client.dashbord')->with('message', 'Provider Invitation Send Successfully');
    }

    public function non_ac_client()
    {
        return view('client.non-ac-form');
    }

    public function non_ac_client1(Request $request)
    {
        $email = $request->email;
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $name = time() . '.' . $image->getClientOriginalExtension();
            $destinationPath = public_path('/admin-assets/assets/img/non-ac');
            $image->move($destinationPath, $name);
        }
        $data = [
            'client_id' => auth()->guard('member')->id(),
            'name' => $request->name,
            'location' => $request->location,
            'mob_no' => $request->number,
            'notes' => $request->notes,
            'email' => $email,
            'image' => $name
        ];
        $non_ac = Nonac::create($data);
        return redirect('client-dashbord');
    }

    public function update_non_ac_client(Request $request)
    {
        // dd($request->all());
        $non_ac_companion = DB::table('non-ac-companion')->where(['id' => $request->id])->first();
        return view('client.update-non-ac', ['data' => $non_ac_companion]);
    }
    public function update_non_ac_client1(Request $request)
    {
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $name = time() . '.' . $image->getClientOriginalExtension();
            $destinationPath = public_path('/admin-assets/assets/img/non-ac');
            $image->move($destinationPath, $name);
            DB::table('non-ac-companion')->where('id', $request->ac_id)->update(['image' => $name]);
        }
        $data = [
            'client_id' => auth()->guard('member')->id(),
            'name' => $request->name,
            'location' => $request->location,
            'mob_no' => $request->number,
            'notes' => $request->notes,
            'email' => $request->email
        ];
        $non_ac = DB::table('non-ac-companion')->where('id', $request->ac_id)->update($data);

        return redirect()->route('client.dashbord')->with('message', 'Updated Successfully');
    }


}
