<div>
    <div class="rk-page-head">
        <div>
            <h1 class="rk-page-title">Prone Areas</h1>
            <p class="rk-page-sub">Geographic zones prone to specific emergency types, shown on the Live Map and used to auto-tag incident reports.</p>
        </div>
        <button type="button" class="rk-btn rk-btn-primary" wire:click="openCreate">+ Add prone area</button>
    </div>

    @if (session('status'))
        <div class="rk-alert rk-alert-success">{{ session('status') }}</div>
    @endif

    @if ($showForm)
        <div class="rk-card rk-form">
            <div class="rk-card-head">
                <h3>{{ $editingId ? 'Edit prone area' : 'Add prone area' }}</h3>
                <button type="button" class="rk-btn-text" wire:click="closeForm">Cancel</button>
            </div>
            <div class="rk-form-grid rk-form-grid-3">
                <div class="rk-field">
                    <label for="pa-name">Zone name</label>
                    <input id="pa-name" type="text" class="rk-input" wire:model="name" placeholder="e.g. Aplaya Coastal Belt">
                    @error('name') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="pa-type">Incident type</label>
                    <select id="pa-type" class="rk-select" wire:model="incidentTypeId">
                        <option value="">— Select —</option>
                        @foreach ($incidentTypes as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                    @error('incidentTypeId') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="pa-barangay">Barangay (optional)</label>
                    <select id="pa-barangay" class="rk-select" wire:model="barangayId">
                        <option value="">— None —</option>
                        @foreach ($barangays as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="rk-field">
                    <label for="pa-source">Source</label>
                    <select id="pa-source" class="rk-select" wire:model="source">
                        <option value="hazard">Hazard (CDRRMO/MGB)</option>
                        <option value="reports">Reports (auto-generated)</option>
                    </select>
                </div>
                <div class="rk-field rk-field-full">
                    <label for="pa-desc">Description</label>
                    <textarea id="pa-desc" class="rk-input" rows="2" wire:model="description" placeholder="Brief description of the prone area…"></textarea>
                </div>
                <div class="rk-field rk-field-full">
                    <label for="pa-polygon">Polygon coordinates</label>
                    <input id="pa-polygon" type="text" class="rk-input rk-mono" wire:model="polygonText"
                           placeholder="6.740,125.380;6.745,125.390;6.738,125.388;6.740,125.380">
                    <p class="rk-field-hint">Format: <code>lat,lng;lat,lng;lat,lng;…</code> — at least 3 pairs, separated by semicolons.</p>
                    @error('polygonText') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="rk-form-actions">
                <button type="button" class="rk-btn rk-btn-primary" wire:click="save">{{ $editingId ? 'Save changes' : 'Create prone area' }}</button>
                <button type="button" class="rk-btn rk-btn-ghost" wire:click="closeForm">Cancel</button>
            </div>
        </div>
    @endif

    <div class="rk-toolbar">
        <div class="rk-field">
            <label>Search</label>
            <input type="search" class="rk-input" placeholder="Name or description…" wire:model.live.debounce.300ms="search">
        </div>
        <div class="rk-field">
            <label>Incident type</label>
            <select class="rk-select" wire:model.live="typeFilter">
                <option value="">All types</option>
                @foreach ($incidentTypes as $type)
                    <option value="{{ $type->id }}">{{ $type->name }}</option>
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
                        <th>Zone</th>
                        <th>Incident Type</th>
                        <th>Barangay</th>
                        <th>Source</th>
                        <th>Reports</th>
                        <th class="rk-th-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($areas as $area)
                        <tr>
                            <td>
                                <div class="rk-cell-title">{{ $area->name }}</div>
                                <div class="rk-cell-sub">{{ \Illuminate\Support\Str::limit($area->description, 60) }}</div>
                            </td>
                            <td>
                                @php
                                    $slug = $area->incidentType?->slug ?? 'other';
                                    $color = match($slug) {
                                        'fire' => 'fire',
                                        'rescue-operation' => 'red',
                                        'medical-emergency' => 'teal',
                                        'vehicular-accident' => 'amber',
                                        default => 'grey',
                                    };
                                @endphp
                                <span class="rk-badge rk-badge-{{ $color }}">{{ $area->incidentType?->name ?? '—' }}</span>
                            </td>
                            <td>{{ $area->barangay?->name ?? '—' }}</td>
                            <td>
                                <span class="rk-badge rk-badge-{{ $area->source === 'hazard' ? 'blue' : 'grey' }}">
                                    {{ $area->source === 'hazard' ? 'Hazard' : 'Reports' }}
                                </span>
                            </td>
                            <td>{{ $area->incidents_count }}</td>
                            <td class="rk-th-actions">
                                <div class="rk-btn-row">
                                    <button type="button" class="rk-btn rk-btn-ghost" wire:click="edit({{ $area->id }})">Edit</button>
                                    <button type="button" class="rk-btn rk-btn-ghost rk-btn-danger" wire:click="delete({{ $area->id }})"
                                        wire:confirm="Delete this prone area?">Delete</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="rk-empty">No prone areas found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
