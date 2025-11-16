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
