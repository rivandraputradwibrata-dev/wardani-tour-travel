<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UsersController extends Controller
{
    public function index(Request $request)
    {
        $q = trim($request->input('q', ''));
        $roleFilter = $request->input('role', '');
        $statusFilter = $request->input('status', '');

        $query = User::withCount('bookings')->latest('created_at');

        if ($roleFilter !== '') {
            $query->where('role', $roleFilter);
        }
        if ($statusFilter === 'active') {
            $query->where('email_verified_at', '!=', null);
        } elseif ($statusFilter === 'unverified') {
            $query->whereNull('email_verified_at');
        }
        if ($q !== '') {
            $query->where(function ($c) use ($q) {
                $c->where('name', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%");
            });
        }

        $users = $query->paginate(20)->withQueryString();
        $counts = [
            'total'   => User::count(),
            'admin'   => User::where('role', 'admin')->count(),
            'user'    => User::where('role', 'user')->count(),
        ];

        return view('admin.users.index', compact('users', 'q', 'roleFilter', 'statusFilter', 'counts'));
    }

    public function show(User $user)
    {
        $user->loadCount('bookings');
        $bookings = $user->bookings()->latest('created_at')->take(10)->get();
        return view('admin.users.show', compact('user', 'bookings'));
    }

    public function create()
    {
        return view('admin.users.form', ['item' => new User(['role' => 'user'])]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role'     => ['required', 'in:user,admin'],
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => $request->role,
        ]);

        log_activity('create_user', 'User', $user->id,
            'User "' . $user->name . '" (' . $user->role . ') ditambahkan');

        return redirect()->route('admin.users.show', $user)
            ->with('notice', 'User "' . $user->name . '" berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        abort_unless($user->canLogIn(), 403);

        return view('admin.users.form', ['item' => $user]);
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->canLogIn(), 403);

        $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', "unique:users,email,{$user->id}"],
            'role'     => ['required', 'in:user,admin'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $user->name  = $request->name;
        $user->email = $request->email;
        $user->role  = $request->role;

        if (!empty($request->password)) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        log_activity('update_user', 'User', $user->id,
            'User "' . $user->name . '" diperbarui' . (!empty($request->password) ? ' (password direset)' : ''));

        return redirect()->route('admin.users.show', $user)
            ->with('notice', 'User "' . $user->name . '" diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak dapat menghapus akun yang sedang login.');
        }

        $name = $user->name;
        $user->delete();

        log_activity('delete_user', 'User', $user->id,
            'User "' . $name . '" dihapus');

        return redirect()->route('admin.users.index')
            ->with('notice', 'User "' . $name . '" dihapus.');
    }

    public function resetPassword(Request $request, User $user)
    {
        abort_unless($user->canLogIn(), 403);

        $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user->password = Hash::make($request->password);
        $user->save();

        log_activity('reset_password', 'User', $user->id,
            'Password user "' . $user->name . '" direset');

        return back()->with('notice', 'Password user "' . $user->name . '" berhasil direset.');
    }
}
