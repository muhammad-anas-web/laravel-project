<?php

namespace App\Http\Controllers;

use App\Models\Download;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DownloadController extends Controller
{
    public function index()
    {
        $downloads = Download::all();
        return view('downloads.index', compact('downloads'));
    }

    public function create()
    {
        return view('downloads.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'DownloadTitle' => 'required|string|max:255',
            'DownloadFile' => 'required|file|mimes:pdf,doc,docx,txt,zip',
        ]);

        $file = $request->file('DownloadFile');
        $fileName = time() . '_' . $file->getClientOriginalName();
        $file->move(public_path('downloads'), $fileName);

        Download::create([
            'DownloadTitle' => $request->DownloadTitle,
            'DownloadFile' => 'downloads/' . $fileName,
        ]);

        return redirect()->route('download.index')->with('success', 'Download added successfully.');
    }


    public function edit(Download $download)
    {
        return view('downloads.edit', compact('download'));
    }

    public function update(Request $request, Download $download)
    {
        $request->validate([
            'DownloadTitle' => 'required|string|max:255',
            'DownloadFile' => 'nullable|file|mimes:pdf,doc,docx,txt,zip',
        ]);

        if ($request->hasFile('DownloadFile')) {
            if (file_exists(public_path($download->DownloadFile))) {
                unlink(public_path($download->DownloadFile));
            }

            $file = $request->file('DownloadFile');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('downloads'), $fileName);

            $download->DownloadFile = 'downloads/' . $fileName;
        }

        $download->DownloadTitle = $request->DownloadTitle;
        $download->save();

        return redirect()->route('download.index')->with('success', 'Download updated successfully.');
    }


    public function destroy(Download $download)
    {
        Storage::delete($download->DownloadFile);
        $download->delete();

        return redirect()->route('download.index')->with('success', 'Download deleted successfully.');
    }
}
