<?php
// Chatbot Widget Component
// Include this file in any page where you want the chatbot
?>

<!-- Chatbot Widget -->
<div id="chatbot-widget" class="chatbot-widget">
    <div id="chatbot-toggle" class="chatbot-toggle">
        <i class="fas fa-robot"></i>
        <span class="chatbot-badge" id="chatbot-badge">AI</span>
    </div>
    
    <div id="chatbot-container" class="chatbot-container">
        <div class="chatbot-header">
            <div class="chatbot-title">
                <i class="fas fa-robot"></i>
                <span>ZU SmartCampus Assistant</span>
            </div>
            <button id="chatbot-minimize" class="chatbot-minimize">
                <i class="fas fa-minus"></i>
            </button>
        </div>
        
        <div class="chatbot-messages" id="chatbot-messages">
            <div class="chatbot-message bot-message">
                <div class="message-avatar">
                    <i class="fas fa-robot"></i>
                </div>
                <div class="message-content">
                    <p>🎓 Hello! I'm your ZU SmartCampus AI Assistant. I can help you with:</p>
                    <ul style="margin: 10px 0; padding-left: 20px;">
                        <li>Platform features and navigation</li>
                        <li>Academic questions and study help</li>
                        <li>Technical support</li>
                        <li>General knowledge questions</li>
                    </ul>
                    <p>💡 <strong>Try asking:</strong> "How do I chat with doctors?" or "Help me with book donations"</p>
                    <span class="message-time"><?php echo date('H:i'); ?></span>
                </div>
            </div>
        </div>
        
        <div class="chatbot-quick-actions" id="chatbot-quick-actions">
            <div class="quick-actions-title">Quick Help:</div>
            <div class="quick-actions-buttons">
                <button class="quick-action-btn" onclick="sendQuickMessage('How do I use the platform?')">
                    <i class="fas fa-question-circle"></i> Platform Guide
                </button>
                <button class="quick-action-btn" onclick="sendQuickMessage('Help me with features')">
                    <i class="fas fa-star"></i> Features
                </button>
                <button class="quick-action-btn" onclick="sendQuickMessage('How to chat with doctors?')">
                    <i class="fas fa-comments"></i> Chat Help
                </button>
            </div>
        </div>
        
        <div class="chatbot-input-container">
            <div class="chatbot-input-wrapper">
                <input type="text" id="chatbot-input" placeholder="Ask me anything about ZU SmartCampus..." maxlength="500">
                <button id="chatbot-send" class="chatbot-send">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
            <div class="chatbot-typing" id="chatbot-typing" style="display: none;">
                <span></span>
                <span></span>
                <span></span>
                AI is typing...
            </div>
        </div>
    </div>
</div>

<style>
/* 🎨 Blue & White Theme Variables for Chatbot */
.chatbot-widget {
    /* Light Mode - Blue & White */
    --chatbot-bg-color: #ffffff;
    --chatbot-surface-color: #f8f9fa;
    --chatbot-card-bg: #0d6efd;
    --chatbot-text-color: #1a202c;
    --chatbot-secondary-text-color: #64748b;
    --chatbot-accent-color: #0d6efd;
    --chatbot-border-color: rgba(0, 0, 0, 0.1);
    --chatbot-hover-color: #0b5ed7;
    --chatbot-button-text: #ffffff;

    /* Gradients */
    --chatbot-bg-gradient: linear-gradient(135deg, #ffffff, #f8f9fa);
    --chatbot-accent-gradient: linear-gradient(135deg, #0d6efd, #0b5ed7);
}

/* Dark Mode for Chatbot - Blue & Black */
[data-theme="dark"] .chatbot-widget {
    /* Dark Mode - Blue & Black */
    --chatbot-bg-color: #252932;
    --chatbot-surface-color: #1a1d23;
    --chatbot-card-bg: #0d6efd;
    --chatbot-text-color: #e2e8f0;
    --chatbot-secondary-text-color: #94a3b8;
    --chatbot-accent-color: #0d6efd;
    --chatbot-border-color: rgba(255, 255, 255, 0.12);
    --chatbot-hover-color: #0b5ed7;
    --chatbot-button-text: #ffffff;

    /* Gradients */
    --chatbot-bg-gradient: linear-gradient(135deg, #1a1d23, #252932);
    --chatbot-accent-gradient: linear-gradient(135deg, #0d6efd, #0b5ed7);
}

/* Chatbot Widget Styles - Force Visibility */
.chatbot-widget {
    position: fixed !important;
    bottom: 20px !important;
    right: 20px !important;
    z-index: 9999 !important;
    font-family: 'Poppins', sans-serif;
    display: block !important;
    visibility: visible !important;
    opacity: 1 !important;
    pointer-events: auto !important;
}

/* Debug: Ensure chatbot is always visible */
#chatbot-widget {
    display: block !important;
    visibility: visible !important;
    opacity: 1 !important;
    position: fixed !important;
    bottom: 20px !important;
    right: 20px !important;
    z-index: 9999 !important;
}

#chatbot-toggle {
    display: flex !important;
    visibility: visible !important;
    opacity: 1 !important;
}

.chatbot-toggle {
    width: 60px !important;
    height: 60px !important;
    background: var(--chatbot-accent-gradient) !important;
    border-radius: 50% !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    cursor: pointer !important;
    box-shadow: 0 8px 25px rgba(13, 110, 253, 0.4) !important;
    transition: all 0.3s ease !important;
    position: relative !important;
    animation: chatbot-bounce 3s infinite !important;
    visibility: visible !important;
    opacity: 1 !important;
    border: 2px solid var(--chatbot-accent-color) !important;
}

@keyframes chatbot-bounce {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-5px); }
}

.chatbot-toggle:hover {
    transform: translateY(-3px) scale(1.05) !important;
    box-shadow: 0 12px 35px rgba(13, 110, 253, 0.6) !important;
    background: var(--chatbot-hover-color) !important;
}
.chatbot-toggle i {
    color: var(--chatbot-button-text) !important;
    font-size: 26px !important;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2) !important;
    transition: color 0.3s ease !important;
}

.chatbot-badge {
    position: absolute !important;
    top: -5px !important;
    right: -5px !important;
    background: var(--chatbot-button-text) !important;
    color: var(--chatbot-accent-color) !important;
    border-radius: 12px !important;
    padding: 3px 7px !important;
    font-size: 11px !important;
    font-weight: 700 !important;
    animation: badge-pulse 2s infinite !important;
    box-shadow: 0 2px 8px rgba(13, 110, 253, 0.3) !important;
    border: 2px solid var(--chatbot-accent-color) !important;
    transition: background 0.3s ease, color 0.3s ease !important;
}

@keyframes badge-pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}

/* Mobile Responsive Styles */
@media (max-width: 768px) {
    .chatbot-widget {
        bottom: 15px;
        right: 15px;
    }
    
    .chatbot-toggle {
        width: 55px;
        height: 55px;
    }
    
    .chatbot-toggle i {
        font-size: 22px;
    }
    
    .chatbot-container {
        width: calc(100vw - 30px);
        height: calc(100vh - 120px);
        right: 15px;
        bottom: 80px;
        border-radius: 10px;
    }
    
    .chatbot-messages {
        height: calc(100% - 120px);
        padding: 0.75rem;
    }
    
    .message-content {
        max-width: 85%;
        padding: 0.75rem;
        font-size: 0.9rem;
    }
    
    .chatbot-input-wrapper input {
        padding: 0.75rem;
        font-size: 16px; /* Prevents zoom on iOS */
    }
    
    .chatbot-send {
        width: 40px;
        height: 40px;
    }
}

@media (max-width: 480px) {
    .chatbot-widget {
        bottom: 10px;
        right: 10px;
    }
    
    .chatbot-toggle {
        width: 50px;
        height: 50px;
    }
    
    .chatbot-toggle i {
        font-size: 20px;
    }
    
    .chatbot-container {
        width: calc(100vw - 20px);
        height: calc(100vh - 100px);
        right: 10px;
        bottom: 70px;
        border-radius: 8px;
    }
    
    .chatbot-header {
        padding: 0.75rem;
    }
    
    .chatbot-title span {
        font-size: 0.9rem;
    }
    
    .chatbot-messages {
        height: calc(100% - 110px);
        padding: 0.5rem;
    }
    
    .message-content {
        max-width: 90%;
        padding: 0.5rem 0.75rem;
        font-size: 0.85rem;
    }
    
    .message-time {
        font-size: 0.7rem;
    }
    
    .chatbot-input-container {
        padding: 0.5rem;
    }
    
    .chatbot-input-wrapper {
        gap: 0.5rem;
    }
    
    .chatbot-input-wrapper input {
        padding: 0.5rem 0.75rem;
        font-size: 16px;
    }
    
    .chatbot-send {
        width: 35px;
        height: 35px;
    }
    
    .chatbot-send i {
        font-size: 0.8rem;
    }
}

.chatbot-container {
    position: absolute;
    bottom: 80px;
    right: 0;
    width: 350px;
    height: 500px;
    background: var(--chatbot-bg-color);
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    display: none;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid var(--chatbot-border-color);
    transition: background 0.3s ease, border-color 0.3s ease;
}

.chatbot-container.active {
    display: flex;
}

.chatbot-header {
    background: var(--chatbot-card-bg);
    color: var(--chatbot-button-text);
    padding: 1rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: background 0.3s ease, color 0.3s ease;
}

.chatbot-minimize {
    background: none;
    border: none;
    color: var(--chatbot-button-text);
    cursor: pointer;
    padding: 5px;
    border-radius: 5px;
    transition: background 0.3s ease, color 0.3s ease;
}

.chatbot-minimize:hover {
    background: rgba(255, 255, 255, 0.2);
    color: var(--chatbot-button-text);
}

.chatbot-messages {
    flex: 1;
    padding: 1rem;
    overflow-y: auto;
    background: var(--chatbot-bg-color);
    display: flex;
    flex-direction: column;
    gap: 15px;
    transition: background 0.3s ease;
}

.chatbot-message {
    display: flex;
    gap: 10px;
    max-width: 85%;
}

.chatbot-message.user-message {
    align-self: flex-end;
    flex-direction: row-reverse;
}

.message-avatar {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    flex-shrink: 0;
}

.bot-message .message-avatar {
    background: var(--chatbot-card-bg);
    color: var(--chatbot-button-text);
    transition: background 0.3s ease, color 0.3s ease;
}

.user-message .message-avatar {
    background: var(--chatbot-surface-color);
    color: var(--chatbot-text-color);
    border: 1px solid var(--chatbot-border-color);
    transition: background 0.3s ease, color 0.3s ease;
}

.message-content {
    background: var(--chatbot-card-bg);
    color: var(--chatbot-button-text);
    padding: 12px 15px;
    border-radius: 15px;
    position: relative;
    transition: background 0.3s ease, color 0.3s ease;
}

.user-message .message-content {
    background: var(--chatbot-surface-color);
    color: var(--chatbot-text-color);
    border: 1px solid var(--chatbot-border-color);
    margin-left: auto;
}

.message-content p {
    margin: 0;
    line-height: 1.4;
    font-size: 14px;
}

.message-time {
    font-size: 11px;
    opacity: 0.7;
    margin-top: 5px;
    display: block;
}

.chatbot-quick-actions {
    padding: 1rem;
    background: var(--chatbot-bg-color);
    border-top: 1px solid var(--chatbot-border-color);
    transition: background 0.3s ease, border-color 0.3s ease;
}

.quick-actions-title {
    font-size: 12px;
    font-weight: 600;
    color: var(--chatbot-secondary-text-color);
    margin-bottom: 8px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: color 0.3s ease;
}

.quick-actions-buttons {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}

.quick-action-btn {
    background: var(--chatbot-card-bg);
    color: var(--chatbot-button-text);
    border: none;
    padding: 6px 10px;
    border-radius: 15px;
    font-size: 11px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 4px;
}

.quick-action-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(13, 110, 253, 0.3);
    background: var(--chatbot-hover-color);
}

.quick-action-btn i {
    font-size: 10px;
}

.chatbot-input-container {
    padding: 1rem;
    background: var(--chatbot-bg-color);
    border-top: 1px solid var(--chatbot-border-color);
    transition: background 0.3s ease, border-color 0.3s ease;
}

.chatbot-input-wrapper {
    display: flex;
    gap: 10px;
    align-items: center;
}

.chatbot-input-wrapper input {
    flex: 1;
    padding: 1rem;
    border: 1px solid var(--chatbot-border-color);
    border-radius: 25px;
    outline: none;
    font-size: 0.9rem;
    background: var(--chatbot-surface-color);
    color: var(--chatbot-text-color);
    transition: border-color 0.3s ease, background 0.3s ease, color 0.3s ease;
}

.chatbot-input-wrapper input:focus {
    border-color: var(--chatbot-accent-color);
    box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.1);
}

.chatbot-input-wrapper input::placeholder {
    color: var(--chatbot-secondary-text-color);
    opacity: 0.8;
}

.chatbot-send {
    width: 45px;
    height: 45px;
    background: var(--chatbot-accent-color);
    border: none;
    border-radius: 50%;
    color: var(--chatbot-button-text);
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.chatbot-send:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(13, 110, 253, 0.3);
    background: var(--chatbot-hover-color);
}

.chatbot-send:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

.chatbot-typing {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 12px;
    color: var(--chatbot-secondary-text-color);
    margin-top: 10px;
    transition: color 0.3s ease;
}

.chatbot-typing span {
    width: 6px;
    height: 6px;
    background: var(--chatbot-accent-color);
    border-radius: 50%;
    animation: typing 1.4s infinite ease-in-out;
    transition: background 0.3s ease;
}

.chatbot-typing span:nth-child(2) {
    animation-delay: 0.2s;
}

.chatbot-typing span:nth-child(3) {
    animation-delay: 0.4s;
}

@keyframes typing {
    0%, 60%, 100% {
        transform: translateY(0);
    }
    30% {
        transform: translateY(-10px);
    }
}

/* Responsive Design */
@media (max-width: 768px) {
    .chatbot-container {
        width: 320px;
        height: 450px;
        bottom: 70px;
    }
    
    .chatbot-widget {
        bottom: 15px;
        right: 15px;
    }
}

@media (max-width: 480px) {
    .chatbot-container {
        width: calc(100vw - 30px);
        right: -15px;
        height: 400px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('ZU SmartCampus AI Assistant: Initializing chatbot widget...');
    
    const chatbotToggle = document.getElementById('chatbot-toggle');
    const chatbotContainer = document.getElementById('chatbot-container');
    const chatbotMinimize = document.getElementById('chatbot-minimize');
    const chatbotInput = document.getElementById('chatbot-input');
    const chatbotSend = document.getElementById('chatbot-send');
    const chatbotMessages = document.getElementById('chatbot-messages');
    const chatbotTyping = document.getElementById('chatbot-typing');
    
    if (chatbotToggle) {
        console.log('ZU SmartCampus AI Assistant: Chatbot widget loaded successfully!');
    } else {
        console.error('ZU SmartCampus AI Assistant: Failed to load chatbot widget elements');
    }

    // Toggle chatbot
    chatbotToggle.addEventListener('click', function() {
        chatbotContainer.classList.toggle('active');
        if (chatbotContainer.classList.contains('active')) {
            chatbotInput.focus();
        }
    });

    // Minimize chatbot
    chatbotMinimize.addEventListener('click', function() {
        chatbotContainer.classList.remove('active');
    });

    // Send message on Enter key
    chatbotInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    // Send message on button click
    chatbotSend.addEventListener('click', sendMessage);

    function sendMessage() {
        const message = chatbotInput.value.trim();
        if (!message) return;

        // Add user message to chat
        addMessage(message, 'user');
        chatbotInput.value = '';
        
        // Show typing indicator
        showTyping();
        
        // Disable input while processing
        chatbotInput.disabled = true;
        chatbotSend.disabled = true;

        // Send to API
        fetch('chatbot_api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                message: message
            })
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            return response.json();
        })
        .then(data => {
            hideTyping();
            
            if (data.success) {
                // Check if response contains navigation command
                const navigationMatch = data.response.match(/\*\*\[NAVIGATE:([^\]]+)\]\*\*/);
                
                // Add message without navigation marker
                const cleanResponse = data.response.replace(/\*\*\[NAVIGATE:[^\]]+\]\*\*/, '');
                addMessage(cleanResponse, 'bot');
                
                // Handle navigation if present
                if (navigationMatch) {
                    const targetPage = navigationMatch[1];
                    setTimeout(() => {
                        window.location.href = targetPage;
                    }, 2000); // 2 second delay to let user read the message
                }
            } else {
                addMessage('Sorry, I encountered an error. Please try again.', 'bot');
            }
        })
        .catch(error => {
            hideTyping();
            addMessage('Network Error: ' + error.message + '. Please check if the server is running and try again.', 'bot');
            console.error('Chatbot error:', error);
        })
        .finally(() => {
            // Re-enable input
            chatbotInput.disabled = false;
            chatbotSend.disabled = false;
            chatbotInput.focus();
        });
    }

    function addMessage(text, sender) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `chatbot-message ${sender}-message`;
        
        const avatar = document.createElement('div');
        avatar.className = 'message-avatar';
        avatar.innerHTML = sender === 'bot' ? '<i class="fas fa-robot"></i>' : '<i class="fas fa-user"></i>';
        
        const content = document.createElement('div');
        content.className = 'message-content';
        
        const textP = document.createElement('p');
        textP.innerHTML = text.replace(/\n/g, '<br>');
        
        const time = document.createElement('span');
        time.className = 'message-time';
        time.textContent = new Date().toLocaleTimeString('en-US', {
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
        });
        
        content.appendChild(textP);
        content.appendChild(time);
        messageDiv.appendChild(avatar);
        messageDiv.appendChild(content);
        
        chatbotMessages.appendChild(messageDiv);
        chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
    }

    function showTyping() {
        chatbotTyping.style.display = 'flex';
    }

    function hideTyping() {
        chatbotTyping.style.display = 'none';
    }
    
    // Make sendQuickMessage available globally
    window.sendQuickMessage = function(message) {
        chatbotInput.value = message;
        sendMessage();
        
        // Hide quick actions after first use
        const quickActions = document.getElementById('chatbot-quick-actions');
        if (quickActions) {
            quickActions.style.display = 'none';
        }
    };
});
</script>
