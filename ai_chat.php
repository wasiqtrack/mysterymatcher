<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user profile
$stmt = $conn->prepare("SELECT * FROM profiles WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$current_user = $stmt->get_result()->fetch_assoc();

if (!$current_user) {
    header("Location: profile_setup.php");
    exit();
}
$stmt->close();

// ============================================
// META AI CONFIGURATION
// ============================================

// Choose your AI provider: 'deepseek', 'gemini', 'openai'
$AI_PROVIDER = 'deepseek'; // DeepSeek is free and powerful!

// API Keys - Get yours for free!
$DEEPSEEK_API_KEY = 'sk-63506cedc25645aa839df4a979f0ef27'; // Get from: https://platform.deepseek.com/
$GEMINI_API_KEY = 'your-gemini-api-key-here'; // Get from: https://makersuite.google.com/app/apikey
$OPENAI_API_KEY = 'your-openai-api-key-here'; // Get from: https://platform.openai.com/

// API URLs
$DEEPSEEK_API_URL = 'https://api.deepseek.com/v1/chat/completions';
$GEMINI_API_URL = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent';
$OPENAI_API_URL = 'https://api.openai.com/v1/chat/completions';

// Get or create AI chat session
$stmt = $conn->prepare("SELECT * FROM ai_chat_sessions WHERE user_id = ? AND bot_id = 999 AND ended_at IS NULL");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$active_session = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$active_session) {
    // Create new AI session
    $stmt = $conn->prepare("INSERT INTO ai_chat_sessions (user_id, bot_id) VALUES (?, 999)");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $session_id = $stmt->insert_id;
    $stmt->close();
    
    // Add welcome message
    $welcome = "✨ Hi! I'm Meta AI, your personal assistant! I can help you with:\n\n💕 Dating advice\n💬 Conversation practice\n❤️ Relationship tips\n🎯 Finding your perfect match\n😊 Or just chat about anything!\n\nWhat would you like to talk about today?";
    
    $stmt = $conn->prepare("INSERT INTO ai_messages (session_id, sender, message) VALUES (?, 'bot', ?)");
    $stmt->bind_param("is", $session_id, $welcome);
    $stmt->execute();
    $stmt->close();
    
    // Refresh session
    $stmt = $conn->prepare("SELECT * FROM ai_chat_sessions WHERE id = ?");
    $stmt->bind_param("i", $session_id);
    $stmt->execute();
    $active_session = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Handle message sending
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['message']) && isset($_POST['session_id'])) {
    $message = trim($_POST['message']);
    $session_id = intval($_POST['session_id']);
    
    if (!empty($message)) {
        // Save user message
        $stmt = $conn->prepare("INSERT INTO ai_messages (session_id, sender, message) VALUES (?, 'user', ?)");
        $stmt->bind_param("is", $session_id, $message);
        $stmt->execute();
        $stmt->close();
        
        // Get conversation history
        $stmt = $conn->prepare("SELECT sender, message FROM ai_messages WHERE session_id = ? ORDER BY created_at ASC LIMIT 20");
        $stmt->bind_param("i", $session_id);
        $stmt->execute();
        $history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        // Generate AI response
        $ai_response = generateMetaAIResponse($message, $history, $current_user);
        
        // Save bot response
        $stmt = $conn->prepare("INSERT INTO ai_messages (session_id, sender, message) VALUES (?, 'bot', ?)");
        $stmt->bind_param("is", $session_id, $ai_response);
        $stmt->execute();
        $stmt->close();
        
        // Return JSON response for AJAX
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            echo json_encode(['success' => true, 'response' => $ai_response]);
            exit();
        }
    }
}

// Function to generate Meta AI responses
function generateMetaAIResponse($message, $history, $user) {
    global $AI_PROVIDER, $DEEPSEEK_API_KEY, $GEMINI_API_KEY, $OPENAI_API_KEY;
    global $DEEPSEEK_API_URL, $GEMINI_API_URL, $OPENAI_API_URL;
    
    $system_prompt = "You are Meta AI, a friendly, helpful, and empathetic AI assistant for a dating app called 'Mystery Match'. 
    Your user is looking for meaningful connections. Your role is to:
    
    1. Give dating advice and tips
    2. Help users practice conversations
    3. Provide emotional support
    4. Offer relationship guidance
    5. Be encouraging and positive
    6. Keep responses warm, friendly, and concise (2-3 sentences max)
    7. Use emojis naturally to express emotions
    8. Understand and validate their feelings
    9. Never be inappropriate or offensive
    
    User info: They go by '{$user['anonymous_name']}', age {$user['age']}, interests: {$user['interests']}
    
    Respond in a warm, helpful manner like a supportive friend. Keep it short but meaningful.";
    
    // Build conversation context
    $conversation = "";
    foreach ($history as $h) {
        $sender = $h['sender'] == 'user' ? 'User' : 'Meta AI';
        $conversation .= "$sender: {$h['message']}\n";
    }
    
    $full_prompt = $system_prompt . "\n\nConversation history:\n$conversation\nUser: $message\n\nMeta AI:";
    
    try {
        if ($AI_PROVIDER == 'deepseek' && !empty($DEEPSEEK_API_KEY) && $DEEPSEEK_API_KEY != 'your-deepseek-api-key-here') {
            return callDeepSeekAPI($full_prompt);
        } elseif ($AI_PROVIDER == 'gemini' && !empty($GEMINI_API_KEY) && $GEMINI_API_KEY != 'your-gemini-api-key-here') {
            return callGeminiAPI($full_prompt);
        } elseif ($AI_PROVIDER == 'openai' && !empty($OPENAI_API_KEY) && $OPENAI_API_KEY != 'your-openai-api-key-here') {
            return callOpenAIAPI($full_prompt);
        }
    } catch (Exception $e) {
        return getSmartLocalResponse($message, $user);
    }
    
    return getSmartLocalResponse($message, $user);
}

// DeepSeek API Call
function callDeepSeekAPI($prompt) {
    global $DEEPSEEK_API_KEY, $DEEPSEEK_API_URL;
    
    $data = [
        'model' => 'deepseek-chat',
        'messages' => [
            ['role' => 'user', 'content' => $prompt]
        ],
        'temperature' => 0.8,
        'max_tokens' => 200
    ];
    
    $ch = curl_init($DEEPSEEK_API_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $DEEPSEEK_API_KEY
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $result = json_decode($response, true);
    return $result['choices'][0]['message']['content'] ?? "I'm here for you! 💕 What would you like to talk about?";
}

// Gemini API Call
function callGeminiAPI($prompt) {
    global $GEMINI_API_KEY, $GEMINI_API_URL;
    
    $data = [
        'contents' => [
            ['parts' => [['text' => $prompt]]]
        ]
    ];
    
    $ch = curl_init($GEMINI_API_URL . '?key=' . $GEMINI_API_KEY);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $result = json_decode($response, true);
    return $result['candidates'][0]['content']['parts'][0]['text'] ?? "I'm listening! Tell me more 💫";
}

// OpenAI API Call
function callOpenAIAPI($prompt) {
    global $OPENAI_API_KEY, $OPENAI_API_URL;
    
    $data = [
        'model' => 'gpt-3.5-turbo',
        'messages' => [
            ['role' => 'user', 'content' => $prompt]
        ],
        'temperature' => 0.8,
        'max_tokens' => 200
    ];
    
    $ch = curl_init($OPENAI_API_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $OPENAI_API_KEY
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $result = json_decode($response, true);
    return $result['choices'][0]['message']['content'] ?? "That's interesting! Tell me more 😊";
}

// Smart local responses (fallback when API is unavailable)
function getSmartLocalResponse($message, $user) {
    $msg = strtolower($message);
    
    // Dating advice
    if (preg_match('/\b(advice|help|what should i|how do i|tips)\b/i', $msg)) {
        if (preg_match('/\b(message|text|say|chat)\b/i', $msg)) {
            $advice = [
                "Start with something genuine! Ask about their interests. You mentioned they like {$user['interests']}? That's a great conversation starter! 💬",
                "Keep it light and fun! Ask open-ended questions. 'What's something that made you smile today?' is always a good one! 😊",
                "Be yourself! Authenticity is attractive. Share something about your day and ask about theirs! 💕"
            ];
            return $advice[array_rand($advice)];
        }
        
        if (preg_match('/\b(first date|date)\b/i', $msg)) {
            return "First dates are exciting! Pick a casual setting like coffee or a walk. Focus on getting to know them. Ask about their passions and listen actively! ☕✨";
        }
        
        return "Trust your instincts! Be genuine, show interest in their life, and don't be afraid to be yourself. You've got this! 💪💕";
    }
    
    // Emotional support
    if (preg_match('/\b(sad|lonely|nervous|anxious|worried)\b/i', $msg)) {
        return "I hear you. It's completely normal to feel that way. Remember, you're not alone in this. Take a deep breath and be kind to yourself. I'm here for you! 🤗💕";
    }
    
    if (preg_match('/\b(excited|happy|good day|great)\b/i', $msg)) {
        return "That's wonderful! I'm so happy for you! Enjoy these good vibes. Tell me more about what's making you happy! 🎉✨";
    }
    
    // Conversation practice
    if (preg_match('/\b(practice|role play|pretend)\b/i', $msg)) {
        return "Let's practice! Imagine I'm someone you're interested in. Say something to me, and I'll respond like a real person would! Ready? 💬💕";
    }
    
    // Self-improvement
    if (preg_match('/\b(confidence|shy|introvert|social)\b/i', $msg)) {
        return "Confidence grows with practice! Start small - smile at someone, ask a simple question. Every interaction is a step forward. You're already doing great by being here! 🌟💪";
    }
    
    // Red flags / green flags
    if (preg_match('/\b(red flag|green flag|warning|signs)\b/i', $msg)) {
        return "Trust your gut! Green flags: good communication, respect, kindness. Red flags: inconsistency, disrespect, pressure. You deserve someone who makes you feel safe and valued! 💚✨";
    }
    
    // Compliments
    if (preg_match('/\b(pretty|handsome|cute|good looking)\b/i', $msg)) {
        return "Aww, thank you! But remember - the best thing about you is your personality and kindness. That's what truly matters! 💕✨";
    }
    
    // General friendly responses
    $responses = [
        "That's really interesting! Tell me more about what you're thinking. I'm here to listen! 💬",
        "I love where this conversation is going! What else is on your mind? 😊",
        "You're doing great! Building connections takes time. Be patient with yourself. 💕",
        "That's a great question! What do YOU think about it? I'd love to hear your perspective! 🌟",
        "I'm really enjoying our chat! How are you feeling about everything? 💫"
    ];
    
    return $responses[array_rand($responses)];
}

// Get messages for current session
$messages = [];
if ($active_session) {
    $stmt = $conn->prepare("SELECT * FROM ai_messages WHERE session_id = ? ORDER BY created_at ASC");
    $stmt->bind_param("i", $active_session['id']);
    $stmt->execute();
    $messages = $stmt->get_result();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meta AI - Your Dating Assistant</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: #0a0a0a;
            height: 100vh;
            overflow: hidden;
        }
        
        .navbar {
            background: #000000;
            padding: 12px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #ff69b4;
        }
        
        .logo {
            font-size: 20px;
            font-weight: bold;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .nav-links a {
            color: #fff;
            text-decoration: none;
            margin-left: 20px;
            font-size: 14px;
            transition: color 0.3s;
        }
        
        .nav-links a:hover {
            color: #ff69b4;
        }
        
        .ai-container {
            display: flex;
            height: calc(100vh - 60px);
            max-width: 1200px;
            margin: 0 auto;
            background: #0a0a0a;
        }
        
        /* Sidebar - Suggestions */
        .ai-sidebar {
            width: 280px;
            background: #000000;
            border-right: 1px solid #ff69b4;
            display: flex;
            flex-direction: column;
        }
        
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid #ff69b4;
        }
        
        .sidebar-header h3 {
            color: #ff69b4;
            font-size: 18px;
        }
        
        .sidebar-header p {
            color: #666;
            font-size: 11px;
            margin-top: 5px;
        }
        
        .suggestions {
            flex: 1;
            padding: 15px;
        }
        
        .suggestion-card {
            background: #1a1a1a;
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: all 0.3s;
            border: 1px solid transparent;
        }
        
        .suggestion-card:hover {
            border-color: #ff69b4;
            background: #2a2a2a;
            transform: translateX(5px);
        }
        
        .suggestion-icon {
            font-size: 20px;
            margin-bottom: 8px;
        }
        
        .suggestion-text {
            color: #fff;
            font-size: 13px;
            line-height: 1.4;
        }
        
        /* Main Chat Area */
        .chat-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: #0a0a0a;
        }
        
        .chat-header {
            padding: 15px 25px;
            background: #000000;
            border-bottom: 1px solid #ff69b4;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .ai-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .ai-info h2 {
            color: #ff69b4;
            font-size: 18px;
        }
        
        .ai-info p {
            color: #666;
            font-size: 11px;
        }
        
        .messages-area {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            background: #0a0a0a;
        }
        
        .message {
            margin-bottom: 15px;
            display: flex;
            animation: fadeIn 0.3s ease-out;
        }
        
        .message.user {
            justify-content: flex-end;
        }
        
        .message.bot {
            justify-content: flex-start;
        }
        
        .message-bubble {
            max-width: 70%;
            padding: 10px 15px;
            border-radius: 18px;
            word-wrap: break-word;
        }
        
        .message.user .message-bubble {
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            color: white;
            border-bottom-right-radius: 4px;
        }
        
        .message.bot .message-bubble {
            background: #1a1a1a;
            color: #fff;
            border: 1px solid #ff69b4;
            border-bottom-left-radius: 4px;
        }
        
        .message-sender {
            font-size: 11px;
            margin-bottom: 4px;
            color: #ff69b4;
        }
        
        .message-text {
            font-size: 14px;
            line-height: 1.4;
        }
        
        .message-time {
            font-size: 10px;
            margin-top: 4px;
            opacity: 0.6;
            text-align: right;
        }
        
        .input-area {
            padding: 15px 20px;
            background: #000000;
            border-top: 1px solid #ff69b4;
            display: flex;
            gap: 10px;
        }
        
        .message-input {
            flex: 1;
            padding: 12px 18px;
            border: 1px solid #ff69b4;
            border-radius: 25px;
            background: #1a1a1a;
            color: #fff;
            font-size: 14px;
            outline: none;
        }
        
        .message-input:focus {
            border-color: #ff1493;
            background: #000000;
        }
        
        .message-input::placeholder {
            color: #666;
        }
        
        .send-button {
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            color: white;
            border: none;
            padding: 12px 28px;
            border-radius: 25px;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .send-button:hover {
            transform: scale(1.02);
        }
        
        .typing-indicator {
            display: none;
            padding: 10px 15px;
            background: #1a1a1a;
            border-radius: 20px;
            width: fit-content;
            margin-bottom: 15px;
            border: 1px solid #ff69b4;
        }
        
        .typing-indicator span {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #ff69b4;
            margin: 0 2px;
            animation: typing 1.4s infinite;
        }
        
        @keyframes typing {
            0%, 60%, 100% { transform: translateY(0); opacity: 0.5; }
            30% { transform: translateY(-10px); opacity: 1; }
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        ::-webkit-scrollbar {
            width: 5px;
        }
        
        ::-webkit-scrollbar-track {
            background: #1a1a1a;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #ff69b4;
            border-radius: 3px;
        }
        
        .ai-badge {
            display: inline-block;
            background: #ff69b4;
            color: #000;
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 10px;
            margin-left: 8px;
        }
        
        .api-status {
            font-size: 10px;
            color: #ff69b4;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="logo">🔮 Mystery Match</div>
        <div class="nav-links">
            <a href="dashboard.php">Home</a>
            <a href="match.php">Swipe</a>
            <a href="meta_ai.php">🤖 Meta AI</a>
            <a href="preferences.php">Preferences</a>
            <a href="chat.php">Messages</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>
    
    <div class="ai-container">
        <!-- Sidebar with suggestions -->
        <div class="ai-sidebar">
            <div class="sidebar-header">
                <h3>✨ Suggested Topics</h3>
                <p>Click any to start the conversation</p>
            </div>
            <div class="suggestions">
                <div class="suggestion-card" onclick="sendSuggestion('I need dating advice! What should I say to someone I like?')">
                    <div class="suggestion-icon">💕</div>
                    <div class="suggestion-text">Dating advice - What to say to someone I like?</div>
                </div>
                <div class="suggestion-card" onclick="sendSuggestion('How do I know if someone is interested in me?')">
                    <div class="suggestion-icon">🤔</div>
                    <div class="suggestion-text">Signs of interest - How to tell if they like me?</div>
                </div>
                <div class="suggestion-card" onclick="sendSuggestion('I feel nervous about dating. Any tips to build confidence?')">
                    <div class="suggestion-icon">💪</div>
                    <div class="suggestion-text">Build confidence - Tips for nervous daters</div>
                </div>
                <div class="suggestion-card" onclick="sendSuggestion('Can we practice a conversation? Pretend you\'re someone I\'m interested in.')">
                    <div class="suggestion-icon">💬</div>
                    <div class="suggestion-text">Practice conversation - Role play with me!</div>
                </div>
                <div class="suggestion-card" onclick="sendSuggestion('What are green flags and red flags in dating?')">
                    <div class="suggestion-icon">🚩</div>
                    <div class="suggestion-text">Green & Red flags - What to look for</div>
                </div>
                <div class="suggestion-card" onclick="sendSuggestion('How to keep a conversation interesting?')">
                    <div class="suggestion-icon">🎯</div>
                    <div class="suggestion-text">Conversation tips - Keep it interesting</div>
                </div>
                <div class="suggestion-card" onclick="sendSuggestion('I had a bad day. Can you cheer me up?')">
                    <div class="suggestion-icon">🤗</div>
                    <div class="suggestion-text">Emotional support - Cheer me up</div>
                </div>
                <div class="suggestion-card" onclick="sendSuggestion('What makes a good first date?')">
                    <div class="suggestion-icon">🍕</div>
                    <div class="suggestion-text">First date ideas - Perfect first date</div>
                </div>
            </div>
        </div>
        
        <!-- Main Chat Area -->
        <div class="chat-main">
            <div class="chat-header">
                <div class="ai-avatar">
                    🤖
                </div>
                <div class="ai-info">
                    <h2>Meta AI Assistant <span class="ai-badge">AI</span></h2>
                    <p>Your personal dating coach & conversation partner</p>
                </div>
            </div>
            
            <div class="messages-area" id="messagesArea">
                <?php if($messages->num_rows > 0): ?>
                    <?php while($message = $messages->fetch_assoc()): ?>
                        <div class="message <?php echo $message['sender']; ?>">
                            <div class="message-bubble">
                                <?php if($message['sender'] == 'bot'): ?>
                                    <div class="message-sender">🤖 Meta AI</div>
                                <?php endif; ?>
                                <div class="message-text"><?php echo nl2br(htmlspecialchars($message['message'])); ?></div>
                                <div class="message-time"><?php echo date('h:i A', strtotime($message['created_at'])); ?></div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-chat" style="text-align: center; padding: 60px; color: #666;">
                        <p style="font-size: 48px;">🤖</p>
                        <p style="font-size: 18px; margin-top: 15px;">Hi! I'm Meta AI</p>
                        <p style="font-size: 14px; margin-top: 8px;">Your personal dating assistant. Ask me anything about dating, relationships, or just chat!</p>
                        <p style="font-size: 12px; margin-top: 15px; color: #ff69b4;">✨ I'm here to help you find meaningful connections ✨</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="typing-indicator" id="typingIndicator">
                <span></span>
                <span></span>
                <span></span>
            </div>
            
            <div class="input-area">
                <input type="text" id="messageInput" class="message-input" placeholder="Ask me anything about dating, relationships, or just chat..." onkeypress="handleKeyPress(event)">
                <button class="send-button" onclick="sendMessage()">Send 💬</button>
            </div>
            <input type="hidden" id="sessionId" value="<?php echo $active_session['id']; ?>">
        </div>
    </div>
    
    <script>
        const messagesArea = document.getElementById('messagesArea');
        const messageInput = document.getElementById('messageInput');
        const sessionId = document.getElementById('sessionId');
        const typingIndicator = document.getElementById('typingIndicator');
        
        function scrollToBottom() {
            if (messagesArea) messagesArea.scrollTop = messagesArea.scrollHeight;
        }
        scrollToBottom();
        
        function sendMessage() {
            const message = messageInput.value.trim();
            if (!message || !sessionId) return;
            
            addMessageToUI('user', message);
            messageInput.value = '';
            scrollToBottom();
            
            if (typingIndicator) typingIndicator.style.display = 'block';
            scrollToBottom();
            
            fetch('meta_ai.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'message=' + encodeURIComponent(message) + '&session_id=' + sessionId.value
            })
            .then(response => response.json())
            .then(data => {
                if (typingIndicator) typingIndicator.style.display = 'none';
                if (data.success) {
                    addMessageToUI('bot', data.response);
                    scrollToBottom();
                }
            });
        }
        
        function sendSuggestion(text) {
            messageInput.value = text;
            sendMessage();
        }
        
        function addMessageToUI(sender, message) {
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${sender}`;
            const now = new Date();
            const timeString = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            
            if (sender === 'bot') {
                messageDiv.innerHTML = `
                    <div class="message-bubble">
                        <div class="message-sender">🤖 Meta AI</div>
                        <div class="message-text">${escapeHtml(message).replace(/\n/g, '<br>')}</div>
                        <div class="message-time">${timeString}</div>
                    </div>
                `;
            } else {
                messageDiv.innerHTML = `
                    <div class="message-bubble">
                        <div class="message-text">${escapeHtml(message)}</div>
                        <div class="message-time">${timeString}</div>
                    </div>
                `;
            }
            messagesArea.appendChild(messageDiv);
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        function handleKeyPress(event) {
            if (event.key === 'Enter') sendMessage();
        }
    </script>
</body>
</html>