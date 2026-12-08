<?php
declare(strict_types=1);
namespace App\Controller;

use App\Repository\InvoiceRepository;
use App\Service\InvoiceCsvExporter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InvoiceController extends AbstractController
{
    /**
     * Downloads all invoices as a CSV file for the accountant.
     *
     * Delegates building the CSV to InvoiceCsvExporter. The Content-Disposition
     * header makes the browser save the file as invoices.csv instead of showing it.
     */
    #[Route('/invoice/download', name: 'app_invoice_download')]
    public function downloadInvoiceCsv(InvoiceCsvExporter $invoiceCsvExporter, InvoiceRepository $invoiceRepository): Response
    {
        $invoices = $invoiceRepository->findAll();
        $invoiceCsv = $invoiceCsvExporter->export($invoices);
        return new Response($invoiceCsv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="invoices.csv"',
        ]);
    }
}
