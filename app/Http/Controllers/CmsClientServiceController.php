<?php

namespace App\Http\Controllers;

use App\Models\CmsClientService;
use App\Models\CmsClient;
use App\Models\CmsService;
use Illuminate\Http\Request;

class CmsClientServiceController extends Controller
{
    /**
     * Display a listing of the client services.
     */
    public function index(Request $request)
    {
        // Initialize the query builder
        $query = CmsClientService::with(['client', 'service']);

        // Apply filter for client name if provided
        if ($request->filled('searchbyclient')) {
            $searchClient = $request->input('searchbyclient');
            $query->whereHas('client', function ($q) use ($searchClient) {
                $q->where('Name', 'like', '%' . $searchClient . '%');
            });
        }

        // Apply filter for service name if provided
        if ($request->filled('searchbyservice')) {
            $searchService = $request->input('searchbyservice');
            $query->whereHas('service', function ($q) use ($searchService) {
                $q->where('Name', 'like', '%' . $searchService . '%');
            });
        }

        // Apply filter for date if provided
        if ($request->filled('searchbydate')) {
            $searchDate = $request->input('searchbydate');
            $query->whereDate('created_at', $searchDate);
        }

        // Execute the query with ordering and pagination
        $clientServices = $query->orderBy('created_at', 'desc')->paginate(10);

        // Preserve query parameters in pagination links
        $clientServices->appends($request->all());

        return view('cms.client_services.index', compact('clientServices'))
            ->with('i', ($clientServices->currentPage() - 1) * $clientServices->perPage());
    }


    /**
     * Show the form for creating a new client service.
     */
    public function create()
    {
        // Fetch clients and services for dropdowns
        $clients = CmsClient::all();
        $services = CmsService::all();
        return view('cms.client_services.create', compact('clients', 'services'));
    }

    /**
     * Store a newly created client service in storage.
     */
    public function store(Request $request)
    {
        // Validate the incoming request data
        $request->validate([
            'ClientID' => 'required|exists:cms_clients,ClientID',
            'ServiceID' => 'required|exists:cms_services,ServiceID',
            'Price' => 'required|numeric|min:0',
        ]);

        // Create the client service
        CmsClientService::create($request->all());

        // Redirect to the index with success message
        return redirect()->route('cms-client-services.index')
            ->with('success', 'Client Service assigned successfully.');
    }

    /**
     * Display the specified client service.
     */
    public function show(CmsClientService $cmsClientService)
    {
        // Eager load client and service relationships
        $cmsClientService->load(['client', 'service']);
        return view('cms.client_services.show', compact('cmsClientService'));
    }

    /**
     * Show the form for editing the specified client service.
     */
    public function edit(CmsClientService $cmsClientService)
    {
        // Fetch clients and services for dropdowns
        $clients = CmsClient::all();
        $services = CmsService::all();
        return view('cms.client_services.edit', compact('cmsClientService', 'clients', 'services'));
    }

    /**
     * Update the specified client service in storage.
     */
    public function update(Request $request, CmsClientService $cmsClientService)
    {
        // Validate the incoming request data
        $request->validate([
            'ClientID' => 'required|exists:cms_clients,ClientID',
            'ServiceID' => 'required|exists:cms_services,ServiceID',
            'Price' => 'required|numeric|min:0',
        ]);

        // Update the client service
        $cmsClientService->update($request->all());

        // Redirect to the index with success message
        return redirect()->route('cms-client-services.index')
            ->with('success', 'Client Service updated successfully.');
    }

    /**
     * Remove the specified client service from storage.
     */
    public function destroy(CmsClientService $cmsClientService)
    {
        $cmsClientService->delete();

        // Redirect to the index with success message
        return redirect()->route('cms-client-services.index')
            ->with('success', 'Client Service deleted successfully.');
    }
}
