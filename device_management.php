<?php
session_start();
require_once 'models/Doctor.php';

// Check if doctor is logged in
if(!isset($_SESSION['doctor_id'])) {
    header("Location: login.php");
    exit();
}

$doctor = new Doctor();
$doctor_info = $doctor->getDoctorById($_SESSION['doctor_id']);
$apiKey = md5($doctor_info['email'] . $doctor_info['id'] . 'iot_secret');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IoT Device Management - Zarqa University</title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="assets/theme-manager.js"></script>
    <style>
        /* === THEME: Blue & White (Light) / Black & Blue (Dark) === */
        :root {
            --accent-blue: #0d6efd;
            --transition-fast: 180ms;
            --radius: 12px;

            /* Light mode */
            --bg: #f8f9fa;
            --surface: #ffffff;
            --text: #1a202c;
            --muted: #64748b;
            --card-shadow: 0 4px 12px rgba(0,0,0,0.08);
            --button-text: #ffffff;
            --border-color: rgba(0,0,0,0.1);
        }

        [data-theme="dark"] {
            --bg: #1a1d23;
            --surface: #252932;
            --text: #e2e8f0;
            --muted: #94a3b8;
            --card-shadow: 0 4px 12px rgba(0,0,0,0.3);
            --button-text: #ffffff;
            --border-color: rgba(255,255,255,0.12);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Cairo', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
            transition: background var(--transition-fast) ease, color var(--transition-fast) ease;
            padding: 2rem;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            margin-bottom: 3rem;
            color: var(--text);
            transition: color var(--transition-fast) ease;
        }

        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            font-weight: 700;
            color: var(--text);
        }

        .header p {
            font-size: 1.2rem;
            color: var(--muted);
        }

        .devices-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .device-card {
            background: var(--surface);
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            padding: 1.5rem;
            color: var(--text);
            box-shadow: var(--card-shadow);
            transition: all var(--transition-fast) ease;
        }

        .device-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px rgba(13,110,253,0.12);
        }

        .device-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .device-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: var(--button-text);
            transition: all var(--transition-fast) ease;
        }

        .virtual-icon {
            background: var(--accent-blue);
        }

        .physical-icon {
            background: linear-gradient(145deg, #e74c3c, #c0392b);
        }

        .device-info h3 {
            color: var(--text);
            margin: 0;
            font-size: 1.3rem;
            transition: color var(--transition-fast) ease;
        }

        .device-info p {
            color: var(--muted);
            margin: 0.3rem 0 0 0;
            font-size: 0.9rem;
            transition: color var(--transition-fast) ease;
        }

        .device-status {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            color: var(--text);
        }

        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        .status-online {
            background: #27ae60;
        }

        .status-offline {
            background: #e74c3c;
        }

        .status-unknown {
            background: #f39c12;
        }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }

        .device-actions {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .action-btn {
            flex: 1;
            padding: 0.8rem 1rem;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-fast) ease;
            text-decoration: none;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .primary-btn {
            background: var(--accent-blue);
            color: var(--button-text);
            border: none;
            box-shadow: 0 4px 12px rgba(13,110,253,0.15);
        }

        .primary-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(13,110,253,0.22);
        }

        .secondary-btn {
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border-color);
        }

        .secondary-btn:hover {
            background: var(--accent-blue);
            color: var(--button-text);
            transform: translateY(-2px);
            border-color: var(--accent-blue);
        }

        .api-section {
            background: var(--bg);
            border: 1px solid var(--border-color);
            padding: 1.5rem;
            border-radius: var(--radius);
            margin-top: 1rem;
            transition: all var(--transition-fast) ease;
        }

        .api-section h4 {
            color: var(--text);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: color var(--transition-fast) ease;
        }

        .api-section p {
            color: var(--muted);
            margin-bottom: 1rem;
        }

        .api-key {
            background: var(--surface);
            color: var(--text);
            padding: 1rem;
            border-radius: var(--radius);
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            word-break: break-all;
            margin-bottom: 1rem;
            position: relative;
            border: 1px solid var(--border-color);
            transition: all var(--transition-fast) ease;
        }

        .copy-btn {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            background: var(--accent-blue);
            color: var(--button-text);
            border: none;
            padding: 0.3rem 0.6rem;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.8rem;
            transition: all var(--transition-fast) ease;
        }

        .copy-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(13,110,253,0.2);
        }

        .instructions {
            background: var(--surface);
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            padding: 1.5rem;
            color: var(--text);
            box-shadow: var(--card-shadow);
            margin-top: 2rem;
            transition: all var(--transition-fast) ease;
        }

        .instructions h2 {
            color: var(--text);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: color var(--transition-fast) ease;
        }

        .instruction-step {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: var(--bg);
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            transition: all var(--transition-fast) ease;
        }

        .instruction-step:hover {
            transform: translateY(-2px);
            box-shadow: var(--card-shadow);
        }

        .step-number {
            background: var(--accent-blue);
            color: var(--button-text);
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            flex-shrink: 0;
        }

        .step-content h4 {
            color: var(--text);
            margin: 0 0 0.5rem 0;
            transition: color var(--transition-fast) ease;
        }

        .step-content p {
            color: var(--muted);
            margin: 0;
            line-height: 1.5;
            transition: color var(--transition-fast) ease;
        }


        .code-block {
            background: var(--surface);
            color: var(--text);
            padding: 1rem;
            border-radius: var(--radius);
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            overflow-x: auto;
            margin: 1rem 0;
            border: 1px solid var(--border-color);
            transition: all var(--transition-fast) ease;
        }

        .download-btn {
            background: var(--accent-blue);
            color: var(--button-text);
            border: none;
            border-radius: var(--radius);
            padding: 0.75rem 1.25rem;
            cursor: pointer;
            transition: all var(--transition-fast) ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1rem;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(13,110,253,0.15);
        }

        .download-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(13,110,253,0.22);
        }
    </style>
</head>
<body>
    <?php include 'components/sidebar_include.php'; ?>
    
    <div class="main-content">
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-microchip"></i> IoT Device Management</h1>
            <p>Manage your virtual and physical smart switch devices</p>
        </div>

        <div class="devices-grid">
            <!-- Virtual Device Card -->
            <div class="device-card">
                <div class="device-header">
                    <div class="device-icon virtual-icon">
                        <i class="fas fa-desktop"></i>
                    </div>
                    <div class="device-info">
                        <h3>Virtual Smart Switch</h3>
                        <p>Web-based interface</p>
                    </div>
                </div>

                <div class="device-status">
                    <div class="status-indicator status-online"></div>
                    <span>Always Available</span>
                </div>

                <div class="device-actions">
                    <a href="virtual_switch.php" class="action-btn primary-btn">
                        <i class="fas fa-external-link-alt"></i>
                        Open Virtual Switch
                    </a>
                </div>

                <div class="api-section">
                    <h4><i class="fas fa-key"></i> API Configuration</h4>
                    <p>Use this API key for physical devices:</p>
                    <div class="api-key">
                        <?php echo $apiKey; ?>
                        <button class="copy-btn" onclick="copyApiKey()">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Physical Device Card -->
            <div class="device-card">
                <div class="device-header">
                    <div class="device-icon physical-icon">
                        <i class="fas fa-toggle-on"></i>
                    </div>
                    <div class="device-info">
                        <h3>Physical IoT Switch</h3>
                        <p>ESP32/Arduino device</p>
                    </div>
                </div>

                <div class="device-status">
                    <div class="status-indicator status-unknown"></div>
                    <span>Status Unknown</span>
                </div>

                <div class="device-actions">
                    <button class="action-btn secondary-btn" onclick="testConnection()">
                        <i class="fas fa-wifi"></i>
                        Test Connection
                    </button>
                    <button class="action-btn secondary-btn" onclick="showSetupGuide()">
                        <i class="fas fa-cog"></i>
                        Setup Guide
                    </button>
                </div>

                <div class="api-section">
                    <h4><i class="fas fa-server"></i> API Endpoint</h4>
                    <p>Your device should connect to:</p>
                    <div class="code-block">
                        <?php echo $_SERVER['HTTP_HOST'] . '/iot_api.php'; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Setup Instructions -->
        <div class="instructions">
            <h2><i class="fas fa-book"></i> Physical Device Setup Instructions</h2>
            
            <div class="instruction-step">
                <div class="step-number">1</div>
                <div class="step-content">
                    <h4>Hardware Requirements</h4>
                    <p>ESP32 Dev Board, Toggle Switch, LED, Resistor (220Ω), Optional: Buzzer, OLED Display</p>
                </div>
            </div>

            <div class="instruction-step">
                <div class="step-number">2</div>
                <div class="step-content">
                    <h4>Download IoT Setup Package</h4>
                    <p>Download the complete IoT setup package containing Arduino code, wiring diagrams, and setup instructions</p>
                    <a href="download_setup.php" class="download-btn">
                        <i class="fas fa-download"></i>
                        Download IoT Setup Package
                    </a>
                    <div style="margin-top: 15px;">
                        <a href="esp32_step_by_step.html" class="download-btn" style="background: linear-gradient(135deg, #667eea, #764ba2); text-decoration: none;" target="_blank">
                            <i class="fas fa-external-link-alt"></i>
                            View Detailed Wiring Guide
                        </a>
                    </div>
                </div>
            </div>

            <div class="instruction-step">
                <div class="step-number">3</div>
                <div class="step-content">
                    <h4>Configure WiFi and API</h4>
                    <p>Update the following variables in the code:</p>
                    <div class="code-block">
const char* ssid = "YOUR_WIFI_SSID";
const char* password = "YOUR_WIFI_PASSWORD";
const char* serverURL = "http://<?php echo $_SERVER['HTTP_HOST']; ?>/iot_api.php";
const char* apiKey = "<?php echo $apiKey; ?>";
                    </div>
                </div>
            </div>

            <div class="instruction-step">
                <div class="step-number">4</div>
                <div class="step-content">
                    <h4>Hardware Connections</h4>
                    <p>Connect the toggle switch to pin 2, LED to pin 4, and buzzer to pin 5</p>
                </div>
            </div>

            <div class="instruction-step">
                <div class="step-number">5</div>
                <div class="step-content">
                    <h4>Upload and Test</h4>
                    <p>Upload the code to your ESP32 and test the connection using the "Test Connection" button above</p>
                </div>
            </div>
        </div>
    </div>

    <script>

        function copyApiKey() {
            const apiKey = document.querySelector('.api-key').textContent.trim();
            navigator.clipboard.writeText(apiKey).then(function() {
                const btn = document.querySelector('.copy-btn');
                const originalHTML = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i>';
                btn.style.background = '#27ae60';
                
                setTimeout(() => {
                    btn.innerHTML = originalHTML;
                    btn.style.background = '#3498db';
                }, 2000);
            });
        }

        function testConnection() {
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Testing...';
            btn.disabled = true;

            // Test API connection
            fetch('iot_api.php', {
                method: 'GET',
                headers: {
                    'X-API-Key': '<?php echo $apiKey; ?>'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    btn.innerHTML = '<i class="fas fa-check"></i> Connected!';
                    btn.style.background = '#27ae60';
                    setTimeout(() => {
                        btn.innerHTML = originalText;
                        btn.style.background = '';
                        btn.disabled = false;
                    }, 3000);
                } else {
                    btn.innerHTML = '<i class="fas fa-times"></i> Failed';
                    btn.style.background = '#e74c3c';
                    setTimeout(() => {
                        btn.innerHTML = originalText;
                        btn.style.background = '';
                        btn.disabled = false;
                    }, 3000);
                }
            })
            .catch(error => {
                btn.innerHTML = '<i class="fas fa-times"></i> Error';
                btn.style.background = '#e74c3c';
                setTimeout(() => {
                    btn.innerHTML = originalText;
                    btn.style.background = '';
                    btn.disabled = false;
                }, 3000);
            });
        }

        function showSetupGuide() {
            alert('Setup guide is displayed below. Follow the step-by-step instructions to configure your physical IoT device.');
        }
    </script>
    </div>
</body>
</html>
