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
    $getpppSecrets = $API->comm("/ppp/secret/print");
    $TotalReg = count($getpppSecrets);
    $countpppSecrets = $TotalReg;
  } catch (Exception $e) {
    $getpppSecrets = array();
    $TotalReg = 0;
    $countpppSecrets = 0;
  }

?>

<div class="row">
  <div class="col-12">
    <div class="card">
      <div class="card-header">
        <h3><i class="fa fa-list "></i> <?= isset($_ppp_secrets) ? $_ppp_secrets : 'PPP Secrets' ?> 
          <span style="font-size: 14px">
            &nbsp; | &nbsp; <a href="./?ppp=addsecret&session=<?= $session; ?>" title="Add PPP Secret"><i class="fa fa-user-plus"></i> <?= isset($_add) ? $_add : 'Add' ?></a>
          </span>
          <small id="loader" style="display: none;"><i class="fa fa-circle-o-notch fa-spin"></i> <?= isset($_processing) ? $_processing : 'Processing...' ?></small>
        </h3>
      </div>
      <div class="card-body">
        <div class="row">
          <div class="col-6 pd-t-5 pd-b-5">
            <div class="input-group">
              <div class="input-group-4 col-box-4">
                <input id="filterTable" type="text" style="padding:5.8px;" class="group-item group-item-l" placeholder="<?= isset($_search) ? $_search : 'Search' ?>">
              </div>
            </div>
          </div>
        </div>
        <div class="overflow mr-t-10 box-bordered" style="max-height: 75vh">
          <table id="dataTable" class="table table-bordered table-hover text-nowrap">
            <thead>
              <tr>
                <th style="min-width:50px;" class="align-middle text-center" id="cuser"><?= $countpppSecrets; ?></th>
                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> <?= isset($_username) ? $_username : 'Username' ?></th>
                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> <?= isset($_password) ? $_password : 'Password' ?></th>
                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> <?= isset($_profile) ? $_profile : 'Profile' ?></th>
                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> <?= isset($_service) ? $_service : 'Service' ?></th>
                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> <?= isset($_status) ? $_status : 'Status' ?></th>
                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> <?= isset($_comment) ? $_comment : 'Comment' ?></th>
              </tr>
            </thead>
            <tbody id="tbody">
              <?php
              for ($i = 0; $i < $TotalReg; $i++) {
                $pppSecret = $getpppSecrets[$i];
                $id = $pppSecret['.id'];
                $name = $pppSecret['name'];
                $password = isset($pppSecret['password']) ? $pppSecret['password'] : '';
                $profile = isset($pppSecret['profile']) ? $pppSecret['profile'] : '';
                $service = isset($pppSecret['service']) ? $pppSecret['service'] : '';
                $disabled = isset($pppSecret['disabled']) ? $pppSecret['disabled'] : 'false';
                $comment = isset($pppSecret['comment']) ? $pppSecret['comment'] : '';
                
                echo "<tr>";
                ?>
                <td style='text-align:center;'>
                  <i class='fa fa-minus-square text-danger pointer' onclick="if(confirm('Are you sure to delete PPP Secret (<?= $name; ?>)?')){loadpage('./?remove-pppsecret=<?= $id; ?>&session=<?= $session; ?>')}else{}" title='Remove <?= $name; ?>'></i>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                  <?php
                  if ($disabled == "true") {
                    $uriprocess = "'./?enable-pppsecret=" . $id . "&session=" . $session."'";
                    echo '<span class="text-warning pointer" title="Enable PPP Secret ' . $name . '"  onclick="loadpage('.$uriprocess.')"><i class="fa fa-lock "></i></span></td>';
                  } else {
                    $uriprocess = "'./?disable-pppsecret=" . $id . "&session=" . $session."'";
                    echo '<span class="pointer" title="Disable PPP Secret ' . $name . '"  onclick="loadpage('.$uriprocess.')"><i class="fa fa-unlock "></i></span></td>';
                  }
                  ?>
                <td><a title='Open PPP Secret <?= $name ?>' href=./?ppp-secret=<?= $id ?>&session=<?= $session ?>><i class='fa fa-edit'></i> <?= $name ?></a></td>
                <td><?= $password ?></td>
                <td><?= $profile ?></td>
                <td><?= $service ?></td>
                <td><?= ($disabled == 'true') ? '<span class="text-danger">Disabled</span>' : '<span class="text-success">Enabled</span>' ?></td>
                <td><?= $comment ?></td>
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