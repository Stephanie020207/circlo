@props(['status', 'compact' => false])
@php
    $map = [
        'Pending' => 'bg-amber-100 text-amber-800',
        'Accepted' => 'bg-green-100 text-green-800',
        'Rejected' => 'bg-red-100 text-red-700',
        'Cancelled' => 'bg-slate-200 text-slate-600',
        'Active' => 'bg-blue-100 text-blue-800',
        'Admin' => 'bg-[#edf1ff] text-[#2146d0]',
        'Completed' => 'bg-green-100 text-green-800',
        'Suspended' => 'bg-amber-100 text-amber-800',
        'Removed' => 'bg-red-100 text-red-700',
        'Published' => 'bg-green-100 text-green-800',
        'Available' => 'bg-green-100 text-green-800',
        'Booked' => 'bg-amber-100 text-amber-800',
    ];
    $compactMap = [
        'Active' => ['bg-[#e7f5ef] text-[#16794e]', 'bg-[#16815b]'],
        'Published' => ['bg-[#e7f5ef] text-[#16794e]', 'bg-[#16815b]'],
        'Suspended' => ['bg-[#fff3df] text-[#945900]', 'bg-[#a86a00]'],
        'Removed' => ['bg-[#ffebea] text-[#c33c35]', 'bg-[#cf3f38]'],
        'Admin' => ['bg-[#0e1a4a] text-white', 'bg-white'],
    ];
    $compactStatus = $compactMap[$status] ?? ['bg-[#eef0f4] text-[#626c80]', 'bg-[#748096]'];
@endphp
@if ($compact)
    <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium {{ $compactStatus[0] }}">
        <span class="size-1.5 rounded-full {{ $compactStatus[1] }}" aria-hidden="true"></span>
        {{ $status }}
    </span>
@else
    <span
        class="text-xs rounded-full px-3 py-1 shrink-0 {{ $map[$status] ?? 'bg-slate-200 text-slate-600' }}">{{ $status }}</span>
@endif
