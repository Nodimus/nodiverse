<?php
require "core.php";
head();

$player_id    = $rowu['id'];
$uname        = $rowu['username'];
$message      = "";
$message_type = "";
$date         = date('d F Y');
$time         = date('H:i');

// Define max members per crew limit
define('MAX_CREW_MEMBERS', 20);

// Helper function to calculate EXP needed for crew level up
function getRequiredCrewExp($level) {
    return $level * 1000;
}

// -------------------------------------------------------------
// ACTION HANDLERS WITH TRANSACTION SAFETY
// -------------------------------------------------------------

// 1. Create a New Crew
if (isset($_POST['create_crew'])) {
    $crew_name = trim($_POST['crew_name']);
    $creation_cost = 10000;

    if ($rowu['crew_id'] > 0) {
        $message = "You are already a member of a crew!";
        $message_type = "danger";
    } elseif (empty($crew_name)) {
        $message = "Please enter a valid crew name.";
        $message_type = "danger";
    } elseif ($rowu['money'] < $creation_cost) {
        $message = "Creating a crew costs $" . number_format($creation_cost) . ". You don't have enough cash!";
        $message_type = "danger";
    } else {
        $stmt_check = $mysqli->prepare("SELECT id FROM `crews` WHERE name = ? LIMIT 1");
        $stmt_check->bind_param("s", $crew_name);
        $stmt_check->execute();
        $res_check = $stmt_check->get_result();

        if ($res_check->num_rows > 0) {
            $message = "A crew with that name already exists!";
            $message_type = "danger";
        } else {
            mysqli_begin_transaction($mysqli);
            try {
                $stmt_money = $mysqli->prepare("UPDATE `players` SET money = money - ? WHERE id = ? AND money >= ?");
                $stmt_money->bind_param("iii", $creation_cost, $player_id, $creation_cost);
                $stmt_money->execute();

                $stmt_crew = $mysqli->prepare("INSERT INTO `crews` (name, leader_id, bank, exp, level, created_at) VALUES (?, ?, 0, 0, 1, ?)");
                $stmt_crew->bind_param("sis", $crew_name, $player_id, $date);
                $stmt_crew->execute();
                $new_crew_id = $mysqli->insert_id;

                $stmt_update_player = $mysqli->prepare("UPDATE `players` SET crew_id = ? WHERE id = ?");
                $stmt_update_player->bind_param("ii", $new_crew_id, $player_id);
                $stmt_update_player->execute();

                mysqli_commit($mysqli);
                $rowu['money'] -= $creation_cost;
                $rowu['crew_id'] = $new_crew_id;

                $message = "Crew <strong>" . htmlspecialchars($crew_name) . "</strong> has been successfully established!";
                $message_type = "success";
            } catch (Exception $e) {
                mysqli_rollback($mysqli);
                $message = "Error establishing crew. Please try again.";
                $message_type = "danger";
            }
        }
    }
}

// 2. Join a Crew
if (isset($_POST['join_crew'])) {
    $target_crew_id = (int)$_POST['crew_id'];

    if ($rowu['crew_id'] > 0) {
        $message = "You must leave your current crew before joining another.";
        $message_type = "danger";
    } else {
        $stmt_crew = $mysqli->prepare("SELECT id, name FROM `crews` WHERE id = ? LIMIT 1");
        $stmt_crew->bind_param("i", $target_crew_id);
        $stmt_crew->execute();
        $crew_res = $stmt_crew->get_result();

        if ($crew_res->num_rows > 0) {
            $crew_data = $crew_res->fetch_assoc();
            
            // Check current member count against limit
            $stmt_count = $mysqli->prepare("SELECT COUNT(id) as total FROM `players` WHERE crew_id = ?");
            $stmt_count->bind_param("i", $target_crew_id);
            $stmt_count->execute();
            $count_data = $stmt_count->get_result()->fetch_assoc();

            if ($count_data['total'] >= MAX_CREW_MEMBERS) {
                $message = "This crew is full! Maximum limit is " . MAX_CREW_MEMBERS . " members.";
                $message_type = "danger";
            } else {
                $stmt_join = $mysqli->prepare("UPDATE `players` SET crew_id = ? WHERE id = ?");
                $stmt_join->bind_param("ii", $target_crew_id, $player_id);
                $stmt_join->execute();
                
                $join_log_text = " joined the crew.";
                $stmt_join_log = $mysqli->prepare("INSERT INTO `crew_messages` (crew_id, player_id, username, message, date, time) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt_join_log->bind_param("iissss", $target_crew_id, $player_id, $uname, $join_log_text, $date, $time);
                $stmt_join_log->execute();
                
                $rowu['crew_id'] = $target_crew_id;
                $message = "You have successfully joined <strong>" . htmlspecialchars($crew_data['name']) . "</strong>!";
                $message_type = "success";
            }
        } else {
            $message = "Invalid crew selected.";
            $message_type = "danger";
        }
    }
}

// 3. Leave Crew or Close if Leader
if (isset($_POST['leave_crew'])) {
    $current_crew_id = $rowu['crew_id'];
    $stmt_c = $mysqli->prepare("SELECT leader_id FROM `crews` WHERE id = ? LIMIT 1");
    $stmt_c->bind_param("i", $current_crew_id);
    $stmt_c->execute();
    $crew_data = $stmt_c->get_result()->fetch_assoc();

    if ($crew_data && $crew_data['leader_id'] == $player_id) {
        mysqli_begin_transaction($mysqli);
        try {
            $mysqli->query("DELETE FROM `crews` WHERE id = $current_crew_id");
            $mysqli->query("DELETE FROM `crew_messages` WHERE crew_id = $current_crew_id");
            $mysqli->query("UPDATE `players` SET crew_id = 0 WHERE crew_id = $current_crew_id");
            mysqli_commit($mysqli);

            $rowu['crew_id'] = 0;
            $message = "Crew closed successfully.";
            $message_type = "info";
        } catch (Exception $e) {
            mysqli_rollback($mysqli);
            $message = "Error disbanding crew.";
            $message_type = "danger";
        }
    } else {
        $leave_log_text = " left the crew.";
        $stmt_leave_log = $mysqli->prepare("INSERT INTO `crew_messages` (crew_id, player_id, username, message, date, time) VALUES (?, ?, ?, ?, ?, ?)");
        $current_crew_id_val = (int)$current_crew_id;
        $stmt_leave_log->bind_param("iissss", $current_crew_id_val, $player_id, $uname, $leave_log_text, $date, $time);
        $stmt_leave_log->execute();
		
		$stmt_leave = $mysqli->prepare("UPDATE `players` SET crew_id = 0 WHERE id = ?");
        $stmt_leave->bind_param("i", $player_id);
        $stmt_leave->execute();
        $rowu['crew_id'] = 0;
        $message = "You have left the crew.";
        $message_type = "info";
    }
}

// 4. Deposit Cash to Crew Vault (With Automated Message Board Logging)
if (isset($_POST['deposit_vault']) && $rowu['crew_id'] > 0) {
    $deposit_amount = (int)$_POST['deposit_amount'];
    $my_crew_id = $rowu['crew_id'];
    $earned_exp = (int)($deposit_amount / 10);
	$earned_respect = (int)($deposit_amount / 100);

    if ($deposit_amount <= 0 || $rowu['money'] < $deposit_amount) {
        $message = "Invalid deposit amount or insufficient cash!";
        $message_type = "danger";
    } else {
        mysqli_begin_transaction($mysqli);
        try {
            $stmt_m = $mysqli->prepare("UPDATE `players` SET money = money - ?, respect = respect + ? WHERE id = ? AND money >= ?");
            $stmt_m->bind_param("iiii", $deposit_amount, $earned_respect, $player_id, $deposit_amount);
            $stmt_m->execute();

            $stmt_c = $mysqli->prepare("UPDATE `crews` SET bank = bank + ?, exp = exp + ? WHERE id = ?");
            $stmt_c->bind_param("iii", $deposit_amount, $earned_exp, $my_crew_id);
            $stmt_c->execute();

            // Log deposit as a message in the crew board
            $log_text = " deposited <strong>$" . number_format($deposit_amount) . "</strong> into the crew vault. (+" . number_format($earned_exp) . " EXP, +" . number_format($earned_respect) . " Respect)";
            $stmt_log = $mysqli->prepare("INSERT INTO `crew_messages` (crew_id, player_id, username, message, date, time) VALUES (?, ?, ?, ?, ?, ?)");
            $c_id = (int)$my_crew_id;
            $p_id = (int)$player_id;
            $stmt_log->bind_param("iissss", $c_id, $p_id, $uname, $log_text, $date, $time);
            $stmt_log->execute();

            mysqli_commit($mysqli);
            $rowu['money'] -= $deposit_amount;

            $message = "Successfully deposited $" . number_format($deposit_amount) . " into the Crew Vault! (+ " . number_format($earned_exp) . " EXP, + " . number_format($earned_respect) . " Respect)";
            $message_type = "success";
        } catch (Exception $e) {
            mysqli_rollback($mysqli);
            $message = "Deposit failed due to a system error.";
            $message_type = "danger";
        }
    }
}

// 5. Post Chat / Bulletin Message
if (isset($_POST['post_crew_chat']) && $rowu['crew_id'] > 0) {
    $chat_msg = trim($_POST['chat_message']);
    $my_crew_id = (int)$rowu['crew_id'];
    $p_id = (int)$player_id;

    if (!empty($chat_msg)) {
        $stmt_chat = $mysqli->prepare("INSERT INTO `crew_messages` (crew_id, player_id, username, message, date, time) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt_chat->bind_param("iissss", $my_crew_id, $p_id, $uname, $chat_msg, $date, $time);
        $stmt_chat->execute();
        $message = "Message posted";
        $message_type = "success";
    }
}

if (isset($_GET['delcrewchat_id'])) {
    $id = (int) $_GET["delcrewchat_id"];
    
    // Fetch the message and the crew information associated with it
    $querychd = mysqli_query($mysqli, "SELECT cm.*, c.leader_id FROM `crew_messages` cm JOIN `crews` c ON cm.crew_id = c.id WHERE cm.id = '$id'");
    $rowchd = mysqli_fetch_assoc($querychd);
    
    if ($rowchd) {
        $author_id = $rowchd['player_id'];
        $crew_leader_id = $rowchd['leader_id'];
        $countchd = mysqli_num_rows($querychd);
        
        // Allow deletion if: User is author, User is Admin, or User is the Crew Leader
        if ($countchd > 0 && ($rowu['id'] == $author_id || $rowu['role'] == 'Admin' || $rowu['id'] == $crew_leader_id)) {
            $query = mysqli_query($mysqli, "DELETE FROM `crew_messages` WHERE id='$id'");
        }
    }
}

// 6. Upgrade Perks (Leader Only)
if (isset($_POST['upgrade_perk']) && $rowu['crew_id'] > 0) {
    $my_crew_id = $rowu['crew_id'];
    $perk_type  = $_POST['perk_type'];

    $stmt_c = $mysqli->prepare("SELECT * FROM `crews` WHERE id = ? LIMIT 1");
    $stmt_c->bind_param("i", $my_crew_id);
    $stmt_c->execute();
    $c_data = $stmt_c->get_result()->fetch_assoc();

    if ($c_data['leader_id'] != $player_id) {
        $message = "Only the Crew Leader can upgrade perks!";
        $message_type = "danger";
    } else {
        if ($perk_type == 'defense') {
            $cost = ($c_data['defense_perk'] + 1) * 5000;
            if ($c_data['bank'] >= $cost) {
                $new_defense_level = $c_data['defense_perk'] + 1;
                
                mysqli_begin_transaction($mysqli);
                try {
                    $mysqli->query("UPDATE `crews` SET bank = bank - $cost, defense_perk = $new_defense_level WHERE id = $my_crew_id");
                    
                    // Log defense upgrade message to crew board
                    $upgrade_log_text = " upgraded the crew's Raid Defense to <strong>Level " . $new_defense_level . "</strong> for $" . number_format($cost) . " from the vault.";
                    $stmt_ulog = $mysqli->prepare("INSERT INTO `crew_messages` (crew_id, player_id, username, message, date, time) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt_ulog->bind_param("iissss", $my_crew_id, $player_id, $uname, $upgrade_log_text, $date, $time);
                    $stmt_ulog->execute();

                    mysqli_commit($mysqli);
                    $message = "Defense upgraded to Level " . $new_defense_level . "!";
                    $message_type = "success";
                } catch (Exception $e) {
                    mysqli_rollback($mysqli);
                    $message = "Error upgrading defense perk.";
                    $message_type = "danger";
                }
            } else {
                $message = "Insufficient funds in Crew Vault! Required: $" . number_format($cost);
                $message_type = "danger";
            }
        }
    }
}

// Kick Member from Crew (Leader Only)
if (isset($_POST['kick_member']) && $rowu['crew_id'] > 0) {
    $target_member_id = (int)$_POST['member_id'];
    $my_crew_id       = $rowu['crew_id'];

    $stmt_c = $mysqli->prepare("SELECT leader_id, name FROM `crews` WHERE id = ? LIMIT 1");
    $stmt_c->bind_param("i", $my_crew_id);
    $stmt_c->execute();
    $crew_data = $stmt_c->get_result()->fetch_assoc();

    if (!$crew_data || $crew_data['leader_id'] != $player_id) {
        $message = "Only the Crew Leader can kick members!";
        $message_type = "danger";
    } elseif ($target_member_id == $player_id) {
        $message = "You cannot kick yourself! Use 'Close Crew' or 'Leave Crew' instead.";
        $message_type = "danger";
    } else {
        // Fetch target member username
        $stmt_m = $mysqli->prepare("SELECT username, crew_id FROM `players` WHERE id = ? LIMIT 1");
        $stmt_m->bind_param("i", $target_member_id);
        $stmt_m->execute();
        $target_mem = $stmt_m->get_result()->fetch_assoc();

        if ($target_mem && $target_mem['crew_id'] == $my_crew_id) {
            mysqli_begin_transaction($mysqli);
            try {
                $stmt_kick = $mysqli->prepare("UPDATE `players` SET crew_id = 0 WHERE id = ?");
                $stmt_kick->bind_param("i", $target_member_id);
                $stmt_kick->execute();

                $kick_log_text = " was kicked from the crew by the leader.";
                $stmt_k_log = $mysqli->prepare("INSERT INTO `crew_messages` (crew_id, player_id, username, message, date, time) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt_k_log->bind_param("iissss", $my_crew_id, $target_member_id, $target_mem['username'], $kick_log_text, $date, $time);
                $stmt_k_log->execute();

                mysqli_commit($mysqli);
                $message = "Successfully kicked <strong>" . htmlspecialchars($target_mem['username']) . "</strong> from the crew.";
                $message_type = "success";
            } catch (Exception $e) {
                mysqli_rollback($mysqli);
                $message = "Error kicking member from crew.";
                $message_type = "danger";
            }
        } else {
            $message = "Invalid member selected.";
            $message_type = "danger";
        }
    }
}

// 7. Crew War Attack
if (isset($_POST['attack_crew']) && $rowu['crew_id'] > 0) {
    $target_crew_id = (int)$_POST['target_crew_id'];
    $my_crew_id     = $rowu['crew_id'];

    $my_c = $mysqli->query("SELECT * FROM `crews` WHERE id = $my_crew_id LIMIT 1")->fetch_assoc();

    if (!$my_c || $my_c['leader_id'] != $player_id) {
        $message = "Only the Crew Leader can launch raids against rival crews!";
        $message_type = "danger";
    } elseif ($target_crew_id == $my_crew_id) {
        $message = "You cannot attack your own crew!";
        $message_type = "danger";
    } else {
        $my_c = $mysqli->query("SELECT * FROM `crews` WHERE id = $my_crew_id LIMIT 1")->fetch_assoc();
        $op_c = $mysqli->query("SELECT * FROM `crews` WHERE id = $target_crew_id LIMIT 1")->fetch_assoc();

        if (!$op_c) {
            $message = "Target crew not found.";
            $message_type = "danger";
        } else {
            $my_power = ($my_c['level'] * 50);
            $op_power = ($op_c['level'] * 50) + ($op_c['defense_perk'] * 30);

            $my_roll = $my_power + mt_rand(10, 100);
            $op_roll = $op_power + mt_rand(10, 100);

            if ($my_roll > $op_roll) {
                $stolen = (int)($op_c['bank'] * 0.10);
                mysqli_begin_transaction($mysqli);
                try {
                    if ($stolen > 0) {
                        $mysqli->query("UPDATE `crews` SET bank = bank - $stolen WHERE id = $target_crew_id");
                    }
                    $mysqli->query("UPDATE `crews` SET bank = bank + $stolen, exp = exp + 500 WHERE id = $my_crew_id");
                    $stmt_war = $mysqli->prepare("INSERT INTO `crew_wars` (attacker_crew_id, defender_crew_id, winner_crew_id, stolen_cash, date, time) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt_war->bind_param("iiiiss", $my_crew_id, $target_crew_id, $my_crew_id, $stolen, $date, $time);
                    $stmt_war->execute();

					// Log war victory message to attacker crew message board
                    $attacker_log = "Raided rival crew <strong>" . htmlspecialchars($op_c['name']) . "</strong> and successfully stole <strong>$" . number_format($stolen) . "</strong> from their vault!";
                    $stmt_alog = $mysqli->prepare("INSERT INTO `crew_messages` (crew_id, player_id, username, message, date, time) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt_alog->bind_param("iissss", $my_crew_id, $player_id, $uname, $attacker_log, $date, $time);
                    $stmt_alog->execute();

                    // Log war defeat message to defender crew message board
                    $defender_log = "Your crew vault was raided by <strong>" . htmlspecialchars($my_c['name']) . "</strong>! Lost <strong>$" . number_format($stolen) . "</strong>.";
                    $stmt_dlog = $mysqli->prepare("INSERT INTO `crew_messages` (crew_id, player_id, username, message, date, time) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt_dlog->bind_param("iissss", $target_crew_id, $player_id, $uname, $defender_log, $date, $time);
                    $stmt_dlog->execute();

                    mysqli_commit($mysqli);
                    $message = "<strong>WAR VICTORY!</strong> Your crew raided <strong>" . htmlspecialchars($op_c['name']) . "</strong> and stole $" . number_format($stolen) . " from their vault!";
                    $message_type = "success";
                } catch (Exception $e) {
                    mysqli_rollback($mysqli);
                    $message = "War action encountered an error.";
                    $message_type = "danger";
                }
			} else {
                // Penalty: Raiding crew loses 5% of their vault cash on a failed raid (minimum $0)
                $penalty_loss = (int)($my_c['bank'] * 0.05);

                mysqli_begin_transaction($mysqli);
                try {
                    if ($penalty_loss > 0) {
                        // Deduct from attacker crew and give to defender crew
                        $mysqli->query("UPDATE `crews` SET bank = bank - $penalty_loss WHERE id = $my_crew_id");
                        $mysqli->query("UPDATE `crews` SET bank = bank + $penalty_loss WHERE id = $target_crew_id");
                    }

                    $stmt_war = $mysqli->prepare("INSERT INTO `crew_wars` (attacker_crew_id, defender_crew_id, winner_crew_id, stolen_cash, date, time) VALUES (?, ?, ?, 0, ?, ?)");
                    $stmt_war->bind_param("iiiss", $my_crew_id, $target_crew_id, $target_crew_id, $date, $time);
                    $stmt_war->execute();

                    // Log failed attack message to attacker crew message board with the penalty loss
                    $attacker_fail_log = "Attempted to raid <strong>" . htmlspecialchars($op_c['name']) . "</strong>, but the raid failed miserably! Lost <strong>$" . number_format($penalty_loss) . "</strong> from the vault.";
                    $stmt_alog = $mysqli->prepare("INSERT INTO `crew_messages` (crew_id, player_id, username, message, date, time) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt_alog->bind_param("iissss", $my_crew_id, $player_id, $uname, $attacker_fail_log, $date, $time);
                    $stmt_alog->execute();

                    // Log successful defense and gain to defender crew message board
                    $defender_win_log = "Successfully repelled a raid attack from <strong>" . htmlspecialchars($my_c['name']) . "</strong> and seized <strong>$" . number_format($penalty_loss) . "</strong> from their failed raid!";
                    $stmt_dlog = $mysqli->prepare("INSERT INTO `crew_messages` (crew_id, player_id, username, message, date, time) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt_dlog->bind_param("iissss", $target_crew_id, $player_id, $uname, $defender_win_log, $date, $time);
                    $stmt_dlog->execute();

                    mysqli_commit($mysqli);
                } catch (Exception $e) {
                    mysqli_rollback($mysqli);
                }

                $message = "<strong>WAR DEFEAT!</strong> Your raid against <strong>" . htmlspecialchars($op_c['name']) . "</strong> failed and you lost $" . number_format($penalty_loss) . " from your vault!";
                $message_type = "danger";
            }
        }
    }
}

// Check for automatic Level Up loop
if ($rowu['crew_id'] > 0) {
    $my_crew_id = $rowu['crew_id'];
    $check_c = $mysqli->query("SELECT * FROM `crews` WHERE id = $my_crew_id LIMIT 1")->fetch_assoc();
    if ($check_c) {
        while ($check_c['exp'] >= getRequiredCrewExp($check_c['level'])) {
            $req_exp = getRequiredCrewExp($check_c['level']);
            $check_c['exp'] -= $req_exp;
            $check_c['level'] += 1;
            $mysqli->query("UPDATE `crews` SET level = {$check_c['level']}, exp = {$check_c['exp']} WHERE id = $my_crew_id");
        }
    }
}
?>

<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-11">

            <!-- Header Banner -->
            <div class="card bg-dark text-white shadow-sm mb-4">
                <div class="card-body text-center py-4">
                    <h2 class="mb-1"><i class="fas fa-users-cog text-warning"></i> Crews</h2>
                    <p class="text-white mb-0">Team up, wage crew wars, pool vault resources and dominate the city</p>
                </div>
            </div>

            <?php if (!empty($message)) { ?>
                <div class="alert alert-<?php echo $message_type; ?> text-center shadow-sm">
                    <?php echo $message; ?>
                </div>
            <?php } ?>

            <?php if ($rowu['crew_id'] == 0) { ?>
                <!-- VIEW 1: NO CREW (CREATE OR JOIN) -->
                <div class="row">
                    <div class="col-md-4 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-plus-circle me-1"></i> Create new crew</h5>
                            </div>
                            <div class="card-body">
                                <p class="text-muted">Start your own crime family</p>
                                <form method="post">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Crew Name:</label>
                                        <input type="text" name="crew_name" class="form-control" maxlength="50" placeholder="e.g. Virtual City Cartel" required>
                                    </div>
                                    <div class="alert alert-info py-2">
                                        <i class="fas fa-info-circle me-1"></i> Formation Fee: <strong>$10,000</strong>
                                    </div>
                                    <button type="submit" name="create_crew" class="btn btn-success w-100 btn-md shadow-sm">
                                        <i class="fas fa-flag"></i> Establish
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-8 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-secondary text-white">
                                <h5 class="mb-0"><i class="fas fa-list-ol me-1"></i> Crews List</h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table id="dt-crews-list" class="table table-hover table-striped align-middle mb-0">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>Crew Name</th>
                                                <th>Leader</th>
                                                <th>Level</th>
                                                <th>Members</th>
                                                <th>Defense</th>
                                                <th>Vault</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $all_crews = $mysqli->query("
                                                SELECT c.*, 
                                                       (SELECT COUNT(id) FROM `players` WHERE crew_id = c.id) as total_members,
                                                       p.username as leader_name 
                                                FROM `crews` c 
                                                LEFT JOIN `players` p ON c.leader_id = p.id 
                                                ORDER BY c.level DESC, c.exp DESC
                                            ");
                                            if ($all_crews && $all_crews->num_rows > 0) {
                                                while ($cr = $all_crews->fetch_assoc()) {
                                                    $leader_display = $cr['leader_name'] ? "<a href='player.php?id=" . (int)$cr['leader_id'] . "'>" . htmlspecialchars($cr['leader_name']) . "</a>" : "Unknown";

                                                    echo "<tr>
                                                        <td class='fw-bold text-primary'><i class='fas fa-shield-alt me-1'></i> " . htmlspecialchars($cr['name']) . "</td>
                                                        <td><small>{$leader_display}</small></td>
                                                        <td><span class='badge bg-warning text-dark'>" . (int)$cr['level'] . "</span></td>
                                                        <td><span class='badge bg-info'>" . (int)$cr['total_members'] . " / " . MAX_CREW_MEMBERS . "</span></td>
                                                        <td><span class='badge bg-secondary'>Lvl " . (int)$cr['defense_perk'] . "</span></td>
                                                        <td class='fw-semibold text-success'>$" . number_format($cr['bank']) . "</td>
                                                        <td>
                                                            <form method='post' class='d-inline'>
                                                                <input type='hidden' name='crew_id' value='" . (int)$cr['id'] . "'>
                                                                <button type='submit' name='join_crew' class='btn btn-sm btn-outline-success'>
                                                                    <i class='fas fa-user-plus me-1'></i> Join
                                                                </button>
                                                            </form>
                                                        </td>
                                                    </tr>";
                                                }
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            <?php } else { 
                $my_crew_id = (int)$rowu['crew_id'];
                $stmt_mc = $mysqli->prepare("SELECT * FROM `crews` WHERE id = ? LIMIT 1");
                $stmt_mc->bind_param("i", $my_crew_id);
                $stmt_mc->execute();
                $my_crew = $stmt_mc->get_result()->fetch_assoc();

                if (!$my_crew) {
                    $mysqli->query("UPDATE `players` SET crew_id = 0 WHERE id = $player_id");
                    echo '<script>window.location.reload();</script>';
                    exit;
                }

                $stmt_l = $mysqli->prepare("SELECT username FROM `players` WHERE id = ? LIMIT 1");
                $stmt_l->bind_param("i", $my_crew['leader_id']);
                $stmt_l->execute();
                $leader_name = $stmt_l->get_result()->fetch_assoc()['username'] ?? 'Unknown';
            ?>
                <!-- VIEW 2: ACTIVE CREW DASHBOARD -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card shadow-sm border-start border-warning border-4">
                            <div class="card-body bg-light">
                                <h6 class="text-muted text-uppercase fw-bold mb-1">Crew</h6>
                                <h4 class="fw-bold text-primary mb-0"><i class="fas fa-shield-alt me-2"></i><?php echo htmlspecialchars($my_crew['name']); ?></h4>
                                <small class="text-muted">Leader: <strong><a href="player.php?id=<?php echo (int)$my_crew['leader_id']; ?>"><?php echo htmlspecialchars($leader_name); ?></a></strong></small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card shadow-sm border-start border-success border-4">
                            <div class="card-body bg-light">
                                <h6 class="text-muted text-uppercase fw-bold mb-1">Crew Vault</h6>
                                <h4 class="fw-bold text-success mb-0">$<?php echo number_format($my_crew['bank']); ?></h4>
                                <small class="text-muted">Money of the crew</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card shadow-sm border-start border-info border-4">
                            <div class="card-body bg-light">
                                <h6 class="text-muted text-uppercase fw-bold mb-1">Crew Level</h6>
                                <h4 class="fw-bold text-info mb-0">Level <?php echo (int)$my_crew['level']; ?></h4>
                                <small class="text-muted">EXP: <?php echo number_format($my_crew['exp']); ?> / <?php echo number_format(getRequiredCrewExp($my_crew['level'])); ?></small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabs Navigation -->
                <ul class="nav nav-pills nav-justified mb-3 shadow-sm bg-white p-2 rounded" id="crewTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button" role="tab"><i class="fas fa-home me-1"></i> Crew Dashboard</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="wars-tab" data-bs-toggle="tab" data-bs-target="#wars" type="button" role="tab"><i class="fas fa-skull me-1"></i> Crew Wars</button>
                    </li>
                </ul>

                <div class="tab-content" id="crewTabsContent">
                    
                    <!-- TAB 1: Crew -->
                    <div class="tab-pane fade show active" id="overview" role="tabpanel" aria-labelledby="overview-tab">
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <div class="card shadow-sm">
                                    <?php
									// Fetch current member count for the active crew
									$stmt_count_hdr = $mysqli->prepare("SELECT COUNT(id) as total FROM `players` WHERE crew_id = ?");
									$stmt_count_hdr->bind_param("i", $my_crew_id);
									$stmt_count_hdr->execute();
									$current_count_hdr = $stmt_count_hdr->get_result()->fetch_assoc()['total'];
									?>
									<div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
										<h6 class="mb-0">
											<i class="fas fa-users me-2"></i> Crew Members 
											<span class="badge bg-info ms-2"><?php echo (int)$current_count_hdr; ?> / <?php echo MAX_CREW_MEMBERS; ?></span>
										</h6>
									</div>
                                    <div class="card-body p-0">
                                        <div class="table-responsive">
                                            <table class="table table-hover align-middle mb-0">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Player</th>
                                                        <th>Role</th>
                                                        <th>Level</th>
                                                        <th>Respect</th>
														<th>Money</th>
														<th>Gold</th>
														<th>Donated Money</th>
														<?php if ($my_crew['leader_id'] == $player_id) { ?>
                                                            <th>Action</th>
                                                        <?php } ?>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    $stmt_mem = $mysqli->prepare("SELECT * FROM `players` WHERE crew_id = ? ORDER BY respect DESC");
                                                    $stmt_mem->bind_param("i", $my_crew_id);
                                                    $stmt_mem->execute();
                                                    $members_res = $stmt_mem->get_result();

                                                    while ($mem = $members_res->fetch_assoc()) {
                                                        $member_id = (int)$mem['id'];
                                                        
                                                        // Calculate total money donated using SQL & string extraction
                                                        $stmt_don = $mysqli->prepare("SELECT message FROM `crew_messages` WHERE crew_id = ? AND player_id = ? AND message LIKE '%deposited%'");
                                                        $stmt_don->bind_param("ii", $my_crew_id, $member_id);
                                                        $stmt_don->execute();
                                                        $don_res = $stmt_don->get_result();
                                                        
                                                        $total_donated = 0;
                                                        while ($d_row = $don_res->fetch_assoc()) {
                                                            $msg = $d_row['message'];
                                                            $pos = strpos($msg, '$');
                                                            if ($pos !== false) {
                                                                $sub = substr($msg, $pos + 1);
                                                                $end_pos = strpos($sub, '</strong>');
                                                                if ($end_pos !== false) {
                                                                    $amount_str = substr($sub, 0, $end_pos);
                                                                    $total_donated += (int)str_replace(',', '', $amount_str);
                                                                }
                                                            }
                                                        }
														
														// Kick action button (Visible only to the leader for other members)
                                                        $action_td = "";
                                                        if ($my_crew['leader_id'] == $player_id) {
                                                            if ($mem['id'] != $player_id) {
                                                                $action_btn = "<form method='post' class='d-inline' onsubmit=\"return confirm('Are you sure you want to kick " . htmlspecialchars($mem['username']) . " from the crew?');\">
                                                                    <input type='hidden' name='member_id' value='" . (int)$mem['id'] . "'>
                                                                    <button type='submit' name='kick_member' class='btn btn-sm btn-outline-danger'>
                                                                        <i class='fas fa-user-times me-1'></i> Kick
                                                                    </button>
                                                                </form>";
                                                            } else {
                                                                $action_btn = "-";
                                                            }
                                                            $action_td = "<td>{$action_btn}</td>";
                                                        }
														
														$role_badge = ($mem['id'] == $my_crew['leader_id']) ? "<span class='badge bg-danger'><i class='fas fa-crown me-1'></i> Leader</span>" : "<span class='badge bg-secondary'>Member</span>";
                                                        echo "<tr>
                                                            <td><strong><a href='player.php?id=" . (int)$mem['id'] . "'>" . htmlspecialchars($mem['username']) . "</a></strong></td>
															<td>{$role_badge}</td>
                                                            <td><span class='badge bg-primary'>" . (int)$mem['level'] . "</span></td>
                                                            <td><i class='fas fa-star text-warning me-1'></i> " . number_format($mem['respect']) . "</td>
                                                            <td><i class='far fa-money-bill-alt text-success me-1'></i> " . number_format($mem['money']) . "</td>
                                                            <td><i class='fa fa-inbox text-warning me-1'></i> " . number_format($mem['gold']) . "</td>
															<td><i class='far fa-money-bill-alt text-success me-1'></i> " . number_format($total_donated) . "</td>
															{$action_td}
														</tr>";
                                                    }
                                                    ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
						</div>
						
						<div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="card shadow-sm mb-3">
                                    <div class="card-header bg-success text-white">
                                        <h6 class="mb-0"><i class="fas fa-vault me-1"></i> Donate to Crew Vault</h6>
                                    </div>
                                    <div class="card-body bg-light">
                                        <form method="post">
                                            <div class="mb-3">
                                                <label class="form-label">Donate Amount ($):</label>
                                                <input type="number" name="deposit_amount" class="form-control" min="1" max="<?php echo (int)$rowu['money']; ?>" value="1000" required>
                                            </div>
                                            <button type="submit" name="deposit_vault" class="btn btn-success w-100">
                                                <i class="fas fa-piggy-bank me-1"></i> Donate
                                            </button>
                                        </form>
                                    </div>
                                </div>
							</div>
                            <div class="col-md-4 mb-3">
                                <div class="card bg-light shadow-sm h-100">
                                    <div class="card-body text-center">
                                        <i class="fas fa-shield-alt fa-3x text-info mb-3"></i>
                                        <h5>Raid Defense</h5>
                                        <p class="text-muted">Protects vault cash during rival Crew War attacks by boosting defense power.</p>
                                        <h5 class="text-info mb-3">Defense Level: <?php echo (int)$my_crew['defense_perk']; ?></h5>
                                        
                                        <?php if ($my_crew['leader_id'] == $player_id) { 
                                            $next_cost = ($my_crew['defense_perk'] + 1) * 5000;
                                        ?>
                                            <form method="post">
                                                <input type="hidden" name="perk_type" value="defense">
                                                <button type="submit" name="upgrade_perk" class="btn btn-info text-white w-100">
                                                    Upgrade ($<?php echo number_format($next_cost); ?> from Vault)
                                                </button>
                                            </form>
                                        <?php } else { ?>
                                            <span class="badge bg-secondary">Only Crew Leader can upgrade</span>
                                        <?php } ?>
                                    </div>
                                </div>
                            </div>
							<div class="col-md-4 mb-3">
								<div class="card bg-light shadow-sm">
									<div class="card-body text-center">
										<?php if ($my_crew['leader_id'] == $player_id) { ?>
											<form method="post">
												<button type="submit" name="leave_crew" class="btn btn-danger w-100">
													<i class="fas fa-trash-alt me-1"></i> Close Crew
												</button>
											</form>
										<?php } else { ?>
											<form method="post">
												<button type="submit" name="leave_crew" class="btn btn-danger w-100">
													<i class="fas fa-door-open me-1"></i> Leave Crew
												</button>
											</form>
										<?php } ?>
									</div>
								</div>
                            </div>
                        </div>
						
						<div class="card shadow-sm">
                            <div class="card-header bg-dark text-white">
                                <h6 class="mb-0"><i class="fas fa-comments me-1"></i> Crew Message Board</h6>
                            </div>
                            <div class="card-body">
                                <form action="crews.php#crewChatContainer" method="post" class="mb-4">
                                    <div class="input-group">
                                        <input type="text" name="chat_message" class="form-control" placeholder="Type a message to your crew members..." required>
                                        <button type="submit" name="post_crew_chat" class="btn btn-primary"><i class="fas fa-paper-plane me-1"></i> Post Message</button>
                                    </div>
                                </form>

                                <!-- Scrollable message viewport box -->
                                <div id="crewChatContainer" style="max-height: 350px; overflow-y: auto;">
                                    <div class="list-group">
                                        <?php
                                        // Fetch messages in ascending order so older are on top and newest are at the bottom
                                        $stmt_chats = $mysqli->prepare("SELECT * FROM (SELECT * FROM `crew_messages` WHERE crew_id = ? ORDER BY id DESC LIMIT 25) sub ORDER BY id DESC");
                                        $stmt_chats->bind_param("i", $my_crew_id);
                                        $stmt_chats->execute();
                                        $chats_res = $stmt_chats->get_result();

                                        if ($chats_res->num_rows > 0) {
                                            while ($msg = $chats_res->fetch_assoc()) {
                                                echo "<div class='list-group-item list-group-item-action'>
                                                    <div class='d-flex w-100 justify-content-between'>
                                                        <h6 class='mb-1 text-primary'><i class='fas fa-user-circle me-1'></i> <a href='player.php?id=" . (int)$msg['player_id'] . "'>" . htmlspecialchars($msg['username']) . "</a></h6>
                                                        <small class='text-muted me-2'>" . htmlspecialchars($msg['date']) . " at " . htmlspecialchars($msg['time']) . "</small>";
														// Show delete button for author, admin, or crew leader
														if ($msg['player_id'] == $rowu['id'] OR $rowu['role'] == 'Admin' OR $my_crew['leader_id'] == $player_id) {
															echo "<a href='?delcrewchat_id=" . $msg['id'] . "#crewChatContainer' class='btn btn-danger btn-sm' title='Delete'><i class='fa fa-trash'></i></a>";
														}
    echo "
													</div>
                                                    <p class='mb-1'>" . emoticons($msg['message']) . "</p>
                                                </div>";
                                            }
                                        } else {
                                            echo "<p class='text-center text-muted py-3'>No messages yet. Start the conversation</p>";
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: CREW WARS -->
					<div class="tab-pane fade" id="wars" role="tabpanel" aria-labelledby="wars-tab">
						<div class="card shadow-sm">
							<div class="card-header bg-dark text-white">
								<h6 class="mb-0"><i class="fas fa-skull me-1"></i> Attack Crews</h6>
							</div>
							<div class="card-body p-0">
								<div class="table-responsive">
									<table id="dt-crews-list2" class="table table-hover align-middle mb-0">
										<thead class="table-light">
											<tr>
												<th>Rival Crew</th>
												<th>Leader</th>
												<th>Level</th>
												<th>Members</th>
												<th>Defense</th>
												<th>Vault Cash</th>
												<th>Raid Action</th>
											</tr>
										</thead>
										<tbody>
											<?php
											// Fetch rivals along with member count and leader username
											$stmt_rivals = $mysqli->prepare("
												SELECT c.*, 
													   (SELECT COUNT(id) FROM `players` WHERE crew_id = c.id) as total_members,
													   p.username as leader_name 
												FROM `crews` c 
												LEFT JOIN `players` p ON c.leader_id = p.id 
												WHERE c.id != ? 
												ORDER BY c.level DESC
											");
											$stmt_rivals->bind_param("i", $my_crew_id);
											$stmt_rivals->execute();
											$rivals_res = $stmt_rivals->get_result();

											if ($rivals_res->num_rows > 0) {
												while ($rv = $rivals_res->fetch_assoc()) {
													$leader_display = $rv['leader_name'] ? "<a href='player.php?id=" . (int)$rv['leader_id'] . "'>" . htmlspecialchars($rv['leader_name']) . "</a>" : "Unknown";
													
													echo "<tr>
														<td class='fw-bold text-danger'><i class='fas fa-crosshairs me-1'></i> " . htmlspecialchars($rv['name']) . "</td>
														<td><small>{$leader_display}</small></td>
														<td><span class='badge bg-warning text-dark'>" . (int)$rv['level'] . "</span></td>
														<td><span class='badge bg-info'>" . (int)$rv['total_members'] . " / " . MAX_CREW_MEMBERS . "</span></td>
														<td><span class='badge bg-secondary'>Level " . (int)$rv['defense_perk'] . "</span></td>
														<td class='fw-semibold text-success'>$" . number_format($rv['bank']) . "</td>
														<td>";
														if ($my_crew['leader_id'] == $player_id) {
															echo "<form method='post' class='d-inline'>
																<input type='hidden' name='target_crew_id' value='" . (int)$rv['id'] . "'>
																<button type='submit' name='attack_crew' class='btn btn-sm btn-danger'>
																	<i class='fas fa-bomb me-1'></i> Raid Vault
																</button>
															</form>";
														} else {
															echo "<span class='badge bg-secondary'>Leader Only</span>";
														}
														echo "</td>
													</tr>";
												}
											}
											?>
										</tbody>
									</table>
								</div>
							</div>
						</div>
					</div>

                </div>

            <?php } ?>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#dt-crews-list').DataTable({
        "responsive": true,
        "order": [[ 2, "desc" ]], // Sort by level column by default descending
        "language": {
            "paginate": {
              "previous": '<i class="fa fa-angle-left"></i>',
              "next": '<i class="fa fa-angle-right"></i>'
            }
        }
    });
});

$(document).ready(function() {
    $('#dt-crews-list2').DataTable({
        "responsive": true,
        "order": [[ 2, "asc" ]], // Sort by level column by default ascending
        "language": {
            "paginate": {
              "previous": '<i class="fa fa-angle-left"></i>',
              "next": '<i class="fa fa-angle-right"></i>'
            }
        }
    });
});

document.addEventListener("DOMContentLoaded", function() {
    let activeTab = localStorage.getItem("activeCrewTab");
    if (activeTab) {
        let tabButton = document.querySelector(`[data-bs-target="${activeTab}"]`);
        if (tabButton) {
            let tab = new bootstrap.Tab(tabButton);
            tab.show();
        }
    }
    document.querySelectorAll('#crewTabs button').forEach(function(button) {
        button.addEventListener('shown.bs.tab', function(event) {
            localStorage.setItem("activeCrewTab", event.target.getAttribute("data-bs-target"));
        });
    });
});
</script>

<?php
footer();
?>