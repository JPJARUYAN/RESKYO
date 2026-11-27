<div>
    <div class="rk-page-head">
        <div>
            <h1 class="rk-page-title">Responders</h1>
            <p class="rk-page-sub">Manage volunteer and CDRRMO field responder accounts, approval status, and availability.</p>
        </div>
        <button type="button" class="rk-btn rk-btn-primary" wire:click="openCreate">+ Add responder</button>
    </div>

    @if ($showForm)
        <div class="rk-card rk-form">
            <div class="rk-card-head">
                <h3>{{ $editingResponderId ? 'Edit responder' : 'Add responder' }}</h3>
                <button type="button" class="rk-btn-text" wire:click="closeForm">Cancel</button>
            </div>
            <div class="rk-form-grid rk-form-grid-3">
                <div class="rk-field">
                    <label for="r-name">Full name</label>
                    <input id="r-name" type="text" class="rk-input" wire:model="name" placeholder="Juan Dela Cruz">
                    @error('name') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="r-email">Email</label>
                    <input id="r-email" type="email" class="rk-input" wire:model="email" placeholder="responder@example.com">
                    @error('email') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="r-phone">Phone</label>
                    <input id="r-phone" type="text" class="rk-input" wire:model="phone" placeholder="0917 000 0000">
                    @error('phone') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="r-kind">Responder kind</label>
                    <select id="r-kind" class="rk-select" wire:model="responderKind">
                        @foreach ($responderKinds as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('responderKind') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="r-organization">Organization</label>
                    <input id="r-organization" type="text" class="rk-input" wire:model="organization" placeholder="e.g. Philippine Red Cross">
                </div>
                <div class="rk-field">
                    <label for="r-password">Password {{ $editingResponderId ? '(leave blank to keep)' : '' }}</label>
                    <input id="r-password" type="password" class="rk-input" wire:model="password">
                    @error('password') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="r-skills">Skills (comma-separated)</label>
                    <input id="r-skills" type="text" class="rk-input" wire:model="skillsText" placeholder="First aid, rescue, medical">
                </div>
                <div class="rk-field">
                    <label for="r-availability">Availability</label>
                    <select id="r-availability" class="rk-select" wire:model="availabilityStatus">
                        @foreach ($availabilityStatuses as $key => $meta)
                            <option value="{{ $key }}">{{ $meta['label'] }}</option>
                        @endforeach
                    </select>
                    @error('availabilityStatus') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="r-barangay">Assigned barangay</label>
                    <select id="r-barangay" class="rk-select" wire:model="assignedBarangayId">
                        <option value="">No assignment</option>
                        @foreach ($barangays as $barangay)
                            <option value="{{ $barangay->id }}">{{ $barangay->name }}</option>
                        @endforeach
                    </select>
                    @error('assignedBarangayId') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="r-vehicle">Vehicle</label>
                    <select id="r-vehicle" class="rk-select" wire:model="vehicleId">
                        <option value="">No vehicle (shown individually)</option>
                        @foreach ($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}">{{ $vehicle->displayName() }}</option>
                        @endforeach
                    </select>
                    @error('vehicleId') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="rk-form-actions">
                <button type="button" class="rk-btn rk-btn-primary" wire:click="save">{{ $editingResponderId ? 'Save changes' : 'Create responder' }}</button>
                <button type="button" class="rk-btn rk-btn-ghost" wire:click="closeForm">Cancel</button>
            </div>
        </div>
    @endif

    <div class="rk-toolbar">
        <div class="rk-field">
            <label>Search</label>
            <input type="search" class="rk-input" placeholder="Name or email…" wire:model.live.debounce.300ms="search">
        </div>
        <div class="rk-field">
            <label>Availability</label>
            <select class="rk-select" wire:model.live="availability">
                <option value="">All availability</option>
                @foreach ($availabilityStatuses as $key => $meta)
                    <option value="{{ $key }}">{{ $meta['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="rk-field">
            <label>Approval</label>
            <select class="rk-select" wire:model.live="approved">
                <option value="">All approvals</option>
                <option value="1">Approved</option>
                <option value="0">Pending</option>
            </select>
        </div>
        <button type="button" class="rk-btn rk-btn-ghost" wire:click="resetFilters">Reset</button>
    </div>

    <div class="rk-card">
        <div class="rk-table-wrap">
            <table class="rk-table">
                <thead>
                    <tr>
                        <th>Responder</th>
                        <th>Kind</th>
                        <th>Organization</th>
                        <th>Vehicle</th>
                        <th>Assigned barangay</th>
                        <th>Skills</th>
                        <th>Availability</th>
                        <th>Approval</th>
                        <th>Account</th>
                        <th class="rk-th-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($responders as $responder)
                        <tr>
                            <td>
                                <div class="rk-cell-title">{{ $responder->user->name }}</div>
                                <div class="rk-cell-sub">{{ $responder->user->email }} · {{ $responder->phone }}</div>
                            </td>
                            <td>
                                @php
                                    $kindColor = $responder->responder_kind === 'cdrrmo' ? 'orange' : 'purple';
                                @endphp
                                <span class="rk-badge rk-badge-{{ $kindColor }}">
                                    {{ $responderKinds[$responder->responder_kind] ?? 'Volunteer' }}
                                </span>
                            </td>
                            <td>{{ $responder->organization ?? '—' }}</td>
                            <td>{{ $responder->vehicle?->displayName() ?? '—' }}</td>
                            <td>{{ $responder->assignedBarangay?->name ?? '—' }}</td>
                            <td>
                                @if (is_array($responder->skills) && count($responder->skills))
                                    <div class="rk-chip-row">
                                        @foreach (array_slice($responder->skills, 0, 3) as $skill)
                                            <span class="rk-chip">{{ $skill }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="rk-muted">—</span>
                                @endif
                            </td>
                            <td><x-status-badge :status="$responder->availability_status" type="availability" /></td>
                            <td>
                                @if ($responder->is_approved)
                                    <span class="rk-badge rk-badge-green">Approved</span>
                                @else
                                    <span class="rk-badge rk-badge-grey">Pending</span>
                                @endif
                            </td>
                            <td>
                                @if ($responder->user->is_active)
                                    <span class="rk-badge rk-badge-green">Active</span>
                                @else
                                    <span class="rk-badge rk-badge-grey">Disabled</span>
                                @endif
                            </td>
                            <td class="rk-th-actions">
                                <div class="rk-btn-row">
                                    <button type="button" class="rk-btn rk-btn-ghost" wire:click="edit({{ $responder->id }})">Edit</button>
                                    @if (! $responder->is_approved)
                                        <button type="button" class="rk-btn rk-btn-ghost" wire:click="approve({{ $responder->id }})">Approve</button>
                                    @else
                                        <button type="button" class="rk-btn rk-btn-ghost"
                                            wire:click="revokeApproval({{ $responder->id }})"
                                            wire:confirm="Revoke this responder's approval? They will be signed out.">
                                            Revoke
                                        </button>
                                    @endif
                                    <button type="button" class="rk-btn rk-btn-ghost"
                                        wire:click="toggleActive({{ $responder->user_id }})"
                                        wire:confirm="{{ $responder->user->is_active ? 'Deactivate this account?' : 'Activate this account?' }}">
                                        {{ $responder->user->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="rk-empty">No responders found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="rk-pagination">{{ $responders->links() }}</div>
    </div>
</div>
