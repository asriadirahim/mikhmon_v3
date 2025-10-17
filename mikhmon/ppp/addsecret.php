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

  if (isset($_POST['name'])) {
    $name = ($_POST['name']);
    $password = ($_POST['password']);
    $profile = ($_POST['profile']);
    $service = ($_POST['service']);
    $localaddress = ($_POST['localaddress']);
    $remoteaddress = ($_POST['remoteaddress']);
    $parentqueue = ($_POST['parentqueue']);
    $datalimitin = ($_POST['datalimitin']);
    $mbgbin = ($_POST['mbgbin']);
    $datalimitout = ($_POST['datalimitout']);
    $mbgbout = ($_POST['mbgbout']);
    $disabled = ($_POST['disabled']);
    $comment = ($_POST['comment']);
    
    // Calculate byte limits
    $limitbytesin = ($datalimitin > 0) ? ($datalimitin * $mbgbin) : "";
    $limitbytesout = ($datalimitout > 0) ? ($datalimitout * $mbgbout) : "";
    
    $addParams = array(
      "name" => "$name",
      "password" => "$password"
    );
    
    if ($profile != "") {
      $addParams["profile"] = "$profile";
    }
    if ($service != "") {
      $addParams["service"] = "$service";
    }
    if ($localaddress != "") {
      $addParams["local-address"] = "$localaddress";
    }
    if ($remoteaddress != "") {
      $addParams["remote-address"] = "$remoteaddress";
    }
    if ($parentqueue != "") {
      $addParams["parent-queue"] = "$parentqueue";
    }
    if ($limitbytesout != "") {
      $addParams["limit-bytes-out"] = "$limitbytesout";
    }
    if ($limitbytesin != "") {
      $addParams["limit-bytes-in"] = "$limitbytesin";
    }
    if ($disabled == "yes") {
      $addParams["disabled"] = "yes";
    }
    if ($comment != "") {
      $addParams["comment"] = "$comment";
    }
    
    $API->comm("/ppp/secret/add", $addParams);
    
    $getuser = $API->comm("/ppp/secret/print", array(
      "?name" => "$name",
    ));
    $uid = $getuser[0]['.id'];
    echo "<script>window.location='./?ppp-secret=" . $uid . "&session=" . $session . "'</script>";
  }

?>

<div class="row">
<div class="col-12">
<div class="card box-bordered">
  <div class="card-header">
  <h3><i class="fa fa-user-plus"></i> <?= $_add ?> PPP Secret <small id="loader" style="display: none;" ><i><i class='fa fa-circle-o-notch fa-spin'></i> <?= $_processing ?> </i></small></h3> 
  </div>
  <div class="card-body">
<form autocomplete="off" method="post" action="">  
  <div>
    <a class='btn bg-warning' href='./?ppp=secrets&session=<?= $session ?>'> <i class='fa fa-close'></i> <?= $_close ?></a>
    <button type="submit" onclick="loader()" class="btn bg-primary" name="save"><i class="fa fa-save"></i> <?= $_save ?></button>
  </div>
  <br>
  <table class="table">
    <tr><td class="align-middle"><?= $_user_name ?></td><td><input class="form-control" type="text" id="name" name="name" autocomplete="off" placeholder="Username" required></td></tr>
    <tr><td class="align-middle"><?= $_password ?></td>
        <td>
          <div class="input-group">
            <div class="input-group-11 col-box-9">
              <input class="group-item group-item-l" type="password" id="passUser" name="password" autocomplete="off" placeholder="Password" required>
            </div>
            <div class="input-group-1 col-box-3">
              <div class="group-item group-item-r" style="padding:4.2px; text-align: center; height: 28px; display: flex; align-items: center; justify-content: center;">
                <input type="checkbox" id="showPassword" name="showPassword" onclick="PassUser()">
              </div>
            </div>
          </div>
        </td>
    </tr>
    <tr><td class="align-middle"><?= $_profile ?></td>
        <td><select class="form-control" name="profile">
        <option value="">Select Profile</option>
        <?php
        for ($i = 0; $i < count($getprofile); $i++) {
          $profilename = $getprofile[$i]['name'];
          echo '<option value="' . $profilename . '">' . $profilename . '</option>';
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
          echo '<option value="' . $servicename . '">' . $servicename . '</option>';
        }
        ?>
        </select></td>
    </tr>
    <tr>
      <td class="align-middle">Limit Bytes In</td><td>
        <div class="input-group">
          <div class="input-group-10 col-box-9">
            <input class="group-item group-item-l" type="number" min="0" max="9999" name="datalimitin" value="0">
          </div>
            <div class="input-group-2 col-box-3">
                <select style="padding:4.2px;" class="group-item group-item-r" name="mbgbin" required="1">
                  <option value=1048576>MB</option>
                  <option value=1073741824>GB</option>
                </select>
            </div>
        </div>
      </td>
    </tr>
    <tr>
      <td class="align-middle">Limit Bytes Out</td><td>
        <div class="input-group">
          <div class="input-group-10 col-box-9">
            <input class="group-item group-item-l" type="number" min="0" max="9999" name="datalimitout" value="0">
          </div>
            <div class="input-group-2 col-box-3">
                <select style="padding:4.2px;" class="group-item group-item-r" name="mbgbout" required="1">
                  <option value=1048576>MB</option>
                  <option value=1073741824>GB</option>
                </select>
            </div>
        </div>
      </td>
    </tr>
    <tr><td class="align-middle">Local Address</td><td><input class="form-control" type="text" id="localaddress" name="localaddress" placeholder="Local Address"></td></tr>
    <tr><td class="align-middle">Remote Address</td><td><input class="form-control" type="text" id="remoteaddress" name="remoteaddress" placeholder="Remote Address"></td></tr>
    <tr><td class="align-middle"><?= $_comment ?></td><td><input class="form-control" type="text" name="comment" placeholder="Comment"></td></tr>
    <tr><td class="align-middle">Disabled</td>
        <td><select class="form-control" name="disabled">
        <option value="no">No</option>
        <option value="yes">Yes</option>
        </select></td>
    </tr>
  </table>
</form>
</div>
</div>
</div>
</div>

<?php } ?>