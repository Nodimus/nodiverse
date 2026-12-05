<?php
require "config.php";

$_GET  = filter_input_array(INPUT_GET, FILTER_SANITIZE_SPECIAL_CHARS);
$_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_SPECIAL_CHARS);

if (isset($_SESSION['username'])) {
    $uname = $_SESSION['username'];
    $suser = mysqli_query($mysqli, "SELECT * FROM `players` WHERE username='$uname'");
    $count = mysqli_num_rows($suser);
    if ($count > 0) {
        echo '<meta http-equiv="refresh" content="0; url=home.php" />';
        exit;
    }
}

$dirname   = $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']);
$vcity_url = (isset($_SERVER['HTTPS']) ? "https" : "http") . "://$dirname";

$query = mysqli_query($mysqli, "SELECT * FROM `settings` LIMIT 1");
$row   = mysqli_fetch_assoc($query);

$timeon  = time() - 60;
$queryop = mysqli_query($mysqli, "SELECT * FROM `players` WHERE timeonline>$timeon");
$countop = mysqli_num_rows($queryop);

$querytp    = mysqli_query($mysqli, "SELECT * FROM `players`");
$counttp    = mysqli_num_rows($querytp);
$queryc_all = mysqli_query($mysqli, "SELECT * FROM `crews`");
$countc_all = mysqli_num_rows($queryc_all);
$queryf     = mysqli_query($mysqli, "SELECT * FROM `fights`");
$countf     = mysqli_num_rows($queryf);
$queryr     = mysqli_query($mysqli, "SELECT * FROM `races`");
$countr     = mysqli_num_rows($queryr);
$queryi     = mysqli_query($mysqli, "SELECT * FROM `items`");
$counti     = mysqli_num_rows($queryi);
$queryv     = mysqli_query($mysqli, "SELECT * FROM `vehicles`");
$countv     = mysqli_num_rows($queryv);

$querybp = mysqli_query($mysqli, "SELECT * FROM `players` ORDER BY respect DESC LIMIT 1");
$countbp = mysqli_num_rows($querybp);
if ($countbp > 0) {
    $rowbp       = mysqli_fetch_assoc($querybp);
    $best_player = $rowbp['username'];
} else {
    $best_player = "-";
}

$querynp = mysqli_query($mysqli, "SELECT * FROM `players` ORDER BY id DESC LIMIT 1");
$countnp = mysqli_num_rows($querynp);
if ($countnp > 0) {
    $rownp         = mysqli_fetch_assoc($querynp);
    $newest_player = $rownp['username'];
} else {
    $newest_player = "-";
}

$deftheme_id = $row['default_themeid'];
    
$querytd = mysqli_query($mysqli, "SELECT * FROM `themes` WHERE id='$deftheme_id' LIMIT 1");
$rowtd   = mysqli_fetch_assoc($querytd);
if ($rowtd['navbar_colorscheme'] == 1) {
    $navbar_cscheme = 'bg-dark text-white';
} elseif ($rowtd['navbar_colorscheme'] == 2) {
    $navbar_cscheme = 'bg-primary';
} elseif ($rowtd['navbar_colorscheme'] == 3) {
    $navbar_cscheme = 'bg-light';
} else {
    $navbar_cscheme = 'bg-dark text-white';
}
?>
<!DOCTYPE html>
<html lang="en">
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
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

	<!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"
	integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo="
	crossorigin="anonymous"></script>
	
</head>
<body>
	<main>
<?php
$runcp    = mysqli_query($mysqli, "SELECT * FROM `custom_pages` WHERE logged = 'No'");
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

        <div class="mb-3" id="indbgr">
            <div class="row">
                <div class="col-md-8 d-flex flex-column justify-content-center align-items-center" style="color: white;">
					<div class="logo-container">
						<h2 class="d-flex justify-content-center align-items-center gap-2 mb-2 fw-bold">
							<i class="fa fa-building"></i> <i class="fa fa-car"></i> <i class="fa fa-users"></i> 
							<?php echo $row['title']; ?>
						</h2>
						<h5 class="d-flex justify-content-center text-center opacity-90 fw-light mb-0">
							<?php echo $row['description']; ?>
						</h5>
					</div>
				</div>

<?php
if (isset($_POST['register'])) {
    $active2 = 'active';
    $show2   = 'show ';
} else {
    $active = 'active';
    $show   = 'show ';
}
?>
                <div class="col-lg-4" id="gamelogin">
                    <div class="card bg-light card-body mt-2 mb-2 mx-2">
                        <nav>
						<div class="nav nav-tabs nav-justified" id="sign" role="tablist">
                            <button class="nav-link <?php
echo $active;
?>" id="signin-tab" data-bs-toggle="tab" data-bs-target="#signin" role="tab" aria-controls="signin" aria-selected="true">
								<i class="fa fa-sign-in-alt"></i> Sign In</button>
                            <button class="nav-link <?php
echo $active2;
?>" id="signup-tab" data-bs-toggle="tab" data-bs-target="#signup" role="tab" aria-controls="singup" aria-selected="false">
								<i class="fa fa-user-plus"></i> Sign Up</button>
                        </div>
						</nav><br />
						
						<div class="tab-content" id="signContent">
							<div class="tab-pane fade <?php
echo $show . ' ' . $active;
?>" id="signin" role="tabpanel" aria-labelledby="signin-tab">
<?php
$error = "No";

if (isset($_POST['signin'])) {
    $username = mysqli_real_escape_string($mysqli, $_POST['username']);
    $password = hash('sha256', $_POST['password']);
    $check    = mysqli_query($mysqli, "SELECT username, password, role FROM `players` WHERE `username`='$username' AND password='$password'");
    $checkrow = mysqli_fetch_assoc($check);
	if (mysqli_num_rows($check) > 0) {
		
		if($checkrow['role'] == "Banned"){
			echo '<div class="alert alert-warning">
					<i class="fa fa-exclamation-circle"></i> Your account is <strong>Banned</strong>.
				  </div>';
		} else {
		
			$_SESSION['username'] = $username;
			echo '<meta http-equiv="refresh" content="0;url=home.php">';
		}
    } else {
        echo '
		<div class="alert alert-danger">
              <i class="fa fa-exclamation-circle"></i> The entered <strong>Username</strong> or <strong>Password</strong> is incorrect.
        </div>';
        $error = "Yes";
    }
}
?>
                        <form action="" method="post">
                            <label class="form-label">Username</label>
                            <div class="input-group mb-2">
                                <div class="input-group-text"><em class="fa fa-fw fa-user"></em></div>
                                <input name="username" type="text" placeholder="Username" class="form-control" <?php
if ($error == "Yes") {
    echo 'autofocus';
}
?> required>
                                
                            </div>
							
                            <label class="form-label">Password</label>
                            <div class="input-group mb-2">
                                <div class="input-group-text"><em class="fa fa-fw fa-key"></em></div>
                                <input name="password" type="password" placeholder="Password" class="form-control" required>
                            </div>
							
							<center>
								<a href="#forgotpass" type="button" data-bs-toggle="modal" data-bs-target="#forgotpass">Forgot Password?</a>
							</center><br />
                            <div class="btn-toolbar">
                                <button type="submit" name="signin" class="btn btn-info text-white btn-md col-12"><i class="fa fa-sign-in-alt"></i> Sign In</button>
                            </div>
                        </form>
<?php
// Forgot Password
$error = "No";

if (isset($_POST['forgpass'])) {
    $emailf = filter_var($_POST['emailf'], FILTER_SANITIZE_EMAIL);
    $check  = mysqli_query($mysqli, "SELECT email FROM `players` WHERE `email`='$emailf'");
    if (mysqli_num_rows($check) <= 0) {
        $error = "Yes";
    } else {
		$expFormat = mktime(date("H"), date("i"), date("s"), date("m"), date("d") + 1, date("Y"));
        $expDate   = date("Y-m-d H:i:s", $expFormat);

        $key = bin2hex(random_bytes(8));
		
        mysqli_query($mysqli, "INSERT INTO `password_reset` (`email`, `resetkey`, `expiry_date`)
VALUES ('" . $emailf . "', '" . $key . "', '" . $expDate . "');");
        
        
		$subject = '' . $row['title'] . ' - Reset Password';
        $message = '<center>
                		<a href="' . $vcity_url . '" title="Visit ' . $row['title'] . '" target="_blank">
							<h1>' . $row['title'] . ' - Reset Password</h1>
                		</a><br />

                		<h2>Please click on the following link to reset your password: </h2>
						<p><a href="' . $vcity_url . '/reset-password.php?key=' . $key . '">' . $vcity_url . '/reset-password.php?key=' . $key . '</a></p>
                	</center>';
        $headers = 'MIME-Version: 1.0' . "\r\n";
        $headers .= 'Content-type: text/html; charset=utf-8' . "\r\n";
        $headers .= 'From: ' . $row['system_email'] . '';
        @mail($emailf, $subject, $message, $headers);
        
        echo '<div class="alert alert-primary">
				<i class="fa fa-envelope"></i> An email with instructions has been sent
              </div>';
    }
}
?>
<div class="modal fade" id="forgotpass" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title" id="staticBackdropLabel">Forgot Password?</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
				<form action="" method="post">
                    <div class="form-group">
                        <span style="width:100%;">E-Mail Address</span>
                        <div class="input-group">
                            <div class="input-group-text"><em class="fa fa-fw fa-envelope"></em></div>
                            <input name="emailf" type="text" placeholder="E-Mail Address" class="form-control" <?php
if ($error == "Yes") {
    echo 'autofocus';
}
?> required>
                        </div><br />
						<div class="btn-toolbar">
                            <button type="submit" name="forgpass" class="btn btn-info text-white btn-md col-12">
								<i class="fa fa-sign-in-alt"></i> Reset Password
							</button>
                        </div>
					</div>
                </form>
</div>
    </div>
  </div>
</div>
						</div>
						
						<div class="tab-pane fade <?php
echo $show2 . ' ' . $active2;
?>" id="signup" role="tabpanel" aria-labelledby="signup-tab">
<?php
if (isset($_POST['register'])) {
	$captcha;
    $username = $_POST['username'];
    $password = hash('sha256', $_POST['password']);
    $email    = $_POST['email'];
    if (isset($_POST['g-recaptcha-response'])) {
        $captcha = $_POST['g-recaptcha-response'];
    }
    if ($captcha) {
        $url          = 'https://www.google.com/recaptcha/api/siteverify?secret=' . urlencode($row['gcaptcha_secretkey']) . '&response=' . urlencode($captcha);
        $response     = file_get_contents($url);
        $responseKeys = json_decode($response, true);
        //if ($responseKeys["success"]) { // Causing issues on some hosts
            
            $sql = mysqli_query($mysqli, "SELECT username FROM `players` WHERE username='$username'");
            if (mysqli_num_rows($sql) > 0) {
                echo '<div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> This username is taken</div>';
            } else {
                
                $sql2 = mysqli_query($mysqli, "SELECT email FROM `players` WHERE email='$email'");
                if (mysqli_num_rows($sql2) > 0) {
                    echo '<div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i>  This E-Mail Address is taken</div>';
                } else {
                    $money    = $row['startmoney'];
                    $gold     = $row['startgold'];

                    $insert = mysqli_query($mysqli, "INSERT INTO `players` (`username`, `password`, `email`, `money`, `gold`) VALUES ('$username', '$password', '$email', '$money', '$gold')");
                    
                    $subject = 'Welcome at ' . $row['title'] . '';
                    $message = '
                                    <center>
                					<a href="' . $vcity_url . '" title="Visit ' . $row['title'] . '" target="_blank">
                					<h1>' . $row['title'] . '</h1>
                					</a><br />

                					<h2>You have successfully registered at ' . $row['title'] . '</h2><br /><br />

                					<b>Registration details:</b><br />
                					Username: ' . $username . '<b></b><br />
                					</center>
                				    ';
                    $headers = 'MIME-Version: 1.0' . "\r\n";
					$headers .= 'Content-type: text/html; charset=utf-8' . "\r\n";
					$headers .= 'From: ' . $row['system_email'] . '';
                    @mail($email, $subject, $message, $headers);
                    
                    $_SESSION['username'] = $username;
                    echo '<meta http-equiv="refresh" content="0;url=home.php">';
                }
            }
        //}
    }
}
?>
                <form action="" method="post">
                    <label class="form-label">Username</label>
					<div class="input-group mb-2">
						<div class="input-group-text"><em class="fa fa-fw fa-user"></em></div>
						<input name="username" type="text" placeholder="Username" class="form-control" required>
					</div>
					
                    <label class="form-label">E-Mail Address</label>
					<div class="input-group mb-2">
						<div class="input-group-text"><em class="fa fa-fw fa-envelope"></em></div>
                        <input name="email" type="email" placeholder="E-Mail Address" class="form-control" required>
                    </div>
                    
                    <label class="form-label">Password</label>
					<div class="input-group mb-2">
						<div class="input-group-text"><em class="fa fa-fw fa-key"></em></div>
                        <input name="password" type="password" placeholder="Password" class="form-control" required>
					</div>
					<div class="g-recaptcha" data-sitekey="<?php
echo $row['gcaptcha_sitekey'];
?>" style="width: 100%"></div><br />
                    <div class="btn-toolbar">
                        <button type="submit" name="register" class="btn btn-success btn-md col-12"><i class="fa fa-pen-square"></i> Sign Up</button>
                    </div>
                </form>
						  </div>

						</div>
                    </div>
                </div>
            </div>
        </div>

	<div class="container-fluid">
                <div class="row">
                    <div class="col-md-4" id="screenshots">
                        <div class="card bg-light card-body mb-3">
                            <center>
                                <h5><i class="fa fa-images"></i> Screenshots of the Game</h5>
                                <hr />
                            </center>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card card-body mb-3">
                                        <a href="images/screenshots/1.png" target="_blank">
                                            <img src="images/screenshots/1.png" width="100%" height="150" style="border:1px solid #BFBFBF;" />
                                        </a>
                                    </div>
                                </div>
								<div class="col-md-6">
                                    <div class="card card-body mb-3">
                                        <a href="images/screenshots/2.png" target="_blank">
                                            <img src="images/screenshots/2.png" width="100%" height="150" style="border:1px solid #BFBFBF;" />
                                        </a>
                                    </div>
                                </div>
                            </div>
							<div class="row">
                                <div class="col-md-6">
                                    <div class="card card-body mb-3">
                                        <a href="images/screenshots/3.png" target="_blank">
                                            <img src="images/screenshots/3.png" width="100%" height="150" style="border:1px solid #BFBFBF;" />
                                        </a>
                                    </div>
                                </div>
								<div class="col-md-6">
                                    <div class="card card-body mb-3">
                                        <a href="images/screenshots/4.png" target="_blank">
                                            <img src="images/screenshots/4.png" width="100%" height="150" style="border:1px solid #BFBFBF;" />
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4" id="join">
                        <div class="card bg-light card-body mb-3 shadow-sm">
							<div class="text-center mb-3">
								<h5><i class="fa fa-chart-bar"></i> Statistics</h5>
							</div>      
							
							<div class="list-group list-group-flush bg-transparent">
								<div class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-2 border-bottom-0">
									<span><i class="fas fa-check-circle text-success me-2"></i> Online Players:</span>
									<span class="badge bg-success rounded-pill px-3"><?php echo $countop; ?></span>
								</div>
								<div class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-2 border-bottom-0">
									<span><i class="fa fa-users text-primary me-2"></i> Total Players:</span>
									<span class="badge bg-primary rounded-pill px-3"><?php echo $counttp; ?></span>
								</div>
								<div class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-2 border-bottom-0">
									<span><i class="fa fa-shield-alt text-info me-2"></i> Total Crews:</span>
									<span class="badge bg-info rounded-pill px-3"><?php echo $countc_all; ?></span>
								</div>
								<div class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-2 border-bottom-0">
									<span><i class="fa fa-trophy text-warning me-2"></i> Best Player:</span>
									<span class="badge bg-danger px-3"><?php echo $best_player; ?></span>
								</div>
								<div class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-2">
									<span><i class="fa fa-user-plus text-info me-2"></i> Newest Player:</span>
									<span class="badge bg-warning text-dark px-3"><?php echo $newest_player; ?></span>
								</div>
								
								<div class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-2 border-bottom-0 mt-2">
									<span><i class="fas fa-crosshairs text-danger me-2"></i> Fights:</span>
									<span class="badge bg-danger rounded-pill px-3"><?php echo $countf; ?></span>
								</div>
								<div class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-2 border-bottom-0">
									<span><i class="fa fa-flag-checkered text-warning me-2"></i> Street Races:</span>
									<span class="badge bg-warning text-dark rounded-pill px-3"><?php echo $countr; ?></span>
								</div>
								<div class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-2 border-bottom-0">
									<span><i class="fa fa-store text-success me-2"></i> Items:</span>
									<span class="badge bg-success rounded-pill px-3"><?php echo $counti; ?></span>
								</div>
								<div class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-2 border-bottom-0">
									<span><i class="fa fa-car text-info me-2"></i> Vehicles:</span>
									<span class="badge bg-info text-white rounded-pill px-3"><?php echo $countv; ?></span>
								</div>
							</div>
						</div>
                    </div>

                    <div class="col-md-4" id="about">
                        <div class="card bg-light card-body mb-3">
                            <center>
                                <h5><i class="far fa-file-alt"></i> About the Game</h5>
                                <hr />
                            </center>
                            <?php
echo html_entity_decode($row['about']);
?>
                        </div>
                    </div>
                </div>

<?php
    $queryaf = mysqli_query($mysqli, "SELECT * FROM `ads` WHERE position='Footer' ORDER BY RAND() LIMIT 1");
    while ($rowaf = mysqli_fetch_array($queryaf)) {
        echo html_entity_decode($rowaf['code']);
    }
?>

    </div>
    <!-- /container -->

    <footer class="footer">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="small">Powered by: 
                        <a href="https://codecanyon.net/item/vcity-online-browser-game/21398810?ref=Antonov_WEB" target="_blank">
                            <b title="vCity - Online Browser Game Platform">vCity</b>
                        </a>
                    </div>
                    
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

                    <div class="small">&copy; <?php echo date("Y"); ?> <?php echo $row['title']; ?></div>
                </div>
            </div>
        </div>
        <a href="#" class="go-top"><i class="fa fa-arrow-up"></i></a>
    </footer>

    <!-- JavaScript Libraries
    ================================================== -->    

    <!-- Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
	
    <!-- Game JS -->
    <script src="assets/js/game.js"></script>
	<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>

	</main>
</body>
</html>