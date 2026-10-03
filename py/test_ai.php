<?php
// test_ai.php

echo "<h2>Testing the AI Recommendation Engine</h2>";

// 1. Mock Data: Simulating data pulled from the Adopter and Preferences tables
$adopter_preferences = array(
    'housingType' => 'Apartment',
    'experienceLevel' => 'Beginner',
    'petSizePreferences' => 'Medium',
    'hasChildren' => true,
    'hasOtherPet' => false
);

echo "<p>Sending preferences to AI: <b>" . json_encode($adopter_preferences) . "</b></p>";

// 2. Convert the PHP array into a JSON string format
$json_data = json_encode($adopter_preferences);

// 3. Setup cURL to send the POST request to your Flask API
$ch = curl_init('http://127.0.0.1:5000/predict');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'Content-Type: application/json',
    'Content-Length: ' . strlen($json_data)
));

// 4. Execute the request and catch the response
$response = curl_exec($ch);

// Check if the connection failed
if(curl_errno($ch)){
    echo '<p style="color:red;">cURL Error: ' . curl_error($ch) . '</p>';
    echo '<p>Is your Python Flask server running in the terminal?</p>';
}
curl_close($ch);

// 5. Decode the JSON response back into a PHP array
$result = json_decode($response, true);

// 6. Display BOTH results! (This is the section that changed)
if ($result && isset($result['success']) && $result['success'] == true) {
    echo "<h3 style='color:green;'>Success! AI Recommendation Received:</h3>";
    echo "<p style='font-size: 20px;'><b>Species:</b> " . htmlspecialchars($result['recommended_species']) . "</p>";
    echo "<p style='font-size: 20px;'><b>Breed:</b> " . htmlspecialchars($result['recommended_breed']) . "</p>";
} else {
    echo "<h3 style='color:red;'>Failed to get recommendation.</h3>";
    echo "<p>Raw API Response: " . htmlspecialchars($response) . "</p>";
}
?>