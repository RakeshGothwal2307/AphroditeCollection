<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use GuzzleHttp\Client;
use App\Models\{Provider, City, State, Agent};
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ActiveProvider extends Command
{
    protected $signature = 'active:provider';
    protected $description = 'Automatically submit a form';
    public function handle()
    {
        
        $activeAds = Provider::all();
        foreach ($activeAds as $i) {
            if ($i->agent_id != null) {
                $points = DB::table('agent_points_table')->where(['agent_id' => $i->agent_id])->first();
                $city = City::where(['id' => $i->city])->first();
                $state = State::where(['id' => $i->state])->first();
                $agent = Agent::where(['id' => $i->agent_id])->first();
                $data = ['date' => $i->visibility_ad_date, 'name' => $i->listing, 'id' => $i->id, 'a_name' => $agent->agency_name, 'city' => $city->name, 'state' => $state->name, 'points' => $points->points];
                if ((Carbon::parse($i->visibility_ad_date)->format('Y-m-d') < Carbon::now()->setTimezone($i->time_zone)->format('Y-m-d')) && ($i->visibility_ad == '0') && ($i->agent_id != null)) {

                    if ($points->points < 10) {
                        Mail::send(['text' => 'agent-provider-account-expire'], $data, function ($message) use ($agent) {
                            $message->to($agent->agency_email)->subject('account expired');
                            $message->from('admin@gmail.com', 'Aphrodite Collection');
                        });
                        $client = Provider::where('id', $i->id)->update(['visibility_ad' => 1, 'visibility_ad_status' => 1]);
                        $visiting = DB::table('visiting_ad')->where('provider_id',$i->id)->update(['visibility_ad'=>1]);
                    } else {

                        Mail::send(['text' => 'agent-provider-account-renew'], $data, function ($message) use ($agent) {
                            $message->to($agent->agency_email)->subject('account extended');
                            $message->from('admin@gmail.com', 'Aphrodite Collection');
                        });
                        $client = Provider::where('id', $i->id)->update(['visibility_ad_date' => Carbon::now()->addMonths(1), 'visibility_ad_status' => 0]);
                        $visiting = DB::table('visiting_ad')->where('provider_id',$i->id)->update(['visibility_ad'=>0]);
                        $insert_points = DB::table('agent_points_history')->insert(
                            [
                                'agent_id' => $i->agent_id,
                                'total_points' => $points->points - 10,
                                'description' => 'The Listing for ' . $i->listing . ' (AC' . $i->id . ') has been renewed for another month.',
                                'deducted' => 10
                            ]
                        );
                        $update_points = DB::table('agent_points_table')->where(['agent_id' => $i->agent_id])
                            ->update(['points' => $points->points - 10]);
                    }
                }
                // else{
                //     $client = Provider::where('id', $i->id)->update(['visibility_ad' => 1]);
                // }

                if ((Carbon::parse($i->visibility_ad_date)->subDays(1)->format('Y-m-d H:i:s') <= Carbon::now()->setTimezone($i->time_zone)->format('Y-m-d H:i:s')) && ($i->visibility_ad_status == 0)) {
                    Mail::send(['text' => 'agent-provider-account-expire-before'], $data, function ($message) use ($agent) {
                        $message->to($agent->agency_email)->subject('reminder renewal');
                        $message->from('admin@gmail.com', 'Aphrodite Collection');
                    });

                    $client = Provider::where('id', $i->id)->update(['visibility_ad_status' => 1]);
                }
            }
        }
    }
}
