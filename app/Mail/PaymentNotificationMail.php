<?php

namespace App\Mail;

use App\Models\CmsPayment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PaymentNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $payment;
    public $subject = 'Payment Notification';

    public function __construct(CmsPayment $payment)
    {
        $this->payment = $payment;
    }

    public function build()
    {
        return $this->view('emails.payment_notification')
                    ->with('payment', $this->payment);
    }
}
