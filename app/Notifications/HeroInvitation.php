<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use function Illuminate\Support\defer;

class HeroInvitation extends Notification
{
	private function __construct(private Invitation $invitation) {}

	public static function deliver(?Invitation $invitation): void
	{
		// Keep SMTP work out of the public response, including on resend.
		defer(function () use ($invitation) {
			if (!$invitation?->isUsable())
			{
				return;
			}

			try
			{
				Notifications::route('mail', $invitation->email)->notify(new self($invitation));
			}
			catch (TransportExceptionInterface)
			{
				logger()->warning('Hero invitation mail transport failed.');
			}
		});
	}

	public function via(object $notifiable): array
	{
		return ['mail'];
	}

	public function toMail(object $notifiable): MailMessage
	{
		$path = route('invitations.show', ['token' => $this->invitation->token], false);

		return (new MailMessage)
			->subject('Your Tabletop Gaymers Hero invitation')
			->line('Choose a password to verify your email address and start your adventure.')
			->action('Set up Hero', rtrim(config('app.url'), '/') . $path)
			->line('This link expires on ' . $this->invitation->expires_at . ' UTC. If you did not request it, ignore this email.');
	}
}
