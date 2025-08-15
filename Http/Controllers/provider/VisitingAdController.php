<?php

namespace App\Http\Controllers\provider;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Session;


use App\Models\{Provider, Client, Visiting,Agent};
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
        $login_id = auth()->guard('provider')->id();
        $data2 = Provider::find($login_id);
        $total_points = DB::table('points_table')->where(['provider_id' => $login_id])->first();
        $profile = DB::table('upload_images')->where(['provider_id' => $login_id])->first();
        $gif_upgrade = DB::table('animated_gif')->where(['provider_id' => $login_id])->first();
        $visiting_ad = Visiting::where('provider_id', $login_id)->with('v_top_10', 'v_feature_ad', 'v_city', 'v_state', 'total_v_feature_ad', 'total_v_top_10', 'v_upgrade_price')->get();
        $total_gif_img = DB::table('gifimages')->get();
        $other_price = DB::table('other_upgrades_pricing')->first();

        return view('provider.create_new_visiting_ad', compact('data2', 'total_points', 'visiting_ad', 'profile', 'gif_upgrade', 'total_gif_img', 'other_price'));

    }

    public function visiting_ad_show()
    {
        $login_id = auth()->guard('provider')->id();
        $data2 = Provider::find($login_id);
        $total_points = DB::table('points_table')->where(['provider_id' => $login_id])->first();
        $profile = DB::table('upload_images')->where(['provider_id' => $login_id])->first();
        $gif_upgrade = DB::table('animated_gif')->where(['provider_id' => $login_id])->first();
        $visiting_ad = Visiting::where('provider_id', $login_id)->with('v_top_10', 'v_feature_ad', 'v_city', 'v_state', 'total_v_feature_ad', 'total_v_top_10', 'v_upgrade_price')->get();
        $total_gif_img = DB::table('gifimages')->get();
        $other_price = DB::table('other_upgrades_pricing')->first();

        return view('provider.visiting-ad-show', compact('data2', 'total_points', 'visiting_ad', 'profile', 'gif_upgrade', 'total_gif_img', 'other_price'));

    }

    public function visiting_ad_edit(Request $request)
    {
        $visiting_ad = DB::table('visiting_ad')->where(['id' => $request->id])->first();
        return view('provider.edit_visiting_ad', compact('visiting_ad'));
    }

    public function visiting_ad_edit1(Request $request)
    {
        // dd($request->all());
        $provider_id = auth()->guard('provider')->id();
        $city = DB::table('cities')->where('id', $request->city)->first();
        $state = DB::table('states')->where('id', $request->state)->first();

        $update_vis_ad = DB::table('visiting_ad')->where('id', $request->id)->update([
            'donation_1' => json_encode($request->donation),
            'schedule' => json_encode($request->schedule)
        ]);

        if ($request->schedule[0] == "By These Dates") {
            $update_calendar = DB::table('calendar_provider')->updateOrInsert(
                ['visiting_ad_id' => $request->id],
                [
                    'provider_id' => $provider_id,
                    'title' => $city->name . ',' . $state->name,
                    'start' => Carbon::parse($request->schedule[1])->format('Y-m-d'),
                    'end' => Carbon::parse($request->schedule[2])->addDays(1)->format('Y-m-d'),
                    'color' => '#' . dechex(rand(0, 16777215))
                ]
            );
        } else {
            $calendar_provider = DB::table('calendar_provider')->where(['visiting_ad_id' => $request->id])->delete();
        }
        return redirect()->route('provider.dashboard')->with('message', 'Update Successfully');
    }

    public function visiting_ad_remove(Request $request)
    {
        $visiting_ad = DB::table('top10_placement')->where(['vis_id' => $request->id])->delete();
        $visiting_ad = DB::table('feature_ad')->where(['vis_id' => $request->id])->delete();
        $visiting_ad = DB::table('visiting_ad')->where(['id' => $request->id])->delete();
        $calendar_provider = DB::table('calendar_provider')->where(['visiting_ad_id' => $request->id])->delete();
        return back()->with('message', 'Delete Successfully');
    }

    public function provider_manage()
    {
        $login_id = auth()->guard('provider')->id();
        $mail_folder = DB::table('provider_mail_manage')->where('provider_id', $login_id)->get();
        return view('provider.provider_manage', compact('mail_folder'));
    }

    public function provider_create_manage_folder(Request $request)
    {
        $login_id = auth()->guard('provider')->id();
        $folder_check = DB::table('provider_mail_manage')->where('provider_id', $login_id)->get();
        foreach ($folder_check as $key => $value) {
            if ($value->folder_name === $request->folder_name) {
                return response()->json([
                    'details' => '0'
                ]);
            }
        }
        $mail_manage_folder = DB::table('provider_mail_manage')->insert(['provider_id' => $login_id, 'folder_name' => $request->folder_name,'mails'=>json_encode([])]);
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
        $mail_manage_folder = DB::table('provider_mail_manage')->where('provider_id', auth()->guard('provider')->id())->delete();
        return redirect()->back();
    }

    public function provider_mails_move(Request $request)
    {
        // dd($request->all());
        if ($request->has('id') == true) {
            $folder = DB::table('provider_mail_manage')->where(['id' => $request->id])->first();
            if ($request->folder_name == 'inbox') {
                $arr3 = json_decode($folder->mails);
                foreach ($request->mails as $i) {
                    $index = array_search($i, $arr3);
                    unset($arr3[$index]);
                }
                $array = array_values($arr3);
                $update_status = ClientMail::whereIn('id', $request->mails)->update(['folder_status' => 0]);
                $folder_update = DB::table('provider_mail_manage')->where(['id' => $request->id])->update(['mails' => json_encode($array)]);
                return response()->json([
                    'data' => $request->folder_name
                ]);

            }
            if ($request->id == $request->folder_name) {
                $arr3 = json_decode($folder->mails);
                $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode($arr3)]);
                $update_status = ClientMail::whereIn('id', $request->mails)->update(['folder_status' => 1]);
                return response()->json([
                    'data' => $request->folder_name
                ]);
            }
            if ($folder != null) {
                $arr = json_decode($folder->mails);
                foreach ($request->mails as $i) {
                    $index = array_search($i, $arr);
                    unset($arr[$index]);
                }
                if (count($arr) == 0) {
                    $array = null;
                } else {
                    $array = json_encode(array_values($arr));
                }
                $exist_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->first();
                if ($exist_folder->mails == null) {
                    $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode($request->mails)]);
                } else {
                    $arr1 = json_decode($exist_folder->mails);
                    $arr2 = array_merge($arr1, $request->mails);
                    $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->update(['mails' => json_encode($arr2)]);
                }
                $folder_update = DB::table('provider_mail_manage')->where(['id' => $request->id])->update(['mails' => $array]);
                $update_status = ClientMail::whereIn('id', $request->mails)->update(['folder_status' => 1]);
                return response()->json([
                    'data' => $request->folder_name
                ]);
            }
        }


        $folder = DB::table('provider_mail_manage')->where(['id' => $request->folder_name])->first();
        if ($folder != null) {
            $arr = json_decode($folder->mails);
            if ($arr == null) {
                $arr = $request->mails;
            } else {
                foreach ($request->mails as $i) {
                    $arr[] = $i;
                }
            }
            $mail_manage_folder = DB::table('provider_mail_manage')->where(['id' => $folder->id])->update(['mails' => json_encode($arr)]);
            $update_status = DB::table('client_mails')->whereIn('id', $request->mails)->update(['folder_status' => 1]);
            return response()->json([
                'data' => $request->folder_name
            ]);
        }
    }
    public function forword_to_mail_provider(Request $request)
    {
        // dd($request->all());
        $provider = Provider::find($request->p_id);
        $client = Client::find($request->c_id);
        $agent = Agent::find($request->a_id);
        switch ($request->type) {
            case "Appointment Request":
                $data = ['p_id' => $provider->id, 'c_id' => $client->id, 'mails' => $request->mail_id];
                Mail::send(['text' => 'p-forword-appointment-request-provider-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($provider->email)->subject('Appointment Request');
                    $message->from($client->email, $client->fname2 . '(AC' . $client->id . ')');
                });
                return response()->json(['data' => 'Mail Send Successfully']);
                break;
            case "Pre-Screening":
                $data = ['p_id' => $provider->id, 'c_id' => $client->id, 'mails' => $request->mail_id];
                Mail::send(['text' => 'p-forword-pre-screening-client-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($provider->email)->subject('Pre-Screening');
                    $message->from($client->email, $client->fname2 . '(AC' . $client->id . ')');
                });
                return response()->json(['data' => 'Mail Send Successfully']);
                break;

            case "Private Message":
                $data = ['p_id' => $provider->id, 'c_id' => $client->id, 'mails' => $request->mail_id];
                Mail::send(['text' => 'p-forword-private-message-client-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($provider->email)->subject('Private Message');
                    $message->from($client->email, $client->fname2 . '(AC' . $client->id . ')');
                });
                return response()->json(['data' => 'Mail Send Successfully']);
                break;

            case "Agent Private message":
                $data = ['p_id' => $provider->id, 'a_id' => $agent->id, 'mails' => $request->mail_id];
                
                Mail::send(['text' => 'agent-p-forword-private-message-client-mail'], $data, function ($message) use ($provider, $agent) {
                    $message->to($provider->email)->subject('Private Message');
                    $message->from($agent->agency_email, $agent->agency_name . '(AC' . $agent->id . ')');
                });
                return response()->json(['data' => 'Mail Send Successfully']);
                break;

            case "Provider Private Message":
                $data = ['p_id' => $provider->id, 'c_id' => $client->id, 'mails' => $request->mail_id];
                Mail::send(['text' => 'p-forword-provider-private-message-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($provider->email)->subject('Private Message');
                    $message->from($client->email, $client->fname2 . '(AC' . $client->id . ')');
                });
                return response()->json(['data' => 'Mail Send Successfully']);
                break;

            default:
                $data = ['p_id' => $provider->id, 'c_id' => $client->id, 'mails' => $request->mail_id];
                Mail::send(['text' => 'p-forword-request-okay-mail'], $data, function ($message) use ($provider, $client) {
                    $message->to($provider->email)->subject('Request Okay');
                    $message->from($client->email, $client->fname2 . ' (AC' . $client->id . ')');
                });
                return response()->json(['data' => 'Mail Send Successfully']);
        }


    }
    public function edit_mail_notes(Request $request)
    {
        $notes = DB::table('provider_notes')->where(['id' => $request->id])->update(['note' => $request->notes]);
        return back();
    }
}
