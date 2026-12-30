<?php

namespace App\Mail;

use App\Models\Lead;
use Illuminate\Mail\Mailable;

class LeadConfirmationMail extends Mailable
{
    public function __construct(public Lead $lead) {}

    public function build()
    {
        $this->locale($this->lead->locale);

        return $this->view('mail.lead-client', ['lead' => $this->lead]);
    }
}
