<?php
require("core.php");
head();

$success_message = "";

if (isset($_POST['send_mass'])) {
    $content = addslashes(htmlentities($_POST['content']));
    $gift_money = (int)$_POST['gift_money'];
    $gift_gold = (int)$_POST['gift_gold'];
    
    $date = date('d F Y');
    $time = date('H:i');
    
    // Get the admin ID sending the message
    $uname = $_SESSION['username'];
    $admin_query = mysqli_query($mysqli, "SELECT id FROM `players` WHERE username='$uname' LIMIT 1");
    $admin_row = mysqli_fetch_assoc($admin_query);
    $admin_id = $admin_row['id'];
    
    // Fetch all players
    $players_query = mysqli_query($mysqli, "SELECT id FROM `players`");
    while ($player = mysqli_fetch_assoc($players_query)) {
        $to_id = $player['id'];
        
        // Send message if content is provided
        if (!empty($content)) {
            mysqli_query($mysqli, "INSERT INTO `messages` (fromid, toid, date, time, content, viewed) VALUES ('$admin_id', '$to_id', '$date', '$time', '$content', 'No')");
        }
    }
    
    // Bulk update money and gold for all players efficiently if gifts are specified
    $update_parts = [];
    if ($gift_money > 0) {
        $update_parts[] = "money = money + $gift_money";
    }
    if ($gift_gold > 0) {
        $update_parts[] = "gold = gold + $gift_gold";
    }
    
    if (!empty($update_parts)) {
        $update_sql = "UPDATE `players` SET " . implode(', ', $update_parts);
        mysqli_query($mysqli, $update_sql);
    }
    
    $success_message = "Announcements successfully broadcasted! Message sent and/or gifts distributed to all players.";
}
?>
<div class="content-wrapper">
    <div id="content-container">
        <section class="content-header">
          <h1><i class="fas fa-paper-plane"></i> Announcements</h1>
          <ol class="breadcrumb">
             <li><a href="dashboard.php"><i class="fas fa-home"></i> Admin Panel</a></li>
             <li class="active">Announcements</li>
          </ol>
        </section>

        <section class="content">
            <div class="row">
                <div class="col-md-12">
                    <?php if (!empty($success_message)) { ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                        </div>
                    <?php } ?>

                    <form class="form-horizontal" method="post">
                        <div class="box">
                            <div class="box-header">
                                <h3 class="box-title">
									<i class="fas fa-bullhorn"></i>&nbsp;
									<i class="fas fa-gift"></i> Send Message and Rewards to All Players</h3>
                            </div>
                            <div class="box-body">
                                <div class="form-group">
                                    <label class="col-md-3 control-label">Gift Money:</label>
                                    <div class="col-md-8">
                                        <div class="input-group">
                                            <span class="input-group-addon"><i class="fas fa-dollar-sign"></i></span>
                                            <input type="number" class="form-control" name="gift_money" value="0" min="0" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="col-md-3 control-label">Gift Gold:</label>
                                    <div class="col-md-8">
                                        <div class="input-group">
                                            <span class="input-group-addon"><i class="fas fa-inbox"></i></span>
                                            <input type="number" class="form-control" name="gift_gold" value="0" min="0" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="col-md-3 control-label">Message Content:</label>
                                    <div class="col-md-8">
                                        <div class="input-group" style="width: 100%;">
                                            <textarea class="form-control" name="content" rows="6" placeholder="Enter message to all players here..."></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="panel-footer text-left">
                                <button class="btn btn-flat btn-primary" name="send_mass" type="submit"><i class="fas fa-paper-plane"></i> Send to All Players</button>
                                <button type="reset" class="btn btn-flat btn-default">Reset</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>
</div>
<?php
footer();
?>