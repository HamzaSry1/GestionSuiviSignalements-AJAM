<?php

namespace App\Enums;

/**
 * Nature d'une ligne du journal de monitoring, et la section du tableau de bord à laquelle elle appartient.
 *
 * - Request : une page ou un appel API servi (durée, code HTTP).
 * - SlowQuery : une requête SQL plus lente que le seuil choisi.
 * - Exception : une erreur non gérée de l'application.
 * - Login / FailedLogin / Lockout : connexion réussie, échouée, ou compte bloqué après trop d'essais.
 *
 * @author Hamza SRAIDI
 */
enum MonitoringEntryType: string
{
    case Request = 'request';
    case SlowQuery = 'slow_query';
    case Exception = 'exception';
    case Login = 'login';
    case FailedLogin = 'failed_login';
    case Lockout = 'lockout';

    /**
     * Section des réglages du monitoring qui doit être active pour que ce type d'événement soit enregistré.
     */
    public function section(): string
    {
        return match ($this) {
            self::Request, self::SlowQuery => 'performance',
            self::Exception => 'errors',
            self::Login => 'activity',
            self::FailedLogin, self::Lockout => 'security',
        };
    }
}
