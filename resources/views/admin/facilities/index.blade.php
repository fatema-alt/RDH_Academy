@extends('layouts.admin')
@section('title', 'Training Rooms & Materials')
@section('heading', 'Training Rooms, Equipment & Kit Distribution')

@section('content')
<div class="space-y-6 text-xs">
    <div class="grid lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
            <h2 class="font-semibold text-base text-stone-900">Training Rooms</h2>
            <form method="POST" action="{{ route('admin.facilities.rooms.store') }}" class="grid sm:grid-cols-3 gap-2">
                @csrf
                <input type="text" name="name" required placeholder="Room Name *" class="rounded-xl border px-3 py-2">
                <input type="text" name="code" required placeholder="Code (e.g. RM-01) *" class="rounded-xl border px-3 py-2">
                <input type="number" name="capacity" value="20" min="1" required class="rounded-xl border px-3 py-2">
                <input type="text" name="location" placeholder="Campus / Floor" class="rounded-xl border px-3 py-2">
                <select name="status" class="rounded-xl border px-3 py-2">
                    <option value="available">Available</option>
                    <option value="occupied">Occupied</option>
                    <option value="maintenance">Maintenance</option>
                </select>
                <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Add Room</button>
            </form>
            <div class="divide-y divide-stone-100">
                @forelse($rooms as $room)
                    <div class="py-2 flex items-center justify-between">
                        <div><span class="font-semibold">{{ $room->name }}</span> ({{ $room->code }}) · Cap: {{ $room->capacity }}</div>
                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">{{ ucfirst($room->status) }}</span>
                    </div>
                @empty
                    <div class="text-stone-500 py-2">No training rooms configured.</div>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
            <h2 class="font-semibold text-base text-stone-900">Equipment &amp; Kit Inventory</h2>
            <form method="POST" action="{{ route('admin.facilities.materials.store') }}" class="grid sm:grid-cols-3 gap-2">
                @csrf
                <input type="text" name="name" required placeholder="Material / Kit Name *" class="rounded-xl border px-3 py-2">
                <select name="category" class="rounded-xl border px-3 py-2">
                    <option value="kit">Training Kit</option>
                    <option value="equipment">Equipment</option>
                    <option value="consumable">Consumable</option>
                </select>
                <input type="number" name="quantity_total" value="10" min="0" required class="rounded-xl border px-3 py-2">
                <input type="hidden" name="unit" value="pcs">
                <select name="training_room_id" class="rounded-xl border px-3 py-2 sm:col-span-2">
                    <option value="">Unassigned Room</option>
                    @foreach($rooms as $room)<option value="{{ $room->id }}">{{ $room->name }}</option>@endforeach
                </select>
                <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Add Material</button>
            </form>
            <div class="divide-y divide-stone-100">
                @forelse($materials as $mat)
                    <div class="py-2 flex items-center justify-between">
                        <div><span class="font-semibold">{{ $mat->name }}</span> ({{ ucfirst($mat->category) }})</div>
                        <div>Available: <strong>{{ $mat->quantity_available }}</strong> / {{ $mat->quantity_total }}</div>
                    </div>
                @empty
                    <div class="text-stone-500 py-2">No inventory items yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
        <h2 class="font-semibold text-base text-stone-900">Distribute Training Kit to Student</h2>
        <form method="POST" action="{{ route('admin.facilities.distribute') }}" class="grid md:grid-cols-5 gap-2.5">
            @csrf
            <select name="training_material_id" required class="rounded-xl border px-3 py-2">
                <option value="">Select Material *</option>
                @foreach($materials as $mat)<option value="{{ $mat->id }}">{{ $mat->name }} ({{ $mat->quantity_available }} avail)</option>@endforeach
            </select>
            <select name="user_id" required class="rounded-xl border px-3 py-2">
                <option value="">Select Student *</option>
                @foreach($students as $st)<option value="{{ $st->id }}">{{ $st->name }}</option>@endforeach
            </select>
            <select name="batch_id" class="rounded-xl border px-3 py-2">
                <option value="">Batch (Optional)</option>
                @foreach($batches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
            </select>
            <input type="number" name="quantity" value="1" min="1" required class="rounded-xl border px-3 py-2">
            <button class="px-4 py-2 rounded-xl bg-stone-950 text-amber-300 font-semibold cursor-pointer">Issue Kit</button>
        </form>
    </div>
</div>
@endsection
