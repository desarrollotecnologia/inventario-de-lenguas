<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$mdPath = __DIR__.'/../docs/entrega-documentacion-proyecto.md';
$pdfPath = __DIR__.'/../docs/entrega-documentacion-proyecto.pdf';

$md = file_get_contents($mdPath);
if ($md === false) {
    fwrite(STDERR, "No se pudo leer el markdown.\n");
    exit(1);
}

$html = htmlspecialchars($md, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$html = preg_replace('/^###### (.+)$/m', '<h6>$1</h6>', $html) ?? $html;
$html = preg_replace('/^##### (.+)$/m', '<h5>$1</h5>', $html) ?? $html;
$html = preg_replace('/^#### (.+)$/m', '<h4>$1</h4>', $html) ?? $html;
$html = preg_replace('/^### (.+)$/m', '<h3>$1</h3>', $html) ?? $html;
$html = preg_replace('/^## (.+)$/m', '<h2>$1</h2>', $html) ?? $html;
$html = preg_replace('/^# (.+)$/m', '<h1>$1</h1>', $html) ?? $html;
$html = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $html) ?? $html;
$html = preg_replace('/`([^`]+)`/', '<code>$1</code>', $html) ?? $html;
$html = preg_replace('/^---$/m', '<hr>', $html) ?? $html;
$html = preg_replace('/^\|(.+)\|$/m', '@@ROW@@$1@@END@@', $html) ?? $html;

$lines = explode("\n", $html);
$out = [];
$inTable = false;
$inCode = false;
$inUl = false;
$firstRow = false;

foreach ($lines as $line) {
    $trim = trim($line);

    if (preg_match('/^```/', $trim) === 1) {
        if ($inUl) {
            $out[] = '</ul>';
            $inUl = false;
        }
        if (! $inCode) {
            $out[] = '<pre><code>';
            $inCode = true;
        } else {
            $out[] = '</code></pre>';
            $inCode = false;
        }

        continue;
    }

    if ($inCode) {
        $out[] = $line;

        continue;
    }

    if (str_starts_with($trim, '@@ROW@@')) {
        if ($inUl) {
            $out[] = '</ul>';
            $inUl = false;
        }
        $raw = str_replace(['@@ROW@@', '@@END@@'], '', $trim);
        $cells = explode('|', $raw);
        $isSep = true;
        foreach ($cells as $c) {
            $c = trim($c);
            if ($c !== '' && preg_match('/^[\s:\-]+$/', $c) !== 1) {
                $isSep = false;
                break;
            }
        }
        if ($isSep) {
            continue;
        }
        if (! $inTable) {
            $out[] = '<table border="1" cellpadding="6" cellspacing="0" width="100%">';
            $inTable = true;
            $firstRow = true;
        }
        $tag = $firstRow ? 'th' : 'td';
        $out[] = '<tr>';
        foreach ($cells as $c) {
            $c = trim($c);
            if ($c === '') {
                continue;
            }
            $out[] = '<'.$tag.'>'.$c.'</'.$tag.'>';
        }
        $out[] = '</tr>';
        $firstRow = false;

        continue;
    }

    if ($inTable) {
        $out[] = '</table>';
        $inTable = false;
    }

    if (preg_match('/^\- (.+)$/', $trim, $m) === 1) {
        if (! $inUl) {
            $out[] = '<ul>';
            $inUl = true;
        }
        $out[] = '<li>'.$m[1].'</li>';

        continue;
    }

    if ($inUl) {
        $out[] = '</ul>';
        $inUl = false;
    }

    if ($trim === '') {
        $out[] = '<br>';

        continue;
    }

    if (preg_match('/^<h[1-6]>/', $trim) === 1 || preg_match('/^<hr/', $trim) === 1) {
        $out[] = $trim;

        continue;
    }

    $out[] = '<p>'.$trim.'</p>';
}

if ($inUl) {
    $out[] = '</ul>';
}
if ($inTable) {
    $out[] = '</table>';
}
if ($inCode) {
    $out[] = '</code></pre>';
}

$body = implode("\n", $out);
$full = <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
body{font-family: DejaVu Sans, sans-serif; font-size: 11px; color:#222; line-height:1.35;}
h1{font-size:20px; color:#1a4d2e; border-bottom:2px solid #1a4d2e; padding-bottom:6px;}
h2{font-size:16px; color:#1a4d2e; margin-top:22px; page-break-after: avoid;}
h3{font-size:13px; color:#2d6a4f; margin-top:14px; page-break-after: avoid;}
h4{font-size:12px; color:#40916c;}
table{border-collapse:collapse; margin:8px 0 14px; font-size:10px; page-break-inside: auto;}
th{background:#d8f3dc; text-align:left;}
td,th{border:1px solid #95d5b2; vertical-align:top;}
code,pre{font-size:9px; background:#f4f4f4;}
pre{padding:8px; white-space:pre-wrap;}
ul{margin:4px 0 10px 18px;}
hr{border:none;border-top:1px solid #ccc;margin:16px 0;}
p{margin:4px 0;}
</style>
</head>
<body>
{$body}
</body>
</html>
HTML;

$opt = new Options;
$opt->set('isRemoteEnabled', false);
$opt->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf($opt);
$dompdf->loadHtml($full, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

file_put_contents($pdfPath, $dompdf->output());
echo 'OK '.$pdfPath.' ('.filesize($pdfPath)." bytes)\n";
