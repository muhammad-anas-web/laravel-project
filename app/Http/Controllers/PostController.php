<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
class PostController extends Controller
{
    public function index(Request $request)
    {
        $searchByDate = $request->searchbydate;
        $searchByTitle = $request->searchbytitle;

        $post = Post::query();

        if ($searchByDate) {
            $post = $post->where('Date', 'like', '%' . $searchByDate . '%');
        }

        if ($searchByTitle) {
            $post = $post->where('PostTitle', 'like', '%' . $searchByTitle . '%');
        }

        $post = $post->leftjoin('users', 'users.id', '=', 'blogs.UserID')
            ->get();




        return view('post.index', compact('post'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categories=DB::table('blog_categories')
        ->get();

        return view('post.create',compact('categories'));
    }
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'PostTitle' => 'required',
            'Date' => 'required',
            'Image' => 'required',
        ]);

        if (!empty($request->Image)) {
            $ImageName = time() . '.' . $request->Image->extension();
            $request->Image->move(public_path('images/posts/'), $ImageName);
        } else {
            $ImageName = 'Null';
        }


        $data = [
            'PostTitle' => $request->PostTitle,
            'Description' => $request->input('content'),
            'Date' => $request->Date,
            'Image' => $ImageName,
            'UserID' => Auth::id(),
        ];

        DB::table('blogs')->insert($data);

        return redirect()->route('post.index')
            ->with('success', 'Post Added successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $post = DB::table('blogs')->where('PostID', $id)
        ->leftjoin('users', 'users.id', '=', 'blogs.UserID')->first();

        return view('postdetail', compact('post'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $post = Post::find($id);

        return view('post.edit', compact('post'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate(
            [
                'PostTitle' => 'required',
                'Date' => 'required',

            ]
        );

        $portfolio = DB::table('blogs')->where('PostID', $id)->first();

        if (!empty($request->Image)) {
            $ImageName = time() . '.' . $request->Image->extension();
            $request->Image->move(public_path('images/Posts/'), $ImageName);
        } else {
            $ImageName = $portfolio->Image;
        }

        DB::table('blogs')
            ->where('PostID', $id)
            ->update([
                'PostTitle' => $request->input('PostTitle'),
                'Description' => $request->input('content'),
                'Date' => $request->input('Date'),
                'Image' => $ImageName,
            ]);


        return redirect()->route('post.index')
            ->with('success', 'Post data updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        DB::table('blogs')->where('PostID', $id)->delete();

        return redirect()->route('post.index')->with('success', 'Post deleted successfully.');
    }
}
