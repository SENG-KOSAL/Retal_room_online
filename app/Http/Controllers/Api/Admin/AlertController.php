<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\PropertyAlert;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class AlertController extends Controller
{
    public function __construct()
    {
        // Require authentication; perform role checks inside methods to avoid middleware alias issues
        $this->middleware(['auth:sanctum']);
    }

    // List alerts (filter by status optional)
    public function index(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            abort(403, 'Only admins allowed');
        }

        $status = $request->query('status'); // open, info_requested, resolved
        $query = PropertyAlert::with(['property.owner', 'admin']);

        if ($status) {
            $query->where('status', $status);
        } else {
            $query->where('status', 'open');
        }

        $perPage = (int) $request->query('per_page', 25);
        $alerts = $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();

        return response()->json($alerts);
    }

    // Show a single alert
    public function show($id)
    {
        $user = request()->user();
        if (! $user || $user->role !== 'admin') {
            abort(403, 'Only admins allowed');
        }

        $alert = PropertyAlert::with(['property.photos','property.facilities','property.owner'])->findOrFail($id);
        return response()->json($alert);
    }

    /**
     * Act on an alert:
     * POST /api/admin/alerts/{id}/action
     * body: { "action": "approved"|"rejected"|"info_requested", "notes": "..." }
     */
    public function action(Request $request, $id)
    {
        if ($request->user()->role !== 'admin') {
            abort(403, 'Only admins allowed');
        }

        $alert = PropertyAlert::findOrFail($id);

        $validated = $request->validate([
            'action' => ['required', Rule::in(['approved','rejected','info_requested'])],
            'notes' => 'nullable|string|max:2000',
        ]);

        $action = $validated['action'];
        $alert->action = $action;
        $alert->admin_id = $request->user()->id;
        $alert->admin_notes = $validated['notes'] ?? null;
        $alert->status = $action === 'info_requested' ? 'info_requested' : 'resolved';
        $alert->resolved_at = $action === 'info_requested' ? null : Carbon::now();
        $alert->save();

        // Update the property according to admin action
        $property = Property::find($alert->property_id);
        if ($property) {
            if ($action === 'approved') {
                $property->is_approved = true;
                $property->approved_by = $request->user()->id;
                $property->approved_at = Carbon::now();
                $property->save();
            } elseif ($action === 'rejected') {
                // mark not approved and optionally remove from public list
                $property->is_approved = false;
                $property->save();
            } elseif ($action === 'info_requested') {
                // Do not change approval; optionally add a flag status on property in future
            }
        }

        // Optionally notify owner (email/in-app) -- out of scope here.

        return response()->json([
            'message' => 'Action recorded',
            'alert' => $alert,
            'property' => $property,
        ]);
    }
}