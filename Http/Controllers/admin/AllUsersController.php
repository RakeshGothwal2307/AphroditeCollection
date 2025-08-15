<?php

namespace App\Http\Controllers\admin;

use App\Helpers\Helper as HelpersHelper;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\TermsCondation;
use App\Models\{Client, Provider, Country, State, City, Agent, Requestok};
use Illuminate\Support\Facades\Hash;
use Intervention\Image\ImageManagerStatic as Image;
use App\Helpers\Helper;
use Carbon\Carbon;
use Mail;


class AllUsersController extends Controller
{
    public function all_users_table(Request $request)
    {
        $status = $request->status_filter;
        if ($request->status_filter || $request->status_filter == '0') {
            $client = Client::where('status', $request->status_filter)->orderBy('id', 'desc')->get();
            return view('admin.client_auth.client_show_table', compact('client', 'status'));
        } else {
            $client = Client::orderBy('id', 'desc')->get();
            return view('admin.client_auth.client_show_table', compact('client', 'status'));
        }
    }

    public function get_provider_list(Request $request)
    {
        $status = $request->status_filter;
        if ($request->status_filter || $request->status_filter == '0') {
            $provider_list = Provider::where('status', $status)->orderBy('id', 'desc')->get();
            return view('admin.client_auth.provider_show_table', compact('provider_list', 'status'));
        } else {
            $provider_list = Provider::orderBy('id', 'desc')->get();
            return view('admin.client_auth.provider_show_table', compact('provider_list', 'status'));
        }
    }

    public function get_agent_list(Request $request)
    {
        // dd($request->all());
        $status = $request->status_filter;
        if ($request->status_filter || $request->status_filter == '0') {
            $agent_list = Agent::where('status', $status)->orderBy('id', 'desc')->get();
            return view('admin.client_auth.agent_show_table', compact('agent_list', 'status'));
        } else {
            $agent_list = Agent::orderBy('id', 'desc')->get();
            return view('admin.client_auth.agent_show_table', compact('agent_list', 'status'));
        }
    }

    public function provider_delete(Provider $id)
    {
        // dd($id);
        $upload_images = DB::table('upload_images')->where(['provider_id' => $id->id])->delete();
        $delete = $id->delete();
        return redirect()->route('admin.provider.table')->with('message', 'Provider Successfully Deleted');
    }

    public function agent_delete(Agent $id)
    {
        $delete = $id->delete();
        return redirect()->route('admin.agent.table')->with('message', 'Agent Successfully Deleted');
    }

    public function all_users_form()
    {
        $country = Country::all();
        return view('admin.client_auth.client_form', compact('country'));
    }

    public function insert_users_form(Request $request)
    {

        $random = rand(000000, 999999);
        $insert = new Client;
        $insert->fullname = $request->fname1;
        $insert->dob = $request->dob;
        $insert->bcity = $request->bcity;
        $insert->r_id = $request->r_id;
        $insert->password = Hash::make($request->password);
        $insert->cpassword = Hash::make($request->password);
        $insert->s_que = $request->s_que;
        $insert->s_ans = $request->s_ans;
        $insert->s_que2 = $request->s_que2;
        $insert->s_ans2 = $request->s_ans2;
        $insert->location = $request->location;
        $insert->states = $request->states;
        $insert->city = $request->city;
        $insert->time_zone = $request->time_zone;
        $insert->email = $request->email;

        $insert->provider_id = $request->search_provider;
        $insert->fname2 = $request->fname2;
        $insert->lname = $request->lname;
        $insert->cell_phone = $request->cell_phone;
        $insert->call_time = $request->call_time;
        if ($pic_id = $request->file('pic_id')) {
            $file1 = $random . "1" . "." . $pic_id->getClientOriginalExtension();
            $pic_id->move(base_path('/public/client-images'), $file1);
            $insert->pic_id = $file1;
        }
        $insert->emp_name = $request->emp_name;
        $insert->web_site = $request->web_site;
        $insert->emp_city = $request->emp_city;
        $insert->emp_state = $request->emp_state;
        $insert->emp_name = $request->emp_name;
        $insert->main_office_no = $request->main_office_no;
        $insert->direct_office_no = $request->direct_office_no;
        $insert->area = $request->area;
        if ($buss_card = $request->file('buss_card')) {
            $file2 = $random . "2" . "." . $buss_card->getClientOriginalExtension();
            $buss_card->move(base_path('/public/client-images'), $file2);
            $insert->buss_card = $file2;
        }
        $insert->call_time2 = $request->call_time2;
        $insert->add_info1 = $request->add_info1;
        $insert->add_info2 = $request->add_info2;

        $insert->search_provider_1 = $request->search_provider_1;
        $insert->radio = $request->radio;
        $insert->radio1 = $request->radio1;
        $insert->provider_meet_1 = $request->provider_meet_1;
        $insert->visit_date_1 = $request->visit_date_1;
        $insert->discreet_details_1 = $request->discreet_details_1;
        $insert->notes_1 = $request->notes_1;
        $insert->status = $request->status;
        //dd($insert);
        $insert->save();
        return redirect()->route('admin.all_users.table');
    }

    public function all_users_update_form(Request $request)
    {
        $client = Client::find($request->id);
        if ($request->search1_pro_status == 1 && $request->status == '1' && $client->ref_status === 0) {
            $gifts_points = DB::table('points_table')->where(['provider_id' => $request->search_provider_1])->first();
            $add_points = DB::table('points_table')->where(['provider_id' => $request->search_provider_1])->update(['points' => $gifts_points->points + 20]);
            $points_histry = DB::table('points_history')->insert(
                [
                    'provider_id' => $request->search_provider_1,
                    'total_points' => $gifts_points->points + 20,
                    'description' => 'Referal Points',
                    'added' => 20
                ]
            );
        }
        if ($request->search2_pro_status == 1 && $request->status == '1' && $client->ref_status === 0) {
            $gifts_points = DB::table('points_table')->where(['provider_id' => $request->search_provider_2])->first();
            $add_points = DB::table('points_table')->where(['provider_id' => $request->search_provider_2])->update(['points' => $gifts_points->points + 20]);
            $points_histry = DB::table('points_history')->insert(
                [
                    'provider_id' => $request->search_provider_2,
                    'total_points' => $gifts_points->points + 20,
                    'description' => 'Referal Points',
                    'added' => 20
                ]
            );
        }
        if ($request->search3_pro_status == 1 && $request->status == '1' && $client->ref_status === 0) {
            $gifts_points = DB::table('points_table')->where(['provider_id' => $request->search_provider_3])->first();
            $add_points = DB::table('points_table')->where(['provider_id' => $request->search_provider_3])->update(['points' => $gifts_points->points + 20]);
            $points_histry = DB::table('points_history')->insert(
                [
                    'provider_id' => $request->search_provider_3,
                    'total_points' => $gifts_points->points + 20,
                    'description' => 'Referal Points',
                    'added' => 20
                ]
            );
        }

        // dd($client->ref_status,$client->ref_id,$request->status,$client->p_ref_id);
        if ($client->ref_id != null && $client->ref_status === 0 && $request->status == '1') {
            // dd($client->ref_status,$client->ref_id,$request->status,'ok');
            $refClient_update = Client::where(['id' => $request->id])->update(['ref_status' => 1]);
            $client_invitation = DB::table('client_invitation')->where('id', $client->invite_id)->update(['admin_approved' => 'yes']);
            $points = DB::table('client_points_table')->where(['client_id' => $client->ref_id])->first();
            $points_history = DB::table('client_points_history')->insert(['client_id' => $client->ref_id, 'total_points' => $points->points + 20, 'description' => 'Referal Points', 'added' => '20']);
            $points_update = DB::table('client_points_table')->where(['client_id' => $client->ref_id])->update(['points' => $points->points + 20]);
        }

        if ($client->p_ref_id != null && $client->ref_status === 0 && $request->status == '1') {
            // dd('ok2');
            $refClient_update = Client::where(['id' => $request->id])->update(['ref_status' => 1]);
            $client_invitation = DB::table('provider_client_invitation')->where('id', $client->invite_id)->update(['admin_approved' => 'yes']);
            $points = DB::table('points_table')->where(['provider_id' => $client->p_ref_id])->first();
            $points_history = DB::table('points_history')->insert(['provider_id' => $client->p_ref_id, 'total_points' => $points->points + 20, 'description' => '20 Points added for inviting client', 'added' => '20']);
            $points_update = DB::table('points_table')->where(['provider_id' => $client->p_ref_id])->update(['points' => $points->points + 20]);
        }

        if ($client->a_ref_id != null && $client->ref_status === 0 && $request->status == '1') {
            // dd('ok2');
            $refClient_update = Client::where(['id' => $request->id])->update(['ref_status' => 1]);
            $client_invitation = DB::table('agent_invitation')->where('id', $client->invite_id)->update(['admin_approved' => 'yes']);
            $points = DB::table('agent_points_table')->where(['agent_id' => $client->a_ref_id])->first();
            $points_history = DB::table('agent_points_history')->insert(['agent_id' => $client->a_ref_id, 'total_points' => $points->points + 20, 'description' => '20 Points added for inviting client', 'added' => '20']);
            $points_update = DB::table('agent_points_table')->where(['agent_id' => $client->a_ref_id])->update(['points' => $points->points + 20]);
        }
        // dd('ok3');

        $random = rand(000000, 999999);
        $update = Client::find($request->id);
        $update->fullname = $request->fname1;
        $update->dob = $request->dob;
        $update->bcity = $request->bcity;
        $update->r_id = $request->r_id;
        if ($request->password) {
            $update->password = Hash::make($request->password);
            $update->cpassword = Hash::make($request->password);
        }
        $update->handle1 = $request->handle1;
        $update->web_address1 = $request->web_address1;
        $update->handle2 = $request->handle2;
        $update->web_address2 = $request->web_address2;
        $update->handle_screening = $request->handle_screening;
        $update->s_que = $request->s_que;
        $update->s_ans = $request->s_ans;
        $update->s_que2 = $request->s_que2;
        $update->s_ans2 = $request->s_ans2;
        $update->location = $request->location;
        $update->states = $request->states;
        $update->city = $request->city;
        $update->time_zone = $request->time_zone;
        $update->email = $request->email;
        $update->provider_id = $request->search_provider;
        $update->fname2 = $request->fname2;
        $update->lname = $request->lname;
        $update->cell_phone = $request->cell_phone;
        $update->call_time = $request->call_time;
        if ($pic_id = $request->file('pic_id')) {
            $file1 = $random . "1" . "." . $pic_id->getClientOriginalExtension();
            $pic_id->move(base_path('/public/client-images'), $file1);
            $update->pic_id = $file1;
        }
        $update->emp_name = $request->emp_name;
        $update->web_site = $request->web_site;
        $update->emp_city = $request->emp_city;
        $update->emp_state = $request->emp_state;
        $update->emp_name = $request->emp_name;
        $update->main_office_no = $request->main_office_no;
        $update->direct_office_no = $request->direct_office_no;
        $update->area = $request->area;
        if ($buss_card = $request->file('buss_card')) {
            $file2 = $random . "2" . "." . $buss_card->getClientOriginalExtension();
            $buss_card->move(base_path('/public/client-images'), $file2);
            $update->buss_card = $file2;
        }
        $update->call_time2 = $request->call_time2;
        $update->add_info1 = $request->add_info1;
        $update->add_info2 = $request->add_info2;
        $update->search_provider_1 = $request->search_provider_1;
        $update->radio = $request->radio;
        $update->radio1 = $request->radio1;
        $update->provider_meet_1 = $request->provider_meet_1;
        $update->visit_date_1 = $request->visit_date_1;
        $update->discreet_details_1 = $request->discreet_details_1;
        $update->notes_1 = $request->notes_1;
        $update->search_provider_2 = $request->search_provider_2;
        $update->radio2 = $request->radio2;
        $update->radio3 = $request->radio3;
        $update->provider_meet_2 = $request->provider_meet_2;
        $update->visit_date_2 = $request->visit_date_2;
        $update->discreet_details_2 = $request->discreet_details_2;
        $update->notes_2 = $request->notes_2;
        $update->search_provider_3 = $request->search_provider_3;
        $update->radio4 = $request->radio4;
        $update->radio5 = $request->radio5;
        $update->provider_meet_3 = $request->provider_meet_3;
        $update->visit_date_3 = $request->visit_date_3;
        $update->discreet_details_3 = $request->discreet_details_3;
        $update->notes_3 = $request->notes_3;
        if ($request->status == '1') {
            $update->client_expiration = Carbon::now()->addMonths(6);
        }

        if ($request->status == '1' && $update->activate_counter == 0) {
            $data = array('name' => $request->fname1);
            Mail::send(['text' => 'client-account-activate'], $data, function ($message) use ($request) {
                $message->to($request->email)->subject('Aphrodite Collection Client Account Activation Email');
                $message->from('admin@gmail.com', 'Aphrodite Collection');
            });
            $update->activate_counter = 1;
        }
        $update->status = $request->status;
        if ($request->badges != null) {
            $update->badges = json_encode($request->badges);
        }
        $update->save();
        $mess_sett = DB::table('client_messaging_system')->where('client_id', $request->id)->update(['time_zone' => $request->time_zone]);
        return redirect()->route('admin.all_users.table')->with('message', 'Client Successfully Edited');
    }

    public function all_users_delete($id = null)
    {
        Client::find($id)->delete();
        return back()->with('message', 'Client Successfully Deleted');
    }


    public function providr_form()
    {
        $country = Country::all();
        return view('admin.client_auth.provider_form', compact('country'));
    }

    public function insert_providr_form(Request $request)
    {
        //dd($request->all());
        $random = rand(10000, 100000);
        if ($file1 = $request->file('pic1')) {
            $file1_pic = $random . "1" . "." . $file1->getClientOriginalExtension();
            $file1->move(base_path('public/aphrodite_images/'), $file1_pic);
        }
        if ($file2 = $request->file('pic2')) {
            $file2_pic = $random . "1" . "." . $file2->getClientOriginalExtension();
            $file2->move(base_path('public/aphrodite_images/'), $file2_pic);
        }
        if ($file3 = $request->file('pic3')) {
            $file3_pic = $random . "1" . "." . $file3->getClientOriginalExtension();
            $file3->move(base_path('public/aphrodite_images/'), $file3_pic);
        }
        if ($file4 = $request->file('pic4')) {
            $file4_pic = $random . "1" . "." . $file1->getClientOriginalExtension();
            $file4->move(base_path('public/aphrodite_images/'), $file4_pic);
        }

        $pier_cings = json_encode($request->piercing);
        $details = json_encode($request->other_details);
        $data = [
            'fname' => $request->fname,
            'lname' => $request->lname,
            'month' => $request->month,
            'day' => $request->day,
            'year' => $request->year,

            'pic1' => $file1_pic ?? '',
            'pic2' => $file2_pic ?? '',
            'pic3' => $file3_pic ?? '',
            'pic4' => $file4_pic ?? '',

            'provider_id' => $request->id,
            'password' => Hash::make($request->password),
            'cpassword' => Hash::make($request->cpassword),
            'email' => $request->email,
            'cemail' => $request->cemail,
            'ques' => $request->ques,
            'ans' => $request->ans,
            'ques1' => $request->ques1,
            'ans1' => $request->ans1,
            'web_site' => $request->web_site,
            'handle_name' => $request->handle_name,
            'provider_name' => $request->listing,
            'country' => $request->country,
            'state' => $request->state,
            'city' => $request->city,
            'time_zone' => $request->time_zone,
            'mob_no' => $request->mob_no,
            'show_option' => $request->show_option,
            'listing' => $request->listing,
            'amount' => $request->amount,
            'time' => $request->time,
            'currency' => $request->currency,
            'amount1' => $request->amount1,
            'time1' => $request->time1,
            'schedule' => $request->schedule,
            'call' => $request->call,
            'call_area' => $request->call_area,
            'out_calls' => $request->out_calls,
            'out_call_area' => $request->out_call_area,
            'morning' => $request->morning,
            'daytime' => $request->daytime,
            'evening' => $request->evening,
            'weekend' => $request->weekend,
            'night' => $request->night,
            'weekday' => $request->weekday,
            'profile_view' => $request->profile_view,
            'age' => $request->age,
            'bust' => $request->bust,
            'cup' => $request->cup,
            'waist' => $request->waist,
            'hips' => $request->hips,
            'breast' => $request->breast,
            'body_type' => $request->body_type,
            'ethnicity' => $request->ethnicity,
            'hair_color' => $request->hair_color,
            'hair_length' => $request->hair_length,
            'eye_color' => $request->eye_color,
            'height1' => $request->height1,
            'height2' => $request->height2,
            'weight' => $request->weight,
            'piercing' => $pier_cings,
            'tattoos' => $request->Tattoos,
            'smoker' => $request->Smoker,
            'gromming' => $request->Grooming,
            'education' => $request->education,
            'drink' => $request->drink,
            'flower' => $request->Flower,
            'color' => $request->Color,
            'hobbies' => $request->Hobbies,
            'animel' => $request->Animal,
            'fragrance' => $request->Fragrance,
            'personality' => $request->personality,
            'other_details' => $details,
            'bio' => $request->bio,
            'status' => $request->status,
        ];
        $insert = Provider::create($data);
        if ($insert) {
            return redirect()->route('admin.provider.table');
        }
    }

    public function provider_edit_form($id)
    {
        $provider = Provider::find($id);
        if ($provider->ref_id != null) {
            $ref = Client::where('id', $provider->ref_id)->first();
            $ref_name = $ref->fullname . '-' . $ref->dob . '-' . $ref->bcity . '-' . $ref->r_id;
        } else if ($provider->p_ref_id != null) {
            $ref = Provider::where('id', $provider->p_ref_id)->first();
            $ref_name = $ref->listing . ' ( AC ' . $ref->id . ' ) ';
        }
        else if ($provider->a_ref_id != null) {
            $ref = Agent::where('id', $provider->a_ref_id)->first();
            $ref_name = $ref->agency_name . ' ( AC ' . $ref->id . ' ) ';
        } else {
            $ref_name = "NA";
        }
        $country = Country::all();
        $states = State::all();
        $cities = City::all();
        return view('admin.client_auth.provider_edit', compact('provider', 'country', 'states', 'cities', 'ref_name'));
    }

    public function agent_edit_form($id)
    {
        // dd($id);
        $agent = Agent::find($id);
        if ($agent->a_ref_id != null) {
            $ref = Agent::where('id', $agent->a_ref_id)->first();
            $ref_name = $ref->agency_name . ' ( AC ' . $ref->id . ' ) ';
        } else {
            $ref_name = "NA";
        }
        $country = Country::all();
        $states = State::where(['country_id' => $agent->country])->get();
        $cities = City::where(['state_id' => $agent->state])->get();
        // dd($cities);
        return view('admin.client_auth.agent_edit', compact('agent', 'country', 'states', 'cities','ref_name'));
    }

    public function provider_update_form(Request $request)
    {
        // dd($request->all());
        $client = Provider::find($request->provider_update_id);
        if($client->status==2){
            $ok = Requestok::where(['provider_id'=>$client->id,'status'=>0])->get();
            foreach ($ok as $i) {
                $p_table = Requestok::where('provider_id',$i->provider_id)->update(['updated_at' => Carbon::now()]);
                }
        }
        if ($client->ref_id && $request->ref_status == 0 && $request->status == '1') {
            // dd('1');
            $ref_status = Provider::where('id', $request->provider_update_id)->update(['ref_status' => 1]);
            $client_invitation = DB::table('client_invitation')->where('id', $client->invite_id)->update(['admin_approved' => 'yes']);
            $points = DB::table('client_points_table')->where(['client_id' => $client->ref_id])->first();
            $points_history = DB::table('client_points_history')->insert(['client_id' => $client->ref_id, 'total_points' => $points->points + 20, 'description' => 'Referal Points', 'added' => '20']);
            $points_update = DB::table('client_points_table')->where(['client_id' => $client->ref_id])->update(['points' => $points->points + 20]);
        }
        if ($client->p_ref_id && $request->ref_status == 0 && $request->status == '1') {
            // dd('2'); 
            $ref_status = Provider::where('id', $request->provider_update_id)->update(['ref_status' => 1]);
            $client_invitation = DB::table('provider_client_invitation')->where('id', $client->invite_id)->update(['admin_approved' => 'yes']);
            $points = DB::table('points_table')->where(['provider_id' => $client->p_ref_id])->first();
            $points_history = DB::table('points_history')->insert(['provider_id' => $client->p_ref_id, 'total_points' => $points->points + 20, 'description' => 'Referal Points', 'added' => '20']);
            $points_update = DB::table('points_table')->where(['provider_id' => $client->p_ref_id])->update(['points' => $points->points + 20]);
        }

        if ($client->a_ref_id != null && $client->ref_status === 0 && $request->status == '1') {
            // dd('ok2');
            $refClient_update = Provider::where(['id' => $request->provider_update_id])->update(['ref_status' => 1]);
            $client_invitation = DB::table('agent_invitation')->where('id', $client->invite_id)->update(['admin_approved' => 'yes']);
            $points = DB::table('agent_points_table')->where(['agent_id' => $client->a_ref_id])->first();
            $points_history = DB::table('agent_points_history')->insert(['agent_id' => $client->a_ref_id, 'total_points' => $points->points + 20, 'description' => '20 Points added for inviting provider', 'added' => '20']);
            $points_update = DB::table('agent_points_table')->where(['agent_id' => $client->a_ref_id])->update(['points' => $points->points + 20]);
        }
        
        // dd('3');


        $pier_cings = json_encode($request->piercing);
        $details = json_encode($request->other_details);
        $update = Provider::find($request->provider_update_id);
        $update->fname = $request->fname;
        $update->lname = $request->lname;
        $update->month = $request->month;
        if ($file1 = $request->file('pic1')) {
            $filename = Helper::image_edit($file1, $request->rotate_pic_1);
            $update->pic1 = $filename;
        }
        if ($file2 = $request->file('pic2')) {
            $filename = Helper::image_edit($file2, $request->rotate_pic_2);
            $update->pic2 = $filename;
        }
        if ($file3 = $request->file('pic3')) {
            $filename = Helper::image_edit($file3, $request->rotate_pic_3);
            $update->pic3 = $filename;
        }
        if ($file4 = $request->file('pic4')) {
            $filename = Helper::image_edit($file4, $request->rotate_pic_4);
            $update->pic4 = $filename;
        }
        $update->provider_id = $request->id;
        if ($request->password) {
            $update->password = Hash::make($request->password);
        }
        if ($request->cpassword) {
            $update->cpassword = Hash::make($request->cpassword);
        }
        $update->email = $request->email;
        $update->cemail = $request->cemail;
        $update->ques = $request->fname;
        $update->ans = $request->ans;
        $update->ques1 = $request->ques1;
        $update->ans1 = $request->ans1;
        $update->handle_name = $request->handle_name;
        $update->provider_name = $request->listing;
        $update->country = $request->country;
        $update->state = $request->state;
        $update->city = $request->city;
        $update->time_zone = $request->time_zone;
        $update->mob_no = $request->mob_no;
        $update->show_option = $request->show_option;
        $update->listing = $request->listing;
        $update->amount = $request->amount;
        $update->time = $request->time;
        $update->currency = $request->currency;
        $update->amount1 = $request->amount1;
        $update->time1 = $request->time1;
        $update->schedule = $request->schedule;
        $update->call = $request->call;
        $update->call_area = $request->call_area;
        $update->out_calls = $request->out_calls;
        $update->out_call_area = $request->out_call_area;
        $update->morning = $request->morning;
        $update->daytime = $request->daytime;
        $update->evening = $request->evening;
        $update->weekend = $request->weekend;
        $update->night = $request->night;
        $update->weekday = $request->weekday;
        $update->profile_view = $request->profile_view;
        $update->age = $request->age;
        $update->bust = $request->bust;
        $update->cup = $request->cup;
        $update->waist = $request->waist;
        $update->hips = $request->hips;
        $update->breast = $request->breast;
        $update->body_type = $request->body_type;
        $update->ethnicity = $request->ethnicity;
        $update->hair_color = $request->hair_color;
        $update->hair_length = $request->hair_length;
        $update->eye_color = $request->eye_color;
        $update->height1 = $request->height1;
        $update->height2 = $request->height2;
        $update->weight = $request->weight;
        $update->piercing = $pier_cings;
        $update->tattoos = $request->Tattoos;
        $update->smoker = $request->Smoker;
        $update->gromming = $request->Gromming;
        $update->education = $request->education;
        $update->drink = $request->drink;
        $update->flower = $request->Flower;
        $update->color = $request->Color;
        $update->hobbies = $request->Hobbies;
        $update->animel = $request->Animal;
        $update->fragrance = $request->Fragrance;
        $update->personality = $request->personality;
        $update->other_details = $details;
        $update->review1 = $request->review1;
        $update->review2 = $request->review2;
        $update->bio = $request->bio;
        $update->status = $request->status;


        if ($request->status == 1) {
            $data = array('p_id' => $request->provider_update_id);
            Mail::send(['text' => 'provider-account-activation'], $data, function ($message) use ($request) {
                $message->to($request->email)->subject('Aphrodite Collection Provider Account Activation Email');
                $message->from('admin@gmail.com', 'Aphrodite Collection');
            });
        }
        $update->save();

        $var = DB::table('provider_messaging_system')->where('provider_id', $request->provider_update_id)->update(['time_zone' => $request->time_zone]);

        return redirect()->route('admin.provider.table')->with('message', 'Provider Successfully Edited');
    }

    public function provider_website_edit(Request $request)
    {
        $web_site = [$request->web_site, $request->comment, $request->status];
        $provider = Provider::where(['id' => $request->p_id])->update(['web_site' => json_encode($web_site)]);
        return response()->json(["status" => $request->status]);
    }

    public function agent_website_edit(Request $request)
    {
        // dd($request->all());
        $web_site = [$request->web_site, $request->comment, $request->status];
        $agent = Agent::where(['id' => $request->a_id])->update(['agency_website' => json_encode($web_site)]);
        return response()->json(["status" => $request->status]);
    }


    public function agent_update_form(Request $request)
    {
        $client = Agent::find($request->agent_update_id);
        // dd($client);
        if ($client->a_ref_id != null && $client->ref_status === 0 && $request->status == '1') {
            $refClient_update = Agent::where(['id' => $request->agent_update_id])->update(['ref_status' => 1]);
            $client_invitation = DB::table('agent_invitation')->where('id', $client->invite_id)->update(['admin_approved' => 'yes']);
            $points = DB::table('agent_points_table')->where(['agent_id' => $client->a_ref_id])->first();
            $points_history = DB::table('agent_points_history')->insert(['agent_id' => $client->a_ref_id, 'total_points' => $points->points + 20, 'description' => '20 Points added for inviting client', 'added' => '20']);
            $points_update = DB::table('agent_points_table')->where(['agent_id' => $client->a_ref_id])->update(['points' => $points->points + 20]);
        }

        $ref1 = json_encode($request->ref1);
        $ref2 = json_encode($request->ref2);
        $ref3 = json_encode($request->ref3);

        $update = Agent::find($request->agent_update_id);
        $update->agency_name = $request->agency_name;
        $update->agency_contact = $request->agency_contact;
        $update->agency_number = $request->agency_number;
        $update->agency_email = $request->agency_email;
        $update->agency_website = $request->agency_website;
        $update->country = $request->country;
        $update->state = $request->state;
        $update->city = $request->city;
        $update->time_zone = $request->time_zone;
        $update->user_id = $request->user_id;

        if ($request->agency_password) {
            $update->password = Hash::make($request->agency_password);
        }
        if ($request->agency_cpassword) {
            $update->cpassword = Hash::make($request->agency_cpassword);
        }
        $update->ques1 = $request->ques1;
        $update->ans1 = $request->ans1;
        $update->ques2 = $request->ques2;
        $update->ans2 = $request->ans2;
        $update->ref1 = $ref1;
        $update->ref2 = $ref2;
        $update->ref3 = $ref3;
        $update->bio = $request->bio;
        $update->status = $request->status;
        $update->save();

        
        // dd('ok');
        return redirect()->route('admin.agent.table')->with('message', 'Successfully Edited');
    }


    public function profile_edit_form(Request $req)
    {
        return view('admin.client_auth.profile');
    }

    public function all_users_edit_form($id)
    {
        $user = Client::find($id);
        if ($user->ref_id != null) {
            $ref = Client::where('id', $user->ref_id)->first();
            $ref_name = $ref->fullname . '-' . $ref->dob . '-' . $ref->bcity . '-' . $ref->r_id;
        } else if ($user->p_ref_id != null) {
            $ref = Provider::where('id', $user->p_ref_id)->first();
            $ref_name = $ref->listing . ' ( AC' . $ref->id . ' ) ';
        }
        else if ($user->a_ref_id != null) {
            $ref = Agent::where('id', $user->a_ref_id)->first();
            $ref_name = $ref->agency_name . ' ( AC ' . $ref->id . ' ) ';
        } else {
            $ref_name = "NA";
        }
        $requestok = DB::table('request_ok_client')->join('client_registration', 'client_registration.id', '=', 'request_ok_client.client_id')
            ->join('providers', 'providers.id', '=', 'request_ok_client.provider_id')->where('client_id', $id)->select('request_ok_client.*', 'client_registration.fullname', 'client_registration.dob', 'client_registration.bcity', 'client_registration.r_id', 'providers.listing', 'providers.id as p_id')->get();
        $country = Country::all();
        $states = State::all();
        $cities = City::all();
        return view('admin.client_auth.user_edit', compact('user', 'country', 'states', 'cities', 'ref_name', 'requestok'));
    }

    public function client_username_check(Request $request)
    {
        $user = Client::where('fullname', $request->username)->first();
        if (!$user) {
            return response()->json(['status' => true]);
        }
    }

    public function provider_username_check(Request $request)
    {
        $provider = Provider::where('provider_id', $request->login_id)->first();
        if ($provider) {
            return response()->json(['status' => 'success']);
        } else {
            return response()->json(['status' => 'fail']);
        }
    }
    public function restore_ok($id)
    {
        $client = Requestok::with('client_data', 'provider_data')->onlyTrashed()->find($id);
        $clientPoints = DB::table('client_points_table')->where('client_id', $client->client_id)->first();
        $totalpoints = $clientPoints->points;
        if ($clientPoints->points < 20) {
            return redirect()->route('admin.all_users.table')->with('message', 'Client not have much points');
        } else {
            $totalpoints = $totalpoints - 20;
            $updatePoints = DB::table('client_points_table')->where('client_id', $client->client_id)->update(['points' => DB::raw('points-20')]);
            $client->restore();
            $pointHistory = DB::table('client_points_history')->insert(['client_id' => $client->client_id, 'total_points' => $totalpoints, 'description' => 'Points deducted for restoring request ok', 'deducted' => 20]);
            return redirect()->route('admin.all_users.table')->with('message', 'ok restored successfully');
        }
    }
    public function delete_ok($id)
    {
        $client = Requestok::with('client_data', 'provider_data')->withTrashed()->find($id);
        $client->forceDelete();
        return redirect()->route('admin.all_users.table')->with('message', 'ok deleted successfully');
    }
}
