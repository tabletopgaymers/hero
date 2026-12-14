<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Notifications\HeroInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class AdminInvitationController extends Controller
{
	private const STATUSES = ['Pending', 'Expired', 'Closed', 'Accepted', 'Revoked', 'Superseded', 'Unavailable'];

	public function filter(Request $request): RedirectResponse
	{
		// Keep email searches out of URLs, referrers and pagination links.
		$filters = $request->has('clear') ? [] : $request->validate([
			'search' => ['nullable', 'string', 'max:255'],
			'origin' => ['nullable', Rule::in(['hero', 'signup'])],
			'status' => ['nullable', Rule::in(self::STATUSES)],
		]);
		$request->session()->put('invitation_filters.' . $request->user()->id, $filters);

		return to_route('admin.invitations.index');
	}

	public function index(Request $request): Response
	{
		$filters = $request->session()->get('invitation_filters.' . $request->user()->id, []);
		$now = now('UTC')->toImmutable();
		// Project only display fields. Use the same status for filtering and rendering.
		$invitations = Invitation::inEnvironment()
			->leftJoin('users', 'users.email', '=', 'invitations.email')
			->select(['invitations.id', 'invitations.email', 'origin', 'issued_at', 'expires_at', 'accepted_at'])
			->selectSub(\Illuminate\Support\Facades\DB::table('ribbon_awards')
				->join('ribbon_recipients', 'ribbon_recipients.id', '=', 'ribbon_awards.recipient_id')
				->where('ribbon_recipients.environment_key', Invitation::environmentKey())
				->whereColumn('ribbon_recipients.email', 'invitations.email')
				->where(fn ($query) => $query->whereNull('ribbon_awards.user_id')
					->orWhereColumn('ribbon_awards.user_id', 'invitations.user_id'))
				->whereNull('quest_log_id')->where('needs_review', false)->selectRaw('COALESCE(SUM(xp), 0)'), 'pending_xp')
			->selectRaw("CASE
				WHEN accepted_at IS NOT NULL THEN 'Accepted'
				WHEN revoked_at IS NOT NULL THEN 'Revoked'
				WHEN superseded_at IS NOT NULL THEN 'Superseded'
				WHEN COALESCE(is_current, 0) <> 1
					OR COALESCE(users.id, 0) <> COALESCE(invitations.user_id, 0)
					OR (users.id IS NOT NULL AND (COALESCE(ever_verified, 1) <> 0 OR email_verified_at IS NOT NULL))
					THEN 'Unavailable'
				WHEN issued_at <= ? THEN 'Closed'
				WHEN expires_at <= ? THEN 'Expired'
				ELSE 'Pending' END AS invitation_status", [$now->subDays(105), $now])
			->when(filled($filters['search'] ?? null), fn ($query) =>
				$query->where('invitations.email', 'like', '%' . addcslashes($filters['search'], '\\%_') . '%'))
			->when($filters['origin'] ?? null, fn ($query, $origin) => $query->where('origin', $origin))
			->when($filters['status'] ?? null, fn ($query, $status) => $query->having('invitation_status', $status))
			->orderByDesc('invitations.id')->paginate(25);

		return response()->view('admin.invitations', [
			'invitations' => $invitations, 'filters' => $filters, 'statuses' => self::STATUSES,
		])->header('Cache-Control', 'private, no-store');
	}

	public function resend(Request $request, int $id): RedirectResponse
	{
		$invitation = Invitation::inEnvironment()->findOrFail($id);
		if ($request->boolean('replace'))
		{
			$invitation = Invitation::issue($invitation->email, $invitation->origin, $invitation);
		}
		if (!$invitation?->isUsable())
		{
			return $this->unavailable();
		}

		HeroInvitation::deliver($invitation);
		return to_route('admin.invitations.index')->with('success', 'Delivery requested for the original address.');
	}

	public function revoke(int $id): RedirectResponse
	{
		$invitation = Invitation::inEnvironment()->findOrFail($id);
		if ((!$invitation->isUsable() && !$invitation->canReplace()) || !$invitation->revoke())
		{
			return $this->unavailable();
		}

		return to_route('admin.invitations.index')->with('success', 'Invitation revoked. The link can no longer be used or replaced.');
	}

	private function unavailable(): RedirectResponse
	{
		return to_route('admin.invitations.index')->with('warning', 'This invitation is no longer eligible for that action.');
	}
}
