<?php
session_start();

// Prevent any HTML output that could break JSON
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

require_once 'config/database.php';

// Clear any output buffer and set content type to JSON
ob_clean();
header('Content-Type: application/json');

// Check if user is logged in (doctor or student)
if (!isset($_SESSION['doctor_id']) && !isset($_SESSION['student_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['message'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Message not provided']);
    exit();
}

$userMessage = trim($input['message']);
$userType = isset($_SESSION['doctor_id']) ? 'doctor' : 'student';
$userId = isset($_SESSION['doctor_id']) ? $_SESSION['doctor_id'] : $_SESSION['student_id'];

// OpenAI API configuration (optional)
// For security, API key should be stored in environment variables or config file
$openaiApiKey = getenv('OPENAI_API_KEY') ?: '';
// Fallback: you can create a config file or set the key here temporarily for testing
$OPENAI_API_KEY = getenv("OPENAI_API_KEY");

try {
    $response = '';
    
    if (!empty($openaiApiKey)) {
        // Use OpenAI API
        try {
            $response = getOpenAIResponse($userMessage, $userType, $openaiApiKey);
        } catch (Exception $openaiError) {
            error_log("OpenAI API failed, falling back to local: " . $openaiError->getMessage());
            // Fall back to local knowledge base if OpenAI fails
            $response = getLocalResponse($userMessage, $userType);
        }
    } else {
        // Use local knowledge base
        $response = getLocalResponse($userMessage, $userType);
    }
    
    // Log the conversation
    logChatbotConversation($userId, $userType, $userMessage, $response);
    
    // Final cleanup before JSON output
    ob_clean();
    
    echo json_encode([
        'success' => true,
        'response' => $response,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    error_log("Chatbot error: " . $e->getMessage());
    
    // Final cleanup before JSON output
    ob_clean();
    
    echo json_encode([
        'success' => false,
        'message' => 'I apologize, but I\'m experiencing technical difficulties. Please try again in a moment.',
        'error' => $e->getMessage()
    ]);
}

function getOpenAIResponse($message, $userType, $apiKey) {
    $websiteKnowledge = getWebsiteKnowledge($userType);
    
    $systemPrompt = "You are an intelligent AI assistant for ZU SmartCampus Suite at Zarqa University. You can answer ANY question like ChatGPT, but you have special expertise about this university platform.

WEBSITE KNOWLEDGE:
$websiteKnowledge

INSTRUCTIONS:
1. Answer ANY question the user asks - general knowledge, academic help, coding, math, science, etc.
2. When questions relate to ZU SmartCampus Suite, provide detailed, specific information
3. Be helpful, intelligent, and conversational like ChatGPT
4. For platform questions, reference specific features, pages, and functionality
5. You are helping a " . ($userType === 'doctor' ? 'doctor/faculty member' : 'student') . "
6. Be concise but comprehensive in your responses

You have full ChatGPT capabilities PLUS detailed knowledge of this university platform.";
    
    $data = [
        'model' => 'gpt-3.5-turbo',
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $message]
        ],
        'max_tokens' => 800,
        'temperature' => 0.7
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.openai.com/v1/chat/completions');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        error_log("cURL Error: " . $curlError);
        throw new Exception('Network connection error: ' . $curlError);
    }
    
    if ($httpCode === 200 && $response) {
        $result = json_decode($response, true);
        if (isset($result['choices'][0]['message']['content'])) {
            return $result['choices'][0]['message']['content'];
        } else if (isset($result['error'])) {
            error_log("OpenAI API Error: " . json_encode($result['error']));
            throw new Exception('OpenAI API Error: ' . $result['error']['message']);
        }
    } else {
        error_log("HTTP Error: " . $httpCode . " Response: " . $response);
        throw new Exception('OpenAI API request failed with HTTP code: ' . $httpCode);
    }
    
    throw new Exception('Unexpected response format from OpenAI API');
}

function getWebsiteKnowledge($userType) {
    return "
ZU SMARTCAMPUS SUITE - COMPREHENSIVE PLATFORM KNOWLEDGE:

=== PLATFORM OVERVIEW ===
- Official Name: ZU SmartCampus Suite
- University: Zarqa University (ZU)
- Purpose: Comprehensive digital platform connecting faculty and students
- URL Structure: localhost/php project/ (development environment)
- Website Owner/Developer: Ahmad Ameen Alkouz

=== STEP-BY-STEP FEATURE GUIDES ===

🔄 HOW TO CHANGE STATUS (DOCTORS):
Method 1 - Smart Switch (Recommended):
1. Go to your Doctor Profile page (doctor_profile.php)
2. Scroll to the 'Doctor Status Control' section
3. Find the smart switch toggle (blue/red slider)
4. Click the toggle to switch between Online/Offline
5. Wait for confirmation message
6. Your status updates instantly across the platform

Method 2 - Virtual Smart Switch:
1. From Doctor Profile, click 'Virtual Smart Switch' button
2. You'll see a large status display with your current state
3. Click the toggle switch to change status
4. Confirm the change when prompted
5. Status updates with visual feedback

Method 3 - IoT Device (if configured):
1. Go to 'IoT Device Management' from your profile
2. Set up your physical smart switch device
3. Use the physical device to toggle status automatically
4. Status syncs across all platforms in real-time

📅 HOW TO SET UP WEEKLY SCHEDULE (DOCTORS):
1. Go to Doctor Profile page (doctor_profile.php)
2. Scroll to 'Weekly Schedule' section
3. Enable 'Auto-Schedule' toggle if you want automatic status updates
4. For each day you want to be available:
   - Check 'Enable this day' checkbox
   - Set your start time (e.g., 9:00 AM)
   - Set your end time (e.g., 5:00 PM)
   - Click 'Save Schedule' button
5. Use Quick Setup options:
   - 'Set Weekdays' for Monday-Friday
   - 'Set Weekend' for Saturday-Sunday
   - 'Set All Week' for every day
6. Copy schedules between days using checkboxes and 'Copy' button
7. Your status will automatically update based on your schedule

💬 HOW TO REQUEST CHAT WITH DOCTOR (STUDENTS):
1. Go to Main Dashboard (index.php)
2. Look for doctors with 'Online' status (green indicator)
3. Find a doctor in your field of interest
4. Click 'Request Chat' button next to their name
5. Wait for the doctor to accept your request
6. Once accepted, you'll be redirected to the chat interface
7. Start your conversation with the doctor

💬 HOW TO HANDLE CHAT REQUESTS (DOCTORS):
1. Go to 'Chat Requests' page from navigation menu
2. View pending requests from students
3. Read the student's information and request details
4. Click 'Accept' to start the chat or 'Decline' to reject
5. If accepted, you'll be taken to the chat interface
6. Manage active chats from your Doctor Profile page

📚 HOW TO DONATE/SHARE BOOKS (STUDENTS):
1. Go to 'Book Donations' page from navigation
2. Click 'Add New Book' button (+ icon)
3. Fill in book details:
   - Title, Author, Course, Department
   - Condition, Price (if selling)
   - Description and contact info
4. Upload book photos (up to 5 images)
5. Click 'Add Book' to publish
6. Other students can now find and message you about the book

📚 HOW TO FIND AND REQUEST BOOKS (STUDENTS):
1. Go to 'Book Donations' page
2. Use search filters:
   - Search by title, author, or course
   - Filter by department or condition
   - Sort by newest, price, or title
3. Click on a book to view full details
4. Click 'Contact Owner' to start a chat about the book
5. Negotiate terms through the book chat system

🗺️ HOW TO USE BUS ROUTE MAP (STUDENTS):
1. Go to 'Campus Map' from student navigation
2. Allow location access when prompted
3. View all bus stops on the interactive map
4. Click 'Find Closest Stop' to locate nearest bus stop
5. Click any bus stop marker to see route information
6. Use 'Route to Closest Stop' for walking directions
7. View bus schedules and route details

🔧 HOW TO SET UP IOT DEVICES (DOCTORS):
1. Go to 'IoT Device Management' from Doctor Profile
2. Copy your unique API key from the dashboard
3. Set up your ESP32 device with the provided code
4. Configure device with your WiFi credentials
5. Test connection using 'Test Connection' button
6. Your physical device will now sync with your online status

👤 HOW TO UPDATE PROFILE (DOCTORS/STUDENTS):
1. Go to your Profile page (doctor_profile.php or student_profile.php)
2. View your current information
3. Update any editable fields
4. Save changes using the update button
5. Changes reflect immediately across the platform

🔐 HOW TO RESET PASSWORD:
1. Go to login page and click 'Forgot Password'
2. Enter your registered email address
3. Check your email for reset instructions
4. Follow the link and enter new password
5. Confirm password change
6. Login with your new credentials

🌐 HOW TO CHANGE LANGUAGE/THEME:
1. Look for language/theme toggles in the top navigation
2. Click to switch between English/Arabic
3. Click theme toggle for Dark/Light mode
4. Settings save automatically for your session

📱 HOW TO USE ON MOBILE:
1. Open any page on your mobile browser
2. The interface automatically adapts to mobile screen
3. All features work the same way as desktop
4. Touch gestures work for map navigation
5. Mobile-optimized chat interface for better typing

🤖 HOW TO USE AI ASSISTANT:
1. Look for the blue robot icon in bottom-right corner
2. Click to open the chat interface
3. Type any question about the platform or general topics
4. Get intelligent responses with platform-specific guidance
5. Ask for help with any feature or general academic assistance

⚡ TROUBLESHOOTING COMMON ISSUES:
- Status not updating: Refresh page and check internet connection
- Chat not working: Ensure both parties are online
- Images not uploading: Check file size (max 5MB) and format (JPG, PNG)
- Schedule not saving: Verify start time is before end time
- Map not loading: Allow location access and check internet connection
- Login issues: Clear browser cache and cookies

=== CORE MODULES ===

1. AUTHENTICATION SYSTEM:
   - Separate login systems for doctors and students
   - Files: auth.php, login.php, register.php, student_login.php, student_register.php
   - Features: Password hashing, OTP verification, password reset
   - Session management with role-based access control

2. DOCTOR AVAILABILITY MANAGEMENT:
   - Real-time status toggling (online/offline)
   - Smart switch interface (virtual_switch.php)
   - IoT device integration (iot_api.php, device_management.php)
   - Schedule management with automatic status updates
   - Files: doctor_profile.php, update_status.php

3. CHAT SYSTEM:
   - Request-based communication between students and doctors
   - Files: chat.php, chat_api.php, doctor_requests.php
   - Features: Real-time messaging, request acceptance/decline
   - Message persistence and history

4. BOOK DONATION SYSTEM:
   - Student marketplace for textbook sharing
   - Files: book_donations.php, book_details.php, book_chat.php, book_conversations.php
   - Features: Image uploads, filtering, search, chat integration
   - Book-specific messaging system

5. BUS ROUTE MAPPING:
   - Interactive campus transportation system
   - File: student_map.php
   - Features: Leaflet.js integration, route planning, GPS location
   - Real-time bus stop information

6. IOT INTEGRATION:
   - Virtual and physical smart switches
   - ESP32 microcontroller support
   - API key authentication system
   - Files: iot_api.php, virtual_switch.php, iot_device_code.ino

7. SCHEDULE MANAGEMENT:
   - Weekly availability scheduling for doctors
   - Automatic status updates based on schedule
   - Quick setup templates (weekdays, weekends, full week)
   - Bulk time management and copy functions

=== USER ROLES ===

DOCTORS/FACULTY:
- Profile management (doctor_profile.php)
- Status control (online/offline)
- Schedule management (weekly availability)
- Chat request handling (doctor_requests.php)
- IoT device management
- Virtual smart switch control

STUDENTS:
- Profile management (student_profile.php)
- Doctor discovery and chat requests
- Book donation marketplace access
- Bus route navigation
- Book sharing and messaging

=== DATABASE STRUCTURE ===
- doctors: Faculty accounts with status and schedule settings
- students: Student accounts with department info
- chat_requests/chat_messages: Communication system
- book_donations/book_images/book_chats: Textbook marketplace
- bus_stops: Campus transportation mapping
- doctor_schedules: Weekly availability scheduling
- chatbot_conversations: AI assistant interaction logs

=== TECHNICAL FEATURES ===
- Responsive design with mobile support
- Dark/light theme toggle
- Multilingual support (English/Arabic)
- Real-time AJAX updates
- File upload handling with validation
- Security: Password hashing, prepared statements, CSRF protection
- Modern UI with CSS animations and transitions

=== NAVIGATION STRUCTURE ===
- Main Dashboard: index.php
- Authentication: auth.php (unified login/register)
- Welcome Page: welcome.php (for unauthenticated users)
- Doctor Area: doctor_profile.php, doctor_requests.php, device_management.php
- Student Area: student_profile.php, student_map.php, book_donations.php
- Chat System: chat.php, book_chat.php
- Utilities: i18n.php, ui_toggles.php, update_status.php

=== API ENDPOINTS ===
- chat_api.php: Chat request and message management
- book_chat_api.php: Book-related messaging
- iot_api.php: IoT device communication
- chatbot_api.php: AI assistant responses
- update_status.php: Doctor availability updates
- auto_schedule_update.php: Automated schedule-based status updates

=== SPECIAL FEATURES FOR " . strtoupper($userType) . "S ===
" . ($userType === 'doctor' ? "
DOCTOR-SPECIFIC FEATURES:
- Weekly schedule management with time slots for each day
- Auto-schedule toggle for automatic status updates
- IoT device integration for physical status indicators
- Virtual smart switch for manual status control
- Chat request queue management
- Student interaction tracking
- Schedule administration panel (schedule_admin.php)
- Device management with API key generation
- Real-time status synchronization across devices
" : "
STUDENT-SPECIFIC FEATURES:
- Doctor discovery with real-time availability status
- Chat request system with acceptance workflow
- Book donation marketplace with search and filters
- Interactive campus map with bus routes
- Book-specific messaging with other students
- GPS-based closest bus stop finding
- Route planning and navigation assistance
- Book image upload and management
- Conversation history with book owners
") . "

=== CURRENT INTEGRATIONS ===
- OpenAI GPT-3.5-turbo for intelligent responses
- Leaflet.js for interactive mapping
- Font Awesome for icons
- Google Fonts (Poppins) for typography
- ESP32 microcontroller support for IoT devices
- Real-time AJAX for dynamic updates

This platform represents a complete digital ecosystem for university life, combining academic support, resource sharing, transportation assistance, and intelligent automation.";
}

function getLocalResponse($message, $userType) {
    $message = strtolower($message);
    
    // Check for navigation commands first
    $navigationResponse = handleNavigationCommands($message, $userType);
    if ($navigationResponse) {
        return $navigationResponse;
    }
    
    // Knowledge base for common questions
    $knowledgeBase = [
        // General platform questions
        'what is zu smartcampus' => "ZU SmartCampus Suite is a comprehensive university platform that connects doctors and students. It includes features like real-time chat system, book donation marketplace, bus route mapping, IoT device integration, and schedule management.",
        
        'how to use' => "The platform offers different features based on your role:\n- **Chat System**: Connect with doctors/students for academic support\n- **Book Donations**: Share and find textbooks\n- **Bus Routes**: Find campus transportation\n- **Schedule Management**: (For doctors) Set availability hours\n- **IoT Devices**: (For doctors) Manage smart status indicators",
        
        // Doctor-specific responses
        'schedule' => $userType === 'doctor' ? 
            "You can manage your weekly schedule in your profile. Set availability hours for each day, enable auto-schedule to update your status automatically, and use quick setup options for weekdays, weekends, or full week schedules." :
            "Doctors can set their availability schedules. You can see when doctors are online and request chats during their scheduled hours.",
            
        'iot device' => $userType === 'doctor' ?
            "You can manage IoT devices from your profile. Access Device Management to set up physical smart switches that sync with your online status. Use the Virtual Smart Switch for manual control." :
            "Doctors use IoT devices to automatically update their availability status. This helps you know when they're truly available for chats.",
            
        'status' => $userType === 'doctor' ?
            "Your status (online/offline) can be controlled manually via the smart switch in your profile, or automatically based on your schedule settings. Students see your real-time availability." :
            "Doctor status shows their real-time availability. Green means online and available for chat requests. You can request chats when doctors are online.",
            
        // Student-specific responses
        'book donation' => "The book donation marketplace lets you share textbooks with other students. You can add books with photos, search by title/author/course, and chat with book owners to arrange exchanges.",
        
        'bus routes' => "Use the interactive map to find bus stops, view routes, and get directions to the closest stop from your location. The system shows real-time bus information and route planning.",
        
        'chat with doctor' => "To chat with a doctor: 1) Go to the main dashboard, 2) Find an online doctor, 3) Click 'Request Chat', 4) Wait for acceptance, 5) Start your conversation. Doctors receive notifications of your requests.",
        
        // Common features
        'profile' => $userType === 'doctor' ?
            "Your doctor profile shows your information, active chats, schedule management, and links to IoT device management. You can update your status and manage your availability." :
            "Your student profile displays your information and provides access to all platform features. You can update your details and manage your account settings.",
            
        'who created this' => "ZU SmartCampus Suite was created by Ahmad Ameen Alkouz. It's a comprehensive platform designed to help connect doctors and students at Zarqa University, providing communication, resource sharing, and campus navigation features.",
        'who is the owner' => "The owner and developer of ZU SmartCampus Suite is Ahmad Ameen Alkouz.",
        'who made this website' => "This website was developed by Ahmad Ameen Alkouz for Zarqa University to enhance the digital campus experience.",
            
        'chat' => "The chat system connects doctors and students for academic support. Students can request chats with online doctors, and conversations are real-time with message history.",
        
        'help' => "🤖 **ZU SmartCampus AI Assistant** - I'm here to help!\n\n**I can assist you with:**\n🔹 Platform features and navigation\n🔹 Chat system usage\n🔹 Book donation process\n🔹 Bus route information\n🔹 " . ($userType === 'doctor' ? 'Schedule and IoT device management\n🔹 Student interaction management' : 'Finding and contacting doctors\n🔹 Academic support requests') . "\n\n**Plus general assistance with:**\n📚 Academic questions\n💻 Technical support\n🎓 Study guidance\n\nJust ask me anything! I'm powered by advanced AI and have deep knowledge of ZU SmartCampus Suite.",
        
        'features' => "ZU SmartCampus Suite features:\n🔹 **Real-time Chat System** - Connect doctors & students\n🔹 **Book Donation Marketplace** - Share textbooks\n🔹 **Interactive Bus Map** - Campus transportation\n🔹 **Smart Status System** - Real-time availability\n" . ($userType === 'doctor' ? "🔹 **Schedule Management** - Set availability hours\n🔹 **IoT Integration** - Smart device control" : "🔹 **Doctor Search** - Find available doctors\n🔹 **Request System** - Easy chat requests"),
    ];
    
    // Find best match
    $bestMatch = '';
    $bestScore = 0;
    
    foreach ($knowledgeBase as $key => $response) {
        $score = 0;
        $keywords = explode(' ', $key);
        
        foreach ($keywords as $keyword) {
            if (strpos($message, $keyword) !== false) {
                $score += strlen($keyword);
            }
        }
        
        if ($score > $bestScore) {
            $bestScore = $score;
            $bestMatch = $response;
        }
    }
    
    // If no good match found, provide general help
    if ($bestScore < 3) {
        $bestMatch = "I'm here to help you with ZU SmartCampus Suite! You can ask me about:\n\n" .
                    "🔹 **Platform Features** - Chat system, book donations, bus routes\n" .
                    "🔹 **How to Use** - Navigation and functionality\n" .
                    ($userType === 'doctor' ? 
                        "🔹 **Schedule Management** - Setting availability hours\n🔹 **IoT Devices** - Smart status control\n🔹 **Student Interactions** - Managing chat requests" :
                        "🔹 **Finding Doctors** - Requesting chats and support\n🔹 **Book Sharing** - Using the donation marketplace\n🔹 **Campus Navigation** - Bus routes and maps"
                    ) . "\n\nWhat would you like to know more about?";
    }
    
    return $bestMatch;
}

function handleNavigationCommands($message, $userType) {
    // Navigation patterns and their corresponding pages
    $navigationCommands = [
        // Book donation related
        'open book donation' => ['page' => 'book_donations.php', 'name' => 'Book Donations'],
        'go to book donation' => ['page' => 'book_donations.php', 'name' => 'Book Donations'],
        'book donation page' => ['page' => 'book_donations.php', 'name' => 'Book Donations'],
        'show books' => ['page' => 'book_donations.php', 'name' => 'Book Donations'],
        'open books' => ['page' => 'book_donations.php', 'name' => 'Book Donations'],
        'book marketplace' => ['page' => 'book_donations.php', 'name' => 'Book Donations'],
        
        // Profile related
        'open profile' => ['page' => $userType === 'doctor' ? 'doctor_profile.php' : 'student_profile.php', 'name' => 'Profile'],
        'go to profile' => ['page' => $userType === 'doctor' ? 'doctor_profile.php' : 'student_profile.php', 'name' => 'Profile'],
        'my profile' => ['page' => $userType === 'doctor' ? 'doctor_profile.php' : 'student_profile.php', 'name' => 'Profile'],
        'show profile' => ['page' => $userType === 'doctor' ? 'doctor_profile.php' : 'student_profile.php', 'name' => 'Profile'],
        
        // Chat related
        'open chat' => ['page' => $userType === 'doctor' ? 'doctor_requests.php' : 'student_chats.php', 'name' => 'Chats'],
        'go to chat' => ['page' => $userType === 'doctor' ? 'doctor_requests.php' : 'student_chats.php', 'name' => 'Chats'],
        'my chats' => ['page' => $userType === 'doctor' ? 'doctor_requests.php' : 'student_chats.php', 'name' => 'Chats'],
        'show chats' => ['page' => $userType === 'doctor' ? 'doctor_requests.php' : 'student_chats.php', 'name' => 'Chats'],
        'chat requests' => ['page' => $userType === 'doctor' ? 'doctor_requests.php' : 'student_chats.php', 'name' => 'Chat Requests'],
        
        // Home/Dashboard
        'go home' => ['page' => 'index.php', 'name' => 'Home Dashboard'],
        'open home' => ['page' => 'index.php', 'name' => 'Home Dashboard'],
        'go to dashboard' => ['page' => 'index.php', 'name' => 'Dashboard'],
        'open dashboard' => ['page' => 'index.php', 'name' => 'Dashboard'],
        'main page' => ['page' => 'index.php', 'name' => 'Main Dashboard'],
        
        // Student-specific pages
        'campus map' => ['page' => 'student_map.php', 'name' => 'Campus Map', 'userType' => 'student'],
        'bus map' => ['page' => 'student_map.php', 'name' => 'Campus Map', 'userType' => 'student'],
        'open map' => ['page' => 'student_map.php', 'name' => 'Campus Map', 'userType' => 'student'],
        'bus routes' => ['page' => 'student_map.php', 'name' => 'Campus Map', 'userType' => 'student'],
        'show map' => ['page' => 'student_map.php', 'name' => 'Campus Map', 'userType' => 'student'],
        
        // Doctor-specific pages
        'iot devices' => ['page' => 'device_management.php', 'name' => 'IoT Device Management', 'userType' => 'doctor'],
        'device management' => ['page' => 'device_management.php', 'name' => 'IoT Device Management', 'userType' => 'doctor'],
        'smart switch' => ['page' => 'virtual_switch.php', 'name' => 'Virtual Smart Switch', 'userType' => 'doctor'],
        'virtual switch' => ['page' => 'virtual_switch.php', 'name' => 'Virtual Smart Switch', 'userType' => 'doctor'],
        'open switch' => ['page' => 'virtual_switch.php', 'name' => 'Virtual Smart Switch', 'userType' => 'doctor'],
        
        // Book conversations (student)
        'book conversations' => ['page' => 'book_conversations.php', 'name' => 'Book Conversations', 'userType' => 'student'],
        'book chats' => ['page' => 'book_conversations.php', 'name' => 'Book Conversations', 'userType' => 'student'],
    ];
    
    // Check for exact matches first
    foreach ($navigationCommands as $command => $pageInfo) {
        if (strpos($message, $command) !== false) {
            // Check if this command is restricted to a specific user type
            if (isset($pageInfo['userType']) && $pageInfo['userType'] !== $userType) {
                if ($pageInfo['userType'] === 'doctor') {
                    return "🚫 **Access Restricted**: This feature is only available for doctors. As a student, you can access:\n\n📚 **Book Donations** - Share and find textbooks\n🗺️ **Campus Map** - Bus routes and navigation\n💬 **Your Chats** - Messages with doctors\n👤 **Your Profile** - Account settings\n\nWhat would you like to access?";
                } else {
                    return "🚫 **Access Restricted**: This feature is only available for students. As a doctor, you can access:\n\n👤 **Your Profile** - Manage availability and schedule\n💬 **Chat Requests** - Student messages\n🔧 **IoT Devices** - Smart switch management\n⚡ **Virtual Switch** - Manual status control\n\nWhat would you like to access?";
                }
            }
            
            return "🚀 **Opening " . $pageInfo['name'] . "**\n\n" . 
                   "I'm redirecting you to the " . $pageInfo['name'] . " page now!\n\n" .
                   "**Navigation Command Executed**: `" . ucwords($command) . "`\n\n" .
                   "**Page**: " . $pageInfo['name'] . "\n" .
                   "**Action**: Opening page...\n\n" .
                   "**[NAVIGATE:" . $pageInfo['page'] . "]**";
        }
    }
    
    // Check for partial matches or similar commands
    $partialMatches = [
        'open' => "🔍 **Navigation Help**: I can help you open pages! Try saying:\n\n" .
                 ($userType === 'student' ? 
                    "📚 \"Open book donations\"\n🗺️ \"Open campus map\"\n💬 \"Open my chats\"\n👤 \"Open my profile\"\n🏠 \"Go home\"" :
                    "👤 \"Open my profile\"\n💬 \"Open chat requests\"\n🔧 \"Open IoT devices\"\n⚡ \"Open virtual switch\"\n🏠 \"Go home\"") .
                 "\n\nWhat page would you like to open?",
                 
        'go to' => "🧭 **Navigation Available**: I can take you to any page! Try:\n\n" .
                  ($userType === 'student' ?
                     "📚 \"Go to book donations\"\n🗺️ \"Go to campus map\"\n💬 \"Go to my chats\"\n👤 \"Go to my profile\"" :
                     "👤 \"Go to my profile\"\n💬 \"Go to chat requests\"\n🔧 \"Go to device management\"\n⚡ \"Go to virtual switch\"") .
                  "\n\nWhere would you like to go?",
                  
        'show' => "📋 **Available Pages**: I can show you:\n\n" .
                 ($userType === 'student' ?
                    "📚 Book Donations Marketplace\n🗺️ Interactive Campus Map\n💬 Your Chat Conversations\n👤 Your Student Profile" :
                    "👤 Your Doctor Profile\n💬 Student Chat Requests\n🔧 IoT Device Management\n⚡ Virtual Smart Switch") .
                 "\n\nWhat would you like to see?",
    ];
    
    foreach ($partialMatches as $partial => $response) {
        if (strpos($message, $partial) !== false) {
            return $response;
        }
    }
    
    return null; // No navigation command found
}

function logChatbotConversation($userId, $userType, $message, $response) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Create chatbot_conversations table if it doesn't exist
        $createTable = "CREATE TABLE IF NOT EXISTS chatbot_conversations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            user_type ENUM('doctor', 'student') NOT NULL,
            message TEXT NOT NULL,
            response TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $conn->exec($createTable);
        
        // Insert conversation
        $stmt = $conn->prepare("INSERT INTO chatbot_conversations (user_id, user_type, message, response) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $userType, $message, $response]);
        
    } catch (Exception $e) {
        error_log("Failed to log chatbot conversation: " . $e->getMessage());
    }
}
