<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SiteInfo;
use Illuminate\Support\Facades\Storage;

class SiteInfoController extends Controller
{
    /**
     * Display the create form or redirect to edit if record exists.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        $siteInfo = SiteInfo::first();

        if ($siteInfo) {
            return redirect()->route('siteinfo.edit', $siteInfo->InfoID);
        }

        return view('siteinfo.create');
    }

    /**
     * Store a new SiteInfo record.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'SiteTitle' => 'required|string|max:255',
            'Tagline' => 'nullable|string|max:255',
            'SiteIcon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'SiteUrl' => 'nullable|url|max:255',
            'ShortDescription' => 'nullable|string|max:500',
            'FacebookLink' => 'nullable|url|max:500',
            'XLink' => 'nullable|url|max:255',
            'InstagramLink' => 'nullable|url|max:255',
            'LinkedInLink' => 'nullable|url|max:255',
            'Address' => 'nullable|string|max:255',
            'Email' => 'nullable|email|max:255',
            'PhoneNo' => 'nullable|string|max:255',
        ]);

        // Handle SiteIcon upload
        if ($request->hasFile('SiteIcon')) {
            $imagePath = $request->file('SiteIcon')->store('site_icons', 'public');
            $validated['SiteIcon'] = '/storage/' . $imagePath;
        }

        SiteInfo::create($validated);

        return redirect()->route('siteinfo.edit', SiteInfo::first()->InfoID)
            ->with('success', 'Site information created successfully.');
    }

    /**
     * Show the edit form for the specified SiteInfo.
     *
     * @param  int  $id
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        $siteInfo = SiteInfo::findOrFail($id);
        return view('siteinfo.edit', compact('siteInfo'));
    }

    /**
     * Update the specified SiteInfo record.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $id)
    {
        $siteInfo = SiteInfo::findOrFail($id);

        $validated = $request->validate([
            'SiteTitle' => 'required|string|max:255',
            'Tagline' => 'nullable|string|max:255',
            'SiteIcon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'SiteUrl' => 'nullable|url|max:255',
            'ShortDescription' => 'nullable|string|max:500',
            'FacebookLink' => 'nullable|url|max:500',
            'XLink' => 'nullable|url|max:255',
            'InstagramLink' => 'nullable|url|max:255',
            'LinkedInLink' => 'nullable|url|max:255',
            'Address' => 'nullable|string|max:255',
            'Email' => 'nullable|email|max:255',
            'PhoneNo' => 'nullable|string|max:255',
        ]);

        // Handle SiteIcon upload
        if ($request->hasFile('SiteIcon')) {
            // Delete old icon if exists
            if ($siteInfo->SiteIcon) {
                $oldPath = str_replace('/storage/', '', $siteInfo->SiteIcon);
                Storage::disk('public')->delete($oldPath);
            }

            $imagePath = $request->file('SiteIcon')->store('site_icons', 'public');
            $validated['SiteIcon'] = '/storage/' . $imagePath;
        }

        $siteInfo->update($validated);

        return redirect()->route('siteinfo.edit', $siteInfo->InfoID)
            ->with('success', 'Site information updated successfully.');
    }
}
