<?php
/**
 * Petit générateur PDF autonome (aucune dépendance) :
 * texte Helvetica / Helvetica-Bold, couleurs, traits, rectangles, tableaux simples, image PNG.
 * Remplace ReportLab de la version Python pour le reçu et la liste des impayés.
 * Unités : millimètres, origine en haut à gauche.
 */
class MiniPdf
{
    private float $w;
    private float $h;
    private array $pages = [];
    private string $buf = '';
    private array $images = [];
    private float $k = 72 / 25.4;
    public float $y = 0;
    public float $lm = 15;
    public float $rm = 15;
    public float $tm = 15;
    public float $bm = 15;
    private string $font = 'F1';
    private float $size = 10;
    private array $color = [0.14, 0.21, 0.26];

    private const W_REG = [
        32=>278,33=>278,34=>355,35=>556,36=>556,37=>889,38=>667,39=>191,40=>333,41=>333,42=>389,43=>584,44=>278,45=>333,46=>278,47=>278,
        48=>556,49=>556,50=>556,51=>556,52=>556,53=>556,54=>556,55=>556,56=>556,57=>556,58=>278,59=>278,60=>584,61=>584,62=>584,63=>556,
        64=>1015,65=>667,66=>667,67=>722,68=>722,69=>667,70=>611,71=>778,72=>722,73=>278,74=>500,75=>667,76=>556,77=>833,78=>722,79=>778,
        80=>667,81=>778,82=>722,83=>667,84=>611,85=>722,86=>667,87=>944,88=>667,89=>667,90=>611,91=>278,92=>278,93=>278,94=>469,95=>556,
        96=>333,97=>556,98=>556,99=>500,100=>556,101=>556,102=>278,103=>556,104=>556,105=>222,106=>222,107=>500,108=>222,109=>833,110=>556,111=>556,
        112=>556,113=>556,114=>333,115=>500,116=>278,117=>556,118=>500,119=>722,120=>500,121=>500,122=>500,123=>334,124=>260,125=>334,126=>584,
    ];
    private const W_BOLD = [
        32=>278,33=>333,34=>474,35=>556,36=>556,37=>889,38=>722,39=>238,40=>333,41=>333,42=>389,43=>584,44=>278,45=>333,46=>278,47=>278,
        48=>556,49=>556,50=>556,51=>556,52=>556,53=>556,54=>556,55=>556,56=>556,57=>556,58=>333,59=>333,60=>584,61=>584,62=>584,63=>611,
        64=>975,65=>722,66=>722,67=>722,68=>722,69=>667,70=>611,71=>778,72=>722,73=>278,74=>556,75=>722,76=>611,77=>833,78=>722,79=>778,
        80=>667,81=>778,82=>722,83=>667,84=>611,85=>722,86=>667,87=>944,88=>667,89=>667,90=>611,91=>333,92=>278,93=>333,94=>584,95=>556,
        96=>333,97=>556,98=>611,99=>556,100=>611,101=>556,102=>333,103=>611,104=>611,105=>278,106=>278,107=>556,108=>278,109=>889,110=>611,111=>611,
        112=>611,113=>611,114=>389,115=>556,116=>333,117=>611,118=>556,119=>778,120=>556,121=>556,122=>500,123=>389,124=>280,125=>389,126=>584,
    ];

    public function __construct(string $format = 'A4')
    {
        [$this->w, $this->h] = $format === 'A5' ? [148, 210] : [210, 297];
    }

    public function pageWidth(): float { return $this->w; }
    public function contentWidth(): float { return $this->w - $this->lm - $this->rm; }

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->y = $this->tm;
    }

    private function out(string $s): void
    {
        $this->pages[count($this->pages) - 1] .= $s . "\n";
    }

    /** UTF-8 -> WinAnsi (cp1252). */
    public static function enc(string $s): string
    {
        $r = @iconv('UTF-8', 'CP1252//TRANSLIT', $s);
        return $r === false ? (string) mb_convert_encoding($s, 'Windows-1252', 'UTF-8') : $r;
    }

    public function setFont(bool $bold, float $size): void
    {
        $this->font = $bold ? 'F2' : 'F1';
        $this->size = $size;
    }

    public function setColor(string $hex): void
    {
        $hex = ltrim($hex, '#');
        $this->color = [hexdec(substr($hex, 0, 2)) / 255, hexdec(substr($hex, 2, 2)) / 255, hexdec(substr($hex, 4, 2)) / 255];
    }

    public function textWidth(string $utf8): float
    {
        $t = self::enc($utf8);
        $tab = $this->font === 'F2' ? self::W_BOLD : self::W_REG;
        $w = 0;
        $base = 'aaaaaaaceeeeiiiinooooouuuuyy';
        for ($i = 0, $n = strlen($t); $i < $n; $i++) {
            $c = ord($t[$i]);
            if (isset($tab[$c])) {
                $w += $tab[$c];
            } elseif ($c >= 0xC0) {
                $w += $c < 0xE0 ? 667 : 556; // lettres accentuées ≈ lettre de base
            } else {
                $w += 556;
            }
        }
        return $w * $this->size / 1000 / $this->k;
    }

    private static function esc(string $s): string
    {
        return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $s);
    }

    /** Texte à la position (x, y = ligne de base). */
    public function text(float $x, float $y, string $utf8): void
    {
        [$r, $g, $b] = $this->color;
        $this->out(sprintf('BT %.3F %.3F %.3F rg /%s %.2F Tf %.2F %.2F Td (%s) Tj ET',
            $r, $g, $b, $this->font, $this->size, $x * $this->k, ($this->h - $y) * $this->k, self::esc(self::enc($utf8))));
    }

    /** Découpe un texte en lignes tenant dans la largeur $w. */
    public function wrap(string $utf8, float $w): array
    {
        $lignes = [];
        foreach (preg_split('/\R/u', $utf8) as $para) {
            $mots = preg_split('/ +/u', $para);
            $l = '';
            foreach ($mots as $m) {
                $essai = $l === '' ? $m : "$l $m";
                if ($this->textWidth($essai) <= $w || $l === '') {
                    $l = $essai;
                } else {
                    $lignes[] = $l;
                    $l = $m;
                }
            }
            $lignes[] = $l;
        }
        return $lignes;
    }

    /** Paragraphe aligné (L, C, R) ; avance $this->y. */
    public function para(string $utf8, string $align = 'L', float $lh = 0, ?float $x = null, ?float $w = null): void
    {
        $x = $x ?? $this->lm;
        $w = $w ?? $this->contentWidth();
        $lh = $lh ?: $this->size * 0.45;
        foreach ($this->wrap($utf8, $w) as $l) {
            $tx = $x;
            if ($align === 'C') $tx = $x + ($w - $this->textWidth($l)) / 2;
            if ($align === 'R') $tx = $x + $w - $this->textWidth($l);
            $this->y += $lh;
            $this->text($tx, $this->y, $l);
        }
    }

    public function line(float $x1, float $y1, float $x2, float $y2, string $hex = '#173f56', float $wd = 0.3): void
    {
        $c = $this->rgb($hex);
        $this->out(sprintf('%s RG %.2F w %.2F %.2F m %.2F %.2F l S', $c, $wd * $this->k,
            $x1 * $this->k, ($this->h - $y1) * $this->k, $x2 * $this->k, ($this->h - $y2) * $this->k));
    }

    public function rect(float $x, float $y, float $w, float $h, ?string $fill = null, ?string $stroke = null, float $wd = 0.2): void
    {
        $ops = '';
        if ($fill) $ops .= $this->rgb($fill, true) . ' ';
        if ($stroke) $ops .= $this->rgb($stroke) . sprintf(' %.2F w ', $wd * $this->k);
        $op = $fill && $stroke ? 'B' : ($fill ? 'f' : 'S');
        $this->out(sprintf('%s%.2F %.2F %.2F %.2F re %s', $ops, $x * $this->k, ($this->h - $y - $h) * $this->k, $w * $this->k, $h * $this->k, $op));
    }

    private function rgb(string $hex, bool $fill = false): string
    {
        $hex = ltrim($hex, '#');
        return sprintf('%.3F %.3F %.3F %s', hexdec(substr($hex, 0, 2)) / 255, hexdec(substr($hex, 2, 2)) / 255, hexdec(substr($hex, 4, 2)) / 255, $fill ? 'rg' : 'RG');
    }

    /** Saut de page si la hauteur $h ne tient plus. */
    public function ensure(float $h): bool
    {
        if ($this->y + $h > $this->h - $this->bm) {
            $this->addPage();
            return true;
        }
        return false;
    }

    /**
     * Tableau simple : $rows = lignes de cellules (texte), $widths en mm.
     * $opts : header (bool), bold_first_col, first_col_fill, size, pad.
     */
    public function table(array $rows, array $widths, array $opts = []): void
    {
        $size = $opts['size'] ?? 8.5;
        $pad = $opts['pad'] ?? 1.6;
        $lh = $size * 0.42;
        $headerRow = !empty($opts['header']) ? $rows[0] : null;
        foreach ($rows as $ri => $row) {
            $isHeader = !empty($opts['header']) && $ri === 0;
            // hauteur de la ligne
            $cells = [];
            $maxLines = 1;
            foreach ($row as $ci => $txt) {
                $bold = $isHeader || ($ci === 0 && !empty($opts['bold_first_col'])) || (!empty($opts['bold_cells'][$ri][$ci]));
                $sz = $opts['sizes'][$ri][$ci] ?? $size;
                $this->setFont($bold, $sz);
                $lines = $this->wrap((string) $txt, $widths[$ci] - 2 * $pad);
                $cells[] = [$lines, $bold, $sz];
                $maxLines = max($maxLines, count($lines) * ($sz / $size));
            }
            $rh = $maxLines * $lh + 2 * $pad + 0.6;
            if ($this->ensure($rh) && $headerRow && !$isHeader) {
                $this->table([$headerRow], $widths, ['header' => true] + $opts);
            }
            $x = $this->lm;
            foreach ($cells as $ci => [$lines, $bold, $sz]) {
                $fill = $isHeader ? ($opts['header_fill'] ?? '#f2f5f7') : (($ci === 0 && !empty($opts['first_col_fill'])) ? $opts['first_col_fill'] : null);
                $this->rect($x, $this->y, $widths[$ci], $rh, $fill, $opts['border'] ?? '#cfd7dc', 0.25);
                $this->setFont($bold, $sz);
                $this->setColor(($bold && empty($opts['plain_bold_color'])) ? '#173f56' : '#243542');
                $ty = $this->y + $pad;
                foreach ($lines as $l) {
                    $ty += $sz * 0.42;
                    $this->text($x + $pad, $ty, $l);
                }
                $x += $widths[$ci];
            }
            $this->y += $rh;
        }
    }

    /** Image PNG (8 bits, RVB, RVBA, gris, non entrelacée). Retourne false si non prise en charge. */
    public function png(string $file, float $x, float $y, float $w, float $h): bool
    {
        try {
            if (!isset($this->images[$file])) {
                $info = $this->parsePng($file);
                if (!$info) return false;
                $info['n'] = count($this->images) + 1;
                $this->images[$file] = $info;
            }
            $n = $this->images[$file]['n'];
            $this->out(sprintf('q %.2F 0 0 %.2F %.2F %.2F cm /I%d Do Q', $w * $this->k, $h * $this->k, $x * $this->k, ($this->h - $y - $h) * $this->k, $n));
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    private function parsePng(string $file): ?array
    {
        $d = @file_get_contents($file);
        if (!$d || substr($d, 0, 8) !== "\x89PNG\r\n\x1a\n") return null;
        $pos = 8;
        $idat = '';
        $hdr = null;
        while ($pos < strlen($d)) {
            $len = unpack('N', substr($d, $pos, 4))[1];
            $type = substr($d, $pos + 4, 4);
            $chunk = substr($d, $pos + 8, $len);
            if ($type === 'IHDR') $hdr = unpack('Nw/Nh/Cbd/Cct/Ccm/Cfm/Cil', $chunk);
            elseif ($type === 'IDAT') $idat .= $chunk;
            elseif ($type === 'IEND') break;
            $pos += 12 + $len;
        }
        if (!$hdr || $hdr['bd'] !== 8 || $hdr['il'] !== 0 || !in_array($hdr['ct'], [0, 2, 4, 6], true)) return null;
        $w = $hdr['w'];
        $hgt = $hdr['h'];
        $ct = $hdr['ct'];
        if ($ct === 0 || $ct === 2) {
            return ['w' => $w, 'h' => $hgt, 'cs' => $ct === 2 ? 'DeviceRGB' : 'DeviceGray', 'colors' => $ct === 2 ? 3 : 1, 'data' => $idat, 'filter' => 'png', 'smask' => null];
        }
        // Séparer couleur et alpha.
        $raw = gzuncompress($idat);
        $bpp = $ct === 6 ? 4 : 2;
        $stride = $w * $bpp;
        $color = '';
        $alpha = '';
        $prev = str_repeat("\0", $stride);
        $p = 0;
        for ($row = 0; $row < $hgt; $row++) {
            $f = ord($raw[$p]);
            $line = substr($raw, $p + 1, $stride);
            $p += 1 + $stride;
            $cur = $this->unfilter($f, $line, $prev, $bpp);
            $prev = $cur;
            if ($ct === 6) {
                $color .= preg_replace('/(.{3})./s', '$1', $cur);
                $alpha .= preg_replace('/.{3}(.)/s', '$1', $cur);
            } else {
                $color .= preg_replace('/(.)./s', '$1', $cur);
                $alpha .= preg_replace('/.(.)/s', '$1', $cur);
            }
        }
        return ['w' => $w, 'h' => $hgt, 'cs' => $ct === 6 ? 'DeviceRGB' : 'DeviceGray', 'colors' => $ct === 6 ? 3 : 1,
            'data' => gzcompress($color), 'filter' => 'flate', 'smask' => gzcompress($alpha)];
    }

    private function unfilter(int $f, string $line, string $prev, int $bpp): string
    {
        $n = strlen($line);
        if ($f === 0) return $line;
        $out = $line;
        for ($i = 0; $i < $n; $i++) {
            $a = $i >= $bpp ? ord($out[$i - $bpp]) : 0;
            $b = ord($prev[$i]);
            $c = $i >= $bpp ? ord($prev[$i - $bpp]) : 0;
            $x = ord($line[$i]);
            switch ($f) {
                case 1: $v = $x + $a; break;
                case 2: $v = $x + $b; break;
                case 3: $v = $x + (($a + $b) >> 1); break;
                case 4:
                    $pp = $a + $b - $c;
                    $pa = abs($pp - $a); $pb = abs($pp - $b); $pc = abs($pp - $c);
                    $pr = ($pa <= $pb && $pa <= $pc) ? $a : ($pb <= $pc ? $b : $c);
                    $v = $x + $pr; break;
                default: $v = $x;
            }
            $out[$i] = chr($v & 0xFF);
        }
        return $out;
    }

    /** Produit le document PDF. */
    public function output(): string
    {
        $objs = [];
        $add = function (string $body) use (&$objs): int {
            $objs[] = $body;
            return count($objs);
        };
        $add(''); // 1 catalogue (rempli plus tard)
        $add(''); // 2 pages
        $f1 = $add('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>');
        $f2 = $add('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>');
        $xobj = '';
        foreach ($this->images as $img) {
            $smask = '';
            if ($img['smask'] !== null) {
                $sm = $add(sprintf("<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceGray /BitsPerComponent 8 /Filter /FlateDecode /Length %d >>\nstream\n%s\nendstream",
                    $img['w'], $img['h'], strlen($img['smask']), $img['smask']));
                $smask = " /SMask $sm 0 R";
            }
            $decode = $img['filter'] === 'png' ? sprintf(' /DecodeParms << /Predictor 15 /Colors %d /BitsPerComponent 8 /Columns %d >>', $img['colors'], $img['w']) : '';
            $id = $add(sprintf("<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /%s /BitsPerComponent 8 /Filter /FlateDecode%s%s /Length %d >>\nstream\n%s\nendstream",
                $img['w'], $img['h'], $img['cs'], $decode, $smask, strlen($img['data']), $img['data']));
            $xobj .= sprintf(' /I%d %d 0 R', $img['n'], $id);
        }
        $res = $add("<< /Font << /F1 $f1 0 R /F2 $f2 0 R >> /XObject <<$xobj >> >>");
        $kids = [];
        foreach ($this->pages as $content) {
            $z = gzcompress($content);
            $c = $add(sprintf("<< /Filter /FlateDecode /Length %d >>\nstream\n%s\nendstream", strlen($z), $z));
            $kids[] = $add(sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources %d 0 R /Contents %d 0 R >>', $this->w * $this->k, $this->h * $this->k, $res, $c)) . ' 0 R';
        }
        $objs[0] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[1] = sprintf('<< /Type /Pages /Kids [%s] /Count %d >>', implode(' ', $kids), count($kids));
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objs as $i => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n$body\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $o) $pdf .= sprintf("%010d 00000 n \n", $o);
        $pdf .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
        return $pdf;
    }

    public function send(string $filename): void
    {
        $data = $this->output();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($data));
        echo $data;
        exit;
    }
}
