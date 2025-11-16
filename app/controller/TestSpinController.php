<?php

namespace app\controller;

use support\Request;
use support\Response;

class TestSpinController
{
    public function handleSpin(Request $request)
    {
        // Get the game state from the request body
        $gameState = $request->post();

        // Simplified game logic
        $bet = $gameState['bet'] ?? 1;
        $lines = $gameState['lines'] ?? 20;
        $allbet = $bet * $lines;
        $balance = $gameState['balance'] ?? 1000;

        // Simulate a spin
        $reels = [
            'reel1' => [rand(1, 10), rand(1, 10), rand(1, 10)],
            'reel2' => [rand(1, 10), rand(1, 10), rand(1, 10)],
            'reel3' => [rand(1, 10), rand(1, 10), rand(1, 10)],
            'reel4' => [rand(1, 10), rand(1, 10), rand(1, 10)],
            'reel5' => [rand(1, 10), rand(1, 10), rand(1, 10)],
        ];

        // Simulate a win
        $win = 0;
        if (rand(1, 5) == 1) {
            $win = $allbet * rand(2, 10);
        }

        // Update balance
        $newBalance = $balance - $allbet + $win;

        // Prepare the response
        $response = [
            'responseEvent' => 'spin',
            'responseType' => 'bet',
            'serverResponse' => [
                'slotLines' => $lines,
                'slotBet' => $bet,
                'totalFreeGames' => 0,
                'currentFreeGames' => 0,
                'Balance' => $newBalance,
                'afterBalance' => $newBalance,
                'bonusWin' => 0,
                'totalWin' => $win,
                'winLines' => [],
                'reelsSymbols' => $reels,
            ],
        ];

        return new Response(200, ['Content-Type' => 'application/json'], json_encode($response));
    }
}
