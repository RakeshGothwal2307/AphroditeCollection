<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class Providers extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($providerData)
    {
        $this->providerData = $providerData;
    }

    /**
     * Get the notification's delivery channels.
     *
     *
     * @return this
     */
    public function build()
    {
        return $this->subject('Provider Forget Password')
                    ->view('mails.provider_forget_pass')->with("providerData", $this->providerData);

    }
}