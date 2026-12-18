<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

class PdfService
{
    /**
     * Render view blade ke binary PDF (A4 portrait).
     */
    public function render(string $view, array $data = [], string $orientation = 'portrait'): string
    {
        $options = new Options([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => false,
            'defaultFont' => 'sans-serif',
        ]);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view($view, $data)->render());
        $dompdf->setPaper('A4', $orientation);
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /**
     * Stream PDF ke browser (inline).
     */
    public function stream(string $view, array $data, string $filename, string $orientation = 'portrait'): \Illuminate\Http\Response
    {
        return response($this->render($view, $data, $orientation), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }
}
