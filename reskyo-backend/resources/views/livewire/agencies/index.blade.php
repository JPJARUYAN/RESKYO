<div>
    <div class="rk-page-head">
        <div>
            <h1 class="rk-page-title">Partner Agencies</h1>
            <p class="rk-page-sub">Coordination contacts for BDRRMC, Red Cross, BFP, and other support groups.</p>
        </div>
        <button type="button" class="rk-btn rk-btn-primary" wire:click="openCreate">+ Add agency</button>
    </div>

    @if ($showForm)
        <div class="rk-card rk-form">
            <div class="rk-card-head">
                <h3>{{ $editingId ? 'Edit agency' : 'Add agency' }}</h3>
                <button type="button" class="rk-btn-text" wire:click="closeForm">Cancel</button>
            </div>
            <div class="rk-form-grid rk-form-grid-3">
                <div class="rk-field">
                    <label for="a-name">Agency name</label>
                    <input id="a-name" type="text" class="rk-input" wire:model="name" placeholder="BFP Digos Fire Station">
                    @error('name') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="a-type">Type</label>
                    <select id="a-type" class="rk-select" wire:model="type">
                        @foreach ($types as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('type') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="a-contact">Contact person</label>
                    <input id="a-contact" type="text" class="rk-input" wire:model="contactName">
                </div>
                <div class="rk-field">
                    <label for="a-phone">Contact phone</label>
                    <input id="a-phone" type="text" class="rk-input" wire:model="contactPhone">
                </div>
                <div class="rk-field">
                    <label for="a-email">Contact email</label>
                    <input id="a-email" type="email" class="rk-input" wire:model="contactEmail">
                    @error('contactEmail') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="a-address">Address</label>
                    <input id="a-address" type="text" class="rk-input" wire:model="address">
                </div>
            </div>
            <div class="rk-form-actions">
                <button type="button" class="rk-btn rk-btn-primary" wire:click="save">{{ $editingId ? 'Save changes' : 'Create agency' }}</button>
                <button type="button" class="rk-btn rk-btn-ghost" wire:click="closeForm">Cancel</button>
            </div>
        </div>
    @endif

    <div class="rk-toolbar">
        <div class="rk-field">
            <label>Search</label>
            <input type="search" class="rk-input" placeholder="Name, contact, or address…" wire:model.live.debounce.300ms="search">
        </div>
        <div class="rk-field">
            <label>Type</label>
            <select class="rk-select" wire:model.live="typeFilter">
                <option value="">All types</option>
                @foreach ($types as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="button" class="rk-btn rk-btn-ghost" wire:click="resetFilters">Reset</button>
    </div>

    <div class="rk-card">
        <div class="rk-table-wrap">
            <table class="rk-table">
                <thead>
                    <tr>
                        <th>Agency</th>
                        <th>Type</th>
                        <th>Contact</th>
                        <th>Address</th>
                        <th>Supports</th>
                        <th class="rk-th-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($agencies as $agency)
                        <tr>
                            <td>
                                <div class="rk-cell-title">{{ $agency->name }}</div>
                                <div class="rk-cell-sub">{{ $agency->contact_email }}</div>
                            </td>
                            <td>
                                @php
                                    $typeColor = match ($agency->type) {
                                        'bdrrmc' => 'red',
                                        'red_cross' => 'teal',
                                        'bfp' => 'fire',
                                        'pnp' => 'blue',
                                        'private' => 'purple',
                                        default => 'grey',
                                    };
                                @endphp
                                <span class="rk-badge rk-badge-{{ $typeColor }}">{{ $types[$agency->type] ?? $agency->type }}</span>
                            </td>
                            <td>
                                <div class="rk-cell-title">{{ $agency->contact_name ?? '—' }}</div>
                                <div class="rk-cell-sub">{{ $agency->contact_phone ?? '—' }}</div>
                            </td>
                            <td class="rk-cell-sub">{{ $agency->address ?? '—' }}</td>
                            <td>{{ $agency->incident_supports_count }}</td>
                            <td class="rk-th-actions">
                                <div class="rk-btn-row">
                                    <button type="button" class="rk-btn rk-btn-ghost" wire:click="edit({{ $agency->id }})">Edit</button>
                                    <button type="button" class="rk-btn rk-btn-ghost rk-btn-danger" wire:click="delete({{ $agency->id }})"
                                        wire:confirm="Delete this agency?">Delete</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="rk-empty">No agencies found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
