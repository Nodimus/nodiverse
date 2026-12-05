<?php
require "config.php";

if (basename($_SERVER['SCRIPT_NAME']) != 'paypal-ipn.php') {
    $_GET  = filter_input_array(INPUT_GET, FILTER_SANITIZE_SPECIAL_CHARS);
    $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_SPECIAL_CHARS);
}

if (basename($_SERVER['SCRIPT_NAME']) != 'paypal-ipn.php' AND basename($_SERVER['SCRIPT_NAME']) != 'page.php') {
    if (isset($_SESSION['username'])) {
        $uname = $_SESSION['username'];
        $suser = mysqli_query($mysqli, "SELECT * FROM `players` WHERE username='$uname'");
        $rowu  = mysqli_fetch_assoc($suser);
        $count = mysqli_num_rows($suser);
		
        if ($count <= 0 OR $rowu['role'] == "Banned") {
            echo '<meta http-equiv="refresh" content="0; url=index.php" />';
            exit;
        }
    } else {
        echo '<meta http-equiv="refresh" content="0; url=index.php" />';
        exit;
    }
}

if (isset($_GET['delchat_id'])) {
    $id        = (int) $_GET["delchat_id"];
	
    $querychd  = mysqli_query($mysqli, "SELECT * FROM `global_chat` WHERE id='$id'");
    $rowchd    = mysqli_fetch_assoc($querychd);
    $author_id = $rowchd['player_id'];
	
    $countchd  = mysqli_num_rows($querychd);
    if ($countchd > 0 && ($rowu['id'] == $author_id || $rowu['role'] == 'Admin')) {
        $query = mysqli_query($mysqli, "DELETE FROM `global_chat` WHERE id='$id'");
    }
}

function percent($num_amount, $num_total)
{
    @$count1 = $num_amount / $num_total;
    $count2 = $count1 * 100;
    $count  = number_format($count2, 0);
    return $count;
}

function secondsToWords($seconds)
{
    $ret = "";
    
    //Days
    $mdays = intval(intval($seconds) / (3600 * 24));
    if ($mdays > 0) {
        $ret .= "$mdays days ";
    }
    
    //Hours
    $mhours = intval(intval($seconds) / 3600) % 24;
    if ($mhours > 0) {
        $ret .= "$mhours hours ";
    }
    
    //Minutes
	$mminutes = intval(intval($seconds) / 60) % 60;
    if ($mminutes > 0) {
        $ret .= "$mminutes minutes ";
    }
    
    /*
    //Seconds
    $seconds = intval($seconds) % 60;
    if ($seconds > 0) {
    $ret .= "$seconds seconds";
    }*/
    
    return $ret;
}

function emoticons($text)
{
    $icons = array(
        ':)' => '🙂',
        ':-)' => '🙂',
        ':}' => '🙂',
        ':D' => '😀',
        ':d' => '😁',
        ':-D ' => '😂',
        ';D' => '😂',
        ';d' => '😂',
        ';)' => '😉',
        ';-)' => '😉',
        ':P' => '😛',
        ':-P' => '😛',
        ':-p' => '😛',
        ':p' => '😛',
        ':-b' => '😛',
        ':-Þ' => '😛',
        ':(' => '🙁',
        ';(' => '😓',
        ':\'(' => '😓',
        ':o' => '😮',
        ':O' => '😮',
        ':0' => '😮',
        ':-O' => '😮',
        ':|' => '😐',
        ':-|' => '😐',
        ' :/' => ' 😕',
        ':-/' => '😕',
        ':X' => '😷',
        ':x' => '😷',
        ':-X' => '😷',
        ':-x' => '😷',
        '8)' => '😎',
        '8-)' => '😎',
        'B-)' => '😎',
        ':3' => '😊',
        '^^' => '😊',
        '^_^' => '😊',
        '<3' => '😍',
        ':*' => '😘',
        'O:)' => '😇',
        '3:)' => '😈',
        'o.O' => '😵',
        'O_o' => '😵',
        'O_O' => '😵',
        'o_o' => '😵',
        '0_o' => '😵',
        'T_T' => '😵',
        '-_-' => '😑',
        '>:O' => '😆',
        '><' => '😆',
        '>:(' => '😣',
        ':v' => '🙃',
        '(y)' => '👍',
        ':poop:' => '💩',
        ':|]' => '🤖'
    );
    return strtr($text, $icons);
}

function headind()
{
    require "config.php";
    
    $query = mysqli_query($mysqli, "SELECT * FROM `settings` WHERE id='1' LIMIT 1");
    $row   = mysqli_fetch_assoc($query);
	
	$deftheme_id = $row['default_themeid'];
    
    $querytg = mysqli_query($mysqli, "SELECT * FROM `themes` WHERE id='$deftheme_id' LIMIT 1");
	$rowtg   = mysqli_fetch_assoc($querytg);
	if ($rowtg && $rowtg['navbar_colorscheme'] == 1) {
		$navbar_cscheme = 'navbar-dark bg-dark';
	} elseif ($rowtg && $rowtg['navbar_colorscheme'] == 2) {
		$navbar_cscheme = 'navbar-dark bg-primary';
	} elseif ($rowtg && $rowtg['navbar_colorscheme'] == 3) {
		$navbar_cscheme = 'navbar-light bg-light';
	} else {
		$navbar_cscheme = 'navbar-light';
	}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="description" content="<?php
    echo $row['description'];
?>">
    <meta name="generator" content="vCity - Online Browser Game Platform" />
	<meta name="author" content="Antonov_WEB">
    <link rel="icon" href="assets/img/favicon.png">

    <title><?php
    echo $row['title'];
?></title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
	
    <!-- Game CSS -->
    <link href="assets/css/game.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.7.2/css/all.css">
</head>
<body>
	<nav class="navbar <?php
    echo $navbar_cscheme;
?>">
		<div class="container-fluid">
			<a class="navbar-brand" href="#"><i class="fa fa-building"></i> <i class="fa fa-car"></i> <i class="fa fa-users"></i> <?php
    echo $row['title'];
?></a>
            <div class="d-flex">
                <a href="index.php" class="btn btn-success">
					<i class="fas fa-arrow-alt-circle-left"></i> Back
				</a>
			</div>
		</div>
    </nav>
<?php
$runcp    = mysqli_query($mysqli, "SELECT * FROM `custom_pages` WHERE logged = 'No'");
$countcpg = mysqli_num_rows($runcp);
if ($countcpg > 0) {
?>
	<div class="nav-scroller bg-info shadow-sm">
		<nav class="nav nav-underline">
<?php
    $runcp = mysqli_query($mysqli, "SELECT * FROM `custom_pages` WHERE logged = 'No'");
    while ($rowcp = mysqli_fetch_assoc($runcp)) {
        echo '
		<li class="nav-item mx-auto">
			<a class="nav-link text-white" href="page.php?pageid=' . $rowcp['id'] . '">
				<i class="fas ' . $rowcp['fa_icon'] . '"></i> ' . $rowcp['title'] . '
			</a>
		</li>';
    }
?>
		</nav>
	</div>
<?php
}
?>
<br />

<?php
}

function head()
{
    require "config.php";
    
    $query = mysqli_query($mysqli, "SELECT * FROM `settings` WHERE id='1' LIMIT 1");
    $row   = mysqli_fetch_assoc($query);
    
    $uname     = $_SESSION['username'];
    $suser     = mysqli_query($mysqli, "SELECT * FROM `players` WHERE username='$uname'");
    $rowu      = mysqli_fetch_assoc($suser);
    $player_id = $rowu['id'];
    
    $querypc      = mysqli_query($mysqli, "SELECT character_id FROM `players` WHERE username='$uname' LIMIT 1");
    $rowpc        = mysqli_fetch_assoc($querypc);
    $character_id = $rowpc['character_id'];
    $queryc       = mysqli_query($mysqli, "SELECT * FROM `characters` WHERE id='$character_id' LIMIT 1");
    $countc       = mysqli_num_rows($queryc);
    $rowc         = mysqli_fetch_assoc($queryc);
    if ($countc == 0 && basename($_SERVER['SCRIPT_NAME']) != 'choose-character.php') {
        echo '<meta http-equiv="refresh" content="0; url=choose-character.php" />';
        exit;
    }
    if ($countc > 0 && basename($_SERVER['SCRIPT_NAME']) == 'choose-character.php') {
        echo '<meta http-equiv="refresh" content="0; url=home.php" />';
        exit;
    }
    
    //Set Online
    $timenow = time();
    $update  = mysqli_query($mysqli, "UPDATE `players` SET timeonline='$timenow' WHERE username='$uname'");
    
    //Level Up
    $playerrespect = $rowu['respect'];
    $playerlevel   = $rowu['level'];
    $querylv       = mysqli_query($mysqli, "SELECT * FROM `levels` WHERE level='$playerlevel'");
    $lvrow         = mysqli_fetch_assoc($querylv);
    $minrespect    = $lvrow['min_respect'];
	$queryblv      = mysqli_query($mysqli, "SELECT * FROM levels WHERE level='$playerlevel'+1");
	$rowblv        = mysqli_fetch_assoc($queryblv);
	$blevel        = $rowblv ? $rowblv['level'] : $playerlevel;
	$bminrespect   = $rowblv ? $rowblv['min_respect'] : $playerrespect;
    $queryllv      = mysqli_query($mysqli, "SELECT * FROM levels ORDER BY min_respect DESC LIMIT 1");
    $rowllv        = mysqli_fetch_assoc($queryllv);
    $llvminrespect = $rowllv['min_respect'];
    $llevel        = $rowllv['level'];
        
    if ($playerrespect > $llvminrespect) {
        $update = mysqli_query($mysqli, "UPDATE `players` SET level='$llevel' WHERE username='$uname'");
    } else {
            
        if ($playerrespect > $bminrespect OR $playerrespect == $bminrespect) {
            $update = mysqli_query($mysqli, "UPDATE `players` SET level='$blevel', energy='100', money=money+'1000', gold=gold+'2' WHERE username='$uname'");
        }
        if ($playerrespect < $minrespect) {
            $update = mysqli_query($mysqli, "UPDATE `players` SET level=level-1 WHERE username='$uname'");
        }  
    }

    $current_timestamp = time();
    
    // Cron jobs for energy refill (every 10 minutes)
    if($rowu['energy'] < 100) {
        $queryper = mysqli_query($mysqli, "SELECT * FROM `cron_energyrefill` WHERE type='refill10' AND pl_id = $player_id LIMIT 1");
        $countper = mysqli_num_rows($queryper);
        if ($countper <= 0) {
            
            mysqli_query($mysqli, "INSERT INTO `cron_energyrefill` (`pl_id`, `type`, `timestamp`) VALUES ('" . $player_id . "', 'refill10', '" . $current_timestamp . "');");
        } else {
            $rowper = mysqli_fetch_assoc($queryper);
        
            if ((time() - (100 * 60)) >= $rowper['timestamp']) {
                $userenergyrefill = mysqli_query($mysqli, "UPDATE `players` SET energy=energy+100 WHERE id='$player_id'");
                $update_pcron = mysqli_query($mysqli, "UPDATE `cron_energyrefill` SET timestamp='$current_timestamp' WHERE type='refill10' AND pl_id='$player_id'");
            
            } elseif ((time() - (90 * 60)) >= $rowper['timestamp']) {
                $userenergyrefill = mysqli_query($mysqli, "UPDATE `players` SET energy=energy+90 WHERE id='$player_id'");
                $update_pcron = mysqli_query($mysqli, "UPDATE `cron_energyrefill` SET timestamp='$current_timestamp' WHERE type='refill10' AND pl_id='$player_id'");
            
            } elseif ((time() - (80 * 60)) >= $rowper['timestamp']) {
                $userenergyrefill = mysqli_query($mysqli, "UPDATE `players` SET energy=energy+80 WHERE id='$player_id'");
                $update_pcron = mysqli_query($mysqli, "UPDATE `cron_energyrefill` SET timestamp='$current_timestamp' WHERE type='refill10' AND pl_id='$player_id'");
            
            } elseif ((time() - (70 * 60)) >= $rowper['timestamp']) {
                $userenergyrefill = mysqli_query($mysqli, "UPDATE `players` SET energy=energy+70 WHERE id='$player_id'");
                $update_pcron = mysqli_query($mysqli, "UPDATE `cron_energyrefill` SET timestamp='$current_timestamp' WHERE type='refill10' AND pl_id='$player_id'");
            
            } elseif ((time() - (60 * 60)) >= $rowper['timestamp']) {
                $userenergyrefill = mysqli_query($mysqli, "UPDATE `players` SET energy=energy+60 WHERE id='$player_id'");
                $update_pcron = mysqli_query($mysqli, "UPDATE `cron_energyrefill` SET timestamp='$current_timestamp' WHERE type='refill10' AND pl_id='$player_id'");
            
            } elseif ((time() - (50 * 60)) >= $rowper['timestamp']) {
                $userenergyrefill = mysqli_query($mysqli, "UPDATE `players` SET energy=energy+50 WHERE id='$player_id'");
                $update_pcron = mysqli_query($mysqli, "UPDATE `cron_energyrefill` SET timestamp='$current_timestamp' WHERE type='refill10' AND pl_id='$player_id'");
            
            } elseif ((time() - (40 * 60)) >= $rowper['timestamp']) {
                $userenergyrefill = mysqli_query($mysqli, "UPDATE `players` SET energy=energy+40 WHERE id='$player_id'");
                $update_pcron = mysqli_query($mysqli, "UPDATE `cron_energyrefill` SET timestamp='$current_timestamp' WHERE type='refill10' AND pl_id='$player_id'");
            
            } elseif ((time() - (30 * 60)) >= $rowper['timestamp']) {
                $userenergyrefill = mysqli_query($mysqli, "UPDATE `players` SET energy=energy+30 WHERE id='$player_id'");
                $update_pcron = mysqli_query($mysqli, "UPDATE `cron_energyrefill` SET timestamp='$current_timestamp' WHERE type='refill10' AND pl_id='$player_id'");
            
            } elseif ((time() - (20 * 60)) >= $rowper['timestamp']) {
                $userenergyrefill = mysqli_query($mysqli, "UPDATE `players` SET energy=energy+20 WHERE id='$player_id'");
                $update_pcron = mysqli_query($mysqli, "UPDATE `cron_energyrefill` SET timestamp='$current_timestamp' WHERE type='refill10' AND pl_id='$player_id'");
            
            } elseif ((time() - (10 * 60)) >= $rowper['timestamp']) {
                $userenergyrefill = mysqli_query($mysqli, "UPDATE `players` SET energy=energy+10 WHERE id='$player_id'");
                $update_pcron = mysqli_query($mysqli, "UPDATE `cron_energyrefill` SET timestamp='$current_timestamp' WHERE type='refill10' AND pl_id='$player_id'");

            }
        }
    }

    // Full Energy Refill for all players (by default every 24 hours)
    $queryfer = mysqli_query($mysqli, "SELECT * FROM `cron_energyrefill` WHERE type='full' LIMIT 1");
    $countfer = mysqli_num_rows($queryfer);
	if ($countfer <= 0) {
		mysqli_query($mysqli, "INSERT INTO `cron_energyrefill` (`pl_id`, `type`, `timestamp`) VALUES ('0', 'full', '" . $current_timestamp . "');");
	} else {
        $rowfer            = mysqli_fetch_assoc($queryfer);
        $timestamp_24hours = time() - (24 * 60 * 60);
        
        if ($timestamp_24hours >= $rowfer['timestamp']) {

            // Update all eligible players' energy in one query
            mysqli_query($mysqli, "UPDATE `players` SET energy = '100' WHERE energy < 100");
            
            // Bulk update the cron timestamps for those players simultaneously
            mysqli_query($mysqli, "UPDATE `cron_energyrefill` SET timestamp = '$current_timestamp' WHERE type = 'refill10'");
            
            // --- GLOBAL VIP SYNCHRONIZATION (Runs once every 24 hours automatically) ---
            $thirty_days_ago = $current_timestamp - 2592000; // 30 days in seconds
            
            // Revert expired VIPs back to 'Player' role in bulk
            // VIP service_id is 10 based on your paid_services table[cite: 4]
            mysqli_query($mysqli, "
                UPDATE `players` p
                JOIN (
                    SELECT player_id 
                    FROM `payments` 
                    WHERE service_id = 10 
                    GROUP BY player_id
                    HAVING MAX(STR_TO_DATE(CONCAT(date, ' ', time), '%d %M %Y %H:%i')) <= FROM_UNIXTIME($thirty_days_ago)
                ) expired ON p.id = expired.player_id
                SET p.role = 'Player'
                WHERE p.role = 'VIP'
            ");

            // Grant VIP status to players with an active payment within 30 days
            mysqli_query($mysqli, "
                UPDATE `players` p
                JOIN (
                    SELECT player_id 
                    FROM `payments` 
                    WHERE service_id = 10 
                    GROUP BY player_id
                    HAVING MAX(STR_TO_DATE(CONCAT(date, ' ', time), '%d %M %Y %H:%i')) > FROM_UNIXTIME($thirty_days_ago)
                ) active ON p.id = active.player_id
                SET p.role = 'VIP'
                WHERE p.role != 'Admin' AND p.role != 'VIP'
            ");
			
            $update_fcron = mysqli_query($mysqli, "UPDATE `cron_energyrefill` SET timestamp='$current_timestamp' WHERE type='full'");
        }
    }
    
	$max_power        = $row['max_power'];
	$max_agility      = $row['max_agility'];
	$max_endurance    = $row['max_endurance'];
	$max_intelligence = $row['max_intelligence'];
	
    // Value fixes
    if ($rowu['money'] < 0) {
        $player_update = mysqli_query($mysqli, "UPDATE `players` SET money=0 WHERE username='$uname'");
    }
        
    if ($rowu['gold'] < 0) {
        $player_update = mysqli_query($mysqli, "UPDATE `players` SET gold=0 WHERE username='$uname'");
    }
        
    if ($rowu['energy'] < 0) {
        $player_update = mysqli_query($mysqli, "UPDATE `players` SET energy=0 WHERE username='$uname'");
    }
        
    if ($rowu['energy'] > 100) {
        $player_update = mysqli_query($mysqli, "UPDATE `players` SET energy=100 WHERE username='$uname'");
    }
        
    if ($rowu['health'] < 0) {
        $player_update = mysqli_query($mysqli, "UPDATE `players` SET health=0 WHERE username='$uname'");
    }
        
    if ($rowu['health'] > 100) {
        $player_update = mysqli_query($mysqli, "UPDATE `players` SET health=100 WHERE username='$uname'");
    }
        
    if ($rowu['respect'] < 0) {
        $player_update = mysqli_query($mysqli, "UPDATE `players` SET respect=0 WHERE username='$uname'");
    }
        
    if ($rowu['bank'] < 0) {
        $player_update = mysqli_query($mysqli, "UPDATE `players` SET bank=0 WHERE username='$uname'");
    }
        
    if ($rowu['power'] < 0) {
        $player_update = mysqli_query($mysqli, "UPDATE `players` SET power=0 WHERE username='$uname'");
    }
        
    if ($rowu['power'] > $max_power) {
        $player_update = mysqli_query($mysqli, "UPDATE `players` SET power='$max_power' WHERE username='$uname'");
    }
        
    if ($rowu['agility'] < 0) {
        $player_update = mysqli_query($mysqli, "UPDATE `players` SET agility=0 WHERE username='$uname'");
    }
        
    if ($rowu['agility'] > $max_agility) {
        $player_update = mysqli_query($mysqli, "UPDATE `players` SET agility='$max_agility' WHERE username='$uname'");
    }
        
    if ($rowu['endurance'] < 0) {
        $player_update = mysqli_query($mysqli, "UPDATE `players` SET endurance=0 WHERE username='$uname'");
    }
        
    if ($rowu['endurance'] > $max_endurance) {
        $player_update = mysqli_query($mysqli, "UPDATE `players` SET endurance='$max_endurance' WHERE username='$uname'");
    }
        
    if ($rowu['intelligence'] < 0) {
        $player_update = mysqli_query($mysqli, "UPDATE `players` SET intelligence=0 WHERE username='$uname'");
    }
        
    if ($rowu['intelligence'] > $max_intelligence) {
        $player_update = mysqli_query($mysqli, "UPDATE `players` SET intelligence='$max_intelligence' WHERE username='$uname'");
    }
    
    // Additional value fixes
	mysqli_query($mysqli, "UPDATE `players` SET money = 0 WHERE money < 0");
	mysqli_query($mysqli, "UPDATE `players` SET gold = 0 WHERE gold < 0");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="description" content="<?php
    echo $row['description'];
?>">
    <meta name="generator" content="vCity - Online Browser Game Platform" />
	<meta name="author" content="Antonov_WEB">
    <link rel="icon" href="assets/img/favicon.png">

    <title><?php
    echo $row['title'];
?></title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
	
<?php
	$deftheme_id = $row['default_themeid'];
	
    $querytg = mysqli_query($mysqli, "SELECT * FROM `themes` WHERE id='$deftheme_id' LIMIT 1");
    $rowtg   = mysqli_fetch_assoc($querytg);
    if ($rowtg['navbar_colorscheme'] == 1) {
        $navbar_cscheme = 'navbar-dark bg-dark';
    } elseif ($rowtg['navbar_colorscheme'] == 2) {
        $navbar_cscheme = 'navbar-dark bg-primary';
    } elseif ($rowtg['navbar_colorscheme'] == 3) {
        $navbar_cscheme = 'navbar-light bg-light';
    } else {
        $navbar_cscheme = 'navbar-light';
    }
?>
    <!-- Skin -->
<?php
if($rowtg['name'] != "Bootstrap 5") {
    echo '
    <!-- Bootstrap 5 Theme -->
    <link href="https://bootswatch.com/5/'. strtolower($rowtg['name']) .'/bootstrap.min.css" type="text/css" rel="stylesheet"/>
';
}

if($rowtg['name'] == "Cyborg") {
    echo '
    <style>
         .sidebar, .sidebar-right { 
            background-color: #060606 !important; 
            color: #ffffff !important;
            border-left: 4px solid #222222 !important;
        }
        
        .sidebar h4, .sidebar h1, .sidebar h2, .sidebar h3, .sidebar h5, .sidebar h6 {
            color: #ffffff !important;
        }
        
        .sidebar hr {
            border-top: 1px solid #222222 !important;
        }

        #globalchat .card, #chat .card, .user-stats .card { 
            background-color: #222222 !important; 
            color: #ffffff !important; 
            border: 1px solid #444444 !important; 
        }
        
        #globalchat .card-header, #chat .card-header, .user-stats .card-header { 
            background-color: #151515 !important; 
            color: #ffffff !important; 
            border-bottom: 1px solid #444444 !important;
        }
        
        #globalchat .card-header a, #chat .card-header a, .user-stats .card-header a { 
            color: #375a7f !important; 
        }
        
        #globalchat .card-footer, #chat .card-footer, .user-stats .card-footer { 
            background-color: #1c1c1c !important; 
            color: #aaaaaa !important; 
            border-top: 1px solid #444444 !important;
        }
		
		.footer.clearfix, .footer {
            background-color: #060606 !important;
            color: #aaaaaa !important;
            border-top: 1px solid #222222 !important;
        }
        .footer a {
            color: #375a7f !important;
        }
		</style>
    ';
}
?>

    <!-- Game CSS -->
    <link href="assets/css/game.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.7.2/css/all.css">

    <!-- Right Sidebar - Chat -->
    <link href="assets/css/sidebar.css" rel="stylesheet">
	
<?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'leaderboard.php' OR basename($_SERVER['SCRIPT_NAME']) == 'messages.php' OR basename($_SERVER['SCRIPT_NAME']) == 'crews.php') {    
		echo '
		<!-- DataTables -->
		<link href="https://cdn.datatables.net/v/bs5/dt-2.3.6/r-3.0.7/datatables.min.css" rel="stylesheet" integrity="sha384-mwBil93BF0qurXrVX+9Or3vID0Hlgbze0a1xw2wDHsO8vewnuvC3/q0yfeZ7VKOQ" crossorigin="anonymous">';
	}
?>

<?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'messages.php' OR basename($_SERVER['SCRIPT_NAME']) == 'donate-resources.php') {
        echo '
		<!-- Select2 -->
		<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet">
		<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />';
	}
?>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"
	integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo="
	crossorigin="anonymous"></script>
    
<?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'travelling.php') {
        echo '
	<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/1.20.4/TweenMax.min.js">';
    }
?>

<?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'city-map.php') {
        echo '
	<!-- Image Map Resizer -->
	<script src="https://cdnjs.cloudflare.com/ajax/libs/image-map-resizer/1.0.10/js/imageMapResizer.min.js">';
    }
?>
	
<script>
setInterval(function () {
    $("#playerstats").load("ajax.php #stats");
    $("#playerstats2").load('ajax.php #stats2');
    $("#playerskills").load('ajax.php #skills');
    $("#globalchat").load('ajax.php #chat');
    $("#onlineplayers").load('ajax.php #online');
}, 1500);
</script>
	
</head>
<body>
<?php
$current_date = date('d F Y');

if ($rowu['daily_bonus'] != $current_date) {

	$money_bonus = $row['dailybonus_money'];
	$gold_bonus  = $row['dailybonus_gold'];
	
	$claim_bonus = mysqli_query($mysqli, "UPDATE `players` SET money=money+'$money_bonus', gold=gold+'$gold_bonus', daily_bonus='$current_date' WHERE id='$player_id'");
	
	echo '
	<script type="text/javascript">
		$(document).ready(function() {
			$("#daily-bonus").modal(\'show\');
		});
	</script>
	
	<div id="daily-bonus" class="modal fade">
		<div class="modal-dialog modal-md">
			<div class="modal-content">
				<div class="modal-header">
					<h6 class="modal-title">Daily Bonus</h6> 
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>
				<div class="modal-body">
					<center>
						<h5><span class="badge bg-info">You received daily reward</span></h5>
						<br /><br />
						<div class="row">
							<div class="col-md-6">
								<img src="images/icons/money.png" width="25%"><br />
								<h5>Money: <br /><hr /><span class="badge bg-secondary">+ ' . $money_bonus . '</span></h5>
							</div>
							<div class="col-md-6">
								<img src="images/icons/gold1.png" width="25%"><br />
								<h5>Gold: <br /><hr /><span class="badge bg-secondary">+ ' . $gold_bonus . '</span></h5>
							</div>
						</div>
						<button type="button" class="btn btn-success btn-md col-12 mt-3" data-bs-dismiss="modal" aria-hidden="true">
						<i class="fab fa-get-pocket"></i> Claim
						</button>
					</center>
				</div>
			</div>
		</div>
	</div>';
}
?>

    <center>
        <nav class="navbar <?php
    echo $navbar_cscheme;
?> navbar-expand-md py-1">
            <div class="container-fluid">
				<a class="navbar-brand d-block d-sm-none" href="home.php"><?php
    echo $row['title'];
?></a>
				<button class="navbar-toggler ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#navbarCollapse" aria-controls="navbarCollapse" aria-expanded="false" aria-label="Toggle navigation">
					<i class="fas fa-bars"></i>
				</button>
                <div id="navbarCollapse" class="navbar-collapse collapse justify-content-center">
                    <div class="game-nav-wrapper">
                        <ul class="nav navbar-nav flex-row flex-nowrap">
                            <li class="nav-item"><a href="home.php" class="nav-link <?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'home.php') {
        echo 'active';
    }
?>"><i class="fa fa-home"></i><span>Home</span></a></li>
                            <li class="nav-item"><a href="vehicles.php" class="nav-link <?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'vehicles.php') {
        echo 'active';
    }
?>"><i class="fa fa-car"></i><span>Vehicles</span></a></li>
                            <li class="nav-item"><a href="properties.php" class="nav-link <?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'properties.php') {
        echo 'active';
    }
?>"><i class="fa fa-building"></i><span>Properties</span></a></li>
                            <li class="nav-item"><a href="pets.php" class="nav-link <?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'pets.php') {
        echo 'active';
    }
?>"><i class="fa fa-paw"></i><span>Pets</span></a></li>
                            <li class="nav-item"><a href="shop.php" class="nav-link <?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'shop.php') {
        echo 'active';
    }
?>"><i class="fa fa-shopping-cart"></i><span>Shop</span></a></li>
                            <li class="nav-item"><a href="jobs.php" class="nav-link <?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'jobs.php') {
        echo 'active';
    }
?>"><i class="fa fa-briefcase"></i><span>Work</span>
<?php
    $querygt = mysqli_query($mysqli, "SELECT `id` FROM `jobs`");
    while ($rowgt = mysqli_fetch_assoc($querygt)) {
        $act_id = $rowgt['id'];
        
        $querypas = mysqli_query($mysqli, "SELECT * FROM `player_actions` WHERE action_type = 'job' AND action_id = '$act_id' AND player_id='$player_id' LIMIT 1");
        $countpas = mysqli_num_rows($querypas);
        $rowpas   = mysqli_fetch_assoc($querypas);
        
        if ($countpas > 0) {
            if (time() >= $rowpas['finishtime']) {
                echo '<span class="badge bg-success"><i class="fa fa-check"></i></span>';
            } else {
                echo '<span class="badge bg-primary"><i class="fas fa-clock"></i></span>';
            }
        }
    }
?>
</a></li>
                            <li class="nav-item"><a href="gym.php" class="nav-link <?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'gym.php') {
        echo 'active';
    }
?>"><i class="fas fa-dumbbell"></i><span>Gym</span> 
<?php
    $querygt = mysqli_query($mysqli, "SELECT `id` FROM `gym`");
    while ($rowgt = mysqli_fetch_assoc($querygt)) {
        $act_id = $rowgt['id'];
        
        $querypas = mysqli_query($mysqli, "SELECT * FROM `player_actions` WHERE action_type = 'gym' AND action_id = '$act_id' AND player_id='$player_id' LIMIT 1");
        $countpas = mysqli_num_rows($querypas);
        $rowpas   = mysqli_fetch_assoc($querypas);
        
        if ($countpas > 0) {
            if (time() >= $rowpas['finishtime']) {
                echo '<span class="badge bg-success"><i class="fa fa-check"></i></span>';
            } else {
                echo '<span class="badge bg-primary"><i class="fas fa-clock"></i></span>';
            }
        }
    }
?>
</a></li>
                            <li class="nav-item"><a href="school.php" class="nav-link <?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'school.php') {
        echo 'active';
    }
?>"><i class="fa fa-graduation-cap"></i><span>School</span> 
<?php
    $querygt = mysqli_query($mysqli, "SELECT `id` FROM `school`");
    while ($rowgt = mysqli_fetch_assoc($querygt)) {
        $act_id = $rowgt['id'];
        
        $querypas = mysqli_query($mysqli, "SELECT * FROM `player_actions` WHERE action_type = 'school' AND action_id = '$act_id' AND player_id='$player_id' LIMIT 1");
        $countpas = mysqli_num_rows($querypas);
        $rowpas   = mysqli_fetch_assoc($querypas);
        
        if ($countpas > 0) {
            if (time() >= $rowpas['finishtime']) {
                echo '<span class="badge bg-success"><i class="fa fa-check"></i></span>';
            } else {
                echo '<span class="badge bg-primary"><i class="fas fa-clock"></i></span>';
            }
        }
    }
?>
</a></li>

                            <li class="nav-item"><a href="city-map.php" class="nav-link <?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'city-map.php') {
        echo 'active';
    }
?>"><i class="far fa-map"></i><span>City Map</span></a></li>

                            <li class="nav-item"><a href="bank.php" class="nav-link <?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'bank.php') {
        echo 'active';
    }
?>"><i class="fa fa-university"></i><span>Bank</span></a></li>
                            <li class="nav-item">
    <a href="casino.php" class="nav-link <?php if (basename($_SERVER['SCRIPT_NAME']) == 'casino.php') { echo 'active'; } ?>">
        <i class="fa fa-dice"></i><span>Casino</span>
    </a>
</li>
                            <li class="nav-item"><a href="hospital.php" class="nav-link <?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'hospital.php') {
        echo 'active';
    }
?>"><i class="fa fa-hospital"></i><span>Hospital</span> 
<?php
    $querygt = mysqli_query($mysqli, "SELECT `id` FROM `hospital`");
    while ($rowgt = mysqli_fetch_assoc($querygt)) {
        $act_id = $rowgt['id'];
        
        $querypas = mysqli_query($mysqli, "SELECT * FROM `player_actions` WHERE action_type = 'hospital' AND action_id = '$act_id' AND player_id='$player_id' LIMIT 1");
        $countpas = mysqli_num_rows($querypas);
        $rowpas   = mysqli_fetch_assoc($querypas);
        
        if ($countpas > 0) {
            if (time() >= $rowpas['finishtime']) {
                echo '<span class="badge bg-success"><i class="fa fa-check"></i></span>';
            } else {
                echo '<span class="badge bg-primary"><i class="fas fa-clock"></i></span>';
            }
        }
    }
?>
</a></li>
                            <li class="nav-item">
                                <a href="crews.php" class="nav-link <?php if (basename($_SERVER['SCRIPT_NAME']) == 'crews.php') { echo 'active'; } ?>">
                                    <i class="fa fa-users"></i><span>Crews</span>
                                </a>
                            </li>
                            <li class="nav-item"><a href="races.php" class="nav-link <?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'races.php') {
        echo 'active';
    }
?>"><i class="fa fa-flag-checkered"></i><span>Street Races</span></a></li>
                            <li class="nav-item"><a href="fight-arena.php" class="nav-link <?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'fight-arena.php') {
        echo 'active';
    }
?>"><i class="fa fa-crosshairs"></i><span>Fights</span></a></li>
                            <li class="nav-item"><a href="leaderboard.php" class="nav-link <?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'leaderboard.php') {
        echo 'active';
    }
?>"><i class="fa fa-trophy"></i><span>Leaderboard</span></a></li>
                            <li class="nav-item"><a href="resources.php" class="nav-link <?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'resources.php') {
        echo 'active';
    }
?>"><i class="fa fa-dollar-sign"></i><span>Resources</span></a></li>
                        </ul>
                    </div>
			   </div>
			</div>
        </nav>
    </center>
	
<?php
$runcp    = mysqli_query($mysqli, "SELECT * FROM `custom_pages`");
$countcpg = mysqli_num_rows($runcp);
if ($countcpg > 0) {
?>
	<div class="nav-scroller bg-info shadow-sm">
		<nav class="nav nav-underline">
<?php
    while ($rowcp = mysqli_fetch_assoc($runcp)) {
        echo '
		<li class="nav-item mx-auto">
			<a class="nav-link text-white" href="page.php?pageid=' . $rowcp['id'] . '">
				<i class="fas ' . $rowcp['fa_icon'] . '"></i> ' . $rowcp['title'] . '
			</a>
		</li>';
    }
?>
		</nav>
	</div>
<?php
}
?>

    <div class="container-fluid mt-2" id="indbgr">
        <div class="row align-items-start py-4 px-2 g-3">
            
            <!-- Left: User Stats Panel -->
            <div class="col-12 col-lg-3 user-stats">
                <div class="card bg-white bg-opacity-95 card-body mb-0 shadow">
                    <h6 class="d-flex justify-content-between align-items-center">
						<span><i class="fa fa-user"></i> <?php echo $rowu['username']; ?></span>
						<span>
						<?php
						if ($rowu['role'] == "Admin") {
							echo '<span class="badge bg-danger ms-1"><i class="fa fa-bookmark"></i> ' . $rowu['role'] . '</span>';
						}
						if ($rowu['role'] == "VIP") {
							echo '<span class="badge bg-warning ms-1"><i class="fa fa-star"></i> ' . $rowu['role'] . '</span>';
						}
						?>
						</span>
					</h6>
                    <hr class="my-2" />
                    <div class="row align-items-center">
                        <div class="col-4 text-center">
                            <img src="<?php echo $rowu['avatar']; ?>" class="img-fluid rounded-circle border bg-white p-1" style="width: 75px; height: 75px; object-fit: cover;" />
                        </div>
                        <div class="col-8" id="playerstats">
                            <div id="stats" class="stats-compact">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span><i class="far fa-money-bill-alt text-success"></i> Money</span>
                                    <span class="badge bg-success"><?php echo number_format($rowu['money']); ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span><i class="fa fa-inbox text-warning"></i> Gold</span>
                                    <span class="badge bg-warning text-dark"><?php echo number_format($rowu['gold']); ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span><i class="fa fa-server text-secondary"></i> Level</span>
                                    <span class="badge bg-secondary"><?php echo $rowu['level']; ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span><i class="fa fa-star text-primary"></i> Respect</span>
                                    <span class="badge bg-primary"><?php echo number_format($rowu['respect']); ?></span>
                                </div>
                                <?php
                                $userid = $rowu['id'];
                                $queryum = mysqli_query($mysqli, "SELECT * FROM `messages` WHERE toid='$rowu[id]' AND viewed='No'");
                                $countum = mysqli_num_rows($queryum);
                                ?>
                            </div>
                        </div>
                    </div>
                    <hr class="my-2" />
                    <div class="d-grid gap-1">
                        <div class="row g-1">
                            <div class="col-6">
                                <a href="settings.php" class="btn btn-sm btn-primary w-100" title="Account Settings"><i class="fa fa-cog"></i> Account</a>
                            </div>
                            <div class="col-6">
                                <a href="messages.php" class="btn btn-sm btn-success w-100 position-relative">
                                    <i class="fa fa-envelope"></i> Messages 
                                    <?php if ($countum > 0) { ?>
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                            <?php echo $countum; ?>
                                        </span>
                                    <?php } ?>
                                </a>
                            </div>
                        </div>
                        <?php if ($rowu['role'] == 'Admin') { ?>
                            <a href="admin" class="btn btn-sm btn-info text-white w-100"><i class="fas fa-briefcase"></i> Admin Panel</a>
                        <?php } ?>
                        <a href="logout.php" class="btn btn-sm btn-danger w-100" title="Logout"><i class="fa fa-sign-out-alt"></i> Sign Out</a>
                    </div>
                </div>
            </div>

            <!-- Center: Title & Health/Energy Bars -->
            <div class="col-12 col-md-6 text-center page-header">
                <div class="logo-container my-0">
                    <h2 class="d-flex justify-content-center align-items-center gap-2 mb-2 fw-bold text-white">
                        <i class="fa fa-building"></i> <i class="fa fa-car"></i> <i class="fa fa-users"></i> 
                        <?php echo $row['title']; ?>
                    </h2>
                    <h5 class="fw-light text-white-50 mb-0">
                        <?php echo $row['description']; ?>
                    </h5>
                </div>
                
                <div class="col-lg-12 mt-3 p-3 rounded" style="background: rgba(0, 0, 0, 0.45); backdrop-filter: blur(8px);" id="playerstats2">
                    <div id="stats2" class="text-white">
                        <div class="row">
							<div class="col-lg-6">
								<h6 class="text-white"><i class="fa fa-heart text-danger"></i> Health</h6>
								<div class="progress position-relative mb-2 mb-lg-0" style="height: 22px; background-color: rgba(0,0,0,0.4);">
									<div class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width: <?php echo percent($rowu['health'], 100); ?>%;"></div>
									<span class="progress-text"><?php echo $rowu['health']; ?> / 100</span>
								</div>
							</div>
							<div class="col-lg-6">
								<h6 class="text-white"><i class="fa fa-bolt text-warning"></i> Energy</h6>
								<div class="progress position-relative" style="height: 22px; background-color: rgba(0,0,0,0.4);">
									<div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" style="width: <?php echo percent($rowu['energy'], 100); ?>%;"></div>
									<span class="progress-text"><?php echo $rowu['energy']; ?> / 100</span>
								</div>
							</div>
						</div>             
                    </div>
                </div>
            </div>

            <!-- Right: Character Skills Panel -->
			<div class="col-12 col-lg-3 user-stats">
				<div class="card bg-white bg-opacity-95 card-body mb-0 shadow" id="playerskills">
					<div id="skills">
						<h6 class="text-center fw-bold text-dark mb-2">Character's Skills</h6>
						<hr class="my-2" />

						<!-- Power -->
						<div class="mb-2">
							<div class="d-flex justify-content-between align-items-center mb-1">
								<span class="fw-semibold small"><i class="fa fa-child text-warning me-1"></i> Power</span>
								<span class="badge bg-warning text-dark border"><?php echo $rowu['power']; ?> / <?php echo $row['max_power']; ?></span>
							</div>
							<div class="progress position-relative" style="height: 18px; background-color: rgba(0,0,0,0.1);">
								<div class="progress-bar progress-bar-striped progress-bar-animated bg-warning" style="width: <?php echo percent($rowu['power'], $row['max_power']); ?>%;"></div>
							</div>
						</div>

						<!-- Agility -->
						<div class="mb-2">
							<div class="d-flex justify-content-between align-items-center mb-1">
								<span class="fw-semibold small"><i class="fa fa-retweet text-danger me-1"></i> Agility</span>
								<span class="badge bg-danger text-white border"><?php echo $rowu['agility']; ?> / <?php echo $row['max_agility']; ?></span>
							</div>
							<div class="progress position-relative" style="height: 18px; background-color: rgba(0,0,0,0.1);">
								<div class="progress-bar progress-bar-striped progress-bar-animated bg-danger" style="width: <?php echo percent($rowu['agility'], $row['max_agility']); ?>%;"></div>
							</div>
						</div>

						<!-- Endurance -->
						<div class="mb-2">
							<div class="d-flex justify-content-between align-items-center mb-1">
								<span class="fw-semibold small"><i class="fa fa-heartbeat text-success me-1"></i> Endurance</span>
								<span class="badge bg-success text-white border"><?php echo $rowu['endurance']; ?> / <?php echo $row['max_endurance']; ?></span>
							</div>
							<div class="progress position-relative" style="height: 18px; background-color: rgba(0,0,0,0.1);">
								<div class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width: <?php echo percent($rowu['endurance'], $row['max_endurance']); ?>%;"></div>
							</div>
						</div>

						<!-- Intelligence -->
						<div class="mb-0">
							<div class="d-flex justify-content-between align-items-center mb-1">
								<span class="fw-semibold small"><i class="fab fa-usb text-info me-1"></i> Intelligence</span>
								<span class="badge bg-info text-white border"><?php echo $rowu['intelligence']; ?> / <?php echo $row['max_intelligence']; ?></span>
							</div>
							<div class="progress position-relative" style="height: 18px; background-color: rgba(0,0,0,0.1);">
								<div class="progress-bar progress-bar-striped progress-bar-animated bg-info" style="width: <?php echo percent($rowu['intelligence'], $row['max_intelligence']); ?>%;"></div>
							</div>
						</div>

					</div>
				</div>
			</div>

        </div>
    </div>
        
    <div class="container-fluid px-0 mb-3">
        <div class="row align-items-center g-0 py-2 px-3 shadow-sm" style="background-color: #f8f9fa; border-bottom: 1px solid #dee2e6;">
            
            <!-- Tip Label / Badge -->
            <div class="col-lg-2 col-md-3 col-12 text-center text-md-start py-1">
                <span class="badge bg-danger px-3 py-2 w-100 fs-6 shadow-sm">
                    <i class="fa fa-info-circle me-1"></i> Useful Tips:
                </span>
            </div>

            <!-- Tip Content Area -->
            <div class="col-lg-6 col-md-5 col-12 text-dark overflow-hidden py-1 px-md-3">
<?php
    if ($row['tips_effect'] == 1) {
?>
                <marquee behavior="scroll" direction="left" scrollamount="5" class="mb-0 text-dark fw-medium">
                    <span>
<?php
        $querygt = mysqli_query($mysqli, "SELECT * FROM `tips` ORDER BY rand()");
        while ($rowgt = mysqli_fetch_assoc($querygt)) {
            echo $rowgt['tip'];
            echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; • &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
        }
?>
                    </span>
                </marquee>
<?php
    } else {
?>
                <div id="random_text" class="text-dark fw-medium text-center text-md-start text-truncate"></div>
				<script>
				var textarray = [
<?php
        $querygt  = mysqli_query($mysqli, "SELECT * FROM `tips` ORDER BY rand()");
        $querygtc = mysqli_num_rows($querygt);
        $i        = 0;
        while ($rowgt = mysqli_fetch_assoc($querygt)) {
            echo '"';
            echo $rowgt['tip'];
            echo '"';
            
            if ($i + 1 != $querygtc) {
                echo ',';
            }
            
            $i++;
        }
?>
];

function RndText() 
{
    var rannum = Math.floor(Math.random() * textarray.length);
    
    $('#random_text').fadeOut('fast', function() { 
        $(this).text(textarray[rannum]).fadeIn('fast');
    });
}

$(function() {
    RndText(); 
});
var inter = setInterval(function() { RndText(); }, 4000);
				</script>
<?php
    }
?>
            </div>

            <!-- Online Players Button -->
<?php
    $timeon  = time() - 60;
    $queryop = mysqli_query($mysqli, "SELECT * FROM `players` WHERE timeonline>$timeon");
    $countop = mysqli_num_rows($queryop);
?>
            <div class="col-lg-2 col-md-2 col-6 py-1 px-1" id="onlineplayers">
                <div id="online">
                    <a href="leaderboard.php?tab=onlineplayers" class="btn btn-sm btn-success w-100 shadow-sm">
						<i class="fa fa-users"></i> Online <span class="badge bg-info text-dark ms-1"><?php echo $countop; ?></span>
					</a>
                </div>
            </div>
            
            <!-- Chat Action Button -->
            <div class="col-lg-2 col-md-2 col-6 py-1 px-1">
                <button type="button" class="btn btn-sm btn-primary w-100 shadow-sm" data-toggle="sidebar" data-target=".sidebar-right">
					<i class="fa fa-comments"></i> Chat
				</button>
            </div>

        </div>
    </div>
	
    <div class="col-md-3 sidebar sidebar-right sidebar-animate">
        <div class="row">
            <div class="col-md-10">
                <h4><i class="fa fa-comments"></i> Chat</h4>
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-sm btn-danger float-end" data-toggle="sidebar" data-target=".sidebar-right">
					<i class="fa fa-times"></i>
				</button>
            </div>
        </div>
        <hr />
        
        <form id="gchat" action="ajax.php" method="post">
            <textarea placeholder="Write a message" name="chatmessage" class="form-control" required></textarea>
            <button type="submit" name="post_chatmessage" class="btn btn-primary btn-md col-12 mb-1"><i class="fa fa-paper-plane"></i> Send</button>
        </form><br />
        
<script type="text/javascript">
    var frm = $('#gchat');
    frm.submit(function (ev) {
        $.ajax({
            type: frm.attr('method'),
            url: frm.attr('action'),
            data: frm.serialize(),
            success: function (data) {
                document.getElementById("gchat").reset();
            }
        });

        ev.preventDefault();
    });
</script>

<div id="globalchat">
	<div id="chat">
<?php
    $gtday   = date("d");
    $gtmonth = date("n");
    $gtyear  = date("Y");
    
    $gthour   = date("H");
    $gtminute = date("i");
    
    $querygc = mysqli_query($mysqli, "SELECT * FROM `global_chat` ORDER BY id DESC LIMIT 15");
    while ($rowgc = mysqli_fetch_assoc($querygc)) {
        $author_id = $rowgc['player_id'];
        $querygcp  = mysqli_query($mysqli, "SELECT * FROM `players` WHERE id='$author_id' LIMIT 1");
        $rowgcp    = mysqli_fetch_assoc($querygcp);
?>
        <div class="card">
            <div class="card-header">
                <img src="<?php
        echo $rowgcp['avatar'];
?>" width="8%">&nbsp;&nbsp;<strong><a href="player.php?id=<?php
        echo $author_id;
?>"><?php
        echo $rowgcp['username'];
?></a></strong>
<?php
        if ($rowgc['player_id'] == $rowu['id'] OR $rowu['role'] == 'Admin') {
?>
            <a href="?delchat_id=<?php
            echo $rowgc['id'];
?>" class="btn btn-danger btn-sm float-end" title="Delete"><i class="fa fa-trash"></i></a>
<?php
        }
?>
			</div>
            <div class="card-body"><?php
        echo emoticons($rowgc['message']);
?></div>
            <div class="card-footer">
                <i><i class="fas fa-clock"></i> 
<?php
        $mgetdate = date_parse_from_format("d F Y", $rowgc['date']);
        $mgettime = date_parse_from_format("H:i", $rowgc['time']);
        $mday     = $mgetdate["day"];
        $mmonth   = $mgetdate["month"];
        $myear    = $mgetdate["year"];
        $mhour    = $mgettime["hour"];
        $mminute  = $mgettime["minute"];
        
        if ($myear != $gtyear) {
            $d_year = $gtyear - $myear;
            if ($d_year == 1) {
                $gsymbol = '';
            } else {
                $gsymbol = 's';
            }
            echo '' . $d_year . ' year' . $gsymbol . ' ago';
        } else {
            if ($mmonth != $gtmonth) {
                $d_month = $gtmonth - $mmonth;
                if ($d_month == 1) {
                    $gsymbol = '';
                } else {
                    $gsymbol = 's';
                }
                echo '' . $d_month . ' month' . $gsymbol . ' ago';
            } else {
                if ($mday != $gtday) {
                    $d_day = $gtday - $mday;
                    if ($d_day == 1) {
                        $gsymbol = '';
                    } else {
                        $gsymbol = 's';
                    }
                    echo '' . $d_day . ' day' . $gsymbol . ' ago';
                } else {
                    if ($mhour != $gthour) {
                        $d_hour = $gthour - $mhour;
                        if ($d_hour == 1) {
                            $gsymbol = '';
                        } else {
                            $gsymbol = 's';
                        }
                        echo '' . $d_hour . ' hour' . $gsymbol . ' ago';
                    } else {
                        if ($mminute != $gtminute) {
                            $d_minute = $gtminute - $mminute;
                            if ($d_minute == 1) {
                                $gsymbol = '';
                            } else {
                                $gsymbol = 's';
                            }
                            echo '' . $d_minute . ' minute' . $gsymbol . ' ago';
                        } else {
                            echo 'Just Now';
                        }
                    }
                }
            }
        }
        
?></i>
            </div>
        </div><br />
<?php
    }
?> 
	</div>
</div>

    </div>
	
<?php
if ($rowu['role'] != 'VIP') {
    $queryah = mysqli_query($mysqli, "SELECT * FROM `ads` WHERE position='Header' ORDER BY RAND() LIMIT 1");
    while ($rowah = mysqli_fetch_array($queryah)) {
        echo html_entity_decode($rowah['code']);
    }
}
?>
<?php
}

function footer()
{
    require "config.php";
    
    $query = mysqli_query($mysqli, "SELECT * FROM `settings` WHERE id='1'");
    $rowst = mysqli_fetch_assoc($query);
	
	// Check if the user is logged in
    if (isset($_SESSION['username'])) {
        $uname = $_SESSION['username'];
        $suser = mysqli_query($mysqli, "SELECT * FROM `players` WHERE username='$uname'");
        $rowu = mysqli_fetch_assoc($suser);
    } else {
        $rowu = null;
    }
	
	if (!$rowu || $rowu['role'] != 'VIP') {
        $queryaf = mysqli_query($mysqli, "SELECT * FROM `ads` WHERE position='Footer' ORDER BY RAND()");
        while ($rowaf = mysqli_fetch_array($queryaf)) {
            echo html_entity_decode($rowaf['code']);
        }
    }
?>

<?php
if (!$rowu || $rowu['role'] != 'VIP') {
    $queryaf = mysqli_query($mysqli, "SELECT * FROM `ads` WHERE position='Footer' ORDER BY RAND() LIMIT 1");
    while ($rowaf = mysqli_fetch_array($queryaf)) {
        echo html_entity_decode($rowaf['code']);
    }
}
?>
	
    <footer class="footer clearfix mt-3">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="float-start small">Powered by: 
                        <a href="https://codecanyon.net/item/vcity-online-browser-game/21398810?ref=Antonov_WEB" target="_blank">
                            <b title="vCity - Online Browser Game Platform">vCity</b>
                        </a>
                    </div>

                    <!-- Language Selector Wrapper -->
                    <div class="footer-lang-wrapper">
                        <div id="google_translate_element" style="display: none !important;"></div>

                        <div class="dropup custom-lang-dropdown">
                            <button class="btn btn-sm dropdown-toggle d-flex align-items-center gap-2 px-3 py-2" type="button" id="langDropdownBtn" data-bs-toggle="dropdown" aria-expanded="false">
                                <span id="current-lang-flag">🌐</span> <span id="current-lang-text">Language</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-lg p-2 text-dark bottom-100 mb-2" aria-labelledby="langDropdownBtn" style="max-height: 300px; overflow-y: auto; min-width: 280px; z-index: 10000;">
                                <li class="px-2 pb-2 border-bottom mb-2 sticky-top bg-white">
                                    <input type="text" class="form-control form-control-sm" id="langSearchInput" placeholder="Search language...">
                                </li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="en" data-flag="🇺🇸">🇺🇸 English</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="de" data-flag="🇩🇪">🇩🇪 Deutsch</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="fr" data-flag="🇫🇷">🇫🇷 Français</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="es" data-flag="🇪🇸">🇪🇸 Español</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="it" data-flag="🇮🇹">🇮🇹 Italiano</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="ru" data-flag="🇷🇺">🇷🇺 Русский</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="tr" data-flag="🇹🇷">🇹🇷 Türkçe</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="ro" data-flag="🇷🇴">🇷🇴 Română</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="bg" data-flag="🇧🇬">🇧🇬 Български</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="el" data-flag="🇬🇷">🇬🇷 Ελληνικά</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="pl" data-flag="🇵🇱">🇵🇱 Polski</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="nl" data-flag="🇳🇱">🇳🇱 Nederlands</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="pt" data-flag="🇵🇹">🇵🇹 Português</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="uk" data-flag="🇺🇦">🇺🇦 Українська</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="cs" data-flag="🇨🇿">🇨🇿 Čeština</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="hu" data-flag="🇭🇺">🇭🇺 Magyar</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="sr" data-flag="🇷🇸">🇷🇸 Српски</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="hr" data-flag="🇭🇷">🇭🇷 Hrvatski</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="sv" data-flag="🇸🇪">🇸🇪 Svenska</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="no" data-flag="🇳🇴">🇳🇴 Norsk</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="da" data-flag="🇩🇰">🇩🇰 Dansk</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="fi" data-flag="🇫🇮">🇫🇮 Suomi</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="zh-CN" data-flag="🇨🇳">🇨🇳 简体中文 (Chinese)</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="ja" data-flag="🇯🇵">🇯🇵 日本語 (Japanese)</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="ko" data-flag="🇰🇷">🇰🇷 한국어 (Korean)</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="ar" data-flag="🇸🇦">🇸🇦 العربية (Arabic)</a></li>
                                <li><a class="divider dropdown-divider"></a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="hi" data-flag="🇮🇳">🇮🇳 हिन्दी (Hindi)</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="vi" data-flag="🇻🇳">🇻🇳 Tiếng Việt</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="th" data-flag="🇹🇭">🇹🇭 ภาษาไทย</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="id" data-flag="🇮🇩">🇮🇩 Bahasa Indonesia</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="he" data-flag="🇮🇱">🇮🇱 עברית (Hebrew)</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="pt" data-flag="🇧🇷">🇧🇷 Português (Brasil)</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="es" data-flag="🇲🇽">🇲🇽 Español (Latinoamérica)</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-lang="sw" data-flag="🇰🇪">🇰🇪 Kiswahili</a></li>
                            </ul>
                        </div>
                    </div>

                    <div class="float-end">&copy; <?php echo date("Y"); ?> <?php echo $rowst['title']; ?></div>
                    <a href="#" class="go-top"><i class="fa fa-arrow-up"></i></a>
                </div>
            </div>
        </div>
    </footer>

    <!-- JavaScript Libraries
    ================================================== -->

    <!-- Bootstrap -->
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
	
	<!-- Right Sidebar - Chat -->
    <script src="assets/js/sidebar.js"></script>
    
    <!-- Game JS -->
    <script src="assets/js/game.js"></script>
	<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>
	
<?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'leaderboard.php' OR basename($_SERVER['SCRIPT_NAME']) == 'messages.php' OR basename($_SERVER['SCRIPT_NAME']) == 'crews.php') {
		echo '
		<!-- DataTables -->	
		<script src="https://cdn.datatables.net/v/bs5/dt-2.3.6/r-3.0.7/datatables.min.js" integrity="sha384-kaZ+iJzJswzyfwjCUbQ8lHhs+sDRJY+BFqOiulz8hZr1N6xk11TrmLlXtRubd+11" crossorigin="anonymous"></script>
';
    }
?>

<?php
    if (basename($_SERVER['SCRIPT_NAME']) == 'messages.php' OR basename($_SERVER['SCRIPT_NAME']) == 'donate-resources.php') {
        echo '
	<!-- Select2 -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>';
    }
?>

</body>
</html>
<?php
}
?>