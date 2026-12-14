<?php

namespace App\Http\Controllers;

use App\Business;
use App\Services\Telegram\TelegramClient;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * "Notifications Telegram" tab of Business settings.
 *
 * Everything lives in business.common_settings['telegram'] = [
 *     'chat_id' => ..., 'username' => ..., 'events' => ['credit_sale' => ['enabled' => 1], 'large_sale' => ['enabled' => 1, 'threshold' => 5000], ...]
 * ]
 *
 * Linking has no webhook: the "Connect Telegram" link carries a signed token (business id + expiry), and the
 * settings page polls the bot's pending messages (getUpdates) until it finds "/start <token>".
 */
class TelegramSettingsController extends Controller
{
    protected $client;

    public function __construct(TelegramClient $client)
    {
        $this->client = $client;
    }

    /**
     * Generate the "Connect Telegram" link.
     */
    public function generateLink()
    {
        $this->authorizeSettings();

        $minutes = (int) config('telegram_notifications.link_token_ttl_minutes', 15);

        return response()->json([
            'success' => true,
            'url' => $this->deepLink($minutes),
            'expires_in_minutes' => $minutes,
            'linked_at' => (int) ($this->settings()['telegram']['linked_at'] ?? 0),
        ]);
    }

    /**
     * Plain link (no JavaScript): opens the bot with a fresh token.
     */
    public function go()
    {
        $this->authorizeSettings();

        return redirect()->away($this->deepLink((int) config('telegram_notifications.link_token_ttl_minutes', 15)));
    }

    /**
     * Plain link (no JavaScript): reads the bot's messages once, then returns to the settings page with the result.
     */
    public function check()
    {
        $this->authorizeSettings();

        $error = $this->processUpdates();
        $telegram = $this->settings()['telegram'] ?? [];

        if ($error !== null) {
            $status = ['success' => 0, 'msg' => 'Telegram : '.$error];
        } elseif (! empty($telegram['chat_id'])) {
            $status = ['success' => 1, 'msg' => 'Telegram est connecté.'];
        } else {
            $status = ['success' => 0, 'msg' => "Aucun message reçu pour l'instant. Ouvrez le lien, appuyez sur Démarrer, puis réessayez."];
        }

        return redirect('business/settings')->with('status', $status);
    }

    /**
     * Called every few seconds by the settings page once the link was opened.
     */
    public function poll()
    {
        $this->authorizeSettings();

        $error = $this->processUpdates();

        if ($error !== null) {
            return response()->json(['success' => false, 'msg' => $error]);
        }

        $telegram = $this->settings()['telegram'] ?? [];

        return response()->json([
            'success' => true,
            'linked' => ! empty($telegram['chat_id']),
            'username' => $telegram['username'] ?? null,
            'linked_at' => (int) ($telegram['linked_at'] ?? 0),
        ]);
    }

    protected function deepLink(int $minutes): string
    {
        $payload = $this->businessId().'x'.dechex(time() + $minutes * 60);

        return 'https://t.me/'.config('services.telegram.bot_username').'?start='.$payload.'x'.$this->sign($payload);
    }

    /**
     * Read the bot's pending messages and link every valid "/start <token>". Returns an error text or null.
     */
    protected function processUpdates(): ?string
    {
        $response = $this->client->getUpdates();

        if (! $response['ok']) {
            return (string) $response['description'];
        }

        $updates = (array) $response['result'];

        foreach ($updates as $update) {
            $text = $update['message']['text'] ?? '';
            if (strpos($text, '/start ') !== 0) {
                continue;
            }

            $businessId = $this->businessIdFromToken(trim(substr($text, 7)));
            if ($businessId) {
                $this->link($businessId, $update['message']);
            }
        }

        // Confirm what was read so Telegram does not send it again.
        if (! empty($updates)) {
            $last = max(array_column($updates, 'update_id'));
            $this->client->getUpdates(['offset' => $last + 1, 'limit' => 1]);
        }

        return null;
    }

    public function disconnect()
    {
        $this->authorizeSettings();

        $business = Business::find($this->businessId());
        $settings = is_array($business->common_settings) ? $business->common_settings : [];
        unset($settings['telegram']['chat_id'], $settings['telegram']['username']);
        $business->common_settings = $settings;
        $business->save();

        return response()->json(['success' => true, 'msg' => 'Telegram déconnecté.']);
    }

    /**
     * Save which notifications are enabled (and the large-sale threshold).
     */
    public function save(Request $request)
    {
        $this->authorizeSettings();

        $input = (array) $request->input('events', []);
        $events = [];

        foreach (config('telegram_notifications.events') as $key => $event) {
            $row = (array) ($input[$key] ?? []);
            $events[$key] = ['enabled' => ! empty($row['enabled']) ? 1 : 0];

            if (isset($event['threshold'])) {
                $events[$key]['threshold'] = (isset($row['threshold']) && is_numeric($row['threshold'])) ? (float) $row['threshold'] : '';
            }
        }

        $business = Business::find($this->businessId());
        $settings = is_array($business->common_settings) ? $business->common_settings : [];
        $settings['telegram']['events'] = $events;
        $business->common_settings = $settings;
        $business->save();

        return response()->json(['success' => true, 'msg' => 'Notifications Telegram enregistrées.']);
    }

    public function test()
    {
        $this->authorizeSettings();

        $chatId = $this->settings()['telegram']['chat_id'] ?? null;
        if (empty($chatId)) {
            return response()->json(['success' => false, 'msg' => "Telegram n'est pas encore connecté."]);
        }

        $result = $this->client->sendMessage($chatId, "🔔 <b>Test Simplex Gestion</b>\nLes notifications Telegram fonctionnent.");

        return response()->json([
            'success' => $result['ok'],
            'msg' => $result['ok'] ? 'Message de test envoyé.' : 'Échec : '.$result['description'],
        ]);
    }

    protected function link(int $businessId, array $message): void
    {
        $business = Business::find($businessId);
        if (empty($business)) {
            return;
        }

        $settings = is_array($business->common_settings) ? $business->common_settings : [];
        $settings['telegram']['chat_id'] = (string) $message['chat']['id'];
        $settings['telegram']['username'] = $message['from']['username'] ?? null;
        $settings['telegram']['linked_at'] = time();
        $business->common_settings = $settings;
        $business->save();

        $this->client->sendMessage($message['chat']['id'], '✅ <b>Telegram connecté</b> à '.e($business->name).".\nVous recevrez ici les notifications choisies dans les paramètres.");
    }

    protected function businessIdFromToken(string $token): ?int
    {
        $parts = explode('x', $token);

        if (count($parts) !== 3 || ! ctype_digit($parts[0]) || ! ctype_xdigit($parts[1])) {
            return null;
        }

        $payload = $parts[0].'x'.$parts[1];

        if (! hash_equals($this->sign($payload), $parts[2]) || hexdec($parts[1]) < time()) {
            return null;
        }

        return (int) $parts[0];
    }

    protected function sign(string $payload): string
    {
        return substr(hash_hmac('sha256', $payload, config('app.key')), 0, 20);
    }

    protected function businessId(): int
    {
        return (int) request()->session()->get('user.business_id');
    }

    protected function settings(): array
    {
        $business = Business::find($this->businessId());

        return is_array($business->common_settings) ? $business->common_settings : [];
    }

    protected function authorizeSettings(): void
    {
        if (! auth()->user()->can('business_settings.access')) {
            abort(403, 'Unauthorized action.');
        }
    }
}
