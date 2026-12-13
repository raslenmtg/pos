<?php

namespace App\Http\Controllers;

use App\Business;
use App\Services\Telegram\TelegramClient;
use App\Services\Telegram\TelegramLinker;
use App\TelegramLink;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

/**
 * Receives Telegram updates for @SimplexGestionBot.
 *
 * Security:
 *  - the URL contains a secret segment AND Telegram sends the same secret in the
 *    X-Telegram-Bot-Api-Secret-Token header (set by `php artisan telegram:webhook set`);
 *  - only private chats are handled, so a group can never be linked (a group would let every member read alerts);
 *  - the business always comes from the one-time token, never from chat text.
 *
 * Commands: /start <token>, /start, /stop, /status, /help
 */
class TelegramWebhookController extends Controller
{
    protected $client;

    protected $linker;

    public function __construct(TelegramClient $client, TelegramLinker $linker)
    {
        $this->client = $client;
        $this->linker = $linker;
    }

    public function handle(Request $request, $secret)
    {
        $expected = (string) config('services.telegram.webhook_secret');

        if ($expected === '' || ! hash_equals($expected, (string) $secret)) {
            abort(404);
        }

        if (! hash_equals($expected, (string) $request->header('X-Telegram-Bot-Api-Secret-Token', ''))) {
            abort(403);
        }

        try {
            $this->dispatchUpdate($request->all());
        } catch (\Throwable $e) {
            // Always answer 200 so Telegram does not keep re-sending the same update.
            Log::warning('Telegram webhook error: '.$e->getMessage());
        }

        return response()->json(['ok' => true]);
    }

    protected function dispatchUpdate(array $update): void
    {
        // The user blocked or removed the bot: forget the chat.
        if (! empty($update['my_chat_member'])) {
            $member = $update['my_chat_member'];
            $status = $member['new_chat_member']['status'] ?? null;
            if (($member['chat']['type'] ?? null) === 'private' && in_array($status, ['kicked', 'left'], true)) {
                $this->linker->unlinkChat((string) $member['chat']['id']);
            }

            return;
        }

        $message = $update['message'] ?? null;
        if (! is_array($message) || ($message['chat']['type'] ?? null) !== 'private') {
            return;
        }

        $chat_id = (string) $message['chat']['id'];
        $text = trim((string) ($message['text'] ?? ''));

        if (! preg_match('/^\/([A-Za-z_]+)(?:@\w+)?(?:\s+(\S+))?/', $text, $m)) {
            $this->reply($chat_id, $this->helpText($chat_id));

            return;
        }

        $command = strtolower($m[1]);
        $argument = $m[2] ?? '';

        switch ($command) {
            case 'start':
                $this->handleStart($chat_id, $argument, $message['from']['username'] ?? null);
                break;
            case 'stop':
                $this->handleStop($chat_id);
                break;
            case 'status':
                $this->reply($chat_id, $this->statusText($chat_id));
                break;
            default:
                $this->reply($chat_id, $this->helpText($chat_id));
        }
    }

    protected function handleStart(string $chat_id, string $token, ?string $username): void
    {
        if ($token === '') {
            $this->reply($chat_id, $this->helpText($chat_id));

            return;
        }

        $link = $this->linker->consume($token, $chat_id, $username);

        if (empty($link)) {
            $this->reply($chat_id, "❌ Ce lien est invalide ou a expiré.\n\nDans Simplex Gestion, ouvrez <b>Paramètres de l'entreprise → Notifications Telegram</b> et cliquez sur « Connecter Telegram » pour obtenir un nouveau lien.");

            return;
        }

        $user = User::find($link->user_id);
        $business = Business::find($link->business_id);

        $this->reply($chat_id, "✅ <b>Telegram connecté</b>\n"
            .'Entreprise : '.e(optional($business)->name)."\n"
            .'Utilisateur : '.e(trim(optional($user)->first_name.' '.optional($user)->last_name))."\n\n"
            ."Vous recevrez les notifications choisies dans <b>Paramètres → Notifications Telegram</b>.\n"
            .'Envoyez /stop pour vous déconnecter.');
    }

    protected function handleStop(string $chat_id): void
    {
        $removed = $this->linker->unlinkChat($chat_id);

        $this->reply($chat_id, $removed > 0
            ? "🔕 Vous êtes déconnecté. Vous ne recevrez plus de notifications.\nPour vous reconnecter, générez un nouveau lien dans Simplex Gestion."
            : "Aucun compte Simplex Gestion n'est connecté à cette conversation.");
    }

    protected function statusText(string $chat_id): string
    {
        $link = TelegramLink::where('chat_id', $chat_id)->where('is_active', 1)->first();

        if (empty($link)) {
            return "🔕 Cette conversation n'est connectée à aucun compte.\n\n".$this->helpText($chat_id);
        }

        $business = Business::find($link->business_id);

        return '✅ Connecté à '.e(optional($business)->name).".\nEnvoyez /stop pour vous déconnecter.";
    }

    protected function helpText(string $chat_id): string
    {
        return "👋 <b>Simplex Gestion</b>\n\n"
            ."Pour recevoir vos notifications ici :\n"
            ."1. Connectez-vous à Simplex Gestion\n"
            ."2. Ouvrez <b>Paramètres de l'entreprise → Notifications Telegram</b>\n"
            ."3. Cliquez sur « Connecter Telegram » et appuyez sur Démarrer\n\n"
            ."Commandes : /status, /stop";
    }

    protected function reply(string $chat_id, string $text): void
    {
        $this->client->sendMessage($chat_id, $text);
    }
}
