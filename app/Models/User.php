<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var array<int, string> */
    protected $fillable = [
        'name',
        'username',
        'email',
        'job_title',
        'phone',
        'office_location',
        'bio',
        'password',
        'invite_code_hash',
        'invite_code_expires_at',
        'must_set_password',
    ];

    /** @var array<int, string> */
    protected $hidden = [
        'password',
        'remember_token',
        'invite_code_hash',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'invite_code_expires_at' => 'datetime',
            'must_set_password' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /**
     * All available intranet roles [slug => name].
     *
     * @return array<string, string>
     */
    public static function availableRoles(): array
    {
        return Role::optionsMap();
    }

    /**
     * Generate a unique username using project initials (TB) + staff initials + sequence (e.g. TB-NT001).
     */
    public static function generateUniqueUsername(string $fullName): string
    {
        $words = preg_split('/\s+/', trim($fullName)) ?: [];
        $first = Str::upper(Str::substr(preg_replace('/[^A-Za-z]/', '', $words[0] ?? 'U'), 0, 1));
        $last = count($words) > 1
            ? Str::upper(Str::substr(preg_replace('/[^A-Za-z]/', '', end($words) ?: 'X'), 0, 1))
            : Str::upper(Str::substr(preg_replace('/[^A-Za-z]/', '', $words[0] ?? 'US'), 1, 1) ?: 'X');

        $prefix = 'TB-'.($first ?: 'U').($last ?: 'X');
        $counter = 1;

        do {
            $candidate = sprintf('%s%03d', $prefix, $counter);
            $counter++;
        } while (self::where('username', $candidate)->exists());

        return $candidate;
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class)->withTimestamps();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'uploader_id');
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'author_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Sync user's roles by role slugs (creates missing roles safely if needed).
     *
     * @param  array<int, string>  $slugs
     */
    public function syncRoleSlugs(array $slugs): void
    {
        $defaults = Role::defaultRoleMap();
        $roleIds = [];

        foreach (array_unique($slugs) as $slug) {
            $role = Role::firstOrCreate(
                ['slug' => $slug],
                ['name' => $defaults[$slug] ?? Str::title(str_replace('_', ' ', $slug))]
            );
            $roleIds[] = $role->id;
        }

        $this->roles()->sync($roleIds);
        $this->unsetRelation('roles');
    }

    /**
     * Array of role slugs assigned to this user (e.g. ['admin', 'manager']).
     *
     * @return array<int, string>
     */
    public function getRoleSlugsAttribute(): array
    {
        $slugs = $this->roles->pluck('slug')->all();

        return $slugs !== [] ? $slugs : ['employee'];
    }

    /**
     * @return array<int, int>
     */
    public function getRoleIdsAttribute(): array
    {
        return $this->roles->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function hasRole(string $slug): bool
    {
        return in_array($slug, $this->role_slugs, true);
    }

    /**
     * @param  array<int, string>  $slugs
     */
    public function hasAnyRole(array $slugs): bool
    {
        return count(array_intersect($this->role_slugs, $slugs)) > 0;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function getRoleAttribute(): string
    {
        return $this->role_slugs[0] ?? 'employee';
    }

    public function getDepartmentAttribute(): ?Department
    {
        return $this->departments->first();
    }

    /**
     * @return array<int, int>
     */
    public function getDepartmentIdsAttribute(): array
    {
        return $this->departments->pluck('id')->map(fn ($id) => (int) $id)->all();
    }
}
