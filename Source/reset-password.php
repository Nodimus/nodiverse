<?php
require "config.php";

if (isset($_SESSION['username'])) {
    $uname = $_SESSION['username'];
    $suser = mysqli_query($mysqli, "SELECT * FROM `players` WHERE username='$uname'");
    $count = mysqli_num_rows($suser);
    if ($count > 0) {
        echo '<meta http-equiv="refresh" content="0; url=home.php" />';
        exit;
    }
}

$_GET  = filter_input_array(INPUT_GET, FILTER_SANITIZE_SPECIAL_CHARS);
$_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_SPECIAL_CHARS);

$dirname   = $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']);
$vcity_url = (isset($_SERVER['HTTPS']) ? "https" : "http") . "://$dirname";

$query = mysqli_query($mysqli, "SELECT * FROM `settings` LIMIT 1");
$row   = mysqli_fetch_assoc($query);

if (isset($_GET["key"])) {
    $key     = $_GET["key"];
    $curDate = date("Y-m-d H:i:s");
    $query   = mysqli_query($mysqli, "SELECT * FROM `password_reset` WHERE `resetkey`='" . $key . "' LIMIT 1");
    $rowrr   = mysqli_num_rows($query);
    if ($rowrr <= 0) {
        echo '<meta http-equiv="refresh" content="0;url=' . $vcity_url . '" />';
        exit;
    } else {
        $rowrr   = mysqli_fetch_assoc($query);
        $email   = $rowrr['email'];
        $expDate = $rowrr['expiry_date'];
        if ($expDate < $curDate) {
            echo '<meta http-equiv="refresh" content="0;url=' . $vcity_url . '" />';
            exit;
        }
    }
} else {
    echo '<meta http-equiv="refresh" content="0;url=' . $vcity_url . '" />';
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="description" content="<?php echo $row['description']; ?>">
    <meta name="author" content="Antonov_WEB">
    <link rel="icon" href="assets/img/favicon.png">

    <title><?php echo $row['title']; ?></title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
	
    <!-- Game CSS -->
    <link href="assets/css/game.css" rel="stylesheet">

    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.7.2/css/all.css">
</head>

<body>

    <nav class="navbar navbar-dark bg-dark navbar-expand-md">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <i class="fa fa-building"></i> <i class="fa fa-car"></i> <i class="fa fa-users"></i> <?php echo $row['title']; ?>
            </a>
            <button type="button" class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#navbar" aria-controls="navbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div id="navbar" class="navbar-collapse collapse justify-content-md-end">
                <ul class="navbar-nav">
                    <li class="nav-item"><a href="index.php#home" class="nav-link text-center"><i class="fa fa-home fa-lg d-block mb-1"></i> Home</a></li>
                    <li class="nav-item"><a href="index.php#about" class="nav-link text-center"><i class="fa fa-info-circle fa-lg d-block mb-1"></i> About The Game</a></li>
                    <li class="nav-item"><a href="index.php#screenshots" class="nav-link text-center"><i class="fa fa-images fa-lg d-block mb-1"></i> Screenshots</a></li>
                    <li class="nav-item"><a href="index.php#gamelogin" class="nav-link text-center"><i class="fa fa-sign-in-alt fa-lg d-block mb-1"></i> Sign In</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row align-items-center g-4 indbgr">
            <div class="col-lg-7 text-dark">
                <h1 class="display-5 fw-bold mb-3"><i class="fa fa-building"></i> <i class="fa fa-car"></i> <i class="fa fa-users"></i> <?php echo $row['title']; ?></h1>
                <p class="lead fs-4 fw-normal"><?php echo $row['description']; ?></p>
            </div>
            
            <div class="col-lg-5" id="gamelogin">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <?php
                        $error = "No";

                        if (isset($_POST['newpass'])) {
                            $password = hash('sha256', $_POST['password']);
                            $check    = mysqli_query($mysqli, "SELECT username, email FROM `players` WHERE `email`='$email'");
                            if (mysqli_num_rows($check) <= 0) {
                                $error = "Yes";
                            } else {
                                $querysd = mysqli_query($mysqli, "UPDATE `players` SET password='$password' WHERE `email`='$email'");
                                $queryrd = mysqli_query($mysqli, "DELETE FROM `password_reset` WHERE email='$email'");
                                
                                $rowpusn              = mysqli_fetch_assoc($check);
                                $pusname              = $rowpusn['username'];
                                $_SESSION['username'] = $pusname;
                                echo '<meta http-equiv="refresh" content="0;url=home.php">';
                            }
                        }
                        ?>
                        <form action="reset-password.php?key=<?php echo $key; ?>" method="post">
                            <h5 class="card-title text-center mb-3"><i class="fa fa-key me-1"></i> Reset Password</h5>
                            <hr class="mb-4" />
                            
                            <div class="mb-3">
                                <label class="form-label">New Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa fa-fw fa-key"></i></span>
                                    <input name="password" type="password" placeholder="Password" class="form-control" <?php if ($error == "Yes") { echo 'autofocus'; } ?> required>
                                </div>
                            </div>
                            
                            <button type="submit" name="newpass" class="btn btn-info text-white w-100 mt-2 py-2 fs-6 fw-bold">
                                <i class="fa fa-save me-1"></i> Save
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer mt-auto py-3 bg-light border-top">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-4 text-start">
                    <!-- Language Selector Wrapper -->
                    <div class="footer-lang-wrapper my-0">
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
                </div>
                <div class="col-md-8 text-end text-muted small">
                    &copy; <?php echo date("Y"); ?> <?php echo $row['title']; ?>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>

	<script src="assets/js/game.js"></script>
	<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>
</body>
</html>