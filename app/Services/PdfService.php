<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

class PdfService
{
    public function download(string $view, array $data, string $filename): Response
    {
        $fontData = base64_encode((string) file_get_contents(resource_path('fonts/NotoSansGujarati-Regular.ttf')));
        $fontBoldData = base64_encode((string) file_get_contents(resource_path('fonts/NotoSansGujarati-Bold.ttf')));
        $logoData = base64_encode((string) file_get_contents(public_path('images/balmukund-logo-luxury-web.png')));
        $featherData = base64_encode((string) file_get_contents(public_path('images/peacock-feather-color-print-v3.png')));
        $krishnaData = base64_encode((string) file_get_contents(public_path('images/lord-krishna-gold-print-v1.png')));
        $cornerData = base64_encode((string) file_get_contents(public_path('images/invoice-corner-ornament-gold-print-v1.png')));
        $customerIconData = base64_encode((string) file_get_contents(public_path('images/print-icon-customer.svg')));
        $invoiceIconData = base64_encode((string) file_get_contents(public_path('images/print-icon-invoice.svg')));
        $locationIconData = base64_encode((string) file_get_contents(public_path('images/print-icon-location.svg')));
        $html = view($view, [
            ...$data,
            'isPdf' => true,
            'pdfFontData' => $fontData,
            'pdfFontBoldData' => $fontBoldData,
            'pdfLogoData' => $logoData,
            'pdfFeatherData' => $featherData,
            'pdfKrishnaData' => $krishnaData,
            'pdfCornerData' => $cornerData,
            'pdfCustomerIconData' => $customerIconData,
            'pdfInvoiceIconData' => $invoiceIconData,
            'pdfLocationIconData' => $locationIconData,
        ])->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Noto Sans Gujarati');
        $options->set('chroot', [resource_path('fonts')]);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
