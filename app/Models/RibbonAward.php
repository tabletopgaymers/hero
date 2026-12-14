<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RibbonAward extends Model
{
	public $timestamps = false;

	public function scopePending(Builder $query): Builder
	{
		return $query->select('ribbon_awards.*')
			->join('ribbon_recipients', 'ribbon_recipients.id', '=', 'ribbon_awards.recipient_id')
			->where('ribbon_recipients.environment_key', Invitation::environmentKey())
			->whereNull('quest_log_id')->where('needs_review', false);
	}
}
