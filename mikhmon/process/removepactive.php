<?php
/*
 *  Copyright (C) 2018 Laksamadi Guko.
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
session_start();
// hide all error
error_reporting(0);

if (!isset($_SESSION["mikhmon"])) {
  header("Location:../admin.php?id=login");
} else {

  include '../include/config.php';
  include '../lib/routeros_api.class.php';
  
  $API = new RouterosAPI();
  $API->debug('false');

  if ($API->connect($host, $user, $pass)) {

    // Handle both GET and POST requests
    $removepactive = isset($_POST['id']) ? $_POST['id'] : (isset($_GET['removepactive']) ? $_GET['removepactive'] : '');
    
    if (!empty($removepactive)) {
      $API->comm("/ppp/active/remove", array(
          ".id" => $removepactive,
      ));
      
      // If it's a POST request (AJAX), return JSON
      if (isset($_POST['id'])) {
        echo json_encode(array('status' => 'success', 'message' => 'PPP connection removed successfully'));
      } else {
        echo "<script>window.location='./?ppp=active&session=" . $session . "'</script>";
      }
    } else {
      if (isset($_POST['id'])) {
        echo json_encode(array('status' => 'error', 'message' => 'ID parameter is required'));
      }
    }

    $API->disconnect();
  } else {
    if (isset($_POST['id'])) {
      echo json_encode(array('status' => 'error', 'message' => 'Failed to connect to router'));
    }
  }
}

?>