<?php
session_start();
require_once 'models/Doctor.php';
require_once __DIR__ . '/i18n.php';

// Check if doctor is logged in
if(!isset($_SESSION['doctor_id'])) {
    header("Location: login.php");
    exit();
}

$doctor = new Doctor();
$doctor_info = $doctor->getDoctorById($_SESSION['doctor_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Virtual Smart Switch - Zarqa University</title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <?php include __DIR__ . '/ui_toggles.php'; ?>
    
    <!-- Theme Manager - Load early to prevent flash -->
    <script src="assets/theme-manager.js"></script>
    
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            -webkit-font-smoothing: antialiased;
            transition: background var(--transition-fast) ease, color var(--transition-fast) ease;
        }

        .virtual-switch-container {
            background: var(--surface);
            backdrop-filter: blur(20px);
            border-radius: 30px;
            padding: 3rem;
            box-shadow: var(--card-shadow);
            text-align: center;
            max-width: 500px;
            width: 90%;
            border: 1px solid var(--border-color);
            transition: all var(--transition-fast) ease;
        }

        .switch-header {
            margin-bottom: 2rem;
        }

        .switch-header h1 {
            color: var(--text);
            font-size: 2rem;
            margin-bottom: 0.5rem;
            font-weight: 700;
            transition: color var(--transition-fast) ease;
        }

        .switch-header p {
            color: var(--muted);
            font-size: 1.1rem;
            transition: color var(--transition-fast) ease;
        }

        .doctor-info {
            background: var(--bg);
            padding: 1.5rem;
            border-radius: var(--radius);
            margin-bottom: 2rem;
            border-left: 5px solid var(--accent-blue);
            border: 1px solid var(--border-color);
            transition: all var(--transition-fast) ease;
        }

        .doctor-info h3 {
            color: var(--text);
            margin-bottom: 0.5rem;
            font-size: 1.3rem;
            transition: color var(--transition-fast) ease;
        }

        .doctor-info p {
            color: var(--muted);
            margin: 0.3rem 0;
            transition: color var(--transition-fast) ease;
        }

        .virtual-switch {
            position: relative;
            display: inline-block;
            width: 120px;
            height: 60px;
            margin: 2rem 0;
        }

        .virtual-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .switch-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(145deg, #e74c3c, #c0392b);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 60px;
            box-shadow: 
                inset 0 4px 8px rgba(0, 0, 0, 0.2),
                0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .switch-slider:before {
            position: absolute;
            content: "";
            height: 48px;
            width: 48px;
            left: 6px;
            bottom: 6px;
            background: white;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 50%;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        .switch-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 14px;
            font-weight: bold;
            transition: all 0.3s ease;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        input:checked + .switch-slider {
            background: linear-gradient(145deg, #2ecc71, #27ae60);
            box-shadow: 
                inset 0 4px 8px rgba(0, 0, 0, 0.1),
                0 4px 15px rgba(46, 204, 113, 0.3);
        }

        input:checked + .switch-slider:before {
            transform: translateX(60px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        .status-display {
            margin: 2rem 0;
            padding: 1.5rem;
            border-radius: 15px;
            font-size: 1.2rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .status-display.online {
            background: linear-gradient(145deg, rgba(46, 204, 113, 0.1), rgba(39, 174, 96, 0.1));
            color: #27ae60;
            border: 2px solid rgba(46, 204, 113, 0.3);
        }

        .status-display.offline {
            background: linear-gradient(145deg, rgba(231, 76, 60, 0.1), rgba(192, 57, 43, 0.1));
            color: #e74c3c;
            border: 2px solid rgba(231, 76, 60, 0.3);
        }

        .device-info {
            background: var(--bg);
            padding: 1.5rem;
            border-radius: var(--radius);
            margin-top: 2rem;
            text-align: left;
            border: 1px solid var(--border-color);
            transition: all var(--transition-fast) ease;
        }

        .device-info h4 {
            color: var(--text);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: color var(--transition-fast) ease;
        }

        .device-info p {
            color: var(--muted);
            margin: 0.5rem 0;
            font-size: 0.9rem;
            transition: color var(--transition-fast) ease;
        }

        .api-key {
            background: var(--surface);
            color: var(--text);
            padding: 0.8rem;
            border-radius: var(--radius);
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            word-break: break-all;
            margin: 0.5rem 0;
            border: 1px solid var(--border-color);
            transition: all var(--transition-fast) ease;
        }

        .copy-btn {
            background: var(--accent-blue);
            color: var(--button-text);
            border: none;
            padding: 0.5rem 1rem;
            border-radius: var(--radius);
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            margin-top: 0.5rem;
            transition: all var(--transition-fast) ease;
            box-shadow: 0 4px 12px rgba(13,110,253,0.15);
        }

        .copy-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(13,110,253,0.22);
        }

        .loading {
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .success {
            animation: successPulse 0.6s ease-in-out;
        }

        @keyframes successPulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        .back-link {
            position: absolute;
            top: 20px;
            left: 20px;
            background: var(--accent-blue);
            color: var(--button-text);
            text-decoration: none;
            padding: 0.8rem 1.5rem;
            border-radius: 25px;
            font-weight: 600;
            transition: all var(--transition-fast) ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            border: none;
            box-shadow: 0 4px 12px rgba(13,110,253,0.15);
        }

        .back-link:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(13,110,253,0.22);
        }
    </style>
</head>
<body>
    <?php include 'components/sidebar_include.php'; ?>
    
    <div class="main-content" style="display: flex; align-items: center; justify-content: center; min-height: 100vh; width: 100%; position: relative;">


    <div class="virtual-switch-container">
        <div class="switch-header">
            <h1>
                <i class="fas fa-toggle-on"></i> Virtual Smart Switch
            </h1>
            <p>Control your availability status with this virtual IoT device</p>
        </div>

        <?php if($doctor_info): ?>
            <div class="doctor-info">
                <h3><i class="fas fa-user-md"></i> <?php echo htmlspecialchars($doctor_info['name']); ?></h3>
                <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($doctor_info['email']); ?></p>
                <p><i class="fas fa-door-open"></i> Office: <?php echo htmlspecialchars($doctor_info['officeno']); ?></p>
                <?php if(!empty($doctor_info['specialization'])): ?>
                    <p><i class="fas fa-graduation-cap"></i> <?php echo htmlspecialchars($doctor_info['specialization']); ?></p>
                <?php endif; ?>
            </div>

            <div class="virtual-switch">
                <input type="checkbox" id="virtualToggle" <?php echo $doctor_info['status'] === 'online' ? 'checked' : ''; ?>>
                <label for="virtualToggle" class="switch-slider">
                    <span class="switch-content">
                        <i class="fas fa-power-off"></i>
                    </span>
                </label>
            </div>

            <div class="status-display <?php echo $doctor_info['status']; ?>" id="statusDisplay">
                <i class="fas fa-circle"></i>
                Currently <?php echo t('status.' . $doctor_info['status']); ?>
            </div>

            <div class="device-info">
                <h4><i class="fas fa-microchip"></i> IoT Device Information</h4>
                <p><strong>Device Type:</strong> Virtual Smart Switch</p>
                <p><strong>Connection:</strong> Web-based HTTP API</p>
                <p><strong>Status:</strong> <span id="deviceStatus">Connected</span></p>
                <p><strong>Last Update:</strong> <span id="lastUpdate">Just now</span></p>
                
                <h4><i class="fas fa-key"></i> API Key for Physical Device</h4>
                <div class="api-key" id="apiKey"><?php echo md5($doctor_info['email'] . $doctor_info['id'] . 'iot_secret'); ?></div>
                <button class="copy-btn" onclick="copyApiKey()">
                    <i class="fas fa-copy"></i> Copy API Key
                </button>
            </div>
        <?php else: ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i>
                Error loading doctor information.
            </div>
        <?php endif; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const virtualToggle = document.getElementById('virtualToggle');
            const statusDisplay = document.getElementById('statusDisplay');
            const deviceStatus = document.getElementById('deviceStatus');
            const lastUpdate = document.getElementById('lastUpdate');
            const virtualSwitch = document.querySelector('.virtual-switch');
            
            // Function to update UI
            function updateUI(isOnline) {
                const status = isOnline ? 'online' : 'offline';
                const statusText = isOnline ? 'Online' : 'Offline';
                
                statusDisplay.className = `status-display ${status}`;
                statusDisplay.innerHTML = `<i class="fas fa-circle"></i> Currently ${statusText}`;
                
                lastUpdate.textContent = new Date().toLocaleTimeString('en-US', {hour: 'numeric', minute: '2-digit', hour12: true});
            }
            
            // Function to show loading
            function showLoading() {
                virtualSwitch.classList.add('loading');
                virtualToggle.disabled = true;
                deviceStatus.textContent = 'Updating...';
            }
            
            // Function to hide loading
            function hideLoading() {
                virtualSwitch.classList.remove('loading');
                virtualToggle.disabled = false;
                deviceStatus.textContent = 'Connected';
            }
            
            // Function to show success
            function showSuccess() {
                virtualSwitch.classList.add('success');
                setTimeout(() => {
                    virtualSwitch.classList.remove('success');
                }, 600);
            }
            
            // Function to show error
            function showError(message) {
                const errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                errorDiv.style.position = 'fixed';
                errorDiv.style.top = '20px';
                errorDiv.style.right = '20px';
                errorDiv.style.zIndex = '9999';
                errorDiv.style.maxWidth = '300px';
                errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
                
                document.body.appendChild(errorDiv);
                
                setTimeout(() => {
                    if (errorDiv.parentNode) {
                        errorDiv.parentNode.removeChild(errorDiv);
                    }
                }, 5000);
            }
            
            // Add event listener
            virtualToggle.addEventListener('change', function() {
                const newStatus = this.checked ? 'online' : 'offline';
                
                showLoading();
                
                fetch('update_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        status: newStatus
                    })
                })
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    
                    if (data.success) {
                        updateUI(newStatus === 'online');
                        showSuccess();
                        
                        // Show success message
                        const successDiv = document.createElement('div');
                        successDiv.className = 'error-message';
                        successDiv.style.position = 'fixed';
                        successDiv.style.top = '20px';
                        successDiv.style.right = '20px';
                        successDiv.style.zIndex = '9999';
                        successDiv.style.maxWidth = '300px';
                        successDiv.style.backgroundColor = 'rgba(46, 204, 113, 0.1)';
                        successDiv.style.color = '#2ecc71';
                        successDiv.innerHTML = `<i class="fas fa-check-circle"></i> Status updated to ${newStatus}`;
                        
                        document.body.appendChild(successDiv);
                        
                        setTimeout(() => {
                            if (successDiv.parentNode) {
                                successDiv.parentNode.removeChild(successDiv);
                            }
                        }, 3000);
                        
                    } else {
                        this.checked = !this.checked;
                        showError(data.message || 'Failed to update status');
                    }
                })
                .catch(error => {
                    hideLoading();
                    this.checked = !this.checked;
                    showError('Network error. Please try again.');
                    console.error('Error:', error);
                });
            });
            
            // Initialize UI
            const isCurrentlyOnline = virtualToggle.checked;
            updateUI(isCurrentlyOnline);
        });
        
        // Copy API key function
        function copyApiKey() {
            const apiKey = document.getElementById('apiKey').textContent;
            navigator.clipboard.writeText(apiKey).then(function() {
                const btn = document.querySelector('.copy-btn');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i> Copied!';
                btn.style.background = '#27ae60';
                
                setTimeout(() => {
                    btn.innerHTML = originalText;
                    btn.style.background = '#3498db';
                }, 2000);
            });
        }

        // Theme initialization and icon management
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize theme icon
            function updateThemeIcon() {
                const themeIcon = document.getElementById('theme-icon');
                const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
                
                if (themeIcon) {
                    if (currentTheme === 'dark') {
                        themeIcon.className = 'fas fa-sun';
                    } else {
                        themeIcon.className = 'fas fa-moon';
                    }
                }
            }

            // Update icon on initial load
            updateThemeIcon();

            // Listen for theme changes
            const observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    if (mutation.type === 'attributes' && mutation.attributeName === 'data-theme') {
                        updateThemeIcon();
                    }
                });
            });

            observer.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['data-theme']
            });
        });
    </script>
    </div>
</body>
</html>
