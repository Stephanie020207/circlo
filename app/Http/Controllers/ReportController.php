<?php

namespace App\Http\Controllers;

use App\Models\ItemListing;
use App\Models\Report;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use RuntimeException;

class ReportController extends Controller
{
    private const REASONS = [
        'owner' => [
            'Harassment or bullying',
            'Scam or fraud',
            'Impersonation',
            'Inappropriate behavior',
            'Safety concern',
            'Other',
        ],
        'listing' => [
            'Prohibited or dangerous item',
            'Misleading listing details',
            'Inappropriate content',
            'Scam or fraud',
            'Other',
        ],
    ];

    public function create(ItemListing $listing, string $target): View
    {
        $listing = $this->reportableListing($listing, $target);

        return view('reports.create', [
            'listing' => $listing,
            'owner' => $listing->owner,
            'target' => $target,
            'reasons' => self::REASONS[$target],
        ]);
    }

    public function store(Request $request, ItemListing $listing, string $target): RedirectResponse
    {
        $listing = $this->reportableListing($listing, $target);
        $validated = $request->validate([
            'reason' => ['required', Rule::in(self::REASONS[$target])],
            'description' => ['required', 'string', 'max:2000'],
            'evidence_file' => [
                'nullable',
                'bail',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'extensions:jpg,jpeg,png,pdf',
                'max:10240',
            ],
        ], [
            'reason.required' => 'Choose a reason.',
            'reason.in' => 'Choose a valid reason.',
            'description.required' => 'Tell us what happened.',
            'description.max' => 'Your description must be 2,000 characters or fewer.',
            'evidence_file.file' => 'Choose a valid evidence file.',
            'evidence_file.mimes' => 'Evidence must be a PNG, JPG, or PDF file.',
            'evidence_file.extensions' => 'Evidence must be a PNG, JPG, or PDF file.',
            'evidence_file.max' => 'Evidence must be 10 MB or smaller.',
            'evidence_file.uploaded' => 'Evidence must be 10 MB or smaller.',
        ]);

        $report = new Report;
        $report->reporter_id = $request->user()->id;
        $report->report_type = $target === 'owner' ? 'user' : 'listing';
        $report->reason = $validated['reason'];
        $report->description = $validated['description'];
        $report->target_account_id = $target === 'owner' ? $listing->owner_id : null;
        $report->target_listing_id = $target === 'listing' ? $listing->id : null;

        $evidence = $validated['evidence_file'] ?? null;

        if ($evidence instanceof UploadedFile) {
            $stream = fopen($evidence->getPathname(), 'rb');

            if (! is_resource($stream)) {
                throw new RuntimeException('Unable to read the uploaded evidence file.');
            }

            $report->evidence_file = $stream;
            $report->evidence_filename = mb_substr($evidence->getClientOriginalName(), 0, 255);
            $report->evidence_mime_type = $evidence->getMimeType();
            $report->evidence_size = $evidence->getSize();

            try {
                $report->save();
            } finally {
                fclose($stream);
            }
        } else {
            $report->save();
        }

        return redirect()->route('explore.show', $listing)
            ->with('success', 'Your report has been sent to the campus admins.');
    }

    private function reportableListing(ItemListing $listing, string $target): ItemListing
    {
        abort_unless(array_key_exists($target, self::REASONS), 404);
        abort_unless($listing->listing_status === 'Published', 404);
        abort_if((int) $listing->owner_id === (int) auth()->id(), 403);

        $listing->load([
            'owner:id,name,student_id,member_since,created_at',
            'photos' => fn ($query) => $query->select('id', 'item_listing_id')->orderBy('position'),
        ]);

        return $listing;
    }
}
