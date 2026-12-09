<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name',
        'description',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(Document::class, 'document_role');
    }

    public function announcements(): BelongsToMany
    {
        return $this->belongsToMany(Announcement::class, 'announcement_role');
    }

    /**
     * Default system roles map [slug => name].
     *
     * @return array<string, string>
     */
    public static function defaultRoleMap(): array
    {
        return [
            'employee' => 'Employee',
            'manager' => 'Manager',
            'admin' => 'Admin',
            'hr' => 'HR Officer',
            'it_support' => 'IT Support',
        ];
    }

    /**
     * Ensure default roles exist in the roles table and return [slug => name].
     *
     * @return array<string, string>
     */
    public static function optionsMap(): array
    {
        $existing = self::orderBy('id')->pluck('name', 'slug')->all();

        return $existing !== [] ? $existing : self::defaultRoleMap();
    }
}

