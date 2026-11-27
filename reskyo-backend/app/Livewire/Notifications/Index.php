<?php

namespace App\Livewire\Notifications;

use App\Models\Notification;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $channel = '';

    public string $status = '';

    public function resetFilters(): void
    {
        $this->reset(['search', 'channel', 'status']);
        $this->resetPage();
    }

    public function render(): View
    {
        $query = Notification::with('user')
            ->when($this->search !== '', fn ($q) => $q->where(function ($q) {
                $q->where('title', 'like', '%'.$this->search.'%')
                    ->orWhere('body', 'like', '%'.$this->search.'%')
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$this->search.'%'));
            }))
            ->when($this->channel !== '', fn ($q) => $q->where('channel', $this->channel))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status));

        return view('livewire.notifications.index', [
            'notifications' => $query->latest()->paginate(15),
            'statusCounts' => Notification::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
        ]);
    }
}
