<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use GuzzleHttp\Client;
use App\Models\{ClientMail, ProviderMail};
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

class TrashMailRemove extends Command
{
    protected $signature = 'trash:mail';
    protected $description = 'Automatically submit a form';
    public function handle()
    {
        $trash_provider = ProviderMail::all();
        foreach ($trash_provider as $i) {
            if ($i->deletes == 1) {
                if ((Carbon::parse($i->trash_date)->addMonths(1)->format('Y-m-d') < Carbon::now()->format('Y-m-d'))) {
                    ProviderMail::where('id', $i->id)->update(['deletes' => 2]);
                }
            }
        }

        $trash_client = ClientMail::all();
        foreach ($trash_client as $i) {
            if ($i->deletes == 1) {
                if ((Carbon::parse($i->trash_date)->addMonths(1)->format('Y-m-d') < Carbon::now()->format('Y-m-d'))) {
                    ClientMail::where('id', $i->id)->update(['deletes' => 2]);
                }
            }
        }
    }
}
