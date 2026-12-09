<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'expires_at' => 'date',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function targetDepartments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'announcement_department');
    }

    public function targetRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'announcement_role');
    }

    public function targetUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'announcement_user');
    }

    public function acknowledgements(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'announcement_acknowledgements')
            ->withPivot('acknowledged_at')
            ->orderByPivot('acknowledged_at', 'desc');
    }

    public function viewers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'announcement_views')
            ->withPivot(['views_count', 'first_viewed_at', 'last_viewed_at'])
            ->orderByPivot('last_viewed_at', 'desc');
    }

    /**
     * Record a unique-per-user view (skips author; updates same row on repeat opens after 5-min cooldown).
     */
    public function recordView(User $user): void
    {
        if ((int) $this->author_id === (int) $user->id) {
            return;
        }

        $existing = DB::table('announcement_views')
            ->where('announcement_id', $this->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $existing) {
            DB::table('announcement_views')->insert([
                'announcement_id' => $this->id,
                'user_id' => $user->id,
                'views_count' => 1,
                'first_viewed_at' => now(),
                'last_viewed_at' => now(),
            ]);

            return;
        }

        $lastViewed = \Carbon\Carbon::parse($existing->last_viewed_at);
        if ($lastViewed->diffInMinutes(now()) >= 5) {
            DB::table('announcement_views')
                ->where('id', $existing->id)
                ->update([
                    'views_count' => $existing->views_count + 1,
                    'last_viewed_at' => now(),
                ]);
        }
    }

    public function hasBeenViewedBy(User $user): bool
    {
        if ((int) $this->author_id === (int) $user->id) {
            return true;
        }

        if ($this->relationLoaded('viewers')) {
            return $this->viewers->contains('id', $user->id);
        }

        return $this->viewers()->where('users.id', $user->id)->exists();
    }

    public function hasBeenAcknowledgedBy(User $user): bool
    {
        if ($this->relationLoaded('acknowledgements')) {
            return $this->acknowledgements->contains('id', $user->id);
        }

        return $this->acknowledgements()->where('users.id', $user->id)->exists();
    }

    /**
     * @param  array<int, int>  $departmentIds
     * @param  array<int, string>  $roleSlugs
     * @param  array<int, int>  $userIds
     */
    public function syncTargets(array $departmentIds = [], array $roleSlugs = [], array $userIds = []): void
    {
        if ($this->share_scope !== 'targeted') {
            $this->targetDepartments()->sync([]);
            $this->targetRoles()->sync([]);
            $this->targetUsers()->sync([]);

            return;
        }

        $roleIds = Role::whereIn('slug', $roleSlugs)->pluck('id')->all();

        $this->targetDepartments()->sync($departmentIds);
        $this->targetRoles()->sync($roleIds);
        $this->targetUsers()->sync($userIds);
    }

    /**
     * Scope announcements visible strictly to the author and the concerned target audience.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $deptIds = $user->department_ids;
        $roleIds = $user->role_ids;

        return $query->where(function (Builder $outer) use ($user, $deptIds, $roleIds): void {
            $outer->where('author_id', $user->id)
                ->orWhere(function (Builder $pub) use ($user, $deptIds, $roleIds): void {
                    $pub->where('status', 'published')
                        ->where(function (Builder $audience) use ($user, $deptIds, $roleIds): void {
                            $audience->where('share_scope', 'all')
                                ->orWhereHas('targetUsers', fn (Builder $q) => $q->where('users.id', $user->id));

                            if ($deptIds !== []) {
                                $audience->orWhereHas('targetDepartments', fn (Builder $q) => $q->whereIn('departments.id', $deptIds));
                            }
                            if ($roleIds !== []) {
                                $audience->orWhereHas('targetRoles', fn (Builder $q) => $q->whereIn('roles.id', $roleIds));
                            }
                        });
                });
        });
    }

    public function isVisibleTo(User $user): bool
    {
        if ((int) $this->author_id === (int) $user->id) {
            return true;
        }

        if ($this->status !== 'published') {
            return false;
        }

        if ($this->share_scope !== 'targeted') {
            return true;
        }

        $this->loadMissing(['targetDepartments', 'targetRoles', 'targetUsers']);

        if ($this->targetUsers->contains('id', $user->id)) {
            return true;
        }

        if (count(array_intersect($this->department_ids, $user->department_ids)) > 0) {
            return true;
        }

        return count(array_intersect($this->roles, $user->role_slugs)) > 0;
    }

    /**
     * Only the staff member who posted the announcement can edit or delete it.
     */
    public function canBeManagedBy(User $user): bool
    {
        return (int) $this->author_id === (int) $user->id;
    }

    public function getDepartmentIdsAttribute(): array
    {
        return $this->targetDepartments->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function getRolesAttribute(): array
    {
        return $this->targetRoles->pluck('slug')->all();
    }

    public function getStaffIdsAttribute(): array
    {
        return $this->targetUsers->pluck('id')->map(fn ($id) => (int) $id)->all();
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

        $this->loadMissing(['targetDepartments', 'targetRoles', 'targetUsers']);

        $labels = [];
        foreach ($this->targetDepartments as $dept) {
            $labels[] = "Dept: {$dept->name}";
        }
        foreach ($this->targetRoles as $role) {
            $labels[] = "Role: {$role->name}";
        }
        foreach ($this->targetUsers as $staff) {
            $labels[] = "Staff: {$staff->name}";
        }

        return $labels ?: ['Company-Wide'];
    }

    /**
     * Resolve all staff recipients via pivot relationships.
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

        $this->loadMissing(['targetDepartments', 'targetRoles', 'targetUsers']);

        $deptIds = $this->targetDepartments->pluck('id')->all();
        $roleIds = $this->targetRoles->pluck('id')->all();
        $userIds = $this->targetUsers->pluck('id')->all();

        return User::query()
            ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->where(function (Builder $q) use ($deptIds, $roleIds, $userIds): void {
                if ($userIds !== []) {
                    $q->orWhereIn('id', $userIds);
                }
                if ($deptIds !== []) {
                    $q->orWhereHas('departments', fn (Builder $dq) => $dq->whereIn('departments.id', $deptIds));
                }
                if ($roleIds !== []) {
                    $q->orWhereHas('roles', fn (Builder $rq) => $rq->whereIn('roles.id', $roleIds));
                }
            })
            ->get();
    }
}
