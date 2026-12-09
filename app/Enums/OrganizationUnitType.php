<?php

namespace App\Enums;

/**
 * The two kinds of unit a user can belong to.
 */
enum OrganizationUnitType: string
{
    case RegionalCourt = 'regional_court';
    case Chamber = 'chamber';

    /**
     * Translated plural label, used to group units in lists and selects.
     */
    public function groupLabel(): string
    {
        return match ($this) {
            self::RegionalCourt => __('Regional courts of accounts'),
            self::Chamber => __('Chambers'),
        };
    }

    /**
     * Translated singular label, used as a column heading.
     */
    public function singularLabel(): string
    {
        return match ($this) {
            self::RegionalCourt => __('Regional court of accounts'),
            self::Chamber => __('Chamber'),
        };
    }
}
