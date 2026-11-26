<?php

use Dompdf\Dompdf;
use Dompdf\Options;

class PdfService
{
    public static function salesDocument(array $data): string
    {
        $autoload = ROOT . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            throw new RuntimeException('Dompdf est absent : exécutez composer install.');
        }
        require_once $autoload;

        $logoSrc = company_logo_data_uri();
        if ($logoSrc === null) {
            $logo = ROOT . '/public/assets/images/logo.png';
            $logoData = file_get_contents($logo);
            if ($logoData === false) {
                throw new RuntimeException('Impossible de lire le logo du document.');
            }
            $logoSrc = 'data:image/png;base64,' . base64_encode($logoData);
        }

        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require ROOT . '/app/views/sales/print.php';
            $content = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $css = <<<'CSS'
            @page { margin: 35px; }
            body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #212529; }
            .d-flex { display: table; width: 100%; }
            .d-flex > div { display: table-cell; width: 50%; vertical-align: top; }
            .text-end { text-align: right; }
            .print-logo { width: 70px; height: 70px; display: block; }
            .h3 { font-size: 20px; } .h4 { font-size: 16px; }
            .text-uppercase { text-transform: uppercase; }
            .small { font-size: 10px; } .text-muted { color: #6c757d; }
            .fw-bold { font-weight: bold; }
            .mb-2 { margin-bottom: 8px; } .mb-4 { margin-bottom: 24px; }
            .mt-5 { margin-top: 40px; }
            .no-print { display: none; }
            .payment-qr { page-break-inside: avoid; margin-top: 16px; }
            .payment-qr img { width: 160px; height: 160px; }
            .border { border: 1px solid #dee2e6; } .rounded { border-radius: 4px; }
            .p-3 { padding: 12px; }
            .table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
            .table th, .table td { border-bottom: 1px solid #dee2e6; padding: 5px; }
            .table th:first-child { text-align: left; }
            .w-auto { width: auto; } .ms-auto { margin-left: auto; }
        CSS;
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml('<!doctype html><html lang="fr"><head><meta charset="utf-8"><style>'
            . $css . '</style></head><body>' . $content . '</body></html>', 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();
        return $dompdf->output();
    }
}
