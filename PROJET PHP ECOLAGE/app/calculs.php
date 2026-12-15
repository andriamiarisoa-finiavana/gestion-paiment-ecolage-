<?php
/** Logique métier : mois payés/impayés, statut (identique à utils/calculs.py). */

function mois_ecoules(Annee $annee, ?string $jusqua = null): array
{
    $jusqua = $jusqua ?? aujourdhui();
    $y = (int) substr($jusqua, 0, 4);
    $m = (int) substr($jusqua, 5, 2);
    return array_values(array_filter(
        $annee->mois_academiques(),
        fn($ma) => [$ma[1], $ma[0]] <= [$y, $m]
    ));
}

/** Ensemble des mois payés : clés "mois-annee". */
function mois_payes_inscription(Inscription $insc): array
{
    $res = [];
    foreach ($insc->paiements as $p) {
        foreach ($p->mois_payes as $mp) {
            $res[$mp->mois . '-' . $mp->annee] = true;
        }
    }
    return $res;
}

function mois_impayes(Inscription $insc, ?string $jusqua = null): array
{
    if ($insc->statut === 'abandonné') {
        return [];
    }
    $annee = $insc->annee_universitaire;
    if (!$annee) {
        return [];
    }
    $payes = mois_payes_inscription($insc);
    return array_values(array_filter(
        mois_ecoules($annee, $jusqua),
        fn($ma) => !isset($payes[$ma[0] . '-' . $ma[1]])
    ));
}

function statut_inscription(?Inscription $insc, ?string $jusqua = null): array
{
    if (!$insc) {
        return ['statut' => 'sans', 'nb_mois_impayes' => 0, 'mois_impayes' => [],
            'mois_impayes_libelle' => [], 'libelle' => 'Non inscrit', 'montant_du' => 0];
    }
    if ($insc->statut === 'abandonné') {
        return ['statut' => 'abandonne', 'nb_mois_impayes' => 0, 'mois_impayes' => [],
            'mois_impayes_libelle' => [], 'libelle' => 'Abandonné', 'montant_du' => 0];
    }
    $impayes = mois_impayes($insc, $jusqua);
    $nb = count($impayes);
    if ($nb === 0) {
        return ['statut' => 'a_jour', 'nb_mois_impayes' => 0, 'mois_impayes' => [],
            'mois_impayes_libelle' => [], 'libelle' => 'À jour', 'montant_du' => 0];
    }
    return [
        'statut' => 'en_retard',
        'nb_mois_impayes' => $nb,
        'mois_impayes' => $impayes,
        'mois_impayes_libelle' => array_map(fn($ma) => mois_nom($ma[0]) . ' ' . $ma[1], $impayes),
        'libelle' => $nb > 1 ? "$nb mois" : '1 mois',
        'montant_du' => (float) ($insc->montant_mensuel ?: 0) * $nb,
    ];
}

function mois_deja_paye(Inscription $insc, int $mois, int $annee): bool
{
    return isset(mois_payes_inscription($insc)[$mois . '-' . $annee]);
}

function mois_disponibles(Inscription $insc): array
{
    $annee = $insc->annee_universitaire;
    if (!$annee) {
        return [];
    }
    $payes = mois_payes_inscription($insc);
    return array_values(array_filter(
        $annee->mois_academiques(),
        fn($ma) => !isset($payes[$ma[0] . '-' . $ma[1]])
    ));
}

/** Numéro séquentiel global simple, style 0000421. */
function generer_numero_recu(): string
{
    $last = q_val('SELECT MAX(id_paiement) FROM paiement');
    $next = $last ? ((int) $last + 1) : 1;
    return sprintf('%07d', $next);
}

/** Calcul décimal exact sur des montants (centimes entiers). */
function to_cents($v): int
{
    $s = str_replace([' ', ','], ['', '.'], trim((string) $v));
    if ($s === '' || !is_numeric($s)) {
        return 0;
    }
    return (int) round(((float) $s) * 100);
}

function cents_str(int $c): string
{
    return sprintf('%d.%02d', intdiv($c, 100), abs($c % 100));
}
