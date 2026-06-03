<?php require 'page_data.php'; ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nexus</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="<?= htmlspecialchars($themeClass, ENT_QUOTES, 'UTF-8') ?>">
    <div class="page">
        <div class="card main-card">
            <h1 class="title">Nexus</h1>

            <?php if (!$isAuthorized): ?>
                <div class="welcome-layout">
                    <div class="welcome-card">
                        <div class="welcome-badge">Закрытый мессенджер</div>
                        <h2 class="welcome-title">Безопасное пространство для общения</h2>
                        <p class="welcome-text">
                            Nexus — это закрытый чат для зарегистрированных пользователей. Здесь можно вести личные переписки,
                            создавать групповые чаты, приглашать участников по тегу и быстро находить нужных людей внутри системы.
                        </p>
                        <div class="welcome-features">
                            <div class="welcome-feature">Личные сообщения между пользователями</div>
                            <div class="welcome-feature">Групповые чаты с управлением участниками</div>
                            <div class="welcome-feature">Профиль, уникальный тег и поиск по тегу</div>
                            <div class="welcome-feature">Хранение данных в MySQL</div>
                        </div>
                        <div class="welcome-actions-inline">
                            <p class="welcome-actions-text">
                                Для доступа к перепискам, профилям и групповым чатам войдите в существующий аккаунт или создайте новый.
                            </p>
                            <div class="welcome-buttons">
                                <a class="welcome-action-button" href="login.php">Авторизация</a>
                                <a class="welcome-action-button secondary-action-button" href="register.php">Регистрация</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php if (empty($_SESSION['email_verified'])): ?>
                    <?php header('Location: confirm_email.php'); exit; ?>
                <?php endif; ?>
                <div class="top-bar">
                    <div class="top-user">
                        <a class="current-avatar-link" href="profile.php">
                            <img class="current-user-avatar" src="<?= htmlspecialchars($currentUser['avatar_url'], ENT_QUOTES, 'UTF-8') ?>" alt="Мой профиль">
                        </a>
                        <span id="currentNickname"><?= htmlspecialchars($currentUser['nickname'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <?php if (!empty($currentUser['is_admin'])): ?>
                        <div class="top-actions">
                            <a class="top-link" href="admin/index.php">Админка</a>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="messenger">
                    <div class="left-panel">
                        <div class="panel-actions">
                            <button type="button" id="openSearchModalButton" class="panel-action-button">Новый личный чат</button>
                            <button type="button" id="openCreateGroupModalButton" class="panel-action-button secondary-panel-button">Новая группа</button>
                        </div>

                        <h3>Диалоги</h3>
                        <div id="chatList" class="chat-list">
                            <?php foreach ($chatList as $chat): ?>
                                <button
                                    type="button"
                                    class="chat-item"
                                    data-chat-id="<?= (int) $chat['chat_id'] ?>"
                                    data-chat-type="<?= htmlspecialchars($chat['chat_type'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-title="<?= htmlspecialchars($chat['title'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-avatar-url="<?= htmlspecialchars((string) $chat['avatar_url'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-group-creator="<?= (int) $chat['is_group_creator'] ?>"
                                    data-first-unread-message-id="<?= (int) $chat['first_unread_message_id'] ?>"
                                >
                                    <div class="chat-item-main">
                                        <?php if ($chat['chat_type'] === 'private'): ?>
                                            <img class="chat-item-avatar" src="<?= htmlspecialchars((string) $chat['avatar_url'], ENT_QUOTES, 'UTF-8') ?>" alt="">
                                        <?php elseif (!empty($chat['avatar_url'])): ?>
                                            <img class="chat-item-avatar" src="<?= htmlspecialchars((string) $chat['avatar_url'], ENT_QUOTES, 'UTF-8') ?>" alt="">
                                        <?php else: ?>
                                            <div class="chat-item-group-badge"><?= htmlspecialchars(mb_strtoupper(mb_substr($chat['title'], 0, 1), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></div>
                                        <?php endif; ?>
                                        <div class="chat-item-texts">
                                            <div class="chat-item-name"><?= htmlspecialchars($chat['title'], ENT_QUOTES, 'UTF-8') ?></div>
                                            <div class="chat-item-tag"><?= $chat['chat_type'] === 'private' ? 'Личный чат' : 'Группа' ?></div>
                                            <?php if (!empty($chat['unread_count'])): ?>
                                                <div class="chat-unread-badge"><?= (int) $chat['unread_count'] ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="center-panel">
                        <div id="emptyChatState" class="empty-chat-state">
                            <div class="empty-chat-title">Диалог не выбран</div>
                            <div class="empty-chat-text">Выбери существующий чат слева или создай новый личный или групповой чат.</div>
                        </div>

                        <div id="chatWorkspace" class="chat-workspace hidden">
                            <div class="active-chat-head">
                                <div class="active-chat-info">
                                    <img id="activeChatAvatar" class="active-chat-avatar hidden" src="" alt="">
                                    <div id="activeChatGroupBadge" class="active-chat-group-badge hidden"></div>
                                    <a id="activeChatTitle" class="active-chat-title disabled-chat-title" href="#">Выбери диалог</a>
                                </div>
                                <button type="button" id="leaveChatButton" class="leave-chat-button">Закрыть чат</button>
                            </div>
                            <div id="chatBox" class="chat-box"></div>
                            <div id="replyPreview" class="reply-preview hidden">
                                <div class="reply-preview-top">
                                    <div id="replyPreviewTitle" class="reply-preview-title"></div>
                                    <button type="button" id="clearReplyButton" class="reply-preview-close">×</button>
                                </div>
                                <div id="replyPreviewText" class="reply-preview-text"></div>
                            </div>
                            <div id="messageImagePreviewWrap" class="message-image-preview-wrap hidden">
                                <img id="messageImagePreview" class="message-image-preview" src="" alt="">
                                <button type="button" id="clearMessageImageButton" class="clear-image-button hidden">Убрать</button>
                            </div>
                            <form id="messageForm" class="message-form">
                                <input type="file" id="messageImageInput" class="hidden" accept="image/png,image/jpeg,image/webp,image/gif">
                                <input type="file" id="messageDocumentInput" class="hidden" accept=".pdf,.doc,.docx,.xls,.xlsx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
                                <button type="button" id="messageImageButton" class="message-image-button icon-button" aria-label="Прикрепить изображение" title="Прикрепить изображение">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M21 19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v14Zm-2 0V5H5v14h14Zm-3-2H8l2.5-3 1.8 2.2 1.2-1.5L16 17Zm-6.5-6.5A1.5 1.5 0 1 0 9.5 7a1.5 1.5 0 0 0 0 3.5Z"></path>
                                    </svg>
                                </button>
                                <button type="button" id="messageDocumentButton" class="message-image-button icon-button" aria-label="Прикрепить документ" title="Прикрепить документ">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Zm0 2.5L18.5 9H14ZM8 13h8v2H8Zm0 4h8v2H8Z"></path>
                                    </svg>
                                </button>
                                <input type="text" id="messageInput" maxlength="1000" placeholder="Введите сообщение" autocomplete="off">
                                <button type="submit" id="messageSendButton" class="icon-button message-send-button" aria-label="Отправить сообщение" title="Отправить сообщение">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M2 21 23 12 2 3v7l15 2-15 2v7Z"></path>
                                    </svg>
                                </button>
                            </form>
                            <div id="messageImageStatus" class="message-image-status hidden"></div>
                        </div>
                    </div>
                </div>

                <div id="searchModal" class="modal-overlay hidden">
                    <div class="modal-card">
                        <div class="modal-head">
                            <h3>Новый личный чат</h3>
                            <button type="button" class="modal-close-button" data-close-modal="searchModal">×</button>
                        </div>
                        <form id="searchForm" class="search-form modal-search-form">
                            <input type="text" id="searchTag" placeholder="Введите тег пользователя" maxlength="32" required>
                            <button type="submit">Найти</button>
                        </form>
                        <div id="searchResult" class="search-result"></div>
                    </div>
                </div>

                <div id="createGroupModal" class="modal-overlay hidden">
                    <div class="modal-card">
                        <div class="modal-head">
                            <h3>Создание группы</h3>
                            <button type="button" class="modal-close-button" data-close-modal="createGroupModal">×</button>
                        </div>
                        <form id="createGroupForm" class="group-create-form">
                            <label>Название группы</label>
                            <input type="text" id="groupName" maxlength="80" placeholder="Название группы" required>
                            <label>Аватар группы</label>
                            <input type="file" id="groupAvatarInput" class="hidden" accept="image/png,image/jpeg,image/webp,image/gif">
                            <button type="button" id="groupAvatarButton" class="avatar-upload-button modal-avatar-button">Выбрать аватар группы</button>
                            <div id="groupAvatarFilename" class="avatar-upload-name"></div>
                            <div id="groupAvatarPreviewWrap" class="group-avatar-preview-wrap hidden">
                                <img id="groupAvatarPreview" class="group-avatar-preview" src="" alt="">
                                <button type="button" id="clearGroupAvatarButton" class="clear-image-button hidden">Убрать</button>
                            </div>
                            <label>Участники</label>
                            <select id="groupMembersSelect" class="modal-select" data-placeholder="Выберите участников" multiple></select>
                            <p class="modal-hint">Нужно выбрать минимум 2 пользователей, не считая создателя.</p>
                            <button type="submit">Создать группу</button>
                        </form>
                        <div id="createGroupMessage" class="error hidden"></div>
                    </div>
                </div>

                <div id="groupManageModal" class="modal-overlay hidden">
                    <div class="modal-card">
                        <div class="modal-head">
                            <h3>Управление группой</h3>
                            <button type="button" class="modal-close-button" data-close-modal="groupManageModal">×</button>
                        </div>
                        <div class="group-manage-avatar-block">
                            <div id="groupManageAvatarBadge" class="active-chat-group-badge"></div>
                            <img id="groupManageAvatarImage" class="group-avatar-preview hidden" src="" alt="">
                        </div>
                        <form id="groupUpdateForm" class="group-manage-form" enctype="multipart/form-data">
                            <label>Название группы</label>
                            <input type="text" id="groupManageName" maxlength="80" placeholder="Название группы">
                            <label>Аватар группы</label>
                            <input type="file" id="groupManageAvatarInput" class="hidden" accept="image/png,image/jpeg,image/webp,image/gif">
                            <button type="button" id="groupManageAvatarButton" class="avatar-upload-button modal-avatar-button">Выбрать новый аватар</button>
                            <div id="groupManageAvatarFilename" class="avatar-upload-name"></div>
                            <div id="groupManageAvatarPreviewWrap" class="group-avatar-preview-wrap hidden">
                                <img id="groupManageAvatarPreview" class="group-avatar-preview" src="" alt="">
                                <button type="button" id="clearGroupManageAvatarButton" class="clear-image-button hidden">Убрать</button>
                            </div>
                            <button type="submit">Сохранить группу</button>
                        </form>
                        <div id="groupMembersList" class="group-members-list"></div>
                        <form id="groupAddForm" class="group-manage-form">
                            <label>Добавить участника</label>
                            <select id="groupAddSelect" class="modal-select" data-placeholder="Выберите пользователя"></select>
                            <button type="submit">Добавить</button>
                        </form>
                        <form id="groupRemoveForm" class="group-manage-form">
                            <label>Удалить участника</label>
                            <select id="groupRemoveSelect" class="modal-select" data-placeholder="Выберите участника"></select>
                            <button type="submit">Удалить</button>
                        </form>
                        <button type="button" id="deleteGroupButton" class="danger-button hidden">Удалить группу</button>
                        <div id="groupManageMessage" class="ok"></div>
                    </div>
                </div>

                <div id="deleteGroupConfirmModal" class="modal-overlay hidden">
                    <div class="modal-card confirm-card">
                        <div class="modal-head">
                            <h3>Удаление группы</h3>
                            <button type="button" class="modal-close-button" data-close-modal="deleteGroupConfirmModal">×</button>
                        </div>
                        <p class="modal-hint">Это действие удалит группу, сообщения и участников. Продолжить?</p>
                        <div class="confirm-actions">
                            <button type="button" id="cancelDeleteGroupButton" class="secondary-panel-button">Отмена</button>
                            <button type="button" id="confirmDeleteGroupButton" class="danger-button">Удалить группу</button>
                        </div>
                    </div>
                </div>

                <div id="messageReadersModal" class="modal-overlay hidden">
                    <div class="modal-card confirm-card">
                        <div class="modal-head">
                            <h3 id="messageReadersTitle">Прочитали сообщение</h3>
                            <button type="button" class="modal-close-button" data-close-modal="messageReadersModal">×</button>
                        </div>
                        <div id="messageReadersList" class="group-members-list"></div>
                    </div>
                </div>

                <div id="imageViewerOverlay" class="image-viewer-overlay hidden" aria-hidden="true">
                    <img id="imageViewerImage" class="image-viewer-image" src="" alt="Просмотр изображения">
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($isAuthorized): ?>
        <script>
            window.initialChatId = <?= (int) $initialChatId ?>;
            window.initialChatType = '<?= htmlspecialchars($initialChatType, ENT_QUOTES, 'UTF-8') ?>';
            window.currentUserId = <?= (int) $currentUser['id'] ?>;
        </script>
        <script src="custom_selects.js"></script>
        <script src="js/chat/api.js"></script>
        <script src="app.js"></script>
    <?php endif; ?>
</body>
</html>
