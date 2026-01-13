<?php
// Enable error reporting for debugging (disable in production)
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

// Security Headers
header("Access-Control-Allow-Origin: *"); // Adjust this to your domain in production
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

// Include configuration
require_once __DIR__ . '/../../config/config.php';

// Rate Limiting (Simple File-based)
function checkRateLimit($ip, $limit = 20, $timeWindow = 60) {
    $file = sys_get_temp_dir() . '/rate_limit_' . md5($ip);
    $current = time();
    
    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true);
        if ($data['start_time'] > $current - $timeWindow) {
            if ($data['count'] >= $limit) {
                return false;
            }
            $data['count']++;
        } else {
            $data = ['start_time' => $current, 'count' => 1];
        }
    } else {
        $data = ['start_time' => $current, 'count' => 1];
    }
    
    file_put_contents($file, json_encode($data));
    return true;
}

$clientIP = $_SERVER['REMOTE_ADDR'];
if (!checkRateLimit($clientIP)) {
    http_response_code(429);
    echo json_encode(["error" => "Too many requests. Please try again later."]);
    exit;
}

// Get input data
$input = json_decode(file_get_contents("php://input"), true);
$userMessage = isset($input['message']) ? trim($input['message']) : '';
$history = isset($input['history']) ? $input['history'] : [];

// Sanitize input
$userMessage = htmlspecialchars($userMessage, ENT_QUOTES, 'UTF-8');

// Validation
if (empty($userMessage)) {
    http_response_code(400);
    echo json_encode(["error" => "Message is required"]);
    exit;
}

if (strlen($userMessage) > 500) {
    http_response_code(400);
    echo json_encode(["error" => "Message too long (max 500 chars)"]);
    exit;
}

// Bot Protection (Honeypot)
if (!empty($input['honeypot'])) {
    // If the hidden field is filled, it's a bot
    http_response_code(400);
    echo json_encode(["error" => "Bot detected"]);
    exit;
}

// Profanity Filter (Basic List - Expand as needed)
$badWords = ['fuck', 'shit', 'bitch', 'asshole', 'cunt', 'dick', 'pussy', 'whore', 'slut', 'idiot', 'stupid', 'dumb', 'puta', 'mierda', 'pendejo', 'cabron', 'verga', 'chinga', 'zorra', 'estupido', 'idiota'];
$lowerMessage = strtolower($userMessage);

foreach ($badWords as $word) {
    if (strpos($lowerMessage, $word) !== false) {
        // Log the offense
        $banFile = sys_get_temp_dir() . '/ban_' . md5($clientIP);
        $offenses = file_exists($banFile) ? (int)file_get_contents($banFile) : 0;
        $offenses++;
        file_put_contents($banFile, $offenses);

        // Ban for 24 hours if 3 offenses
        if ($offenses >= 3) {
            // Create a lock file with timestamp
            file_put_contents($banFile . '.lock', time() + 86400);
        }

        http_response_code(400);
        echo json_encode(["response" => "Please maintain a respectful tone. Profanity is not allowed."]);
        exit;
    }
}

// Check Ban Status
$banLockFile = sys_get_temp_dir() . '/ban_' . md5($clientIP) . '.lock';
if (file_exists($banLockFile)) {
    $unlockTime = (int)file_get_contents($banLockFile);
    if (time() < $unlockTime) {
        http_response_code(403);
        echo json_encode(["response" => "You have been temporarily banned from the chat due to repeated policy violations."]);
        exit;
    } else {
        // Unban
        unlink($banLockFile);
        unlink(sys_get_temp_dir() . '/ban_' . md5($clientIP));
    }
}

// Message Limit per Session (20 messages)
$sessionFile = sys_get_temp_dir() . '/session_' . md5($clientIP);
$sessionData = file_exists($sessionFile) ? json_decode(file_get_contents($sessionFile), true) : ['count' => 0, 'start' => time()];

// Reset session if older than 24 hours
if (time() - $sessionData['start'] > 86400) {
    $sessionData = ['count' => 0, 'start' => time()];
}

if ($sessionData['count'] >= 20) {
    echo json_encode(["response" => "For more information, please email us at info@maplesmotorsports.com."]);
    exit;
}

// Increment count
$sessionData['count']++;
file_put_contents($sessionFile, json_encode($sessionData));

// Contexto Web (Editable)
$contexto_web = "
=== TEAM INFORMATION ===
Name: Maple Motorsports (MMS)
Description: Elite NASCAR ARCA Menards Series racing team. Championship performance, world-class drivers, racing excellence. Based in Oklahoma.
Founded: 2025 by Michael Maples.

=== DRIVERS ===
1. Michael Maples (#99): Owner/Driver. 62 years old, Choctaw, OK. Army veteran, oil industry entrepreneur.
   - 2025 ARCA Menards Series: 7th in Championship (729 points). Best finish: 9th at DuQuoin (first top-10). 12th at Kansas and Toledo.
   - 2024 ARCA Menards Series: 8th in Championship (733 points). Best finishes: 11th at Berlin and Salem.
   - ARCA Menards East: 7th in 2024 (332 points), 13th in 2025 (148 points).
   - ARCA Menards West: Limited starts. 29th at Phoenix (2024). 18th/21st in points (2025).
   - Career: No wins yet. Consistent top-15 finisher. Focus on team ownership and consistency.

2. Ryan Vargas (#91): Driver & Operations Manager. 25 years old, La Mirada, CA.
   - Role: Full-time driver (No. 91 Chevrolet) and Operations Manager for Maples Motorsports (2026).
   - 2025 ARCA Menards Series: 4 starts (No. 67). 2 Top-10s (Kansas, Salem). 42nd in points (106 pts).
   - NASCAR Xfinity Series (2019-2024): 90+ starts. Best finish: 6th at Daytona (2022). 26th in points (2022).
   - NASCAR Truck Series (2023): 7 starts. Best finish: 8th at Texas.
   - International:
     - Whelen Euro Series PRO (2024): 10th in points.
     - NASCAR Canada Series (2025): 8th in points, 1 podium.
   - Early Career: K&N East 6th in points (2018). Bandoleros and Super Late Models background.
   - Awards: 2x Wendell Scott Trailblazer Award winner. NASCAR Drive for Diversity graduate.

3. Shane Backes: Driver. 49 years old (Born April 19, 1976).
   - Background: U.S. Navy EOD Veteran, Union Boilermaker. Racing since age 11 (IHRA Drag Racing, NASCAR Dirt).
   - 2025 ARCA Menards Series: 4 starts (No. 67). Best finish: 17th at Madison. 68th in points (66 pts).
   - 2025 ARCA Menards West: 2 starts. Best finish: 14th at LVMS Bullring. 22nd in points (100 pts).
   - Key Races 2025: Watkins Glen (24th), Madison (17th), Toledo (25th).
   - Sponsors: Boilermakers Union, Mad Scientist Racing.
   - 2026 Plans: Scheduled for Daytona (No. 1) and pre-season testing.

4. Austin Vaughn (#19): Driver. 17 years old (Born Aug 15, 2008), Burnsville, MS.
   - 2025 ARCA Menards East: Rookie of the Year (ROY). 4th in Championship (320 points). Best finish: 5th at Flat Rock.
   - 2025 ARCA Menards Series: 30th in points (142 pts). Best finish: 18th at Lime Rock (with Maples No. 67).
   - Teams: Maples Motorsports (No. 67 Chevy) and VWV Racing (No. 34/67 Ford).
   - Background: Strong in short tracks and dirt (Crate Racin' USA, Tri-State Modifieds).
   - Debut: 2024 at DuQuoin (16th).

5. Monty Tipton (#1): Driver. 19 years old (Born Jan 18, 2007), Mill Valley, CA.
   - Background: Eagle Scout, Engineering student at Arizona State. Started karts at 10.
   - Maples Motorsports: Joined for 2026 Daytona Pre-season Test. Part of the expanded 4-car lineup.
   - ARCA Menards West Stats: 5 starts total. Best finish: 11th at LVMS Bullring (2025).
   - 2025 Season (West): 3 races (Madera 15th, LVMS 11th, Phoenix 17th).
   - 2023 Season (West): 2 races. Best finish 12th at Madera.
   - Teams: Nascimento Motorsports (No. 21/4), Maples Motorsports (Testing).

=== CREW ===
- Kyle Totman: Crew Chief.
- Chris VanScoy: Director of Competition & Crew Chief.
- Jay Shaffer: Car Chief.
- Dan Sheffer: Spotter.
- Makena Long, Tyler David: Tire Specialists.
- Nigel Bannister, Colin Flueckiger, Isac Bennett: Tire Changers.
- Wyatt Hunt: Fueler.
- Diana: Social Media Manager.
- Zane Scaini: Photographer.

=== SCHEDULE 2026 ===
- Feb 14: Daytona International Speedway
- Mar 5: Phoenix Raceway
- Apr 18: Kansas Speedway
- Apr 25: Talladega Superspeedway
- May 8: Watkins Glen International
- May 16: Toledo Speedway
- Jun 5: Michigan International Speedway
- Jun 12: Pocono Raceway
- Jun 20: Berlin Raceway
- Jun 27: Elko Speedway
- Jul 3: Chicagoland Speedway
- Jul 11: Lime Rock Park
- Jul 24: Lucas Oil Indianapolis Raceway Park
- Aug 7: Iowa Speedway
- Aug 23: Illinois State Fairgrounds
- Aug 28: Madison International Speedway
- Sep 6: DuQuoin State Fairgrounds
- Sep 12: Salem Speedway
- Sep 17: Bristol Motor Speedway
- Sep 25: Kansas Speedway (Championship)

=== CONTACT ===
Email: info@maplesmotorsports.com
Phone: (555) 555-1234
Location: Oklahoma, United States
Social Media: Facebook, Twitter, Instagram, YouTube

=== FAQ ===
Q: How can I become a partner?
A: Contact us via email or the contact form on the website.
";

// OpenAI API Call
$apiKey = getApiKey();

if (!$apiKey || $apiKey === 'sk-xxxxxxxxxxxxxxxxxxxxxxxx') {
    http_response_code(500);
    echo json_encode(["error" => "API Key not configured"]);
    exit;
}

// Build messages array
$messages = [
    [
        "role" => "system",
        "content" => "You are the virtual assistant for MMS Maple Sport (Maple Motorsports). Your job is to help visitors by answering questions about our team, drivers, schedule, and services. ONLY answer based on the following information from our website:\n\n" . $contexto_web . "\n\nIf you are asked something not in the provided information, politely state that you don't have that information and suggest contacting support@mmsmaplesport.com. Always answer in English. Be polite, professional, and precise. If the user is aggressive or rude, politely end the conversation or refuse to engage in hostility. Do not invent information."
    ]
];

// Append history (limit to last 10 messages to save tokens)
$history = array_slice($history, -10);
foreach ($history as $msg) {
    if (isset($msg['role']) && isset($msg['text'])) {
        // Map 'bot' role to 'assistant' for OpenAI
        $role = ($msg['role'] === 'bot') ? 'assistant' : 'user';
        // Sanitize history content slightly to prevent injection confusion
        $content = substr($msg['text'], 0, 1000); 
        $messages[] = [
            "role" => $role,
            "content" => $content
        ];
    }
}

// Append current message
$messages[] = [
    "role" => "user",
    "content" => $userMessage
];

$data = [
    "model" => "gpt-4o-mini",
    "messages" => $messages,
    "max_tokens" => 500,
    "temperature" => 0.7
];

$ch = curl_init("https://api.openai.com/v1/chat/completions");
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer " . $apiKey
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);

curl_close($ch);

if ($curlError) {
    http_response_code(500);
    echo json_encode(["error" => "Connection error: " . $curlError]);
    exit;
}

if ($httpCode !== 200) {
    http_response_code(500);
    // Log the actual error for admin, show generic to user
    // error_log("OpenAI API Error: " . $response);
    echo json_encode(["error" => "Error processing request"]);
    exit;
}

$responseData = json_decode($response, true);
$botReply = $responseData['choices'][0]['message']['content'] ?? "I'm sorry, I couldn't process your request.";

echo json_encode(["response" => $botReply]);
?>