<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "PHP is working!";
echo "<br>PHP Version: " . phpversion();

// Test if the billing functions file exists
if (file_exists('api/billing_functions.php')) {
    echo "<br>billing_functions.php exists";
    include_once('api/billing_functions.php');
    if (function_exists('get_customers')) {
        echo "<br>get_customers function is available";
        $customers = get_customers();
        echo "<br>Number of customers: " . count($customers);
    } else {
        echo "<br>get_customers function NOT available";
    }
} else {
    echo "<br>billing_functions.php NOT found";
}
?>