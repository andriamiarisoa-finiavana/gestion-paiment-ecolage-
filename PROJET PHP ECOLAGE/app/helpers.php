<?php
/** Fonctions utilitaires : URL, échappement, flash, vues, formats. */

const NOMS_MOIS = [
    1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
    5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
    9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
];

/** Échappement HTML. */
function e($v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        if (PHP_SAPI === 'cli-server') {
            // php -S : l'application est servie depuis la racine.
            $base = '';
        } elseif (basename($script) === 'index.php') {
            // Apache / XAMPP : dossier contenant index.php (ex. /ISINFO_ECOLAGE_PHP).
            $base = rtrim(dirname($script), '/');
        } else {
            $doc = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
            $app = str_replace('\\', '/', (string) realpath(APP_ROOT));
            $base = ($doc !== '' && str_starts_with($app, $doc)) ? rtrim(substr($app, strlen($doc)), '/') : '';
        }
    }
    return $base;
}

/** Construit une URL de l'application (les paramètres null sont ignorés, comme url_for). */
function url(string $chemin = '/', array $params = []): string
{
    $u = base_path() . '/' . ltrim($chemin, '/');
    $params = array_filter($params, fn($v) => $v !== null && $v !== false);
    if ($params) {
        $u .= '?' . http_build_query($params);
    }
    return $u;
}

function asset(string $fichier): string
{
    return url('static/' . ltrim($fichier, '/'));
}

function redirect(string $u): void
{
    header('Location: ' . $u);
    exit;
}

function flash(string $message, string $categorie = 'info'): void
{
    $_SESSION['_flash'][] = [$categorie, $message];
}

function get_flashed_messages(): array
{
    $m = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $m;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Paramètre GET entier (équivalent request.args.get(..., type=int)). */
function arg_int(string $cle): ?int
{
    $v = $_GET[$cle] ?? null;
    return ($v !== null && preg_match('/^-?\d+$/', trim((string) $v))) ? (int) $v : null;
}

function arg_str(string $cle, string $defaut = ''): string
{
    $v = $_GET[$cle] ?? $defaut;
    return is_array($v) ? $defaut : (string) $v;
}

function form_int(string $cle): ?int
{
    $v = $_POST[$cle] ?? null;
    return ($v !== null && !is_array($v) && preg_match('/^-?\d+$/', trim((string) $v))) ? (int) $v : null;
}

function form_str(string $cle, string $defaut = ''): string
{
    $v = $_POST[$cle] ?? $defaut;
    return is_array($v) ? $defaut : (string) $v;
}

/** Valeur conservée d'un formulaire après erreur (request.form.get(cle, défaut)). */
function old(string $cle, $defaut = '')
{
    return array_key_exists($cle, $_POST) ? $_POST[$cle] : $defaut;
}

function json_response($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function abort(int $code): void
{
    render($code === 404 ? 'errors/404' : 'errors/500', [], $code);
    exit;
}

/** Formatage monétaire : 150000 -> "150 000 Ar". */
function ariary($montant): string
{
    if ($montant === null || $montant === '' || !is_numeric($montant)) {
        return '0 Ar';
    }
    $val = (int) (float) $montant;
    return number_format($val, 0, '', ' ') . ' Ar';
}

function mois_nom($m): string
{
    return NOMS_MOIS[(int) $m] ?? (string) $m;
}

/** Formate une date SQL (Y-m-d ou Y-m-d H:i:s). */
function fdate(?string $d, string $format = 'd/m/Y'): string
{
    if (!$d) {
        return '';
    }
    $t = strtotime($d);
    return $t ? date($format, $t) : '';
}

function aujourdhui(): string
{
    return date('Y-m-d');
}

/** Valide une date Y-m-d stricte. */
function date_valide(string $s): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}

function capitalize(?string $s): string
{
    $s = (string) $s;
    return mb_strtoupper(mb_substr($s, 0, 1)) . mb_strtolower(mb_substr($s, 1));
}

function title_case(?string $s): string
{
    return mb_convert_case((string) $s, MB_CASE_TITLE, 'UTF-8');
}

function sel(bool $cond): string
{
    return $cond ? 'selected' : '';
}

/* ---------- Vues ---------- */

$GLOBALS['_sections'] = [];
$GLOBALS['_section_stack'] = [];

function section(string $nom): void
{
    $GLOBALS['_section_stack'][] = $nom;
    ob_start();
}

function endsection(): void
{
    $nom = array_pop($GLOBALS['_section_stack']);
    $GLOBALS['_sections'][$nom] = ($GLOBALS['_sections'][$nom] ?? '') . ob_get_clean();
}

function yield_section(string $nom): string
{
    return $GLOBALS['_sections'][$nom] ?? '';
}

/**
 * Affiche une vue. La vue peut définir $title, $crumb, $layout (null = page autonome)
 * et des sections ('scripts', 'head').
 */
function render(string $vue, array $vars = [], int $code = 200): void
{
    http_response_code($code);
    $vars += [
        'annee_en_cours' => function_exists('annee_en_cours') ? annee_en_cours_safe() : null,
        'current_user' => current_user(),
    ];
    extract($vars, EXTR_SKIP);
    $layout = 'layout';
    $title = 'Gestion Paiement Écolage ISINFO';
    $crumb = 'Tableau de bord';
    ob_start();
    include APP_ROOT . '/views/' . $vue . '.php';
    $content = ob_get_clean();
    if ($layout) {
        include APP_ROOT . '/views/' . $layout . '.php';
    } else {
        echo $content;
    }
}

function annee_en_cours_safe(): ?Annee
{
    try {
        return Annee::enCours();
    } catch (Throwable $e) {
        return null;
    }
}

/** Liste de numéros de pages façon Flask-SQLAlchemy iter_pages (null = « … »). */
function iter_pages(int $page, int $pages, int $le = 2, int $lc = 2, int $rc = 4, int $re = 2): array
{
    $out = [];
    $last = 0;
    for ($n = 1; $n <= $pages; $n++) {
        if ($n <= $le || ($n >= $page - $lc && $n <= $page + $rc) || $n > $pages - $re) {
            if ($last + 1 !== $n) {
                $out[] = null;
            }
            $out[] = $n;
            $last = $n;
        }
    }
    return $out;
}

/** Pagination SQL simple (équivalent de query.paginate). */
function paginer(string $sqlFrom, array $params, string $orderBy, int $page, int $perPage, string $select = '*'): array
{
    $total = (int) q_val("SELECT COUNT(*) $sqlFrom", $params);
    $pages = $total ? (int) ceil($total / $perPage) : 0;
    $page = max(1, $page);
    $offset = ($page - 1) * $perPage;
    $rows = q_all("SELECT $select $sqlFrom ORDER BY $orderBy LIMIT $perPage OFFSET $offset", $params);
    return [
        'items' => $rows,
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'pages' => $pages,
        'has_prev' => $page > 1,
        'has_next' => $page < $pages,
        'prev_num' => $page > 1 ? $page - 1 : null,
        'next_num' => $page < $pages ? $page + 1 : null,
    ];
}

/** Pagination d'un tableau déjà calculé (rapports). */
function paginer_lignes(array $rows, int $page, int $perPage): array
{
    $total = count($rows);
    $totalPages = max(intdiv($total + $perPage - 1, $perPage), 1);
    $page = min(max($page, 1), $totalPages);
    $start = ($page - 1) * $perPage;
    return [array_slice($rows, $start, $perPage), [
        'page' => $page, 'per_page' => $perPage, 'total' => $total,
        'total_pages' => $totalPages,
        'first_item' => $total ? $start + 1 : 0,
        'last_item' => min($start + $perPage, $total),
    ]];
}

/**
 * Pagination complète (« ‹ 1 … 4 5 6 … 20 › »).
 * $lien : fonction(int $page): string qui construit l'URL d'une page.
 */
function pagination_nav(int $page, int $totalPages, callable $lien, string $label = 'Pagination'): string
{
    if ($totalPages <= 1) {
        return '';
    }
    $li = function (string $cls, string $inner) {
        return '<li' . ($cls ? ' class="' . $cls . '"' : '') . '>' . $inner . '</li>';
    };
    $a = fn(int $p, string $txt, string $t = '') => '<a href="' . e($lien($p)) . '"' . ($t ? ' title="' . e($t) . '" aria-label="' . e($t) . '"' : '') . '>' . $txt . '</a>';
    $h = '<nav aria-label="' . e($label) . '"><ul class="pagination">';
    $h .= $page > 1 ? $li('', $a(1, '«', 'Première page')) : $li('disabled', '<span>«</span>');
    $h .= $page > 1 ? $li('', $a($page - 1, '‹', 'Page précédente')) : $li('disabled', '<span>‹</span>');
    $debut = max($page - 2, 1);
    $fin = min($page + 2, $totalPages);
    if ($debut > 1) {
        $h .= $li('', $a(1, '1'));
        if ($debut > 2) $h .= $li('dots', '<span>…</span>');
    }
    for ($n = $debut; $n <= $fin; $n++) {
        $h .= $n === $page ? $li('active', '<span aria-current="page">' . $n . '</span>') : $li('', $a($n, (string) $n));
    }
    if ($fin < $totalPages) {
        if ($fin < $totalPages - 1) $h .= $li('dots', '<span>…</span>');
        $h .= $li('', $a($totalPages, (string) $totalPages));
    }
    $h .= $page < $totalPages ? $li('', $a($page + 1, '›', 'Page suivante')) : $li('disabled', '<span>›</span>');
    $h .= $page < $totalPages ? $li('', $a($totalPages, '»', 'Dernière page')) : $li('disabled', '<span>»</span>');
    return $h . '</ul></nav>';
}

/** Date/heure enregistrée en UTC (journal) affichée à l'heure locale de Madagascar. */
function fdate_utc($d, string $format = 'd/m/Y H:i'): string
{
    if (!$d) {
        return '';
    }
    try {
        $dt = new DateTime((string) $d, new DateTimeZone('UTC'));
        $dt->setTimezone(new DateTimeZone(date_default_timezone_get()));
        return $dt->format($format);
    } catch (Throwable $e) {
        return (string) $d;
    }
}
