<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Models\RegistrationRequest;

// MODELO NG USER — ang ESTUDYANTE (ang pinakamahalagang user ng sistema).
// Bawat estudyante ay may SR code (hal. 23-64458), sticker number,
// department, at photo. Ito ang hinahanap ng guard tuwing mag-scan ng QR.
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    // Pinapalitan nito ang default email template ng Laravel para sa
    // "forgot password" — ginagamit natin ang sariling template (CustomResetPassword)
    // para tugma sa itsura ng LAGDA.
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\CustomResetPassword($token));
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'sr_code',
        'sticker_no',
        'expiration_date',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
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
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'expiration_date' => 'date',
            'is_active' => 'boolean',
            'setup_completed' => 'boolean',
        ];
    }

    public function vehicles(): HasMany
    {
        // Isang estudyante ay maaaring magkaroon ng maraming sasakyan.
        return $this->hasMany(Vehicle::class);
    }

    public function registrationRequests(): HasMany
    {
        // Isang estudyante ay maaaring magsumite ng maraming application.
        return $this->hasMany(RegistrationRequest::class);
    }

    // "Accessor" — tuwing babasahin ang $user->department_full, ire-render
    // nito ang buong pangalan ng college (hal. 'CICS' -> buong pangalan).
    public function getDepartmentFullAttribute(): string
    {
        return match ($this->department) {
            'CET'     => 'College of Engineering and Technology - JPLPC Malvar Campus',
            'CTE'     => 'College of Teacher Education - JPLPC Malvar Campus',
            'CABEIHM' => 'College of Accountancy, Business, Economics and International Hospitality Management - JPLPC Malvar Campus',
            'CICS'    => 'College of Informatics and Computing Sciences - JPLPC Malvar Campus',
            'CAS'     => 'College of Arts and Sciences - JPLPC Malvar Campus',
            'CCJE'    => 'College of Criminal Justice Education - JPLPC Malvar Campus',
            default   => $this->department ?? 'N/A',
        };
    }
}
