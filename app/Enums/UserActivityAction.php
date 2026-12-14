<?php

namespace App\Enums;

/**
 * Les actions notées dans le journal des utilisateurs.
 *
 * @author Hamza SRAIDI
 */
enum UserActivityAction: string
{
    case Login = 'login';
    case Logout = 'logout';
    case FailedLogin = 'failed_login';
    case SpreadsheetCreated = 'spreadsheet_created';
    case SpreadsheetSubmitted = 'spreadsheet_submitted';

    /**
     * Libellé affiché dans la page du journal (traduit en français ou en arabe).
     */
    public function label(): string
    {
        return match ($this) {
            self::Login => __('Signed in'),
            self::Logout => __('Signed out'),
            self::FailedLogin => __('Failed sign-in'),
            self::SpreadsheetCreated => __('Spreadsheet created'),
            self::SpreadsheetSubmitted => __('Spreadsheet submitted'),
        };
    }

    /**
     * Couleur de l'étiquette : rouge pour un échec, vert pour une soumission, gris sinon.
     */
    public function tone(): string
    {
        return match ($this) {
            self::FailedLogin => 'bg-red-50 text-red-800 ring-red-600/20',
            self::SpreadsheetSubmitted => 'bg-green-50 text-green-800 ring-green-600/20',
            self::SpreadsheetCreated => 'bg-blue-50 text-blue-800 ring-blue-600/20',
            default => 'bg-gray-50 text-gray-700 ring-gray-500/20',
        };
    }
}
