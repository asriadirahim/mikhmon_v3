<?php
/*
 *  Copyright (C) 2025 Asriadi Rahim.
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  You should have received a copy of the GNU General Public License
 *  along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

// hide all error
error_reporting(0);

if (!isset($_SESSION["mikhmon"])) {
  header("Location:../admin.php?id=login");
} else {

  $getprofile = $API->comm("/ppp/profile/print");
  $getservice = array(
    array('name' => 'any'),
    array('name' => 'async'),
    array('name' => 'pppoe'),
    array('name' => 'pptp'),
    array('name' => 'l2tp'),
    array('name' => 'ovpn')
  );

  if (substr($secretbyname, 0, 1) == "*") {
    $secretbyname = $secretbyname;
  } elseif (substr($secretbyname, 0, 1) != "") {
    $getuser = $API->comm("/ppp/secret/print", array(
      "?name" => "$secretbyname",
    ));
    $secretbyname = $getuser[0]['.id'];
  }

  $getuser = $API->comm("/ppp/secret/print", array(
    "?.id" => "$secretbyname",
  ));
  
  if (count($getuser) == 0) {
    echo "<script>window.location='./?ppp=secrets&session=" . $session . "'</script>";
    exit();
  }
  
  $userdetails = $getuser[0];
  $uid = $userdetails['.id'];
  $uname = $userdetails['name'];
  $upass = isset($userdetails['password']) ? $userdetails['password'] : '';
  $uprofile = isset($userdetails['profile']) ? $userdetails['profile'] : '';
  $uservice = isset($userdetails['service']) ? $userdetails['service'] : '';
  $ulocaladdress = isset($userdetails['local-address']) ? $userdetails['local-address'] : '';
  $uremoteaddress = isset($userdetails['remote-address']) ? $userdetails['remote-address'] : '';
  $udisabled = isset($userdetails['disabled']) ? $userdetails['disabled'] : 'false';
  $ucomment = isset($userdetails['comment']) ? $userdetails['comment'] : '';

  if (isset($_POST['name'])) {
    $name = ($_POST['name']);
    $password = ($_POST['password']);
    $profile = ($_POST['profile']);
    $service = ($_POST['service']);
    $localaddress = ($_POST['localaddress']);
    $remoteaddress = ($_POST['remoteaddress']);
    $disabled = ($_POST['disabled']);
    $comment = ($_POST['comment']);
    
    $setParams = array(
      ".id" => "$uid",
      "name" => "$name",
      "password" => "$password"
    );
    
    if ($profile != "") {
      $setParams["profile"] = "$profile";
    }
    if ($service != "") {
      $setParams["service"] = "$service";
    }
    if ($localaddress != "") {
      $setParams["local-address"] = "$localaddress";
    }
    if ($remoteaddress != "") {
      $setParams["remote-address"] = "$remoteaddress";
    }
    if ($disabled == "yes") {
      $setParams["disabled"] = "yes";
    } else {
      $setParams["disabled"] = "no";
    }
    if ($comment != "") {
      $setParams["comment"] = "$comment";
    }
    
    $API->comm("/ppp/secret/set", $setParams);
    
    echo "<script>window.location='./?ppp-secret=" . $uid . "&session=" . $session . "'</script>";
  }
}
?>

<div class="row">
<div class="col-8">
<div class="card box-bordered">
  <div class="card-header">
  <h3><i class="fa fa-edit"></i> Edit PPP Secret: <?= $uname ?> <small id="loader" style="display: none;" ><i><i class='fa fa-circle-o-notch fa-spin'></i> <?= $_processing ?> </i></small></h3> 
  </div>
  <div class="card-body">
<form autocomplete="off" method="post" action="">  
  <div>
    <a class='btn bg-warning' href='./?ppp=secrets&session=<?= $session ?>'> <i class='fa fa-close'></i> <?= $_close ?></a>
    <button type="submit" onclick="loader()" class="btn bg-primary" name="save"><i class="fa fa-save"></i> <?= $_save ?></button>
  </div>
  <br>
  <table class="table">
    <tr><td class="align-middle"><?= $_username ?></td><td><input class="form-control" type="text" name="name" value="<?= $uname ?>" autocomplete="off" placeholder="Username" required></td></tr>
    <tr><td class="align-middle"><?= $_password ?></td>
        <td><div class="input-group">
        <input class="form-control" type="password" id="passUser" name="password" value="<?= $upass ?>" autocomplete="off" placeholder="Password" required>
        <div class="input-group-append">
          <span class="input-group-text">
          <input type="checkbox" onclick="PassUser()">
          </span>
        </div>
        </div></td>
    </tr>
    <tr><td class="align-middle"><?= $_profile ?></td>
        <td><select class="form-control" name="profile">
        <option value="">Select Profile</option>
        <?php
        for ($i = 0; $i < count($getprofile); $i++) {
          $profilename = $getprofile[$i]['name'];
          $selected = ($profilename == $uprofile) ? 'selected' : '';
          echo '<option value="' . $profilename . '" ' . $selected . '>' . $profilename . '</option>';
        }
        ?>
        </select></td>
    </tr>
    <tr><td class="align-middle"><?= $_service ?></td>
        <td><select class="form-control" name="service">
        <option value="">Select Service</option>
        <?php
        for ($i = 0; $i < count($getservice); $i++) {
          $servicename = $getservice[$i]['name'];
          $selected = ($servicename == $uservice) ? 'selected' : '';
          echo '<option value="' . $servicename . '" ' . $selected . '>' . $servicename . '</option>';
        }
        ?>
        </select></td>
    </tr>
    <tr><td class="align-middle">Local Address</td><td><input class="form-control" type="text" name="localaddress" value="<?= $ulocaladdress ?>" placeholder="Local Address (optional)"></td></tr>
    <tr><td class="align-middle">Remote Address</td><td><input class="form-control" type="text" name="remoteaddress" value="<?= $uremoteaddress ?>" placeholder="Remote Address (optional)"></td></tr>
    <tr><td class="align-middle"><?= $_comment ?></td><td><input class="form-control" type="text" name="comment" value="<?= $ucomment ?>" placeholder="Comment (optional)"></td></tr>
    <tr><td class="align-middle">Disabled</td>
        <td><select class="form-control" name="disabled">
        <option value="no" <?= ($udisabled == 'false') ? 'selected' : '' ?>>No</option>
        <option value="yes" <?= ($udisabled == 'true') ? 'selected' : '' ?>>Yes</option>
        </select></td>
    </tr>
  </table>
</form>
</div>
</div>
</div>
</div>

<?php } ?>