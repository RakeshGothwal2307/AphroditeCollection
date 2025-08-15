<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Models\{Client,Country,State,City,Provider};

class ClientProviderApprovalController extends Controller
{
    public function client_approval(){
        $client = Client::where(['status'=>0])->get();
        return view('admin.unapproved_user.client_list',compact('client'));
    }
    public function client_approval_2(){
        $client = Client::where(['status'=>1])->get();
        return view('admin.unapproved_user.approved_client_list',compact('client'));
    }

    public function client_panding_list(){
        $client = Client::where(['status'=>2])->get();
        return view('admin.unapproved_user.client_panding_list',compact('client'));
    }

    public function client_status_panding(Request $request){
        $ids = $request->id;
        $update = Client::where(['id'=>$ids])->update(['status'=>2]);
        return redirect()->back();
    }

    public function client_approval_form(Request $request){
        $ids = $request->id;
        $client = Client::find($ids);
        $country = Country::find($client->location);
        $state = State::find($client->states);
        $city = City::find($client->city);
       
        return view('admin.unapproved_user.form_client_approval',compact('client','country','state','city'));
    }

    public function client_approval_update_form(Request $request, $id){
        // dd(Hash::make($request->password));
        $hashPass = Hash::make($request->password);

        $country = Country::where(['name'=>$request->location])->get();
        $state = State::where(['name'=>$request->states])->get();
        $city = City::where(['name'=>$request->city])->get();

        $update = Client::find($id);
        $update->fname2 = $request->fname2;
        $update->lname = $request->lname;
        $update->nickname = $request->nickname;
        $update->email = $request->email;
        $update->password = $hashPass;
        $update->web_site = $request->web_site;
        $update->biographical_information = $request->biographical_information;
        $update->cell_phone = $request->cell_phone;
        $update->s_ans = $request->s_ans;
        $update->s_ans2 = $request->s_ans2;
        $update->pic_id = $request->pic_id;
        $update->location = $country[0]->id;
        $update->states = $state[0]->id;
        $update->city = $city[0]->id;
        $update->search_provider_1 = $request->search_provider_1;
        $update->radio = $request->radio;
        $update->radio1 = $request->radio1;
        $update->visit_date_1 = $request->visit_date_1;
        $update->provider_meet_1 = $request->provider_meet_1;
        $update->discreet_details_1 = $request->discreet_details_1;
        $update->notes_1 = $request->notes_1;
        $update->search_provider_2 = $request->search_provider_2;
        $update->radio2 = $request->radio2;
        $update->radio3 = $request->radio3;
        $update->visit_date_2 = $request->visit_date_2;
        $update->provider_meet_2 = $request->provider_meet_2;
        $update->discreet_details_2 = $request->discreet_details_2;
        $update->notes_2 = $request->notes_2;
        $update->search_provider_3 = $request->search_provider_3;
        $update->radio4 = $request->radio4;
        $update->radio5 = $request->radio5;
        $update->visit_date_3 = $request->visit_date_3;
        $update->provider_meet_3 = $request->provider_meet_3;
        $update->discreet_details_3 = $request->discreet_details_3;
        $update->notes_3 = $request->notes_3;
        $update->status = $request->status;

        $update->save();
        return redirect()->back();
    }


    public function client_delete($id)
    {
        $delete = Client::find($id)->delete();
        return redirect()->back();
    }

    public function provider_approval()
    {
        $provider = Provider::where(['status'=>0])->get();
        return view('admin.unapproved_user.provider_list',compact('provider'));
    }

    public function provider_approval_2()
    {
        $provider = Provider::where(['status'=>1])->get();
        return view('admin.unapproved_user.approved_provider_list',compact('provider'));
    }

    public function provider_panding_list(){
        $provider = Provider::where(['status'=>2])->get();
        return view('admin.unapproved_user.provider_panding_list',compact('provider'));
    }

    public function provider_approval_form(Request $request,$id){
        dd($id);
        $id = $request->id;
        $provider = Provider::find($id);
        dd($provider);
        $country = Country::find($provider->country);
        // dd($country);
        $state = State::find($provider->state);
        $city = City::find($provider->city);
        $profile = DB::table('upload_images')->where(['Provider_id'=>$provider->id])->first();
        // dd($profile);
        return view('admin.unapproved_user.form_provider_approval',compact('provider','country','state','city','profile'));
    }

    public function provider_approval_update_form(Request $request ,$id){
        // $hashPass = Hash::make($request->password);
    // dd($request->all());
        $country = Country::where(['name'=>$request->country])->first();
        $state = State::where(['name'=>$request->states])->first();
        $city = City::where(['name'=>$request->city])->first();
        // dd($state,$city);

        $update = Provider::find($id);
        $update->fname = $request->fname;
        $update->lname = $request->lname;
        $update->nickname = $request->nickname;
        $update->email = $request->email;
        $update->web_site = $request->web_site;
        $update->ans = $request->ans;
        $update->ans1 = $request->ans1;
        $update->country = $country->id;
        $update->state = $state->id;
        $update->city = $city->id;
        $update->bio = $request->bio;
        $update->status = $request->status;
        $update->save();
        return redirect()->back();


    }

}

