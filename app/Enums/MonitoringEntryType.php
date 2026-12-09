<?php

namespace App\Enums;

/**
 * What a row of the monitoring log records, and the dashboard section it belongs to.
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
     * Section of the monitoring settings that must be on for this entry to be recorded.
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
