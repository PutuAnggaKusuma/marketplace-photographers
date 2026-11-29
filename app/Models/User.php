<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nama',
        'email',
        'email_verified_at',
        'activation_requested_at',
        'activation_request_note',
        'password',
        'role',
        'is_protected',
        'is_suspended',
        'suspension_reason',
        'last_seen_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'activation_requested_at' => 'datetime',
            'password' => 'hashed',
            'is_protected' => 'boolean',
            'is_suspended' => 'boolean',
        ];
    }

    /**
     * Role Check Helpers
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin']);
    }

    public function hasRole(string|array $roles): bool
    {
        if (is_array($roles)) {
            return in_array($this->role, $roles);
        }
        return $this->role === $roles;
    }

    public function isPhotographer(): bool
    {
        return $this->role === 'photographer';
    }

    public function isClient(): bool
    {
        return $this->role === 'client';
    }

    /**
     * Cek apakah user adalah Fotografer yang akunnya masih di-HOLD
     * (profil belum lengkap, ditolak, atau belum diverifikasi Admin).
     */
    public function isHoldPhotographer(): bool
    {
        if (!$this->isPhotographer()) {
            return false;
        }

        $photographer = $this->rolePhotographer;
        if (!$photographer) {
            return true;
        }

        return !$photographer->isFeatureUnlocked();
    }

    /**
     * Susun payload popup akses untuk Fotografer HOLD berdasarkan status verifikasinya.
     */
    public function getPhotographerHoldPopupPayload(): ?array
    {
        if (!$this->isHoldPhotographer()) {
            return null;
        }

        $photographer = $this->rolePhotographer;
        $profileUrl = route('photographer.profile');

        if (!$photographer) {
            return [
                'state' => 'incomplete',
                'title' => 'Profil Belum Lengkap',
                'missingCount' => 0,
                'catatan' => null,
                'buttonText' => 'Lengkapi Profil',
                'redirectUrl' => $profileUrl,
            ];
        }

        if ($photographer->status_verifikasi === 'ditolak') {
            $catatan = trim((string) ($photographer->catatan_penolakan ?? ''));

            return [
                'state' => 'rejected',
                'title' => 'Pendaftaran Akun Ditolak',
                'missingCount' => 0,
                'catatan' => $catatan !== '' ? $catatan : null,
                'buttonText' => 'Perbaiki Profil',
                'redirectUrl' => $profileUrl,
            ];
        }

        if (!$photographer->isProfileComplete()) {
            return [
                'state' => 'incomplete',
                'title' => 'Profil Belum Lengkap',
                'missingCount' => count($photographer->getMissingProfileFields()),
                'catatan' => null,
                'buttonText' => 'Lengkapi Profil',
                'redirectUrl' => $profileUrl,
            ];
        }

        return [
            'state' => 'pending',
            'title' => 'Menunggu Verifikasi',
            'missingCount' => 0,
            'catatan' => null,
            'buttonText' => 'Lihat Profil',
            'redirectUrl' => $profileUrl,
        ];
    }

    public function isProtected(): bool
    {
        return $this->is_protected || $this->role === 'super_admin';
    }

    /**
     * Override delete method to strictly protect Super Admin accounts.
     */
    public function delete()
    {
        if ($this->isProtected()) {
            throw new \Exception("Akses ditolak. Akun Super Admin berstatus protected dan tidak dapat dihapus dari sistem.");
        }

        return parent::delete();
    }

    public function rolePhotographer()
    {
        return $this->hasOne(RolePhotographer::class, 'id_user', 'id');
    }

    public function roleClient()
    {
        return $this->hasOne(RoleClient::class, 'id_user', 'id');
    }

    public function roleAdmin()
    {
        return $this->hasOne(RoleAdmin::class, 'id_user', 'id');
    }

    /**
     * Get the user's avatar URL from their rolePhotographer foto.
     * Returns null if no foto is set (views should fall back to initials).
     *
     * STANDAR PROYEK (Rule #44): Mekanisme Avatar User
     * - Jika user memiliki foto profil (via role_photographers.foto) -> tampilkan foto
     * - Jika tidak ada foto -> tampilkan inisial nama (via $user->initials)
     */
    public function getAvatarUrlAttribute(): ?string
    {
        $foto = $this->rolePhotographer?->foto ?? $this->roleClient?->foto ?? $this->roleAdmin?->foto;
        if (!$foto) return null;
        return str_starts_with($foto, 'http') ? $foto : asset('storage/' . $foto);
    }

    /**
     * Get user initials (max 2 uppercase letters) from nama.
     * Fallback when avatar_url is null.
     */
    public function getInitialsAttribute(): string
    {
        $words = explode(' ', trim($this->nama ?? 'U'));
        return strtoupper(
            substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : '')
        );
    }

    /**
     * Relasi ke seluruh progress belajar e-learning
     */
    public function elearningProgresses()
    {
        return $this->hasMany(ELearningProgress::class, 'id_user');
    }

    /**
     * Relasi ke seluruh notifikasi user (Override trait Notifiable untuk tabel custom notifications).
     */
    public function notifications()
    {
        return $this->hasMany(Notification::class, 'id_user')->latest();
    }

    /**
     * Relasi ke notifikasi yang belum dibaca
     */
    public function unreadNotifications()
    {
        return $this->hasMany(Notification::class, 'id_user')->where('is_read', false)->latest();
    }

    /**
     * Relasi ke notifikasi yang sudah dibaca
     */
    public function readNotifications()
    {
        return $this->hasMany(Notification::class, 'id_user')->where('is_read', true)->latest();
    }

    /**
     * Relasi ke seluruh transaksi kontrak klien
     */
    public function clientContracts()
    {
        return $this->hasManyThrough(Contract::class, RoleClient::class, 'id_user', 'id_client');
    }

    /**
     * Helper status verifikasi email
     */
    public function isEmailVerified(): bool
    {
        return !is_null($this->email_verified_at);
    }

    /**
     * Helper status permintaan aktivasi manual
     */
    public function isActivationRequested(): bool
    {
        return !is_null($this->activation_requested_at) && is_null($this->email_verified_at);
    }

    /**
     * Helper status pembekuan akun
     */
    public function isSuspended(): bool
    {
        return (bool) $this->is_suspended;
    }
}