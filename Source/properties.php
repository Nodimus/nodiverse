<?php
require "core.php";
head();

$uname     = $_SESSION['username'];
$suser     = mysqli_query($mysqli, "SELECT * FROM `players` WHERE username='$uname' LIMIT 1");
$rowu      = mysqli_fetch_assoc($suser);
$player_id = $rowu['id'];

if (isset($_GET['buy-id'])) {
    
    $property_id = (int) $_GET['buy-id'];
    
    $queryps = mysqli_query($mysqli, "SELECT * FROM `properties` WHERE id = '$property_id' LIMIT 1");
    $countps = mysqli_num_rows($queryps);
    if ($countps > 0) {
        $rowps = mysqli_fetch_assoc($queryps);
        
        $querypuc = mysqli_query($mysqli, "SELECT * FROM `player_properties` WHERE property_id = '$property_id' AND player_id='$player_id' LIMIT 1");
        $countpuc = mysqli_num_rows($querypuc);
        if ($countpuc > 0) {
            $owned = 'Yes';
        } else {
            $owned = 'No';
        }
        
        $money   = $rowps['money'];
        $gold    = $rowps['gold'];
        $respect = $rowps['respect'];
        $vip     = $rowps['vip'];
		
		if ($vip == "Yes" && $rowu['role'] != "VIP") {
			$vippr = "Yes";
		} else {
			$vippr = "No";
		}
		
        if ($rowps['format'] == "Hours") {
            $profittime = time() + ($rowps['time'] * 3600);
        }
        if ($rowps['format'] == "Minutes") {
            $profittime = time() + ($rowps['time'] * 60);
        }
        
        if ($rowu['money'] >= $rowps['money'] && $rowu['gold'] >= $rowps['gold'] && $rowu['level'] >= $rowps['min_level'] && $owned == 'No' && $vippr == 'No') {
            
            $property_pay = mysqli_query($mysqli, "UPDATE `players` SET money=money-'$money', gold=gold-'$gold', respect=respect+'$respect' WHERE id='$player_id'");
            $property_buy = mysqli_query($mysqli, "INSERT INTO `player_properties` (player_id, property_id, profittime)
VALUES ('$player_id', '$property_id', '$profittime')");
            
            echo '
        <script type="text/javascript">
            $(document).ready(function() {
                $("#buy-property").modal(\'show\');
            });
        </script>

        <div id="buy-property" class="modal fade">
            <div class="modal-dialog modal-md">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Buying Property</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <center>
                            <h4><span class="badge bg-info">You successfully purchased this property</span></h4><br />
                            <div class="row">
                                <div class="col-md-4">
                                    <img src="images/icons/money.png" width="30%"><br />
                                    <h5>Money: <br /><hr /><span class="badge bg-secondary">- ' . $money . '</span></h5>
                                </div>
                                <div class="col-md-4">
                                    <img src="images/icons/gold1.png" width="30%"><br />
                                    <h5>Gold: <br /><hr /><span class="badge bg-secondary">- ' . $gold . '</span></h5>
                                </div>
                                <div class="col-md-4">
                                    <img src="images/icons/respect.png" width="30%"><br />
                                    <h5>Respect: <br /><hr /><span class="badge bg-secondary">+ ' . $respect . '</span></h5>
                                </div>
                            </div><br />
                            <button type="button" class="btn btn-success btn-md col-12" data-bs-dismiss="modal" aria-hidden="true"><i class="fab fa-get-pocket"></i> Okay</button>
                        </center>
                    </div>
                </div>
            </div>
        </div>';
            
        }
        
    }
}

if (isset($_GET['take-profit'])) {
    
    $property_id = (int) $_GET['take-profit'];
    
    $queryps = mysqli_query($mysqli, "SELECT * FROM `properties` WHERE id = '$property_id' LIMIT 1");
    $countps = mysqli_num_rows($queryps);
    if ($countps > 0) {
        $rowps = mysqli_fetch_assoc($queryps);
        
        $querypuc = mysqli_query($mysqli, "SELECT * FROM `player_properties` WHERE property_id = '$property_id' AND player_id='$player_id' LIMIT 1");
        $countpuc = mysqli_num_rows($querypuc);
        $rowpuc   = mysqli_fetch_assoc($querypuc);
        if ($countpuc > 0) {
            $owned = 'Yes';
        } else {
            $owned = 'No';
        }
        
        $income = $rowps['income'];
        
        if ($rowps['format'] == "Hours") {
            $profittime = time() + ($rowps['time'] * 3600);
        }
        if ($rowps['format'] == "Minutes") {
            $profittime = time() + ($rowps['time'] * 60);
        }
        
        if ($owned == 'Yes' && time() >= $rowpuc['profittime']) {
            
            $profit_pay = mysqli_query($mysqli, "UPDATE `players` SET money=money+'$income', respect=respect+'200' WHERE id='$player_id'");
            $new_pay    = mysqli_query($mysqli, "UPDATE `player_properties` SET profittime='$profittime' WHERE property_id='$property_id' AND player_id='$player_id'");
            
            echo '
        <script type="text/javascript">
            $(document).ready(function() {
                $("#property-profit").modal(\'show\');
            });
        </script>

        <div id="property-profit" class="modal fade">
            <div class="modal-dialog modal-md">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Property Profit</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <center>
                            <div class="row">
                                <div class="col-md-2"></div>
                                <div class="col-md-8">
                                    <img src="' . $rowps['image'] . '" width="80%"><br />
                                </div>                               
                                <div class="col-md-2"></div>
                            </div><br />
                            <div class="row">
                                <div class="col-md-12">
                                    <img src="images/icons/money.png" width="10%"><br />
                                    <h5>Money: <br /><hr />
										<span class="badge bg-secondary">+ ' . $income . '</span>
									</h5>
                                </div>
                            </div><br />
                            <button type="button" class="btn btn-success btn-md col-12" data-bs-dismiss="modal" aria-hidden="true"><i class="fab fa-get-pocket"></i> Okay</button>
                        </center>
                    </div>
                </div>
            </div>
        </div>';
            
        }
        
    }
}
?>
<div class="container-fluid">
	<div class="col-md-12 card bg-light card-body">

		<center><h4><i class="fa fa-building"></i> Properties</h4></center>

		<div class="row">
<?php
$querypb = mysqli_query($mysqli, "SELECT * FROM `properties` ORDER BY min_level ASC");
while ($rowpb = mysqli_fetch_assoc($querypb)) {
    
    $property_id = $rowpb['id'];
    $querypbc    = mysqli_query($mysqli, "SELECT * FROM `player_properties` WHERE property_id='$property_id' AND player_id='$player_id' LIMIT 1");
    $rowpbc      = mysqli_fetch_assoc($querypbc);
    $countpbc    = mysqli_num_rows($querypbc);
?>
			<div class="col-md-6 mt-4">
				<div class="card">
					<div class="card-header">
						<h5><?php
    echo $rowpb['property'];
?> <?php
    if ($rowpb['vip'] == 'Yes') {
        echo '<span class="badge bg-warning">VIP Only</span>';
    }
?></h5>
					</div>
				
					<div class="card-body row">
						<div class="col-md-7">
							<center><img src="<?php
    echo $rowpb['image'];
?>" width="75%"></center>
						</div>
						<div class="col-md-5">
							<ul class="list-group">
								<li class="list-group-item active">
									<center>Property Details</center>
								</li>
								<li class="list-group-item"><i class="far fa-money-bill-alt"></i> Money<span class="badge bg-success float-end"><?php
    echo $rowpb['money'];
?></span></li>
								<li class="list-group-item"><i class="fa fa-inbox"></i> Gold<span class="badge bg-warning float-end"><?php
    echo $rowpb['gold'];
?></span></li>
								<li class="list-group-item"><i class="fa fa-server"></i> Required Level<span class="badge bg-info float-end"><?php
    echo $rowpb['min_level'];
?></span></li>
								<li class="list-group-item"><i class="fa fa-dollar-sign"></i> Income (Money)<span class="badge bg-danger float-end"><?php
    echo $rowpb['income'];
?></span></li>
								<li class="list-group-item"><i class="fas fa-clock"></i> Income Period<span class="badge bg-primary float-end">Every <?php
    echo $rowpb['time'];
?> <?php
    echo $rowpb['format'];
?></span></li>
							</ul>
<?php
    if ($countpbc > 0 && time() >= $rowpbc['profittime']) {
        echo '<a href="?take-profit=' . $rowpb['id'] . '"class="btn btn-warning btn-md col-12"><em class="fa fa-fw fa-check"></em> Take Profit</a>';
    } else if ($countpbc > 0 && time() < $rowpbc['profittime']) {
        $timeleft = secondsToWords($rowpbc['profittime'] - time());
        
        echo '<button class="btn btn-warning btn-md col-12 disabled">
			      <em class="fas fa-fw fa-clock"></em> ' . $timeleft . '
			  </button>';
    } else if ($rowu['money'] < $rowpb['money'] || $rowu['gold'] < $rowpb['gold'] || $rowu['level'] < $rowpb['min_level'] || $rowpb['vip'] == 'Yes' && $rowu['role'] != 'VIP') {
        echo '<button class="btn btn-danger btn-md col-12" disabled>
		          <em class="fa fa-fw fa-dollar-sign"></em>Buy
			  </button>';
    } else {
        echo '<a href="?buy-id=' . $rowpb['id'] . '" class="btn btn-success btn-md col-12">
		          <i class="fa fa-dollar-sign"></i> Buy
		      </a>';
    }
?>
						</div>
					</div>
				</div>
			</div>
<?php
}
?>
		</div>
	</div>
</div>
<?php
footer();
?>