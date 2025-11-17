<?php

namespace app\controller;

use support\Request;
use app\games\CreatureFromTheBlackLagoonNET\Server as GameServer;

class GameApiController
{
    public function spin(Request $request)
    {

        $payload = $request->post();
        error_log("hai");
        $action = $payload['action'] ?? 'init';
        $user = $payload['user'] ?? null;
        $game = $payload['game'] ?? null;
        $shop = $payload['shop'] ?? null;
        $postData = $payload['postData'] ?? [];
        $gameStateData = $payload['gameStateData'] ?? [];

        if (!$user || !$game || !$shop) {
            return json_encode([
                'responseEvent' => 'error',
                'serverResponse' => 'Missing required user, game, or shop data from main API server'
            ]);
        }

        error_log("action: {$action}");
        // Log("playerId: {$playerId}");
        // Log("sid: {$sid}");
        // error_log("user: " . ($user ? json_encode($user) : 'null'));
        // error_log("game: " . ($game ? json_encode($game) : 'null'));
        // error_log("shop: " . ($shop ? json_encode($shop) : 'null'));

        // The original harness script set a global variable for the user ID.
        // We will replicate that behavior here to ensure compatibility.
        $GLOBALS['user_id'] = $user['id'];

        // Instantiate the namespaced Server class
        $gameServer = new GameServer();
        $response = $gameServer->handle($action, $user['id'], $user, $game, $shop, $postData, $gameStateData);

        return $response;
    }
}
