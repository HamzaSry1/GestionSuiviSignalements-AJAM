<?php

namespace App\Events;

use App\Models\SpreadsheetSubmission;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Événement déclenché quand une chambre ou une cour soumet un tableau à l'administration.
 *
 * Il ne fait rien lui-même : il transporte la version soumise, et les écouteurs (Listeners) qui y sont
 * abonnés réagissent. Aujourd'hui, NotifyAdminsOfSubmission prévient les administrateurs. Ce découpage
 * (pattern Observateur) permet d'ajouter une réaction (un e-mail, un journal…) sans toucher au code
 * de la soumission.
 *
 * @author Hamza SRAIDI
 */
class SpreadsheetSubmitted
{
    use Dispatchable, SerializesModels;

    /**
     * @param  SpreadsheetSubmission  $submission  La version du tableau qui vient d'être soumise.
     */
    public function __construct(public SpreadsheetSubmission $submission) {}
}
