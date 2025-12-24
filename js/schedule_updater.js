/**
 * Automatic Schedule Updater
 * This script runs in the background to automatically update doctor statuses
 * based on their weekly schedules
 */

class ScheduleUpdater {
    constructor() {
        this.updateInterval = 30000; // Update every 30 seconds for more accuracy
        this.isRunning = false;
        this.lastUpdate = null;
        this.retryCount = 0;
        this.maxRetries = 3;
        
        // Start the updater
        this.start();
        
        // Log initialization
        console.log('Schedule Updater initialized - checking every', this.updateInterval / 1000, 'seconds');
    }
    
    start() {
        if (this.isRunning) {
            console.log('Schedule updater is already running');
            return;
        }
        
        this.isRunning = true;
        console.log('Starting automatic schedule updater...');
        
        // Run immediately on start
        this.checkSchedules();
        
        // Set up interval for regular updates
        this.intervalId = setInterval(() => {
            this.checkSchedules();
        }, this.updateInterval);
    }
    
    stop() {
        if (!this.isRunning) {
            console.log('Schedule updater is not running');
            return;
        }
        
        this.isRunning = false;
        if (this.intervalId) {
            clearInterval(this.intervalId);
            this.intervalId = null;
        }
        
        console.log('Schedule updater stopped');
    }
    
    async checkSchedules() {
        try {
            console.log('Checking schedules at', new Date().toLocaleString());
            
            const response = await fetch('auto_schedule_update.php', {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const result = await response.json();
            
            if (result.success) {
                this.lastUpdate = new Date();
                this.retryCount = 0; // Reset retry count on success
                
                console.log('Schedule update successful:', {
                    timestamp: result.timestamp,
                    doctorsChecked: result.doctors_checked,
                    updatesMade: result.updates_made,
                    errors: result.errors
                });
                
                // If there were updates, show a notification (if on doctor profile page)
                if (result.updates_made > 0 && typeof window !== 'undefined' && window.location.pathname.includes('doctor_profile.php')) {
                    this.showUpdateNotification(result);
                }
                
                // Update UI elements if they exist
                this.updateUIElements(result);
                
            } else {
                throw new Error(result.error || 'Unknown error occurred');
            }
            
        } catch (error) {
            console.error('Schedule update failed:', error);
            this.retryCount++;
            
            if (this.retryCount >= this.maxRetries) {
                console.error(`Schedule updater failed ${this.maxRetries} times. Stopping automatic updates.`);
                this.stop();
                
                // Show error notification
                this.showErrorNotification('Automatic schedule updates have been disabled due to repeated failures. Please check manually.');
            } else {
                console.log(`Retrying in ${this.updateInterval / 1000} seconds... (Attempt ${this.retryCount}/${this.maxRetries})`);
            }
        }
    }
    
    showUpdateNotification(result) {
        // Create a subtle notification
        const notification = document.createElement('div');
        notification.className = 'schedule-notification success';
        notification.innerHTML = `
            <i class="fas fa-sync-alt"></i>
            <span>Status automatically updated based on your schedule</span>
            <button onclick="this.parentElement.remove()" class="close-btn">&times;</button>
        `;
        
        // Add styles if not already present
        if (!document.querySelector('#schedule-notification-styles')) {
            const styles = document.createElement('style');
            styles.id = 'schedule-notification-styles';
            styles.textContent = `
                .schedule-notification {
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: rgba(46, 204, 113, 0.95);
                    color: white;
                    padding: 1rem 1.5rem;
                    border-radius: 8px;
                    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
                    display: flex;
                    align-items: center;
                    gap: 0.5rem;
                    z-index: 10000;
                    font-size: 0.9rem;
                    max-width: 300px;
                    animation: slideInRight 0.3s ease;
                }
                
                .schedule-notification.error {
                    background: rgba(231, 76, 60, 0.95);
                }
                
                .schedule-notification .close-btn {
                    background: none;
                    border: none;
                    color: white;
                    font-size: 1.2rem;
                    cursor: pointer;
                    margin-left: auto;
                    padding: 0;
                    width: 20px;
                    height: 20px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
                
                @keyframes slideInRight {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
            `;
            document.head.appendChild(styles);
        }
        
        document.body.appendChild(notification);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 5000);
    }
    
    showErrorNotification(message) {
        const notification = document.createElement('div');
        notification.className = 'schedule-notification error';
        notification.innerHTML = `
            <i class="fas fa-exclamation-triangle"></i>
            <span>${message}</span>
            <button onclick="this.parentElement.remove()" class="close-btn">&times;</button>
        `;
        
        document.body.appendChild(notification);
        
        // Auto-remove after 10 seconds for errors
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 10000);
    }
    
    updateUIElements(result) {
        // Update last update timestamp if element exists
        const lastUpdateElement = document.querySelector('#last-schedule-update');
        if (lastUpdateElement) {
            lastUpdateElement.textContent = result.timestamp;
        }
        
        // Update status indicator if it exists
        const statusElement = document.querySelector('#current-status');
        if (statusElement && result.updates_made > 0) {
            // Refresh the page status (this would typically be handled by the existing status update mechanism)
            if (typeof updateDoctorStatus === 'function') {
                // Trigger a status refresh
                setTimeout(() => {
                    location.reload();
                }, 1000);
            }
        }
    }
    
    getStatus() {
        return {
            isRunning: this.isRunning,
            lastUpdate: this.lastUpdate,
            retryCount: this.retryCount,
            updateInterval: this.updateInterval
        };
    }
}

// Initialize the schedule updater when the page loads
let scheduleUpdater = null;

document.addEventListener('DOMContentLoaded', function() {
    // Only start the updater on doctor-related pages
    const isDoctorPage = window.location.pathname.includes('doctor_profile.php') || 
                        window.location.pathname.includes('doctor_') ||
                        document.querySelector('[data-doctor-id]');
    
    if (isDoctorPage) {
        scheduleUpdater = new ScheduleUpdater();
        
        // Make it globally accessible for debugging
        window.scheduleUpdater = scheduleUpdater;
        
        // Add visibility change handler to pause/resume when tab is not active
        document.addEventListener('visibilitychange', function() {
            if (scheduleUpdater) {
                if (document.hidden) {
                    console.log('Tab hidden - schedule updater continues in background');
                } else {
                    console.log('Tab visible - schedule updater active');
                    // Trigger an immediate check when tab becomes visible
                    scheduleUpdater.checkSchedules();
                }
            }
        });
        
        // Add beforeunload handler to clean up
        window.addEventListener('beforeunload', function() {
            if (scheduleUpdater) {
                scheduleUpdater.stop();
            }
        });
    }
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ScheduleUpdater;
}
