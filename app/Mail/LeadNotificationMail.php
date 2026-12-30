<?php

namespace App\Mail;

use App\Models\Lead;
use Illuminate\Mail\Mailable;

class LeadNotificationMail extends Mailable
{
    public function __construct(public Lead $lead) {}

    public function build()
    {
        $this->locale('ro');
        $m = $this->view('mail.lead-team', ['lead' => $this->lead]);
        if ($this->lead->email) {
            $m->replyTo($this->lead->email, $this->lead->name);
        }

        return $m;
    }
}
