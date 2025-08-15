<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ProvidersImageAproval extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($msg)
    {
        $this->msg = $msg;
    }

    /**
     * Get the notification's delivery channels.
     *
     *
     * @return this
     */
    public function build()
    {
        return $this->subject('Image Rejected')
                    ->view('admin.provider_image_approval.image_approval_mail',['data'=>$this->msg]);

    }
}