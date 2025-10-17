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

  try {
    $getpppProfiles = $API->comm("/ppp/profile/print");
    $TotalReg = count($getpppProfiles);

    $countpppProfiles = $API->comm("/ppp/profile/print", array(
      "count-only" => ""
    ));

    // Get IP Pools for resolving remote address names
    $getIpPools = $API->comm("/ip/pool/print");
    $poolData = array();
    foreach ($getIpPools as $pool) {
      $poolData[$pool['name']] = $pool['ranges'];
    }

    // Get Queue Simple for resolving parent queue names
    $getQueues = $API->comm("/queue/simple/print");
    $queueData = array();
    foreach ($getQueues as $queue) {
      $queueData[$queue['name']] = $queue;
    }
  } catch (Exception $e) {
    echo "Error: " . $e->getMessage();
    $getpppProfiles = array();
    $TotalReg = 0;
    $countpppProfiles = 0;
    $poolData = array();
    $queueData = array();
  }

?>

<div class="row">
  <div class="col-12">
    <div class="card">
      <div class="card-header">
        <h3><i class="fa fa-pie-chart "></i> <?= $_ppp_profiles ?> 
          <span style="font-size: 14px">
            &nbsp; | &nbsp; <a href="./?ppp=add-profile&session=<?= $session; ?>" title="Add PPP Profile"><i class="fa fa-plus"></i> <?= $_add ?></a>
          </span>
          <small id="loader" style="display: none;"><i class="fa fa-circle-o-notch fa-spin"></i> <?= $_processing ?></small>
        </h3>
      </div>
      <div class="card-body">
        <div class="row">
          <div class="col-6 pd-t-5 pd-b-5">
            <div class="input-group">
              <div class="input-group-4 col-box-4">
                <input id="filterTable" type="text" style="padding:5.8px;" class="group-item group-item-l" placeholder="<?= $_search ?>">
              </div>
            </div>
          </div>
        </div>
        <div class="overflow mr-t-10 box-bordered" style="max-height: 75vh">
          <table id="dataTable" class="table table-bordered table-hover text-nowrap">
            <thead>
              <tr>
                <th style="min-width:50px;" class="align-middle text-center" id="cuser"><?= $countpppProfiles; ?></th>
                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> <?= $_name ?></th>
                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Local Address</th>
                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Remote Address</th>
                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Rate Limit</th>
                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Parent Queue</th>
                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> DNS Server</th>
                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Only One</th>
              </tr>
            </thead>
            <tbody id="tbody">
              <?php
              for ($i = 0; $i < $TotalReg; $i++) {
                $pppProfile = $getpppProfiles[$i];
                $id = $pppProfile['.id'];
                $name = $pppProfile['name'];
                $localAddress = isset($pppProfile['local-address']) ? $pppProfile['local-address'] : '';
                $remoteAddress = isset($pppProfile['remote-address']) ? $pppProfile['remote-address'] : '';
                $rateLimit = isset($pppProfile['rate-limit']) ? $pppProfile['rate-limit'] : '';
                $parentQueue = isset($pppProfile['parent-queue']) ? $pppProfile['parent-queue'] : '';
                $dnsServer = isset($pppProfile['dns-server']) ? $pppProfile['dns-server'] : '';
                $onlyOne = isset($pppProfile['only-one']) ? $pppProfile['only-one'] : '';
                echo "<tr>";
                ?>
                <td style='text-align:center;'>
                  <i class='fa fa-minus-square text-danger pointer' onclick="if(confirm('Are you sure to delete PPP Profile (<?= $name; ?>)?')){loadpage('./?remove-pppprofile=<?= $id; ?>&session=<?= $session; ?>')}else{}" title='Remove <?= $name; ?>'></i>
                </td>
                <td><a title='Edit PPP Profile <?= $name ?>' href="./?ppp=edit-profile&profilename=<?= urlencode($name) ?>&session=<?= $session ?>"><i class='fa fa-edit'></i> <?= $name ?></a></td>
                <td><?= $localAddress ?></td>
                <td><?= $remoteAddress ?></td>
                <td><?= $rateLimit ?></td>
                <td><?= $parentQueue ?></td>
                <td><?= $dnsServer ?></td>
                <td><?= $onlyOne == 'yes' ? '<span class="text-success">Yes</span>' : ($onlyOne == 'no' ? '<span class="text-danger">No</span>' : '') ?></td>
                <?php
                echo "</tr>";
              }
              ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
$(document).ready(function() {
  filterTable();
});
</script>

<?php } ?>