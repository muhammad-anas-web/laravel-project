<?php

namespace App\Http\Controllers;

use App\Mail\InvoiceReportMail;
use App\Models\CmsInvoice;
use App\Models\CmsInvoiceItem;
use App\Models\CmsClient;
use App\Models\CmsClientService;
use App\Models\CmsService;
use PDF;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class CmsInvoiceController extends Controller
{
    /**
     * Display a listing of the invoices.
     */
    public function index(Request $request)
    {
        // Start with a base query that eager loads 'client' relationship.
        $query = CmsInvoice::with('client');

        // Filter by client name if provided.
        if ($request->filled('client')) {
            $clientName = $request->input('client');
            $query->whereHas('client', function ($q) use ($clientName) {
                $q->where('Name', 'like', "%{$clientName}%");
            });
        }

        // Filter by invoice date range if provided.
        if ($request->filled('invoice_date_from')) {
            $query->where('InvoiceDate', '>=', $request->input('invoice_date_from'));
        }
        if ($request->filled('invoice_date_to')) {
            $query->where('InvoiceDate', '<=', $request->input('invoice_date_to'));
        }

        // Filter by status if provided.
        if ($request->filled('status')) {
            $query->where('Status', $request->input('status'));
        }

        // Finalize query with order and get results.
        $invoices = $query->orderBy('InvoiceID', 'desc')->get();

        return view('cms.invoices.index', compact('invoices'));
    }


    /**
     * Show the form for creating a new invoice.
     */
    public function create()
    {
        // Fetch clients and services for dropdowns
        $clients = CmsClient::all();
        $services = CmsService::all();
        return view('cms.invoices.create', compact('clients', 'services'));
    }

    /**
     * Store a newly created invoice in storage.
     */
    public function store(Request $request)
    {
        // Validate the incoming request data
        $request->validate([
            'ClientID' => 'required|exists:cms_clients,ClientID',
            'InvoiceDate' => 'required|date',
            'DueDate' => 'required|date|after_or_equal:InvoiceDate',
            'Status' => 'required|in:Pending,Paid,Overdue',
            'items.*.ServiceID' => 'required|exists:cms_services,ServiceID',
            'items.*.Description' => 'nullable|string|max:255',
            'items.*.Quantity' => 'required|integer|min:1',
            'items.*.UnitCost' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {
            // Create the invoice
            $invoice = CmsInvoice::create([
                'ClientID' => $request->ClientID,
                'InvoiceDate' => $request->InvoiceDate,
                'DueDate' => $request->DueDate,
                'Status' => $request->Status,
            ]);

            // Iterate through each item and create invoice items
            foreach ($request->items as $item) {
                CmsInvoiceItem::create([
                    'InvoiceID' => $invoice->InvoiceID,
                    'ServiceID' => $item['ServiceID'],
                    'Description' => $item['Description'],
                    'Quantity' => $item['Quantity'],
                    'UnitCost' => $item['UnitCost'],
                    'TotalPrice' => $item['Quantity'] * $item['UnitCost'],
                ]);
            }
        });

        // Redirect to the index with success message
        return redirect()->route('cms-invoices.index')
            ->with('success', 'Invoice created successfully.');
    }

    /**
     * Display the specified invoice.
     */
    public function show(CmsInvoice $cmsInvoice)
    {
        // Eager load the client and invoice items with services
        $cmsInvoice->load(['client', 'invoiceItems.service']);
        return view('cms.invoices.show', compact('cmsInvoice'));
    }

    /**
     * Show the form for editing the specified invoice.
     */
    public function edit(CmsInvoice $cmsInvoice)
    {
        // Fetch clients and services for dropdowns
        $clients = CmsClient::all();
        $services = CmsService::all();
        // Load invoice items with services
        $cmsInvoice->load(['invoiceItems']);
        return view('cms.invoices.edit', compact('cmsInvoice', 'clients', 'services'));
    }

    /**
     * Update the specified invoice in storage.
     */
    public function update(Request $request, CmsInvoice $cmsInvoice)
    {
        // Validate the incoming request data
        $request->validate([
            'ClientID' => 'required|exists:cms_clients,ClientID',
            'InvoiceDate' => 'required|date',
            'DueDate' => 'required|date|after_or_equal:InvoiceDate',
            'Status' => 'required|in:Pending,Paid,Overdue',
            'items.*.ServiceID' => 'required|exists:cms_services,ServiceID',
            'items.*.Description' => 'nullable|string|max:255',
            'items.*.Quantity' => 'required|integer|min:1',
            'items.*.UnitCost' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $cmsInvoice) {
            // Update the invoice
            $cmsInvoice->update([
                'ClientID' => $request->ClientID,
                'InvoiceDate' => $request->InvoiceDate,
                'DueDate' => $request->DueDate,
                'Status' => $request->Status,
            ]);

            // Handle invoice items
            // Delete existing items
            CmsInvoiceItem::where('InvoiceID', $cmsInvoice->InvoiceID)->delete();

            // Create new invoice items
            foreach ($request->items as $item) {
                CmsInvoiceItem::create([
                    'InvoiceID' => $cmsInvoice->InvoiceID,
                    'ServiceID' => $item['ServiceID'],
                    'Description' => $item['Description'],
                    'Quantity' => $item['Quantity'],
                    'UnitCost' => $item['UnitCost'],
                    'TotalPrice' => $item['Quantity'] * $item['UnitCost'],
                ]);
            }
        });

        // Redirect to the index with success message
        return redirect()->route('cms-invoices.index')
            ->with('success', 'Invoice updated successfully.');
    }

    /**
     * Remove the specified invoice from storage.
     */
    public function destroy(CmsInvoice $cmsInvoice)
    {
        $cmsInvoice->delete();

        // Redirect to the index with success message
        return redirect()->route('cms-invoices.index')
            ->with('success', 'Invoice deleted successfully.');
    }

    /**
     * Fetch the unit cost for a given client and service.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getUnitCost(Request $request)
    {
        $request->validate([
            'ClientID' => 'required|exists:cms_clients,ClientID',
            'ServiceID' => 'required|exists:cms_services,ServiceID',
        ]);

        $clientService = CmsClientService::where('ClientID', $request->ClientID)
            ->where('ServiceID', $request->ServiceID)
            ->first();

        if ($clientService) {
            return response()->json([
                'unit_cost' => $clientService->Price,
            ]);
        } else {
            return response()->json([
                'unit_cost' => 0,
                'message' => 'No custom price set for this client and service.',
            ], 404);
        }
    }

    public function generateAndSendInvoiceReport()
    {
        // Fetch invoice data from database along with related invoice items and client details
        $invoices = CmsInvoice::with(['client', 'invoiceItems'])->get();

        // Prepare data for the PDF
        $data = [
            'invoices' => $invoices,
        ];

        // Generate the PDF
        $pdf = PDF::loadView('reports.invoice_report', $data);

        // Define the file path for saving the PDF
        $filePath = storage_path('app/reports/invoice_report.pdf');

        // Save the generated PDF
        $pdf->save($filePath);

        // Send the email with the report attached
        Mail::to('iamrizwansarwar@gmail.com')->send(new InvoiceReportMail($filePath));

        // Delete the file after sending the email
        unlink($filePath);

        return redirect()->back()->with(['success' => 'Invoice report sent successfully!']);
    }
}
