<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\{Review, Client, Provider, Country, State, City,Agent};
use Illuminate\Support\Facades\DB;
class ReviewController extends Controller
{
    public function review_not_approval()
    {
        $data = Review::with('review_provider', 'review_agent', 'review_client')->where('status', "!=", '1')->get();
        // dd($data);
        return view('admin.review.review-not-approval', compact('data'));
    }
    public function review_approval()
    {
        $data = Review::with('review_provider', 'review_client')->where(['status' => '1'])->get();
        return view('admin.review.review-approval', compact('data'));
    }

    public function review_approval_form($id)
    {
        // dd($id);
        $country = Country::all();
        $data = Review::with('review_client', 'review_provider', 'revCities', 'revStates', 'revCountry')->find($id);
        $state = State::where('country_id', $data->country)->get();
        $city = City::where('state_id', $data->state)->get();
        // dd($state);
        return view('admin.review.review-form-approval', compact('data', 'country', 'state', 'city'));
    }

    public function review_approval_form2(Request $request)
    {
        // dd($request->all());
        $data = [
            'client_id' => $request->client_id,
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
            'juicy_details' => $request->juicy_details,
            'status' => $request->status,
        ];
        if ($request->type == 'provider') {
            $data['provider_id'] = $request->provider_id;
            $provider = Provider::find($request->provider_id);
            $description = 'Points Added for posting review for ' . $provider->listing . ' (AC' . $provider->id . ')';

        } else {
            $data['agent_id'] = $request->provider_id;
            $provider = Agent::find($request->provider_id);
            $description = 'Points Added for posting review for ' . $provider->agency_name . ' (AC' . $provider->id . ')';
        }
        
        $insert = Review::where('id', $request->review_id)->update($data);
        if ($request->status == 1) {
            $points = DB::table('client_points_table')->where('client_id', $request->client_id)->first();
            $his_points = DB::table('client_points_history')->insert([
                'client_id' => $request->client_id,
                'total_points' => $points->points + 5,
                'added' => '5',
                'description' => $description
            ]);
            $points_update = DB::table('client_points_table')->where('client_id', $request->client_id)->update(['points' => $points->points + 5]);
        }
        return redirect()->route('review.not.approval');
    }
}
