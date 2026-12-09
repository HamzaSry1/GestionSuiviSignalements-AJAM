<?php

namespace App\Enums;

/**
 * Les deux types d'unité auxquels un utilisateur peut être rattaché : une cour régionale des comptes
 * ou une chambre de la Cour des comptes.
 *
 * La valeur (regional_court / chamber) est celle enregistrée en base ; les libellés sont traduits
 * dans la langue de l'interface.
 *
 * @author Hamza SRAIDI
 */
enum OrganizationUnitType: string
{
    case RegionalCourt = 'regional_court';
    case Chamber = 'chamber';

    /**
     * Libellé au pluriel, traduit : sert à regrouper les unités dans les listes et les menus déroulants.
     */
    public function groupLabel(): string
    {
        return match ($this) {
            self::RegionalCourt => __('Regional courts of accounts'),
            self::Chamber => __('Chambers'),
        };
    }

    /**
     * Libellé au singulier, traduit : sert de titre de colonne dans les tableaux.
     */
    public function singularLabel(): string
    {
        return match ($this) {
            self::RegionalCourt => __('Regional court of accounts'),
            self::Chamber => __('Chamber'),
        };
    }
}
