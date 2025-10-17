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

  $session = $_GET['session'];
  $profilename = $_GET['profilename'];
  
  if ($profilename == "") {
    echo "<script>window.location='./?ppp=profiles&session=" . $session . "'</script>";
    exit();
  }

  $getprofile = $API->comm("/ppp/profile/print", array(
    "?name" => "$profilename",
  ));
  
  if (count($getprofile) == 0) {
    echo "<script>window.location='./?ppp=profiles&session=" . $session . "'</script>";
    exit();
  }

  // Get IP Pools for Remote Address dropdown
  $getpool = $API->comm("/ip/pool/print");

  // Get Parent Queues with advanced filtering (same as add profile form)
  try {
    $allqueues = $API->comm("/queue/simple/print");
    $parentqueues = array();
    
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
        $parentqueues[] = $queue;
      }
    }
  } catch (Exception $e) {
    $parentqueues = array();
  }
  
  $profiledetails = $getprofile[0];
  $pid = $profiledetails['.id'];
  $pname = $profiledetails['name'];
  $plocaladdress = isset($profiledetails['local-address']) ? $profiledetails['local-address'] : '';
  $premoteaddress = isset($profiledetails['remote-address']) ? $profiledetails['remote-address'] : '';
  $pratelimit = isset($profiledetails['rate-limit']) ? $profiledetails['rate-limit'] : '';
  $pparentqueue = isset($profiledetails['parent-queue']) ? $profiledetails['parent-queue'] : '';
  $ponlyoneaddress = isset($profiledetails['only-one']) ? $profiledetails['only-one'] : '';
  $pdnsserver = isset($profiledetails['dns-server']) ? $profiledetails['dns-server'] : '';

  if (isset($_POST['name'])) {
    $name = $_POST['name'];
    $localaddress = $_POST['localaddress'];
    $remoteaddress = $_POST['remoteaddress'];
    $ratelimit = $_POST['ratelimit'];
    $parentqueue = $_POST['parentqueue'];
    $onlyoneaddress = $_POST['onlyoneaddress'];
    $dnsserver = $_POST['dnsserver'];
    
    $setParams = array(
      ".id" => "$pid",
      "name" => "$name"
    );
    
    // Handle each parameter - set if not empty, unset if empty
    if ($localaddress != "") {
      $setParams["local-address"] = "$localaddress";
    } else {
      $setParams["!local-address"] = "";
    }
    
    if ($remoteaddress != "") {
      $setParams["remote-address"] = "$remoteaddress";
    } else {
      $setParams["!remote-address"] = "";
    }
    
    if ($ratelimit != "") {
      $setParams["rate-limit"] = "$ratelimit";
    } else {
      $setParams["!rate-limit"] = "";
    }
    
    if ($parentqueue != "") {
      $setParams["parent-queue"] = "$parentqueue";
    } else {
      $setParams["!parent-queue"] = "";
    }
    
    if ($onlyoneaddress != "") {
      $setParams["only-one"] = "$onlyoneaddress";
    } else {
      $setParams["!only-one"] = "";
    }
    
    if ($dnsserver != "") {
      $setParams["dns-server"] = "$dnsserver";
    } else {
      $setParams["!dns-server"] = "";
    }
    
    try {
      $API->comm("/ppp/profile/set", $setParams);
      echo "<script>window.location='./?ppp=profiles&session=" . $session . "'</script>";
    } catch (Exception $e) {
      echo "<div class='alert alert-danger'>Error updating profile: " . $e->getMessage() . "</div>";
    }
  }

?>

<div class="row">
<div class="col-12">
<div class="card box-bordered">
  <div class="card-header">
  <h3><i class="fa fa-edit"></i> Edit PPP Profile: <?= $pname ?> <small id="loader" style="display: none;" ><i><i class='fa fa-circle-o-notch fa-spin'></i> Processing... </i></small></h3> 
  </div>
  <div class="card-body">
<form autocomplete="off" method="post" action="">  
  <div>
    <a class='btn bg-warning' href='./?ppp=profiles&session=<?= $session ?>'> <i class='fa fa-close'></i> Close</a>
    <button type="submit" onclick="loader()" class="btn bg-primary" name="save"><i class="fa fa-save"></i> Save</button>
  </div>
  <br>
  <table class="table">
    <tr><td class="align-middle">Name</td><td><input class="form-control" type="text" name="name" value="<?= $pname ?>" autocomplete="off" placeholder="Profile Name" required></td></tr>
    <tr><td class="align-middle">Local Address</td><td><input class="form-control" type="text" name="localaddress" value="<?= $plocaladdress ?>" placeholder="Local Address"></td></tr>
    <tr><td class="align-middle">Remote Address</td>
        <td>
        <select class="form-control" name="remoteaddress">
        <option value="">Select IP Pool</option>
        <?php
        foreach ($getpool as $pool) {
          $poolName = $pool['name'];
          $poolRanges = isset($pool['ranges']) ? $pool['ranges'] : '';
          // Check if this pool matches the current remote address
          $selected = ($premoteaddress == $poolName) ? 'selected' : '';
          echo '<option value="' . $poolName . '" ' . $selected . '>' . $poolName . ' (' . $poolRanges . ')</option>';
        }
        ?>
        </select>
        </td>
    </tr>
    <tr><td class="align-middle">Rate Limit</td><td><input class="form-control" type="text" name="ratelimit" value="<?= $pratelimit ?>" placeholder="Rate Limit (e.g., 1M/1M)"></td></tr>
    <tr><td class="align-middle">Parent Queue</td>
        <td>
        <select class="form-control" name="parentqueue">
        <option value="">No Parent Queue</option>
        <?php
        foreach ($parentqueues as $queue) {
          $selected = ($pparentqueue == $queue['name']) ? 'selected' : '';
          echo '<option value="' . $queue['name'] . '" ' . $selected . '>' . $queue['name'] . '</option>';
        }
        ?>
        </select>
        </td>
    </tr>
    <tr><td class="align-middle">DNS Server</td><td><input class="form-control" type="text" name="dnsserver" value="<?= $pdnsserver ?>" placeholder="DNS Server"></td></tr>
    <tr><td class="align-middle">Only One Address</td>
        <td><select class="form-control" name="onlyoneaddress">
        <option value="">Default</option>
        <option value="yes" <?= ($ponlyoneaddress == 'yes') ? 'selected' : '' ?>>Yes</option>
        <option value="no" <?= ($ponlyoneaddress == 'no') ? 'selected' : '' ?>>No</option>
        </select></td>
    </tr>
  </table>
</form>
</div>
</div>
</div>
</div>

<?php } ?>