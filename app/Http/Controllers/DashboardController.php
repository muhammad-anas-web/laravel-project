<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CmsClient;
use App\Models\CmsService;
use App\Models\CmsProject;
use App\Models\CmsInvoice;
use App\Models\CmsInvoiceItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Total Counts
        $totalClients = CmsClient::count();
        $totalServices = CmsService::count();
        $totalProjects = CmsProject::count();
        $totalInvoices = CmsInvoice::count();

        // Financial Statistics
        $totalRevenue = CmsInvoiceItem::sum('TotalPrice');
        $totalPendingInvoices = CmsInvoice::where('Status', 'Pending')->count();
        $totalPaidInvoices = CmsInvoice::where('Status', 'Paid')->count();
        $totalOverdueInvoices = CmsInvoice::where('Status', 'Overdue')->count();

        // Monthly Revenue
        $monthlyRevenue = CmsInvoiceItem::select(
                DB::raw('SUM(TotalPrice) as total'),
                DB::raw('MONTH(created_at) as month')
            )
            ->whereYear('created_at', Carbon::now()->year)
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month');

        // Recent Clients
        $recentClients = CmsClient::orderBy('created_at', 'desc')->take(5)->get();

        // Recent Invoices with 'client' and 'items' relationships
        $recentInvoices = CmsInvoice::with(['client', 'invoiceItems'])->orderBy('created_at', 'desc')->take(5)->get();

        // Services Distribution
        $servicesDistribution = CmsService::withCount('invoiceItems')->get()->pluck('invoice_items_count', 'Name');

        return view('cms.dashboard', compact(
            'totalClients',
            'totalServices',
            'totalProjects',
            'totalInvoices',
            'totalRevenue',
            'totalPendingInvoices',
            'totalPaidInvoices',
            'totalOverdueInvoices',
            'monthlyRevenue',
            'recentClients',
            'recentInvoices',
            'servicesDistribution'
        ));
    }
}
