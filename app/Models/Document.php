<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploader_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(DocumentFile::class);
    }

    public function targetDepartments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'document_department');
    }

    public function targetRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'document_role');
    }

    public function targetUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'document_user');
    }

    public function viewers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'document_views')
            ->withPivot(['views_count', 'first_viewed_at', 'last_viewed_at'])
            ->orderByPivot('last_viewed_at', 'desc');
    }

    /**
     * Record a unique-per-user view (skips uploader; updates same row on repeat opens after 5-min cooldown).
     */
    public function recordView(User $user): void
    {
        if ((int) $this->uploader_id === (int) $user->id) {
            return;
        }

        $existing = DB::table('document_views')
            ->where('document_id', $this->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $existing) {
            DB::table('document_views')->insert([
                'document_id' => $this->id,
                'user_id' => $user->id,
                'views_count' => 1,
                'first_viewed_at' => now(),
                'last_viewed_at' => now(),
            ]);

            return;
        }

        $lastViewed = \Carbon\Carbon::parse($existing->last_viewed_at);
        if ($lastViewed->diffInMinutes(now()) >= 5) {
            DB::table('document_views')
                ->where('id', $existing->id)
                ->update([
                    'views_count' => $existing->views_count + 1,
                    'last_viewed_at' => now(),
                ]);
        }
    }

    public function hasBeenViewedBy(User $user): bool
    {
        if ((int) $this->uploader_id === (int) $user->id) {
            return true;
        }

        if ($this->relationLoaded('viewers')) {
            return $this->viewers->contains('id', $user->id);
        }

        return $this->viewers()->where('users.id', $user->id)->exists();
    }

    /**
     * Sync all targeted pivot tables cleanly.
     *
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
     * Scope documents visible strictly to the uploader and the concerned target audience.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $deptIds = $user->department_ids;
        $roleIds = $user->role_ids;

        return $query->where(function (Builder $outer) use ($user, $deptIds, $roleIds): void {
            // Always see own uploads (including own drafts)
            $outer->where('uploader_id', $user->id)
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
        if ((int) $this->uploader_id === (int) $user->id) {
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
     * Only the staff member who uploaded the document can edit or delete it.
     */
    public function canBeManagedBy(User $user): bool
    {
        return (int) $this->uploader_id === (int) $user->id;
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

    public function getTotalSizeAttribute(): string
    {
        return DocumentFile::formatBytes((int) $this->files->sum('file_size'));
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
     * Resolve all staff users who should receive email notifications via pivot relationships.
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
