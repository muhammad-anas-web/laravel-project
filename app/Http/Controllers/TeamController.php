<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Team;
use NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TeamController extends Controller
{
    /**
     * Display a listing of the resource with filters.
     */
    public function index(Request $request)
    {
        $query = Team::query();

        // Filters
        if ($request->filled('FullName')) {
            $query->where('FullName', 'like', '%' . $request->FullName . '%');
        }
        if ($request->filled('Designation')) {
            $query->where('Designation', 'like', '%' . $request->Designation . '%');
        }

        $teams = $query->orderBy('created_at', 'desc')->paginate(10);

        return view('team.index', compact('teams'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('team.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validation
        $validated = $request->validate([
            'FullName' => 'required|string|max:255',
            'Designation' => 'required|string|max:255',
            'Image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'Facebook_link' => 'nullable|url',
            'X_link' => 'nullable|url',
            'Linkedin_link' => 'nullable|url',
            'Instagram_link' => 'nullable|url',
        ]);

        // Handle Image Upload
        if ($request->hasFile('Image')) {
            $imagePath = $request->file('Image')->store('public/images/team');
            $validated['Image'] = basename($imagePath);
        }

        $team = Team::create($validated);

        NotificationService::sendToUser(
            auth()->user()->id,
            'New Team Member Added',
            "Team {$team->FullName} has been added.",
            'Alert',
        );

        return redirect()->route('team.index')->with('success', 'Team member created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Team $team)
    {
        return view('team.edit', compact('team'));
    }

    public function show(Team $team)
    {
        return view('team.show', compact('team'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Team $team)
    {
        // Validation
        $validated = $request->validate([
            'FullName' => 'required|string|max:255',
            'Designation' => 'required|string|max:255',
            'Image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'Facebook_link' => 'nullable|url',
            'X_link' => 'nullable|url',
            'Linkedin_link' => 'nullable|url',
            'Instagram_link' => 'nullable|url',
        ]);

        // Handle Image Upload
        if ($request->hasFile('Image')) {
            // Delete old image if exists
            if ($team->Image && Storage::exists('public/images/team/' . $team->Image)) {
                Storage::delete('public/images/team/' . $team->Image);
            }

            $imagePath = $request->file('Image')->store('public/images/team');
            $validated['Image'] = basename($imagePath);
        }

        $team->update($validated);

        return redirect()->route('team.index')->with('success', 'Team member updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Team $team)
    {
        // Delete image if exists
        if ($team->Image && Storage::exists('public/images/team/' . $team->Image)) {
            Storage::delete('public/images/team/' . $team->Image);
        }

        $team->delete();

        return redirect()->route('team.index')->with('success', 'Team member deleted successfully.');
    }
}
