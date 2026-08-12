<?php

namespace App\Livewire\Auth;

use App\Services\AuthService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Masuk')]
class Login extends Component
{
    public string $login = '';

    public string $password = '';

    public bool $remember = false;

    /**
     * Satu form untuk semua role; tujuan setelah masuk ditentukan role akun.
     */
    public function masuk(AuthService $auth)
    {
        $this->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], attributes: [
            'login' => 'username/email',
        ]);

        $user = $auth->verifyCredentials($this->login, $this->password);

        if ($message = $auth->agencyBlockMessage($user)) {
            $this->addError('login', $message);

            return null;
        }

        Auth::login($user, $this->remember);
        session()->regenerate();

        return redirect()->intended($user->role()?->dashboard() ?? '/');
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
