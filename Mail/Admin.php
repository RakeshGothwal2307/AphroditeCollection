<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class Admin extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($arr)
    {
        $this->providerData = $arr;
    }

    /**
     * Get the notification's delivery channels.
     *
     *
     * @return this
     */
    public function build()
    {
        return $this->subject('Aphrodite Collection Image Rejection Notice')
                    ->view('admin.animated_gif.gif_image_mail_formet')->with("providerData", $this->providerData);

    }
}