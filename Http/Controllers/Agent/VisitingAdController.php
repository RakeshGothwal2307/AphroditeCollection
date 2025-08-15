<?php

namespace App\Http\Controllers\agent;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Session;


use App\Models\{Provider, Client, Visiting, Agent, State, City, Upgrade_Pricing};
use App\Models\Country;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class VisitingAdController extends Controller
{
    public function create_new_visiting_ad()
    {
        $login_id = auth()->guard('agent')->id();
        $data2 = Agent::find($login_id);
        $total_points = DB::table('agent_points_table')->where(['agent_id' => $login_id])->first();
        $profile = DB::table('agent_upload_images')->where(['agent_id' => $login_id])->first();
        $gif_upgrade = DB::table('animated_gif')->where(['agent_id' => $login_id, 'type' => 'agent'])->first();
        $visiting_ad = Visiting::where(['agent_id' => $login_id, 'type' => 'agent'])->with('v_top_10', 'v_feature_ad', 'v_city', 'v_state', 'total_v_feature_ad', 'total_v_top_10', 'v_upgrade_price')->get();
        $total_gif_img = DB::table('gifimages')->get();
        $other_price = DB::table('other_upgrades_pricing')->first();
        if (count($visiting_ad) != 0) {
            return view('agent.visiting-ad-show', compact('data2', 'total_points', 'visiting_ad', 'profile', 'gif_upgrade', 'total_gif_img', 'other_price'));
        } else {
            return view('agent.create_new_visiting_ad', compact('data2', 'total_points', 'visiting_ad', 'profile', 'gif_upgrade', 'total_gif_img', 'other_price'));
        }
    }


    public function create_new_visiting_ad_2_1()
    {
        $id = auth()->guard('agent')->id();
        $data = Agent::find($id);
        $country = Country::all();
        $lastDate = Visiting::where('agent_id', $id)->latest()->first();
        return view('agent.create-new-visiting-ad-2-1', compact('data', 'country', 'lastDate'));
    }



    public function store_create_new_visiting_ad_2_1(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('agent')->id();
        $visiting = Visiting::where('agent_id', $login_id)->get();
        // foreach ($visiting as $i) {
        //     if ($i->city == $request->city) {
        //         return back()->with('message', 'You already have ad in this location please find this ad in your visiting ad option and edit it there.');
        //     }
        // }
        $state = State::find($request->state);
        $city = City::find($request->city);
        $create_ad = DB::table('visiting_ad')->insertGetId([
            'agent_id' => $request->id,
            'name' => $request->name,
            'country' => $request->country,
            'state' => $request->state,
            'city' => $request->city,
            'donation_1' => json_encode($request->donation),
            'outcalls_1' => json_encode($request->outcalls_1),
            'outcalls_2' => json_encode($request->outcalls_2),
            'schedule' => json_encode($request->schedule),
            'ad_begins_on' => Carbon::now()->format('m/d/Y'),
            'ad_end_on' => $request->end_on_date,
            'status' => null,
            'points' => null,
            'type' => 'agent',
        ]);
        if ($create_ad) {
            $total_points = DB::table('agent_points_table')->where(['agent_id' => $login_id])->first();
            $insert_points = DB::table('agent_points_history')->insert(
                [
                    'agent_id' => $login_id,
                    'total_points' => $total_points->points - 20,
                    'description' => '20 points used to purchase Visiting Ad Upgrade',
                    'deducted' => 20,
                    'city' => $request->city,
                    'state' => $request->state
                ]
            );

            if ($request->schedule[0] == "By These Dates") {
                $update_calender = DB::table('calendar_provider')->insert(['agent_id' => $request->id, 'visiting_ad_id' => $create_ad, 'title' => $city->name . ',' . $state->name, 'start' => Carbon::parse($request->schedule[1])->format('Y-m-d'), 'end' => Carbon::parse($request->schedule[2])->addDays(1)->format('Y-m-d'), 'color' => "#" . dechex(rand(0, 10000000)), 'type' => 'agent']);
            }

            if ($insert_points) {
                $update_points = DB::table('agent_points_table')->where(['agent_id' => $login_id])->update(['points' => $total_points->points - 20]);
            }
        }
        return redirect()->route('agent.dashboard')->with('ad_message', 'visiting ad successfully added');
    }

    // public function visiting_ad_show(){
    //     $login_id = auth()->guard('provider')->id();
    //     $data2 = Provider::find($login_id);
    //     $total_points= DB::table('points_table')->where(['provider_id'=>$login_id])->first();
    //     $profile = DB::table('upload_images')->where(['provider_id' => $login_id])->first();
    //     $gif_upgrade = DB::table('animated_gif')->where(['provider_id' => $login_id])->first();
    //     $visiting_ad = Visiting::where('provider_id', $login_id)->with('v_top_10', 'v_feature_ad', 'v_city', 'v_state', 'total_v_feature_ad', 'total_v_top_10', 'v_upgrade_price')->get();
    //     $total_gif_img = DB::table('gifimages')->get();
    //     $other_price = DB::table('other_upgrades_pricing')->first();
    //     return view('provider.visiting-ad-show',compact('data2','total_points','visiting_ad','profile','gif_upgrade','total_gif_img','other_price'));    
    // }

    public function top_10_placement(Request $request)
    {
        // dd($request->all());
        $type = $request->type;
        $v_id = $request->v_id;
        $visiting = Visiting::find($v_id);
        if ($visiting->type == 'provider') {
            $data = $visiting->agent_id;
            $provider = Provider::find($visiting->provider_id);
            $name = $provider->listing;
        } else {
            $data = $visiting->agent_id;
            $provider = Agent::find($data);
            $name = $provider->agency_name;
        }

        $city = City::find($visiting->city);
        $v_end_date = $request->v_end_date;
        $upgrade = Upgrade_Pricing::where(['city' => $city->id])->first();
        if ($type == 'Top 10') {
            if ($upgrade != null) {
                $v_price = Upgrade_Pricing::where(['city' => $city->id])->first();
                $price = $v_price->placement_cost;
            } else {
                $v_price = DB::table('other_upgrades_pricing')->first();
                $price = $v_price->placement_cost;
            }
        } elseif ($type == "Featured Ad") {
            if ($upgrade != null) {
                $v_price = Upgrade_Pricing::where(['city' => $city->id])->first();
                $price = $v_price->featured_ad_cost;
            } else {
                $v_price = DB::table('other_upgrades_pricing')->first();
                $price = $v_price->featured_ad_cost;
            }
        } else {
            $price = '20';
        }
        $total_points = DB::table('agent_points_table')->where(['agent_id' => $data])->first();
        return view('agent.extend-ads', compact('name', 'type', 'v_id', 'price', 'total_points', 'v_end_date'));
    }

    public function post_top_10_placement(Request $request)
    {
        // dd($request->all());
        $v_id = $request->v_id;
        $type = $request->type;
        $diff = $request->diff;
        $now_date = $request->now_date;
        $end_date = $request->end_date;
        $t_point = $request->t_point;
        $vis_data = DB::table('visiting_ad')->where(['id' => $v_id])->first();
        if ($vis_data->type == 'provider') {
            $login_id = $vis_data->agent_id;
            $provider = Provider::find($vis_data->provider_id);
            $provider = Agent::find($login_id);
            $name = $provider->listing;
            $description = $diff . ' points used to ' . ($type != 'Visiting Ad') ? 'purchase ' . $type . ' Upgrade (' . $name . ' AC' . $vis_data->provider_id . ' )' : 'extend visiting ad Upgrade ( ' . $name . ' AC' . $vis_data->provider_id . ' )';
        } else {
            $login_id = $vis_data->agent_id;
            $provider = Agent::find($login_id);
            $name = $provider->agency_name;
            $description = $diff . ' points used to ' . ($type != 'Visiting Ad') ? 'purchase ' . $type . ' Upgrade ' : 'extend visiting ad Upgrade';
        }
        $points_update = DB::table('agent_points_table')->where(['agent_id' => $login_id])->update(['points' => $t_point - $diff]);
        if ($type == 'Top 10') {
            // dd('ok');
            $insert_points = DB::table('agent_points_history')->insert(
                [
                    'agent_id' => $login_id,
                    'total_points' => $t_point - $diff,
                    'description' => $diff . ' points used to purchase Top 10 Upgrade ',
                    'deducted' => $diff,
                    'city' => $vis_data->city,
                    'state' => $vis_data->state
                ]
            );
            $top_10 = DB::table('top10_placement')->insert([
                'provider_id' => $login_id,
                'name' => $vis_data->name,
                'state' => $vis_data->state,
                'city' => $vis_data->city,
                'ad_begins_on' => $now_date,
                'ad_end_on' => $end_date,
                'vis_id' => $v_id,
                'points' => $diff,
            ]);
            return response()->json(['message' => 'Ad successfully added']);
        } elseif ($type == 'Featured Ad') {
            // dd('ok');
            $insert_points = DB::table('agent_points_history')->insert(
                [
                    'agent_id' => $login_id,
                    'total_points' => $t_point - $diff,
                    'description' => $diff . ' points used to Feature Ad Upgrade',
                    'deducted' => $diff,
                    'city' => $vis_data->city,
                    'state' => $vis_data->state
                ]
            );
            $top_10 = DB::table('feature_ad')->insert([
                'provider_id' => $login_id,
                'name' => $vis_data->name,
                'state' => $vis_data->state,
                'city' => $vis_data->city,
                'ad_begins_on' => $now_date,
                'ad_end_on' => $end_date,
                'vis_id' => $v_id,
                'points' => $diff,
            ]);
            return response()->json(['message' => 'Ad successfully added']);
        } else {
            $insert_points = DB::table('agent_points_history')->insert(
                [
                    'agent_id' => $login_id,
                    'total_points' => $t_point - $diff,
                    'description' => $description,
                    'deducted' => $diff,
                    'city' => $vis_data->city,
                    'state' => $vis_data->state
                ]
            );
            $top_10 = DB::table('visiting_ad')->where(['id' => $v_id])->update([
                'ad_end_on' => $end_date,
                'expire_status' => 0
            ]);
            return response()->json(['message' => 'Ad successfully added']);
        }
    }



    //     public function visiting_ad_edit(Request $request){
//         $visiting_ad = DB::table('visiting_ad')->where(['id'=>$request->id])->first();
//         return view('provider.edit_visiting_ad',compact('visiting_ad'));
//     }

    //     public function visiting_ad_edit1(Request $request){
//         dd($request->all());
//         $provider_id = auth()->guard('provider')->id();
//         $city = DB::table('cities')->where('id',$request->city)->first();
//         $state = DB::table('states')->where('id',$request->state)->first();

    //         $update_vis_ad = DB::table('visiting_ad')->where('id',$request->id)->update([
//             'donation_1' => json_encode($request->donation),
//             'schedule' => json_encode($request->schedule)
//         ]);

    //         if ($request->schedule[0]=="By These Dates") {
//             $update_calendar = DB::table('calendar_provider')->updateOrInsert(
//         ['visiting_ad_id' => $request->id],
//         [
//         'provider_id' => $provider_id,
//         'title' => $city->name . ',' . $state->name,
//         'start' => Carbon::parse($request->schedule[1])->format('Y-m-d'),
//         'end' => Carbon::parse($request->schedule[2])->addDays(1)->format('Y-m-d'),
//         'color' => '#' . dechex(rand(0, 16777215))
//         ]
//         );
//         }
//         else{
//             $calendar_provider = DB::table('calendar_provider')->where(['visiting_ad_id'=>$request->id])->delete();
//         }
//         return redirect()->route('provider.dashboard')->with('message','Update Successfully');
//     }

    //     public function visiting_ad_remove(Request $request){
//         $visiting_ad = DB::table('top10_placement')->where(['vis_id'=>$request->id])->delete();
//         $visiting_ad = DB::table('feature_ad')->where(['vis_id'=>$request->id])->delete();
//         $visiting_ad = DB::table('visiting_ad')->where(['id'=>$request->id])->delete();
//         $calendar_provider = DB::table('calendar_provider')->where(['visiting_ad_id'=>$request->id])->delete();
//         return back()->with('message','Delete Successfully');
//     }

    public function agent_manage()
    {
        $login_id = auth()->guard('agent')->id();
        $mail_folder = DB::table('provider_mail_manage')->where('agent_id', $login_id)->get();
        return view('agent.agent_manage', compact('mail_folder'));
    }

    public function provider_create_manage_folder(Request $request)
    {
        $login_id = auth()->guard('agent')->id();
        $folder_check = DB::table('provider_mail_manage')->where('agent_id', $login_id)->get();
        foreach ($folder_check as $key => $value) {
            if ($value->folder_name === $request->folder_name) {
                return response()->json([
                    'details' => '0'
                ]);
            }
        }
        // dd('ok');
        $mail_manage_folder = DB::table('provider_mail_manage')->insert(['agent_id' => $login_id, 'folder_name' => $request->folder_name, 'mails' => json_encode([])]);
        return response()->json([
            'details' => $request->folder_name
        ]);
    }

    public function provider_edit_manage_folder(Request $request)
    {
        // dd($request->all());
        $mail_manage_folder = DB::table('provider_mail_manage')->where('id', $request->id)->update(['folder_name' => $request->folder_name]);
        return redirect()->back();
    }

    public function provider_manage_remove(Request $request)
    {
        $mail_manage_folder = DB::table('provider_mail_manage')->where('id', $request->id)->delete();
        return redirect()->back();
    }

    public function provider_manage_remove_all()
    {
        $mail_manage_folder = DB::table('provider_mail_manage')->where('agent_id', auth()->guard('agent')->id())->delete();
        return redirect()->back();
    }

    //     public function provider_mails_move(Request $request)
//     {
//         dd($request->all());
//         if ($request->has('id') == true) {
//             $folder = DB::table('provider_mail_manage')->where(['id' => $request->id])->first();
//             if($request->folder_name=='inbox'){
//                 $arr3 = json_decode($folder->mails);
//                 foreach ($request->mails as $i) {
//                     $index = array_search($i, $arr3);
//                     unset($arr3[$index]);
//                 }
//                 $array = array_values($arr3);
//                 $update_status = ClientMail::whereIn('id', $request->mails)->update(['folder_status' => 0]);
//                 $folder_update = DB::table('provider_mail_manage')->where(['id' => $request->id])->update(['mails'=>json_encode($array)]);
//                 return response()->json([
//                     'data' => $request->folder_name
//                 ]);

    //             }
//             if ($request->id == $request->folder_name) {
//                 $arr3 = json_decode($folder->mails);
//                 $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode($arr3)]);
//                 $update_status = ClientMail::whereIn('id', $request->mails)->update(['folder_status' => 1]);
//                 return response()->json([
//                     'data' => $request->folder_name
//                 ]);
//             }
//             if ($folder != null) {
//                 $arr = json_decode($folder->mails);
//                 foreach ($request->mails as $i) {
//                     $index = array_search($i, $arr);
//                     unset($arr[$index]);
//                 }
//                 if (count($arr) == 0) {
//                     $array = null;
//                 } else {
//                     $array = json_encode(array_values($arr));
//                 }
//                 $exist_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->first();
//                 if ($exist_folder->mails == null) {
//                     $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode($request->mails)]);
//                 } else {
//                     $arr1 = json_decode($exist_folder->mails);
//                     $arr2 = array_merge($arr1, $request->mails);
//                     $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode($arr2)]);
//                 }
//                 $folder_update = DB::table('provider_mail_manage')->where(['id' => $request->id])->update(['mails' => $array]);
//                 $update_status = ClientMail::whereIn('id', $request->mails)->update(['folder_status' => 1]);
//                 return response()->json([
//                     'data' => $request->folder_name
//                 ]);
//             }
//         }


    //         $folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->first();
//         if ($folder != null) {
//             $arr = json_decode($folder->mails);
//             if ($arr == null) {
//                 $arr = $request->mails;
//             } else {
//                 foreach ($request->mails as $i) {
//                     $arr[] = $i;
//                 }
//             }
//             $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $folder->id])->update(['mails' => json_encode($arr)]);
//             $update_status = DB::table('client_mails')->whereIn('id', $request->mails)->update(['folder_status' => 1]);
//             return response()->json([
//                 'data' => $request->folder_name
//             ]);
//         }
//     }
    public function forword_to_mail_provider(Request $request)
    {
        // dd($request->all());
        $agent = Agent::find($request->a_id);
        $client = Client::find($request->c_id);
        $provider = Provider::find($request->p_id);
        switch ($request->type) {
            case "Appointment Request":
                $data = ['p_id' => $provider->id, 'c_id' => $client->id, 'mails' => $request->mail_id];
                Mail::send(['text' => 'a-p-forword-appointment-request-provider-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($provider->email)->subject('Appointment Request');
                    $message->from($client->email, $client->fname2 . '(AC' . $client->id . ')');
                });
                return response()->json(['data' => 'Mail Send Successfully']);
                break;
            case "Pre-Screening":
                if ($request->sender_id == 'provider') {
                    $data = ['p_id' => $provider->id, 'c_id' => $client->id, 'mails' => $request->mail_id];
                    Mail::send(['text' => 'a-p-forword-pre-screening-client-mail'], $data, function ($message) use ($provider, $client) {
                        $message->to($provider->email)->subject('Pre-Screening');
                        $message->from($client->email, $client->fname2 . '(AC' . $client->id . ')');
                    });
                } else {
                    $data = ['a_id' => $agent->id, 'c_id' => $client->id, 'mails' => $request->mail_id];
                    Mail::send(['text' => 'agent-p-forword-pre-screening-client-mail'], $data, function ($message) use ($agent, $client) {
                        $message->to($agent->agency_email)->subject('Pre-Screening');
                        $message->from($client->email, $client->fname2 . '(AC' . $client->id . ')');
                    });

                }
                return response()->json(['data' => 'Mail Send Successfully']);
                break;

            case "Private Message":
                if ($request->sender_id == 'provider') {
                    $data = ['p_id' => $provider->id, 'c_id' => $client->id, 'mails' => $request->mail_id];
                    Mail::send(['text' => 'a-p-forword-private-message-client-mail'], $data, function ($message) use ($provider, $client) {
                        $message->to($provider->email)->subject('Private Message');
                        $message->from($client->email, $client->fname2 . '(AC' . $client->id . ')');
                    });
                } else {
                    $data = ['a_id' => $agent->id, 'c_id' => $client->id, 'mails' => $request->mail_id];
                    Mail::send(['text' => 'agent-a-p-forword-private-message-client-mail'], $data, function ($message) use ($agent, $client) {
                        $message->to($agent->agency_email)->subject('Private Message');
                        $message->from($client->email, $client->fname2 . '(AC' . $client->id . ')');
                    });
                }
                return response()->json(['data' => 'Mail Send Successfully']);
                break;
            case "Agent Private message":
                // dd('ok');
                $data = ['a_id' => $agent->id, 'p_id' => $provider->id, 'mails' => $request->mail_id];
                Mail::send(['text' => 'agent-p-forword-private-message-client-mail'], $data, function ($message) use ($provider, $agent) {
                    $message->to($agent->agency_email)->subject('Private Message');
                    $message->from($provider->email, $provider->fname2 . '(AC' . $provider->id . ')');
                });
                return response()->json(['data' => 'Mail Send Successfully']);
                break;

            case "fAgent Private message":
                // dd('ok');
                $data = ['a_id' => $agent->id, 'p_id' => $provider->id, 'mails' => $request->mail_id];
                Mail::send(['text' => 'fagent-p-forword-private-message-client-mail'], $data, function ($message) use ($provider, $agent) {
                    $message->to($provider->email)->subject('Private Message');
                    $message->from($agent->agency_email, $agent->agency_name . '(AC' . $agent->id . ')');
                });
                return response()->json(['data' => 'Mail Send Successfully']);
                break;

            case "Agent to Agent Private message":
                // dd('ok');
                $f_agent = Agent::find($request->f_a_id);
                $data = ['a_id' => $agent->id, 'f_a_id' => $f_agent->id, 'mails' => $request->mail_id];
                Mail::send(['text' => 'forword-private-message-agent-agent-mail'], $data, function ($message) use ($f_agent, $agent) {
                    $message->to($agent->agency_email)->subject('Private Message');
                    $message->from($f_agent->agency_email, $f_agent->agency_name . '(AC' . $f_agent->id . ')');
                });
                return response()->json(['data' => 'Mail Send Successfully']);
                break;

            case "Provider Private Message":
                dd('its not complete');
                Mail::send(['text' => 'a-p-forword-provider-private-message-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($provider->agency_email)->subject('Private Message');
                    $message->from($client->email, $client->fname2 . '(AC' . $client->id . ')');
                });
                return response()->json(['data' => 'Mail Send Successfully']);
                break;

            default:
                Mail::send(['text' => 'a-p-forword-request-okay-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($provider->agency_email)->subject('Request Okay');
                    $message->from($client->email, $client->fname2 . ' (AC' . $client->id . ')');
                });
                return response()->json(['data' => 'Mail Send Successfully']);
        }


    }
    //    public function edit_mail_notes(Request $request){
//         $notes=DB::table('provider_notes')->where(['id'=>$request->id])->update(['note'=>$request->notes]);
//         return back();
//    }
}
