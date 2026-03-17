<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $query = User::query();

        // Search by name or email
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        // Filter by role
        if ($request->has('role') && !empty($request->role)) {
            $query->whereHas('roles', function ($q) use ($request) {
                $q->where('name', $request->role);
            });
        }

        $data = $query->orderBy('id', 'DESC')->paginate(5);

        // Get all roles for filter dropdown
        $roles = Role::pluck('name', 'name')->all();

        return view('users.index', compact('data', 'roles'))
            ->with('i', ($request->input('page', 1) - 1) * 5);
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $roles = Role::pluck('name', 'name')->all();
        return view('users.create', compact('roles'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // Validate the incoming request
        $this->validate($request, [
            'name' => 'required',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|same:confirm-password',
            'roles' => 'required',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', // Add validation
        ]);

        $input = $request->all();

        // Hash the password
        $input['password'] = Hash::make($input['password']);

        // Handle Profile Picture Upload
        if ($request->hasFile('profile_picture')) {
            $input['profile_picture'] = $this->uploadProfilePicture($request->file('profile_picture'), $input['name']);
        }

        // Create the user record in the database
        $user = User::create($input);

        // Assign the selected roles to the user
        $user->assignRole($request->input('roles'));

        // Redirect back to the users index with success message
        return redirect()->route('users.index')
            ->with('success', 'User created successfully');
    }



    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $user = User::find($id);
        return view('users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $user = User::find($id);
        $roles = Role::pluck('name', 'name')->all();
        $userRole = $user->roles->pluck('name', 'name')->all();

        return view('users.edit', compact('user', 'roles', 'userRole'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        // Validate the incoming request
        $this->validate($request, [
            'name' => 'required',
            'email' => 'required|email|unique:users,email,' . $id,
            'password' => 'same:confirm-password',
            'roles' => 'required',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $input = $request->all();

        $user = User::find($id);

        // Check if a new picture was uploaded
        if ($request->hasFile('profile_picture')) {
            // If user already has a profile picture, delete it
            if ($user->profile_picture && Storage::exists('public/images/users/' . $user->profile_picture)) {
                Storage::delete('public/images/users/' . $user->profile_picture);
            }

            // Upload the new profile picture and assign the path
            $input['profile_picture'] = $this->uploadProfilePicture($request->file('profile_picture'), $input['name']);
        }

        // Handle password update if provided
        if (!empty($input['password'])) {
            $input['password'] = Hash::make($input['password']);
        } else {
            $input = Arr::except($input, ['password']);
        }

        // Update the user record
        $user->update($input);

        // Remove existing roles and assign the new ones
        DB::table('model_has_roles')->where('model_id', $id)->delete();
        $user->assignRole($request->input('roles'));

        // Redirect back to the users index with success message
        return redirect()->route('users.index')
            ->with('success', 'User updated successfully');
    }


    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        User::find($id)->delete();
        return redirect()->route('users.index')
            ->with('success', 'User deleted successfully');
    }

    private function uploadProfilePicture($file, $userName)
    {
        // Generate a unique name for the image (slug the name + timestamp)
        $name = Str::slug($userName) . '_' . time() . '.' . $file->getClientOriginalExtension();

        // Store the image in the 'storage/images/users' directory under public storage
        $path = $file->storeAs('images/users', $name, 'public');

        return $name;
    }
}
