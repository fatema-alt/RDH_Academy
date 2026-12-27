<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\TrainingKitDistribution;
use App\Models\TrainingMaterial;
use App\Models\TrainingRoom;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminFacilityController extends Controller
{
    public function index(): View
    {
        $rooms = TrainingRoom::withCount('materials')->orderBy('name')->get();
        $materials = TrainingMaterial::with('room')->orderBy('name')->paginate(20, ['*'], 'mat_page');
        $distributions = TrainingKitDistribution::with(['material', 'user', 'batch', 'issuer'])->latest('issued_at')->paginate(15, ['*'], 'dist_page');
        $students = User::whereHas('roles', fn ($q) => $q->where('slug', 'student'))->orderBy('name')->get();
        $batches = Batch::orderBy('name')->get();

        return view('admin.facilities.index', compact('rooms', 'materials', 'distributions', 'students', 'batches'));
    }

    public function storeRoom(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:40', 'unique:training_rooms,code'],
            'capacity' => ['required', 'integer', 'min:1'],
            'location' => ['nullable', 'string', 'max:190'],
            'status' => ['required', 'in:available,occupied,maintenance'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $room = TrainingRoom::create($data);
        AuditLog::record('training_room.created', $room, ['code' => $room->code]);

        return back()->with('status', "Training room {$room->name} added.");
    }

    public function storeMaterial(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['nullable', 'string', 'max:60', 'unique:training_materials,sku'],
            'category' => ['required', 'in:kit,equipment,consumable'],
            'quantity_total' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:30'],
            'training_room_id' => ['nullable', 'exists:training_rooms,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $qty = (int) $data['quantity_total'];
        $material = TrainingMaterial::create(array_merge($data, [
            'quantity_available' => $qty,
            'status' => $qty === 0 ? 'out_of_stock' : ($qty <= 5 ? 'low_stock' : 'in_stock'),
        ]));

        AuditLog::record('training_material.created', $material, ['name' => $material->name, 'qty' => $qty]);

        return back()->with('status', "Material '{$material->name}' added to inventory.");
    }

    public function distributeKit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'training_material_id' => ['required', 'exists:training_materials,id'],
            'user_id' => ['required', 'exists:users,id'],
            'batch_id' => ['nullable', 'exists:batches,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data) {
            $material = TrainingMaterial::whereKey($data['training_material_id'])->lockForUpdate()->firstOrFail();
            if ($material->quantity_available < (int) $data['quantity']) {
                abort(422, 'Insufficient available quantity in inventory.');
            }

            $remaining = $material->quantity_available - (int) $data['quantity'];
            $material->update([
                'quantity_available' => $remaining,
                'status' => $remaining === 0 ? 'out_of_stock' : ($remaining <= 5 ? 'low_stock' : 'in_stock'),
            ]);

            $dist = TrainingKitDistribution::create([
                'training_material_id' => $material->id,
                'user_id' => $data['user_id'],
                'batch_id' => $data['batch_id'] ?? null,
                'issued_by' => auth()->id(),
                'quantity' => (int) $data['quantity'],
                'issued_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);

            AuditLog::record('training_kit.distributed', $dist, ['material' => $material->name, 'qty' => $data['quantity']]);
        });

        return back()->with('status', 'Training kit issued and inventory updated.');
    }
}
