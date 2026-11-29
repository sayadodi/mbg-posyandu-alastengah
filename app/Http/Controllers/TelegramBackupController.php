<?php

namespace App\Http\Controllers;

use App\Services\TelegramBackupBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelegramBackupController extends Controller
{
    public function webhook(Request $request, TelegramBackupBotService $bot): JsonResponse
    {
        $expectedSecret = (string) config('backup.telegram_webhook_secret', '');
        $providedSecret = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');

        if ($expectedSecret === '' || ! hash_equals($expectedSecret, $providedSecret)) {
            return response()->json(['ok' => false, 'message' => 'Forbidden'], 403);
        }

        $bot->handleUpdate($request->all());

        return response()->json(['ok' => true]);
    }
}
