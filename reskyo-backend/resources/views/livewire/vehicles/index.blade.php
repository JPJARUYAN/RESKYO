<div>
    <div class="rk-page-head">
        <div>
            <h1 class="rk-page-title">Vehicles</h1>
            <p class="rk-page-sub">Group responders into one vehicle marker on the live map.</p>
        </div>
        <button type="button" class="rk-btn rk-btn-primary" wire:click="openCreate">+ Add vehicle</button>
    </div>

    @if (session('status'))
        <div class="rk-flash">{{ session('status') }}</div>
    @endif

    @if ($showForm)
        <div class="rk-card rk-form">
            <div class="rk-card-head">
                <h3>{{ $editingId ? 'Edit vehicle' : 'Add vehicle' }}</h3>
                <button type="button" class="rk-btn-text" wire:click="closeForm">Cancel</button>
            </div>
            <div class="rk-form-grid rk-form-grid-3">
                <div class="rk-field">
                    <label for="v-name">Vehicle name</label>
                    <input id="v-name" type="text" class="rk-input" wire:model="name" placeholder="Rescue Vehicle 1">
                    @error('name') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="v-plate">Plate number</label>
                    <input id="v-plate" type="text" class="rk-input" wire:model="plateNumber" placeholder="ABC 1234">
                    @error('plateNumber') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="v-organization">Organization</label>
                    <input id="v-organization" type="text" class="rk-input" wire:model="organization" placeholder="CDRRMO Digos">
                    @error('organization') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="v-capacity">Seat capacity</label>
                    <input id="v-capacity" type="number" min="1" max="20" class="rk-input" wire:model="capacity">
                    @error('capacity') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="v-barangay">Assigned barangay</label>
                    <select id="v-barangay" class="rk-select" wire:model="assignedBarangayId">
                        <option value="">No assignment</option>
                        @foreach ($barangays as $barangay)
                            <option value="{{ $barangay->id }}">{{ $barangay->name }}</option>
                        @endforeach
                    </select>
                    @error('assignedBarangayId') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="rk-form-actions">
                <button type="button" class="rk-btn rk-btn-primary" wire:click="save">{{ $editingId ? 'Save changes' : 'Create vehicle' }}</button>
                <button type="button" class="rk-btn rk-btn-ghost" wire:click="closeForm">Cancel</button>
            </div>
        </div>
    @endif

    <div class="rk-toolbar">
        <div class="rk-field">
            <label>Search</label>
            <input type="search" class="rk-input" placeholder="Name or plate number…" wire:model.live.debounce.300ms="search">
        </div>
        <button type="button" class="rk-btn rk-btn-ghost" wire:click="resetFilters">Reset</button>
    </div>

    <div class="rk-card">
        <div class="rk-table-wrap">
            <table class="rk-table">
                <thead>
                    <tr>
                        <th>Vehicle</th>
                        <th>Organization</th>
                        <th>Barangay</th>
                        <th>Capacity</th>
                        <th>Responders</th>
                        <th class="rk-th-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($vehicles as $vehicle)
                        <tr>
                            <td>
                                <div class="rk-cell-title">{{ $vehicle->name }}</div>
                                <div class="rk-cell-sub">{{ $vehicle->plate_number ?? 'No plate recorded' }}</div>
                            </td>
                            <td>{{ $vehicle->organization ?? '—' }}</td>
                            <td>{{ $vehicle->assignedBarangay?->name ?? '—' }}</td>
                            <td>{{ $vehicle->capacity }}</td>
                            <td><span class="rk-badge rk-badge-blue">{{ $vehicle->responders_count }}</span></td>
                            <td class="rk-th-actions">
                                <div class="rk-btn-row">
                                    <button type="button" class="rk-btn rk-btn-ghost" wire:click="edit({{ $vehicle->id }})">Edit</button>
                                    <button type="button" class="rk-btn rk-btn-ghost"
                                        wire:click="delete({{ $vehicle->id }})"
                                        wire:confirm="Remove this vehicle? Its responders will be shown individually.">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="rk-empty">No vehicles yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="rk-pagination">{{ $vehicles->links() }}</div>
    </div>
</div>
