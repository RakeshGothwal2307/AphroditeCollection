<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
// use GuzzleHttp\Client;
use App\Models\Client;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

class MembershipRenew extends Command
{
    protected $signature = 'membership:renew';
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
            
            

            if (Carbon::parse($value->client_expiration)->subDays(21)->format('Y-m-d H:i:s') <= Carbon::now()->setTimezone($value->time_zone)->format('Y-m-d H:i:s') && $value->account_expire_status==0) {
                $data = array('c_id' => $value->id);
                Mail::send(['text' => 'account-expire-after-mail'], $data, function ($message) use ($value) {
                    $message->to($value->email)->subject('Aphrodite Collection Account will Expiring Soon');
                    $message->from('admin@gmail.com',"Aphrodite Collection");
                });
                Client::where('id',$value->id)->update(['account_expire_status'=>2]);
            }

            if (Carbon::parse($value->client_expiration)->subDays(14)->format('Y-m-d H:i:s') <= Carbon::now()->setTimezone($value->time_zone)->format('Y-m-d H:i:s') && $value->account_expire_status==2) {
                $data = array('c_id' => $value->id);
                Mail::send(['text' => 'account-expire-after-mail'], $data, function ($message) use ($value) {
                    $message->to($value->email)->subject('Aphrodite Collection Account will Expiring Soon');
                    $message->from('admin@gmail.com',"Aphrodite Collection");
                });
                Client::where('id',$value->id)->update(['account_expire_status'=>3]);
            }

            if (Carbon::parse($value->client_expiration)->subDays(7)->format('Y-m-d H:i:s') <= Carbon::now()->setTimezone($value->time_zone)->format('Y-m-d H:i:s') && $value->account_expire_status==3) {
                $data = array('c_id' => $value->id);
                Mail::send(['text' => 'account-expire-after-mail'], $data, function ($message) use ($value) {
                    $message->to($value->email)->subject('Aphrodite Collection Account will Expiring Soon');
                    $message->from('admin@gmail.com',"Aphrodite Collection");
                });
                Client::where('id',$value->id)->update(['account_expire_status'=>4]);
            }

            if (Carbon::parse($value->client_expiration)->subDays(3)->format('Y-m-d H:i:s') <= Carbon::now()->setTimezone($value->time_zone)->format('Y-m-d H:i:s') && $value->account_expire_status==4) {
                $data = array('c_id' => $value->id);
                Mail::send(['text' => 'account-expire-after-mail'], $data, function ($message) use ($value) {
                    $message->to($value->email)->subject('Aphrodite Collection Account will Expiring Soon');
                    $message->from('admin@gmail.com',"Aphrodite Collection");
                });
                Client::where('id',$value->id)->update(['account_expire_status'=>5]);
            }

            if ((Carbon::parse($value->client_expiration)->format('Y-m-d H:i:s') <= Carbon::now()->setTimezone($value->time_zone)->format('Y-m-d H:i:s')) && ($value->account_expire_status==5 || $value->account_expire_status==4 || $value->account_expire_status==3 || $value->account_expire_status==2 || $value->account_expire_status==0)) {
                $data = array('c_id' => $value->id,'type'=>'membership');
                Mail::send(['text' => 'account-expire-mail'], $data, function ($message) use ($value) {
                    $message->to($value->email)->subject('Aphrodite Collection Account is Expired');
                    $message->from('admin@gmail.com','Aphrodite Collection');
                });
                Client::where('id',$value->id)->update(['account_expire_status'=>1]);
            }

            // if (Carbon::parse($value->vip_upgrade)->format('Y-m-d H:i:s') <= Carbon::now()->setTimezone($value->time_zone)->format('Y-m-d H:i:s') && $value->vip_upgrade!=null) {
            //     Client::where(['id'=>$value->id])->update(['vip_upgrade'=>null]);

            //     $data = array('c_id' => $value->id,'type'=>'vip');
            //     Mail::send(['text' => 'account-expire-mail'], $data, function ($message) use ($value) {
            //         $message->to($value->email)->subject('VIP Upgrade Expired');
            //         $message->from('admin@gmail.com');
            //     });
            // }
        }
    }
}
