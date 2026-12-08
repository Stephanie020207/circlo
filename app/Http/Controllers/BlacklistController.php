<?php

namespace App\Http\Controllers;

use App\Models\BorrowerBlacklist;
use App\Models\SharingRequest;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Http\Request;

class BlacklistController extends Controller
{
    // The lender's list of blocked borrowers
    public function index()
    {
        $blocked = BorrowerBlacklist::where('owner_id', auth()->id())
            ->with('blockedUser:id,name,student_id')
            ->latest()
            ->get();

        return view('blacklist.index', compact('blocked'));
    }

    // Blacklist a borrower: they can no longer request this lender's items
    public function store(Request $request, User $user)
    {
        abort_if((int) $user->id === (int) auth()->id() || Roles::isAdmin($user), 403);

        $data = $request->validate(['reason' => 'nullable|string|max:255']);

        BorrowerBlacklist::firstOrCreate(
            ['owner_id' => auth()->id(), 'blocked_user_id' => $user->id],
            ['reason' => $data['reason'] ?? null]
        );

        // Their pending requests for this lender's items are rejected right away
        SharingRequest::where('status', 'Pending')
            ->where('requester_id', $user->id)
            ->whereHas('itemListing', fn ($l) => $l->where('owner_id', auth()->id()))
            ->get()
            ->each(function (SharingRequest $r) {
                $r->status = 'Rejected';
                $r->rejection_reason = 'The owner is not accepting requests from you.';
                $r->save();
            });

        return back()->with('success', $user->name . ' has been blacklisted. They can no longer request your items.');
    }

    public function destroy(User $user)
    {
        BorrowerBlacklist::where('owner_id', auth()->id())
            ->where('blocked_user_id', $user->id)
            ->delete();

        return back()->with('success', $user->name . ' has been removed from your blacklist.');
    }
}
