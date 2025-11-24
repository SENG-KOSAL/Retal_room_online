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

        $property = Property::create($data);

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
}