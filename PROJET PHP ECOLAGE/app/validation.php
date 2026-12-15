<?php
/** Validation et normalisation (identique à utils/validation.py). */

const PHONE_RE = '/^0\d{9}$/';
const EMAIL_RE = '/^[a-z0-9.!#$%&\'*+\/=?^_`{|}~-]+@[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+$/';
const MATRICULE_RE = '/^[A-Za-z0-9][A-Za-z0-9.\/_-]{2,19}$/';
const CODE_RE = '/^[A-Z0-9][A-Z0-9_-]{0,19}$/';

function clean_spaces(?string $v): string
{
    return preg_replace('/\s+/u', ' ', trim((string) $v));
}

function normalize_nom(?string $v): string
{
    return mb_strtoupper(clean_spaces($v), 'UTF-8');
}

function normalize_prenom(?string $v): string
{
    $v = mb_strtolower(clean_spaces($v), 'UTF-8');
    $parts = preg_split("/([\s\-'])/u", $v, -1, PREG_SPLIT_DELIM_CAPTURE);
    $out = '';
    foreach ($parts as $p) {
        if ($p !== '' && !in_array($p, [' ', '-', "'"], true)) {
            $out .= mb_strtoupper(mb_substr($p, 0, 1)) . mb_substr($p, 1);
        } else {
            $out .= $p;
        }
    }
    return $out;
}

function normalize_email(?string $v): ?string
{
    $v = mb_strtolower(clean_spaces($v), 'UTF-8');
    return $v === '' ? null : $v;
}

function validate_phone(?string $v): array
{
    if (!$v) return [true, null];
    $v = preg_replace('/[ .-]/', '', $v);
    if (!preg_match(PHONE_RE, $v)) {
        return [false, 'Le téléphone doit contenir exactement 10 chiffres, sans lettres ni caractères spéciaux (ex. 0321234567).'];
    }
    return [true, null];
}

function validate_email(?string $v): array
{
    if (!$v) return [true, null];
    if (strlen($v) > 120 || !preg_match(EMAIL_RE, $v)) {
        return [false, 'Adresse email invalide. Utilisez une adresse complète en minuscules, par exemple nom@domaine.mg.'];
    }
    return [true, null];
}

function calculate_age(string $naissance, ?string $auj = null): int
{
    $auj = $auj ?? aujourdhui();
    [$y1, $m1, $d1] = array_map('intval', explode('-', $naissance));
    [$y2, $m2, $d2] = array_map('intval', explode('-', $auj));
    return $y2 - $y1 - ((($m2 <=> $m1) ?: ($d2 <=> $d1)) < 0 ? 1 : 0);
}

function validate_birth_date(?string $d, int $minAge = 15): array
{
    if ($d === null) return [true, null];
    $auj = aujourdhui();
    if ($d > $auj) {
        return [false, 'La date de naissance ne peut pas être dans le futur.'];
    }
    if (calculate_age($d, $auj) < $minAge) {
        return [false, "L'étudiant doit avoir au moins $minAge ans."];
    }
    return [true, null];
}

function validate_matricule(?string $v): array
{
    if (!$v || !preg_match(MATRICULE_RE, $v)) {
        return [false, 'Matricule invalide : 3 à 20 caractères alphanumériques, /, _ ou -.'];
    }
    if (!preg_match('/\d/', $v)) {
        return [false, 'Le matricule doit contenir au moins un chiffre.'];
    }
    return [true, null];
}

function validate_code(?string $v, string $label = 'Code'): array
{
    $v = strtoupper(trim((string) $v));
    if (!preg_match(CODE_RE, $v)) {
        return [false, "$label invalide : utilisez uniquement des lettres majuscules, chiffres, _ ou - (20 caractères maximum)."];
    }
    return [true, null];
}

function validate_address(?string $v): array
{
    $v = clean_spaces($v);
    if ($v === '') return [true, null];
    if (mb_strlen($v) < 5) return [false, "L'adresse est trop courte."];
    if (mb_strlen($v) > 255) return [false, "L'adresse ne doit pas dépasser 255 caractères."];
    return [true, null];
}
