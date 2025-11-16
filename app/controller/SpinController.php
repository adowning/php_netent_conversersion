<?php

namespace app\controller;

use support\Log;
use support\Request;
use support\Response;

class SpinController
{
    /**
     * Handles the incoming spin/action request from the TypeScript server.
     *
     * @param Request $request The incoming request object.
     * @param string $gameName The name of the game, extracted from the URL.
     * @return Response The JSON response to be sent back.
     */
    public function handleSpin(Request $request, $gameName)
    {
        // 1. Construct the fully qualified class name for the game's Server logic.
        // Example: 'CreatureFromTheBlackLagoonNET' becomes '\app\games\CreatureFromTheBlackLagoonNET\Server'
        $serverClass = "\\app\\games\\" . $gameName . "\\Server";

        // 2. Verify that the game class exists to prevent fatal errors.
        if (!class_exists($serverClass)) {
            Log::error("Game server class not found: {$serverClass}");
            $errorResponse = json_encode(['error' => 'Game not found', 'game' => $gameName]);
            return new Response(404, ['Content-Type' => 'application/json'], $errorResponse);
        }

        // 3. The raw body is already decoded by the framework's middleware.
        // We retrieve it directly. The content is expected to be a JSON object.
        $postData = $request->post();

        // 4. Instantiate the specific game server and execute its main logic.
        try {
            $server = new $serverClass();

            // Use output buffering to capture any echo/print statements from the game logic.
            // This ensures we can control the final JSON output precisely.
            ob_start();

            // Extract variables from the request data
            $action = $postData['action'] ?? '';
            // $playerId = $postData['playerId'] ?? '';
            // $sid = $postData['sid'] ?? '';
            $user = $postData['user'] ?? null;
            $game = $postData['game'] ?? null;
            $shop = $postData['shop'] ?? null;
            $postDataArray = $postData['postData'] ?? [];
            $gameState = $postData['gameState'] ?? [];
            $game = $postData['game'] ?? null;
            $userId = $user ? ($user['id'] ?? '') : '';

            Log::info("action: {$action}");
            // Log::info("playerId: {$playerId}");
            Log::info("userId: {$userId}");
            // Log::info("sid: {$sid}");
            Log::info("gameState: " . json_encode($gameState));
            Log::info("user: " . ($user ? json_encode($user) : 'null'));
            Log::info("game: " . ($game ? json_encode($game) : 'null'));
            Log::info("shop: " . ($shop ? json_encode($shop) : 'null'));
            Log::info("postData: " . json_encode($postDataArray));


            $server->handle($action, $userId,  $user,$game, $shop, $postDataArray);
            $output = ob_get_clean();

            // 5. Return the captured output as the response.
            // The handle() method in Server.php is expected to echo a JSON string.
            return new Response(200, ['Content-Type' => 'application/json'], $output);

        } catch (\Exception $e) {
            Log::error("Error during game execution for {$gameName}: " . $e->getMessage());
            $errorResponse = json_encode(['error' => 'An internal server error occurred.']);
            return new Response(500, ['Content-Type' => 'application/json'], $errorResponse);
        }
    }
}
