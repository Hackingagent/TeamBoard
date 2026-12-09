<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'category',
        'status',
        'description',
        'uploader_id',
        'share_scope',
        'target_department_ids',
        'target_roles',
        'target_staff_ids',
    ];

    protected function casts(): array
    {
        return [
            'target_department_ids' => 'array',
            'target_roles' => 'array',
            'target_staff_ids' => 'array',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploader_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(DocumentFile::class);
    }

    public function getDepartmentIdsAttribute(): array
    {
        return array_map('intval', $this->target_department_ids ?? []);
    }

    public function getRolesAttribute(): array
    {
        return $this->target_roles ?? [];
    }

    public function getStaffIdsAttribute(): array
    {
        return array_map('intval', $this->target_staff_ids ?? []);
    }

    public function getTotalSizeAttribute(): string
    {
        $bytes = (int) $this->files->sum('file_size');

        return DocumentFile::formatBytes($bytes);
    }

    /**
     * Human-readable target audience labels for the View page & emails.
     *
     * @return array<int, string>
     */
    public function getAudienceLabelsAttribute(): array
    {
        if ($this->share_scope !== 'targeted') {
            return ['Company-Wide'];
        }

        $labels = [];
        $deptIds = $this->department_ids;
        $roleKeys = $this->roles;
        $staffIds = $this->staff_ids;

        if ($deptIds !== []) {
            $deptNames = Department::whereIn('id', $deptIds)->pluck('name');
            foreach ($deptNames as $name) {
                $labels[] = "Dept: {$name}";
            }
        }

        $roleMap = User::availableRoles();
        foreach ($roleKeys as $key) {
            $labels[] = 'Role: '.($roleMap[$key] ?? ucfirst($key));
        }

        if ($staffIds !== []) {
            $staffNames = User::whereIn('id', $staffIds)->pluck('name');
            foreach ($staffNames as $name) {
                $labels[] = "Staff: {$name}";
            }
        }

        return $labels ?: ['Company-Wide'];
    }

    /**
     * Resolve all staff users who should receive notifications for this document.
     *
     * @return Collection<int, User>
     */
    public function resolveRecipients(?int $excludeUserId = null): Collection
    {
        if ($this->share_scope !== 'targeted') {
            return User::query()
                ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
                ->get();
        }

        $deptIds = $this->department_ids;
        $targetRoles = $this->roles;
        $staffIds = $this->staff_ids;

        return User::with('departments')
            ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->get()
            ->filter(function (User $user) use ($deptIds, $targetRoles, $staffIds): bool {
                if (in_array((int) $user->id, $staffIds, true)) {
                    return true;
                }
                if ($deptIds !== [] && count(array_intersect($user->department_ids, $deptIds)) > 0) {
                    return true;
                }
                if ($targetRoles !== [] && count(array_intersect($user->roles ?? [], $targetRoles)) > 0) {
                    return true;
                }

                return false;
            })
            ->values();
    }
}

