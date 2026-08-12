<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'username', 'email', 'password', 'gender', 'origin_city', 'phone', 'agency_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function reports()
    {
        return $this->hasMany(Report::class);
    }

    /**
     * Instansi tempat user bertugas (petugas & admin instansi); null untuk warga.
     */
    public function agency()
    {
        return $this->belongsTo(Agency::class);
    }

    public function assignments()
    {
        return $this->hasMany(ReportAssignment::class, 'petugas_id');
    }

    public function ratings()
    {
        return $this->hasMany(ReportRating::class);
    }

    /**
     * Role tunggal user — sistem ini memberi tepat satu role per akun,
     * sehingga frontend cukup membaca satu nilai untuk menentukan dashboard.
     */
    public function role(): ?UserRole
    {
        $name = $this->getRoleNames()->first();

        return $name ? UserRole::from($name) : null;
    }

    public function hasRoleOf(UserRole $role): bool
    {
        return $this->hasRole($role->value);
    }

    /**
     * Petugas & admin instansi hanya boleh menangani laporan instansinya.
     */
    public function belongsToAgency(?int $agencyId): bool
    {
        return $agencyId !== null && $this->agency_id === $agencyId;
    }
}
