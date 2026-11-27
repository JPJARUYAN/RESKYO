<?php

namespace App\Livewire\Reports;

use App\Models\NarrativeReport;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class NarrativeIndex extends Component
{
    public string $search = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public function mount(): void
    {
        $this->dateFrom = now()->startOfMonth()->format('Y-m-d');
        $this->dateTo = now()->format('Y-m-d');
    }

    public function render(): View
    {
        $reports = NarrativeReport::with(['dispatch.incident.incidentType', 'dispatch.incident.barangay', 'user'])
            ->when($this->dateFrom !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->dateTo))
            ->when($this->search !== '', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('original_filename', 'like', "%{$this->search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$this->search}%"))
                        ->orWhereHas('dispatch.incident', fn ($i) => $i->where('description', 'like', "%{$this->search}%"));
                });
            })
            ->latest()
            ->paginate(20);

        return view('livewire.reports.narrative-index', [
            'reports' => $reports,
            'totalCount' => $reports->total(),
        ]);
    }

    public function delete(int $reportId): void
    {
        $report = NarrativeReport::findOrFail($reportId);
        Storage::disk('private')->delete($report->file_path);
        $report->delete();
        session()->flash('status', 'Narrative report deleted.');
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->dateFrom = now()->startOfMonth()->format('Y-m-d');
        $this->dateTo = now()->format('Y-m-d');
    }
}
