<?php

namespace App\Http\Controllers;

use App\Models\CompanyHistory;
use Illuminate\Http\Request;

class CompanyHistoryController extends Controller
{
    // Display a listing of the company history
    public function index()
    {
        $histories = CompanyHistory::all(); // Fetch all company histories
        return view('company_history.index', compact('histories'));
    }

    // Show the form for creating a new company history
    public function create()
    {
        return view('company_history.create');
    }

    // Store a newly created company history
    public function store(Request $request)
    {

        $request->validate([
            'Title.*' => 'required|string|max:255',
            'Year.*' => 'required|string|max:255',
            'Description.*' => 'nullable|string|max:255',
        ]);

        if (is_array($request->Title)) {
            foreach ($request->Title as $index => $title) {
                $histories[] = [
                    'Title' => $title,
                    'Year' => $request->Year[$index],
                    'Description' => $request->Description[$index] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        CompanyHistory::insert($histories);

        return redirect()->route('company_history.index')
            ->with('success', 'Company history created successfully.');
    }

    public function show($id)
    {
        $history = CompanyHistory::findOrFail($id);
        return view('company_history.show', compact('history'));
    }

    public function edit($id)
    {
        $history = CompanyHistory::findOrFail($id);
        return view('company_history.edit', compact('history'));
    }

    // Update the specified company history
    public function update(Request $request, $id)
    {
        $request->validate([
            'Title' => 'required|string|max:255',
            'Year' => 'required|string|max:255',
            'Description' => 'nullable|string|max:255',
        ]);

        $history = CompanyHistory::findOrFail($id);
        $history->update($request->all());

        return redirect()->route('company_history.index')
            ->with('success', 'Company history updated successfully.');
    }

    public function destroy($id)
    {
        $history = CompanyHistory::findOrFail($id);
        $history->delete();

        return redirect()->route('company_history.index')
            ->with('success', 'Company history deleted successfully.');
    }
}
