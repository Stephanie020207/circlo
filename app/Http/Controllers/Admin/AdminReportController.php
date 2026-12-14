<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ItemListing;
use App\Models\Report;
use App\Models\User;
use App\Support\Roles;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    public function index(Request $request, ?string $status = null): View
    {
        $status ??= 'all';

        $statusValues = [
            'all' => null,
            'pending' => 'Pending',
            'resolved' => 'Resolved',
        ];

        abort_unless(array_key_exists($status, $statusValues), 404);

        $validated = $request->validate([
            'report_id' => ['sometimes', 'integer', 'min:1'],
        ]);

        $counts = Report::query()
            ->selectRaw(
                'COUNT(*) AS total_count, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS pending_count, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS resolved_count',
                ['Pending', 'Resolved'],
            )
            ->first();

        $reportsQuery = Report::query()
            ->select([
                'id',
                'reporter_id',
                'report_type',
                'reason',
                'description',
                'severity',
                'status',
                'target_account_id',
                'target_listing_id',
                'created_at',
            ])
            ->with([
                'reporter:id,name',
                'targetAccount:id,name',
                'targetListing:id,item_name',
            ]);

        if ($statusValues[$status] !== null) {
            $reportsQuery->where('status', $statusValues[$status]);
        }

        $reports = (clone $reportsQuery)
            ->latest('created_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $selectedReport = isset($validated['report_id'])
            ? (clone $reportsQuery)->whereKey($validated['report_id'])->firstOrFail()
            : $reports->first();

        return view('admin.reports.index', [
            'reports' => $reports,
            'selectedReport' => $selectedReport,
            'status' => $status,
            'counts' => [
                'all' => (int) ($counts->total_count ?? 0),
                'pending' => (int) ($counts->pending_count ?? 0),
                'resolved' => (int) ($counts->resolved_count ?? 0),
            ],
        ]);
    }

    public function show(Report $report): View
    {
        $report->load([
            'reporter:id,name,student_id',
            'targetAccount:id,name,student_id,account_status,member_since',
            'targetListing:id,item_name,listing_status,owner_id',
            'targetListing.owner:id,name,student_id,account_status,member_since',
            'targetListing.photos' => fn ($query) => $query->select('id', 'item_listing_id')->orderBy('position'),
        ]);

        $targetListing = $report->targetListing;
        $targetAccount = $report->report_type === 'user'
            ? $report->targetAccount
            : $targetListing?->owner;
        $adminAction = DB::table('admin_actions as action')
            ->join('users as admin', 'admin.id', '=', 'action.admin_id')
            ->where('action.report_id', $report->id)
            ->select([
                'action.action_type',
                'action.action_note',
                'action.action_date',
                'admin.name as admin_name',
            ])
            ->first();

        return view('admin.reports.show', [
            'report' => $report,
            'targetListing' => $targetListing,
            'targetAccount' => $targetAccount,
            'listingPhoto' => $targetListing?->photos->first(),
            'adminAction' => $adminAction,
            'canRemoveListing' => $report->status === 'Pending'
                && $report->report_type === 'listing'
                && $targetListing?->listing_status === 'Published',
            'canSuspendUser' => $report->status === 'Pending'
                && $targetAccount?->account_status === 'Active'
                && ! Roles::isAdmin($targetAccount)
                && (int) $targetAccount?->id !== (int) auth()->id(),
        ]);
    }

    public function downloadEvidence(Report $report): StreamedResponse
    {
        $content = $report->evidence_file;
        abort_if($content === null, 404);

        if (is_resource($content)) {
            $content = stream_get_contents($content);
        }

        if (! is_string($content)) {
            throw new RuntimeException('Unable to read the report evidence file.');
        }

        $filename = $report->evidence_filename ?? "report-{$report->id}-evidence.bin";
        $filename = basename(str_replace('\\', '/', $filename));
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename);

        if (! is_string($filename) || $filename === '' || $filename === '.' || $filename === '..') {
            $filename = "report-{$report->id}-evidence.bin";
        }

        return response()->streamDownload(
            static function () use ($content): void {
                echo $content;
            },
            $filename,
            [
                'Content-Type' => 'application/octet-stream',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    public function dismiss(Report $report): RedirectResponse
    {
        return $this->resolveReport(
            $report,
            'Dismiss',
            'The report was dismissed without further action.',
            null,
            'Report dismissed and marked as resolved.',
        );
    }

    public function removeListing(Report $report): RedirectResponse
    {
        return $this->resolveReport(
            $report,
            'Remove listing',
            'The reported listing was removed.',
            static function (Report $lockedReport): ?string {
                abort_unless($lockedReport->report_type === 'listing', 404);

                $listing = ItemListing::query()
                    ->lockForUpdate()
                    ->findOrFail($lockedReport->target_listing_id);

                if ($listing->listing_status !== 'Published') {
                    return 'Only a published listing can be removed from a report.';
                }

                $listing->listing_status = 'Removed';
                $listing->save();

                return null;
            },
            'Listing removed and report marked as resolved.',
        );
    }

    public function suspendUser(Report $report): RedirectResponse
    {
        return $this->resolveReport(
            $report,
            'Suspend user',
            'The reported account was suspended.',
            static function (Report $lockedReport): ?string {
                if ($lockedReport->report_type === 'user') {
                    $targetUserId = $lockedReport->target_account_id;
                } elseif ($lockedReport->report_type === 'listing') {
                    $listing = ItemListing::query()
                        ->lockForUpdate()
                        ->findOrFail($lockedReport->target_listing_id);
                    $targetUserId = $listing->owner_id;
                } else {
                    abort(404);
                }

                abort_if($targetUserId === null, 404);

                $targetUser = User::query()->lockForUpdate()->findOrFail($targetUserId);
                abort_if(
                    Roles::isAdmin($targetUser) || (int) $targetUser->id === (int) auth()->id(),
                    403,
                );

                if ($targetUser->account_status !== 'Active') {
                    return 'Only an active account can be suspended.';
                }

                $targetUser->account_status = 'Suspended';
                $targetUser->save();

                return null;
            },
            'Account suspended and report marked as resolved.',
        );
    }

    private function resolveReport(
        Report $report,
        string $actionType,
        string $actionNote,
        ?Closure $targetAction,
        string $successMessage,
    ): RedirectResponse {
        $error = DB::transaction(function () use ($report, $actionType, $actionNote, $targetAction): ?string {
            $lockedReport = Report::query()->lockForUpdate()->findOrFail($report->id);

            if ($lockedReport->status !== 'Pending') {
                return 'This report has already been resolved.';
            }

            if ($targetAction !== null) {
                $error = $targetAction($lockedReport);

                if ($error !== null) {
                    return $error;
                }
            }

            $lockedReport->status = 'Resolved';
            $lockedReport->save();

            $actionDate = now();
            DB::table('admin_actions')->insert([
                'admin_id' => auth()->id(),
                'report_id' => $lockedReport->id,
                'action_type' => $actionType,
                'action_note' => $actionNote,
                'action_date' => $actionDate,
                'created_at' => $actionDate,
                'updated_at' => $actionDate,
            ]);

            return null;
        }, attempts: 3);

        if ($error !== null) {
            return redirect()->route('admin.reports.show', $report)->with('error', $error);
        }

        return redirect()->route('admin.reports.show', $report)->with('success', $successMessage);
    }
}
