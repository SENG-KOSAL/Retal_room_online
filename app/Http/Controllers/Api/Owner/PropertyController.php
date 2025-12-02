<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePropertyRequest;
use App\Http\Requests\UpdatePropertyRequest;
use App\Http\Requests\UploadPropertyPhotosRequest;
use App\Models\Property;
use App\Models\PropertyPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

use App\Models\PropertyAlert;
use Illuminate\Support\Str;
use Carbon\Carbon;


class PropertyController extends Controller
{
    public function __construct()
    {
        // Ensure routes using this controller are authenticated
        $this->middleware('auth:sanctum');
        // Optional: also ensure role via middleware if you registered it
        // $this->middleware('role:owner');
    }

    // List owner's properties
    public function index(Request $request)
    {
        $user = $request->user();
        $properties = Property::with('photos', 'facilities')
            ->where('owner_id', $user->id)
            ->get();

        return response()->json($properties);
    }

    // Create new property
    public function store(StorePropertyRequest $request)
    {
        $data = $request->validated();
        $data['owner_id'] = $request->user()->id;
        $data['availability'] = $data['availability'] ?? true;

        // By default allow public listing (owner posts and it appears)
        $data['is_approved'] = true; // visible by default; admin may later reject

        $property = Property::create($data);

        // If photos were included via multipart, handle them (optional)
        // If you have a separate upload endpoint keep this out; this covers both
        if ($request->hasFile('photos')) {
            /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
            $disk = Storage::disk('public');
            foreach ($request->file('photos') as $file) {
                $path = $file->store("properties/{$property->id}", 'public');
                $url = $disk->url($path);
                $property->photos()->create(['photo_url' => $url]);
            }
        }

        // Run automated checks and create property_alert(s) if needed
        $this->generateAlertsForProperty($property);


        return response()->json($property, 201);
    }

    // Show a property, only if owner
    public function show(Request $request, $id)
    {
        $property = Property::with('photos', 'facilities')->findOrFail($id);
        $this->authorizeOwner($request->user(), $property);

        return response()->json($property);
    }

    // Update property
    public function update(UpdatePropertyRequest $request, $id)
    {
        $property = Property::findOrFail($id);
        $this->authorizeOwner($request->user(), $property);

        $property->update($request->validated());

        return response()->json($property);
    }

    // Delete property and photos
    public function destroy(Request $request, $id)
    {
        $property = Property::with('photos')->findOrFail($id);
        $this->authorizeOwner($request->user(), $property);

        // delete files from storage
        foreach ($property->photos as $photo) {
            if ($photo->photo_url) {
                // photo_url stored via Storage::url -> convert to path if necessary
                // If you stored plain path, delete directly. This assumes you saved path w/o domain.
                $path = parse_url($photo->photo_url, PHP_URL_PATH);
                $path = ltrim($path, '/'); // remove leading slash
                /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
                $disk = Storage::disk('public');
                if ($disk->exists($path)) {
                    $disk->delete($path);
                }
            }
        }

        $property->delete();

        return response()->json(['message' => 'Property deleted']);
    }

    // Upload photos
    public function uploadPhotos(UploadPropertyPhotosRequest $request, $id)
    {
        $property = Property::findOrFail($id);
        $this->authorizeOwner($request->user(), $property);

        $uploaded = [];
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');
        foreach ($request->file('photos') as $file) {
            $path = $file->store("properties/{$property->id}", 'public'); // storage/app/public/properties/{id}/...
            $url = $disk->url($path);

            $photo = PropertyPhoto::create([
                'property_id' => $property->id,
                'photo_url' => $url,
            ]);

            $uploaded[] = $photo;
        }

        return response()->json($uploaded, 201);
    }

    // Delete a single photo
    public function deletePhoto(Request $request, $propertyId, $photoId)
    {
        $property = Property::findOrFail($propertyId);
        $this->authorizeOwner($request->user(), $property);

        $photo = PropertyPhoto::where('property_id', $property->id)->findOrFail($photoId);

        // delete file from storage
        $path = parse_url($photo->photo_url, PHP_URL_PATH);
        $path = ltrim($path, '/');
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');
        if ($disk->exists($path)) {
            $disk->delete($path);
        }

        $photo->delete();

        return response()->json(['message' => 'Photo deleted']);
    }

    // Toggle or set availability
    public function setAvailability(Request $request, $id)
    {
        $property = Property::findOrFail($id);
        $this->authorizeOwner($request->user(), $property);

        $request->validate([
            'availability' => 'required|boolean',
        ]);

        $property->availability = $request->boolean('availability');
        $property->save();

        return response()->json($property);
    }

    // helper: ensure current user is owner
    protected function authorizeOwner($user, Property $property)
    {
        if ($user->id !== $property->owner_id) {
            abort(403, 'Unauthorized: not the owner of this property');
        }
    }
    // public function store(StorePropertyRequest $request)
    // {
    //     $data = $request->validated();
    //     $data['owner_id'] = $request->user()->id;

    //     // By default allow public listing (owner posts and it appears)
    //     $data['is_approved'] = true; // visible by default; admin may later reject

    //     $property = Property::create($data);

    //     // If photos were included via multipart, handle them (optional)
    //     // If you have a separate upload endpoint keep this out; this covers both
    //     if ($request->hasFile('photos')) {
    //         foreach ($request->file('photos') as $file) {
    //             $path = $file->store("properties/{$property->id}", 'public');
    //             $url = Storage::disk('public')->url($path);
    //             $property->photos()->create(['photo_url' => $url]);
    //         }
    //     }

    //     // Run automated checks and create property_alert(s) if needed
    //     $this->generateAlertsForProperty($property);

    //     return response()->json($property, 201);
    // }

    protected function generateAlertsForProperty(Property $property)
    {
        $reasons = [];

        // 1) Missing information
        $missing = [];
        if (empty($property->description)) $missing[] = 'description';
        if (empty($property->location)) $missing[] = 'location';
        if (empty($property->price) && $property->price !== 0) $missing[] = 'price';
        if (empty($property->type)) $missing[] = 'type';
        if (empty($property->stay_type)) $missing[] = 'stay_type';
        if (!empty($missing)) {
            $reasons[] = 'missing_information';
        }

        // 2) Only 1 photo (or no photos)
        $photoCount = $property->photos()->count();
        if ($photoCount <= 1) {
            $reasons[] = 'insufficient_photos';
        }

        // 3) Price too low:
        // Use an env threshold for minimum allowed price or a percentage check.
        // You can set MIN_PROPERTY_PRICE in .env (e.g., 30).
        $minPrice = env('MIN_PROPERTY_PRICE', 30);
        if (is_numeric($property->price) && $property->price < (float) $minPrice) {
            $reasons[] = 'price_too_low';
        } else {
            // optional: detect extremely low price relative to avg price of same type in same location
            $avg = Property::where('location', $property->location)
                ->where('type', $property->type)
                ->where('id', '!=', $property->id)
                ->avg('price');
            if ($avg && $property->price < ($avg * 0.5)) {
                $reasons[] = 'price_unusually_low';
            }
        }

        // 4) Duplicate room detection:
        // Look for same title + same location + price within 10%
        $possibleDuplicate = Property::where('id', '!=', $property->id)
            ->whereRaw('LOWER(title) = ?', [mb_strtolower($property->title)])
            ->whereRaw('LOWER(location) = ?', [mb_strtolower($property->location)])
            ->where('price', '>=', $property->price * 0.9)
            ->where('price', '<=', $property->price * 1.1)
            ->exists();

        if ($possibleDuplicate) {
            $reasons[] = 'possible_duplicate';
        }

        // 5) More than 5 rooms posted in one day (by same owner)
        $startOfDay = Carbon::now()->startOfDay();
        $countToday = Property::where('owner_id', $property->owner_id)
            ->where('created_at', '>=', $startOfDay)
            ->count();
        if ($countToday > 5) {
            $reasons[] = 'too_many_posts_today';
        }

        // If any reasons were found, create an alert record for admin review
        if (!empty($reasons)) {
            PropertyAlert::create([
                'property_id' => $property->id,
                'reasons' => $reasons,
                'status' => 'open',
            ]);

            // Optionally: notify admin via email / in-app notification (out of scope for this snippet)
        }

        // return reasons for debugging if needed
        return $reasons;
    }
}