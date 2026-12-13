<?php

namespace App\Http\Controllers;

use App\Jobs\SendTelegramMessage;
use App\Services\Telegram\TelegramClient;
use App\Services\Telegram\TelegramLinker;
use App\Services\Telegram\TelegramPreferences;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Backs the "Notifications Telegram" tab of Business settings.
 * Everything is scoped to the logged-in user: there is no screen to manage other users' devices.
 */
class TelegramSettingsController extends Controller
{
    protected $linker;

    protected $preferences;

    protected $client;

    public function __construct(TelegramLinker $linker, TelegramPreferences $preferences, TelegramClient $client)
    {
        $this->linker = $linker;
        $this->preferences = $preferences;
        $this->client = $client;
    }

    /**
     * Generate the one-time "Connect Telegram" link.
     */
    public function generateLink(Request $request)
    {
        $this->authorizeSettings();

        if (empty(config('services.telegram.bot_token')) || empty(config('services.telegram.webhook_secret'))) {
            return response()->json([
                'success' => false,
                'msg' => "Telegram n'est pas encore configuré sur ce serveur. Contactez le support.",
            ]);
        }

        $link = $this->linker->createDeepLink($request->user());

        if (empty($link)) {
            return response()->json(['success' => false, 'msg' => 'Impossible de générer le lien Telegram.']);
        }

        return response()->json([
            'success' => true,
            'url' => $link['url'],
            'expires_in_minutes' => $link['expires_in_minutes'],
        ]);
    }

    /**
     * Polled by the settings tab after the link was opened, to show "Connecté".
     */
    public function status(Request $request)
    {
        $this->authorizeSettings();

        $link = $this->preferences->activeLink($request->user());

        return response()->json([
            'linked' => ! empty($link),
            'username' => optional($link)->tg_username,
        ]);
    }

    /**
     * Save the notification choices of the logged-in user.
     */
    public function save(Request $request)
    {
        $this->authorizeSettings();

        $events = $request->input('events', []);
        if (! is_array($events)) {
            $events = [];
        }

        $this->preferences->save($request->user(), $events);

        return response()->json(['success' => true, 'msg' => 'Préférences de notification enregistrées.']);
    }

    /**
     * Send a test message to the logged-in user's chat.
     */
    public function test(Request $request)
    {
        $this->authorizeSettings();

        $link = $this->preferences->activeLink($request->user());

        if (empty($link)) {
            return response()->json(['success' => false, 'msg' => "Telegram n'est pas encore connecté."]);
        }

        SendTelegramMessage::dispatch(
            $link->id,
            (string) $link->chat_id,
            "🔔 <b>Test Simplex Gestion</b>\nLes notifications Telegram fonctionnent."
        );

        return response()->json(['success' => true, 'msg' => 'Message de test envoyé.']);
    }

    protected function authorizeSettings(): void
    {
        if (! auth()->user()->can('business_settings.access')) {
            abort(403, 'Unauthorized action.');
        }
    }
}
