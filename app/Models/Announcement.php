<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

class Announcement extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'body',
        'category',
        'status',
        'priority',
        'is_pinned',
        'expires_at',
        'author_id',
        'share_scope',
        'target_department_ids',
        'target_roles',
        'target_staff_ids',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'expires_at' => 'date',
            'target_department_ids' => 'array',
            'target_roles' => 'array',
            'target_staff_ids' => 'array',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function acknowledgements(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'announcement_acknowledgements')
            ->withPivot('acknowledged_at');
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

    public function getAcknowledgedCountAttribute(): int
    {
        if (array_key_exists('acknowledgements_count', $this->attributes)) {
            return (int) $this->attributes['acknowledgements_count'];
        }

        return $this->acknowledgements()->count();
    }

    /**
     * @return array<int, string>
     */
    public function getAudienceLabelsAttribute(): array
    {
        if ($this->share_scope !== 'targeted') {
            return ['Company-Wide'];
        }

        $labels = [];
        if ($this->department_ids !== []) {
            foreach (Department::whereIn('id', $this->department_ids)->pluck('name') as $name) {
                $labels[] = "Dept: {$name}";
            }
        }

        $roleMap = User::availableRoles();
        foreach ($this->roles as $key) {
            $labels[] = 'Role: '.($roleMap[$key] ?? ucfirst($key));
        }

        if ($this->staff_ids !== []) {
            foreach (User::whereIn('id', $this->staff_ids)->pluck('name') as $name) {
                $labels[] = "Staff: {$name}";
            }
        }

        return $labels ?: ['Company-Wide'];
    }

    /**
     * Resolve all staff users who should receive email notifications for this announcement.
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

