<?php

namespace App\Models;

use App\Services\RibbonRegistration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quest extends Model
{
	use HasFactory;

	public const RIBBON_KEY = 'signup-ribbon';
	public const HERO_REGISTRATION_KEY = 'hero-registration';
	public const HERO_REGISTRATION_XP = 10;
	public const LEGACY_HERO_REGISTRATION_TITLES = ['Hero Registration', 'Complete Your Hero Registration'];

	private const LEGACY_HERO_REGISTRATION_ID = 1;

	protected $fillable = [
		'user_id',
		'title',
		'intro_text',
		'accept_text',
		'directions_text',
		'complete_text',
		'min_level',
		'xp',
		'bonus_xp_text',
		'category_id',
		'campaign_id',
		'start_date',
		'expires_date',
		'notify_email',
		'file_paths',
		'status',
		'repeatable',
		'repeatability_text',
		'feedback_text',
		'feedback_type',

	];

	protected $casts = [
		'file_paths' => 'array', // Cast file_paths as an array
	];

	public function isRibbon(): bool
	{
		return $this->system_key === self::RIBBON_KEY;
	}

	public function hasManualSignupLink(?string $directions): bool
	{
		if (!$this->isRibbon() || !filled($directions))
		{
			return false;
		}

		$html = new \DOMDocument();
		$html->loadHTML($directions, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
		foreach ($html->getElementsByTagName('a') as $link)
		{
			if (preg_match('~^(?:https?:)?//(?:signup\.tabletopgaymers\.org|tg-signup\.test)/?$~i', trim($link->getAttribute('href'))))
			{
				return true;
			}
		}

		return false;
	}

	public static function ribbonEntryUrl(): ?string
	{
		$origin = config('services.signup.ribbon_visible') === true ? RibbonRegistration::signupOrigin(request()) : null;
		return $origin === null ? null : $origin . '/?source=hero';
	}

	public function genericRibbonLogFor(User $hero): ?QuestLog
	{
		return $hero->questLogs()->where('quest_id', $this->id)
			->where(fn ($logs) => $logs->whereHas('ribbonAward', fn ($award) => $award->where('event_id', 0))
				->orWhere(fn ($open) => $open->whereIn('status', ['Accepted', 'Dropped'])->doesntHave('ribbonAward')))
			->orderByRaw("CASE status WHEN 'Completed' THEN 0 WHEN 'Accepted' THEN 1 ELSE 2 END")
			->first();
	}

	public function isHiddenRibbon(): bool
	{
		return $this->isRibbon() && (self::ribbonEntryUrl() === null || $this->status !== 'Active');
	}

	public function scopePlayerVisible(Builder $query): Builder
	{
		return $query->where(function (Builder $visible) {
			$visible->whereNull('quests.system_key')->orWhere('quests.system_key', '!=', self::RIBBON_KEY);
			if (self::ribbonEntryUrl() !== null)
			{
				$visible->orWhere('quests.status', 'Active');
			}
		});
	}

	public function scopeHeroRegistration(Builder $query): Builder
	{
		// A keyed quest takes precedence over a matching legacy row in every query.
		$keyedQuest = static::query()->selectRaw('1')->where('system_key', self::HERO_REGISTRATION_KEY);

		return $query->where(function (Builder $registration) use ($keyedQuest): void {
			$registration->where('system_key', self::HERO_REGISTRATION_KEY)
				->orWhere(function (Builder $legacy) use ($keyedQuest): void {
					$legacy->whereKey(self::LEGACY_HERO_REGISTRATION_ID)
						->whereNull('system_key')
						->whereIn('title', self::LEGACY_HERO_REGISTRATION_TITLES)
						->where('status', 'Active')
						->where('min_level', 0)
						->where('xp', self::HERO_REGISTRATION_XP)
						->where('feedback_type', 'Hide')
						->where('repeatable', 0)
						->whereNotExists($keyedQuest->toBase());
				});
		});
	}

	public function scopeAvailableRegistration(Builder $query): Builder
	{
		return $query->heroRegistration()->where('status', 'Active')
			->where('min_level', 0)->where('xp', self::HERO_REGISTRATION_XP);
	}

	// Staff saves and reviews must not send an unfinished Hero into a locked player page.
	public function staffRouteFor(User $editor): string
	{
		if ($this->isRibbon())
		{
			return 'quests.edit';
		}

		$registration = static::availableRegistration()->first();
		return $registration && ($registration->is($this) || $registration->registrationLogFor($editor)?->status === 'Completed')
			? 'quests.show' : 'quests.edit';
	}

	public function isHeroRegistration(): bool
	{
		return $this->system_key === self::HERO_REGISTRATION_KEY
			|| ($this->system_key === null && (int) $this->getKey() === self::LEGACY_HERO_REGISTRATION_ID
				&& static::heroRegistration()->whereKey($this->getKey())->exists());
	}

	public function registrationLogFor(User $hero): ?QuestLog
	{
		return $hero->questLogs()->where('quest_id', $this->getKey())
			->orderByRaw("CASE status WHEN 'Completed' THEN 0 WHEN 'Accepted' THEN 1 ELSE 2 END")
			->orderBy('id')
			->first();
	}

	public function category(): BelongsTo
	{
		return $this->belongsTo(Category::class);
	}

	public function campaign(): BelongsTo
	{
		return $this->belongsTo(Campaign::class);
	}

	public function user(): BelongsTo
	{
		return $this->belongsTo(User::class);
	}

	public function questLogs(): HasMany
	{
		return $this->hasMany(QuestLog::class);
	}

	public static function getFeedbackTypes(): array
	{
		return [
			'Hide',
			'Text',
			'Text Required',
			'HTML',
			'HTML Required',
		];
	}

	public function files(): HasMany
	{
		return $this->hasMany(File::class);
	}
}
