<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ItemListing;
use App\Models\ListingType;
use App\Models\Transaction;
use App\Support\ListingReviewData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ItemListingController extends Controller
{
    public function __construct(private ListingReviewData $listingReviewData) {}

    // UI-07 My Items
    public function index()
    {
        $listings = ItemListing::where('owner_id', auth()->id())
            ->whereIn('listing_status', ['Published', 'Draft'])
            ->with([
                'category',
                'listingType',
                // load only photo ids, never the image bytes
                'photos' => fn ($q) => $q->select('id', 'item_listing_id'),
            ])
            ->latest()
            ->get();

        return view('listings.index', compact('listings'));
    }

    // UI-08 Add New Item (form)
    public function create()
    {
        return view('listings.create', $this->formData());
    }

    // UI-08 save, then UI-09 Item Preview
    public function store(Request $request)
    {
        $listingTypeName = ListingType::query()
            ->whereKey($request->input('listing_type_id'))
            ->value('type_name');
        $validated = $request->validate(
            $this->rules(photosRequired: true, listingTypeName: $listingTypeName),
            $this->messages(),
            $this->validationAttributes($request),
        );
        $validated['price_per_day'] = $listingTypeName === 'Sharing'
            ? 0
            : ($validated['price_per_day'] ?? 0);
        $validated['description'] = $validated['description'] ?? '';

        $listing = DB::transaction(function () use ($validated, $request) {
            $listing = new ItemListing(collect($validated)->except('photos')->all());
            $listing->owner_id = auth()->id();
            $listing->listing_status = 'Draft';
            $listing->save();

            $this->storePhotos($listing, $request->file('photos'));

            return $listing;
        });

        return redirect()->route('listings.show', $listing);
    }

    // UI-09 Item Preview
    public function show(ItemListing $listing)
    {
        $this->ownedListing($listing);

        if ($listing->listing_status !== 'Draft') {
            return redirect()->route('explore.show', $listing);
        }

        $listing->load([
            'category',
            'listingType',
            'owner:id,name,member_since,created_at',
            'photos' => fn ($q) => $q->select('id', 'item_listing_id'),
        ]);

        return view('listings.preview', ['listing' => $listing] + $this->listingReviewData->forListing($listing));
    }

    // UI-10 Edit Item (form)
    public function edit(ItemListing $listing): View
    {
        $this->ownedListing($listing);

        $activeTransaction = Transaction::query()
            ->with('sharingRequest.requester:id,name')
            ->where('status', 'Active')
            ->whereHas('sharingRequest', fn ($query) => $query->where('item_listing_id', $listing->id))
            ->orderBy('end_date')
            ->first();

        $listing->load([
            'photos' => fn ($query) => $query->select('id', 'item_listing_id', 'position'),
        ]);
        $existingPhotos = $listing->photos;

        if (session()->hasOldInput('photo_state_submitted')) {
            $existingPhotoIds = array_map('intval', (array) old('existing_photos', []));
            $existingPhotos = $existingPhotos->whereIn('id', $existingPhotoIds)->values();
        }

        return view('listings.edit', [
            'listing' => $listing,
            'activeTransaction' => $activeTransaction,
            'existingPhotos' => $existingPhotos,
        ] + $this->formData());
    }

    public function update(Request $request, ItemListing $listing): RedirectResponse
    {
        $this->ownedListing($listing);

        if ($listing->hasActiveTransaction()) {
            return $this->blockedByTransaction();
        }

        $listingTypeName = ListingType::query()
            ->whereKey($request->input('listing_type_id'))
            ->value('type_name');
        $validated = $request->validate(
            $this->rules(photosRequired: false, listingTypeName: $listingTypeName, listing: $listing),
            $this->messages(),
            $this->validationAttributes($request),
        );
        $existingPhotoIds = $validated['existing_photos'] ?? [];
        $photoFiles = $validated['photos'] ?? [];
        $photoStateSubmitted = $request->boolean('photo_state_submitted');
        $this->validatePhotoSlots($existingPhotoIds, $photoFiles);
        $validated['price_per_day'] = $listingTypeName === 'Sharing'
            ? 0
            : ($validated['price_per_day'] ?? 0);
        $validated['description'] = $validated['description'] ?? '';

        DB::transaction(function () use ($validated, $existingPhotoIds, $photoFiles, $photoStateSubmitted, $listing) {
            $listing->update(collect($validated)->except(['photos', 'existing_photos'])->all());

            if ($photoStateSubmitted) {
                $listing->photos()->whereNotIn('id', array_values($existingPhotoIds))->delete();
                $this->storePhotos($listing, $photoFiles, $existingPhotoIds);
            } elseif ($photoFiles !== []) {
                $listing->photos()->delete();
                $this->storePhotos($listing, $photoFiles);
            }
        });

        return redirect()->route('listings.show', $listing)->with('success', 'Listing updated.');
    }

    public function publish(ItemListing $listing): RedirectResponse
    {
        $this->ownedListing($listing);
        abort_unless($listing->listing_status === 'Draft', 404);

        $listing->listing_status = 'Published';
        $listing->save();

        return redirect()->route('explore.show', $listing)->with('success', 'Your listing has been published.');
    }

    public function destroy(ItemListing $listing)
    {
        $this->ownedListing($listing);

        if ($listing->hasActiveTransaction()) {
            return $this->blockedByTransaction();
        }

        $listing->listing_status = 'Removed';
        $listing->save();

        return redirect()->route('listings.index')->with('success', 'Listing removed.');
    }

    // ---------- helpers ----------

    private function ownedListing(ItemListing $listing): void
    {
        abort_unless((int) $listing->owner_id === (int) auth()->id(), 403);
        abort_if($listing->listing_status === 'Removed', 404);
    }

    private function blockedByTransaction()
    {
        return redirect()->route('listings.index')->with(
            'error',
            'This listing is in an active transaction. You can edit or delete it after the transaction is completed.'
        );
    }

    private function formData(): array
    {
        $pickupLocations = ItemListing::query()
            ->whereNotNull('pickup_location')
            ->distinct()
            ->orderBy('pickup_location')
            ->pluck('pickup_location');
        $profilePickupPoint = auth()->user()->campus_pickup_point;

        if ($profilePickupPoint) {
            $pickupLocations->push($profilePickupPoint);
        }

        return [
            'categories' => Category::orderBy('category_name')->pluck('category_name', 'id'),
            'types' => ListingType::orderBy('id')->pluck('type_name', 'id'),
            'typeSettings' => ListingType::query()
                ->get(['id', 'max_loan_days', 'min_rental_days'])
                ->keyBy('id'),
            'pickupLocations' => $pickupLocations->unique()->sort()->values(),
        ];
    }

    private function rules(bool $photosRequired, ?string $listingTypeName, ?ItemListing $listing = null): array
    {
        $rules = [
            'item_name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'listing_type_id' => 'required|exists:listing_types,id',
            'condition' => 'required|in:New,Like new,Good,Fair',
            'description' => 'nullable|string',
            'price_per_day' => in_array($listingTypeName, ['Lending', 'Renting'], true)
                ? 'required|numeric|min:0'
                : 'nullable|numeric|min:0',
            'pickup_location' => 'required|string|max:255',
            'availability' => 'sometimes|in:Available,Booked',
            'photos' => ($photosRequired ? 'required' : 'nullable').'|array|max:5',
            'photos.*' => 'bail|file|mimes:jpg,jpeg,png|extensions:jpg,jpeg,png|max:5120',
        ];

        if ($listing) {
            $rules['existing_photos'] = 'nullable|array|max:5';
            $rules['existing_photos.*'] = [
                'required',
                'integer',
                'distinct',
                Rule::exists('listing_photos', 'id')->where('item_listing_id', $listing->id),
            ];
        }

        return $rules;
    }

    private function messages(): array
    {
        return [
            'item_name.required' => 'Enter the item name.',
            'category_id.required' => 'Choose a category.',
            'condition.required' => 'Choose the condition.',
            'condition.in' => 'Choose the condition.',
            'listing_type_id.required' => 'Choose one listing type: Sharing, Lending, or Renting.',
            'price_per_day.required' => 'Enter a daily price for this listing type.',
            'price_per_day.numeric' => 'Enter a valid daily price.',
            'price_per_day.min' => 'The daily price cannot be less than 0.',
            'pickup_location.required' => 'Choose where borrowers pick it up.',
            'photos.required' => 'Add at least one photo of the item.',
            'photos.max' => 'You can add up to 5 photos. Remove one before adding another.',
            'photos.*.mimes' => ':attribute is not a JPG or PNG. Choose a JPG or PNG photo.',
            'photos.*.extensions' => ':attribute is not a JPG or PNG. Choose a JPG or PNG photo.',
            'photos.*.max' => ':attribute is larger than 5 MB. Choose a smaller photo or resize it.',
            'photos.*.uploaded' => ':attribute is larger than 5 MB. Choose a smaller photo or resize it.',
        ];
    }

    private function validationAttributes(Request $request): array
    {
        $photos = $request->file('photos', []);

        if (! is_array($photos)) {
            return [];
        }

        $attributes = [];

        foreach ($photos as $index => $photo) {
            if ($photo instanceof UploadedFile) {
                $attributes["photos.$index"] = $photo->getClientOriginalName();
            }
        }

        return $attributes;
    }

    /**
     * @param  array<int, int|string>  $existingPhotoIds
     * @param  array<int, UploadedFile>  $photos
     */
    private function validatePhotoSlots(array $existingPhotoIds, array $photos): void
    {
        $slots = array_unique(array_merge(array_keys($existingPhotoIds), array_keys($photos)));

        if (count($slots) > 5 || array_diff($slots, range(0, 4)) !== []) {
            throw ValidationException::withMessages([
                'photos' => 'You can add up to 5 photos. Remove one before adding another.',
            ]);
        }
    }

    // photos.photo is a bytea column, so we pass the file as a stream
    private function storePhotos(ItemListing $listing, array $files, array $existingPhotoIds = []): void
    {
        foreach ($files as $index => $file) {
            $stream = fopen($file->getRealPath(), 'rb');
            $existingPhotoId = $existingPhotoIds[$index] ?? null;

            if ($existingPhotoId) {
                $photo = $listing->photos()->whereKey($existingPhotoId)->firstOrFail();
                $photo->photo = $stream;
                $photo->position = (int) $index;
                $photo->save();
            } else {
                $listing->photos()->create([
                    'photo' => $stream,
                    'position' => (int) $index,
                ]);
            }

            fclose($stream);
        }

        foreach ($existingPhotoIds as $index => $existingPhotoId) {
            $listing->photos()->whereKey($existingPhotoId)->update(['position' => (int) $index]);
        }
    }
}
