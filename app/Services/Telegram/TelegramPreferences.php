<?php

namespace App\Services\Telegram;

use App\TelegramLink;
use App\TelegramNotificationSetting;
use App\User;

/**
 * Reads and saves the notification choices of one user (what the settings tab shows).
 */
class TelegramPreferences
{
    /**
     * The active link of a user, if any.
     */
    public function activeLink(User $user): ?TelegramLink
    {
        return TelegramLink::where('user_id', $user->id)
            ->where('business_id', $user->business_id)
            ->where('is_active', 1)
            ->first();
    }

    /**
     * The catalogue grouped for display, with the user's current choices.
     *
     * @return array [group label => [event key => ['label','description','enabled','threshold','threshold_meta']]]
     */
    public function forUser(User $user): array
    {
        $saved = TelegramNotificationSetting::where('user_id', $user->id)
            ->where('business_id', $user->business_id)
            ->get()
            ->keyBy('event_key');

        $groups = [];
        foreach (config('telegram_notifications.events', []) as $key => $event) {
            $row = $saved->get($key);

            $groups[$event['group']][$key] = [
                'label' => $event['label'],
                'description' => $event['description'],
                'enabled' => $row ? (bool) $row->enabled : (bool) ($event['default'] ?? true),
                'threshold' => $row && $row->threshold !== null ? (float) $row->threshold : null,
                'threshold_meta' => $event['threshold'] ?? null,
            ];
        }

        return $groups;
    }

    /**
     * Save the choices posted by the settings tab. Unknown event keys are ignored.
     *
     * @param  array  $events  [event key => ['enabled' => 0|1, 'threshold' => ?string]]
     */
    public function save(User $user, array $events): void
    {
        $catalogue = config('telegram_notifications.events', []);

        foreach ($catalogue as $key => $event) {
            if (! array_key_exists($key, $events)) {
                continue;
            }

            $input = (array) $events[$key];
            $enabled = ! empty($input['enabled']) && $input['enabled'] !== 'false' && $input['enabled'] !== '0';

            $threshold = null;
            if (! empty($event['threshold']) && isset($input['threshold']) && $input['threshold'] !== '') {
                $normalized = str_replace([' ', ','], ['', '.'], (string) $input['threshold']);
                if (is_numeric($normalized) && (float) $normalized >= 0) {
                    $threshold = round((float) $normalized, 4);
                }
            }

            // A "large sale" alert without a threshold cannot fire.
            if (! empty($event['threshold']) && $threshold === null) {
                $enabled = false;
            }

            TelegramNotificationSetting::updateOrCreate(
                ['user_id' => $user->id, 'event_key' => $key],
                [
                    'business_id' => $user->business_id,
                    'enabled' => $enabled,
                    'threshold' => $threshold,
                ]
            );
        }
    }
}
