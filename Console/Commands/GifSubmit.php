<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use GuzzleHttp\Client;
use App\Models\AnimatedGif;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

class GifSubmit extends Command
{
    protected $signature = 'gif:submit';
    protected $description = 'Automatically submit a form';
    public function handle()
    {
        // $data = array('name' => "cron successfull");
        // Mail::send(['text' => 'mail'], $data, function ($message) {
        //     $message->to('nbtr420@gmail.com', 'Tutorials Point')->subject('Basic Testing Mail for payment');
        //     $message->from('ayushgupta15.dev@gmail.com', 'Test Payment');
        // });
        $query_string = AnimatedGif::all();
        foreach ($query_string as $i) {
            if ((Carbon::parse($i->created_at)->addHours(4)->format('Y-m-d H:i:s') < Carbon::now()->format('Y-m-d H:i:s')) && ($i->status == 0) && ($i->file1!=null)) {
                $client = AnimatedGif::find($i->id);
                $client->status = 2;
                $client->created_at = Carbon::now();
                $client->updated_at = Carbon::now();
                $client->file_charge = 'discharge';
                $client->update();
            }
        }
    }
}
