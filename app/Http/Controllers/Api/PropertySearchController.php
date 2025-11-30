<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PropertySearchRequest;
use App\Models\Property;

class PropertySearchController extends Controller
{
    /**
     * GET /api/properties
     * Search & filter properties for students (public)
     */
    public function index(PropertySearchRequest $request)
    {
        $validated = $request->validated();

        $query = Property::query()->with(['photos', 'facilities', 'owner']);

        // text search: title / description
        if (!empty($validated['q'])) {
            $q = trim($validated['q']);
            // simple searchable fields: title and description
            $query->where(function ($qBuild) use ($q) {
                $qLower = mb_strtolower($q);
                // use LOWER to be case-insensitive across DBs
                $qBuild->whereRaw('LOWER(title) LIKE ?', ["%{$qLower}%"])
                       ->orWhereRaw('LOWER(description) LIKE ?', ["%{$qLower}%"]);
            });
        }

        // price range
        if (isset($validated['min_price'])) {
            $query->where('price', '>=', $validated['min_price']);
        }
        if (isset($validated['max_price'])) {
            $query->where('price', '<=', $validated['max_price']);
        }

        // location (substring, case-insensitive)
        if (!empty($validated['location'])) {
            $loc = mb_strtolower($validated['location']);
            $query->whereRaw('LOWER(location) LIKE ?', ["%{$loc}%"]);
        }

        // type (allow multiple comma separated)
        if (!empty($validated['type'])) {
            $types = array_filter(array_map('trim', explode(',', $validated['type'])));
            if (!empty($types)) {
                $query->whereIn('type', $types);
            }
        }

        // stay_type
        if (!empty($validated['stay_type'])) {
            $query->where('stay_type', $validated['stay_type']);
        }

        // filter by facilities (comma-separated ids). Return properties that have ALL specified facilities.
        if (!empty($validated['facilities'])) {
            $facilityIds = array_filter(array_map('intval', explode(',', $validated['facilities'])));
            $facilityIds = array_values(array_filter($facilityIds, fn($v) => $v > 0));
            if (!empty($facilityIds)) {
                // require property to have all given facilities
                foreach ($facilityIds as $fid) {
                    $query->whereHas('facilities', function ($q) use ($fid) {
                        $q->where('facilities.id', $fid);
                    });
                }
            }
        }

        // Sorting
        $sort = $validated['sort'] ?? 'newest';
        if ($sort === 'price_asc') {
            $query->orderBy('price', 'asc');
        } elseif ($sort === 'price_desc') {
            $query->orderBy('price', 'desc');
        } else {
            // newest
            $query->orderBy('created_at', 'desc');
        }

        // Pagination
        $perPage = $validated['per_page'] ?? 12;
        $properties = $query->paginate($perPage)->withQueryString();

        // Return paginated resource collection (PropertyResource should be present)
        // Return paginated data as JSON (PropertyResource not present)
        return response()->json($properties->toArray());
    }
}