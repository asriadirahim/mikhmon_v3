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

  // Get IP pools from MikroTik
  try {
    $getippools = $API->comm("/ip/pool/print");
  } catch (Exception $e) {
    $getippools = array();
  }

  // Get Queue Simple from MikroTik for Parent Queue
  try {
    $allqueues = $API->comm("/queue/simple/print");
    $getqueues = array();
    
    // Filter out customer queues - only show potential parent queues
    foreach ($allqueues as $queue) {
      $queuename = $queue['name'];
      $target = isset($queue['target']) ? $queue['target'] : '';
      $comment = isset($queue['comment']) ? $queue['comment'] : '';
      
      // Skip queues that look like customer queues
      $isCustomerQueue = false;
      
      // Skip if queue name contains IP address pattern
      if (preg_match('/\b(?:\d{1,3}\.){3}\d{1,3}\b/', $queuename)) {
        $isCustomerQueue = true;
      }
      
      // Skip if target is a single IP (customer queue)
      if (preg_match('/^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}\/32$/', $target)) {
        $isCustomerQueue = true;
      }
      
      // Skip if comment contains typical customer indicators
      if (stripos($comment, 'vc-') !== false || stripos($comment, 'up-') !== false) {
        $isCustomerQueue = true;
      }
      
      // Skip if queue name looks like username (no spaces, all lowercase/numbers)
      if (preg_match('/^[a-z0-9_-]+$/', $queuename) && strlen($queuename) < 20) {
        $isCustomerQueue = true;
      }
      
      // Only add non-customer queues to the list
      if (!$isCustomerQueue) {
        $getqueues[] = $queue;
      }
    }
  } catch (Exception $e) {
    $getqueues = array();
  }

  if (isset($_POST['name'])) {
    try {
      $name = $_POST['name'];
      $localaddress = $_POST['localaddress'];
      $remoteaddress = $_POST['remoteaddress'];
      $ratelimit = $_POST['ratelimit'];
      $parentqueue = $_POST['parentqueue'];
      $onlyoneaddress = $_POST['onlyoneaddress'];
      $dnsserver = $_POST['dnsserver'];
      
      $addParams = array(
        "name" => $name
      );
      
      if ($localaddress != "") {
        $addParams["local-address"] = $localaddress;
      }
      if ($remoteaddress != "") {
        $addParams["remote-address"] = $remoteaddress;
      }
      if ($ratelimit != "") {
        $addParams["rate-limit"] = $ratelimit;
      }
      if ($parentqueue != "") {
        $addParams["parent-queue"] = $parentqueue;
      }
      if ($onlyoneaddress != "") {
        $addParams["only-one"] = $onlyoneaddress;
      }
      if ($dnsserver != "") {
        $addParams["dns-server"] = $dnsserver;
      }
      
      $API->comm("/ppp/profile/add", $addParams);
      
      echo "<script>window.location='./?ppp=profiles&session=" . $session . "'</script>";
    } catch (Exception $e) {
      echo "<div class='alert alert-danger'>Error adding PPP Profile: " . $e->getMessage() . "</div>";
    }
  }

?>

<div class="row">
<div class="col-12">
<div class="card box-bordered">
  <div class="card-header">
  <h3><i class="fa fa-plus"></i> Add PPP Profile <small id="loader" style="display: none;" ><i><i class='fa fa-circle-o-notch fa-spin'></i> <?= $_processing ?> </i></small></h3> 
  </div>
  <div class="card-body">
<form autocomplete="off" method="post" action="">  
  <div>
    <a class='btn bg-warning' href='./?ppp=profiles&session=<?= $session ?>'> <i class='fa fa-close'></i> <?= $_close ?></a>
    <button type="submit" onclick="loader()" class="btn bg-primary" name="save"><i class="fa fa-save"></i> <?= $_save ?></button>
  </div>
  <br>
  <table class="table">
    <tr><td class="align-middle"><?= $_name ?></td><td><input class="form-control" type="text" name="name"  placeholder="Profile Name" required></td></tr>
    <tr><td class="align-middle">Local Address</td><td><input class="form-control" type="text" name="localaddress" autocomplete="off" placeholder="Local Address"></td></tr>
    <tr><td class="align-middle">Remote Address</td>
        <td>
              <select class="form-control" id="ippoolselect" onchange="syncIPPool()">
                <option value="">Select IP Pool</option>
                <?php
                for ($i = 0; $i < count($getippools); $i++) {
                  $poolname = $getippools[$i]['name'];
                  $poolrange = isset($getippools[$i]['ranges']) ? $getippools[$i]['ranges'] : '';
                  echo '<option value="' . $poolname . '" data-range="' . $poolrange . '">' . $poolname . ' (' . $poolrange . ')</option>';
                }
                ?>
              </select>
        </td></tr>
    <tr><td class="align-middle">Rate Limit</td><td><input class="form-control" type="text" name="ratelimit" placeholder="Rate Limit (e.g., 1M/1M)"></td></tr>
    <tr><td class="align-middle">Parent Queue</td>
        <td>
              <select class="form-control" id="parentqueueselect" onchange="syncParentQueue()">
                <option value="">Select Parent Queue</option>
                <?php
                for ($i = 0; $i < count($getqueues); $i++) {
                  $queuename = $getqueues[$i]['name'];
                  $queuetarget = isset($getqueues[$i]['target']) ? $getqueues[$i]['target'] : '';
                  $maxlimit = isset($getqueues[$i]['max-limit']) ? $getqueues[$i]['max-limit'] : '';
                  echo '<option value="' . $queuename . '" title="Target: ' . $queuetarget . ' | Limit: ' . $maxlimit . '">' . $queuename . '</option>';
                }
                ?>
              </select>
        </td></tr>
    <tr><td class="align-middle">DNS Server</td><td><input class="form-control" type="text" name="dnsserver" placeholder="DNS Server (e.g., 8.8.8.8,8.8.4.4)"></td></tr>
    <tr><td class="align-middle">Only One Address</td>
        <td><select class="form-control" name="onlyoneaddress">
        <option value="">Default</option>
        <option value="yes">Yes</option>
        <option value="no">No</option>
        </select></td>
    </tr>
  </table>
</form>
</div>
</div>
</div>
</div>

<?php } ?>