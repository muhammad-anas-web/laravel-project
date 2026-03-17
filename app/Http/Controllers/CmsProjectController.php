<?php

namespace App\Http\Controllers;

use App\Models\CmsProject;
use App\Models\CmsClient;
use Illuminate\Http\Request;

class CmsProjectController extends Controller
{
    /**
     * Display a listing of the projects.
     */
    public function index(Request $request)
    {
        // Initialize the query builder with eager loading for 'client'
        $query = CmsProject::with(['client']);

        // Apply filter for client name if provided
        if ($request->filled('searchbyclient')) {
            $searchClient = $request->input('searchbyclient');
            $query->whereHas('client', function ($q) use ($searchClient) {
                $q->where('Name', 'like', '%' . $searchClient . '%');
            });
        }

        // Apply filter for project name if provided
        if ($request->filled('searchbyprojectname')) {
            $searchProjectName = $request->input('searchbyprojectname');
            $query->where('ProjectName', 'like', '%' . $searchProjectName . '%');
        }

        // Apply filter for status if provided
        if ($request->filled('searchbystatus')) {
            $searchStatus = $request->input('searchbystatus');
            $query->where('Status', 'like', '%' . $searchStatus . '%');
        }

        // Apply filter for date if provided (search by creation date)
        if ($request->filled('searchbydate')) {
            $searchDate = $request->input('searchbydate');
            $query->whereDate('created_at', $searchDate);
        }

        // Execute the query with ordering and pagination
        $projects = $query->orderBy('created_at', 'desc')->paginate(10);

        // Preserve query parameters in pagination links
        $projects->appends($request->all());

        return view('cms.cms_projects.index', compact('projects'))
            ->with('i', ($projects->currentPage() - 1) * $projects->perPage());
    }

    /**
     * Show the form for creating a new project.
     */
    public function create()
    {
        // Fetch clients for dropdown
        $clients = CmsClient::all();
        return view('cms.cms_projects.create', compact('clients'));
    }

    /**
     * Store a newly created project in storage.
     */
    public function store(Request $request)
    {
        // Validate the incoming request data
        $request->validate([
            'ClientID' => 'required|exists:cms_clients,ClientID',
            'ProjectName' => 'required|string|max:255',
            'Description' => 'nullable|string|max:255',
            'StartDate' => 'required|date',
            'EndDate' => 'nullable|date|after_or_equal:StartDate',
            'Status' => 'required|in:Pending,In Progress,Completed',
        ]);

        // Create the project
        CmsProject::create($request->all());

        // Redirect to the index with success message
        return redirect()->route('cms-projects.index')
            ->with('success', 'Project created successfully.');
    }

    /**
     * Display the specified project.
     */
    public function show(CmsProject $cmsProject)
    {
        // Eager load the client relationship
        $cmsProject->load('client');
        return view('cms.cms_projects.show', compact('cmsProject'));
    }

    /**
     * Show the form for editing the specified project.
     */
    public function edit(CmsProject $cmsProject)
    {
        // Fetch clients for dropdown
        $clients = CmsClient::all();
        return view('cms.cms_projects.edit', compact('cmsProject', 'clients'));
    }

    /**
     * Update the specified project in storage.
     */
    public function update(Request $request, CmsProject $cmsProject)
    {
        // Validate the incoming request data
        $request->validate([
            'ClientID' => 'required|exists:cms_clients,ClientID',
            'ProjectName' => 'required|string|max:255',
            'Description' => 'nullable|string|max:255',
            'StartDate' => 'required|date',
            'EndDate' => 'nullable|date|after_or_equal:StartDate',
            'Status' => 'required|in:Pending,In Progress,Completed',
        ]);

        // Update the project
        $cmsProject->update($request->all());

        // Redirect to the index with success message
        return redirect()->route('cms-projects.index')
            ->with('success', 'Project updated successfully.');
    }

    /**
     * Remove the specified project from storage.
     */
    public function destroy(CmsProject $cmsProject)
    {
        $cmsProject->delete();

        // Redirect to the index with success message
        return redirect()->route('cms-projects.index')
            ->with('success', 'Project deleted successfully.');
    }
}
