<div>
    <div class="rk-page-head">
        <div>
            <h1 class="rk-page-title">User Management</h1>
            <p class="rk-page-sub">Create and manage accounts for the system.</p>
        </div>
        <button type="button" class="rk-btn rk-btn-primary" wire:click="openCreate">+ Create user</button>
    </div>

    @if ($showForm)
        <div class="rk-card rk-form">
            <div class="rk-card-head">
                <h3>{{ $editingId ? 'Edit user' : 'Create user' }}</h3>
                <button type="button" class="rk-btn-text" wire:click="closeForm">Cancel</button>
            </div>
            @error('name') <span class="rk-field-err">{{ $message }}</span> @enderror
            <div class="rk-form-grid">
                <div class="rk-field">
                    <label for="u-name">Full name</label>
                    <input id="u-name" type="text" class="rk-input" wire:model="name">
                    @error('name') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="u-email">Email</label>
                    <input id="u-email" type="email" class="rk-input" wire:model="email">
                    @error('email') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="u-password">Password {{ $editingId ? '(leave blank to keep)' : '' }}</label>
                    <input id="u-password" type="password" class="rk-input" wire:model="password">
                    @error('password') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="u-phone">Mobile number {{ $roleForm === 'cdrrmo_personnel' ? '(optional)' : '' }}</label>
                    <input id="u-phone" type="text" class="rk-input" wire:model="phone" placeholder="0917 000 0000">
                    @error('phone') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
                <div class="rk-field">
                    <label for="u-role">Role</label>
                    <select id="u-role" class="rk-select" wire:model="roleForm">
                        @foreach ($roles as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('roleForm') <span class="rk-field-err">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="rk-form-actions">
                <button type="button" class="rk-btn rk-btn-primary" wire:click="save">{{ $editingId ? 'Save changes' : 'Create user' }}</button>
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
            <label>Role</label>
            <select class="rk-select" wire:model.live="role">
                <option value="">All roles</option>
                @foreach ($roles as $key => $label)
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
                        <th>User</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th class="rk-th-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <div class="rk-cell-title">{{ $user->name }} @if ($user->id === auth()->id())<span class="rk-badge rk-badge-blue">You</span>@endif</div>
                                <div class="rk-cell-sub">{{ $user->email }}</div>
                            </td>
                            <td>
                                @php
                                    $roleColor = match ($user->role) {
                                        'cdrrmo_personnel' => 'red',
                                        'cdrrmo_responder' => 'orange',
                                        'volunteer_responder' => 'purple',
                                        'resident' => 'teal',
                                        default => 'grey',
                                    };
                                @endphp
                                <span class="rk-badge rk-badge-{{ $roleColor }}">{{ $roles[$user->role] ?? $user->role }}</span>
                            </td>
                            <td>
                                @if ($user->is_active)
                                    <span class="rk-badge rk-badge-green">Active</span>
                                @else
                                    <span class="rk-badge rk-badge-grey">Disabled</span>
                                @endif
                            </td>
                            <td class="rk-cell-sub">{{ $user->created_at->format('M j, Y') }}</td>
                            <td class="rk-th-actions">
                                <div class="rk-btn-row">
                                    <button type="button" class="rk-btn rk-btn-ghost" wire:click="edit({{ $user->id }})">Edit</button>
                                    @if ($user->id !== auth()->id())
                                        <button type="button" class="rk-btn rk-btn-ghost"
                                            wire:click="toggleActive({{ $user->id }})"
                                            wire:confirm="{{ $user->is_active ? 'Deactivate this account?' : 'Activate this account?' }}">
                                            {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="rk-empty">No users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="rk-pagination">{{ $users->links() }}</div>
    </div>
</div>
