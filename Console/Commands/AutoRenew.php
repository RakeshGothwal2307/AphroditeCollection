<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use GuzzleHttp\Client;
use App\Models\{Featured, Top10, AnimatedGif, Gif, Upgrade_Pricing, City, Provider, Agent};
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;

class AutoRenew extends Command
{
    protected $signature = 'auto:renew';
    protected $description = 'Automatically submit a form';
    public function handle()
    {
        // $data = array('name' => "cron successfull1");
        // Mail::send(['text' => 'mail'], $data, function ($message) {
        //     $message->to('nbtr420@gmail.com', 'Tutorials Point')->subject('Basic Testing Mail for payment1');
        //     $message->from('ayushgupta15.dev@gmail.com', 'Test Payment');
        // });
        $featured = Featured::all();
        foreach ($featured as $i) {
            if ($i->type == 'provider') {
                if ($i->agent_id == NULL) {

                    $provider = Provider::find($i->provider_id);
                    $city = City::find($i->city);
                    if ((Carbon::parse($i->ad_end_on)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew == 'off')) {
                        $data = array('type' => "Featured Ad", 'ad_end_on' => Carbon::parse($i->ad_end_on)->format('Y-m-d'), 'listing' => $provider->listing, 'city' => $city->name);
                        Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($provider) {
                            $message->to($provider->email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                            $message->from('admin@gmail.com', 'Aphrodite Collection');
                        });
                        $client = Featured::find($i->id)->delete();
                    }

                    if ((Carbon::parse($i->ad_end_on)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew == 'on')) {

                        $points = DB::table('points_table')->where('provider_id', $i->provider_id)->first();

                        if ($points->points < $i->points) {
                            $data = array('type' => "Featured Ad", 'ad_end_on' => Carbon::parse($i->ad_end_on)->format('M d, Y'), 'listing' => $provider->listing, 'city' => $city->name);
                            Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($provider) {
                                $message->to($provider->email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                                $message->from('admin@gmail.com', 'Aphrodite Collection');
                            });
                            $client = Featured::find($i->id)->delete();
                        } else {
                            $renew_on = Featured::find($i->id);
                            $renew_on->ad_end_on = Carbon::now()->addMonths(1);
                            $renew_on->created_at = Carbon::now()->addMonths(1);
                            $renew_on->updated_at = Carbon::now()->addMonths(1);
                            $renew_on->update();

                            $insert_points = DB::table('points_history')->insert(
                                [
                                    'provider_id' => $i->provider_id,
                                    'total_points' => $points->points - $i->points,
                                    'description' => $i->points . ' points used to purchase Featured ad Upgrade',
                                    'deducted' => $i->points,
                                    'city' => $i->city,
                                    'state' => $i->state
                                ]
                            );
                            $update_points = DB::table('points_table')->where(['provider_id' => $i->provider_id])
                                ->update(['points' => $points->points - $i->points]);
                        }
                    }
                }

                if ($i->agent_id != null) {

                    $provider = Provider::find($i->provider_id);
                    $city = City::find($i->city);
                    if ((Carbon::parse($i->ad_end_on)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew == 'off')) {
                        $data = array('type' => "Featured Ad", 'ad_end_on' => Carbon::parse($i->ad_end_on)->format('Y-m-d'), 'listing' => $provider->listing, 'city' => $city->name);
                        Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($provider) {
                            $message->to($provider->email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                            $message->from('admin@gmail.com', 'Aphrodite Collection');
                        });
                        $client = Featured::find($i->id)->delete();
                    }

                    if ((Carbon::parse($i->ad_end_on)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew == 'on')) {

                        $points = DB::table('agent_points_table')->where('agent_id', $i->agent_id)->first();

                        if ($points->points < $i->points) {
                            $data = array('type' => "Featured Ad", 'ad_end_on' => Carbon::parse($i->ad_end_on)->format('M d, Y'), 'listing' => $provider->listing, 'city' => $city->name);
                            Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($provider) {
                                $message->to($provider->email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                                $message->from('admin@gmail.com', 'Aphrodite Collection');
                            });
                            $client = Featured::find($i->id)->delete();
                        } else {
                            $renew_on = Featured::find($i->id);
                            $renew_on->ad_end_on = Carbon::now()->addMonths(1);
                            $renew_on->created_at = Carbon::now()->addMonths(1);
                            $renew_on->updated_at = Carbon::now()->addMonths(1);
                            $renew_on->update();

                            $insert_points = DB::table('agent_points_history')->insert(
                                [
                                    'agent_id' => $i->agent_id,
                                    'total_points' => $points->points - $i->points,
                                    'description' => $i->points . ' points used to purchase Featured ad Upgrade',
                                    'deducted' => $i->points,
                                    'city' => $i->city,
                                    'state' => $i->state
                                ]
                            );
                            $update_points = DB::table('agent_points_table')->where(['agent_id' => $i->agent_id])
                                ->update(['points' => $points->points - $i->points]);
                        }
                    }
                }
            }
            if ($i->type == 'agent') {
                $agent = Agent::find($i->agent_id);
                $city = City::find($i->city);
                if ((Carbon::parse($i->ad_end_on)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew == 'off')) {
                    $data = array('type' => "Featured Ad", 'ad_end_on' => Carbon::parse($i->ad_end_on)->format('Y-m-d'), 'listing' => $agent->agency_name, 'city' => $city->name);
                    Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($agent) {
                        $message->to($agent->agency_email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                        $message->from('admin@gmail.com', 'Aphrodite Collection');
                    });
                    $client = Featured::find($i->id)->delete();
                }

                if ((Carbon::parse($i->ad_end_on)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew == 'on')) {

                    $points = DB::table('agent_points_table')->where('agent_id', $i->agent_id)->first();

                    if ($points->points < $i->points) {
                        $data = array('type' => "Featured Ad", 'ad_end_on' => Carbon::parse($i->ad_end_on)->format('M d, Y'), 'listing' => $agent->agency_name, 'city' => $city->name);
                        Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($agent) {
                            $message->to($agent->agency_email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                            $message->from('admin@gmail.com', 'Aphrodite Collection');
                        });
                        $client = Featured::find($i->id)->delete();
                    } else {
                        $renew_on = Featured::find($i->id);
                        $renew_on->ad_end_on = Carbon::now()->addMonths(1);
                        $renew_on->created_at = Carbon::now()->addMonths(1);
                        $renew_on->updated_at = Carbon::now()->addMonths(1);
                        $renew_on->update();

                        $insert_points = DB::table('agent_points_history')->insert(
                            [
                                'agent_id' => $i->agent_id,
                                'total_points' => $points->points - $i->points,
                                'description' => $i->points . ' points used to purchase Featured ad Upgrade',
                                'deducted' => $i->points,
                                'city' => $i->city,
                                'state' => $i->state
                            ]
                        );
                        $update_points = DB::table('agent_points_table')->where(['agent_id' => $i->agent_id])
                            ->update(['points' => $points->points - $i->points]);
                    }
                }
            }
        }


        $top10 = Top10::all();
        foreach ($top10 as $i) {
            if ($i->type == 'provider') {
                if ($i->agent_id == NULL) {
                    $provider = Provider::find($i->provider_id);
                    $city = City::find($i->city);
                    if ((Carbon::parse($i->ad_end_on)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew == 'off')) {
                        $data = array('type' => "Top 10 Placement", 'ad_end_on' => Carbon::parse($i->ad_end_on)->format('M d, Y'), 'listing' => $provider->listing, 'city' => $city->name);
                        Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($provider) {
                            $message->to($provider->email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                            $message->from('admin@gmail.com', 'Aphrodite Collection');
                        });
                        $client = Top10::find($i->id)->delete();
                    }

                    if ((Carbon::parse($i->ad_end_on)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew == 'on')) {

                        $points = DB::table('points_table')->where('provider_id', $i->provider_id)->first();

                        if ($points->points < $i->points) {
                            $data = array('type' => "Top 10 Placement", 'ad_end_on' => Carbon::parse($i->ad_end_on)->format('M d, Y'), 'listing' => $provider->listing, 'city' => $city->name);
                            Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($provider) {
                                $message->to($provider->email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                                $message->from('admin@gmail.com', 'Aphrodite Collection');
                            });
                            $client = Top10::find($i->id)->delete();
                        } else {
                            $renew_on = Top10::find($i->id);
                            $renew_on->ad_end_on = Carbon::now()->addMonths(1);
                            $renew_on->created_at = Carbon::now()->addMonths(1);
                            $renew_on->updated_at = Carbon::now()->addMonths(1);

                            $renew_on->update();

                            $insert_points = DB::table('points_history')->insert(
                                [
                                    'provider_id' => $i->provider_id,
                                    'total_points' => $points->points - $i->points,
                                    'description' => $i->points . ' points used to purchase Top 10 Placement Upgrade',
                                    'deducted' => $i->points,
                                    'city' => $i->city,
                                    'state' => $i->state
                                ]
                            );
                            $update_points = DB::table('points_table')->where(['provider_id' => $i->provider_id])
                                ->update(['points' => $points->points - $i->points]);
                        }
                    }
                }
                if ($i->agent_id != null) {
                    $provider = Provider::find($i->provider_id);
                    $agent = Agent::find($i->agent_id);
                    $city = City::find($i->city);
                    if ((Carbon::parse($i->ad_end_on)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew == 'off')) {
                        $data = array('type' => "Top 10 Placement", 'ad_end_on' => Carbon::parse($i->ad_end_on)->format('M d, Y'), 'listing' => $provider->listing, 'city' => $city->name);
                        Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($provider) {
                            $message->to($provider->email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                            $message->from('admin@gmail.com', 'Aphrodite Collection');
                        });
                        $client = Top10::find($i->id)->delete();
                    }

                    if ((Carbon::parse($i->ad_end_on)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew == 'on')) {

                        $points = DB::table('agent_points_table')->where('agent_id', $i->agent_id)->first();

                        if ($points->points < $i->points) {
                            $data = array('type' => "Top 10 Placement", 'ad_end_on' => Carbon::parse($i->ad_end_on)->format('M d, Y'), 'listing' => $provider->listing, 'city' => $city->name);
                            Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($provider) {
                                $message->to($provider->email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                                $message->from('admin@gmail.com', 'Aphrodite Collection');
                            });
                            $client = Top10::find($i->id)->delete();
                        } else {
                            $renew_on = Top10::find($i->id);
                            $renew_on->ad_end_on = Carbon::now()->addMonths(1);
                            $renew_on->created_at = Carbon::now()->addMonths(1);
                            $renew_on->updated_at = Carbon::now()->addMonths(1);

                            $renew_on->update();

                            $insert_points = DB::table('agent_points_history')->insert(
                                [
                                    'agent_id' => $i->agent_id,
                                    'total_points' => $points->points - $i->points,
                                    'description' => $i->points . ' points used to purchase Top 10 Placement Upgrade( ' . $provider->listing . ' AC' . $provider->id . ' )',
                                    'deducted' => $i->points,
                                    'city' => $i->city,
                                    'state' => $i->state
                                ]
                            );
                            $update_points = DB::table('agent_points_table')->where(['agent_id' => $i->agent_id])
                                ->update(['points' => $points->points - $i->points]);
                        }
                    }
                }
            }
            if ($i->type == 'agent') {
                $agent = Agent::find($i->agent_id);
                $city = City::find($i->city);
                if ((Carbon::parse($i->ad_end_on)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew == 'off')) {
                    $data = array('type' => "Top 10 Placement", 'ad_end_on' => Carbon::parse($i->ad_end_on)->format('M d, Y'), 'listing' => $agent->agency_name, 'city' => $city->name);
                    Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($agent) {
                        $message->to($agent->agency_email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                        $message->from('admin@gmail.com', 'Aphrodite Collection');
                    });
                    $client = Top10::find($i->id)->delete();
                }

                if ((Carbon::parse($i->ad_end_on)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew == 'on')) {

                    $points = DB::table('agent_points_table')->where('agent_id', $i->agent_id)->first();

                    if ($points->points < $i->points) {
                        $data = array('type' => "Top 10 Placement", 'ad_end_on' => Carbon::parse($i->ad_end_on)->format('M d, Y'), 'listing' => $agent->agency_name, 'city' => $city->name);
                        Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($agent) {
                            $message->to($agent->agency_email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                            $message->from('admin@gmail.com', 'Aphrodite Collection');
                        });
                        $client = Top10::find($i->id)->delete();
                    } else {
                        $renew_on = Top10::find($i->id);
                        $renew_on->ad_end_on = Carbon::now()->addMonths(1);
                        $renew_on->created_at = Carbon::now()->addMonths(1);
                        $renew_on->updated_at = Carbon::now()->addMonths(1);

                        $renew_on->update();

                        $insert_points = DB::table('agent_points_history')->insert(
                            [
                                'agent_id' => $i->agent_id,
                                'total_points' => $points->points - $i->points,
                                'description' => $i->points . ' points used to purchase Top 10 Placement Upgrade.',
                                'deducted' => $i->points,
                                'city' => $i->city,
                                'state' => $i->state
                            ]
                        );
                        $update_points = DB::table('agent_points_table')->where(['agent_id' => $i->agent_id])
                            ->update(['points' => $points->points - $i->points]);
                    }
                }
            }
        }



        // ============================= 1 month animated gif renew ===============

        $gif = AnimatedGif::all();
        foreach ($gif as $i) {

            if ($i->type == 'provider') {
                if ($i->agent_id == NULL) {

                    $points = DB::table('points_table')->where('provider_id', $i->provider_id)->first();
                    $data2 = Provider::find($i->provider_id);
                    $city = City::find($data2->city);
                    $upgrade = Upgrade_Pricing::where(['city' => $city->id])->first();
                    if ($upgrade != null) {
                        $price = Upgrade_Pricing::where(['city' => $city->id])->first();
                    } else {
                        $price = DB::table('other_upgrades_pricing')->first();
                    }

                    if ((Carbon::parse($i->last_approval_date)->addMonths(1)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew_on_off == 'off')) {
                        $data = array('type' => "Animated Gif", 'ad_end_on' => Carbon::parse($i->last_approval_date)->format('M d, Y'), 'listing' => $data2->listing, 'city' => $city->name);
                        Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($data2) {
                            $message->to($data2->email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                            $message->from('admin@gmail.com', 'Aphrodite Collection');
                        });
                        $client = AnimatedGif::find($i->id)->delete();
                        $gif = Gif::where('provider_id', $i->provider_id)->delete();
                    }

                    if ((Carbon::parse($i->last_approval_date)->addMonths(1)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew_on_off == 'on')) {
                        if ($points->points < $price->animated_gif_cost) {
                            $data = array('type' => "Animated Gif", 'ad_end_on' => Carbon::parse($i->last_approval_date)->format('M d, Y'), 'listing' => $data2->listing, 'city' => $city->name);
                            Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($data2) {
                                $message->to($data2->email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                                $message->from('admin@gmail.com', 'Aphrodite Collection');
                            });
                            $client = AnimatedGif::find($i->id)->delete();
                            $gif = Gif::where('provider_id', $i->provider_id)->delete();
                        } else {
                            $renew_on = AnimatedGif::find($i->id);
                            $renew_on->last_approval_date = Carbon::now();
                            $renew_on->update();

                            $insert_points = DB::table('points_history')->insert(
                                [
                                    'provider_id' => $i->provider_id,
                                    'total_points' => $points->points - $price->animated_gif_cost,
                                    'description' => $price->animated_gif_cost . ' points used to purchase Animated GIF Upgrade',
                                    'deducted' => $price->animated_gif_cost,
                                    'city' => $data2->city,
                                    'state' => $data2->state
                                ]
                            );
                            $update_points = DB::table('points_table')->where(['provider_id' => $i->provider_id])
                                ->update(['points' => $points->points - $price->animated_gif_cost]);
                        }
                    }
                }

                if ($i->agent_id != NULL) {

                    $points = DB::table('agent_points_table')->where('agent_id', $i->agent_id)->first();
                    $data2 = Provider::find($i->provider_id);
                    $agent = Agent::find($i->agent_id);
                    $city = City::find($data2->city);
                    $upgrade = Upgrade_Pricing::where(['city' => $city->id])->first();
                    if ($upgrade != null) {
                        $price = Upgrade_Pricing::where(['city' => $city->id])->first();
                    } else {
                        $price = DB::table('other_upgrades_pricing')->first();
                    }

                    if ((Carbon::parse($i->last_approval_date)->addMonths(1)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew_on_off == 'off')) {
                        $data = array('type' => "Animated Gif", 'ad_end_on' => Carbon::parse($i->last_approval_date)->format('M d, Y'), 'listing' => $data2->listing, 'city' => $city->name);
                        Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($data2) {
                            $message->to($data2->email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                            $message->from('admin@gmail.com', 'Aphrodite Collection');
                        });
                        $client = AnimatedGif::find($i->id)->delete();
                        $gif = Gif::where('provider_id', $i->provider_id)->delete();
                    }

                    if ((Carbon::parse($i->last_approval_date)->addMonths(1)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew_on_off == 'on')) {
                        if ($points->points < $price->animated_gif_cost) {
                            $data = array('type' => "Animated Gif", 'ad_end_on' => Carbon::parse($i->last_approval_date)->format('M d, Y'), 'listing' => $data2->listing, 'city' => $city->name);
                            Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($data2) {
                                $message->to($data2->email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                                $message->from('admin@gmail.com', 'Aphrodite Collection');
                            });
                            $client = AnimatedGif::find($i->id)->delete();
                            $gif = Gif::where('provider_id', $i->provider_id)->delete();
                        } else {
                            $renew_on = AnimatedGif::find($i->id);
                            $renew_on->last_approval_date = Carbon::now();
                            $renew_on->update();

                            $insert_points = DB::table('agent_points_history')->insert(
                                [
                                    'agent_id' => $i->agent_id,
                                    'total_points' => $points->points - $price->animated_gif_cost,
                                    'description' => $price->animated_gif_cost . ' points used to purchase Animated GIF Upgrade ( ' . $data2->listing . ' AC' . $data2->id . ' ).',
                                    'deducted' => $price->animated_gif_cost,
                                    'city' => $data2->city,
                                    'state' => $data2->state
                                ]
                            );
                            $update_points = DB::table('agent_points_table')->where(['agent_id' => $i->agent_id])
                                ->update(['points' => $points->points - $price->animated_gif_cost]);
                        }
                    }
                }
            }
            if ($i->type == 'agent') {
                // $data = array('name' => "cron successfull1");
                // Mail::send(['text' => 'mail'], $data, function ($message) {
                //     $message->to('rakeshgothwal2307@gmail.com', 'Tutorials Point')->subject('Basic Testing Mail for payment1');
                //     $message->from('ayushgupta15.dev@gmail.com', 'Test Payment');
                // });
                
                $points = DB::table('agent_points_table')->where('agent_id', $i->agent_id)->first();
                $agent = Agent::find($i->agent_id);
                $city = City::find($agent->city);
                $upgrade = Upgrade_Pricing::where(['city' => $city->id])->first();
                if ($upgrade != null) {
                    $price = Upgrade_Pricing::where(['city' => $city->id])->first();
                } else {
                    $price = DB::table('other_upgrades_pricing')->first();
                }

                if ((Carbon::parse($i->last_approval_date)->addMonths(1)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew_on_off == 'off')) {
                    $data = array('type' => "Animated Gif", 'ad_end_on' => Carbon::parse($i->last_approval_date)->format('M d, Y'), 'listing' => $agent->agency_name, 'city' => $city->name);
                    Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($agent) {
                        $message->to($agent->agency_email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                        $message->from('admin@gmail.com', 'Aphrodite Collection');
                    });
                    $client = AnimatedGif::find($i->id)->delete();
                    $gif = Gif::where(['agent_id' => $i->agent_id, 'type' => 'agent'])->delete();
                }

                if ((Carbon::parse($i->last_approval_date)->addMonths(1)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew_on_off == 'on')) {
                    if ($points->points < $price->animated_gif_cost) {
                        $data = array('type' => "Animated Gif", 'ad_end_on' => Carbon::parse($i->last_approval_date)->format('M d, Y'), 'listing' => $agent->agency_name, 'city' => $city->name);
                        Mail::send(['text' => 'ad_mail_remove'], $data, function ($message) use ($agent) {
                            $message->to($agent->agency_email)->subject('Your Aphrodite Collection Upgrade Has Been Removed!');
                            $message->from('admin@gmail.com', 'Aphrodite Collection');
                        });
                        $client = AnimatedGif::find($i->id)->delete();
                        $gif = Gif::where(['agent_id' => $i->agent_id, 'type' => 'agent'])->delete();
                    } else {
                        $renew_on = AnimatedGif::find($i->id);
                        $renew_on->last_approval_date = Carbon::now();
                        $renew_on->update();

                        $insert_points = DB::table('agent_points_history')->insert(
                            [
                                'agent_id' => $i->agent_id,
                                'total_points' => $points->points - $price->animated_gif_cost,
                                'description' => $price->animated_gif_cost . ' points used to purchase Animated GIF Upgrade.',
                                'deducted' => $price->animated_gif_cost,
                                'city' => $data2->city,
                                'state' => $data2->state
                            ]
                        );
                        $update_points = DB::table('agent_points_table')->where(['agent_id' => $i->agent_id])
                            ->update(['points' => $points->points - $price->animated_gif_cost]);
                    }
                }
            }
        }
    }
}
