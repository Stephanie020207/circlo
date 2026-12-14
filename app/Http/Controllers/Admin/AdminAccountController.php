<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminAccountController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), ['Active', 'Suspended', 'Removed'], true)
            ? $request->query('status')
            : null;
        $like = '%'.mb_strtolower($q).'%';

        $accounts = User::query()
            ->select('users.*')
            ->selectRaw("(select count(*) from transactions t join sharing_requests sr on sr.id = t.sharing_request_id join item_listings il on il.id = sr.item_listing_id where t.status = 'Active' and (sr.requester_id = users.id or il.owner_id = users.id)) as active_count")
            ->when($status !== null, function ($query) use ($status) {
                Roles::students($query);
                $query->where('account_status', $status);
            })
            ->when($q !== '', fn ($query) => $query->where(fn ($accountQuery) => $accountQuery
                ->whereRaw('LOWER(name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(student_id) LIKE ?', [$like])))
            ->orderByRaw("CASE WHEN role = 'admin' THEN 1 ELSE 0 END")
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.accounts.index', compact('accounts', 'q', 'status'));
    }

    public function suspend(User $user): RedirectResponse
    {
        $this->guardTarget($user);

        if ($user->account_status !== 'Active') {
            return back()->with('error', 'Only an active account can be suspended (current status: '.$user->account_status.').');
        }

        $user->account_status = 'Suspended';
        $user->save();

        return back()->with('success', $user->name."'s account has been suspended.");
    }

    public function reactivate(User $user): RedirectResponse
    {
        $this->guardTarget($user);

        if ($user->account_status !== 'Suspended') {
            return back()->with('error', 'Only a suspended account can be reactivated (current status: '.$user->account_status.').');
        }

        $user->account_status = 'Active';
        $user->save();

        return back()->with('success', $user->name."'s account has been reactivated.");
    }

    public function remove(User $user): RedirectResponse
    {
        $this->guardTarget($user);

        if ($user->account_status === 'Removed') {
            return back()->with('error', 'This account has already been removed.');
        }

        $user->account_status = 'Removed';
        $user->save();

        return back()->with('success', $user->name."'s account has been removed.");
    }

    private function guardTarget(User $user): void
    {
        abort_if(Roles::isAdmin($user) || (int) $user->id === (int) auth()->id(), 403);
    }
}
