<?php

namespace App\Http\Controllers;

use App\Models\CmsPayment;
use Illuminate\Http\Request;
use App\Mail\PaymentNotificationMail;
use App\Models\CmsInvoice;
use App\Models\CmsInvoiceItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class CmsPaymentController extends Controller
{
    // Display filtered payments (index page)
    public function index(Request $request)
    {
        $query = CmsPayment::query();

        // Filters
        if ($request->has('status')) {
            $query->where('PaymentStatus', $request->get('status'));
        }
        if ($request->has('payment_method')) {
            $query->where('PaymentMethod', $request->get('payment_method'));
        }
        if ($request->has('date_from') && $request->has('date_to')) {
            $query->whereBetween('PaymentDate', [$request->get('date_from'), $request->get('date_to')]);
        }

        $payments = $query->paginate(10);

        return view('payments.index', compact('payments'));
    }

    // Show the form to create a new payment
    public function create()
    {
        return view('payments.create');
    }

    // Store a newly created payment in the database
    public function store(Request $request)
    {
        // Validate the incoming request
        $validated = $request->validate([
            'InvoiceID' => 'required|integer',
            'PaymentAmount' => 'required|numeric',
            'PaymentMethod' => 'required|in:Credit Card,PayPal,Bank Transfer,Cash',
            'PaymentStatus' => 'required|in:Pending,Completed,Failed,Refunded'
        ]);

        // Start database transaction
        DB::beginTransaction();

        try {
            // Get the invoice from the database
            $invoice = CmsInvoice::findOrFail($validated['InvoiceID']);

            // Check if the payment amount is greater than the remaining amount on the invoice
            $totalPayments = $invoice->payments->sum('PaymentAmount');
            $invoiceTotalAmount = $invoice->invoiceItems->sum('TotalPrice');
            $remainingAmount = $invoiceTotalAmount - $totalPayments;

            if ($validated['PaymentAmount'] > $remainingAmount) {
                return redirect()->route('payments.index')->with('error', 'Payment amount exceeds the remaining balance of the invoice.');
            }

            // Create the new payment
            $payment = CmsPayment::create($validated);

            // Load related data for the payment
            $payment->load('invoice', 'invoice.client', 'invoice.invoiceItems', 'invoice.payments');

            // Recalculate the total payment for the invoice
            $totalPaymentAmount = $payment->invoice->payments->sum('PaymentAmount');

            // If total payments equal or exceed the invoice total, update the invoice status to Paid
            if ($totalPaymentAmount >= $invoiceTotalAmount) {
                $payment->invoice->update([
                    'Status' => 'Paid',
                ]);
            }

            // Send the payment notification email
            Mail::to('iamrizwansarwar@gmail.com')->send(new PaymentNotificationMail($payment));
            Mail::to($payment->invoice->client->Email)->send(new PaymentNotificationMail($payment));

            // Commit the transaction
            DB::commit();

            // Redirect with success message
            return redirect()->route('payments.index')->with('success', 'Payment created successfully!');
        } catch (\Exception $e) {
            // Rollback transaction in case of error
            DB::rollBack();
            // Return with error message
            $message = 'An error occurred while processing the payment.'. $e;

            return redirect()->route('payments.index')->with('error', $message);
        }
    }


    // Show the form to edit an existing payment
    public function edit($id)
    {
        $payment = CmsPayment::findOrFail($id);
        return view('payments.edit', compact('payment'));
    }

    // Update an existing payment
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'InvoiceID' => 'required|integer',
            'PaymentAmount' => 'required|numeric',
            'PaymentMethod' => 'required|in:Credit Card,PayPal,Bank Transfer,Cash',
            'PaymentStatus' => 'required|in:Pending,Completed,Failed,Refunded'
        ]);

        $payment = CmsPayment::findOrFail($id);
        $payment->update($validated);

        return redirect()->route('payments.index')->with('success', 'Payment updated successfully!');
    }

    // Delete a payment
    public function destroy($id)
    {
        $payment = CmsPayment::findOrFail($id);
        $payment->delete();

        return redirect()->route('payments.index')->with('success', 'Payment deleted successfully!');
    }

    public function fetchInvoice($invoiceID)
    {
        $invoice = CmsInvoice::find($invoiceID);
        $invoiceItems = CmsInvoiceItem::where('InvoiceID', $invoiceID)->get();

        return response()->json([
            'invoice' => $invoice,
            'items' => $invoiceItems
        ]);
    }
}
