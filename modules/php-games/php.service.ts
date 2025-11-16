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
