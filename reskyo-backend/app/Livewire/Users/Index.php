<?php

namespace App\Livewire\Users;

use App\Models\Resident;
use App\Models\User;
use App\Models\VolunteerResponder;
use Illuminate\Support\Facades\DB;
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

    public string $role = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $phone = '';

    public string $roleForm = User::ROLE_CDRRMO;

    protected function rules(): array
    {
        $emailRule = $this->editingId
            ? ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$this->editingId]
            : ['required', 'string', 'email', 'max:255', 'unique:users,email'];

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => $emailRule,
            'password' => $this->editingId ? ['nullable', 'string', 'min:8'] : ['required', 'string', 'min:8'],
            'roleForm' => ['required', Rule::in([
                User::ROLE_RESIDENT,
                User::ROLE_VOLUNTEER_RESPONDER,
                User::ROLE_CDRRMO_RESPONDER,
                User::ROLE_CDRRMO,
            ])],
            // Both profile tables require a contact number; CDRRMO personnel
            // have no mobile profile row, so the field is optional for them.
            'phone' => [
                Rule::requiredIf(fn () => in_array($this->roleForm, [
                    User::ROLE_RESIDENT,
                    User::ROLE_VOLUNTEER_RESPONDER,
                    User::ROLE_CDRRMO_RESPONDER,
                ], true)),
                'nullable',
                'string',
                'max:30',
            ],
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

    public function edit(int $userId): void
    {
        $user = User::with(['resident', 'volunteerResponder'])->findOrFail($userId);
        $this->editingId = $userId;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->roleForm = $user->role;
        $this->phone = $user->resident?->phone
            ?? $user->volunteerResponder?->phone
            ?? '';
        $this->password = '';
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate();

        DB::transaction(function () use ($data) {
            if ($this->editingId) {
                $user = User::findOrFail($this->editingId);
                $oldRole = $user->role;

                $attributes = [
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'role' => $data['roleForm'],
                ];

                if (! empty($data['password'])) {
                    $attributes['password'] = $data['password'];
                }

                $user->update($attributes);
                $this->syncProfile($user, $oldRole, $data['phone'] ?? null);

                session()->flash('status', 'Account for '.$data['name'].' updated.');
            } else {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'role' => $data['roleForm'],
                ]);
                $this->syncProfile($user, null, $data['phone'] ?? null);

                session()->flash('status', 'Account for '.$data['name'].' created.');
            }
        });

        $this->closeForm();
    }

    /**
     * Keep the role-specific profile row in sync with the account. Admin-created
     * volunteers are approved immediately because a CDRRMO staff member is
     * creating the account (Chapter II 2.5.1.15).
     */
    protected function syncProfile(User $user, ?string $oldRole, ?string $phone): void
    {
        if ($oldRole !== null && $oldRole !== $user->role) {
            Resident::where('user_id', $user->id)->delete();
            VolunteerResponder::where('user_id', $user->id)->delete();
        }

        if ($user->isResident()) {
            $resident = Resident::firstOrNew(['user_id' => $user->id]);
            $resident->phone = $phone;
            $resident->save();

            return;
        }

        if ($user->isResponder()) {
            $responder = VolunteerResponder::firstOrNew(['user_id' => $user->id]);
            $responder->phone = $phone;
            $responder->responder_kind = $user->isOfficialResponder()
                ? VolunteerResponder::KIND_CDRRMO
                : VolunteerResponder::KIND_VOLUNTEER;

            if (! $responder->exists) {
                $responder->availability_status = VolunteerResponder::AVAILABILITY_AVAILABLE;
                $responder->is_approved = true;
                $responder->approved_at = now();
            }

            $responder->save();
        }
    }

    public function toggleActive(int $userId): void
    {
        if ($userId === auth()->id()) {
            $this->addError('name', 'You cannot deactivate your own account.');
            return;
        }

        $user = User::findOrFail($userId);
        $user->update(['is_active' => ! $user->is_active]);

        // A deactivated account must not keep using tokens issued earlier.
        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        session()->flash('status', ($user->is_active ? 'Activated' : 'Deactivated').' account for '.$user->name.'.');
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'role']);
        $this->resetPage();
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->email = '';
        $this->password = '';
        $this->phone = '';
        $this->roleForm = User::ROLE_CDRRMO;
    }

    public function render(): View
    {
        $users = User::query()
            ->when($this->search !== '', fn ($q) => $q->where(function ($q) {
                $q->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('email', 'like', '%'.$this->search.'%');
            }))
            ->when($this->role !== '', fn ($q) => $q->where('role', $this->role))
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('livewire.users.index', [
            'users' => $users,
            'roles' => [
                User::ROLE_CDRRMO => 'CDRRMO Personnel',
                User::ROLE_CDRRMO_RESPONDER => 'CDRRMO Responder',
                User::ROLE_VOLUNTEER_RESPONDER => 'Volunteer Responder',
                User::ROLE_RESIDENT => 'Resident',
            ],
        ]);
    }
}
