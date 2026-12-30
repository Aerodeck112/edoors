<?php

namespace App\Mail;

use App\Models\Estimate;
use App\Models\Lead;
use App\Services\EstimateService;
use Illuminate\Mail\Mailable;

class EstimateMail extends Mailable
{
    public function __construct(public Lead $lead, public Estimate $estimate) {}

    public function build()
    {
        $this->locale($this->estimate->locale);

        return $this->view('mail.estimate', ['lead' => $this->lead, 'e' => $this->estimate])
            ->attach(app(EstimateService::class)->pdf($this->estimate), ['as' => $this->estimate->number.'.pdf', 'mime' => 'application/pdf']);
    }
}
