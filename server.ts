import path from 'path';

// In-memory store for game state.
// In a real production server, this would be a Redis, Memcached, or database.
const gameStateStore = new Map<string, object>();

const clientDir = path.resolve(import.meta.dir, 'public/');

console.log(`Bun server running on http://localhost:3000`);
console.log(`Serving files from: ${clientDir}`);

Bun.serve({
  port: 3000,
  async fetch(req) {
    const url = new URL(req.url);
    let pathname = url.pathname;

    console.log(`${req.method} ${pathname}`);

    // API endpoint for the game server
    if (pathname.startsWith('/game/CreatureFromTheBlackLagoonNET/server')) {
      if (req.method !== 'POST') {
        return new Response('Method Not Allowed', { status: 405 });
      }

      // Extract query params from the request URL
      const queryParams = url.searchParams;
      const postData: { [key: string]: any } = {};
      for (const [key, value] of queryParams.entries()) {
        postData[key] = value;
      }
      
      // --- Game State Management ---
      const sessionId = queryParams.get('sessid') || queryParams.get('sessionId');
      if (!sessionId) {
        return new Response('sessionId is required', { status: 400 });
      }

      // If the action is 'init', it's the start of a new game, so clear any old state.
      if (postData.action === 'init') {
        gameStateStore.delete(sessionId);
        console.log(`[State] Cleared game state for session: ${sessionId}`);
      }

      // Retrieve the current state for this session, or start with an empty object.
      const currentState = gameStateStore.get(sessionId) || {};
      console.log(`[State] Retrieved state for session ${sessionId}:`, currentState);


      // --- Mock Data ---
      // This data would come from your actual database in a real application
      const mockUser = {
        id: 'player123',
        balance: 10000,
        email: 'test@example.com',
        count_balance: 1,
        is_blocked: false,
        status: 'ACTIVE',
        address: 0
      };

      const mockGame = {
        id: 'CreatureFromTheBlackLagoonNET',
        name: 'CreatureFromTheBlackLagoonNET',
        title: 'Creature From The Black Lagoon',
        denominations: [0.01, 0.02, 0.05, 0.10, 0.20, 0.50],
        bet: '1,2,3,4,5,6,7,8,9,10',
        view: true,
        slot_id: 'CreatureFromTheBlackLagoonNET',
        rezerv: 10,
        lines_percent_config_spin: JSON.stringify({ "line10": { "0_100": 15 } }),
        lines_percent_config_bonus: JSON.stringify({ "line10_bonus": { "0_100": 100 } }),
        stat_in: 0,
        stat_out: 0,
        bank: 1000,
        bonusBank: 500,
        slotBank: 1000,
        slotViewState: 'Normal',
      };

      const mockShop = {
        id: 'shop1',
        name: 'Test Shop',
        percent: 96,
        max_win: 50000,
        currency: 'USD',
        is_blocked: false,
        balance: 100000,
      };

      // --- Payload for PHP Server ---
      const requestPayload = {
        action: postData.action || 'init',
        userId: mockUser.id,
        user: mockUser,
        game: mockGame,
        shop: mockShop,
        postData: postData,
        gameStateData: currentState, // Pass the current state to PHP
      };

      try {
        // Call the PHP Webman server
        const webmanResponse = await fetch("http://localhost:8787/spin", {
          method: "POST",
          body: JSON.stringify(requestPayload),
          headers: { "Content-Type": "application/json" },
        });

        const responseBody = await webmanResponse.text();
        
        // The PHP server now returns a composite object
        const { response, gameState } = JSON.parse(responseBody);

        // Save the new state for the next request
        gameStateStore.set(sessionId, gameState);
        console.log(`[State] Saved new state for session ${sessionId}:`, gameState);

        // Return only the game's response string to the client
        return new Response(response, {
          headers: {
            "Content-Type": "application/json",
            "Access-Control-Allow-Origin": "*",
          },
        });

      } catch (e: any) {
        console.error('Error calling PHP server:', e);
        return new Response(e.message, { status: 500 });
      }
    }

    // --- Static File Server ---
    let requestPath = pathname;
    if (requestPath === '/') {
      requestPath = '/index.html';
    }
    const filePath = path.join(clientDir, requestPath);
    const file = Bun.file(filePath);
    if (await file.exists()) {
      return new Response(file);
    }

    console.log(`File not found: ${filePath}`);
    return new Response('Not Found', { status: 404 });
  },
  error() {
    return new Response(null, { status: 404 });
  },
});