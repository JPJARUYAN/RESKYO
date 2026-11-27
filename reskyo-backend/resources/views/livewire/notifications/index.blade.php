<div>
    <div class="rk-page-head">
        <div>
            <h1 class="rk-page-title">Notification Log</h1>
            <p class="rk-page-sub">Outbound SMS and push notification history.</p>
        </div>
    </div>

    <div class="rk-stat-grid rk-stat-grid-4">
        @foreach (['queued' => 'Queued', 'sent' => 'Sent', 'received' => 'Received', 'failed' => 'Failed'] as $key => $label)
            <div class="rk-stat-card">
                <div class="rk-stat-value">{{ $statusCounts[$key] ?? 0 }}</div>
                <div class="rk-stat-label">{{ $label }}</div>
            </div>
        @endforeach
    </div>

    <div class="rk-toolbar">
        <div class="rk-field">
            <label>Search</label>
            <input type="search" class="rk-input" placeholder="Title, body, or recipient…" wire:model.live.debounce.300ms="search">
        </div>
        <div class="rk-field">
            <label>Channel</label>
            <select class="rk-select" wire:model.live="channel">
                <option value="">All channels</option>
                <option value="sms">SMS</option>
                <option value="push">Push</option>
            </select>
        </div>
        <div class="rk-field">
            <label>Status</label>
            <select class="rk-select" wire:model.live="status">
                <option value="">All statuses</option>
                @foreach (['queued', 'sent', 'received', 'failed'] as $s)
                    <option value="{{ $s }}">{{ ucfirst($s) }}</option>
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
                        <th>Recipient</th>
                        <th>Channel</th>
                        <th>Title</th>
                        <th>Body</th>
                        <th>Status</th>
                        <th>Sent</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($notifications as $notification)
                        <tr>
                            <td>
                                <div class="rk-cell-title">{{ $notification->user?->name ?? ($notification->metadata['phone'] ?? 'System-wide') }}</div>
                                <div class="rk-cell-sub">
                                    @if ($notification->user)
                                        {{ $notification->user->email }}
                                    @elseif (($notification->metadata['direction'] ?? null) === 'inbound')
                                        Inbound SMS
                                    @elseif (! empty($notification->metadata['phone']))
                                        {{ $notification->metadata['provider'] ?? 'SMS gateway' }}
                                    @else
                                        &nbsp;
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if ($notification->channel === 'sms')
                                    <span class="rk-badge rk-badge-blue">SMS</span>
                                @else
                                    <span class="rk-badge rk-badge-purple">Push</span>
                                @endif
                            </td>
                            <td>{{ $notification->title }}</td>
                            <td class="rk-cell-sub" style="max-width:340px;">{{ $notification->body }}</td>
                            <td>
                                @php
                                    $color = match ($notification->status) {
                                        'queued' => 'amber',
                                        'sent' => 'blue',
                                        'received' => 'teal',
                                        'delivered' => 'green',
                                        'failed' => 'red',
                                        default => 'grey',
                                    };
                                @endphp
                                <span class="rk-badge rk-badge-{{ $color }}">{{ ucfirst($notification->status) }}</span>
                            </td>
                            <td class="rk-cell-sub">{{ $notification->sent_at?->format('M j, Y H:i') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="rk-empty">No notifications found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="rk-pagination">{{ $notifications->links() }}</div>
    </div>
</div>
