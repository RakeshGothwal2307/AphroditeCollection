<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
// use GuzzleHttp\Client;
use App\Models\Client;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

class VipUpgradeRenew extends Command
{
    protected $signature = 'vipupgrade:renew';
    protected $description = 'Automatically submit a form';
    public function handle()
    {
        // $data = array('name' => "cron successfull");
                // Mail::send(['text' => 'mail'], $data, function ($message) {
                //     $message->to('nbtr420@gmail.com', 'Tutorials Point')->subject('Basic Testing Mail for payment');
                //     $message->from('ayushgupta15.dev@gmail.com', 'Test Payment');
                // });
        $client = Client::all();
        foreach ($client as $key => $value) {
            
            if (Carbon::parse($value->vip_upgrade)->format('Y-m-d H:i:s') <= Carbon::now()->setTimezone($value->time_zone)->format('Y-m-d H:i:s') && $value->vip_upgrade!=null) {
                $vip_date=$value->vip_upgrade;
                $data = array('c_id' => $value->id,'type'=>'vip','vip_date'=>$vip_date);
                Mail::send(['text' => 'account-expire-mail'], $data, function ($message) use ($value) {
                    $message->to($value->email)->subject('VIP Upgrade Expired');
                    $message->from('admin@gmail.com',"Aphrodite Collection");
                });
                Client::where(['id'=>$value->id])->update(['vip_upgrade'=>null,'vip_upgrade_date'=>null]);

            }
        }
    }
}
