<?php

namespace App\Livewire\ProneAreas;

use App\Models\Barangay;
use App\Models\IncidentType;
use App\Models\ProneArea;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    public string $search = '';

    public string $typeFilter = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public ?int $barangayId = null;

    public ?int $incidentTypeId = null;

    public string $source = ProneArea::SOURCE_HAZARD;

    public string $description = '';

    public string $polygonText = '';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'barangayId' => ['nullable', 'integer', 'exists:barangays,id'],
            'incidentTypeId' => ['required', 'integer', 'exists:incident_types,id'],
            'source' => ['required', 'in:hazard,reports'],
            'description' => ['nullable', 'string', 'max:1000'],
            'polygonText' => ['required', 'string'],
        ];
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $area = ProneArea::findOrFail($id);
        $this->editingId = $id;
        $this->name = $area->name;
        $this->barangayId = $area->barangay_id;
        $this->incidentTypeId = $area->incident_type_id;
        $this->source = $area->source;
        $this->description = $area->description ?? '';
        $this->polygonText = $this->polygonToText($area->polygon ?? []);
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate();

        $polygon = $this->parsePolygon($this->polygonText);

        $payload = [
            'name' => $this->name,
            'barangay_id' => $this->barangayId,
            'incident_type_id' => $this->incidentTypeId,
            'source' => $this->source,
            'description' => $this->description !== '' ? $this->description : null,
            'polygon' => $polygon,
        ];

        if ($this->editingId) {
            ProneArea::findOrFail($this->editingId)->update($payload);
            session()->flash('status', 'Prone area "'.$this->name.'" updated.');
        } else {
            ProneArea::create($payload);
            session()->flash('status', 'Prone area "'.$this->name.'" created.');
        }

        $this->closeForm();
    }

    public function delete(int $id): void
    {
        $area = ProneArea::withCount('incidents')->findOrFail($id);

        if ($area->incidents_count > 0) {
            $this->addError('name', 'Cannot delete a prone area that has linked incidents.');
            return;
        }

        $area->delete();
        session()->flash('status', 'Prone area deleted.');
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'typeFilter']);
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->barangayId = null;
        $this->incidentTypeId = null;
        $this->source = ProneArea::SOURCE_HAZARD;
        $this->description = '';
        $this->polygonText = '';
        $this->resetErrorBag();
    }

    protected function parsePolygon(string $text): array
    {
        $text = trim($text);
        if ($text === '') {
            throw ValidationException::withMessages(['polygonText' => 'Polygon coordinates are required.']);
        }

        $pairs = array_map('trim', explode(';', $text));
        $ring = [];

        foreach ($pairs as $pair) {
            $parts = array_map('floatval', explode(',', $pair));
            if (count($parts) !== 2) {
                throw ValidationException::withMessages(['polygonText' => 'Invalid coordinate pair: "'.$pair.'". Use lat,lng;lat,lng;...']);
            }
            // Store as [lng, lat] (GeoJSON order) for the contains() method
            $ring[] = [$parts[1], $parts[0]];
        }

        if (count($ring) < 3) {
            throw ValidationException::withMessages(['polygonText' => 'At least 3 coordinate pairs are required for a polygon.']);
        }

        return $ring;
    }

    protected function polygonToText(array $ring): string
    {
        // Convert from [lng, lat] (GeoJSON) back to lat,lng display
        return implode(';', array_map(fn (array $p) => $p[1].','.$p[0], $ring));
    }

    public function render(): View
    {
        $query = ProneArea::query()
            ->with(['barangay', 'incidentType'])
            ->withCount('incidents');

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('description', 'like', '%'.$this->search.'%');
            });
        }

        if ($this->typeFilter !== '') {
            $query->where('incident_type_id', $this->typeFilter);
        }

        $areas = $query->orderBy('name')->get();

        return view('livewire.prone-areas.index', [
            'areas' => $areas,
            'barangays' => Barangay::orderBy('name')->get(),
            'incidentTypes' => IncidentType::orderBy('name')->get(),
        ]);
    }
}
