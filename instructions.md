# Step-by-Step Conversion Guide for app/unfinished/FlowersNET/Server.php

## Step 1: Namespace and Class Structure

### 1. Update the Namespace:
- **Change:** `namespace VanguardLTE\Games\FlowersNET`
- **To:** `namespace app\games\FlowersNET`

### 2. Restructure the Class and Method:
- The old file has a `get()` method wrapping a `get_()` method.
- Remove both the `get()` and `get_()` methods.
- Create a new public method `handle` with the following signature:
```php
public function handle($action, $userId, $user, $game, $shop, $postData, $gameStateData = [])
```

## Step 2: Remove Framework-Specific Code

### 1. Remove Database Transaction:
- Delete the `\DB::transaction(function() use ($request, $game) { ... });` wrapper. All the logic inside this closure will be moved into the new handle method.

### 2. Remove Authentication and Logging:
- Delete all lines that start with `\Auth::id()`. The user ID will now be passed in as the `$userId` argument.
- Delete all lines that start with `\Log::info`. Logging should be handled by the calling context.
- Delete all `exit($response);` calls. The method will now return a value.

## Step 3: Adapt the handle Method's Core Logic

### 1. Initial Setup:
- Inside the handle method, add a `try...catch` block to wrap all the logic.
- Add the following lines at the beginning of the try block to get the shop ID and player ID:
```php
$sid = $shop['id'];
$playerId = $userId;
```

### 2. Initial Validation:
- Add these checks at the beginning of the try block:
```php
if (!$user || !$game || !$shop) {
    $response = '{"responseEvent":"error","responseType":"","serverResponse":"Missing required user, game, or shop data"}';
    return $response;
}
if (empty($sid) || empty($playerId)) {
    $response = '{"responseEvent":"error","responseType":"","serverResponse":"Missing required sid or playerId"}';
    return $response;
}
```

### 3. Instantiate `SlotSettings`:
- The old SlotSettings constructor took `$game` and `$userId`. The new one requires more data.
- **Change:** `$slotSettings = new SlotSettings($game, $userId);`
- **To:** `$slotSettings = new SlotSettings($sid, $playerId, $user, $game, $shop, $gameStateData);`

### 4. Handle Input Data:
- The old code gets data from `$_GET`. The new code receives it as `$postData`.
- **Delete:** `$postData = $_GET;`
- The rest of the logic can continue to use the `$postData` variable.

## Step 4: Update Game Logic Calls

The core game logic inside the spin, init, etc. cases will remain largely the same, but how it interacts with the SlotSettings and the system will change.

### 1. Balance and Banking:
- The method for getting the balance is the same: `$slotSettings->GetBalance()`.
- The method for setting the bank has changed.
- **Change:** `$slotSettings->SetBank((isset($postData['slotEvent']) ? $postData['slotEvent'] : ''), $bankSum, $postData['slotEvent']);`
- **To:** `$slotSettings->SetBank($bankSum);`
- When a win occurs:
- **Change:** `$slotSettings->SetBank((isset($postData['slotEvent']) ? $postData['slotEvent'] : ''), -1 * $totalWin);`
- **To:** `$slotSettings->SetBank(-1 * $totalWin);`

### 2. History:
- The GetHistory() method in the new SlotSettings may behave differently. In the new CreatureFromTheBlackLagoonNET, it checks for `is_object($lastEvent)`. Ensure this check is present and correct.
- **Change:** `if( $lastEvent != 'NULL' )`
- **To:** `if ($lastEvent != 'NULL' && is_object($lastEvent) && isset($lastEvent->serverResponse))`

### 3. Spin Settings:
- The GetSpinSettings method signature has changed.
- **Change:** `$winTypeTmp = $slotSettings->GetSpinSettings($postData['slotEvent'], $allbet, $lines);`
- **To:** `$winTypeTmp = $slotSettings->GetSpinSettings($allbet, $lines, $postData['slotEvent']);` (The order of arguments is different).

## Step 5: Finalizing the Response

### 1. Saving Data:
- The old code calls `SaveGameData()` and `SaveGameDataStatic()`. This is now handled outside the class.
- **Delete:** `$slotSettings->SaveGameData();`
- **Delete:** `$slotSettings->SaveGameDataStatic();`

### 2. Returning the Payload:
- Instead of echoing the response, you need to return a JSON object containing both the response string and the game state.
- At the end of the try block, right before the catch, add:
```php
$finalPayload = [
    'response' => $response,
    'gameState' => $slotSettings->getGameState()
];
return json_encode($finalPayload);
```
- The `$response` variable should hold the long string response that was previously being echoed.

### 3. Updating the `catch` block:
- The catch block also needs to return a structured JSON response.
- Replace the entire old catch block with this:
```php
catch (\Exception $e) {
    $strLog = '{"responseEvent":"error","responseType":"' . $e->getMessage() . '","serverResponse":"InternalError","request":' . json_encode($gameStateData) . ',"requestRaw":' . file_get_contents('php://input') . '}';
    
    if (isset($slotSettings)) {
        // Optional: If you have a method to handle silent errors in the new SlotSettings
        // $slotSettings->InternalErrorSilent($e);
    }
    
    $finalPayload = [
        'response' => $strLog,
        'gameState' => $gameStateData
    ];
    return json_encode($finalPayload);
}
```

## Summary of Changes for FlowersNET/Server.php

This checklist summarizes the transformation:

- [ ] Change namespace to `app\games\FlowersNET`
- [ ] Replace `get()` and `get_()` with `public function handle(...)`
- [ ] Remove `\DB::transaction`
- [ ] Remove `\Auth::id()` and use `$userId`
- [ ] Remove all `\Log::info()` calls
- [ ] Remove all `exit()` calls
- [ ] Add `try...catch` block
- [ ] Add initial checks for `$user`, `$game`, `$shop`
- [ ] Update SlotSettings instantiation: `new SlotSettings($sid, $playerId, $user, $game, $shop, $gameStateData)`
- [ ] Remove `$postData = $_GET;`
- [ ] Change `SetBank` calls to use the single-argument version
- [ ] Update the `if( $lastEvent != 'NULL' )` check to be more robust
- [ ] Update the argument order for `GetSpinSettings`
- [ ] Remove `SaveGameData()` and `SaveGameDataStatic()` calls
- [ ] At the end of the try block, create and return `json_encode($finalPayload)`
- [ ] Replace the catch block with the new version that also returns a JSON payload