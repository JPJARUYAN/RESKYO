<?php

namespace App\Livewire\Vehicles;

use App\Models\Barangay;
use App\Models\Vehicle;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $plateNumber = '';

    public string $organization = '';

    public int $capacity = 4;

    public string $assignedBarangayId = '';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'plateNumber' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('vehicles', 'plate_number')->ignore($this->editingId),
            ],
            'organization' => ['nullable', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
            'assignedBarangayId' => ['nullable', 'integer', 'exists:barangays,id'],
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

    public function edit(int $vehicleId): void
    {
        $vehicle = Vehicle::findOrFail($vehicleId);

        $this->editingId = $vehicleId;
        $this->name = $vehicle->name;
        $this->plateNumber = $vehicle->plate_number ?? '';
        $this->organization = $vehicle->organization ?? '';
        $this->capacity = $vehicle->capacity;
        $this->assignedBarangayId = (string) ($vehicle->assigned_barangay_id ?? '');
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate();

        $attributes = [
            'name' => $data['name'],
            'plate_number' => $data['plateNumber'] !== '' ? strtoupper($data['plateNumber']) : null,
            'organization' => $data['organization'] !== '' ? $data['organization'] : null,
            'capacity' => $data['capacity'],
            'assigned_barangay_id' => $data['assignedBarangayId'] !== '' ? $data['assignedBarangayId'] : null,
        ];

        if ($this->editingId) {
            Vehicle::findOrFail($this->editingId)->update($attributes);
            session()->flash('status', 'Vehicle '.$data['name'].' updated.');
        } else {
            Vehicle::create($attributes);
            session()->flash('status', 'Vehicle '.$data['name'].' created.');
        }

        $this->closeForm();
    }

    public function delete(int $vehicleId): void
    {
        $vehicle = Vehicle::findOrFail($vehicleId);
        $vehicle->responders()->update(['vehicle_id' => null]);
        $vehicle->delete();

        session()->flash('status', 'Vehicle removed. Its responders are now shown individually.');
    }

    public function resetFilters(): void
    {
        $this->reset('search');
        $this->resetPage();
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->plateNumber = '';
        $this->organization = '';
        $this->capacity = 4;
        $this->assignedBarangayId = '';
    }

    public function render(): View
    {
        $vehicles = Vehicle::with('assignedBarangay')
            ->withCount('responders')
            ->when($this->search !== '', fn ($q) => $q->where(function ($q) {
                $q->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('plate_number', 'like', '%'.$this->search.'%');
            }))
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.vehicles.index', [
            'vehicles' => $vehicles,
            'barangays' => Barangay::orderBy('name')->get(),
        ]);
    }
}
