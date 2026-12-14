<?php

namespace App\Models;

use App\Access\LevelAccess;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use LogicException;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property bool $is_admin
 * @property string $learner_ref
 * @property string $theory_locale The language lesson theory is shown in (one of hub.content_locales).
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
// is_admin and learner_ref stay out of $fillable and are hidden: only
// `php artisan hub:make-admin` changes the flag, and neither reaches the
// browser.
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'is_admin', 'learner_ref'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * New accounts study the theory in English. `theory_locale` stays out of
     * $fillable: only its own validated endpoint changes it.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['theory_locale' => 'en'];

    /**
     * The opaque reference sent to Parlora Tutor: a random UUID v4 (v7 would
     * encode the sign-up time), set once at creation and never changed.
     */
    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->learner_ref = (string) Str::uuid();
        });

        // Every account starts with the first level of the course. With no
        // level yet, content:import grants it later.
        static::created(function (User $user) {
            app(LevelAccess::class)->grantInitial($user);
        });

        static::updating(function (User $user) {
            if ($user->isDirty('learner_ref')) {
                throw new LogicException('learner_ref is immutable.');
            }
        });

        // Recordings are deleted with the account; the attempt rows go with
        // the foreign-key cascade. Files go only once the row is really gone
        // (after the query and after any surrounding transaction commits), so a
        // failed account deletion never loses them.
        static::deleted(function (User $user) {
            DB::afterCommit(fn () => Storage::disk('learner-audio')->deleteDirectory((string) $user->id));
        });
    }

    /** @return HasMany<LessonProgress, $this> */
    public function lessonProgress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    /** @return HasMany<LevelUnlock, $this> */
    public function levelUnlocks(): HasMany
    {
        return $this->hasMany(LevelUnlock::class);
    }

    /** @return HasMany<ExerciseAttempt, $this> */
    public function exerciseAttempts(): HasMany
    {
        return $this->hasMany(ExerciseAttempt::class);
    }

    /**
     * The panel rule lives in one place: the `accessContentPanel` gate.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return Gate::forUser($this)->allows('accessContentPanel');
    }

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
            'two_factor_confirmed_at' => 'datetime',
            'is_admin' => 'boolean',
        ];
    }
}
