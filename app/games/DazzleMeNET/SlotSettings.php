<?php

namespace app\games\DazzleMeNET {

    use app\games\BaseSlotSettings;

    class SlotSettings extends BaseSlotSettings
    {
        public $playerId = null;
        public $splitScreen = null;
        public $reelStrip1 = null;
        public $reelStrip2 = null;
        public $reelStrip3 = null;
        public $reelStrip4 = null;
        public $reelStrip5 = null;
        public $reelStrip6 = null;
        public $reelStripBonus1 = null;
        public $reelStripBonus2 = null;
        public $reelStripBonus3 = null;
        public $reelStripBonus4 = null;
        public $reelStripBonus5 = null;
        public $reelStripBonus6 = null;
        public $slotId = '';
        public $slotDBId = '';
        public $Line = null;
        public $scaleMode = null;
        public $numFloat = null;
        public $gameLine = null;
        public $Bet = null;
        public $isBonusStart = null;
        public $Balance = null;
        public $SymbolGame = null;
        public $GambleType = null;
        public $lastEvent = null;
        public $Jackpots = [];
        public $keyController = null;
        public $slotViewState = null;
        public $hideButtons = null;
        public $slotReelsConfig = null;
        public $slotFreeCount = null;
        public $slotFreeMpl = null;
        public $slotWildMpl = null;
        public $slotExitUrl = null;
        public $slotBonus = null;
        public $slotBonusType = null;
        public $slotScatterType = null;
        public $slotGamble = null;
        public $Paytable = [];
        public $slotSounds = [];
        public $jpgs = null;
        private $Bank = null;
        private $Percent = null;
        private $WinLine = null;
        private $WinGamble = null;
        private $Bonus = null;
        private $shop_id = null;
        public $currency = null;
        public $user = null;
        public $game = null;
        public $shop = null;
        public $jpgPercentZero = false;
        public $count_balance = null;
        public function __construct($sid, $playerId, $user, $game, $shop, $gameData, $jpgs = [], $gameDataStatic = [])
        {
            parent::__construct($user, $game, $shop, $gameData, $jpgs, $gameDataStatic, null);
            $this->slotId = $sid;
            $this->playerId = $playerId;

            $this->user = $user;
            $this->shop_id = $this->shop['id'];
            $this->game = $game;
            $this->shop = $shop;
            $this->MaxWin = $this->shop['max_win'];

            $this->increaseRTP = 1;
            $this->CurrentDenom = $this->game['denomination'];
            $this->scaleMode = 0;
            $this->numFloat = 0;
            $this->Paytable['SYM_0'] = [
                0,
                0,
                0,
                0,
                0,
                0
            ];
            $this->Paytable['SYM_1'] = [
                0,
                0,
                0,
                0,
                0,
                0
            ];
            $this->Paytable['SYM_2'] = [
                0,
                0,
                0,
                0,
                0,
                0
            ];
            $this->Paytable['SYM_3'] = [
                0,
                0,
                1,
                12,
                30,
                200
            ];
            $this->Paytable['SYM_4'] = [
                0,
                0,
                1,
                8,
                15,
                100
            ];
            $this->Paytable['SYM_5'] = [
                0,
                0,
                0,
                4,
                8,
                30
            ];
            $this->Paytable['SYM_6'] = [
                0,
                0,
                0,
                4,
                8,
                30
            ];
            $this->Paytable['SYM_7'] = [
                0,
                0,
                0,
                3,
                5,
                20
            ];
            $this->Paytable['SYM_8'] = [
                0,
                0,
                0,
                3,
                5,
                20
            ];
            $reel = new GameReel();
            foreach (
                [
                    'reelStrip1',
                    'reelStrip2',
                    'reelStrip3',
                    'reelStrip4',
                    'reelStrip5',
                    'reelStrip6'
                ] as $reelStrip
            ) {
                if (count($reel->reelsStrip[$reelStrip])) {
                    $this->$reelStrip = $reel->reelsStrip[$reelStrip];
                }
            }
            $this->keyController = [
                '13' => 'uiButtonSpin,uiButtonSkip',
                '49' => 'uiButtonInfo',
                '50' => 'uiButtonCollect',
                '51' => 'uiButtonExit2',
                '52' => 'uiButtonLinesMinus',
                '53' => 'uiButtonLinesPlus',
                '54' => 'uiButtonBetMinus',
                '55' => 'uiButtonBetPlus',
                '56' => 'uiButtonGamble',
                '57' => 'uiButtonRed',
                '48' => 'uiButtonBlack',
                '189' => 'uiButtonAuto',
                '187' => 'uiButtonSpin'
            ];
            $this->slotReelsConfig = [
                [
                    425,
                    142,
                    3
                ],
                [
                    669,
                    142,
                    3
                ],
                [
                    913,
                    142,
                    3
                ],
                [
                    1157,
                    142,
                    3
                ],
                [
                    1401,
                    142,
                    3
                ]
            ];
            $this->slotBonusType = 1;
            $this->slotScatterType = 0;
            $this->splitScreen = false;
            $this->slotBonus = true;
            $this->slotGamble = true;
            $this->slotFastStop = 1;
            $this->slotExitUrl = '/';
            $this->slotWildMpl = 1;
            $this->GambleType = 1;
            $this->Denominations = $this->game['denominations'];
            $this->CurrentDenom = $this->Denominations[0];
            $this->CurrentDenomination = $this->Denominations[0];
            $this->slotFreeCount = [
                0,
                0,
                0,
                8,
                12,
                16
            ];
            $this->slotFreeMpl = 1;
            $this->slotViewState = ($this->game['slotViewState'] == '' ? 'Normal' : $this->game['slotViewState']);
            $this->hideButtons = [];
            $this->jpgs = $jpgs;
            $this->slotJackPercent = [];
            $this->slotJackpot = [];
            for ($jp = 1; $jp <= 4; $jp++) {
                $this->slotJackpot[] = $this->game['jp_' . $jp];
                $this->slotJackPercent[] = $this->game['jp_' . $jp . '_percent'];
            }
            $this->Line = [
                1,
                2,
                3,
                4,
                5,
                6,
                7,
                8,
                9,
                10,
                11,
                12,
                13,
                14,
                15
            ];
            $this->gameLine = [
                1,
                2,
                3,
                4,
                5,
                6,
                7,
                8,
                9,
                10,
                11,
                12,
                13,
                14,
                15
            ];
            $this->Bet = explode(',', $this->game['bet']);
            $this->Balance = $this->user['balance'];
            $this->SymbolGame = [
                '2',
                '3',
                '4',
                '5',
                '6',
                '7',
                '8'
            ];
            $this->Bank = $this->game['get_gamebank'];
            $this->Percent = $this->shop['percent'];
            $this->WinGamble = $this->game['rezerv'];
            $this->slotDBId = $this->game['id'];
            $this->slotCurrency = $this->user['currency'];
            $this->count_balance = $this->user['count_balance'];
            if ($this->user['address'] > 0 && $this->user['count_balance'] == 0) {
                $this->Percent = 0;
                $this->jpgPercentZero = true;
            } else if ($this->user['count_balance'] == 0) {
                $this->Percent = 100;
            }
        }
    }
}
