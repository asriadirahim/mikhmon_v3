<?php
echo "🔍 Testing PHP Compatibility...\n";
echo "PHP Version: " . PHP_VERSION . "\n";

// Test file operations
$test_dir = '../billing/data/';
if (!is_dir($test_dir)) {
    if (mkdir($test_dir, 0755, true)) {
        echo "✅ Directory creation works\n";
    } else {
        echo "❌ Cannot create directory\n";
    }
} else {
    echo "✅ Directory exists\n";
}

// Test JSON operations
$test_data = [
    'id' => 'test123',
    'name' => 'Test Customer',
    'email' => 'test@example.com'
];

$json_string = json_encode($test_data, JSON_PRETTY_PRINT);
if ($json_string) {
    echo "✅ JSON encoding works\n";
} else {
    echo "❌ JSON encoding failed\n";
}

$decoded = json_decode($json_string, true);
if ($decoded && $decoded['name'] === 'Test Customer') {
    echo "✅ JSON decoding works\n";
} else {
    echo "❌ JSON decoding failed\n";
}

// Test array functions
$test_array = [
    ['status' => 'active', 'name' => 'John'],
    ['status' => 'inactive', 'name' => 'Jane'],
    ['status' => 'active', 'name' => 'Bob']
];

$filtered = array_filter($test_array, function($item) {
    return $item['status'] === 'active';
});

if (count($filtered) === 2) {
    echo "✅ Array filtering works\n";
} else {
    echo "❌ Array filtering failed\n";
}

// Test isset vs null coalescing alternative
$test_data2 = ['name' => 'Test'];
$email = isset($test_data2['email']) ? $test_data2['email'] : '';
if ($email === '') {
    echo "✅ isset() alternative works\n";
} else {
    echo "❌ isset() alternative failed\n";
}

echo "\n🚀 PHP compatibility test complete!\n";
echo "If all items show ✅, the billing system should work.\n";
?>