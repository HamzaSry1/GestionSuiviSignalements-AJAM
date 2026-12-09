<?php

namespace App\Events;

use App\Models\SpreadsheetSubmission;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SpreadsheetSubmitted
{
    use Dispatchable, SerializesModels;

    public function __construct(public SpreadsheetSubmission $submission) {}
}
