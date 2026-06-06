<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'php/config.php';
require_once 'php/guide.php';
require_once 'php/destination.php';

$guide = new Guide($GLOBALS['conn']);
$destination = new Destination($GLOBALS['conn']);

echo "<h2>Guide Database Test</h2>";

// Test destination 2
$dest = $destination->get_by_id(2);
echo "<h3>Destination ID 2:</h3>";
echo "<pre>";
print_r($dest);
echo "</pre>";

echo "<h3>Guides for Destination 2:</h3>";
$guides = $guide->get_by_destination(2);
echo "<pre>";
print_r($guides);
echo "</pre>";
echo "<p>Total guides: " . count($guides) . "</p>";

// Check guides table exists and has data
echo "<h3>All guides in database:</h3>";
$query = "SELECT * FROM guides LIMIT 10";
$result = $GLOBALS['conn']->query($query);
if ($result) {
    echo "<p>Total guides in table: " . $result->num_rows . "</p>";
    $all_guides = $result->fetch_all(MYSQLI_ASSOC);
    echo "<pre>";
    print_r($all_guides);
    echo "</pre>";
} else {
    echo "<p style='color:red;'>Error: " . $GLOBALS['conn']->error . "</p>";
}

echo "<h3>Test Update:</h3>";
$result = $destination->update(2, 'Updated Test Destination', 1, 'Updated description', 'Test location', 'test@test.com', '555-1234');
echo "Update result: " . ($result ? "TRUE" : "FALSE") . "<br>";
if (!$result) {
    echo "Error: " . $GLOBALS['conn']->error;
}
?>
