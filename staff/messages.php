<?php
require_once '../config/database.php';
require_once '../config/languages.php';
require_once '../includes/header.php';

// Get list of residents
$stmt = $conn->prepare("SELECT id, name FROM residents ORDER BY name ASC");
$stmt->execute();
$residents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get selected resident's messages
$selected_resident = isset($_GET['resident_id']) ? $_GET['resident_id'] : null;
?>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h3><?= __('resident_name') ?></h3>
            </div>
            <div class="card-body">
                <div class="list-group">
                    <?php foreach ($residents as $resident): ?>
                        <a href="?resident_id=<?= $resident['id'] ?>" 
                           class="list-group-item list-group-item-action <?= ($selected_resident == $resident['id']) ? 'active' : '' ?>">
                            <?= htmlspecialchars($resident['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3><?= __('messages') ?></h3>
            </div>
            <div class="card-body">
                <?php if ($selected_resident): ?>
                    <div class="chat-container" id="chatContainer">
                        <!-- Messages will be loaded here -->
                    </div>
                    <form id="messageForm" class="mt-3">
                        <input type="hidden" id="resident_id" value="<?= $selected_resident ?>">
                        <div class="input-group">
                            <input type="text" id="messageInput" class="form-control chat-input" placeholder="Type your message...">
                            <button type="submit" class="btn btn-primary"><?= __('send') ?></button>
                        </div>
                    </form>
                <?php else: ?>
                    <p class="text-center"><?= __('select_resident') ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function loadMessages() {
    const residentId = document.getElementById('resident_id').value;
    const chatContainer = document.getElementById('chatContainer');
    
    fetch(`get_messages.php?resident_id=${residentId}`)
        .then(response => response.json())
        .then(messages => {
            let html = '';
            messages.forEach(message => {
                const messageClass = message.sender_id == <?= $_SESSION['staff_id'] ?> ? 'sent' : 'received';
                html += `
                    <div class="chat-message ${messageClass}">
                        <div class="message-content">${message.message}</div>
                        <small class="message-time">${message.created_at}</small>
                    </div>
                `;
            });
            chatContainer.innerHTML = html;
            chatContainer.scrollTop = chatContainer.scrollHeight;
        });
}

document.getElementById('messageForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const residentId = document.getElementById('resident_id').value;
    const messageInput = document.getElementById('messageInput');
    const message = messageInput.value.trim();
    
    if (message) {
        fetch('send_message.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `resident_id=${residentId}&message=${encodeURIComponent(message)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                messageInput.value = '';
                loadMessages();
            }
        });
    }
});

// Load messages every 5 seconds
if (document.getElementById('resident_id')) {
    loadMessages();
    setInterval(loadMessages, 5000);
}
</script>

<?php require_once '../includes/footer.php'; ?> 