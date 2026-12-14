<?php

namespace App\Http\Controllers;

use App\Models\ListingPhoto;
use App\Support\Roles;

class ListingPhotoController extends Controller
{
    public function show(ListingPhoto $photo)
    {
        $listing = $photo->itemListing;
        abort_if($listing->listing_status === 'Removed' && ! Roles::isAdmin(auth()->user()), 404);
        abort_if(
            $listing->listing_status === 'Draft' && (int) $listing->owner_id !== (int) auth()->id(),
            404,
        );

        $data = $photo->photo;
        if (is_resource($data)) {
            $data = stream_get_contents($data); // PostgreSQL returns bytea as a stream
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($data) ?: 'image/jpeg';

        return response($data, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
