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
    $getpppActive = $API->comm("/ppp/active/print");
    $TotalReg = count($getpppActive);

    $countpppActive = $API->comm("/ppp/active/print", array(
      "count-only" => ""
    ));
  } catch (Exception $e) {
    echo "Error: " . $e->getMessage();
    $getpppActive = array();
    $TotalReg = 0;
    $countpppActive = 0;
  }

?>

<div class="row">
<div id="reloadPppActive">
  <div class="col-12">
    <div class="card">
      <div class="card-header">
        <h3><i class="fa fa-exchange "></i> <?= $_ppp_active ?> 
          <?php
          if ($countpppActive < 2) {
            echo "$countpppActive item";
          } elseif ($countpppActive > 1) {
            echo "$countpppActive items";
          };
          ?>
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
              <th></th>
              <th><?= $_username ?></th>
              <th>Address</th>
              <th>Uptime</th>
              <th>Caller ID</th>
              <th>Service</th>
              <th><?= $_comment ?></th>
            </tr>
          </thead>
          <tbody id="tbody">
            <?php
            // Get PPP secrets for comment lookup
            $getPPPSecrets = $API->comm("/ppp/secret/print");
            $secretComments = array();
            foreach ($getPPPSecrets as $secret) {
              $secretComments[$secret['name']] = isset($secret['comment']) ? $secret['comment'] : '';
            }
            
            for ($i = 0; $i < $TotalReg; $i++) {
              $pppActiveUser = $getpppActive[$i];
              $id = $pppActiveUser['.id'];
              $name = $pppActiveUser['name'];
              $address = isset($pppActiveUser['address']) ? $pppActiveUser['address'] : '';
              $uptime = isset($pppActiveUser['uptime']) ? formatDTM($pppActiveUser['uptime']) : '';
              $callerId = isset($pppActiveUser['caller-id']) ? $pppActiveUser['caller-id'] : '';
              $service = isset($pppActiveUser['service']) ? $pppActiveUser['service'] : '';
              $comment = isset($secretComments[$name]) ? $secretComments[$name] : '';
              
              $uriprocess = "'./?remove-pactive=" . $id . "&session=" . $session . "'";
              echo "<tr>";
              echo "<td style='text-align:center;'><span class='pointer' title='Disconnect " . $name . "' onclick=loadpage(".$uriprocess.")><i class='fa fa-minus-square text-danger'></i></span></td>";
              echo "<td><a title='Open PPP Secret " . $name . "' href=./?ppp-secret=" . $name . "&session=" . $session . "><i class='fa fa-edit'></i> " . $name . "</a></td>";
              echo "<td>" . $address . "</td>";
              echo "<td>" . $uptime . "</td>";
              echo "<td>" . $callerId . "</td>";
              echo "<td>" . $service . "</td>";
              echo "<td>" . $comment . "</td>";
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
</div>

<script>
$(document).ready(function() {
  filterTable();
  autoRefreshPage('./?ppp=active&session=<?= $session; ?>');
});
</script>

<?php } ?>