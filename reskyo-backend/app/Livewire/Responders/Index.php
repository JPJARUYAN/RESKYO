<?php

namespace App\Livewire\Responders;

use App\Models\Barangay;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VolunteerResponder;
use App\Support\StatusCatalog;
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

    public string $availability = '';

    public string $approved = '';

    public bool $showForm = false;

    public ?int $editingResponderId = null;

    public ?int $editingUserId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $phone = '';

    public string $responderKind = VolunteerResponder::KIND_VOLUNTEER;

    public string $organization = '';

    public string $skillsText = '';

    public string $availabilityStatus = VolunteerResponder::AVAILABILITY_AVAILABLE;

    public string $assignedBarangayId = '';

    public string $vehicleId = '';

    protected function rules(): array
    {
        $emailRule = $this->editingUserId
            ? ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$this->editingUserId]
            : ['required', 'string', 'email', 'max:255', 'unique:users,email'];

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => $emailRule,
            'password' => $this->editingUserId ? ['nullable', 'string', 'min:8'] : ['required', 'string', 'min:8'],
            'phone' => ['required', 'string', 'max:30'],
            'responderKind' => ['required', Rule::in(array_keys(VolunteerResponder::kinds()))],
            'organization' => ['nullable', 'string', 'max:255'],
            'skillsText' => ['nullable', 'string', 'max:255'],
            'availabilityStatus' => ['required', Rule::in(VolunteerResponder::availabilityStatuses())],
            'assignedBarangayId' => ['nullable', 'integer', 'exists:barangays,id'],
            'vehicleId' => ['nullable', 'integer', 'exists:vehicles,id'],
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

    public function edit(int $responderId): void
    {
        $responder = VolunteerResponder::with('user')->findOrFail($responderId);

        $this->editingResponderId = $responderId;
        $this->editingUserId = $responder->user_id;
        $this->name = $responder->user->name;
        $this->email = $responder->user->email;
        $this->phone = $responder->phone ?? '';
        $this->responderKind = $responder->responder_kind
            ?? VolunteerResponder::KIND_VOLUNTEER;
        $this->organization = $responder->organization ?? '';
        $this->skillsText = is_array($responder->skills) ? implode(', ', $responder->skills) : '';
        $this->availabilityStatus = $responder->availability_status;
        $this->assignedBarangayId = (string) ($responder->assigned_barangay_id ?? '');
        $this->vehicleId = (string) ($responder->vehicle_id ?? '');
        $this->password = '';
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate();

        $skills = $data['skillsText'] !== ''
            ? collect(explode(',', $data['skillsText']))->map(fn ($s) => trim($s))->filter()->values()->all()
            : null;

        if ($this->editingUserId) {
            $responder = VolunteerResponder::findOrFail($this->editingResponderId);
            $userAttributes = [
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $this->roleForKind($data['responderKind']),
            ];

            if (! empty($data['password'])) {
                $userAttributes['password'] = $data['password'];
            }

            $responder->user->update($userAttributes);
            $responder->update([
                'responder_kind' => $data['responderKind'],
                'phone' => $data['phone'],
                'organization' => $data['organization'] !== '' ? $data['organization'] : null,
                'skills' => $skills,
                'availability_status' => $data['availabilityStatus'],
                'assigned_barangay_id' => $data['assignedBarangayId'] !== '' ? $data['assignedBarangayId'] : null,
                'vehicle_id' => $data['vehicleId'] !== '' ? $data['vehicleId'] : null,
            ]);

            session()->flash('status', 'Responder '.$data['name'].' updated.');
        } else {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => $this->roleForKind($data['responderKind']),
            ]);
            VolunteerResponder::create([
                'user_id' => $user->id,
                'responder_kind' => $data['responderKind'],
                'phone' => $data['phone'],
                'organization' => $data['organization'] !== '' ? $data['organization'] : null,
                'skills' => $skills,
                'availability_status' => $data['availabilityStatus'],
                'assigned_barangay_id' => $data['assignedBarangayId'] !== '' ? $data['assignedBarangayId'] : null,
                'vehicle_id' => $data['vehicleId'] !== '' ? $data['vehicleId'] : null,
                'is_approved' => true,
                'approved_at' => now(),
            ]);

            session()->flash('status', 'Responder '.$data['name'].' created.');
        }

        $this->closeForm();
    }

    public function approve(int $responderId): void
    {
        $responder = VolunteerResponder::findOrFail($responderId);
        $responder->update(['is_approved' => true, 'approved_at' => now()]);

        session()->flash('status', $responder->user->name.' approved as a responder.');
    }

    /**
     * Revoke responder approval. The account keeps its login but immediately
     * loses access to responder-only API routes and any cached tokens.
     */
    public function revokeApproval(int $responderId): void
    {
        $responder = VolunteerResponder::with('user')->findOrFail($responderId);
        $responder->update([
            'is_approved' => false,
            'approved_at' => null,
            'availability_status' => VolunteerResponder::AVAILABILITY_UNAVAILABLE,
        ]);
        $responder->user->tokens()->delete();

        session()->flash('status', $responder->user->name.' approval revoked.');
    }

    public function toggleActive(int $userId): void
    {
        $user = User::findOrFail($userId);
        $user->update(['is_active' => ! $user->is_active]);

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        session()->flash('status', ($user->is_active ? 'Activated' : 'Deactivated').' account for '.$user->name.'.');
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'availability', 'approved']);
        $this->resetPage();
    }

    protected function roleForKind(string $kind): string
    {
        return $kind === VolunteerResponder::KIND_CDRRMO
            ? User::ROLE_CDRRMO_RESPONDER
            : User::ROLE_VOLUNTEER_RESPONDER;
    }

    protected function resetForm(): void
    {
        $this->editingResponderId = null;
        $this->editingUserId = null;
        $this->name = '';
        $this->email = '';
        $this->password = '';
        $this->phone = '';
        $this->responderKind = VolunteerResponder::KIND_VOLUNTEER;
        $this->organization = '';
        $this->skillsText = '';
        $this->availabilityStatus = VolunteerResponder::AVAILABILITY_AVAILABLE;
        $this->assignedBarangayId = '';
        $this->vehicleId = '';
    }

    public function render(): View
    {
        $query = VolunteerResponder::with(['user', 'assignedBarangay', 'vehicle'])
            ->when($this->search !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u
                ->where('name', 'like', '%'.$this->search.'%')
                ->orWhere('email', 'like', '%'.$this->search.'%')))
            ->when($this->availability !== '', fn ($q) => $q->where('availability_status', $this->availability))
            ->when($this->approved !== '', fn ($q) => $q->where('is_approved', $this->approved === '1'));

        return view('livewire.responders.index', [
            'responders' => $query->latest()->paginate(15),
            'barangays' => Barangay::orderBy('name')->get(),
            'vehicles' => Vehicle::orderBy('name')->get(),
            'availabilityStatuses' => StatusCatalog::AVAILABILITY_STATUSES,
            'responderKinds' => VolunteerResponder::kinds(),
        ]);
    }
}
