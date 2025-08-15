<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use GuzzleHttp\Client;
use App\Models\{Featured, Top10, Visiting, Available_now, Event, Provider, Agent};
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

class AdsRemove extends Command
{
    protected $signature = 'ads:remove';
    protected $description = 'Automatically submit a form';
    public function handle()
    {
        // $featured = Featured::all();
        // foreach ($featured as $i) {
        //     if ((Carbon::parse($i->created_at)->format('Y-m-d') < Carbon::now()->format('Y-m-d')) && ($i->auto_renew == 'off')) {
        //         $client = Featured::find($i->id)->delete();
        //     }
        // }

        // $data = array('name' => "cron successfull");
        // Mail::send(['text' => 'mail'], $data, function ($message) {
        //     $message->to('nbtr420@gmail.com', 'Tutorials Point')->subject('Basic Testing Mail for payment');
        //     $message->from('ayushgupta15.dev@gmail.com', 'Test Payment');
        // });

        $visiting = Visiting::all();
        foreach ($visiting as $i) {
            $date1 = Carbon::now()->format('Y/m/d');
            $date2 = Carbon::parse($i->ad_end_on)->format('Y/m/d');
            $datetime1 = strtotime($date1);
            $datetime2 = strtotime($date2);
            $days = (int) (($datetime2 - $datetime1) / 86400);

            if (
                (Carbon::parse($i->ad_end_on)->format('Y-m-d') == Carbon::now()->addDays($days)->format('Y-m-d'))
                && ($i->expire_status == $days || $i->expire_status == 0)
            ) {

                if ($i->type == 'agent') {
                    $provider = Agent::find($i->agent_id);
                    $data = ['id' => $i->agent_id, 'name' => $provider->agency_name, 'vis_id' => $i->id, 'days' => $days];
                    $email = $provider->agency_email;

                } else {
                    $provider = Provider::find($i->provider_id);
                    $data = ['id' => $i->provider_id, 'name' => $provider->listing, 'vis_id' => $i->id, 'days' => $days];
                    $email = $provider->email;
                }

                if (($days == 7) && ($i->expire_status == 0)) {
                    Mail::send(['text' => 'visiting-ad-expire'], $data, function ($message) use ($email) {
                        $message->to($email)->subject('Visiting Ad Will Expire');
                        $message->from('admin@gmail.com', 'Aphrodite Collection');
                    });
                    $upd_vis = Visiting::where('id', $i->id)->update(['expire_status' => 3]);

                } elseif (($days == 3) && ($i->expire_status == 3 || $i->expire_status == 0)) {
                    Mail::send(['text' => 'visiting-ad-expire'], $data, function ($message) use ($email) {
                        $message->to($email)->subject('Visiting Ad Will Expire');
                        $message->from('admin@gmail.com', 'Aphrodite Collection');
                    });
                    $upd_vis = Visiting::where('id', $i->id)->update(['expire_status' => 1]);

                } elseif (($days == 1) && ($i->expire_status == 1 || $i->expire_status == 0)) {
                    Mail::send(['text' => 'visiting-ad-expire'], $data, function ($message) use ($email) {
                        $message->to($email)->subject('Visiting Ad Will Expire');
                        $message->from('admin@gmail.com', 'Aphrodite Collection');
                    });
                    $upd_vis = Visiting::where('id', $i->id)->update(['expire_status' => 2]);
                }
            }

            if ((Carbon::parse($i->ad_end_on)->format('Y-m-d') < Carbon::now()->format('Y-m-d'))) {
                $client = Visiting::find($i->id)->delete();
            }
        }

        $events = Event::all();

        foreach ($events as $event) {

            if (Carbon::parse($event->end)->isPast()) {
                Event::find($event->id)->delete();
            }

            if ($i->type == 'agent') {
                $providerId = $event->agent_id;
                $remainingEvents = Event::where('agent_id', $providerId)->count();
            } else {
                $providerId = $event->provider_id;
                $remainingEvents = Event::where('provider_id', $providerId)->count();
            }

            if ($remainingEvents === 0) {
                if ($i->type == 'agent') {
                    $provider = Agent::find($providerId);
                    $data = ['name' => $provider->agency_name];
                    $email = $provider->agency_email;
                } else {
                    $provider = Provider::find($providerId);
                    $data = ['name' => $provider->listing];
                    $email = $provider->email;
                }
                if ($provider) {
                    Mail::send(['text' => 'calender-mail'], $data, function ($message) use ($email) {
                        $message->to($email, 'Aphrodite Collection')->subject('Calendar moved to Hidden status');
                        $message->from('admin@gmail.com', 'Aphrodite Collection');
                    });
                }
            }
        }

        $avaliable = Available_now::all();
        foreach ($avaliable as $i) {
            if (Carbon::now()->greaterThan(Carbon::parse($i->created_at)->addHour())) {
                $client = Available_now::find($i->id)->delete();
            }
        }
    }
}
