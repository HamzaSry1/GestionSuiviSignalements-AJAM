<?php

/*
|--------------------------------------------------------------------------
| Remplacement de mb_strimwidth() quand l'extension mbstring est absente
|--------------------------------------------------------------------------
|
| Sur certains postes Windows, Smart App Control bloque la bibliothèque php_mbstring.dll.
| Les autres fonctions mb_* sont fournies par symfony/polyfill-mbstring, sauf mb_strimwidth(),
| dont ont besoin les commandes « php artisan » pour mettre en forme leur affichage.
| Ce fichier ne fait rien quand l'extension mbstring est chargée (cas normal en production).
|
| @author Hamza SRAIDI
*/

if (! function_exists('mb_strimwidth')) {
    /**
     * Coupe une chaîne pour qu'elle tienne dans une largeur d'affichage, en ajoutant un marqueur de coupure.
     */
    function mb_strimwidth(string $string, int $start, int $width, string $trimMarker = '', ?string $encoding = null): string
    {
        $string = mb_substr($string, $start, null, $encoding);
        $total = mb_strwidth($string, $encoding);

        if ($width < 0) {
            $width = max(0, $total + $width);
        }

        if ($total <= $width) {
            return $string;
        }

        $available = max(0, $width - mb_strwidth($trimMarker, $encoding));
        $result = '';
        $used = 0;

        foreach (mb_str_split($string, 1, $encoding) as $character) {
            $characterWidth = mb_strwidth($character, $encoding);
            if ($used + $characterWidth > $available) {
                break;
            }
            $result .= $character;
            $used += $characterWidth;
        }

        return $result.$trimMarker;
    }
}
