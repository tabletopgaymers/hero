<?php

namespace App\Models;

use DB;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
	use HasFactory, Notifiable, HasRoles;

	/**
	 * The attributes that are mass assignable.
	 *
	 * @var array<int, string>
	 */
	protected $fillable = [
		'name',
		'email',
		'timezone',
		'password',
		'first_name',
		'last_name',
		'pronouns',
		'location',
		'public_profile',
		'phone_number',
		'country',
		'address',
		'city',
		'state',
		'zip_code',
		'past_volunteer_experience',
		'level',
		'last_login_at',
	];

	/**
	 * The attributes that should be hidden for serialization.
	 *
	 * @var array<int, string>
	 */
	protected $hidden = [
		'password',
		'remember_token',
		'ever_verified',
		'setup_invitation_id',
		'email_change_id',
	];

	protected static function booted()
	{
		static::saving(function (User $user) {
			if ($user->hasVerifiedEmail() || $user->getRawOriginal('email_verified_at') !== null)
			{
				$user->ever_verified = true;
			}
			elseif (!$user->exists)
			{
				$user->ever_verified = false;
			}
		});

		static::created(function($user)
		{
			if (!$user->setup_invitation_id)
			{
				Invitation::supersedeFor($user->email);
			}
			$user->assignRole('hero'); // Assign the 'hero' role when a new user is created
		});
	}

	// A later change back to the same address must not reactivate an earlier link.
	public function emailChangeHash(): string
	{
		return hash('sha256', implode('|', [
			app()->environment(), config('app.url'), $this->email, $this->email_change_id,
		]));
	}

	// Both confirmation paths validate the owner and current change under the user lock.
	public function confirmEmailChange(): void
	{
		\Illuminate\Support\Facades\Password::broker()->deleteToken($this);
		$this->email_change_id = null;
		$this->email_verified_at = now();
		$this->saveOrFail();
		\App\Services\RibbonAwards::claim($this);
	}

	public function badges()
	{
		return $this->belongsToMany(Badge::class, 'hero_badge');
	}

	public function completedQuests()
	{
		return $this->questLogs()->where('status', 'Completed')->with('quest');
	}

	public function questLogs()
	{
		return $this->hasMany(QuestLog::class);
	}

	public function xpPercentage()
	{
		$currentLevel = $this->calculateLevel();
		$xpThresholds = config('levels.thresholds');

		// Check if hero is at maximum level
		if ($currentLevel === count($xpThresholds) - 1)
		{
			return 100; // If at max level, show progress bar as full
		}
		// Get the XP needed to reach the current level
		$xpForCurrentLevel = $xpThresholds[$currentLevel];

		// Get the XP needed to reach the next level
		$xpForNextLevel = $xpThresholds[$currentLevel + 1];

		// Calculate XP within the current level
		$xpInCurrentLevel = $this->totalxp() - $xpForCurrentLevel;

		// Calculate the total XP required to level up from the current level
		$totalXpForLevelUp = $xpForNextLevel - $xpForCurrentLevel;

		// Calculate and return the percentage of XP within the current level
		return ($xpInCurrentLevel / $totalXpForLevelUp) * 100;
	}

	public function calculateLevel(bool $lockTotals = false)
	{
		$xpThresholds = config('levels.thresholds');

		$total = $this->totalxp($lockTotals);

		// Find the highest level that the hero's XP meets or exceeds
		foreach ($xpThresholds as $level => $threshold)
		{
			if ($total < $threshold)
			{
				return $level - 1; // Return the previous level
			}
		}

		return count($xpThresholds) - 1; // Maximum level (5 in this case) if XP exceeds the last threshold
	}

	public function totalxp(bool $lockTotals = false)
	{
		return $this->questLogs()
			->where('status', 'Completed') // Only consider completed quests
			->when($lockTotals, fn ($query) => $query->sharedLock())
			->sum(
				DB::raw('xp_awarded + COALESCE(xp_bonus, 0)') // Sum awarded XP and bonus XP (handle nulls)
			);
	}

	public function getLevelNameAttribute()
	{
		$levelNames = config('levels.names'); // Retrieve names from config
		return $levelNames[$this->level] ?? 'Unknown';
	}

	public function levelUp(bool $awardCrossedBadges = false)
	{
		$newLevel = $this->calculateLevel($awardCrossedBadges);

		if ($newLevel > $this->level)
		{
			if ($awardCrossedBadges)
			{
				$badges = Badge::whereBetween('level_requirement', [$this->level + 1, $newLevel])->pluck('id');
				$this->badges()->syncWithoutDetaching($badges);
			}
			$this->level = $newLevel;

			$this->save(); // Save the updated level

			// log that this happened
			activity()
				->causedBy($this)
				->log('Leveled up to ' . $this->level);
		}
	}

	// auto assign hero role to user

	/**
	 * Get the attributes that should be cast.
	 *
	 * @return array<string, string>
	 */
	protected function casts(): array
	{
		return [
			'email_verified_at' => 'datetime',
			'ever_verified' => 'boolean',
			'setup_invitation_id' => 'integer',
			'password' => 'hashed',
		];
	}
}
