<?php

namespace App\Livewire\Agencies;

use App\Models\PartnerAgency;
use Illuminate\Validation\Rule;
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

    public string $type = PartnerAgency::TYPE_OTHER;

    public string $contactName = '';

    public string $contactPhone = '';

    public string $contactEmail = '';

    public string $address = '';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in([
                PartnerAgency::TYPE_BDRRMC,
                PartnerAgency::TYPE_RED_CROSS,
                PartnerAgency::TYPE_BFP,
                PartnerAgency::TYPE_PNP,
                PartnerAgency::TYPE_PRIVATE,
                PartnerAgency::TYPE_OTHER,
            ])],
            'contactName' => ['nullable', 'string', 'max:255'],
            'contactPhone' => ['nullable', 'string', 'max:30'],
            'contactEmail' => ['nullable', 'string', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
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
        $agency = PartnerAgency::findOrFail($id);
        $this->editingId = $id;
        $this->name = $agency->name;
        $this->type = $agency->type;
        $this->contactName = $agency->contact_name ?? '';
        $this->contactPhone = $agency->contact_phone ?? '';
        $this->contactEmail = $agency->contact_email ?? '';
        $this->address = $agency->address ?? '';
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate();

        $payload = [
            'name' => $data['name'],
            'type' => $data['type'],
            'contact_name' => $data['contactName'] !== '' ? $data['contactName'] : null,
            'contact_phone' => $data['contactPhone'] !== '' ? $data['contactPhone'] : null,
            'contact_email' => $data['contactEmail'] !== '' ? $data['contactEmail'] : null,
            'address' => $data['address'] !== '' ? $data['address'] : null,
        ];

        if ($this->editingId) {
            PartnerAgency::findOrFail($this->editingId)->update($payload);
            session()->flash('status', 'Agency '.$data['name'].' updated.');
        } else {
            PartnerAgency::create($payload);
            session()->flash('status', 'Agency '.$data['name'].' created.');
        }

        $this->closeForm();
    }

    public function delete(int $id): void
    {
        $agency = PartnerAgency::withCount('incidentSupports')->findOrFail($id);

        if ($agency->incident_supports_count > 0) {
            $this->addError('name', 'Cannot delete an agency that has supported incidents.');
            return;
        }

        $agency->delete();
        session()->flash('status', 'Agency deleted.');
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'typeFilter']);
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->type = PartnerAgency::TYPE_OTHER;
        $this->contactName = '';
        $this->contactPhone = '';
        $this->contactEmail = '';
        $this->address = '';
    }

    public function render(): View
    {
        $agencies = PartnerAgency::query()
            ->withCount('incidentSupports')
            ->when($this->search !== '', fn ($q) => $q->where(function ($q) {
                $q->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('contact_name', 'like', '%'.$this->search.'%')
                    ->orWhere('address', 'like', '%'.$this->search.'%');
            }))
            ->when($this->typeFilter !== '', fn ($q) => $q->where('type', $this->typeFilter))
            ->orderBy('name')
            ->get();

        return view('livewire.agencies.index', [
            'agencies' => $agencies,
            'types' => [
                PartnerAgency::TYPE_BDRRMC => 'BDRRMC',
                PartnerAgency::TYPE_RED_CROSS => 'Red Cross',
                PartnerAgency::TYPE_BFP => 'BFP',
                PartnerAgency::TYPE_PNP => 'PNP',
                PartnerAgency::TYPE_PRIVATE => 'Private',
                PartnerAgency::TYPE_OTHER => 'Other',
            ],
        ]);
    }
}
