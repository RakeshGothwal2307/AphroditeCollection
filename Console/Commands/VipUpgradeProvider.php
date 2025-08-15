<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
// use GuzzleHttp\Client;
use App\Models\{Client, Provider, Agent, Upgrade_Pricing};
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;

class VipUpgradeProvider extends Command
{
    protected $signature = 'vipupgrade:provider';
    protected $description = 'Automatically submit a form';
    public function handle()
    {
        $vip = Provider::all();
        // $data = array('name' => "cron successfull");
        //         Mail::send(['text' => 'mail'], $data, function ($message) {
        //             $message->to('rakeshgothwal2307@gmail.com', 'Tutorials Point')->subject('Basic Testing Mail for payment');
        //             $message->from('ayushgupta15.dev@gmail.com', 'Test Payment');
        //         });
        foreach ($vip as $i) {
            if ((Carbon::parse($i->vip_upgrade)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->vip_auto_renew == 'off')) {
                $client = Provider::where('id', $i->id)->update(['vip_upgrade' => NULL, 'vip_auto_renew' => 'off']);
            }

            if ((Carbon::parse($i->vip_upgrade)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->vip_auto_renew == 'on')) {
                $upgrade = Upgrade_Pricing::where(['city' => $i->city])->first();
                if ($upgrade != null) {
                    $price = Upgrade_Pricing::where(['city' => $i->city])->first();
                } else {
                    $price = DB::table('other_upgrades_pricing')->first();
                }

                if ($i->agent_id == null) {
                    $points = DB::table('points_table')->where('provider_id', $i->id)->first();
                    if ($points->points < $price->premium) {
                        $client = Provider::where('id', $i->id)->update(['vip_upgrade' => NULL, 'vip_auto_renew' => 'off']);
                    } else {
                        Provider::where('id', $i->id)->update(['vip_upgrade' => Carbon::now()->addMonths(1)]);

                        $insert_points = DB::table('points_history')->insert(
                            [
                                'provider_id' => $i->id,
                                'total_points' => $points->points - $price->premium,
                                'description' => $price->premium . ' points deducted to Vip Upgrade',
                                'deducted' => $price->premium
                            ]
                        );
                        $update_points = DB::table('points_table')->where(['provider_id' => $i->id])
                            ->update(['points' => $points->points - $price->premium]);
                    }
                } else {
                    $points = DB::table('agent_points_table')->where('agent_id', $i->agent_id)->first();
                    if ($points->points < $price->premium) {
                        $client = Provider::where('id', $i->id)->update(['vip_upgrade' => NULL, 'vip_auto_renew' => 'off']);
                    } else {
                        Provider::where('id', $i->id)->update(['vip_upgrade' => Carbon::now()->addMonths(1)]);

                        $insert_points = DB::table('agent_points_history')->insert(
                            [
                                'agent_id' => $i->agent_id,
                                'total_points' => $points->points - $price->premium,
                                'description' => $price->premium . ' points deducted to Vip Upgrade ( ' . $i->listing . ' AC' . $i->id . ' )',
                                'deducted' => $price->premium
                            ]
                        );
                        $update_points = DB::table('agent_points_table')->where(['agent_id' => $i->agent_id])
                            ->update(['points' => $points->points - $price->premium]);
                    }
                }
            }
        }




        $a_vip = Agent::all();
        foreach ($a_vip as $i) {

            if ((Carbon::parse($i->vip_upgrade)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->vip_auto_renew == 'off')) {
                $client = Agent::where('id', $i->id)->update(['vip_upgrade' => NULL, 'vip_auto_renew' => 'off']);
            }

            if ((Carbon::parse($i->vip_upgrade)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->vip_auto_renew == 'on')) {
                $upgrade = Upgrade_Pricing::where(['city' => $i->city])->first();
                if ($upgrade != null) {
                    $price = Upgrade_Pricing::where(['city' => $i->city])->first();
                } else {
                    $price = DB::table('other_upgrades_pricing')->first();
                }
                $points = DB::table('agent_points_table')->where('agent_id', $i->id)->first();
                if ($points->points < $price->premium) {
                    $client = Agent::where('id', $i->id)->update(['vip_upgrade' => NULL, 'vip_auto_renew' => 'off']);
                } else {
                    Agent::where('id', $i->id)->update(['vip_upgrade' => Carbon::now()->addMonths(1)]);

                    $insert_points = DB::table('agent_points_history')->insert(
                        [
                            'agent_id' => $i->id,
                            'total_points' => $points->points - $price->premium,
                            'description' => $price->premium . ' points deducted to Vip Upgrade',
                            'deducted' => $price->premium
                        ]
                    );
                    $update_points = DB::table('agent_points_table')->where(['agent_id' => $i->id])
                        ->update(['points' => $points->points - $price->premium]);
                }
            }
        }
    }
}
