<?php
require 'init.php';
require 'chat_utils.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$groupId = isset($_GET['group_id']) ? (int) $_GET['group_id'] : 0;
$userId = (int) $_SESSION['user_id'];

if ($groupId <= 0 || !isUserInGroupChat($pdo, $userId, $groupId)) {
    http_response_code(403);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$creatorStmt = $pdo->prepare('SELECT creator_user_id, group_name, avatar_path FROM group_chats WHERE id = ?');
$creatorStmt->execute([$groupId]);
$group = $creatorStmt->fetch();

if (!$group) {
    http_response_code(404);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$membersStmt = $pdo->prepare(
    'SELECT u.id, u.nickname
     FROM group_chat_members m
     JOIN users u ON u.id = m.user_id
     WHERE m.group_chat_id = ?
     ORDER BY u.nickname ASC'
);
$membersStmt->execute([$groupId]);
$members = $membersStmt->fetchAll();

foreach ($members as &$member) {
    $member['id'] = (int) $member['id'];
    $member['is_creator'] = ((int) $group['creator_user_id'] === (int) $member['id']);
}
unset($member);

echo json_encode(
    [
        'ok' => true,
        'is_creator' => ((int) $group['creator_user_id'] === $userId),
        'creator_user_id' => (int) $group['creator_user_id'],
        'group_name' => (string) $group['group_name'],
        'avatar_url' => !empty($group['avatar_path']) ? buildGroupAvatarUrl($groupId) : '',
        'members_count' => count($members),
        'members' => $members
    ],
    JSON_UNESCAPED_UNICODE
);
