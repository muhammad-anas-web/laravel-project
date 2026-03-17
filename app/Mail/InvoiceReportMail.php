<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class InvoiceReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public $subject = 'Invoice Report';
    public $filePath;

    public function __construct($filePath)
    {
        $this->filePath = $filePath;
    }

    public function build()
    {
        return $this->view('emails.invoice_report')
                    ->attach($this->filePath, [
                        'as' => 'invoice_report.pdf',
                        'mime' => 'application/pdf',
                    ]);
    }
}
