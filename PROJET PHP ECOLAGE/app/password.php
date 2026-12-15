<?php
/**
 * Mots de passe.
 * - Nouveaux mots de passe : password_hash() (bcrypt).
 * - Compatibilité : vérifie les hachages Werkzeug de la version Python
 *   (« scrypt:N:r:p$sel$hex » et « pbkdf2:sha256:iter$sel$hex »).
 *   Après une connexion réussie, le hachage est converti en bcrypt.
 */

function hacher_mot_de_passe(string $mdp): string
{
    return password_hash($mdp, PASSWORD_DEFAULT);
}

function verifier_mot_de_passe(string $hash, string $mdp): bool
{
    if (str_starts_with($hash, 'scrypt:') || str_starts_with($hash, 'pbkdf2:')) {
        return verifier_werkzeug($hash, $mdp);
    }
    return password_verify($mdp, $hash);
}

function hash_est_ancien(string $hash): bool
{
    return str_starts_with($hash, 'scrypt:') || str_starts_with($hash, 'pbkdf2:')
        || password_needs_rehash($hash, PASSWORD_DEFAULT);
}

function verifier_werkzeug(string $hash, string $mdp): bool
{
    $parts = explode('$', $hash, 3);
    if (count($parts) !== 3) {
        return false;
    }
    [$methode, $sel, $attendu] = $parts;
    $m = explode(':', $methode);
    if ($m[0] === 'pbkdf2') {
        $algo = $m[1] ?? 'sha256';
        $iter = (int) ($m[2] ?? 600000);
        if (!in_array($algo, hash_algos(), true)) {
            return false;
        }
        $calc = hash_pbkdf2($algo, $mdp, $sel, $iter, 0, false);
        return hash_equals($attendu, $calc);
    }
    if ($m[0] === 'scrypt') {
        $n = (int) ($m[1] ?? 32768);
        $r = (int) ($m[2] ?? 8);
        $p = (int) ($m[3] ?? 1);
        if ($n < 2 || ($n & ($n - 1)) !== 0 || $r < 1 || $p < 1) {
            return false;
        }
        @set_time_limit(180);
        @ini_set('memory_limit', '512M');
        $calc = bin2hex(scrypt_php($mdp, $sel, $n, $r, $p, intdiv(strlen($attendu), 2)));
        return hash_equals($attendu, $calc);
    }
    return false;
}

/* ---- Implémentation scrypt (RFC 7914) en PHP pur ---- */
function _scrypt_salsa208(array $B): array {
    [$x0,$x1,$x2,$x3,$x4,$x5,$x6,$x7,$x8,$x9,$x10,$x11,$x12,$x13,$x14,$x15] = $B;
    for ($i = 0; $i < 8; $i += 2) {
        $t=($x0+$x12)&0xffffffff; $x4^=(($t<<7)|($t>>25))&0xffffffff;
        $t=($x4+$x0)&0xffffffff;  $x8^=(($t<<9)|($t>>23))&0xffffffff;
        $t=($x8+$x4)&0xffffffff;  $x12^=(($t<<13)|($t>>19))&0xffffffff;
        $t=($x12+$x8)&0xffffffff; $x0^=(($t<<18)|($t>>14))&0xffffffff;
        $t=($x5+$x1)&0xffffffff;  $x9^=(($t<<7)|($t>>25))&0xffffffff;
        $t=($x9+$x5)&0xffffffff;  $x13^=(($t<<9)|($t>>23))&0xffffffff;
        $t=($x13+$x9)&0xffffffff; $x1^=(($t<<13)|($t>>19))&0xffffffff;
        $t=($x1+$x13)&0xffffffff; $x5^=(($t<<18)|($t>>14))&0xffffffff;
        $t=($x10+$x6)&0xffffffff; $x14^=(($t<<7)|($t>>25))&0xffffffff;
        $t=($x14+$x10)&0xffffffff;$x2^=(($t<<9)|($t>>23))&0xffffffff;
        $t=($x2+$x14)&0xffffffff; $x6^=(($t<<13)|($t>>19))&0xffffffff;
        $t=($x6+$x2)&0xffffffff;  $x10^=(($t<<18)|($t>>14))&0xffffffff;
        $t=($x15+$x11)&0xffffffff;$x3^=(($t<<7)|($t>>25))&0xffffffff;
        $t=($x3+$x15)&0xffffffff; $x7^=(($t<<9)|($t>>23))&0xffffffff;
        $t=($x7+$x3)&0xffffffff;  $x11^=(($t<<13)|($t>>19))&0xffffffff;
        $t=($x11+$x7)&0xffffffff; $x15^=(($t<<18)|($t>>14))&0xffffffff;
        $t=($x0+$x3)&0xffffffff;  $x1^=(($t<<7)|($t>>25))&0xffffffff;
        $t=($x1+$x0)&0xffffffff;  $x2^=(($t<<9)|($t>>23))&0xffffffff;
        $t=($x2+$x1)&0xffffffff;  $x3^=(($t<<13)|($t>>19))&0xffffffff;
        $t=($x3+$x2)&0xffffffff;  $x0^=(($t<<18)|($t>>14))&0xffffffff;
        $t=($x5+$x4)&0xffffffff;  $x6^=(($t<<7)|($t>>25))&0xffffffff;
        $t=($x6+$x5)&0xffffffff;  $x7^=(($t<<9)|($t>>23))&0xffffffff;
        $t=($x7+$x6)&0xffffffff;  $x4^=(($t<<13)|($t>>19))&0xffffffff;
        $t=($x4+$x7)&0xffffffff;  $x5^=(($t<<18)|($t>>14))&0xffffffff;
        $t=($x10+$x9)&0xffffffff; $x11^=(($t<<7)|($t>>25))&0xffffffff;
        $t=($x11+$x10)&0xffffffff;$x8^=(($t<<9)|($t>>23))&0xffffffff;
        $t=($x8+$x11)&0xffffffff; $x9^=(($t<<13)|($t>>19))&0xffffffff;
        $t=($x9+$x8)&0xffffffff;  $x10^=(($t<<18)|($t>>14))&0xffffffff;
        $t=($x15+$x14)&0xffffffff;$x12^=(($t<<7)|($t>>25))&0xffffffff;
        $t=($x12+$x15)&0xffffffff;$x13^=(($t<<9)|($t>>23))&0xffffffff;
        $t=($x13+$x12)&0xffffffff;$x14^=(($t<<13)|($t>>19))&0xffffffff;
        $t=($x14+$x13)&0xffffffff;$x15^=(($t<<18)|($t>>14))&0xffffffff;
    }
    return [($x0+$B[0])&0xffffffff,($x1+$B[1])&0xffffffff,($x2+$B[2])&0xffffffff,($x3+$B[3])&0xffffffff,
            ($x4+$B[4])&0xffffffff,($x5+$B[5])&0xffffffff,($x6+$B[6])&0xffffffff,($x7+$B[7])&0xffffffff,
            ($x8+$B[8])&0xffffffff,($x9+$B[9])&0xffffffff,($x10+$B[10])&0xffffffff,($x11+$B[11])&0xffffffff,
            ($x12+$B[12])&0xffffffff,($x13+$B[13])&0xffffffff,($x14+$B[14])&0xffffffff,($x15+$B[15])&0xffffffff];
}
// block = array of 2r chunks each 16 ints
function _scrypt_blockmix(array $chunks, int $r): array {
    $X = $chunks[2*$r-1]; $Y = [];
    for ($i = 0; $i < 2*$r; $i++) {
        $c = $chunks[$i];
        for ($k=0;$k<16;$k++) $X[$k] ^= $c[$k];
        $X = _scrypt_salsa208($X);
        $Y[$i] = $X;
    }
    $out = [];
    for ($i=0;$i<$r;$i++) $out[] = $Y[2*$i];
    for ($i=0;$i<$r;$i++) $out[] = $Y[2*$i+1];
    return $out;
}
function scrypt_php(string $pw, string $salt, int $N, int $r, int $p, int $dk): string {
    $B = hash_pbkdf2('sha256', $pw, $salt, 1, $p*128*$r, true);
    $outB = '';
    for ($pi=0;$pi<$p;$pi++) {
        $blk = substr($B, $pi*128*$r, 128*$r);
        $ints = array_values(unpack('V*', $blk));
        $X = array_chunk($ints, 16);
        $V = [];
        for ($i=0;$i<$N;$i++) { $V[$i] = pack('V*', ...array_merge(...$X)); $X = _scrypt_blockmix($X, $r); }
        for ($i=0;$i<$N;$i++) {
            $j = $X[2*$r-1][0] & ($N-1);
            $Vj = array_chunk(unpack('V*', $V[$j]), 16);
            for ($c=0;$c<2*$r;$c++) { $xc = &$X[$c]; $vc = $Vj[$c]; for ($k=0;$k<16;$k++) $xc[$k] ^= $vc[$k]; unset($xc); }
            $X = _scrypt_blockmix($X, $r);
        }
        $flat = array_merge(...$X);
        $outB .= pack('V*', ...$flat);
    }
    return hash_pbkdf2('sha256', $pw, $outB, 1, $dk, true);
}
