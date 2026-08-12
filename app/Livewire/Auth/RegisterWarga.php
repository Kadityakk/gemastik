<?php

namespace App\Livewire\Auth;

use App\Http\Requests\Auth\RegisterWargaRequest;
use App\Services\RegistrationService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Daftar Warga')]
class RegisterWarga extends Component
{
    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $gender = 'laki-laki';

    public string $origin_city = '';

    public string $phone = '';

    public function daftar(RegistrationService $registration)
    {
        // Aturan validasi dibagi dengan endpoint API agar tidak terjadi drift.
        $validated = $this->validate(
            (new RegisterWargaRequest)->rules(),
            (new RegisterWargaRequest)->messages(),
        );

        $user = $registration->registerWarga($validated);

        Auth::login($user);
        session()->regenerate();
        session()->flash('status', 'Pendaftaran berhasil. Selamat datang, '.$user->name.'!');

        return redirect($user->role()->dashboard());
    }

    public function render()
    {
        return view('livewire.auth.register-warga');
    }
}
