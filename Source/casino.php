<?php
require "core.php";
head();

$player_id    = $rowu['id'];
$message      = "";
$message_type = "";
$anim_data    = [];

// -------------------------------------------------------------
// GAME 1: COIN FLIP
// -------------------------------------------------------------
if (isset($_POST['play_coin'])) {
    $bet    = (int)$_POST['bet_amount'];
    $choice = $_POST['choice'];
    
    if ($bet <= 0 || $rowu['money'] < $bet) {
        $message      = "Invalid bet or insufficient funds!";
        $message_type = "danger";
    } else {
        $outcome = (mt_rand(0, 1) == 0) ? 'heads' : 'tails';
        $anim_data = [
            'game'    => 'coin',
            'outcome' => $outcome,
            'choice'  => $choice
        ];

        if ($choice == $outcome) {
            $win = $bet;
            mysqli_query($mysqli, "UPDATE `players` SET money = money + $win WHERE id = '$player_id'");
            $rowu['money'] += $win;
            $message      = "Coin Flip Won! It landed on <strong>" . ucfirst($outcome) . "</strong>. You won $" . number_format($win) . "!";
            $message_type = "success";
        } else {
            mysqli_query($mysqli, "UPDATE `players` SET money = money - $bet WHERE id = '$player_id'");
            $rowu['money'] -= $bet;
            $message      = "Coin Flip Lost! It landed on <strong>" . ucfirst($outcome) . "</strong>. You lost $" . number_format($bet) . ".";
            $message_type = "danger";
        }
    }
}

// -------------------------------------------------------------
// GAME 2: LUCKY SLOTS
// -------------------------------------------------------------
if (isset($_POST['play_slots'])) {
    $bet = (int)$_POST['slot_bet'];
    
    if ($bet <= 0 || $rowu['money'] < $bet) {
        $message      = "Invalid bet or insufficient funds for Slots!";
        $message_type = "danger";
    } else {
        $symbols = ['🍒', '🍋', '🔔', '⭐', '💎', '7️⃣'];
        $s1 = $symbols[mt_rand(0, count($symbols) - 1)];
        $s2 = $symbols[mt_rand(0, count($symbols) - 1)];
        $s3 = $symbols[mt_rand(0, count($symbols) - 1)];

        $anim_data = [
            'game'   => 'slots',
            'reels'  => [$s1, $s2, $s3]
        ];

        if ($s1 === $s2 && $s2 === $s3) {
            $win = $bet * 10;
            mysqli_query($mysqli, "UPDATE `players` SET money = money + $win WHERE id = '$player_id'");
            $rowu['money'] += $win;
            $message      = "<strong>JACKPOT!</strong> You matched 3 symbols and won $" . number_format($win) . "!";
            $message_type = "success";
        } elseif ($s1 === $s2 || $s2 === $s3 || $s1 === $s3) {
            $win = (int)($bet * 1.5);
            mysqli_query($mysqli, "UPDATE `players` SET money = money + $win WHERE id = '$player_id'");
            $rowu['money'] += $win;
            $message      = "<strong>NICE MATCH!</strong> You matched 2 symbols and won $" . number_format($win) . "!";
            $message_type = "success";
        } else {
            mysqli_query($mysqli, "UPDATE `players` SET money = money - $bet WHERE id = '$player_id'");
            $rowu['money'] -= $bet;
            $message      = "<strong>NO MATCH!</strong> You lost $" . number_format($bet) . ".";
            $message_type = "danger";
        }
    }
}

// -------------------------------------------------------------
// GAME 3: ROULETTE
// -------------------------------------------------------------
if (isset($_POST['play_roulette'])) {
    $bet      = (int)$_POST['roulette_bet'];
    $bet_type = $_POST['roulette_type'];
    
    if ($bet <= 0 || $rowu['money'] < $bet) {
        $message      = "Invalid bet or insufficient funds for Roulette!";
        $message_type = "danger";
    } else {
        $winning_num  = mt_rand(0, 36);
        $red_numbers  = [1, 3, 5, 7, 9, 12, 14, 16, 18, 19, 21, 23, 25, 27, 30, 32, 34, 36];
        $num_color    = ($winning_num == 0) ? 'green' : (in_array($winning_num, $red_numbers) ? 'red' : 'black');

        $anim_data = [
            'game'    => 'roulette',
            'number'  => $winning_num,
            'color'   => $num_color
        ];

        $won = false;
        $multiplier = 0;

        if ($bet_type == 'red' && $num_color == 'red') {
            $won = true;
            $multiplier = 2;
        } elseif ($bet_type == 'black' && $num_color == 'black') {
            $won = true;
            $multiplier = 2;
        } elseif (is_numeric($bet_type) && (int)$bet_type === $winning_num) {
            $won = true;
            $multiplier = 36;
        }

        if ($won) {
            $payout = $bet * ($multiplier - 1);
            mysqli_query($mysqli, "UPDATE `players` SET money = money + $payout WHERE id = '$player_id'");
            $rowu['money'] += $payout;
            $message      = "<strong>ROULETTE WIN!</strong> The wheel stopped on #{$winning_num} (" . ucfirst($num_color) . "). You won $" . number_format($payout) . "!";
            $message_type = "success";
        } else {
            mysqli_query($mysqli, "UPDATE `players` SET money = money - $bet WHERE id = '$player_id'");
            $rowu['money'] -= $bet;
            $message      = "<strong>ROULETTE LOSS!</strong> The wheel stopped on #{$winning_num} (" . ucfirst($num_color) . "). You lost $" . number_format($bet) . ".";
            $message_type = "danger";
        }
    }
}
?>
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-10">

            <!-- Header Card -->
            <div class="card bg-light shadow-sm mb-4">
                <div class="card-header bg-primary text-white text-center">
                    <h4><i class="fa fa-dice"></i> Casino</h4>
                </div>
                <div class="card-body bg-light text-center py-3">
                    <p class="text-muted mb-0">Available Cash: <span class="badge bg-success fs-6">$<?php echo number_format($rowu['money']); ?></span></p>
                </div>
            </div>

            <!-- Game Tabs Navigation -->
            <ul class="nav nav-pills nav-justified mb-3 shadow-sm bg-white p-2 rounded" id="casinoTabs" role="tablist">
                <li class="nav-item">
                    <button class="nav-link <?php echo (!isset($anim_data['game']) || $anim_data['game'] == 'coin') ? 'active' : ''; ?>" id="coin-tab" data-bs-toggle="tab" data-bs-target="#coin" type="button" role="tab"><i class="fa fa-coins me-1"></i> Coin Flip</button>
                </li>
                <li class="nav-item">
                    <button class="nav-link <?php echo (isset($anim_data['game']) && $anim_data['game'] == 'slots') ? 'active' : ''; ?>" id="slots-tab" data-bs-toggle="tab" data-bs-target="#slots" type="button" role="tab"><i class="fa fa-gem me-1"></i> Slots</button>
                </li>
                <li class="nav-item">
                    <button class="nav-link <?php echo (isset($anim_data['game']) && $anim_data['game'] == 'roulette') ? 'active' : ''; ?>" id="roulette-tab" data-bs-toggle="tab" data-bs-target="#roulette" type="button" role="tab"><i class="fa fa-circle-notch me-1"></i> Roulette Wheel</button>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content" id="casinoTabsContent">

                <!-- TAB 1: COIN FLIP -->
                <div class="tab-pane fade <?php echo (!isset($anim_data['game']) || $anim_data['game'] == 'coin') ? 'show active' : ''; ?>" id="coin" role="tabpanel">
                    <div class="card shadow-sm" id="coin-card">
                        <div class="card-header bg-secondary text-white"><i class="fa fa-coins"></i> Coin Flip</div>
                        <div class="card-body bg-light text-center">
                            <div class="coin-wrapper mb-4">
                                <div class="coin" id="coin-graphic">
                                    <div class="side heads"><i class="fa fa-crown me-1"></i> H</div>
                                    <div class="side tails"><i class="fa fa-star me-1"></i> T</div>
                                </div>
                            </div>

                            <form method="post" onsubmit="playAudio('coin');">
                                <div class="row justify-content-center">
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label fw-bold">Bet Amount ($):</label>
                                        <input type="number" name="bet_amount" class="form-control" min="1" max="<?php echo $rowu['money']; ?>" value="100" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label fw-bold">Choice:</label>
                                        <select name="choice" class="form-select" required>
                                            <option value="heads">Heads</option>
                                            <option value="tails">Tails</option>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" name="play_coin" class="btn btn-primary btn-lg px-5 shadow-sm">
                                    <i class="fa fa-coins"></i> Flip Coin
                                </button>
                            </form>

                            <!-- Results Box (Moved Below Action Button) -->
                            <?php if (!empty($message) && isset($anim_data['game']) && $anim_data['game'] == 'coin') { ?>
                                <div id="coin-alert" class="alert alert-<?php echo $message_type; ?> mt-3 mb-0 d-none">
                                    <?php echo $message; ?>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: ANIMATED SLOTS -->
                <div class="tab-pane fade <?php echo (isset($anim_data['game']) && $anim_data['game'] == 'slots') ? 'show active' : ''; ?>" id="slots" role="tabpanel">
                    <div class="card shadow-sm" id="slots-card">
                        <div class="card-header bg-warning text-dark fw-bold"><i class="fa fa-gem"></i> Slot Machine</div>
                        <div class="card-body bg-light text-center">

                            <div class="slot-container mb-4">
                                <div class="slot-reel" id="reel-1">❓</div>
                                <div class="slot-reel" id="reel-2">❓</div>
                                <div class="slot-reel" id="reel-3">❓</div>
                            </div>

                            <form method="post" onsubmit="playAudio('slots');">
                                <div class="row justify-content-center">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Bet Amount ($):</label>
                                        <input type="number" name="slot_bet" class="form-control" min="1" max="<?php echo $rowu['money']; ?>" value="150" required>
                                    </div>
                                </div>
                                <button type="submit" name="play_slots" class="btn btn-warning text-dark fw-bold btn-lg px-5 shadow-sm">
                                    <i class="fa fa-play-circle"></i> Spin Machine
                                </button>
                            </form>

                            <!-- Results Box (Moved Below Action Button) -->
                            <?php if (!empty($message) && isset($anim_data['game']) && $anim_data['game'] == 'slots') { ?>
                                <div id="slots-alert" class="alert alert-<?php echo $message_type; ?> mt-3 mb-0 d-none">
                                    <?php echo $message; ?>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: ROULETTE WHEEL -->
                <div class="tab-pane fade <?php echo (isset($anim_data['game']) && $anim_data['game'] == 'roulette') ? 'show active' : ''; ?>" id="roulette" role="tabpanel">
                    <div class="card shadow-sm" id="roulette-card">
                        <div class="card-header bg-danger text-white"><i class="fa fa-circle-notch"></i> Roulette Wheel</div>
                        <div class="card-body bg-light text-center">

                            <div class="roulette-wrapper mb-4">
                                <div class="roulette-pointer"></div>
                                <div class="roulette-wheel" id="roulette-wheel">
                                    <div class="roulette-inner-hub"></div>
                                    <!-- Dynamic Numbers Overlay via JS -->
                                </div>
                            </div>

                            <form method="post" onsubmit="playAudio('roulette');">
                                <div class="row justify-content-center">
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label fw-bold">Bet Amount ($):</label>
                                        <input type="number" name="roulette_bet" class="form-control" min="1" max="<?php echo $rowu['money']; ?>" value="200" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label fw-bold">Wager Option:</label>
                                        <select name="roulette_type" class="form-select" required>
                                            <optgroup label="Colors (2x Payout)">
                                                <option value="red">Red</option>
                                                <option value="black">Black</option>
                                            </optgroup>
                                            <optgroup label="Single Number (36x Payout)">
                                                <?php for ($i = 0; $i <= 36; $i++) { echo "<option value='{$i}'>Number {$i}</option>"; } ?>
                                            </optgroup>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" name="play_roulette" class="btn btn-danger btn-lg px-5 shadow-sm">
                                    <i class="fa fa-circle-notch"></i> Spin Wheel
                                </button>
                            </form>

                            <!-- Results Box (Moved Below Action Button) -->
                            <?php if (!empty($message) && isset($anim_data['game']) && $anim_data['game'] == 'roulette') { ?>
                                <div id="roulette-alert" class="alert alert-<?php echo $message_type; ?> mt-3 mb-0 d-none">
                                    <?php echo $message; ?>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
// Web Audio Synthesizer
function playAudio(type) {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);

        if (type === 'coin') {
            osc.frequency.setValueAtTime(600, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(1200, ctx.currentTime + 0.1);
            gain.gain.setValueAtTime(0.3, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);
            osc.start();
            osc.stop(ctx.currentTime + 0.3);
        } else if (type === 'slots') {
            osc.type = 'sawtooth';
            osc.frequency.setValueAtTime(150, ctx.currentTime);
            gain.gain.setValueAtTime(0.2, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.5);
            osc.start();
            osc.stop(ctx.currentTime + 0.5);
        } else if (type === 'roulette') {
            osc.type = 'sine';
            osc.frequency.setValueAtTime(400, ctx.currentTime);
            osc.frequency.linearRampToValueAtTime(100, ctx.currentTime + 0.8);
            gain.gain.setValueAtTime(0.25, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.8);
            osc.start();
            osc.stop(ctx.currentTime + 0.8);
        }
    } catch (e) { }
}

// Generate Roulette Numbers on Wheel
function buildRouletteNumbers() {
    const rouletteWheel = document.getElementById('roulette-wheel');
    const numbersOrder = [0, 32, 15, 19, 4, 21, 2, 25, 17, 34, 6, 27, 13, 36, 11, 30, 8, 23, 10, 5, 24, 16, 33, 1, 20, 14, 31, 9, 22, 18, 29, 7, 28, 12, 35, 3, 26];
    const redSet = [1, 3, 5, 7, 9, 12, 14, 16, 18, 19, 21, 23, 25, 27, 30, 32, 34, 36];

    numbersOrder.forEach((num, index) => {
        const angle = (360 / numbersOrder.length) * index;
        const color = num === 0 ? '#27ae60' : (redSet.includes(num) ? '#e74c3c' : '#2c3e50');
        
        const label = document.createElement('div');
        label.className = 'roulette-number-label';
        label.style.transform = `rotate(${angle}deg)`;
        label.style.background = color;
        label.innerText = num;
        rouletteWheel.appendChild(label);
    });
}

$(document).ready(function() {
    buildRouletteNumbers();

    <?php if (!empty($anim_data)) { ?>
        const data = <?php echo json_encode($anim_data); ?>;

        // Auto-Scroll smooth to active game card
        setTimeout(function() {
            const activeCard = $('#' + data.game + '-card');
            if (activeCard.length) {
                $('html, body').animate({
                    scrollTop: activeCard.offset().top - 80
                }, 600);
            }
        }, 100);

        // Run animations & reveal delayed alert message below button
        if (data.game === 'coin') {
            const coin = $('#coin-graphic');
            const rotations = data.outcome === 'heads' ? 720 : 900;
            coin.css('transform', `rotateY(${rotations}deg)`);
            
            setTimeout(() => {
                $('#coin-alert').removeClass('d-none').fadeIn();
            }, 2100);
        } 
        else if (data.game === 'slots') {
            const r1 = $('#reel-1'), r2 = $('#reel-2'), r3 = $('#reel-3');
            r1.addClass('slot-spin'); r2.addClass('slot-spin'); r3.addClass('slot-spin');

            setTimeout(() => { r1.removeClass('slot-spin').html(data.reels[0]); }, 400);
            setTimeout(() => { r2.removeClass('slot-spin').html(data.reels[1]); }, 800);
            setTimeout(() => { r3.removeClass('slot-spin').html(data.reels[2]); }, 1200);
            
            setTimeout(() => {
                $('#slots-alert').removeClass('d-none').fadeIn();
            }, 1300);
        } 
        else if (data.game === 'roulette') {
            const wheel = $('#roulette-wheel');
            const numbersOrder = [0, 32, 15, 19, 4, 21, 2, 25, 17, 34, 6, 27, 13, 36, 11, 30, 8, 23, 10, 5, 24, 16, 33, 1, 20, 14, 31, 9, 22, 18, 29, 7, 28, 12, 35, 3, 26];
            const targetIndex = numbersOrder.indexOf(data.number);
            const degreeStep = 360 / numbersOrder.length;
            const degrees = 1440 - (targetIndex * degreeStep);
            
            wheel.css('transform', `rotate(${degrees}deg)`);
            
            setTimeout(() => {
                $('#roulette-alert').removeClass('d-none').fadeIn();
            }, 3400);
        }
    <?php } ?>
});
</script>

<?php
footer();
?>