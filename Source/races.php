<?php
require "core.php";
head();

$query      = mysqli_query($mysqli, "SELECT * FROM `settings` WHERE id='1'");
$rowst      = mysqli_fetch_assoc($query);
$win_money  = $rowst['fight_race_win_money'];
$win_gold   = $rowst['fight_race_win_gold'];
$lose_money = $rowst['fight_race_lose_money'];

$player_id = $rowu['id'];

$date = date('d F Y');
$time = date('H:i');
$countpac    = 0;
$countvpo    = 0;
$countvpc    = 0;
$winner_id   = null;
$playero_id  = null;
$vehicleo_id = null;
$is_winner   = 'false';

if (isset($_GET['oppveh_id'])) {
    $oppveh_id = (int) $_GET['oppveh_id'];
    $queryuo = mysqli_query($mysqli, "SELECT * FROM `player_vehicles` WHERE player_id!='$player_id' AND id='$oppveh_id' LIMIT 1");
} else {
    $queryuo = mysqli_query($mysqli, "SELECT * FROM `player_vehicles` WHERE player_id!='$player_id' ORDER BY rand() LIMIT 1");
}

$countuo = mysqli_num_rows($queryuo);
$rowuo   = mysqli_fetch_assoc($queryuo);

if ($countuo > 0) {
	$playero_id  = $rowuo['player_id'];
	$vehicleo_id = $rowuo['vehicle_id'];

	$queryuop = mysqli_query($mysqli, "SELECT * FROM `players` WHERE id='$playero_id' AND username!='$uname' AND role != 'Banned' LIMIT 1");
	$rowuop   = mysqli_fetch_assoc($queryuop);
	$countuop = mysqli_num_rows($queryuop);

	$queryuov = mysqli_query($mysqli, "SELECT * FROM `vehicles` WHERE id='$vehicleo_id' LIMIT 1");
	$rowuov   = mysqli_fetch_assoc($queryuov);
	$countuov = mysqli_num_rows($queryuov);

	$querypac = mysqli_query($mysqli, "SELECT * FROM `player_actions` WHERE player_id='$player_id' LIMIT 1");
	$countpac = mysqli_num_rows($querypac);

	$querypof = mysqli_query($mysqli, "SELECT * FROM `races` WHERE playera_id='$player_id' AND playerb_id='$playero_id' AND date='$date'");
	$countpof = mysqli_num_rows($querypof);

	if (isset($_GET['vehicle_id'])) {
		$sveh_id = (int) $_GET['vehicle_id'];
		
		$queryvpo = mysqli_query($mysqli, "SELECT * FROM `vehicles` WHERE id='$sveh_id' LIMIT 1");
		$countvpo = mysqli_num_rows($queryvpo);
		
		$queryvpc = mysqli_query($mysqli, "SELECT * FROM `player_vehicles` WHERE vehicle_id = '$sveh_id' and player_id = '$player_id' LIMIT 1");
		$countvpc = mysqli_num_rows($queryvpc);
		
		if ($countvpo > 0 && $countvpc > 0) {
			$rowvpc = mysqli_fetch_assoc($queryvpc);
			$rowvpo = mysqli_fetch_assoc($queryvpo);
			
			// Round 1 - Speed
			$round1u  = ($rowvpc['speed'] > $rowuo['speed']) ? 1 : (($rowvpc['speed'] == $rowuo['speed']) ? 1 : 0);
			$round1uo = ($rowvpc['speed'] < $rowuo['speed']) ? 1 : (($rowvpc['speed'] == $rowuo['speed']) ? 1 : 0);
			
			// Round 2 - Acceleration
			$round2u  = ($rowvpc['acceleration'] > $rowuo['acceleration']) ? 1 : (($rowvpc['acceleration'] == $rowuo['acceleration']) ? 1 : 0);
			$round2uo = ($rowvpc['acceleration'] < $rowuo['acceleration']) ? 1 : (($rowvpc['acceleration'] == $rowuo['acceleration']) ? 1 : 0);
			
			// Round 3 - Stability
			$round3u  = ($rowvpc['stability'] > $rowuo['stability']) ? 1 : (($rowvpc['stability'] == $rowuo['stability']) ? 1 : 0);
			$round3uo = ($rowvpc['stability'] < $rowuo['stability']) ? 1 : (($rowvpc['stability'] == $rowuo['stability']) ? 1 : 0);
			
			// Round 4 - Final
			$round4u  = $round1u + $round2u + $round3u;
			$round4uo = $round1uo + $round2uo + $round3uo;
			
			if ($round4u < $round4uo) {
				$winchance = 1;
			} elseif ($round4u == $round4uo) {
				$winchance = 2;
			} else {
				$winchance = 3;
			}
			
			// Start Race
			if (isset($_GET['oppveh_id'])) {
				$opponent_id = $playero_id;
				
				if ($rowu['energy'] >= 10 && $rowu['health'] >= 10 && $countuo > 0 && $countuop > 0 && $countuov > 0 && $countpac == 0 && $countpof < 3) {
					if ($winchance == 1) {
						$winner_id = $opponent_id;
					} elseif ($winchance == 2) {
						$winner_id = (mt_rand(0, 1) == 1) ? $player_id : $opponent_id;
					} else {
						$winner_id = $player_id;
					}
					
					if ($winner_id == $player_id) {
						$log_race        = mysqli_query($mysqli, "INSERT INTO `races` (playera_id, playerb_id, winner_id, date, time) VALUES ('$player_id', '$opponent_id', '$winner_id', '$date', '$time')");
						$player_update   = mysqli_query($mysqli, "UPDATE `players` SET money=money+'$win_money', gold=gold+'$win_gold', energy=energy-10, respect=respect+325 WHERE id='$player_id'");
						$opponent_update = mysqli_query($mysqli, "UPDATE `players` SET money=money-'$lose_money' WHERE id='$opponent_id'");
						
						$content = '' . $rowu['username'] . ' challenged you to race and you lost the race. You lost $'. $lose_money. '.';
						$message = mysqli_query($mysqli, "INSERT INTO `messages` (fromid, toid, date, time, content) VALUES ('$player_id', '$opponent_id', '$date', '$time', '$content')");
					} else {
						$log_race        = mysqli_query($mysqli, "INSERT INTO `races` (playera_id, playerb_id, winner_id, date, time) VALUES ('$player_id', '$opponent_id', '$winner_id', '$date', '$time')");
						$player_update   = mysqli_query($mysqli, "UPDATE `players` SET money=money-'$lose_money', energy=energy-10 WHERE id='$player_id'");
						$opponent_update = mysqli_query($mysqli, "UPDATE `players` SET money=money+'$win_money', gold=gold+'$win_gold', respect=respect+325 WHERE id='$opponent_id'");
						
						$content = '' . $rowu['username'] . ' challenged you to race and you won the race. You earned $'. $win_money. ' and '. $win_gold .' gold.';
						$message = mysqli_query($mysqli, "INSERT INTO `messages` (fromid, toid, date, time, content) VALUES ('$player_id', '$opponent_id', '$date', '$time', '$content')");
					}
				}
			}
		}
	}
}
?>

<div class="container-fluid">
	<div class="card">
		<div class="card-header text-white bg-primary">
			<i class="fa fa-flag-checkered"></i> Street Races
		</div>
		<div class="card-body">
			<center><h4><i class="fa fa-flag-checkered"></i> Street Races</h4></center><br />

<?php
if ($countpac > 0) {
    echo '<div class="alert alert-warning"><center><strong><i class="fa fa-exclamation-circle"></i> You are doing another activity at the moment and you can\'t do this</strong></center></div>';
}
if ($rowu['energy'] < 10) {
    echo '<div class="alert alert-info"><center><strong><i class="fa fa-exclamation-circle"></i> You do not have enough energy to race. You should wait your energy to be restored</strong></center></div>';
}
if ($rowu['health'] < 10) {
    echo '<div class="alert alert-danger"><center><strong><i class="fa fa-exclamation-circle"></i> You are not healthy enough to race. You should go to the <a href="hospital.php"><i class="fa fa-hospital"></i> Hospital</a> to recover your health</strong></center></div>';
}
if ($countuo <= 0 || $countuop <= 0 || $countuov <= 0) {
    echo '<div class="alert alert-danger"><center><strong><i class="fa fa-exclamation-circle"></i> There are no other players in the Race Zone at the moment.</strong></center></div>';
}
?>
	
			<div class="col-md-12">
				<div class="row">
					<!-- Left Side Vehicle Picker -->
					<div class="col-md-2">
						<center><strong><h5>Select Vehicle</h5></strong></center><hr />
<?php
$querypv = mysqli_query($mysqli, "SELECT * FROM `player_vehicles` WHERE player_id='$player_id' ORDER BY vehicle_id ASC");
while ($rowpv = mysqli_fetch_assoc($querypv)) {
    $vehicle_id = $rowpv['vehicle_id'];
    $querygv    = mysqli_query($mysqli, "SELECT * FROM `vehicles` WHERE id='$vehicle_id' LIMIT 1");
    $countgv    = mysqli_num_rows($querygv);
    $rowgv      = mysqli_fetch_assoc($querygv);
    if ($countgv > 0) {
?>
						<a href="?vehicle_id=<?php echo $rowgv['id']; ?>">
							<div class="card-body <?php if (isset($sveh_id) && $sveh_id == $rowgv['id']) { echo 'bg-light'; } ?>">
								<img src="<?php echo $rowgv['image']; ?>" width="100%"><br />
							</div>
						</a>
<?php
    }
}
?>
					</div>
		
					<!-- Main Race Dashboard -->
					<div class="col-md-10">
						<div class="row">
							<div class="col-md-6">
								<center>
									<div class="row">
										<div class="col-md-6">
											<a href="player.php?id=<?php echo $player_id; ?>" class="btn btn-sm btn-primary col-12">
												<img src="<?php echo $rowu['avatar']; ?>" width="12%">&nbsp; <?php echo $rowu['username']; ?>
											</a>
										</div>
										<div class="col-md-6">
											<h5><i class="fa fa-server"></i> Level: <span class="badge bg-primary"><?php echo $rowu['level']; ?></span></h5>
										</div>
									</div>
								</center><hr /><br />

<?php if (isset($_GET['vehicle_id']) && $countvpo > 0 && $countvpc > 0) { ?>
								<center><img src="<?php echo $rowvpo['image']; ?>" width="80%"></center><hr /><br />
			
								<div class="d-flex justify-content-between">
									<h6><i class="fa fa-bolt"></i> Speed</h6>
									<span><?php echo $rowvpc['speed']; ?> / 500</span>
								</div>
								<div class="progress mb-3">
									<div class="progress-bar progress-bar-striped bg-primary" style="width: <?php echo percent($rowvpc['speed'], 500); ?>%;"></div>
								</div><br />
				
								<div class="d-flex justify-content-between">
									<h6><i class="fa fa-tachometer-alt"></i> Acceleration</h6>
									<span><?php echo $rowvpc['acceleration']; ?> / 500</span>
								</div>
								<div class="progress mb-3">
									<div class="progress-bar progress-bar-striped bg-danger" style="width: <?php echo percent($rowvpc['acceleration'], 500); ?>%;"></div>
								</div><br />
				
								<div class="d-flex justify-content-between">
									<h6><i class="fa fa-snowflake"></i> Stability</h6>
									<span><?php echo $rowvpc['stability']; ?> / 500</span>
								</div>
								<div class="progress mb-3">
									<div class="progress-bar progress-bar-striped bg-warning" style="width: <?php echo percent($rowvpc['stability'], 500); ?>%;"></div>
								</div>
<?php } else { echo '<i class="fa fa-hand-o-up"></i> &nbsp;&nbsp;&nbsp;Select Vehicle'; } ?>
							</div>

							<div class="col-md-6">
<?php if ($countuo > 0 && $countuop > 0 && $countuov > 0) { ?>
								<center>
									<div class="row">
										<div class="col-md-6">
											<a href="player.php?id=<?php echo $rowuop['id']; ?>" class="btn btn-sm btn-primary col-12">
												<img src="<?php echo $rowuop['avatar']; ?>" width="12%">&nbsp; <?php echo $rowuop['username']; ?>
											</a>
										</div>
										<div class="col-md-6">
											<h5><i class="fa fa-server"></i> Level: <span class="badge bg-primary"><?php echo $rowuop['level']; ?></span></h5>
										</div>
									</div>
								</center><hr /><br />

								<center><img src="<?php echo $rowuov['image']; ?>" width="80%"></center><hr /><br />
			
								<div class="d-flex justify-content-between">
									<h6><i class="fa fa-child"></i> Speed</h6>
									<span><?php echo $rowuo['speed']; ?> / 500</span>
								</div>
								<div class="progress mb-3">
									<div class="progress-bar progress-bar-striped bg-primary" style="width: <?php echo percent($rowuo['speed'], 500); ?>%;"></div>
								</div><br>
				
								<div class="d-flex justify-content-between">
									<h6><i class="fa fa-tachometer-alt"></i> Acceleration</h6>
									<span><?php echo $rowuo['acceleration']; ?> / 500</span>
								</div>
								<div class="progress mb-3">
									<div class="progress-bar progress-bar-striped bg-danger" style="width: <?php echo percent($rowuo['acceleration'], 500); ?>%;"></div>
								</div><br>
				
								<div class="d-flex justify-content-between">
									<h6><i class="fa fa-snowflake"></i> Stability</h6>
									<span><?php echo $rowuo['stability']; ?> / 500</span>
								</div>
								<div class="progress mb-3">
									<div class="progress-bar progress-bar-striped bg-warning" style="width: <?php echo percent($rowuo['stability'], 500); ?>%;"></div>
								</div>
<?php } ?>
							</div>
						</div><br />

<?php if (isset($_GET['vehicle_id']) && $countvpo > 0 && $countvpc > 0 && $countuo > 0 && $countuop > 0 && $countuov > 0) { ?>
						<div class="col-md-12 card-body bg-light">
							<div class="row">
								<div class="col-md-4">
									<h5><i class="fa fa-cube fa-fw"></i> Chance to win:</h5>
								</div>
								<div class="col-md-8">
									<h4>
<?php
if ($winchance == 1) {
    echo '<span class="badge bg-danger">Little</span> &nbsp;&nbsp;/&nbsp;&nbsp; <span class="badge bg-secondary">Average</span> &nbsp;&nbsp;/&nbsp;&nbsp; <span class="badge bg-secondary">Big</span>';
} elseif ($winchance == 2) {
    echo '<span class="badge bg-secondary">Little</span> &nbsp;&nbsp;/&nbsp;&nbsp; <span class="badge bg-warning text-dark">Average</span> &nbsp;&nbsp;/&nbsp;&nbsp; <span class="badge bg-secondary">Big</span>';
} else {
    echo '<span class="badge bg-secondary">Little</span> &nbsp;&nbsp;/&nbsp;&nbsp; <span class="badge bg-secondary">Average</span> &nbsp;&nbsp;/&nbsp;&nbsp; <span class="badge bg-success">Big</span>';
}
?>
									</h4>
								</div>
							</div>
						</div><br />
			
						<div class="card-body bg-light">
							<center>
								<div class="row">
									<div class="col-md-6">
<?php
    if ($rowu['energy'] < 10 || $rowu['health'] < 10 || $countuo <= 0 || $countpac > 0 || $countpof >= 3) {
        echo '<button class="btn btn-danger btn-md col-12" disabled><em class="fa fa-fw fa-flag-checkered"></em> Race</button>';
        if ($countpof >= 3) {
            echo '<small class="text-danger d-block mt-1"><i class="fa fa-exclamation-circle"></i> Raced 3 times today vs this opponent</small>';
        }
    } else {
        echo '<a href="#/" class="btn btn-success btn-md col-12" onclick="countdownaction();"><i class="fa fa-flag-checkered"></i> Race</a>';
    }
?>
									</div>
									<div class="col-md-6">
									    <a href="races.php?vehicle_id=<?php echo @$_GET['vehicle_id']; ?>" class="btn btn-primary btn-md col-12"><i class="fa fa-arrow-circle-right"></i> Find Another</a>
									</div>
								</div>
							</center>
						</div>
<?php } ?>
					</div>
				</div>
			</div>

			<!-- Result Alert Container (Moved Below Action Block) -->
			<div class="row justify-content-center mt-3">
				<div class="col-md-8">
					<div id="race-result-container">
						<?php
						if (isset($_GET['oppveh_id']) && isset($_GET['animated'])) {
							if ($countpof > 2) {
								echo '<div class="alert alert-danger text-center"><strong><i class="fa fa-exclamation-circle"></i> You can\'t race against this player more than three times for today.</strong></div>';
							} elseif ($winner_id == $player_id) {
								echo '<div class="alert alert-success text-center"><strong><i class="fa fa-trophy"></i> You won the race! <br />Reward: <span class="badge bg-success">$ '. $win_money. '</span> and <span class="badge bg-warning text-dark">'. $win_gold .' Gold</span></strong></div>';
							} else {
								echo '<div class="alert alert-danger text-center"><strong><i class="fa fa-trophy"></i> You lost the race.</strong></div>';
							}
						}
						?>
					</div>
				</div>
			</div>

		</div>
	</div>
</div>

<!-- Interactive Race Track Modal -->
<div id="action-modal" class="modal fade" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content racetrack-box text-white">
            <div class="modal-header border-0">
                <h5 class="modal-title w-100 text-center text-warning fw-bold"><i class="fa fa-flag-checkered"></i> STREET DRAG RACE TRACK</h5>
            </div>
            <div class="modal-body text-center">
                <div class="finish-line"></div>

                <!-- Player Lane -->
                <div class="track-lane">
                    <img src="<?php echo isset($rowvpo['image']) ? $rowvpo['image'] : ''; ?>" class="racer-car" id="car-player" style="left: 5%;">
                </div>

                <!-- Opponent Lane -->
                <div class="track-lane">
                    <img src="<?php echo isset($rowuov['image']) ? $rowuov['image'] : ''; ?>" class="racer-car" id="car-opponent" style="left: 5%;">
                </div>

                <div class="mt-3">
                    <h2 id="count_num" class="display-5 text-warning fw-bold">3</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function playEngineAudio() {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(80, ctx.currentTime);
        osc.frequency.linearRampToValueAtTime(300, ctx.currentTime + 0.3);
        gain.gain.setValueAtTime(0.2, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);
        osc.start();
        osc.stop(ctx.currentTime + 0.3);
    } catch (e) {}
}

function countdownaction() {
    $("#action-modal").modal('show');
    let countdown = 3;
    const countElement = $("#count_num");

    // Pass PHP outcome status to JS or simulate based on backend calculation
    <?php
    $is_winner = (isset($winner_id) && $winner_id == $player_id) ? 'true' : 'false';
    ?>
    const playerWins = <?php echo $is_winner; ?>;

    const timer = setInterval(function() {
        countdown--;
        if (countdown > 0) {
            countElement.text(countdown);
            playEngineAudio();
        } else if (countdown === 0) {
            countElement.text("GO! 🚀");
            playEngineAudio();

            // Dynamic positioning based strictly on backend winner state
            if (playerWins) {
                // Player crosses finish line first, opponent stays behind
                $("#car-player").css('left', '82%');
                $("#car-opponent").css('left', '65%');
            } else {
                // Opponent crosses finish line first, player stays behind
                $("#car-player").css('left', '65%');
                $("#car-opponent").css('left', '82%');
            }

            setTimeout(function() {
                window.location = "?vehicle_id=<?php echo '' . @$_GET['vehicle_id'] . '&oppveh_id=' . (isset($rowuo['id']) ? $rowuo['id'] : '') . ''; ?>&animated=1";
            }, 2000);

            clearInterval(timer);
        }
    }, 1000);
}

<?php if (isset($_GET['animated'])) { ?>
$(document).ready(function() {
    $('html, body').animate({
        scrollTop: $('#race-result-container').offset().top - 120
    }, 500);
    $('#race-result-container').hide().fadeIn(800);
});
<?php } ?>
</script>

<?php
footer();
?>