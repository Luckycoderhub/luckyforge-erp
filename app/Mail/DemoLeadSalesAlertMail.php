<?php

namespace App\Mail;

use App\Models\DemoLead;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DemoLeadSalesAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly DemoLead $lead,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New ERP demo lead: '.$this->lead->name,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.demo-sales-alert');
    }
}
