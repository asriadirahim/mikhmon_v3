<?php
/*
 *  Copyright (C) 2018 Laksamadi Guko.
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

    $name = $_POST['name'];
    
    if (!empty($name)) {
      $API->comm("/ppp/secret/set", array(
        ".id" => $name,
        "disabled" => "true"
      ));
      
      echo json_encode(array('status' => 'success', 'message' => 'PPP Secret disabled successfully'));
    } else {
      echo json_encode(array('status' => 'error', 'message' => 'Name parameter is required'));
    }

    $API->disconnect();
  } else {
    echo json_encode(array('status' => 'error', 'message' => 'Failed to connect to router'));
  }
}
?>