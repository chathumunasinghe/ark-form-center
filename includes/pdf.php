<?php
/** Tiny dependency-free PDF table writer (A4 landscape, built-in Helvetica). */
final class SimplePdf
{
    private array $pages = [];
    private string $cur = '';
    private float $W = 842, $H = 595, $M = 32, $y = 0;
    private int $pageNo = 0;
    private string $footer;

    public function __construct(private string $title, private string $sub = '') { $this->footer = $title; $this->newPage(); }

    private static function enc(string $s): string
    {
        $s = strtr($s, ['—' => '-', '–' => '-', '“' => '"', '”' => '"', '‘' => "'", '’' => "'", '…' => '...', '•' => '-', '·' => '-', '→' => '>']);
        $s = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s) ?: preg_replace('/[^\x20-\x7E]/', '?', $s);
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $s);
    }
    private function txt(float $x, float $y, string $s, float $size = 9, bool $bold = false): void
    {
        $this->cur .= sprintf("BT /%s %.1f Tf %.2f %.2f Td (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, $x, $this->H - $y, self::enc($s));
    }
    private function width(string $s, float $size, bool $bold = false): float { return strlen(self::enc($s)) * $size * ($bold ? 0.56 : 0.52); }
    private function fit(string $s, float $max, float $size, bool $bold = false): string
    {
        if ($this->width($s, $size, $bold) <= $max) return $s;
        while ($s !== '' && $this->width($s . '...', $size, $bold) > $max) $s = mb_substr($s, 0, -1);
        return $s . '...';
    }
    private function newPage(): void
    {
        if ($this->cur !== '') $this->pages[] = $this->cur;
        $this->cur = ''; $this->pageNo++; $this->y = $this->M;
        $this->cur .= "0.12 0.23 0.54 rg 0 " . ($this->H - 6) . " {$this->W} 6 re f 0 g\n";
        $this->txt($this->M, $this->y + 14, $this->title, 15, true);
        if ($this->sub !== '') $this->txt($this->M, $this->y + 29, $this->sub, 9);
        $this->y += 44;
    }
    public function table(array $rows): void
    {
        if (!$rows) { $this->txt($this->M, $this->y + 10, 'No data for this period.', 10); return; }
        $cols = array_keys($rows[0]); $n = count($cols); $avail = $this->W - 2 * $this->M;
        $len = [];
        foreach ($cols as $c) { $m = strlen((string)$c); foreach (array_slice($rows, 0, 200) as $r) $m = max($m, min(40, strlen((string)($r[$c] ?? '')))); $len[$c] = max(6, $m); }
        $tot = array_sum($len); $w = [];
        foreach ($cols as $c) $w[$c] = $avail * $len[$c] / $tot;
        $head = function () use ($cols, $w) {
            $this->cur .= sprintf("0.90 0.93 0.98 rg %.2f %.2f %.2f 16 re f 0 g\n", $this->M, $this->H - $this->y - 12, $this->W - 2 * $this->M);
            $x = $this->M + 3;
            foreach ($cols as $c) { $this->txt($x, $this->y, $this->fit(ucwords(str_replace('_', ' ', (string)$c)), $w[$c] - 5, 8, true), 8, true); $x += $w[$c]; }
            $this->y += 17;
        };
        $head(); $i = 0;
        foreach ($rows as $r) {
            if ($this->y > $this->H - 40) { $this->newPage(); $head(); }
            if ($i++ % 2) $this->cur .= sprintf("0.97 0.97 0.97 rg %.2f %.2f %.2f 13 re f 0 g\n", $this->M, $this->H - $this->y - 9, $this->W - 2 * $this->M);
            $x = $this->M + 3;
            foreach ($cols as $c) { $this->txt($x, $this->y, $this->fit((string)($r[$c] ?? ''), $w[$c] - 5, 8), 8); $x += $w[$c]; }
            $this->y += 13;
        }
    }
    public function output(string $filename): never
    {
        $this->pages[] = $this->cur; $np = count($this->pages); $o = []; $o[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = []; for ($i = 0; $i < $np; $i++) $kids[] = (5 + $i * 2) . ' 0 R';
        $o[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . "] /Count $np >>";
        $o[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $o[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        foreach ($this->pages as $i => $c) {
            $c .= sprintf("BT /F1 7 Tf %.2f 18 Td (%s) Tj ET\n", $this->M, self::enc($this->footer . '  -  Page ' . ($i + 1) . ' of ' . $np));
            $o[5 + $i * 2] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$this->W} {$this->H}] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents " . (6 + $i * 2) . ' 0 R >>';
            $o[6 + $i * 2] = '<< /Length ' . strlen($c) . " >>\nstream\n" . $c . 'endstream';
        }
        ksort($o); $pdf = "%PDF-1.4\n"; $off = [];
        foreach ($o as $k => $v) { $off[$k] = strlen($pdf); $pdf .= "$k 0 obj\n$v\nendobj\n"; }
        $xr = strlen($pdf); $cnt = count($o) + 1;
        $pdf .= "xref\n0 $cnt\n0000000000 65535 f \n"; foreach ($off as $v) $pdf .= sprintf("%010d 00000 n \n", $v);
        $pdf .= "trailer\n<< /Size $cnt /Root 1 0 R >>\nstartxref\n$xr\n%%EOF";
        header('Content-Type: application/pdf'); header('Content-Disposition: attachment; filename="' . $filename . '"'); header('Content-Length: ' . strlen($pdf));
        echo $pdf; exit;
    }
}
