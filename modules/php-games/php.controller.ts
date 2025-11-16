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
