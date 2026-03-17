<?php

namespace App\Http\Controllers;

use App\Models\CmsService;
use Illuminate\Http\Request;

class CmsServiceController extends Controller
{
    /**
     * Display a listing of the services.
     */
    public function index(Request $request)
    {
        // Initialize the query builder
        $query = CmsService::query();

        // Apply filter for service name if provided
        if ($request->filled('searchbyname')) {
            $searchName = $request->input('searchbyname');
            $query->where('Name', 'like', '%' . $searchName . '%');
        }

        // Apply filter for creation date if provided
        if ($request->filled('searchbydate')) {
            $searchDate = $request->input('searchbydate');
            $query->whereDate('created_at', $searchDate);
        }

        // Execute the query with ordering and pagination
        $services = $query->orderBy('created_at', 'desc')->paginate(10);

        // Preserve query parameters in pagination links
        $services->appends($request->all());

        return view('cms.services.index', compact('services'))
            ->with('i', ($services->currentPage() - 1) * $services->perPage());
    }

    /**
     * Show the form for creating a new service.
     */
    public function create()
    {
        return view('cms.services.create');
    }

    /**
     * Store a newly created service in storage.
     */
    public function store(Request $request)
    {
        // Validate the incoming request data
        $request->validate([
            'Name' => 'required|string|max:255',
            'Description' => 'nullable|string|max:255',
            'BasePrice' => 'required|numeric|min:0',
        ]);

        // Create the service
        CmsService::create($request->all());

        // Redirect to the index with success message
        return redirect()->route('cms-services.index')
            ->with('success', 'Service created successfully.');
    }

    /**
     * Display the specified service.
     */
    public function show(CmsService $cmsService)
    {
        return view('cms.services.show', compact('cmsService'));
    }

    /**
     * Show the form for editing the specified service.
     */
    public function edit(CmsService $cmsService)
    {
        return view('cms.services.edit', compact('cmsService'));
    }

    /**
     * Update the specified service in storage.
     */
    public function update(Request $request, CmsService $cmsService)
    {
        // Validate the incoming request data
        $request->validate([
            'Name' => 'required|string|max:255',
            'Description' => 'nullable|string|max:255',
            'BasePrice' => 'required|numeric|min:0',
        ]);

        // Update the service
        $cmsService->update($request->all());

        // Redirect to the index with success message
        return redirect()->route('cms-services.index')
            ->with('success', 'Service updated successfully.');
    }

    /**
     * Remove the specified service from storage.
     */
    public function destroy(CmsService $cmsService)
    {
        $cmsService->delete();

        // Redirect to the index with success message
        return redirect()->route('cms-services.index')
            ->with('success', 'Service deleted successfully.');
    }
}
