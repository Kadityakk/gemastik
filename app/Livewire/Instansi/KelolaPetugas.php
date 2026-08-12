<?php

namespace App\Livewire\Instansi;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Petugas Lapangan')]
class KelolaPetugas extends Component
{
    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $phone = '';

    public function tambah(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        DB::transaction(function () use ($validated) {
            $petugas = User::create([
                ...$validated,
                'agency_id' => auth()->user()->agency_id,
            ]);

            $petugas->assignRole(UserRole::Petugas->value);
        });

        $this->reset(['name', 'username', 'email', 'password', 'password_confirmation', 'phone']);

        session()->flash('status', 'Akun petugas berhasil dibuat.');
    }

    public function render()
    {
        $staff = User::query()
            ->where('agency_id', auth()->user()->agency_id)
            ->with('roles:id,name')
            ->orderBy('name')
            ->get();

        return view('livewire.instansi.kelola-petugas', [
            'staff' => $staff,
        ]);
    }
}
