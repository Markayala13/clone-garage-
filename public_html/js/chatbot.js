document.addEventListener('DOMContentLoaded', function() {
    // Create DOM elements
    const chatbotContainer = document.createElement('div');
    chatbotContainer.id = 'chatbot-container';
    
    const chatButton = document.createElement('button');
    chatButton.id = 'chatbot-toggle';
    chatButton.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>';
    
    const chatWindow = document.createElement('div');
    chatWindow.id = 'chatbot-window';
    chatWindow.classList.add('hidden');
    
    const chatHeader = document.createElement('div');
    chatHeader.className = 'chatbot-header';
    chatHeader.innerHTML = '<h3>MMS TEAM SUPPORT</h3><button id="chatbot-close">&times;</button>';
    
    const chatMessages = document.createElement('div');
    chatMessages.id = 'chatbot-messages';
    
    const quickRepliesContainer = document.createElement('div');
    quickRepliesContainer.className = 'quick-replies';
    
    const chatInputArea = document.createElement('div');
    chatInputArea.className = 'chatbot-input-area';
    
    const chatInput = document.createElement('input');
    chatInput.type = 'text';
    chatInput.id = 'chatbot-input';
    chatInput.placeholder = 'Type your message...';

    // Honeypot field (hidden)
    const honeypot = document.createElement('input');
    honeypot.type = 'text';
    honeypot.id = 'chatbot-honeypot';
    honeypot.style.display = 'none';
    honeypot.tabIndex = -1;
    honeypot.autocomplete = 'off';
    
    const chatSendBtn = document.createElement('button');
    chatSendBtn.id = 'chatbot-send';
    chatSendBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>';
    
    chatInputArea.appendChild(chatInput);
    chatInputArea.appendChild(honeypot);
    chatInputArea.appendChild(chatSendBtn);
    
    chatWindow.appendChild(chatHeader);
    chatWindow.appendChild(chatMessages);
    chatWindow.appendChild(quickRepliesContainer);
    chatWindow.appendChild(chatInputArea);
    
    chatbotContainer.appendChild(chatButton);
    chatbotContainer.appendChild(chatWindow);
    
    document.body.appendChild(chatbotContainer);
    
    // State
    let isOpen = false;
    const messages = [];
    
    // Quick Replies Data
    const quickReplies = [
        "Race Schedule",
        "Meet the Drivers",
        "Contact Info",
        "Become a Partner"
    ];
    
    function renderQuickReplies() {
        quickRepliesContainer.innerHTML = '';
        quickReplies.forEach(text => {
            const btn = document.createElement('button');
            btn.className = 'quick-reply-btn';
            btn.textContent = text;
            btn.onclick = () => {
                chatInput.value = text;
                sendMessage();
            };
            quickRepliesContainer.appendChild(btn);
        });
    }
    
    // Sound Effect
    function playSound() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.type = 'sine';
            osc.frequency.value = 800;
            gain.gain.value = 0.05;
            osc.start();
            gain.gain.exponentialRampToValueAtTime(0.00001, ctx.currentTime + 0.1);
            setTimeout(() => osc.stop(), 100);
        } catch (e) {
            console.error("Audio error", e);
        }
    }
    
    // Functions
    function toggleChat() {
        isOpen = !isOpen;
        chatWindow.classList.toggle('hidden', !isOpen);
        if (isOpen && messages.length === 0) {
            addMessage('bot', 'Hello! I am the MMS Maple Sport virtual assistant. How can I help you today?');
            renderQuickReplies();
        }
        if (isOpen) {
            setTimeout(() => chatInput.focus(), 100);
            scrollToBottom();
        }
    }
    
    function addMessage(role, text) {
        const msgDiv = document.createElement('div');
        msgDiv.className = `message ${role}`;
        
        // Avatar
        const avatar = document.createElement('div');
        avatar.className = `avatar ${role}`;
        
        // Content
        const content = document.createElement('div');
        content.className = 'message-content';
        
        // Parse Markdown if bot
        if (role === 'bot' && typeof marked !== 'undefined') {
            content.innerHTML = marked.parse(text);
        } else {
            content.textContent = text;
        }
        
        msgDiv.appendChild(avatar);
        msgDiv.appendChild(content);
        
        chatMessages.appendChild(msgDiv);
        scrollToBottom();
        
        messages.push({ role, text });
        
        if (role === 'bot') {
            playSound();
        }
    }
    
    function scrollToBottom() {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
    
    function showTyping() {
        const typingDiv = document.createElement('div');
        typingDiv.className = 'message bot typing';
        typingDiv.id = 'typing-indicator';
        
        const avatar = document.createElement('div');
        avatar.className = 'avatar bot';
        
        const content = document.createElement('div');
        content.className = 'message-content';
        content.innerHTML = '<span></span><span></span><span></span>';
        
        typingDiv.appendChild(avatar);
        typingDiv.appendChild(content);
        
        chatMessages.appendChild(typingDiv);
        scrollToBottom();
    }
    
    function removeTyping() {
        const typingIndicator = document.getElementById('typing-indicator');
        if (typingIndicator) {
            typingIndicator.remove();
        }
    }
    
    async function sendMessage() {
        const text = chatInput.value.trim();
        if (!text) return;
        
        addMessage('user', text);
        chatInput.value = '';
        chatInput.disabled = true;
        chatSendBtn.disabled = true;
        
        // Hide quick replies temporarily
        quickRepliesContainer.style.display = 'none';
        
        showTyping();
        
        try {
            const response = await fetch('api/chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    message: text,
                    history: messages,
                    honeypot: document.getElementById('chatbot-honeypot').value // Send honeypot
                })
            });
            
            // Check if response is JSON
            const contentType = response.headers.get("content-type");
            if (!contentType || !contentType.includes("application/json")) {
                throw new Error("Invalid response (not JSON). PHP might not be running.");
            }

            const data = await response.json();
            removeTyping();
            
            if (response.ok) {
                addMessage('bot', data.response);
            } else {
                addMessage('bot', 'Sorry, there was an error processing your message. Please try again.');
                console.error('Error:', data.error);
            }
        } catch (error) {
            removeTyping();
            console.error('Fetch error:', error);

            if (window.location.protocol === 'file:') {
                addMessage('bot', '⚠️ **LOCAL MODE**: Chat requires a PHP server. Upload to hosting to work with OpenAI.');
                setTimeout(() => addMessage('bot', '[Simulation] On real hosting, GPT-4 would answer here based on team info.'), 1000);
            } else if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
                addMessage('bot', '⚠️ **LOCAL ERROR**: You are using a server that does not support PHP (likely Live Server). Chat needs a real PHP server.');
                setTimeout(() => addMessage('bot', '[Simulation] On real hosting, GPT-4 would answer here.'), 1000);
            } else {
                addMessage('bot', 'Connection error. Please check if the PHP server is running.');
            }
        } finally {
            chatInput.disabled = false;
            chatSendBtn.disabled = false;
            chatInput.focus();
            // Show quick replies again
            quickRepliesContainer.style.display = 'flex';
        }
    }
    
    // Event Listeners
    chatButton.addEventListener('click', toggleChat);
    document.getElementById('chatbot-close').addEventListener('click', toggleChat);
    
    chatSendBtn.addEventListener('click', sendMessage);
    
    chatInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            sendMessage();
        }
    });
});