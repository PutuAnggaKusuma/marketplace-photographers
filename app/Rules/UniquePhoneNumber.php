<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

class UniquePhoneNumber implements ValidationRule
{
    public function __construct(protected ?int $ignoreUserId = null)
    {
    }

    /**
     * Normalisasi nomor telepon ke format digit 08... untuk perbandingan lintas format.
     */
    public static function normalize(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '62')) {
            return '0' . substr($digits, 2);
        }

        if (str_starts_with($digits, '8')) {
            return '0' . $digits;
        }

        return $digits;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $normalizedTarget = self::normalize((string) $value);
        if ($normalizedTarget === '') {
            return;
        }

        $sources = [
            ['table' => 'role_clients', 'column' => 'nomor_telepon'],
            ['table' => 'role_photographers', 'column' => 'nomor_telepon'],
            ['table' => 'role_admins', 'column' => 'no_telepon'],
        ];

        foreach ($sources as $src) {
            $query = DB::table($src['table'])
                ->join('users', "{$src['table']}.id_user", '=', 'users.id')
                ->whereNull('users.deleted_at')
                ->whereNull("{$src['table']}.deleted_at")
                ->whereNotNull("{$src['table']}.{$src['column']}")
                ->where("{$src['table']}.{$src['column']}", '!=', '');

            if ($this->ignoreUserId !== null) {
                $query->where("{$src['table']}.id_user", '!=', $this->ignoreUserId);
            }

            $phones = $query->pluck("{$src['table']}.{$src['column']}");
            foreach ($phones as $existing) {
                if (self::normalize($existing) === $normalizedTarget) {
                    $fail('Nomor telepon sudah digunakan oleh akun lain.');
                    return;
                }
            }
        }
    }
}
