<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Http\Request;

class AdminAccountController extends Controller
{
    // UI-21 Account Management: all Student Accounts
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $like = '%' . addcslashes($q, '%_\\') . '%';

        $accounts = Roles::students(User::query())
            ->select('users.*')
            ->selectRaw("(select count(*) from item_listings il where il.owner_id = users.id and il.listing_status = 'Published') as listings_count")
            ->selectRaw("(select count(*) from transactions t join sharing_requests sr on sr.id = t.sharing_request_id join item_listings il2 on il2.id = sr.item_listing_id where t.status = 'Active' and (sr.requester_id = users.id or il2.owner_id = users.id)) as active_count")
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'ilike', $like)
                ->orWhere('email', 'ilike', $like)
                ->orWhere('student_id', 'ilike', $like)))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.accounts.index', compact('accounts', 'q'));
    }

    public function suspend(User $user)
    {
        $this->guardTarget($user);

        if ($user->account_status !== 'Active') {
            return back()->with('error', 'Only an active account can be suspended (current status: ' . $user->account_status . ').');
        }

        $user->account_status = 'Suspended';
        $user->save();

        return back()->with('success', $user->name . "'s account has been suspended.");
    }

    public function remove(User $user)
    {
        $this->guardTarget($user);

        if ($user->account_status === 'Removed') {
            return back()->with('error', 'This account has already been removed.');
        }

        $user->account_status = 'Removed';
        $user->save();

        return back()->with('success', $user->name . "'s account has been removed.");
    }

    private function guardTarget(User $user): void
    {
        abort_if(Roles::isAdmin($user) || (int) $user->id === (int) auth()->id(), 403);
    }
}
