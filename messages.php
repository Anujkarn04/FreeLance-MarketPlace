<?php
// messages.php — Messaging System
require_once 'config.php';
requireLogin();

$pageTitle  = 'Messages';
$myId       = $_SESSION['user_id'];

// Pre-fill receiver from URL (e.g. from service detail page)
$activeUserId  = (int)($_GET['user']    ?? 0);
$serviceId     = (int)($_GET['service'] ?? 0);

// Get service info for pre-filling subject
$serviceInfo = null;
if ($serviceId) {
    $ss = $conn->prepare("SELECT id, title FROM services WHERE id = ?");
    $ss->bind_param("i", $serviceId);
    $ss->execute();
    $serviceInfo = $ss->get_result()->fetch_assoc();
}

// Handle send message
$sendError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $toId    = (int)($_POST['receiver_id'] ?? 0);
    $subject = trim($_POST['subject'] ?? 'New Message');
    $message = trim($_POST['message'] ?? '');
    $svcId   = (int)($_POST['service_id'] ?? 0) ?: null;

    if (!$toId || !$message) {
        $sendError = 'Please select a recipient and write a message.';
    } elseif ($toId === $myId) {
        $sendError = 'You cannot message yourself.';
    } else {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, service_id, subject, message) VALUES (?,?,?,?,?)");
        $stmt->bind_param("iiiss", $myId, $toId, $svcId, $subject, $message);
        if ($stmt->execute()) {
            $activeUserId = $toId;
            // Mark as active conversation
            redirect(SITE_URL . '/messages.php?user=' . $toId);
        } else {
            $sendError = 'Failed to send message. Please try again.';
        }
    }
}

// Mark messages from active user as read
if ($activeUserId) {
    $markRead = $conn->prepare("UPDATE messages SET is_read=1 WHERE sender_id=? AND receiver_id=?");
    $markRead->bind_param("ii", $activeUserId, $myId);
    $markRead->execute();
}

// Get all conversation partners (people I've messaged or who messaged me)
$convQuery = $conn->prepare("
    SELECT DISTINCT
        CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END AS partner_id
    FROM messages
    WHERE sender_id = ? OR receiver_id = ?
");
$convQuery->bind_param("iii", $myId, $myId, $myId);
$convQuery->execute();
$partnerIds = $convQuery->get_result()->fetch_all(MYSQLI_ASSOC);
$partnerIds = array_column($partnerIds, 'partner_id');

// Fetch partner user data + last message
$conversations = [];
foreach ($partnerIds as $pid) {
    $us = $conn->prepare("SELECT id, username, full_name, avatar FROM users WHERE id = ?");
    $us->bind_param("i", $pid);
    $us->execute();
    $partner = $us->get_result()->fetch_assoc();
    if (!$partner) continue;

    $lm = $conn->prepare("
        SELECT message, created_at, sender_id, is_read
        FROM messages
        WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)
        ORDER BY created_at DESC LIMIT 1
    ");
    $lm->bind_param("iiii", $myId, $pid, $pid, $myId);
    $lm->execute();
    $lastMsg = $lm->get_result()->fetch_assoc();

    $unread = $conn->prepare("SELECT COUNT(*) as c FROM messages WHERE sender_id=? AND receiver_id=? AND is_read=0");
    $unread->bind_param("ii", $pid, $myId);
    $unread->execute();
    $unreadCnt = $unread->get_result()->fetch_assoc()['c'];

    $conversations[] = [
        'partner'   => $partner,
        'last_msg'  => $lastMsg,
        'unread'    => $unreadCnt,
    ];
}

// Sort by most recent message
usort($conversations, fn($a,$b) =>
    strtotime($b['last_msg']['created_at']) - strtotime($a['last_msg']['created_at'])
);

// If no active user yet but conversations exist, pick the first
if (!$activeUserId && !empty($conversations)) {
    $activeUserId = $conversations[0]['partner']['id'];
}

// Load active conversation messages
$chatMessages = [];
$activePartner = null;
if ($activeUserId) {
    $up = $conn->prepare("SELECT id, username, full_name, avatar, bio FROM users WHERE id = ?");
    $up->bind_param("i", $activeUserId);
    $up->execute();
    $activePartner = $up->get_result()->fetch_assoc();

    $msgs = $conn->prepare("
        SELECT m.*, u.username, u.avatar
        FROM messages m JOIN users u ON m.sender_id = u.id
        WHERE (m.sender_id=? AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=?)
        ORDER BY m.created_at ASC
    ");
    $msgs->bind_param("iiii", $myId, $activeUserId, $activeUserId, $myId);
    $msgs->execute();
    $chatMessages = $msgs->get_result()->fetch_all(MYSQLI_ASSOC);
}

// All users for new message compose (excluding self)
$allUsers = $conn->prepare("SELECT id, username, full_name FROM users WHERE id != ? ORDER BY username");
$allUsers->bind_param("i", $myId);
$allUsers->execute();
$allUsersRes = $allUsers->get_result()->fetch_all(MYSQLI_ASSOC);

include 'includes/header.php';
?>

<div class="page-hero">
    <div class="container">
        <div class="breadcrumb">
            <a href="dashboard.php">Dashboard</a>
            <span class="breadcrumb-sep">›</span>
            <span>Messages</span>
        </div>
        <h1>Messages</h1>
        <p>Your conversations with buyers and sellers</p>
    </div>
</div>

<div class="container" style="margin-bottom:3rem;">

    <?php if ($sendError): ?>
        <div class="alert alert-error"><?= e($sendError) ?></div>
    <?php endif; ?>

    <!-- New Message Button -->
    <div style="margin-bottom:1rem;display:flex;justify-content:flex-end;">
        <button class="btn btn-primary" onclick="document.getElementById('newMsgModal').style.display='flex'">
            ✉️ New Message
        </button>
    </div>

    <div class="messages-layout">

        <!-- LEFT: Conversations list -->
        <div class="conversations-list">
            <div style="padding:12px 16px;border-bottom:1px solid var(--navy-4);font-weight:600;font-size:.88rem;color:var(--gray-2);">
                Conversations (<?= count($conversations) ?>)
            </div>

            <?php if (empty($conversations)): ?>
                <div style="padding:2rem;text-align:center;color:var(--gray-3);font-size:.85rem;">
                    No conversations yet.<br>Send your first message!
                </div>
            <?php else: ?>
                <?php foreach ($conversations as $conv): ?>
                    <?php $p = $conv['partner']; ?>
                    <a href="messages.php?user=<?= $p['id'] ?>"
                       class="conv-item <?= $activeUserId == $p['id'] ? 'active' : '' ?> <?= $conv['unread'] > 0 ? 'conv-unread' : '' ?>">
                        <img class="conv-avatar"
                             src="<?= SITE_URL ?>/uploads/avatars/<?= e($p['avatar']) ?>"
                             onerror="this.src='<?= SITE_URL ?>/uploads/avatars/default.png'"
                             alt="<?= e($p['username']) ?>">
                        <div class="conv-info">
                            <div class="conv-name">
                                <?= e($p['full_name']) ?>
                                <?php if ($conv['unread'] > 0): ?>
                                    <span class="badge" style="position:static;display:inline;padding:1px 6px;"><?= $conv['unread'] ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="conv-preview"><?= e(substr($conv['last_msg']['message'] ?? '', 0, 50)) ?></div>
                            <div class="conv-time"><?= timeAgo($conv['last_msg']['created_at'] ?? '') ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- RIGHT: Chat area -->
        <div class="chat-area">
            <?php if ($activePartner): ?>
                <!-- Chat header -->
                <div class="chat-header">
                    <img src="<?= SITE_URL ?>/uploads/avatars/<?= e($activePartner['avatar']) ?>"
                         onerror="this.src='<?= SITE_URL ?>/uploads/avatars/default.png'"
                         style="width:38px;height:38px;border-radius:50%;object-fit:cover;">
                    <div>
                        <div style="font-weight:700;font-size:.95rem;"><?= e($activePartner['full_name']) ?></div>
                        <div style="font-size:.75rem;color:var(--gray-3);">@<?= e($activePartner['username']) ?></div>
                    </div>
                    <a href="profile.php?id=<?= $activePartner['id'] ?>" class="btn btn-secondary btn-sm" style="margin-left:auto;">View Profile</a>
                </div>

                <!-- Messages -->
                <div class="chat-messages" id="chatMessages">
                    <?php if (empty($chatMessages)): ?>
                        <div style="text-align:center;color:var(--gray-4);font-size:.85rem;margin:auto;">
                            No messages yet. Send one below!
                        </div>
                    <?php else: ?>
                        <?php foreach ($chatMessages as $msg): ?>
                            <?php $isSent = $msg['sender_id'] == $myId; ?>
                            <div style="align-self:<?= $isSent ? 'flex-end' : 'flex-start' ?>;">
                                <div class="msg-bubble <?= $isSent ? 'sent' : 'recv' ?>">
                                    <?= nl2br(e($msg['message'])) ?>
                                </div>
                                <div class="msg-time <?= $isSent ? 'msg-sent-time' : '' ?>">
                                    <?= timeAgo($msg['created_at']) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Compose box -->
                <div class="chat-compose">
                    <form method="POST" action="messages.php?user=<?= $activeUserId ?>"
                          style="display:flex;gap:.8rem;width:100%;align-items:flex-end;"
                          data-form="quick_message">
                        <input type="hidden" name="receiver_id" value="<?= $activeUserId ?>">
                        <input type="hidden" name="subject"     value="Re: Conversation">
                        <input type="hidden" name="service_id"  value="">
                        <input type="text" name="message" id="quickMsgInput"
                               class="form-control" placeholder="Type a message…"
                               data-validate="required" data-label="Message"
                               autocomplete="off" style="border-radius:50px;">
                        <button type="submit" name="send_message" class="btn btn-primary" style="flex-shrink:0;">Send ➤</button>
                    </form>
                </div>

            <?php else: ?>
                <div style="display:flex;align-items:center;justify-content:center;height:100%;color:var(--gray-3);flex-direction:column;gap:1rem;">
                    <div style="font-size:3rem;">💬</div>
                    <div>Select a conversation or start a new one</div>
                    <button class="btn btn-outline" onclick="document.getElementById('newMsgModal').style.display='flex'">
                        ✉️ New Message
                    </button>
                </div>
            <?php endif; ?>
        </div>

    </div><!-- end messages-layout -->
</div><!-- end container -->


<!-- ===== NEW MESSAGE MODAL ===== -->
<div id="newMsgModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:999;align-items:center;justify-content:center;padding:1rem;">
    <div class="form-card" style="width:100%;max-width:480px;position:relative;">
        <button onclick="document.getElementById('newMsgModal').style.display='none'"
                style="position:absolute;top:1rem;right:1rem;background:none;border:none;color:var(--gray-3);font-size:1.4rem;cursor:pointer;">✕</button>
        <h3 style="margin-bottom:1.2rem;">New Message</h3>

        <?php if ($sendError): ?><div class="alert alert-error"><?= e($sendError) ?></div><?php endif; ?>

        <form method="POST" action="messages.php" data-form="new_message">
            <div class="form-group">
                <label class="form-label">Send To <span class="req">*</span></label>
                <select name="receiver_id" class="form-control" data-validate="required">
                    <option value="">— Select a user —</option>
                    <?php foreach ($allUsersRes as $u): ?>
                        <option value="<?= $u['id'] ?>"
                            <?= ($activeUserId == $u['id']) ? 'selected' : '' ?>>
                            @<?= e($u['username']) ?> (<?= e($u['full_name']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Subject</label>
                <input type="text" name="subject" class="form-control"
                       value="<?= $serviceInfo ? 'Inquiry: ' . e($serviceInfo['title']) : 'Hello!' ?>"
                       placeholder="Subject…">
            </div>

            <?php if ($serviceId): ?>
                <input type="hidden" name="service_id" value="<?= $serviceId ?>">
                <div class="alert alert-info" style="font-size:.82rem;">
                    📎 Re: <strong><?= e($serviceInfo['title'] ?? '') ?></strong>
                </div>
            <?php else: ?>
                <input type="hidden" name="service_id" value="">
            <?php endif; ?>

            <div class="form-group">
                <label class="form-label">Message <span class="req">*</span></label>
                <textarea name="message" class="form-control" rows="5"
                          placeholder="Write your message here…"
                          data-validate="required|minlength:5" data-label="Message"
                          data-maxchars="2000"></textarea>
            </div>

            <div style="display:flex;gap:1rem;">
                <button type="submit" name="send_message" class="btn btn-primary">Send Message</button>
                <button type="button" onclick="document.getElementById('newMsgModal').style.display='none'"
                        class="btn btn-secondary">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
// Auto-scroll chat to bottom
const chatBox = document.getElementById('chatMessages');
if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;

// Auto-open modal if coming from service page and no existing conversation
<?php if ($serviceId && !$activePartner): ?>
document.getElementById('newMsgModal').style.display = 'flex';
<?php endif; ?>

// Close modal on outside click
document.getElementById('newMsgModal')?.addEventListener('click', function(e) {
    if (e.target === this) this.style.display = 'none';
});
</script>

<?php include 'includes/footer.php'; ?>
