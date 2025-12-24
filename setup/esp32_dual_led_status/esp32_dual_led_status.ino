/*
 * ZU SmartCampus Suite - ESP32 Dual LED Status Controller
 * ESP32 DevKit V1 Code for Doctor Status Control with Red/Green LEDs
 * 
 * Features:
 * - WiFi connectivity to localhost XAMPP server
 * - Push button with TOGGLE functionality (one click switches online↔offline)
 * - Red LED for offline status
 * - Green LED for online status
 * - Automatic database synchronization
 * 
 * Hardware Requirements:
 * - ESP32 DevKit V1
 * - Push Button (connected to GPIO 15)
 * - Red LED (connected to GPIO 4)
 * - Green LED (connected to GPIO 5)
 * - 2x 220Ω Resistors for LEDs
 * - Breadboard and jumper wires
 * 
 * Author: Ahmad Ameen Alkouz
 * Project: ZU SmartCampus Suite
 */

#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include "soc/soc.h"
#include "soc/rtc_cntl_reg.h"
#include "esp_wifi.h"
// WiFi Configuration - CHANGE THESE TO YOUR WIFI CREDENTIALS
const char* ssid = "OrangeFiber_53E0.2.4gzh";
const char* password = "23697106";

// Server Configuration - CHANGE TO YOUR COMPUTER'S IP ADDRESS
// Current computer IP: 192.168.1.59 (verified from ipconfig)
// ESP32 IP: 192.168.1.18
// IMPORTANT: Use %20 for space in URL - HTTPClient requires proper URL encoding
const char* serverURL = "http://192.168.1.59/php%20project/iot_api.php";
const char* apiKey = "94983127780384e3eddee7badef0ef76"; // Get this from virtual_switch.php

// Hardware Pin Configuration
const int BUTTON_PIN = 15;       // Push button pin (INPUT_PULLUP)
const int RED_LED_PIN = 4;       // Red LED for offline status
const int GREEN_LED_PIN = 5;     // Green LED for online status

// State Variables
bool currentStatus = false;      // false = offline, true = online
bool lastButtonState = HIGH;     // HIGH = not pressed (INPUT_PULLUP)
bool buttonPressed = false;      // Track if button was pressed
unsigned long lastDebounceTime = 0;
unsigned long lastSync = 0;
const unsigned long DEBOUNCE_DELAY = 50;     // 50ms debounce delay for quick response
const unsigned long SYNC_INTERVAL = 1000;    // 1 second sync for faster response

// Connection Status
bool wifiConnected = false;
bool apiConnected = false;

void setup() {
  // DISABLE BROWNOUT DETECTOR - Critical for battery operation
  WRITE_PERI_REG(RTC_CNTL_BROWN_OUT_REG, 0);
  
  Serial.begin(115200);
  delay(1000); // Give serial time to initialize
  Serial.println("=================================");
  Serial.println("ZU SmartCampus Suite IoT Device");
  Serial.println("ESP32 Dual LED Status Controller");
  Serial.println("=================================");
  
  // Initialize pins
  pinMode(BUTTON_PIN, INPUT_PULLUP);
  pinMode(RED_LED_PIN, OUTPUT);
  pinMode(GREEN_LED_PIN, OUTPUT);
  
  // Initial LED state - both off
  digitalWrite(RED_LED_PIN, LOW);
  digitalWrite(GREEN_LED_PIN, LOW);
  
  // Show startup sequence
  startupLEDSequence();
  
  // Reduce WiFi power consumption for battery operation
  WiFi.mode(WIFI_STA);
  WiFi.setSleep(false); // Disable sleep for stability
  
  // Connect to WiFi
  connectToWiFi();
  
  // Reduce TX power after WiFi is initialized
  if (wifiConnected) {
    WiFi.setTxPower(WIFI_POWER_11dBm); // Reduce power for battery operation
  }
  
  // Test server connection
  if (wifiConnected) {
    Serial.println("🧪 Testing server connection...");
    testServerConnection();
    syncStatusFromServer();
  } else {
    Serial.println("⚠️ WiFi not connected - working in offline mode");
    Serial.println("   LEDs will still work, but status won't sync to server");
  }
  
  // Read initial button state
  lastButtonState = digitalRead(BUTTON_PIN);
  
  Serial.println("Device Ready!");
  Serial.println("Status: " + String(currentStatus ? "Online" : "Offline"));
  Serial.println("Press button once to TOGGLE status (Online↔Offline)");
  
  // ALWAYS update LEDs at startup, even if WiFi fails
  updateLEDs();
  
  Serial.println("LED Status: Red=" + String(digitalRead(RED_LED_PIN)) + " Green=" + String(digitalRead(GREEN_LED_PIN)));
}

void loop() {
  // Check WiFi connection (but don't block if it fails)
  if (WiFi.status() != WL_CONNECTED && wifiConnected) {
    wifiConnected = false;
    Serial.println("⚠️ WiFi disconnected - attempting reconnection...");
    connectToWiFi();
  } else if (WiFi.status() == WL_CONNECTED) {
    wifiConnected = true;
  }
  
  // Read button state
  bool buttonReading = digitalRead(BUTTON_PIN);
  
  // Detect button press immediately (when button goes LOW)
  if (buttonReading == LOW && lastButtonState == HIGH) {
    // Debounce: only process if enough time has passed since last press
    if (millis() - lastDebounceTime > DEBOUNCE_DELAY) {
      lastDebounceTime = millis();
      
      // TOGGLE status immediately: if online→offline, if offline→online
      currentStatus = !currentStatus;
      
      Serial.println("🔘 BUTTON CLICKED - STATUS TOGGLED!");
      Serial.println("   New Status: " + String(currentStatus ? "ONLINE ✅" : "OFFLINE ❌"));
      Serial.println("   WiFi Connected: " + String(wifiConnected ? "YES" : "NO"));
      
      // Update LEDs immediately for instant visual feedback
      updateLEDs();
      
      // Send update to server (non-blocking)
      if (wifiConnected) {
        Serial.println("   📤 Sending update to server...");
        updateStatusOnServer(currentStatus);
      } else {
        Serial.println("   ❌ Cannot update server - WiFi disconnected!");
      }
    } else {
      Serial.println("   ⚠️ Button press ignored (too fast - debounce)");
    }
  }
  
  // Update last button state for next iteration
  lastButtonState = buttonReading;
  
  // Periodic sync: Check database status every 5 seconds
  // This allows the website to control the ESP32 status
  if (wifiConnected && (millis() - lastSync > SYNC_INTERVAL)) {
    lastSync = millis();
    Serial.println("🔄 Checking database status...");
    syncStatusFromServer();
  }
  
  // ALWAYS update LED status - even if WiFi is disconnected
  // LEDs should work independently of network status
  updateLEDs();
  
  delay(50); // Small delay for stability (reduced for faster response)
}

void connectToWiFi() {
  Serial.println("Connecting to WiFi: " + String(ssid));
  
  // Disconnect first to ensure clean state
  WiFi.disconnect(true);
  delay(1000);
  
  // Set WiFi mode and start connection
  WiFi.mode(WIFI_STA);
  WiFi.begin(ssid, password);
  
  // Show connecting animation
  int attempts = 0;
  while (WiFi.status() != WL_CONNECTED && attempts < 40) {
    delay(500);
    Serial.print(".");
    
    // Blink both LEDs while connecting
    digitalWrite(RED_LED_PIN, attempts % 2);
    digitalWrite(GREEN_LED_PIN, (attempts + 1) % 2);
    
    attempts++;
    
    // Every 10 attempts, try reconnecting
    if (attempts % 10 == 0 && WiFi.status() != WL_CONNECTED) {
      Serial.println("\nRetrying connection...");
      WiFi.disconnect();
      delay(500);
      WiFi.begin(ssid, password);
    }
  }
  
  if (WiFi.status() == WL_CONNECTED) {
    wifiConnected = true;
    Serial.println("");
    Serial.println("WiFi Connected Successfully!");
    Serial.println("IP Address: " + WiFi.localIP().toString());
    Serial.println("Server URL: " + String(serverURL));
    
    // Success animation - green blink
    for(int i = 0; i < 3; i++) {
      digitalWrite(GREEN_LED_PIN, HIGH);
      delay(200);
      digitalWrite(GREEN_LED_PIN, LOW);
      delay(200);
    }
  } else {
    wifiConnected = false;
    Serial.println("");
    Serial.println("WiFi Connection Failed!");
    
    // Error animation - red blink
    for(int i = 0; i < 5; i++) {
      digitalWrite(RED_LED_PIN, HIGH);
      delay(100);
      digitalWrite(RED_LED_PIN, LOW);
      delay(100);
    }
  }
}

void updateStatusOnServer(bool status) {
  if (!wifiConnected) {
    Serial.println("❌ Cannot update status: WiFi not connected");
    return;
  }
  
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("❌ WiFi status check failed: " + String(WiFi.status()));
    wifiConnected = false;
    return;
  }
  
  Serial.println("\n=== UPDATING SERVER ===");
  Serial.println("🔗 Attempting server connection...");
  Serial.println("📡 Server URL: " + String(serverURL));
  Serial.println("🔑 API Key: " + String(apiKey));
  Serial.println("📍 Local IP: " + WiFi.localIP().toString());
  
  // Build URL with API key parameter
  String urlWithKey = String(serverURL) + "?api_key=" + String(apiKey);
  Serial.println("🔗 Full URL: " + urlWithKey);
  
  HTTPClient http;
  http.begin(urlWithKey);
  http.addHeader("Content-Type", "application/json");
  http.setTimeout(5000); // 5 second timeout (reduced to fail faster)
  
  // Create JSON payload
  DynamicJsonDocument doc(1024);
  doc["status"] = status ? "online" : "offline";
  
  String jsonString;
  serializeJson(doc, jsonString);
  
  Serial.println("📤 Updating doctor status to: " + String(status ? "ONLINE" : "OFFLINE"));
  Serial.println("📦 Sending JSON: " + jsonString);
  
  int httpResponseCode = http.POST(jsonString);
  
  Serial.println("📬 HTTP Response Code: " + String(httpResponseCode));
  
  if (httpResponseCode == 200) {
    Serial.println("✅ HTTP 200 OK - Server received request");
  } else if (httpResponseCode > 0 && httpResponseCode != 200) {
    Serial.println("⚠️ HTTP " + String(httpResponseCode) + " - Unexpected response");
  }
  
  if (httpResponseCode > 0) {
    String response = http.getString();
    Serial.println("📨 Server Response: " + response);
    
    // Parse response
    DynamicJsonDocument responseDoc(1024);
    DeserializationError error = deserializeJson(responseDoc, response);
    
    if (error) {
      Serial.println("❌ JSON Parse Error: " + String(error.c_str()));
      apiConnected = false;
    } else if (responseDoc["success"]) {
      apiConnected = true;
      Serial.println("✅ Status updated successfully in database!");
    } else {
      apiConnected = false;
      Serial.println("❌ API Error: " + String(responseDoc["message"].as<String>()));
      if (responseDoc.containsKey("error_code")) {
        Serial.println("   Error Code: " + String(responseDoc["error_code"].as<String>()));
      }
    }
  } else {
    apiConnected = false;
    if (httpResponseCode == -1) {
      Serial.println("❌ Connection Failed: Cannot reach server");
    } else if (httpResponseCode == -11) {
      Serial.println("❌ Timeout: Server not responding");
    } else {
      Serial.println("❌ HTTP Error: " + String(httpResponseCode));
    }
    Serial.println("\n💡 TROUBLESHOOTING TIPS:");
    Serial.println("   1. Check if XAMPP Apache is running");
    Serial.println("   2. Verify server URL: " + String(serverURL));
    Serial.println("   3. Check Windows Firewall settings");
    Serial.println("   4. Verify API key matches a doctor in database");
  }
  
  Serial.println("======================\n");
  http.end();
}

void syncStatusFromServer() {
  if (!wifiConnected) {
    return;
  }
  
  // Build URL with API key parameter
  String urlWithKey = String(serverURL) + "?api_key=" + String(apiKey);
  
  HTTPClient http;
  http.begin(urlWithKey);
  
  int httpResponseCode = http.GET();
  
  if (httpResponseCode > 0) {
    String response = http.getString();
    
    // Parse response
    DynamicJsonDocument doc(1024);
    deserializeJson(doc, response);
    
    if (doc["success"]) {
      String serverStatus = doc["data"]["status"];
      bool serverStatusBool = (serverStatus == "online");
      
      // Only update if different from current status
      if (serverStatusBool != currentStatus) {
        Serial.println("Server status differs from local. Syncing...");
        Serial.println("Server: " + serverStatus + " | Local: " + String(currentStatus ? "online" : "offline"));
        currentStatus = serverStatusBool;
        updateLEDs();
      }
      
      apiConnected = true;
    } else {
      apiConnected = false;
      Serial.println("Sync Error: " + String(doc["message"].as<String>()));
    }
  } else {
    apiConnected = false;
  }
  
  http.end();
}

void updateLEDs() {
  // Always show current status with LEDs, regardless of server connection
  if (currentStatus) {
    // Online - Green LED ON, Red LED OFF
    digitalWrite(GREEN_LED_PIN, HIGH);
    digitalWrite(RED_LED_PIN, LOW);
  } else {
    // Offline - Red LED ON, Green LED OFF
    digitalWrite(RED_LED_PIN, HIGH);
    digitalWrite(GREEN_LED_PIN, LOW);
  }
}

void startupLEDSequence() {
  Serial.println("Running startup LED test...");
  
  // Test both LEDs
  digitalWrite(RED_LED_PIN, HIGH);
  delay(500);
  digitalWrite(RED_LED_PIN, LOW);
  
  digitalWrite(GREEN_LED_PIN, HIGH);
  delay(500);
  digitalWrite(GREEN_LED_PIN, LOW);
  
  // Both together
  digitalWrite(RED_LED_PIN, HIGH);
  digitalWrite(GREEN_LED_PIN, HIGH);
  delay(300);
  digitalWrite(RED_LED_PIN, LOW);
  digitalWrite(GREEN_LED_PIN, LOW);
  
  Serial.println("LED test complete!");
}

// Test server connection with simple GET request
void testServerConnection() {
  // Build URL with API key parameter
  String urlWithKey = String(serverURL) + "?api_key=" + String(apiKey);
  
  HTTPClient http;
  http.begin(urlWithKey);
  http.setTimeout(5000); // 5 second timeout
  
  Serial.println("🌐 Testing GET request to: " + String(serverURL));
  
  int httpResponseCode = http.GET();
  
  Serial.println("📊 Test Response Code: " + String(httpResponseCode));
  
  if (httpResponseCode > 0) {
    String response = http.getString();
    Serial.println("📄 Test Response: " + response.substring(0, 100) + "...");
  } else {
    Serial.println("❌ Connection test failed!");
    if (httpResponseCode == -1) {
      Serial.println("   Reason: Cannot reach server (DNS/Network issue)");
    } else if (httpResponseCode == -11) {
      Serial.println("   Reason: Timeout (Server not responding)");
    }
  }
  
  http.end();
}

// Debug function to print system status
void printSystemStatus() {
  Serial.println("=== System Status ===");
  Serial.println("WiFi: " + String(wifiConnected ? "Connected" : "Disconnected"));
  Serial.println("API: " + String(apiConnected ? "Connected" : "Disconnected"));
  Serial.println("Button: " + String(digitalRead(BUTTON_PIN) == LOW ? "PRESSED" : "RELEASED"));
  Serial.println("Status: " + String(currentStatus ? "Online" : "Offline"));
  Serial.println("Red LED: " + String(digitalRead(RED_LED_PIN) ? "ON" : "OFF"));
  Serial.println("Green LED: " + String(digitalRead(GREEN_LED_PIN) ? "ON" : "OFF"));
  Serial.println("====================");
}
