<?php
/**
 * This file is part of webman.
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the MIT-LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @author    walkor<walkor@workerman.net>
 * @copyright walkor<walkor@workerman.net>
 * @link      http://www.workerman.net/
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 */

use Webman\Route;

Route::get('/games', [app\controller\GameController::class, 'index']);
Route::any('/games/{gameName}', [app\controller\GameController::class, 'play']);
Route::any('/spin/games/{gameName}', [app\controller\SpinController::class, 'handleSpin']);
Route::post('/test/spin', [app\controller\TestSpinController::class, 'handleSpin']);
Route::post('/spin', [app\controller\GameApiController::class, 'spin']);
