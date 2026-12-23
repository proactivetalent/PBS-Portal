<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Mime\Email;

/**
 * One email per member per run: either the morning digest or an instant
 * critical alert. Events are grouped by building. Sent immediately (not
 * queued) so the dispatcher's guards and ledger stay in step.
 */
class AlertEmailNotification extends Notification
{
    public Collection $events;
    public string $channel;
    public string $unsubscribeUrl;

    public function __construct(Collection $events, string $channel, string $unsubscribeUrl)
    {
        $this->events = $events;
        $this->channel = $channel;
        $this->unsubscribeUrl = $unsubscribeUrl;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function buildings($notifiable): Collection
    {
        $props = DB::table('properties')->where('user_id', $notifiable->id)
            ->get(['id', 'bin', 'bbl', 'house_number', 'stname', 'boro']);

        return $this->events->groupBy(function ($e) {
            return $e->bin ?: ('bbl:' . $e->bbl);
        })->map(function ($items, $key) use ($props) {
            $first = $items->first();
            $p = $props->first(fn ($p) => ($first->bin && $p->bin == $first->bin) || ($first->bbl && $p->bbl == $first->bbl));
            $address = $p ? trim($p->house_number . ' ' . $p->stname) : ($first->bin ? 'BIN ' . $first->bin : 'BBL ' . $first->bbl);
            return [
                'address' => $address ?: 'Your building',
                'property_id' => $p->id ?? null,
                'critical' => $items->where('severity', 'critical')->values(),
                'normal' => $items->where('severity', '!=', 'critical')->values(),
            ];
        })->sortByDesc(fn ($b) => $b['critical']->count())->values();
    }

    public function subject($notifiable): string
    {
        $buildings = $this->buildings($notifiable);
        $count = $this->events->count();

        if ($this->channel === 'instant') {
            $b = $buildings->first();
            return 'Action needed: ' . $this->events->first()->dataset_label . ' at ' . $b['address'];
        }
        if ($buildings->count() === 1) {
            return $count . ' update' . ($count === 1 ? '' : 's') . ' at ' . $buildings->first()['address'];
        }
        return $count . ' updates across ' . $buildings->count() . ' of your buildings';
    }

    public function toMail($notifiable)
    {
        $unsubscribe = $this->unsubscribeUrl;

        return (new MailMessage)
            ->from(config('mail.from.address'), config('alerts.from_name', 'PBS Alerts'))
            ->subject($this->subject($notifiable))
            ->view('emails.alerts.alert', [
                'user' => $notifiable,
                'buildings' => $this->buildings($notifiable),
                'channel' => $this->channel,
                'unsubscribeUrl' => $unsubscribe,
                'settingsUrl' => route('profile'),
            ])
            ->withSymfonyMessage(function (Email $message) use ($unsubscribe) {
                $message->getHeaders()->addTextHeader('List-Unsubscribe', '<' . $unsubscribe . '>');
                $message->getHeaders()->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            });
    }
}
