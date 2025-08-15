<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use GuzzleHttp\Client;
use App\Models\{UploadImages,ClientImages,AgentUploadImages};
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

class UploadImage extends Command
{
    protected $signature = 'upload:image';
    protected $description = 'Automatically submit a form';
    public function handle()
    {
        
        // $data = array('name' => "cron successfull");
        // Mail::send(['text' => 'mail'], $data, function ($message) {
        //     $message->to('nbtr420@gmail.com', 'Tutorials Point')->subject('Basic Testing Mail for payment');
        //     $message->from('ayushgupta15.dev@gmail.com', 'Test Payment');
        // });
        $query_string = UploadImages::all();
        foreach ($query_string as $i) {
            if (Carbon::parse($i->created_at)->addHours(4)->format('Y-m-d H:i:s') < Carbon::now()->format('Y-m-d H:i:s') && $i->approval_status == 0 && $i->thumbnail!=null) {
                $client = UploadImages::find($i->id);
                $client->approval_status = 2;
                $client->created_at = Carbon::now();
                $client->updated_at = Carbon::now();
                $client->update();
            }
        }

        $query_string = ClientImages::all();
        foreach ($query_string as $i) {
            if (Carbon::parse($i->created_at)->addHours(4)->format('Y-m-d H:i:s') < Carbon::now()->format('Y-m-d H:i:s') && $i->status == 0 && $i->file1!=null) {
                $client = ClientImages::find($i->id);
                $client->status = 2;
                $client->created_at = Carbon::now();
                $client->updated_at = Carbon::now();
                $client->update();
            }
        }

        $query_string = AgentUploadImages::all();
        foreach ($query_string as $i) {
            if (Carbon::parse($i->created_at)->addHours(4)->format('Y-m-d H:i:s') < Carbon::now()->format('Y-m-d H:i:s') && $i->approval_status == 0 && $i->thumbnail!=null) {
                $client = AgentUploadImages::find($i->id);
                $client->approval_status = 2;
                $client->created_at = Carbon::now();
                $client->updated_at = Carbon::now();
                $client->update();
            }
        }


    }
}
