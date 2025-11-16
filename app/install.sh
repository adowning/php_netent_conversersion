#!/bin/bash

# This script generates the TypeScript files needed for a PHP game module.

# Directory where the files will be created
DIR="modules/php-games"

# Create the directory if it doesn't exist
echo "Creating directory $DIR..."
mkdir -p "$DIR"

# --- File 1: php.types.ts ---
echo "Generating $DIR/php.types.ts..."
cat <<'EOF' > "$DIR/php.types.ts"
import { z } from 'zod';
import { users, games, jackpots } from '#/db/zod';

/**
 * Schema for the raw client-side request data.
 * This validates the payload coming directly from the user's browser.
 */
export const PostDataSchema = z.object({
  slotEvent: z.enum(['bet', 'freespin', 'respin', 'init', 'paytable', 'initfreespin']).optional(),
  'bet_betlevel': z.number().int().positive().optional(),
  'bet_denomination': z.number().positive().optional(),
  // Catches other potential client-side parameters
}).passthrough();

export type PostData = z.infer<typeof PostDataSchema>;

/**
 * Schema for the `user` object within the game state sent to PHP.
 * Based on `BaseSlotSettings.php`.
 */
export const PhpUserSchema = users.pick({
  id: true,
  phpId: true,
}).extend({
  shop_id: z.number().int().optional(),
  count_balance: z.number().optional(),
});

/**
 * Schema for the `game` object within the game state sent to PHP.
 * Reflects properties from `BaseSlotSettings` and game-specific settings.
 */
export const PhpGameSchema = games.pick({
  name: true,
  id: true,
}).extend({
  denominations_list: z.union([z.array(z.number()), z.string()]).optional(),
  denomination: z.number().optional(),
  lines_values: z.union([z.array(z.array(z.number().int())), z.string()]).optional(),
  bet_values: z.union([z.array(z.number()), z.string()]).optional(),
  rezerv: z.number().optional(), // Corresponds to 'WinGamble' in PHP
  // Allows passing through all other `goldsvetData` properties
}).passthrough();

/**
 * Schema for the `shop` object within the game state sent to PHP.
 */
export const PhpShopSchema = z.object({
    percent: z.number().optional(),
    max_win: z.number().optional(),
    currency: z.string().optional(),
});

/**
 * Schema for the main `gameState` object, which contains all the server-side
 * information the PHP engine needs to process a request.
 */
export const GameStateSchema = z.object({
  playerId: z.string().nullable(),
  balance: z.number(),
  bank: z.number(),
  gameData: z.record(z.any()), // The persistent session state for the game
  gameDataStatic: z.record(z.any()).optional(),
  user: PhpUserSchema.partial(),
  shop: PhpShopSchema.partial(),
  game: PhpGameSchema.partial(),
  jpgs: z.array(jackpots.partial()).optional(),
  currency: z.string().optional(),
  desiredWinType: z.enum(['win', 'bonus', 'none']),
});

export type GameState = z.infer<typeof GameStateSchema>;

/**
 * Schema for the top-level payload sent to the PHP server.
 * This structure is based on the newer `wings_server.php` handle method.
 */
export const TopLevelPayloadSchema = z.object({
  action: z.string(),
  postData: PostDataSchema,
  gameState: GameStateSchema,
});

export type TopLevelPayload = z.infer<typeof TopLevelPayloadSchema>;


/**
 * Schema for the JSON response from the PHP game engine.
 * Updated to match the detailed response from the new `Server.php` files.
 */
export const PhpApiResponseSchema = z.object({
    newBalance: z.number(),
    newBalanceCents: z.number().optional(),
    newBank: z.number().optional(),
    totalWin: z.number(),
    totalWinCents: z.number().optional(),
    reels: z.record(z.array(z.any())).optional(), // Reels can be complex
    newGameData: z.record(z.any()),
    winLines: z.array(z.any()),
    bonusWin: z.number().optional(),
    totalFreeGames: z.number().int().optional(),
    currentFreeGames: z.number().int().optional(),
    freeSpinState: z.object({
        totalFreeSpins: z.number().int().optional(),
        remainingFreeSpins: z.number().int().optional(),
        currentMultiplier: z.number().optional(),
        currentWinCoins: z.number().optional(),
        currentWinCents: z.number().optional(),
        monsterHealth: z.number().int().optional(),
        freeLevel: z.number().int().optional(),
    }).passthrough().nullable().optional(),
    isRespin: z.boolean().optional(),
    stringResponse: z.string().optional(), // For legacy or init responses
}).passthrough(); // Allow other fields from PHP

export type PhpApiResponse = z.infer<typeof PhpApiResponseSchema>;

/**
 * Schema for the final spin response sent back to the game client.
 */
export const SpinResponseSchema = z.object({
  success: z.boolean(),
  message: z.string(),
  data: z.object({
    winAmount: z.number(),
    balance: z.number(),
    reels: z.record(z.array(z.any())).optional(),
    winLines: z.array(z.any()),
    isBonus: z.boolean(),
    freeSpinState: z.any().optional(),
    isRespin: z.boolean().optional(),
  }),
});
EOF

# --- File 2: php.service.ts ---
echo "Generating $DIR/php.service.ts..."
cat <<'EOF' > "$DIR/php.service.ts"
import db from '#/db';
import { games, gameSessions, GameType, operators, transactions, wallets } from '#/db/schema';
import { eq, sql } from 'drizzle-orm';
import type { GameSession, OperatorWithRelations, UserWithRelations, WalletWithRelations } from '~/types';
import { TypeOfTransaction } from '../../../shared/zero';
import {
  PhpApiResponseSchema,
  GameState,
  GameStateSchema,
  PostDataSchema,
  SpinResponseSchema,
  PhpApiResponse,
  TopLevelPayload,
  TopLevelPayloadSchema,
} from './php.types';
import chalk from 'chalk';

/**
 * Determines the desired outcome of a spin based on RTP.
 */
function determineWinType(
  game: Pick<GameType, 'totalWagered' | 'totalWon' | 'goldsvetData'>,
  operator: Pick<OperatorWithRelations, 'balance'>,
): 'bonus' | 'win' | 'none' {
  const totalWagered = game.totalWagered ?? 0;
  const totalWon = game.totalWon ?? 0;
  const currentRTP = totalWagered > 0 ? (totalWon / totalWagered) * 100 : 100;

  const goldsvetData = typeof game.goldsvetData === 'object' && game.goldsvetData !== null ? game.goldsvetData : {};
  const targetRTP = goldsvetData.percent || 95;

  const randomValue = Math.random() * 100;

  if (operator.balance > 100000 && currentRTP < targetRTP && randomValue < 5) {
    return 'bonus';
  }

  const winChance = currentRTP < targetRTP ? 40 : 20;
  if (randomValue < winChance) {
    return 'win';
  }

  return 'none';
}

/**
 * Sends the game state to the PHP engine.
 */
export async function callPhpEngine(gameName: string, payload: TopLevelPayload): Promise<PhpApiResponse> {
  const phpEngineUrl = `${process.env.PHP_ENGINE_URL}/spin/games/${gameName}`;
  
  console.log(chalk.blue('Calling PHP Engine URL:'), phpEngineUrl);
  console.log(chalk.blue('Sending Payload:'), JSON.stringify(payload, null, 2));

  try {
    const response = await fetch(phpEngineUrl, {
      method: 'POST',
      body: JSON.stringify(payload),
      headers: { 'Content-Type': 'application/json' },
    });

    if (!response.ok) {
      const errorText = await response.text();
      console.error(chalk.red(`PHP engine error for ${gameName}: ${response.status}`), errorText);
      throw new Error(`Upstream PHP server responded with status: ${response.status}`);
    }

    const responseText = await response.text();
    
    try {
      const jsonResponse = JSON.parse(responseText);
      return PhpApiResponseSchema.parse(jsonResponse);
    } catch (e) {
        console.warn(chalk.yellow('PHP response was not valid JSON. Assuming legacy string response.'), e);
        return { stringResponse: responseText } as unknown as PhpApiResponse;
    }
  } catch (error) {
    console.error(chalk.red('Failed to communicate with PHP engine:'), error);
    throw new Error('Could not process game request due to an internal error.');
  }
}

/**
 * Main handler for processing a game action.
 */
export async function handlePhpCall(
  body: unknown,
  gameSession: GameSession,
  user: UserWithRelations,
  wallet: WalletWithRelations,
  game: GameType,
  operator: OperatorWithRelations,
) {
  const parsedBody = PostDataSchema.parse(body);
  const action = (body as any)?.action || 'spin';
  const gameName = game.name;

  if (!game || !operator || !wallet || !gameSession) {
    throw new Error('Required game, operator, wallet, or session data not found.');
  }

  const betLevel = parsedBody['bet_betlevel'] || 1;
  const lines = (game.goldsvetData as any)?.lines?.length || 20;
  const allBetInCoins = betLevel * lines;

  if (action === 'spin' && wallet.balance < allBetInCoins) {
    throw new Error('Insufficient funds.');
  }

  // 1. Construct the nested `gameState` object
  const gameState: GameState = {
    desiredWinType: action === 'spin' ? determineWinType(game, operator) : 'none',
    playerId: user.phpId?.toString() ?? user.id,
    balance: wallet.balance,
    bank: operator.balance,
    gameData: (gameSession.phpGameData as Record<string, any>) ?? {},
    user: { id: user.id, phpId: user.phpId, shop_id: (operator.goldsvetData as any)?.id },
    shop: { percent: (game.goldsvetData as any)?.percent, max_win: (operator.goldsvetData as any)?.max_win, currency: wallet.currency },
    game: {
      id: game.id,
      name: game.name,
      ...game.goldsvetData,
    },
    currency: wallet.currency,
  };

  // 2. Validate the gameState object
  const validatedGameState = GameStateSchema.parse(gameState);

  // 3. Construct the final top-level payload for PHP
  const topLevelPayload: TopLevelPayload = {
      action: action,
      postData: parsedBody,
      gameState: validatedGameState,
  };
  
  // 4. Validate the entire payload
  const validatedPayload = TopLevelPayloadSchema.parse(topLevelPayload);
  
  // 5. Call the PHP engine
  const phpResult = await callPhpEngine(gameName, validatedPayload);
  
  // 6. Process the result
  if (action === 'spin') {
    const result = await db.transaction(async (tx) => {
      await tx.insert(transactions).values({
        userId: user.id, type: TypeOfTransaction.BET_PLACE, amount: -allBetInCoins,
        walletId: wallet.id, relatedGameId: game.id, description: `Bet on ${game.title}`,
        balanceBefore: wallet.balance, balanceAfter: wallet.balance - allBetInCoins,
      });

      if (phpResult.totalWin > 0) {
        await tx.insert(transactions).values({
          userId: user.id, type: TypeOfTransaction.BET_WIN, amount: phpResult.totalWin,
          walletId: wallet.id, relatedGameId: game.id, description: `Win on ${game.title}`,
          balanceBefore: wallet.balance - allBetInCoins, balanceAfter: phpResult.newBalance,
        });
      }

      await Promise.all([
        tx.update(wallets).set({ balance: phpResult.newBalance }).where(eq(wallets.id, wallet.id)),
        tx.update(gameSessions).set({ phpGameData: phpResult.newGameData }).where(eq(gameSessions.id, gameSession.id)),
        tx.update(games).set({
            totalWagered: sql\`\${games.totalWagered} + \${allBetInCoins}\`,
            totalWon: sql\`\${games.totalWon} + \${phpResult.totalWin}\`,
        }).where(eq(games.id, game.id)),
        phpResult.newBank !== undefined ? tx.update(operators).set({ balance: phpResult.newBank }).where(eq(operators.id, operator.id)) : Promise.resolve(),
      ]);

      return { balance: phpResult.newBalance };
    });

    const finalResponse = {
        success: true, message: 'Spin processed successfully',
        data: {
            winAmount: phpResult.totalWin, balance: result.balance, reels: phpResult.reels,
            winLines: phpResult.winLines, isBonus: (phpResult.totalFreeGames ?? 0) > 0,
            freeSpinState: phpResult.freeSpinState, isRespin: phpResult.isRespin ?? false,
        },
    };
    
    return SpinResponseSchema.parse(finalResponse);
  }

  return phpResult.stringResponse ?? phpResult;
}
EOF

# --- File 3: php.controller.ts ---
echo "Generating $DIR/php.controller.ts..."
cat <<'EOF' > "$DIR/php.controller.ts"
import type { Operators, UserWithRelations } from '#/db/';
import db, { games } from '#/db/';
import { SessionManager } from '#/lib/session.manager';
import { eq } from 'drizzle-orm';
import type { Context } from 'hono';
import type { Wallet } from '~/types';
import { handlePhpCall } from './php.service';
import chalk from 'chalk';
import { z } from 'zod';

export const phpController = {
  /**
   * Handles all game actions by validating the request, setting up the session,
   * and delegating to the php.service.
   */
  action: async (c: Context) => {
    try {
      const gameName = c.req.param('gameName');
      const body = await c.req.json();

      console.log(chalk.yellow(`Incoming action for game:`), gameName);
      console.log(chalk.yellow(`Request body:`), body);

      const user = c.get('user') as UserWithRelations;
      const authSession = c.get('authSession');

      if (!authSession || !user) {
        return c.json({ success: false, error: { code: 'UNAUTHORIZED', message: 'User not authenticated' } }, 401);
      }

      if (!user.currentGameSessionDataId) {
        console.warn(chalk.yellow(`No current game session ID for user ${user.id}. Starting a new one.`));
      }

      let gameSession = user.currentGameSessionDataId 
        ? await SessionManager.getGameSession(user.currentGameSessionDataId)
        : null;

      if (!gameSession) {
        console.log(chalk.green(`No active game session found for user ${user.id} and game ${gameName}. Creating new session.`));
        gameSession = await SessionManager.startGameSession(c, gameName);
      }
      
      if (!gameSession) {
        return c.json({ success: false, error: { code: 'SESSION_ERROR', message: 'Could not find or create a game session' } }, 500);
      }

      c.set('gameSession', gameSession);
      const wallet = c.get('wallet') as Wallet;
      const operator = c.get('operator') as Operators;

      let game = gameSession.game;
      if (!game) {
        const [g] = await db.select().from(games).where(eq(games.name, gameName)).limit(1);
        game = g;
      }
      
      if (!game) {
        return c.json({ success: false, error: { code: 'NOT_FOUND', message: `Game '${gameName}' not found` } }, 404);
      }
      gameSession.game = game; // Ensure the game object is attached to the session

      const result = await handlePhpCall(body, gameSession, user, wallet, game, operator);

      // handlePhpCall returns a string for init/paytable, and an object for spins
      if (typeof result === 'string') {
        return c.text(result);
      }
      return c.json(result);

    } catch (error) {
      console.error(chalk.red('Error in phpController.action:'), error);
      
      if (error instanceof z.ZodError) {
        return c.json({ success: false, error: { code: 'VALIDATION_ERROR', message: 'Invalid request data', details: error.errors } }, 400);
      }
      
      const errorMessage = error instanceof Error ? error.message : 'An unexpected error occurred.';
      return c.json({ success: false, error: { code: 'INTERNAL_SERVER_ERROR', message: errorMessage } }, 500);
    }
  },
};
EOF

# --- File 4: php.router.ts ---
echo "Generating $DIR/php.router.ts..."
cat <<'EOF' > "$DIR/php.router.ts"
import { createRoute, z } from '@hono/zod-openapi';
import { createRouter } from '#/lib/create-app';
import { authMiddleware } from '#/middlewares/auth.middleware';
import { phpController } from './php.controller';
import { SpinResponseSchema } from './php.types';

const tags = ['PHP Games'];

const ErrorSchema = z.object({
  success: z.boolean().default(false),
  error: z.object({
    code: z.string(),
    message: z.string(),
    details: z.any().optional(),
  }),
});

/**
 * Defines the OpenAPI route for all game actions (init, spin, etc.).
 * It uses a dynamic request body schema to accommodate different actions
 * and specifies success and error responses.
 */
const gameActionRoute = createRoute({
  method: 'post',
  path: '/game/{gameName}/server',
  tags,
  middleware: [authMiddleware],
  summary: 'Handles game actions like init and spin via the PHP engine',
  description: 'This single endpoint manages all interactions with a game. The body of the request determines the action to be performed (e.g., init, spin, paytable).',
  request: {
    params: z.object({
      gameName: z.string().openapi({
        param: { name: 'gameName', in: 'path' },
        example: 'CreatureFromTheBlackLagoonNET',
      }),
    }),
    body: {
      content: {
        'application/json': {
          schema: z.object({
            action: z.string().optional().openapi({ example: 'spin' }),
          }).passthrough(),
        },
      },
    },
  },
  responses: {
    200: {
      description: 'Successful spin response or init/paytable string.',
      content: {
        'application/json': {
          schema: SpinResponseSchema,
        },
        'text/plain': {
            schema: z.string().openapi({
                description: 'A string response, typically for game initialization or paytable requests.',
                example: 'clientaction=init&balance=10000&...',
            }),
        },
      },
    },
    400: {
      description: 'Bad Request - Validation Error',
      content: { 'application/json': { schema: ErrorSchema } },
    },
    401: {
      description: 'Unauthorized',
      content: { 'application/json': { schema: ErrorSchema } },
    },
    404: {
        description: 'Game Not Found',
        content: { 'application/json': { schema: ErrorSchema } },
    },
    500: {
      description: 'Internal Server Error',
      content: { 'application/json': { schema: ErrorSchema } },
    },
  },
});

const router = createRouter();

// Register the OpenAPI route with the controller handler
router.openapi(gameActionRoute, phpController.action as any);

export default router;
EOF

echo "All files generated successfully in $DIR."
echo "You can now run this script using 'bash generate_ts_files.sh'"
