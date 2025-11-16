<?php

namespace app\controller;

use support\Request;
use support\Response;

class GameController
{
    /**
     * Display a list of available games.
     *
     * @param Request $request
     * @return Response
     */
    public function index(Request $request): Response
    {
        $games_path = app_path('games');
        $game_folders = scandir($games_path);
        $games = [];
        foreach ($game_folders as $folder) {
            if ($folder[0] === '.' || !is_dir($games_path . '/' . $folder)) {
                continue;
            }
            $games[] = $folder;
        }

        $html = '<!DOCTYPE html><html><head><title>Game List</title>';
        $html .= '<style>body { font-family: sans-serif; background-color: #f0f0f0; padding: 20px; }';
        $html .= 'h1 { color: #333; }';
        $html .= 'ul { list-style-type: none; padding: 0; }';
        $html .= 'li { background-color: #fff; margin: 5px 0; padding: 10px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }';
        $html .= 'a { text-decoration: none; color: #007bff; }';
        $html .= 'a:hover { text-decoration: underline; }';
        $html .= '</style></head><body>';
        $html .= '<h1>Available Games</h1>';
        $html .= '<ul>';
        foreach ($games as $game) {
            $html .= '<li><a href="/games/' . htmlspecialchars($game) . '">' . htmlspecialchars($game) . '</a></li>';
        }
        $html .= '</ul></body></html>';

        return new Response(200, [], $html);
    }

    /**
     * Handle game logic by including the game's Server.php file.
     *
     * @param Request $request
     * @param string $gameName
     * @return Response
     */
    public function play(Request $request, $gameName): Response
    {
        $server_file = app_path("games/$gameName/Server.php");

        if (!file_exists($server_file)) {
            return new Response(404, [], 'Game not found.');
        }

        // The game server files echo output directly. We need to capture it.
        ob_start();

        // The included server files might use superglobals like $_REQUEST, $_GET, $_POST.
        // Webman populates these, so the legacy code should work.
        // They also might read the raw body, which is available.
        try {
            require $server_file;
        } catch (\Throwable $e) {
            ob_end_clean();
            // Log the error if possible
            return new Response(500, [], 'Error executing game logic: ' . $e->getMessage());
        }

        $output = ob_get_clean();

        // Most games seem to output their own headers, but we'll set a default.
        return new Response(200, ['Content-Type' => 'text/plain'], $output);
    }
}
