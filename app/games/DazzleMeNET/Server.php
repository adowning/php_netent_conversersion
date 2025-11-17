<?php

namespace app\games\DazzleMeNET {
    set_time_limit(5);
    class Server
    {
        public function handle($request, $game, $userId, $user, $shop, $postData, $gameStateData)
        {
            try {
                $slotSettings = new SlotSettings($game['name'], $userId, $user, $game, $shop, $gameStateData);
                if (!$slotSettings->is_active()) {
                    $response = '{"responseEvent":"error","responseType":"","serverResponse":"Game is disabled"}';
                    exit($response);
                }
                $balanceInCents = round($slotSettings->GetBalance() * $slotSettings->CurrentDenom * 100);
                $result_tmp = [];
                $aid = '';
                $postData['slotEvent'] = 'bet';
                if ($postData['action'] == 'freespin') {
                    $postData['slotEvent'] = 'freespin';
                    $postData['action'] = 'spin';
                }
                if ($postData['action'] == 'init' || $postData['action'] == 'reloadbalance') {
                    $postData['action'] = 'init';
                    $postData['slotEvent'] = 'init';
                }
                if ($postData['action'] == 'paytable') {
                    $postData['slotEvent'] = 'paytable';
                }
                if ($postData['action'] == 'initfreespin') {
                    $postData['slotEvent'] = 'initfreespin';
                }
                if (isset($postData['bet_denomination']) && $postData['bet_denomination'] >= 1) {
                    $postData['bet_denomination'] = $postData['bet_denomination'] / 100;
                    $slotSettings->CurrentDenom = $postData['bet_denomination'];
                    $slotSettings->CurrentDenomination = $postData['bet_denomination'];
                    $slotSettings->SetGameData($slotSettings->slotId . 'GameDenom', $postData['bet_denomination']);
                } else if ($slotSettings->HasGameData($slotSettings->slotId . 'GameDenom')) {
                    $postData['bet_denomination'] = $slotSettings->GetGameData($slotSettings->slotId . 'GameDenom');
                    $slotSettings->CurrentDenom = $postData['bet_denomination'];
                    $slotSettings->CurrentDenomination = $postData['bet_denomination'];
                }
                if ($postData['slotEvent'] == 'bet' && !isset($postData['bet_betlevel'])) {
                    $response = '{"responseEvent":"error","responseType":"' . $postData['slotEvent'] . '","serverResponse":"invalid bet state"}';
                    exit($response);
                }
                if ($postData['slotEvent'] == 'bet') {
                    $lines = 20;
                    $betline = $postData['bet_betlevel'];
                    if ($lines <= 0 || $betline <= 0.0001) {
                        $response = '{"responseEvent":"error","responseType":"' . $postData['slotEvent'] . '","serverResponse":"invalid bet state"}';
                        exit($response);
                    }
                    if ($slotSettings->GetBalance() < ($lines * $betline)) {
                        $response = '{"responseEvent":"error","responseType":"' . $postData['slotEvent'] . '","serverResponse":"invalid balance"}';
                        exit($response);
                    }
                }
                if ($slotSettings->GetGameData($slotSettings->slotId . 'FreeGames') < $slotSettings->GetGameData($slotSettings->slotId . 'CurrentFreeGame') && $postData['slotEvent'] == 'freespin') {
                    $response = '{"responseEvent":"error","responseType":"' . $postData['slotEvent'] . '","serverResponse":"invalid bonus state"}';
                    exit($response);
                }
                $aid = (string)$postData['action'];
                switch ($aid) {
                    case 'init':
                        $gameBets = $slotSettings->Bet;
                        $lastEvent = $slotSettings->GetHistory();
                        $slotSettings->SetGameData('DazzleMeNETBonusWin', 0);
                        $slotSettings->SetGameData('DazzleMeNETFreeGames', 0);
                        $slotSettings->SetGameData('DazzleMeNETCurrentFreeGame', 0);
                        $slotSettings->SetGameData('DazzleMeNETTotalWin', 0);
                        $slotSettings->SetGameData('DazzleMeNETFreeBalance', 0);
                        $freeState = '';
                        if ($lastEvent != 'NULL') {
                            $slotSettings->SetGameData($slotSettings->slotId . 'BonusWin', $lastEvent->serverResponse->bonusWin);
                            $slotSettings->SetGameData($slotSettings->slotId . 'FreeGames', $lastEvent->serverResponse->totalFreeGames);
                            $slotSettings->SetGameData($slotSettings->slotId . 'CurrentFreeGame', $lastEvent->serverResponse->currentFreeGames);
                            $slotSettings->SetGameData($slotSettings->slotId . 'TotalWin', $lastEvent->serverResponse->bonusWin);
                            $slotSettings->SetGameData($slotSettings->slotId . 'FreeBalance', $lastEvent->serverResponse->Balance);
                            $freeState = $lastEvent->serverResponse->freeState;
                            $reels = $lastEvent->serverResponse->reelsSymbols;
                            $curReels = '&rs.i0.r.i0.syms=SYM' . $reels->reel1[0] . '%2CSYM' . $reels->reel1[1] . '%2CSYM' . $reels->reel1[2] . '';
                            $curReels .= ('&rs.i0.r.i1.syms=SYM' . $reels->reel2[0] . '%2CSYM' . $reels->reel2[1] . '%2CSYM' . $reels->reel2[2] . '');
                            $curReels .= ('&rs.i0.r.i2.syms=SYM' . $reels->reel3[0] . '%2CSYM' . $reels->reel3[1] . '%2CSYM' . $reels->reel3[2] . '%2CSYM' . $reels->reel3[3] . '');
                            $curReels .= ('&rs.i0.r.i3.syms=SYM' . $reels->reel4[0] . '%2CSYM' . $reels->reel4[1] . '%2CSYM' . $reels->reel4[2] . '%2CSYM' . $reels->reel4[3] . '');
                            $curReels .= ('&rs.i0.r.i4.syms=SYM' . $reels->reel5[0] . '%2CSYM' . $reels->reel5[1] . '%2CSYM' . $reels->reel5[2] . '%2CSYM' . $reels->reel5[3] . '%2CSYM' . $reels->reel5[4] . '');
                            $curReels .= ('&rs.i1.r.i0.syms=SYM' . $reels->reel1[0] . '%2CSYM' . $reels->reel1[1] . '%2CSYM' . $reels->reel1[2] . '');
                            $curReels .= ('&rs.i1.r.i1.syms=SYM' . $reels->reel2[0] . '%2CSYM' . $reels->reel2[1] . '%2CSYM' . $reels->reel2[2] . '');
                            $curReels .= ('&rs.i1.r.i2.syms=SYM' . $reels->reel3[0] . '%2CSYM' . $reels->reel3[1] . '%2CSYM' . $reels->reel3[2] . '%2CSYM' . $reels->reel3[3] . '');
                            $curReels .= ('&rs.i1.r.i3.syms=SYM' . $reels->reel4[0] . '%2CSYM' . $reels->reel4[1] . '%2CSYM' . $reels->reel4[2] . '%2CSYM' . $reels->reel4[3] . '');
                            $curReels .= ('&rs.i1.r.i4.syms=SYM' . $reels->reel5[0] . '%2CSYM' . $reels->reel5[1] . '%2CSYM' . $reels->reel5[2] . '%2CSYM' . $reels->reel5[3] . '%2CSYM' . $reels->reel5[4] . '');
                            $curReels .= ('&rs.i0.r.i0.pos=' . $reels->rp[0]);
                            $curReels .= ('&rs.i0.r.i1.pos=' . $reels->rp[0]);
                            $curReels .= ('&rs.i0.r.i2.pos=' . $reels->rp[0]);
                            $curReels .= ('&rs.i0.r.i3.pos=' . $reels->rp[0]);
                            $curReels .= ('&rs.i0.r.i4.pos=' . $reels->rp[0]);
                            $curReels .= ('&rs.i1.r.i0.pos=' . $reels->rp[0]);
                            $curReels .= ('&rs.i1.r.i1.pos=' . $reels->rp[0]);
                            $curReels .= ('&rs.i1.r.i2.pos=' . $reels->rp[0]);
                            $curReels .= ('&rs.i1.r.i3.pos=' . $reels->rp[0]);
                            $curReels .= ('&rs.i1.r.i4.pos=' . $reels->rp[0]);
                        } else {



                            $curReels = '&rs.i0.r.i0.syms=SYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '';
                            $curReels .= ('&rs.i0.r.i1.syms=SYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '');
                            $curReels .= ('&rs.i0.r.i2.syms=SYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '');
                            $curReels .= ('&rs.i0.r.i3.syms=SYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '');
                            $curReels .= ('&rs.i0.r.i4.syms=SYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '%2CSYM' . rand(1, 7) . '');
                            $curReels .= ('&rs.i0.r.i0.pos=' . rand(1, 10));
                            $curReels .= ('&rs.i0.r.i1.pos=' . rand(1, 10));
                            $curReels .= ('&rs.i0.r.i2.pos=' . rand(1, 10));
                            $curReels .= ('&rs.i0.r.i3.pos=' . rand(1, 10));
                            $curReels .= ('&rs.i0.r.i4.pos=' . rand(1, 10));
                            $curReels .= ('&rs.i1.r.i0.pos=' . rand(1, 10));
                            $curReels .= ('&rs.i1.r.i1.pos=' . rand(1, 10));
                            $curReels .= ('&rs.i1.r.i2.pos=' . rand(1, 10));
                            $curReels .= ('&rs.i1.r.i3.pos=' . rand(1, 10));
                            $curReels .= ('&rs.i1.r.i4.pos=' . rand(1, 10));
                        }
                        for ($d = 0; $d < count($slotSettings->Denominations); $d++) {
                            $slotSettings->Denominations[$d] = $slotSettings->Denominations[$d] * 100;
                        }
                        if ($slotSettings->GetGameData('DazzleMeNETCurrentFreeGame') < $slotSettings->GetGameData('DazzleMeNETFreeGames') && $slotSettings->GetGameData('DazzleMeNETFreeGames') > 0) {
                            $freeState = '';
                        }
                        $result_tmp[] = 'bl.i32.reelset=ALL&bl.i49.reelset=ALL&bl.i60.coins=0&rs.i1.r.i0.syms=SYM5%2CSYM5%2CSYM5&bl.i6.coins=0&bl.i17.reelset=ALL&bl.i15.id=15&rs.i0.r.i4.hold=false&bl.i67.id=67&rs.i1.r.i2.hold=false&bl.i73.coins=0&bl.i21.id=21&bl.i73.id=73&bl.i73.reelset=ALL&bl.i53.coins=0&game.win.cents=0&bl.i44.id=44&bl.i50.id=50&bl.i55.line=2%2C1%2C1%2C0%2C1&staticsharedurl=https%3A%2F%2Fstatic-shared.casinomodule.com%2Fgameclient_html%2Fdevicedetection%2Fcurrent&bl.i23.reelset=ALL&bl.i33.coins=0&bl.i10.line=0%2C1%2C1%2C0%2C0&bl.i0.reelset=ALL&bl.i20.coins=0&bl.i40.coins=0&bl.i18.coins=0&bl.i74.line=2%2C2%2C3%2C3%2C3&bl.i41.reelset=ALL&bl.i10.id=10&bl.i60.line=2%2C1%2C2%2C1%2C1&bl.i56.id=56&bl.i3.reelset=ALL&bl.i4.line=0%2C0%2C1%2C0%2C0&bl.i13.coins=0&bl.i26.reelset=ALL&bl.i62.id=62&bl.i24.line=1%2C0%2C0%2C1%2C1&bl.i27.id=27&rs.i0.r.i0.syms=SYM5%2CSYM5%2CSYM3&bl.i41.line=1%2C1%2C2%2C2%2C3&bl.i43.line=1%2C1%2C2%2C3%2C4&bl.i2.id=2&rs.i1.r.i1.pos=0&bl.i38.line=1%2C1%2C2%2C1%2C1&bl.i50.reelset=ALL&bl.i57.line=2%2C1%2C1%2C1%2C2&bl.i59.coins=0&rs.i0.r.i0.pos=0&bl.i14.reelset=ALL&bl.i38.id=38&bl.i39.coins=0&bl.i64.reelset=ALL&bl.i59.line=2%2C1%2C1%2C2%2C3&game.win.coins=0&bl.i53.line=1%2C2%2C3%2C3%2C4&bl.i55.id=55&bl.i61.id=61&bl.i28.line=1%2C0%2C1%2C1%2C1&rs.i1.r.i0.hold=false&bl.i3.id=3&bl.i22.line=1%2C0%2C0%2C0%2C0&bl.i52.coins=0&bl.i62.line=2%2C1%2C2%2C2%2C2&bl.i12.coins=0&bl.i8.reelset=ALL&clientaction=init&bl.i67.reelset=ALL&rs.i0.r.i2.hold=false&bl.i45.coins=0&bl.i16.id=16&bl.i37.reelset=ALL&bl.i39.id=39&casinoID=netent&bl.i5.coins=0&bl.i58.coins=0&bl.i55.reelset=ALL&bl.i8.id=8&bl.i69.line=2%2C2%2C2%2C2%2C3&rs.i0.r.i3.pos=0&bl.i33.id=33&bl.i58.reelset=ALL&bl.i46.coins=0&bl.i6.line=0%2C0%2C1%2C1%2C1&bl.i22.id=22&bl.i72.line=2%2C2%2C3%2C2%2C2&bl.i12.line=0%2C1%2C1%2C1%2C1&bl.i0.line=0%2C0%2C0%2C0%2C0&bl.i29.reelset=ALL&bl.i34.line=1%2C1%2C1%2C1%2C1&bl.i46.reelset=ALL&bl.i31.line=1%2C0%2C1%2C2%2C3&rs.i0.r.i2.syms=SYM4%2CSYM4%2CSYM4%2CSYM7&bl.i34.coins=0&bl.i74.coins=0&game.win.amount=0&betlevel.all=1%2C2%2C3%2C4%2C5%2C6%2C7%2C8%2C9%2C10&bl.i50.line=1%2C2%2C3%2C2%2C2&bl.i57.coins=0&denomination.all=' . implode('%2C', $slotSettings->Denominations) . '&bl.i48.line=1%2C2%2C2%2C3%2C3&bl.i27.coins=0&bl.i47.coins=0&bl.i34.reelset=ALL&bl.i30.reelset=ALL&bl.i1.id=1&bl.i75.reelset=ALL&bl.i33.line=1%2C1%2C1%2C0%2C1&bl.i43.reelset=ALL&bl.i47.line=1%2C2%2C2%2C2%2C3&bl.i48.id=48&bl.i51.line=1%2C2%2C3%2C2%2C3&bl.i25.id=25&rs.i1.r.i4.pos=0&denomination.standard=' . ($slotSettings->CurrentDenomination * 100) . '&bl.i61.coins=0&bl.i31.id=31&bl.i32.line=1%2C1%2C1%2C0%2C0&bl.i40.reelset=ALL&multiplier=1&bl.i14.id=14&bl.i52.line=1%2C2%2C3%2C3%2C3&bl.i57.reelset=ALL&bl.i19.line=0%2C1%2C2%2C2%2C3&bl.i49.line=1%2C2%2C2%2C3%2C4&bl.i12.reelset=ALL&bl.i66.id=66&bl.i2.coins=0&bl.i6.id=6&bl.i52.reelset=ALL&bl.i21.reelset=ALL&autoplay=10%2C25%2C50%2C75%2C100%2C250%2C500%2C750%2C1000&bl.i20.id=20&bl.i72.id=72&bl.i66.reelset=ALL&rs.i1.r.i4.syms=SYM6%2CSYM6%2CSYM6%2CSYM6%2CSYM6&gamesoundurl=&bl.i33.reelset=ALL&bl.i5.reelset=ALL&bl.i24.coins=0&bl.i48.reelset=ALL&bl.i19.coins=0&bl.i32.coins=0&bl.i59.id=59&bl.i7.id=7&bl.i18.reelset=ALL&playercurrencyiso=' . $slotSettings->slotCurrency . '&bl.i1.coins=0&bl.i32.id=32&bl.i67.line=2%2C2%2C2%2C1%2C2&bl.i49.id=49&bl.i65.id=65&bl.i61.reelset=ALL&bl.i14.line=0%2C1%2C1%2C2%2C2&bl.i70.line=2%2C2%2C2%2C3%2C3&playforfun=false&jackpotcurrencyiso=' . $slotSettings->slotCurrency . '&bl.i71.id=71&rs.i0.r.i4.syms=SYM6%2CSYM6%2CSYM6%2CSYM6%2CSYM6&bl.i55.coins=0&bl.i25.coins=0&rs.i0.r.i2.pos=0&bl.i39.reelset=ALL&bl.i13.line=0%2C1%2C1%2C1%2C2&bl.i69.reelset=ALL&bl.i24.reelset=ALL&bl.i48.coins=0&bl.i71.line=2%2C2%2C2%2C3%2C4&rs.i1.r.i0.pos=0&bl.i58.line=2%2C1%2C1%2C2%2C2&bl.i0.coins=20&bl.i2.reelset=ALL&bl.i70.reelset=ALL&bl.i31.coins=0&bl.i37.id=37&bl.i54.id=54&bl.i60.id=60&rs.i1.r.i4.hold=false&bl.i26.coins=0&bl.i27.reelset=ALL&bl.standard=0%2C1%2C2%2C3%2C4%2C5%2C6%2C7%2C8%2C9%2C10%2C11%2C12%2C13%2C14%2C15%2C16%2C17%2C18%2C19%2C20%2C21%2C22%2C23%2C24%2C25%2C26%2C27%2C28%2C29%2C30%2C31%2C32%2C33%2C34%2C35%2C36%2C37%2C38%2C39%2C40%2C41%2C42%2C43%2C44%2C45%2C46%2C47%2C48%2C49%2C50%2C51%2C52%2C53%2C54%2C55%2C56%2C57%2C58%2C59%2C60%2C61%2C62%2C63%2C64%2C65%2C66%2C67%2C68%2C69%2C70%2C71%2C72%2C73%2C74%2C75&bl.i29.line=1%2C0%2C1%2C1%2C2&bl.i54.coins=0&bl.i43.id=43&bl.i23.line=1%2C0%2C0%2C0%2C1&bl.i26.id=26&bl.i49.coins=0&bl.i61.line=2%2C1%2C2%2C1%2C2&bl.i15.reelset=ALL&rs.i0.r.i3.hold=false&bl.i42.line=1%2C1%2C2%2C3%2C3&bl.i70.coins=0&g4mode=false&bl.i11.line=0%2C1%2C1%2C0%2C1&bl.i50.coins=0&bl.i30.id=30&bl.i56.line=2%2C1%2C1%2C1%2C1&historybutton=false&bl.i25.line=1%2C0%2C0%2C1%2C2&bl.i60.reelset=ALL&bl.i73.line=2%2C2%2C3%2C2%2C3&bl.i5.id=5&gameEventSetters.enabled=false&bl.i36.reelset=ALL&rs.i1.r.i3.pos=0&rs.i0.r.i1.syms=SYM8%2CSYM8%2CSYM5&bl.i3.coins=0&bl.i10.coins=0&bl.i18.id=18&bl.i68.reelset=ALL&bl.i63.coins=0&bl.i43.coins=0&bl.i30.coins=0&bl.i39.line=1%2C1%2C2%2C1%2C2&rs.i1.r.i3.hold=false&totalwin.coins=0&bl.i5.line=0%2C0%2C1%2C0%2C1&gamestate.current=basic&bl.i28.coins=0&bl.i27.line=1%2C0%2C1%2C0%2C1&jackpotcurrency=%26%23x20AC%3B&bl.i7.line=0%2C0%2C1%2C1%2C2&bl.i35.id=35&bl.i54.reelset=ALL&rs.i0.r.i3.syms=SYM4%2CSYM4%2CSYM4%2CSYM4&rs.i1.r.i1.syms=SYM7%2CSYM7%2CSYM7&bl.i16.coins=0&bl.i54.line=2%2C1%2C1%2C0%2C0&bl.i36.coins=0&bl.i56.coins=0&bl.i9.coins=0&bl.i30.line=1%2C0%2C1%2C2%2C2&bl.i7.reelset=ALL&bl.i68.line=2%2C2%2C2%2C2%2C2&isJackpotWin=false&bl.i59.reelset=ALL&bl.i45.reelset=ALL&bl.i24.id=24&bl.i41.id=41&rs.i0.r.i1.pos=0&bl.i22.coins=0&rs.i1.r.i3.syms=SYM8%2CSYM8%2CSYM8%2CSYM8&bl.i63.reelset=ALL&bl.i29.coins=0&bl.i31.reelset=ALL&bl.i13.id=13&bl.i36.id=36&bl.i75.coins=0&bl.i62.coins=0&rs.i0.r.i1.hold=false&bl.i75.line=2%2C2%2C3%2C3%2C4&bl.i9.line=0%2C0%2C1%2C2%2C3&bl.i69.id=69&bl.i40.line=1%2C1%2C2%2C2%2C2&bl.i35.coins=0&bl.i42.id=42&bl.i44.line=1%2C2%2C2%2C1%2C1&bl.i68.coins=0&bl.i72.reelset=ALL&bl.i42.reelset=ALL&bl.i75.id=75&betlevel.standard=1&bl.i10.reelset=ALL&bl.i66.line=2%2C2%2C2%2C1%2C1&gameover=true&bl.i25.reelset=ALL&bl.i58.id=58&bl.i51.coins=0&bl.i23.coins=0&bl.i11.coins=0&bl.i64.id=64&bl.i22.reelset=ALL&bl.i13.reelset=ALL&bl.i0.id=0&bl.i70.id=70&bl.i47.id=47&nextaction=spin&bl.i15.line=0%2C1%2C1%2C2%2C3&bl.i69.coins=0&bl.i3.line=0%2C0%2C0%2C1%2C2&bl.i19.id=19&bl.i51.reelset=ALL&bl.i4.reelset=ALL&bl.i53.id=53&bl.i4.coins=0&bl.i37.line=1%2C1%2C1%2C2%2C3&bl.i18.line=0%2C1%2C2%2C2%2C2&bl.i9.id=9&bl.i34.id=34&bl.i17.line=0%2C1%2C2%2C1%2C2&bl.i62.reelset=ALL&bl.i11.id=11&bl.i57.id=57&bl.i37.coins=0&playercurrency=%26%23x20AC%3B&bl.i67.coins=0&bl.i9.reelset=ALL&bl.i17.coins=0&bl.i28.id=28&bl.i64.line=2%2C1%2C2%2C3%2C3&bl.i63.id=63&bl.i19.reelset=ALL&bl.i40.id=40&bl.i11.reelset=ALL&bl.i16.line=0%2C1%2C2%2C1%2C1&rs.i0.id=freespin&bl.i38.reelset=ALL&credit=' . $balanceInCents . '&bl.i21.line=0%2C1%2C2%2C3%2C4&bl.i35.line=1%2C1%2C1%2C1%2C2&bl.i63.line=2%2C1%2C2%2C2%2C3&bl.i41.coins=0&bl.i1.reelset=ALL&bl.i71.reelset=ALL&bl.i21.coins=0&bl.i28.reelset=ALL&bl.i1.line=0%2C0%2C0%2C0%2C1&bl.i46.line=1%2C2%2C2%2C2%2C2&bl.i45.id=45&bl.i65.line=2%2C1%2C2%2C3%2C4&bl.i51.id=51&bl.i17.id=17&rs.i1.r.i2.pos=0&bl.i16.reelset=ALL&bl.i64.coins=0&nearwinallowed=true&bl.i44.coins=0&bl.i47.reelset=ALL&bl.i45.line=1%2C2%2C2%2C1%2C2&bl.i8.line=0%2C0%2C1%2C2%2C2&bl.i65.coins=0&bl.i35.reelset=ALL&bl.i72.coins=0&bl.i42.coins=0&bl.i44.reelset=ALL&bl.i46.id=46&bl.i74.reelset=ALL&bl.i8.coins=0&bl.i23.id=23&bl.i15.coins=0&bl.i36.line=1%2C1%2C1%2C2%2C2&bl.i2.line=0%2C0%2C0%2C1%2C1&bl.i52.id=52&rs.i1.r.i2.syms=SYM0%2CSYM7%2CSYM7%2CSYM7&totalwin.cents=0&bl.i38.coins=0&bl.i56.reelset=ALL&rs.i0.r.i0.hold=false&restore=false&rs.i1.id=basic&bl.i12.id=12&bl.i29.id=29&bl.i53.reelset=ALL&bl.i4.id=4&rs.i0.r.i4.pos=0&bl.i7.coins=0&bl.i71.coins=0&bl.i66.coins=0&bl.i6.reelset=ALL&bl.i68.id=68&bl.i20.line=0%2C1%2C2%2C3%2C3&bl.i20.reelset=ALL&wavecount=1&bl.i14.coins=0&bl.i65.reelset=ALL&bl.i74.id=74&rs.i1.r.i1.hold=false&bl.i26.line=1%2C0%2C1%2C0%2C0' . $curReels;
                        break;
                    case 'spin':
                        $linesId = [];
                        $linesId[0] = [
                            1,
                            1,
                            1,
                            1,
                            1
                        ];
                        $linesId[1] = [
                            1,
                            1,
                            1,
                            1,
                            2
                        ];
                        $linesId[2] = [
                            1,
                            1,
                            1,
                            2,
                            2
                        ];
                        $linesId[3] = [
                            1,
                            1,
                            1,
                            2,
                            3
                        ];
                        $linesId[4] = [
                            1,
                            1,
                            2,
                            1,
                            1
                        ];
                        $linesId[5] = [
                            1,
                            1,
                            2,
                            1,
                            2
                        ];
                        $linesId[6] = [
                            1,
                            1,
                            2,
                            2,
                            2
                        ];
                        $linesId[7] = [
                            1,
                            1,
                            2,
                            2,
                            3
                        ];
                        $linesId[8] = [
                            1,
                            1,
                            2,
                            3,
                            3
                        ];
                        $linesId[9] = [
                            1,
                            1,
                            2,
                            3,
                            4
                        ];
                        $linesId[10] = [
                            1,
                            2,
                            2,
                            1,
                            1
                        ];
                        $linesId[11] = [
                            1,
                            2,
                            2,
                            1,
                            2
                        ];
                        $linesId[12] = [
                            1,
                            2,
                            2,
                            2,
                            2
                        ];
                        $linesId[13] = [
                            1,
                            2,
                            2,
                            2,
                            3
                        ];
                        $linesId[14] = [
                            1,
                            2,
                            2,
                            3,
                            3
                        ];
                        $linesId[15] = [
                            1,
                            2,
                            2,
                            3,
                            4
                        ];
                        $linesId[16] = [
                            1,
                            2,
                            3,
                            2,
                            2
                        ];
                        $linesId[17] = [
                            1,
                            2,
                            3,
                            2,
                            3
                        ];
                        $linesId[18] = [
                            1,
                            2,
                            3,
                            3,
                            3
                        ];
                        $linesId[19] = [
                            1,
                            2,
                            3,
                            3,
                            4
                        ];
                        $linesId[20] = [
                            1,
                            2,
                            3,
                            4,
                            4
                        ];
                        $linesId[21] = [
                            1,
                            2,
                            3,
                            4,
                            5
                        ];
                        $linesId[22] = [
                            2,
                            1,
                            1,
                            1,
                            1
                        ];
                        $linesId[23] = [
                            2,
                            1,
                            1,
                            1,
                            2
                        ];
                        $linesId[24] = [
                            2,
                            1,
                            1,
                            2,
                            2
                        ];
                        $linesId[25] = [
                            2,
                            1,
                            1,
                            2,
                            3
                        ];
                        $linesId[26] = [
                            2,
                            1,
                            2,
                            1,
                            1
                        ];
                        $linesId[27] = [
                            2,
                            1,
                            2,
                            1,
                            2
                        ];
                        $linesId[28] = [
                            2,
                            1,
                            2,
                            2,
                            2
                        ];
                        $linesId[29] = [
                            2,
                            1,
                            2,
                            2,
                            3
                        ];
                        $linesId[30] = [
                            2,
                            1,
                            2,
                            3,
                            3
                        ];
                        $linesId[31] = [
                            2,
                            1,
                            2,
                            3,
                            4
                        ];
                        $linesId[32] = [
                            2,
                            2,
                            2,
                            1,
                            1
                        ];
                        $linesId[33] = [
                            2,
                            2,
                            2,
                            1,
                            2
                        ];
                        $linesId[34] = [
                            2,
                            2,
                            2,
                            2,
                            2
                        ];
                        $linesId[35] = [
                            2,
                            2,
                            2,
                            2,
                            3
                        ];
                        $linesId[36] = [
                            2,
                            2,
                            2,
                            3,
                            3
                        ];
                        $linesId[37] = [
                            2,
                            2,
                            2,
                            3,
                            4
                        ];
                        $linesId[38] = [
                            2,
                            2,
                            3,
                            2,
                            2
                        ];
                        $linesId[39] = [
                            2,
                            2,
                            3,
                            2,
                            3
                        ];
                        $linesId[40] = [
                            2,
                            2,
                            3,
                            3,
                            3
                        ];
                        $linesId[41] = [
                            2,
                            2,
                            3,
                            3,
                            4
                        ];
                        $linesId[42] = [
                            2,
                            2,
                            3,
                            4,
                            4
                        ];
                        $linesId[43] = [
                            2,
                            2,
                            3,
                            4,
                            5
                        ];
                        $linesId[44] = [
                            2,
                            3,
                            3,
                            2,
                            2
                        ];
                        $linesId[45] = [
                            2,
                            3,
                            3,
                            2,
                            3
                        ];
                        $linesId[46] = [
                            2,
                            3,
                            3,
                            3,
                            3
                        ];
                        $linesId[47] = [
                            2,
                            3,
                            3,
                            3,
                            4
                        ];
                        $linesId[48] = [
                            2,
                            3,
                            3,
                            4,
                            4
                        ];
                        $linesId[49] = [
                            2,
                            3,
                            3,
                            4,
                            5
                        ];
                        $linesId[50] = [
                            2,
                            3,
                            4,
                            3,
                            3
                        ];
                        $linesId[51] = [
                            2,
                            3,
                            4,
                            3,
                            4
                        ];
                        $linesId[52] = [
                            2,
                            3,
                            4,
                            4,
                            4
                        ];
                        $linesId[53] = [
                            2,
                            3,
                            4,
                            4,
                            5
                        ];
                        $linesId[54] = [
                            3,
                            2,
                            2,
                            1,
                            1
                        ];
                        $linesId[55] = [
                            3,
                            2,
                            2,
                            1,
                            2
                        ];
                        $linesId[56] = [
                            3,
                            2,
                            2,
                            2,
                            2
                        ];
                        $linesId[57] = [
                            3,
                            2,
                            2,
                            2,
                            3
                        ];
                        $linesId[58] = [
                            3,
                            2,
                            2,
                            3,
                            3
                        ];
                        $linesId[59] = [
                            3,
                            2,
                            2,
                            3,
                            4
                        ];
                        $linesId[60] = [
                            3,
                            2,
                            3,
                            2,
                            2
                        ];
                        $linesId[61] = [
                            3,
                            2,
                            3,
                            2,
                            3
                        ];
                        $linesId[62] = [
                            3,
                            2,
                            3,
                            3,
                            3
                        ];
                        $linesId[63] = [
                            3,
                            2,
                            3,
                            3,
                            4
                        ];
                        $linesId[64] = [
                            3,
                            2,
                            3,
                            4,
                            4
                        ];
                        $linesId[65] = [
                            3,
                            2,
                            3,
                            4,
                            5
                        ];
                        $linesId[66] = [
                            3,
                            3,
                            3,
                            2,
                            2
                        ];
                        $linesId[67] = [
                            3,
                            3,
                            3,
                            2,
                            3
                        ];
                        $linesId[68] = [
                            3,
                            3,
                            3,
                            3,
                            3
                        ];
                        $linesId[69] = [
                            3,
                            3,
                            3,
                            3,
                            4
                        ];
                        $linesId[70] = [
                            3,
                            3,
                            3,
                            4,
                            4
                        ];
                        $linesId[71] = [
                            3,
                            3,
                            3,
                            4,
                            5
                        ];
                        $linesId[72] = [
                            3,
                            3,
                            4,
                            3,
                            3
                        ];
                        $linesId[73] = [
                            3,
                            3,
                            4,
                            3,
                            4
                        ];
                        $linesId[74] = [
                            3,
                            3,
                            4,
                            4,
                            4
                        ];
                        $linesId[75] = [
                            3,
                            3,
                            4,
                            4,
                            5
                        ];
                        $lines = 20;
                        $slotSettings->CurrentDenom = $postData['bet_denomination'];
                        $slotSettings->CurrentDenomination = $postData['bet_denomination'];
                        if ($postData['slotEvent'] != 'freespin') {
                            $betline = $postData['bet_betlevel'];
                            $allbet = $betline * $lines;
                            $slotSettings->UpdateJackpots($allbet);
                            if (!isset($postData['slotEvent'])) {
                                $postData['slotEvent'] = 'bet';
                            }
                            $slotSettings->SetBalance(-1 * $allbet, $postData['slotEvent']);
                            $bankSum = $allbet / 100 * $slotSettings->GetPercent();
                            $slotSettings->SetBank((isset($postData['slotEvent']) ? $postData['slotEvent'] : ''), $bankSum, $postData['slotEvent']);
                            $slotSettings->UpdateJackpots($allbet);
                            $slotSettings->SetGameData('DazzleMeNETBonusWin', 0);
                            $slotSettings->SetGameData('DazzleMeNETFreeGames', 0);
                            $slotSettings->SetGameData('DazzleMeNETCurrentFreeGame', 0);
                            $slotSettings->SetGameData('DazzleMeNETTotalWin', 0);
                            $slotSettings->SetGameData('DazzleMeNETBet', $betline);
                            $slotSettings->SetGameData('DazzleMeNETDenom', $postData['bet_denomination']);
                            $slotSettings->SetGameData('DazzleMeNETFreeBalance', sprintf('%01.2f', $slotSettings->GetBalance()) * 100);
                            $bonusMpl = 1;
                        } else {
                            $postData['bet_denomination'] = $slotSettings->GetGameData('DazzleMeNETDenom');
                            $slotSettings->CurrentDenom = $postData['bet_denomination'];
                            $slotSettings->CurrentDenomination = $postData['bet_denomination'];
                            $betline = $slotSettings->GetGameData('DazzleMeNETBet');
                            $allbet = $betline * $lines;
                            $slotSettings->SetGameData('DazzleMeNETCurrentFreeGame', $slotSettings->GetGameData('DazzleMeNETCurrentFreeGame') + 1);
                            $bonusMpl = $slotSettings->slotFreeMpl;
                        }
                        $winTypeTmp = $slotSettings->GetSpinSettings($postData['slotEvent'], $allbet, $lines);
                        $winType = $winTypeTmp[0];
                        $spinWinLimit = $winTypeTmp[1];
                        $balanceInCents = round($slotSettings->GetBalance() * $slotSettings->CurrentDenom * 100);
                        if ($winType == 'bonus' && $postData['slotEvent'] == 'freespin') {
                            $winType = 'win';
                        }
                        $mainSymAnim = '';
                        for ($i = 0; $i <= 2000; $i++) {
                            $totalWin = 0;
                            $lineWins = [];
                            $cWins = array_fill(0, 76, 0);
                            $wild = ['1'];
                            $scatter = '0';
                            $reels = $slotSettings->GetReelStrips($winType, $postData['slotEvent']);
                            $tmpReels = $reels;
                            $randWild = rand(1, 50);
                            $isWild = false;
                            if ($randWild == 1) {
                                $rr = rand(1, 2);
                                if ($rr == 1) {
                                    $reels['reel3'] = array_fill(0, 4, '1');
                                }
                                if ($rr == 2) {
                                    $reels['reel4'] = array_fill(0, 4, '1');
                                }
                                $isWild = true;
                            }
                            $winLineCount = 0;
                            for ($k = 0; $k < 76; $k++) {
                                $tmpStringWin = '';
                                for ($j = 0; $j < count($slotSettings->SymbolGame); $j++) {
                                    $csym = (string)$slotSettings->SymbolGame[$j];
                                    if ($csym == $scatter || !isset($slotSettings->Paytable['SYM_' . $csym])) {
                                        continue;
                                    }
                                    $s = [];
                                    $s[0] = $reels['reel1'][$linesId[$k][0] - 1];
                                    $s[1] = $reels['reel2'][$linesId[$k][1] - 1];
                                    $s[2] = $reels['reel3'][$linesId[$k][2] - 1];
                                    $s[3] = $reels['reel4'][$linesId[$k][3] - 1];
                                    $s[4] = $reels['reel5'][$linesId[$k][4] - 1];
                                    if (($s[0] == $csym || in_array($s[0], $wild)) && ($s[1] == $csym || in_array($s[1], $wild)) && ($s[2] == $csym || in_array($s[2], $wild))) {
                                        $mpl = 1;
                                        if (in_array($s[0], $wild) && in_array($s[1], $wild) && in_array($s[2], $wild)) {
                                            $mpl = 1;
                                        } else if (in_array($s[0], $wild) || in_array($s[1], $wild) || in_array($s[2], $wild)) {
                                            $mpl = $slotSettings->slotWildMpl;
                                        }
                                        $tmpWin = $slotSettings->Paytable['SYM_' . $csym][3] * $betline * $mpl * $bonusMpl;
                                        if ($cWins[$k] < $tmpWin) {
                                            $cWins[$k] = $tmpWin;
                                            $tmpStringWin = '&ws.i' . $winLineCount . '.reelset=basic&ws.i' . $winLineCount . '.types.i0.coins=' . $tmpWin . '&ws.i' . $winLineCount . '.pos.i0=0%2C' . ($linesId[$k][0] - 1) . '&ws.i' . $winLineCount . '.pos.i1=1%2C' . ($linesId[$k][1] - 1) . '&ws.i' . $winLineCount . '.pos.i2=2%2C' . ($linesId[$k][2] - 1) . '&ws.i' . $winLineCount . '.types.i0.wintype=coins&ws.i' . $winLineCount . '.betline=' . $k . '&ws.i' . $winLineCount . '.sym=SYM' . $csym . '&ws.i' . $winLineCount . '.direction=left_to_right&ws.i' . $winLineCount . '.types.i0.cents=' . ($tmpWin * $slotSettings->CurrentDenomination * 100) . '';
                                            $mainSymAnim = $csym;
                                        }
                                    }
                                    if (($s[0] == $csym || in_array($s[0], $wild)) && ($s[1] == $csym || in_array($s[1], $wild)) && ($s[2] == $csym || in_array($s[2], $wild)) && ($s[3] == $csym || in_array($s[3], $wild))) {
                                        $mpl = 1;
                                        if (in_array($s[0], $wild) && in_array($s[1], $wild) && in_array($s[2], $wild) && in_array($s[3], $wild)) {
                                            $mpl = 1;
                                        } else if (in_array($s[0], $wild) || in_array($s[1], $wild) || in_array($s[2], $wild) || in_array($s[3], $wild)) {
                                            $mpl = $slotSettings->slotWildMpl;
                                        }
                                        $tmpWin = $slotSettings->Paytable['SYM_' . $csym][4] * $betline * $mpl * $bonusMpl;
                                        if ($cWins[$k] < $tmpWin) {
                                            $cWins[$k] = $tmpWin;
                                            $tmpStringWin = '&ws.i' . $winLineCount . '.reelset=basic&ws.i' . $winLineCount . '.types.i0.coins=' . $tmpWin . '&ws.i' . $winLineCount . '.pos.i0=0%2C' . ($linesId[$k][0] - 1) . '&ws.i' . $winLineCount . '.pos.i1=1%2C' . ($linesId[$k][1] - 1) . '&ws.i' . $winLineCount . '.pos.i2=2%2C' . ($linesId[$k][2] - 1) . '&ws.i' . $winLineCount . '.pos.i3=3%2C' . ($linesId[$k][3] - 1) . '&ws.i' . $winLineCount . '.types.i0.wintype=coins&ws.i' . $winLineCount . '.betline=' . $k . '&ws.i' . $winLineCount . '.sym=SYM' . $csym . '&ws.i' . $winLineCount . '.direction=left_to_right&ws.i' . $winLineCount . '.types.i0.cents=' . ($tmpWin * $slotSettings->CurrentDenomination * 100) . '';
                                            $mainSymAnim = $csym;
                                        }
                                    }
                                    if (($s[0] == $csym || in_array($s[0], $wild)) && ($s[1] == $csym || in_array($s[1], $wild)) && ($s[2] == $csym || in_array($s[2], $wild)) && ($s[3] == $csym || in_array($s[3], $wild)) && ($s[4] == $csym || in_array($s[4], $wild))) {
                                        $mpl = 1;
                                        if (in_array($s[0], $wild) && in_array($s[1], $wild) && in_array($s[2], $wild) && in_array($s[3], $wild) && in_array($s[4], $wild)) {
                                            $mpl = 1;
                                        } else if (in_array($s[0], $wild) || in_array($s[1], $wild) || in_array($s[2], $wild) || in_array($s[3], $wild) || in_array($s[4], $wild)) {
                                            $mpl = $slotSettings->slotWildMpl;
                                        }
                                        $tmpWin = $slotSettings->Paytable['SYM_' . $csym][5] * $betline * $mpl * $bonusMpl;
                                        if ($cWins[$k] < $tmpWin) {
                                            $cWins[$k] = $tmpWin;
                                            $tmpStringWin = '&ws.i' . $winLineCount . '.reelset=basic&ws.i' . $winLineCount . '.types.i0.coins=' . $tmpWin . '&ws.i' . $winLineCount . '.pos.i0=0%2C' . ($linesId[$k][0] - 1) . '&ws.i' . $winLineCount . '.pos.i1=1%2C' . ($linesId[$k][1] - 1) . '&ws.i' . $winLineCount . '.pos.i2=2%2C' . ($linesId[$k][2] - 1) . '&ws.i' . $winLineCount . '.pos.i3=3%2C' . ($linesId[$k][3] - 1) . '&ws.i' . $winLineCount . '.pos.i4=4%2C' . ($linesId[$k][4] - 1) . '&ws.i' . $winLineCount . '.types.i0.wintype=coins&ws.i' . $winLineCount . '.betline=' . $k . '&ws.i' . $winLineCount . '.sym=SYM' . $csym . '&ws.i' . $winLineCount . '.direction=left_to_right&ws.i' . $winLineCount . '.types.i0.cents=' . ($tmpWin * $slotSettings->CurrentDenomination * 100) . '';
                                            $mainSymAnim = $csym;
                                        }
                                    }
                                }
                                if ($cWins[$k] > 0 && $tmpStringWin != '') {
                                    array_push($lineWins, $tmpStringWin);
                                    $totalWin += $cWins[$k];
                                    $winLineCount++;
                                }
                            }
                            $scattersCount = 0;
                            $scPos = [];
                            for ($r = 1; $r <= 5; $r++) {
                                for ($p = 0; $p <= 4; $p++) {
                                    if (isset($reels['reel' . $r][$p]) && $reels['reel' . $r][$p] == $scatter) {
                                        $scattersCount++;
                                        $scPos[] = '&ws.i0.pos.i' . ($r - 1) . '=' . ($r - 1) . '%2C' . $p . '';
                                    }
                                }
                            }
                            if ($scattersCount >= 3) {
                                $totalWin += 0;
                            }
                            if ($i > 1000) {
                                $winType = 'none';
                            }
                            if ($i > 1500) {
                                $response = '{"responseEvent":"error","responseType":"' . $postData['slotEvent'] . '","serverResponse":"Bad Reel Strip"}';
                                exit($response);
                            }
                            if ($slotSettings->MaxWin < ($totalWin * $slotSettings->CurrentDenom)) {
                            } else {
                                $minWin = $slotSettings->GetRandomPay();
                                if ($i > 700) {
                                    $minWin = 0;
                                }
                                if ($slotSettings->increaseRTP && $winType == 'win' && $totalWin < ($minWin * $allbet)) {
                                } else if ($scattersCount >= 3 && $winType != 'bonus') {
                                } else if ($totalWin <= $spinWinLimit && $winType == 'bonus') {
                                    $cBank = $slotSettings->GetBank((isset($postData['slotEvent']) ? $postData['slotEvent'] : ''));
                                    if ($cBank < $spinWinLimit) {
                                        $spinWinLimit = $cBank;
                                    } else {
                                        break;
                                    }
                                } else if ($totalWin > 0 && $totalWin <= $spinWinLimit && $winType == 'win') {
                                    $cBank = $slotSettings->GetBank((isset($postData['slotEvent']) ? $postData['slotEvent'] : ''));
                                    if ($cBank < $spinWinLimit) {
                                        $spinWinLimit = $cBank;
                                    } else {
                                        break;
                                    }
                                } else if ($totalWin == 0 && $winType == 'none') {
                                    break;
                                }
                            }
                        }
                        $freeState = '';
                        $wildStr = '';
                        if ($totalWin > 0) {
                            $slotSettings->SetBank((isset($postData['slotEvent']) ? $postData['slotEvent'] : ''), -1 * $totalWin);
                            $slotSettings->SetBalance($totalWin);
                            if ($isWild) {
                                if ($rr == 1) {
                                    $wildStr = '&rs.i0.r.i2.overlay.i3.row=3&rs.i0.r.i2.overlay.i2.row=2&rs.i0.r.i2.overlay.i3.pos=176&rs.i0.r.i2.overlay.i1.row=1&rs.i0.r.i2.overlay.i2.with=SYM1&rs.i0.r.i2.overlay.i2.pos=175&rs.i0.r.i2.overlay.i0.row=0&rs.i0.r.i2.overlay.i1.pos=174&rs.i0.r.i2.overlay.i0.with=SYM1&rs.i0.r.i2.overlay.i1.with=SYM1&rs.i0.r.i2.overlay.i3.with=SYM1&rs.i0.r.i2.overlay.i0.pos=173';
                                }
                                if ($rr == 2) {
                                    $wildStr = '&rs.i0.r.i3.overlay.i3.row=3&rs.i0.r.i3.overlay.i2.row=2&rs.i0.r.i3.overlay.i3.pos=176&rs.i0.r.i3.overlay.i1.row=1&rs.i0.r.i3.overlay.i2.with=SYM1&rs.i0.r.i3.overlay.i2.pos=175&rs.i0.r.i3.overlay.i0.row=0&rs.i0.r.i3.overlay.i1.pos=174&rs.i0.r.i3.overlay.i0.with=SYM1&rs.i0.r.i3.overlay.i1.with=SYM1&rs.i0.r.i3.overlay.i3.with=SYM1&rs.i0.r.i3.overlay.i0.pos=173';
                                }
                            }
                        }
                        $reels = $tmpReels;
                        $reportWin = $totalWin;
                        $curReels = '&rs.i0.r.i0.syms=SYM' . $reels['reel1'][0] . '%2CSYM' . $reels['reel1'][1] . '%2CSYM' . $reels['reel1'][2] . '';
                        $curReels .= ('&rs.i0.r.i1.syms=SYM' . $reels['reel2'][0] . '%2CSYM' . $reels['reel2'][1] . '%2CSYM' . $reels['reel2'][2] . '');
                        $curReels .= ('&rs.i0.r.i2.syms=SYM' . $reels['reel3'][0] . '%2CSYM' . $reels['reel3'][1] . '%2CSYM' . $reels['reel3'][2] . '%2CSYM' . $reels['reel3'][3] . '');
                        $curReels .= ('&rs.i0.r.i3.syms=SYM' . $reels['reel4'][0] . '%2CSYM' . $reels['reel4'][1] . '%2CSYM' . $reels['reel4'][2] . '%2CSYM' . $reels['reel4'][3] . '');
                        $curReels .= ('&rs.i0.r.i4.syms=SYM' . $reels['reel5'][0] . '%2CSYM' . $reels['reel5'][1] . '%2CSYM' . $reels['reel5'][2] . '%2CSYM' . $reels['reel5'][3] . '%2CSYM' . $reels['reel5'][4] . '');
                        if ($postData['slotEvent'] == 'freespin') {
                            $slotSettings->SetGameData('DazzleMeNETBonusWin', $slotSettings->GetGameData('DazzleMeNETBonusWin') + $totalWin);
                            $slotSettings->SetGameData('DazzleMeNETTotalWin', $slotSettings->GetGameData('DazzleMeNETTotalWin') + $totalWin);
                        } else {
                            $slotSettings->SetGameData('DazzleMeNETTotalWin', $totalWin);
                        }
                        $fs = 0;
                        if ($scattersCount >= 3) {
                            $slotSettings->SetGameData('DazzleMeNETFreeStartWin', $totalWin);
                            $slotSettings->SetGameData('DazzleMeNETBonusWin', $totalWin);
                            $slotSettings->SetGameData('DazzleMeNETFreeGames', $slotSettings->slotFreeCount[$scattersCount]);
                            $fs = $slotSettings->GetGameData('DazzleMeNETFreeGames');
                            $freeState = '&freespins.betlines=0%2C1%2C2%2C3%2C4%2C5%2C6%2C7%2C8%2C9%2C10%2C11%2C12%2C13%2C14%2C15%2C16%2C17%2C18%2C19&freespins.totalwin.cents=0&nextaction=freespin&freespins.left=' . $fs . '&freespins.wavecount=1&freespins.multiplier=1&gamestate.stack=basic%2Cfreespin&freespins.totalwin.coins=0&freespins.total=' . $fs . '&freespins.win.cents=0&gamestate.current=freespin&freespins.initial=' . $fs . '&freespins.win.coins=0&freespins.betlevel=' . $slotSettings->GetGameData('DazzleMeNETBet') . '&totalwin.coins=' . $totalWin . '&credit=' . $balanceInCents . '&totalwin.cents=' . ($totalWin * $slotSettings->CurrentDenomination * 100) . '&game.win.amount=' . ($totalWin / $slotSettings->CurrentDenomination) . '';
                            $curReels .= $freeState;
                        }
                        $winString = implode('', $lineWins);
                        $jsSpin = '' . json_encode($reels) . '';
                        $jsJack = '' . json_encode($slotSettings->Jackpots) . '';
                        if ($postData['slotEvent'] == 'freespin') {
                            $totalWin = $slotSettings->GetGameData('DazzleMeNETBonusWin');
                            if ($slotSettings->GetGameData($slotSettings->slotId . 'FreeGames') <= $slotSettings->GetGameData($slotSettings->slotId . 'CurrentFreeGame')) {
                                $nextaction = 'spin';
                                $stack = 'basic';
                                $gamestate = 'basic';
                            } else {
                                $gamestate = 'freespin';
                                $nextaction = 'freespin';
                                $stack = 'basic%2Cfreespin';
                            }
                            $fs = $slotSettings->GetGameData('DazzleMeNETFreeGames');
                            $fsl = $slotSettings->GetGameData('DazzleMeNETFreeGames') - $slotSettings->GetGameData('DazzleMeNETCurrentFreeGame');
                            $freeState = '&freespins.betlines=0%2C1%2C2%2C3%2C4%2C5%2C6%2C7%2C8%2C9%2C10%2C11%2C12%2C13%2C14%2C15%2C16%2C17%2C18%2C19&freespins.totalwin.cents=0&nextaction=' . $nextaction . '&freespins.left=' . $fsl . '&freespins.wavecount=1&freespins.multiplier=1&gamestate.stack=' . $stack . '&freespins.totalwin.coins=' . $totalWin . '&freespins.total=' . $fs . '&freespins.win.cents=' . ($totalWin / $slotSettings->CurrentDenomination * 100) . '&gamestate.current=' . $gamestate . '&freespins.initial=' . $fs . '&freespins.win.coins=' . $totalWin . '&freespins.betlevel=' . $slotSettings->GetGameData('DazzleMeNETBet') . '&totalwin.coins=' . $totalWin . '&credit=' . $balanceInCents . '&totalwin.cents=' . ($totalWin * $slotSettings->CurrentDenomination * 100) . '&game.win.amount=' . ($totalWin / $slotSettings->CurrentDenomination) . '';
                            $curReels .= $freeState;
                        }
                        $response_part = 'rs.i0.r.i1.pos=18&g4mode=false&game.win.coins=' . $totalWin . '&playercurrency=%26%23x20AC%3B&playercurrencyiso=' . $slotSettings->slotCurrency . '&historybutton=false&rs.i0.r.i1.hold=false&rs.i0.r.i4.hold=false&gamestate.history=basic&playforfun=false&jackpotcurrencyiso=' . $slotSettings->slotCurrency . '&clientaction=spin&rs.i0.r.i2.hold=false&game.win.cents=' . ($totalWin * $slotSettings->CurrentDenomination * 100) . '&rs.i0.r.i2.pos=47&rs.i0.id=basic&totalwin.coins=' . $totalWin . '&credit=' . $balanceInCents . '&totalwin.cents=' . ($totalWin * $slotSettings->CurrentDenomination * 100) . '&gamestate.current=basic&gameover=true&rs.i0.r.i0.hold=false&jackpotcurrency=%26%23x20AC%3B&multiplier=1&rs.i0.r.i3.pos=4&rs.i0.r.i4.pos=5&isJackpotWin=false&gamestate.stack=basic&nextaction=spin&rs.i0.r.i0.pos=7&wavecount=1&gamesoundurl=&rs.i0.r.i3.hold=false&game.win.amount=' . ($totalWin / $slotSettings->CurrentDenomination) . '' . $curReels . $winString . $wildStr;
                        $result_tmp[] = $response_part;
                        $response_json = '{"responseEvent":"spin","responseType":"' . $postData['slotEvent'] . '","serverResponse":{"freeState":"' . $freeState . '","slotLines":' . $lines . ',"slotBet":' . $betline . ',"totalFreeGames":' . $slotSettings->GetGameData('DazzleMeNETFreeGames') . ',"currentFreeGames":' . $slotSettings->GetGameData('DazzleMeNETCurrentFreeGame') . ',"Balance":' . $balanceInCents . ',"afterBalance":' . $balanceInCents . ',"bonusWin":' . $slotSettings->GetGameData('DazzleMeNETBonusWin') . ',"totalWin":' . $totalWin . ',"winLines":[],"Jackpots":' . $jsJack . ',"reelsSymbols":' . $jsSpin . '}}';
                        $slotSettings->SaveLogReport($response_json, $allbet, $lines, $reportWin, $postData['slotEvent']);
                        break;
                }
                $response = $result_tmp[0];
                $slotSettings->SaveGameData();
                $slotSettings->SaveGameDataStatic();
                echo $response;
            } catch (\Exception $e) {
                if (isset($slotSettings)) {
                    $slotSettings->InternalErrorSilent($e);
                } else {
                    $strLog = '';
                    $strLog .= "\n";
                    $strLog .= ('{"responseEvent":"error","responseType":"' . $e . '","serverResponse":"InternalError","request":' . json_encode($postData) . ',"requestRaw":' . file_get_contents('php://input') . '}');
                    $strLog .= "\n";
                    $strLog .= ' ############################################### ';
                    $strLog .= "\n";
                    $slg = '';
                    if (file_exists('GameInternal.log')) {
                        $slg = file_get_contents('GameInternal.log');
                    }
                    file_put_contents('GameInternal.log', $slg . $strLog);
                }
            }
        }
    }
}
