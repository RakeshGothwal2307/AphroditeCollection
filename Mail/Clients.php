<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class Clients extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($memberData)
    {
        $this->memberData = $memberData;
    }

    /**
     * Get the notification's delivery channels.
     *
     *
     * @return this
     */
    public function build()
    {
        return $this->subject('Member Forget Password')
                    ->view('mails.client_forget_pass')->with("memberData", $this->memberData);

    }
}