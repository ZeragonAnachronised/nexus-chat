const chatList = document.getElementById('chatList');
const chatBox = document.getElementById('chatBox');
const chatWorkspace = document.getElementById('chatWorkspace');
const emptyChatState = document.getElementById('emptyChatState');
const activeChatTitle = document.getElementById('activeChatTitle');
const activeChatAvatar = document.getElementById('activeChatAvatar');
const activeChatGroupBadge = document.getElementById('activeChatGroupBadge');
const leaveChatButton = document.getElementById('leaveChatButton');
const messageForm = document.getElementById('messageForm');
const messageInput = document.getElementById('messageInput');
const messageImageInput = document.getElementById('messageImageInput');
const messageImageButton = document.getElementById('messageImageButton');
const messageDocumentInput = document.getElementById('messageDocumentInput');
const messageDocumentButton = document.getElementById('messageDocumentButton');
const messageImageStatus = document.getElementById('messageImageStatus');
const messageImagePreviewWrap = document.getElementById('messageImagePreviewWrap');
const messageImagePreview = document.getElementById('messageImagePreview');
const clearMessageImageButton = document.getElementById('clearMessageImageButton');
const replyPreview = document.getElementById('replyPreview');
const replyPreviewTitle = document.getElementById('replyPreviewTitle');
const replyPreviewText = document.getElementById('replyPreviewText');
const clearReplyButton = document.getElementById('clearReplyButton');
const searchForm = document.getElementById('searchForm');
const searchTag = document.getElementById('searchTag');
const searchResult = document.getElementById('searchResult');
const createGroupForm = document.getElementById('createGroupForm');
const groupName = document.getElementById('groupName');
const groupAvatarInput = document.getElementById('groupAvatarInput');
const groupAvatarButton = document.getElementById('groupAvatarButton');
const groupAvatarFilename = document.getElementById('groupAvatarFilename');
const groupAvatarPreviewWrap = document.getElementById('groupAvatarPreviewWrap');
const groupAvatarPreview = document.getElementById('groupAvatarPreview');
const clearGroupAvatarButton = document.getElementById('clearGroupAvatarButton');
const groupMembersSelect = document.getElementById('groupMembersSelect');
const createGroupMessage = document.getElementById('createGroupMessage');
const groupUpdateForm = document.getElementById('groupUpdateForm');
const groupManageName = document.getElementById('groupManageName');
const groupManageAvatarBadge = document.getElementById('groupManageAvatarBadge');
const groupManageAvatarImage = document.getElementById('groupManageAvatarImage');
const groupManageAvatarInput = document.getElementById('groupManageAvatarInput');
const groupManageAvatarButton = document.getElementById('groupManageAvatarButton');
const groupManageAvatarFilename = document.getElementById('groupManageAvatarFilename');
const groupManageAvatarPreviewWrap = document.getElementById('groupManageAvatarPreviewWrap');
const groupManageAvatarPreview = document.getElementById('groupManageAvatarPreview');
const clearGroupManageAvatarButton = document.getElementById('clearGroupManageAvatarButton');
const groupMembersList = document.getElementById('groupMembersList');
const groupAddForm = document.getElementById('groupAddForm');
const groupRemoveForm = document.getElementById('groupRemoveForm');
const groupAddSelect = document.getElementById('groupAddSelect');
const groupRemoveSelect = document.getElementById('groupRemoveSelect');
const groupManageMessage = document.getElementById('groupManageMessage');
const deleteGroupButton = document.getElementById('deleteGroupButton');
const searchModal = document.getElementById('searchModal');
const createGroupModal = document.getElementById('createGroupModal');
const groupManageModal = document.getElementById('groupManageModal');
const deleteGroupConfirmModal = document.getElementById('deleteGroupConfirmModal');
const messageReadersModal = document.getElementById('messageReadersModal');
const messageReadersTitle = document.getElementById('messageReadersTitle');
const messageReadersList = document.getElementById('messageReadersList');
const cancelDeleteGroupButton = document.getElementById('cancelDeleteGroupButton');
const confirmDeleteGroupButton = document.getElementById('confirmDeleteGroupButton');
const openSearchModalButton = document.getElementById('openSearchModalButton');
const openCreateGroupModalButton = document.getElementById('openCreateGroupModalButton');
const imageViewerOverlay = document.getElementById('imageViewerOverlay');
const imageViewerImage = document.getElementById('imageViewerImage');

const currentUserId = Number(window.currentUserId || 0);
let activeChatId = 0;
let activeChatType = 'private';
let activeChatAvatarUrl = '';
let activeGroupCreator = false;
let activeGroupMembers = [];
let activeGroupCreatorId = 0;
let lastId = 0;
let isSending = false;
let requestedInitialChatId = Number(window.initialChatId || 0);
let requestedInitialChatType = window.initialChatType === 'group' ? 'group' : 'private';
let privateContacts = [];
let messageObserver = null;
let readStateByMessageId = {};
let activeReply = null;
let pendingScrollMessageId = 0;
let pendingGroupDelete = false;
let pendingScrollToken = 0;

function openModal(modal) {
    modal.classList.remove('hidden');
}

function closeModal(modal) {
    modal.classList.add('hidden');
    if (modal === deleteGroupConfirmModal) {
        pendingGroupDelete = false;
    }
}

function openImageViewer(imageUrl) {
    if (!imageViewerOverlay || !imageViewerImage || !imageUrl) {
        return;
    }
    imageViewerImage.src = imageUrl;
    imageViewerOverlay.classList.remove('hidden');
}

function closeImageViewer() {
    if (!imageViewerOverlay || !imageViewerImage) {
        return;
    }
    imageViewerOverlay.classList.add('hidden');
    imageViewerImage.src = '';
}

document.querySelectorAll('[data-close-modal]').forEach(function (button) {
    button.addEventListener('click', function () {
        const modal = document.getElementById(button.getAttribute('data-close-modal'));
        if (modal) {
            closeModal(modal);
        }
    });
});

[searchModal, createGroupModal, groupManageModal, deleteGroupConfirmModal, messageReadersModal].forEach(function (modal) {
    modal.addEventListener('click', function (e) {
        if (e.target === modal) {
            closeModal(modal);
        }
    });
});

if (imageViewerOverlay) {
    imageViewerOverlay.addEventListener('click', function () {
        closeImageViewer();
    });
}

function setChatVisibility(hasActiveChat) {
    chatWorkspace.classList.toggle('hidden', !hasActiveChat);
    emptyChatState.classList.toggle('hidden', hasActiveChat);
    document.body.classList.toggle('mobile-chat-open', hasActiveChat);
}

function getGroupLetter(title) {
    return title ? title.trim().charAt(0).toUpperCase() : 'G';
}

function refreshCustomSelectUI(select) {
    if (window.refreshCustomSelect) {
        window.refreshCustomSelect(select);
    }
}

function createChatButton(chat) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'chat-item';
    button.dataset.chatId = String(chat.chat_id);
    button.dataset.chatType = chat.chat_type;
    button.dataset.title = chat.title;
    button.dataset.avatarUrl = chat.avatar_url || '';
    button.dataset.groupCreator = chat.is_group_creator ? '1' : '0';
    button.dataset.firstUnreadMessageId = String(chat.first_unread_message_id || 0);

    const wrapper = document.createElement('div');
    wrapper.className = 'chat-item-main';

    if (chat.chat_type === 'private') {
        const avatar = document.createElement('img');
        avatar.className = 'chat-item-avatar';
        avatar.src = chat.avatar_url || 'default_avatar.webp';
        avatar.alt = '';
        wrapper.appendChild(avatar);
    } else {
        if (chat.avatar_url) {
            const avatar = document.createElement('img');
            avatar.className = 'chat-item-avatar';
            avatar.src = chat.avatar_url;
            avatar.alt = '';
            wrapper.appendChild(avatar);
        } else {
            const badge = document.createElement('div');
            badge.className = 'chat-item-group-badge';
            badge.textContent = getGroupLetter(chat.title);
            wrapper.appendChild(badge);
        }
    }

    const texts = document.createElement('div');
    texts.className = 'chat-item-texts';

    const name = document.createElement('div');
    name.className = 'chat-item-name';
    name.textContent = chat.title;

    const subtitle = document.createElement('div');
    subtitle.className = 'chat-item-tag';
    subtitle.textContent = chat.chat_type === 'private' ? 'Личный чат' : 'Группа';

    texts.appendChild(name);
    texts.appendChild(subtitle);

    if (Number(chat.unread_count || 0) > 0) {
        const badge = document.createElement('div');
        badge.className = 'chat-unread-badge';
        badge.textContent = String(chat.unread_count);
        texts.appendChild(badge);
    }

    wrapper.appendChild(texts);
    button.appendChild(wrapper);

    return button;
}

function renderChats(chats) {
    chatList.innerHTML = '';
    for (let i = 0; i < chats.length; i++) {
        chatList.appendChild(createChatButton(chats[i]));
    }
}

function setHeaderView(title, chatType, avatarUrl) {
    activeChatTitle.textContent = title;
    activeChatTitle.href = '#';

    if (chatType === 'group') {
        activeChatTitle.classList.remove('disabled-chat-title');
        if (avatarUrl) {
            activeChatAvatar.classList.remove('hidden');
            activeChatAvatar.src = avatarUrl;
            activeChatGroupBadge.classList.add('hidden');
        } else {
            activeChatAvatar.classList.add('hidden');
            activeChatGroupBadge.classList.remove('hidden');
            activeChatGroupBadge.textContent = getGroupLetter(title);
        }
        return;
    }

    if (chatType === 'private') {
        activeChatTitle.classList.add('disabled-chat-title');
        activeChatAvatar.classList.remove('hidden');
        activeChatAvatar.src = avatarUrl || 'default_avatar.webp';
        activeChatGroupBadge.classList.add('hidden');
        return;
    }

    activeChatTitle.classList.add('disabled-chat-title');
    activeChatAvatar.classList.add('hidden');
    activeChatGroupBadge.classList.add('hidden');
}

function highlightActiveItem() {
    const items = chatList.querySelectorAll('.chat-item');
    for (let i = 0; i < items.length; i++) {
        const sameId = Number(items[i].dataset.chatId) === activeChatId;
        const sameType = items[i].dataset.chatType === activeChatType;
        items[i].classList.toggle('active', sameId && sameType);
    }
}

function renderSelectOptions(select, items, placeholder) {
    select.innerHTML = '';
    const emptyOption = document.createElement('option');
    emptyOption.value = '';
    emptyOption.textContent = placeholder;
    select.appendChild(emptyOption);

    for (let i = 0; i < items.length; i++) {
        const option = document.createElement('option');
        option.value = String(items[i].id);
        option.textContent = items[i].nickname;
        select.appendChild(option);
    }

    refreshCustomSelectUI(select);
}

function renderMultiSelectOptions(select, items) {
    select.innerHTML = '';
    for (let i = 0; i < items.length; i++) {
        const option = document.createElement('option');
        option.value = String(items[i].id);
        option.textContent = items[i].nickname;
        select.appendChild(option);
    }

    refreshCustomSelectUI(select);
}

function updateGroupAvatarPreview(input, filenameNode, previewWrap, previewNode, clearButton) {
    if (input.files && input.files[0]) {
        filenameNode.textContent = input.files[0].name;
        previewWrap.classList.remove('hidden');
        clearButton.classList.remove('hidden');

        const reader = new FileReader();
        reader.onload = function (e) {
            previewNode.src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        filenameNode.textContent = '';
        previewWrap.classList.add('hidden');
        clearButton.classList.add('hidden');
        previewNode.src = '';
    }
}

function clearGroupAvatarSelection(input, filenameNode, previewWrap, previewNode, clearButton) {
    input.value = '';
    updateGroupAvatarPreview(input, filenameNode, previewWrap, previewNode, clearButton);
}

function updateImageStatus() {
    const imageSelected = messageImageInput.files && messageImageInput.files[0];
    const documentSelected = messageDocumentInput.files && messageDocumentInput.files[0];
    if (imageSelected || documentSelected) {
        const selectedParts = [];
        if (imageSelected) {
            selectedParts.push('изображение: ' + messageImageInput.files[0].name);
        }
        if (documentSelected) {
            selectedParts.push('документ: ' + messageDocumentInput.files[0].name);
        }
        messageImageStatus.textContent = 'Выбрано: ' + selectedParts.join(', ');
        messageImageStatus.classList.remove('hidden');
        messageImagePreviewWrap.classList.toggle('hidden', !imageSelected);
        clearMessageImageButton.classList.remove('hidden');

        if (imageSelected) {
            const reader = new FileReader();
            reader.onload = function (e) {
                messageImagePreview.src = e.target.result;
            };
            reader.readAsDataURL(messageImageInput.files[0]);
        } else {
            messageImagePreview.src = '';
        }
    } else {
        messageImageStatus.textContent = '';
        messageImageStatus.classList.add('hidden');
        messageImagePreviewWrap.classList.add('hidden');
        messageImagePreview.src = '';
        clearMessageImageButton.classList.add('hidden');
    }
}

function clearImageSelection() {
    messageImageInput.value = '';
    updateImageStatus();
}

function clearDocumentSelection() {
    messageDocumentInput.value = '';
    updateImageStatus();
}

function getReplyText(messageText, hasImage) {
    let text = (messageText || '').trim();

    if (text.length > 140) {
        text = text.slice(0, 140) + '...';
    }

    if (text !== '' && hasImage) {
        return text + ' [изображение]';
    }

    if (text !== '') {
        return text;
    }

    if (hasImage) {
        return 'Изображение';
    }

    return 'Сообщение';
}

function clearReply() {
    activeReply = null;
    replyPreview.classList.add('hidden');
    replyPreviewTitle.textContent = '';
    replyPreviewText.textContent = '';
}

function setReply(messageId, authorName, messageText, hasImage) {
    activeReply = {
        id: Number(messageId),
        author: authorName || '',
        text: messageText || '',
        hasImage: !!hasImage
    };

    replyPreviewTitle.textContent = activeChatType === 'group' ? 'Ответ: ' + activeReply.author : 'Ответ на сообщение';
    replyPreviewText.textContent = getReplyText(activeReply.text, activeReply.hasImage);
    replyPreview.classList.remove('hidden');
}

function loadPrivateContacts() {
    fetch('get_private_contacts.php', { cache: 'no-store' })
        .then(function (res) {
            if (!res.ok) {
                throw new Error('contacts_load_error');
            }
            return res.json();
        })
        .then(function (data) {
            if (!data.ok) {
                return;
            }
            privateContacts = data.contacts || [];
            renderMultiSelectOptions(groupMembersSelect, privateContacts);
            refreshCustomSelectUI(groupMembersSelect);
        })
        .catch(function () {});
}

function loadGroupMembers(showModalAfterLoad) {
    if (activeChatType !== 'group' || !activeChatId) {
        return;
    }

    fetch('get_group_members.php?group_id=' + activeChatId, { cache: 'no-store' })
        .then(function (res) {
            if (!res.ok) {
                throw new Error('members_load_error');
            }
            return res.json();
        })
        .then(function (data) {
            if (!data.ok) {
                return;
            }

            activeGroupCreator = !!data.is_creator;
            activeGroupMembers = data.members || [];
            activeGroupCreatorId = Number(data.creator_user_id || 0);
            groupManageName.value = data.group_name || '';
            groupManageAvatarFilename.textContent = '';
            clearGroupAvatarSelection(
                groupManageAvatarInput,
                groupManageAvatarFilename,
                groupManageAvatarPreviewWrap,
                groupManageAvatarPreview,
                clearGroupManageAvatarButton
            );

            if (data.avatar_url) {
                groupManageAvatarImage.src = data.avatar_url;
                groupManageAvatarImage.classList.remove('hidden');
                groupManageAvatarBadge.classList.add('hidden');
            } else {
                groupManageAvatarImage.classList.add('hidden');
                groupManageAvatarBadge.classList.remove('hidden');
                groupManageAvatarBadge.textContent = getGroupLetter(data.group_name || activeChatTitle.textContent);
            }

            groupMembersList.innerHTML = '';
            for (let i = 0; i < activeGroupMembers.length; i++) {
                const item = document.createElement('div');
                item.className = 'group-member-row';
                const isCreator = !!activeGroupMembers[i].is_creator || Number(activeGroupMembers[i].id) === activeGroupCreatorId;
                item.textContent = activeGroupMembers[i].nickname + (isCreator ? ' (создатель)' : '');
                groupMembersList.appendChild(item);
            }

            const memberIds = activeGroupMembers.map(function (member) {
                return Number(member.id);
            });

            const addCandidates = privateContacts.filter(function (contact) {
                return memberIds.indexOf(Number(contact.id)) === -1;
            });

            const removeCandidates = activeGroupMembers.filter(function (member) {
                return Number(member.id) !== activeGroupCreatorId;
            });

            renderSelectOptions(groupAddSelect, addCandidates, 'Выберите пользователя');
            renderSelectOptions(groupRemoveSelect, removeCandidates, 'Выберите участника');

            groupAddSelect.disabled = !activeGroupCreator;
            groupRemoveSelect.disabled = !activeGroupCreator;
            groupManageName.disabled = !activeGroupCreator;
            groupManageAvatarButton.disabled = !activeGroupCreator;
            groupManageAvatarInput.disabled = !activeGroupCreator;
            groupAddForm.querySelector('button').disabled = !activeGroupCreator;
            groupRemoveForm.querySelector('button').disabled = !activeGroupCreator;
            groupUpdateForm.querySelector('button[type="submit"]').disabled = !activeGroupCreator;

            groupUpdateForm.classList.toggle('hidden', !activeGroupCreator);
            groupAddForm.classList.toggle('hidden', !activeGroupCreator);
            groupRemoveForm.classList.toggle('hidden', !activeGroupCreator);
            deleteGroupButton.classList.toggle('hidden', !activeGroupCreator);

            const membersCount = Number(data.members_count || (activeGroupMembers ? activeGroupMembers.length : 0));
            groupManageMessage.textContent = activeGroupCreator ? ('Участников: ' + String(membersCount)) : ('Участников: ' + String(membersCount));

            if (showModalAfterLoad) {
                openModal(groupManageModal);
            }
        })
        .catch(function () {});
}

function deleteOwnMessage(messageId) {
    if (!messageId || !activeChatType) {
        return Promise.reject(new Error('bad_message_id'));
    }
    const body = new URLSearchParams();
    body.append('chat_type', activeChatType);
    body.append('message_id', String(messageId));
    return (window.ChatApi ? window.ChatApi.postUrlEncoded('delete_message.php', body) : fetch('delete_message.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
    }).then(function (res) {
        if (!res.ok) {
            throw new Error('delete_error');
        }
        return res.json();
    }));
}

function reportMessage(messageId) {
    if (!messageId || !activeChatType) {
        return Promise.reject(new Error('bad_message_id'));
    }
    const body = new URLSearchParams();
    body.append('chat_type', activeChatType);
    body.append('message_id', String(messageId));
    body.append('reason_code', 'abuse');
    return (window.ChatApi ? window.ChatApi.postUrlEncoded('report_message.php', body) : fetch('report_message.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
    }).then(function (res) {
        if (!res.ok) {
            throw new Error('report_error');
        }
        return res.json();
    }));
}

function setActiveChat(chatId, chatType, title, avatarUrl, isGroupCreator, clearMessages, firstUnreadMessageId) {
    activeChatId = Number(chatId);
    activeChatType = chatType === 'group' ? 'group' : 'private';
    activeChatAvatarUrl = avatarUrl || '';
    activeGroupCreator = !!isGroupCreator;

    if (clearMessages) {
        pendingScrollToken += 1;
        lastId = 0;
        readStateByMessageId = {};
        chatBox.innerHTML = '';
        clearReply();
        pendingScrollMessageId = Number(firstUnreadMessageId || 0);
    }

    setHeaderView(title, activeChatType, activeChatAvatarUrl);
    highlightActiveItem();
    setChatVisibility(true);
    loadMessages();
}

function createMessageRow(item) {
    const row = document.createElement('div');
    row.className = 'message-row';
    row.dataset.messageId = String(item.id);
    row.dataset.senderId = String(item.sender_id);
    row.classList.toggle('own-message', Number(item.sender_id) === currentUserId);

    row.addEventListener('dblclick', function () {
        setReply(item.id, item.nickname, item.message_text || '', !!item.image_url);
    });

    const head = document.createElement('div');
    head.className = 'message-head';

    const author = document.createElement('div');
    author.className = 'message-author';
    author.textContent = item.nickname;

    if (activeChatType === 'group') {
        const avatar = document.createElement('img');
        avatar.className = 'message-author-avatar';
        avatar.src = item.avatar_url || 'default_avatar.webp';
        avatar.alt = '';
        head.appendChild(avatar);
    }

    if (Number(item.sender_id) === currentUserId && activeChatType === 'group') {
        head.appendChild(author);
        if (head.firstChild) {
            head.appendChild(head.firstChild);
        }
    } else {
        head.appendChild(author);
    }
    row.appendChild(head);

    if (item.reply_to_message_id) {
        const replyLink = document.createElement('button');
        replyLink.type = 'button';
        replyLink.className = 'message-parent';

        const replyHeader = document.createElement('div');
        replyHeader.className = 'message-parent-title';
        replyHeader.textContent = activeChatType === 'group' && item.parent_nickname ? item.parent_nickname : 'Ответ';

        const replyBody = document.createElement('div');
        replyBody.className = 'message-parent-text';
        replyBody.textContent = getReplyText(item.parent_message_text || '', !!item.parent_has_image);

        replyLink.appendChild(replyHeader);
        replyLink.appendChild(replyBody);
        replyLink.addEventListener('click', function () {
            const parentRow = chatBox.querySelector('[data-message-id="' + item.reply_to_message_id + '"]');
            if (!parentRow) {
                return;
            }
            parentRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
            parentRow.classList.add('message-row-highlight');
            window.setTimeout(function () {
                parentRow.classList.remove('message-row-highlight');
            }, 1500);
        });

        row.appendChild(replyLink);
    }

    if (item.message_text) {
        const text = document.createElement('div');
        text.className = 'message-text';
        text.textContent = item.message_text;
        row.appendChild(text);
    }

    if (item.image_url) {
        const image = document.createElement('img');
        image.className = 'message-image';
        image.src = item.image_url;
        image.alt = '';
        image.addEventListener('click', function (e) {
            e.stopPropagation();
            openImageViewer(item.image_url);
        });
        row.appendChild(image);
    }

    if (item.attachments && item.attachments.length > 0) {
        for (let i = 0; i < item.attachments.length; i++) {
            if (item.attachments[i].kind !== 'document') {
                continue;
            }
            const link = document.createElement('a');
            link.className = 'message-delete-button';
            link.href = item.attachments[i].download_url;
            link.textContent = 'Скачать документ: ' + item.attachments[i].original_name;
            row.appendChild(link);
        }
    }

    const time = document.createElement('div');
    time.className = 'message-time';
    time.textContent = item.created_at;

    const meta = document.createElement('div');
    meta.className = 'message-meta';
    meta.appendChild(time);

    if (Number(item.sender_id) === currentUserId) {
        const deleteBtn = document.createElement('button');
        deleteBtn.type = 'button';
        deleteBtn.className = 'message-delete-button';
        deleteBtn.textContent = 'Удалить';
        deleteBtn.addEventListener('click', function () {
            deleteBtn.disabled = true;
            deleteOwnMessage(item.id)
                .then(function (data) {
                    if (data && data.ok) {
                        row.remove();
                        loadChats(true);
                    } else {
                        deleteBtn.disabled = false;
                    }
                })
                .catch(function () {
                    deleteBtn.disabled = false;
                });
        });
        meta.appendChild(deleteBtn);

        const readStatus = document.createElement(activeChatType === 'group' ? 'button' : 'div');
        readStatus.className = 'message-read-status';
        readStatus.dataset.messageId = String(item.id);
        readStatus.dataset.chatType = activeChatType;

        if (activeChatType === 'private') {
            readStatus.textContent = item.is_read ? 'Прочитано' : 'Не прочитано';
        } else {
            readStatus.type = 'button';
            readStatus.classList.add('message-read-status-button');
            readStatus.textContent = 'Прочитали: ' + String(item.read_count || 0);
            readStatus.addEventListener('click', function () {
                loadMessageReaders(item.id);
            });
        }

        meta.appendChild(readStatus);
    } else {
        const reportBtn = document.createElement('button');
        reportBtn.type = 'button';
        reportBtn.className = 'message-delete-button';
        reportBtn.textContent = 'Пожаловаться';
        reportBtn.addEventListener('click', function () {
            reportBtn.disabled = true;
            reportMessage(item.id)
                .then(function () {
                    reportBtn.textContent = 'Жалоба отправлена';
                })
                .catch(function () {
                    reportBtn.disabled = false;
                });
        });
        meta.appendChild(reportBtn);
    }

    row.appendChild(meta);

    return row;
}

function updateReadStats(stats) {
    if (!stats || stats.length === 0) {
        return;
    }

    for (let i = 0; i < stats.length; i++) {
        const item = stats[i];
        const statusNode = chatBox.querySelector('.message-read-status[data-message-id="' + Number(item.id) + '"]');
        if (!statusNode) {
            continue;
        }

        if (activeChatType === 'private') {
            statusNode.textContent = item.is_read ? 'Прочитано' : 'Не прочитано';
        } else {
            statusNode.textContent = 'Прочитали: ' + String(Number(item.read_count || 0));
        }
    }
}

function refreshMessageReadStats() {
    if (!activeChatId) {
        return;
    }

    const ownRows = Array.from(chatBox.querySelectorAll('.message-row.own-message'));
    const messageIds = ownRows
        .map(function (row) { return Number(row.dataset.messageId || 0); })
        .filter(function (id) { return id > 0; });

    if (messageIds.length === 0) {
        return;
    }

    const body = new URLSearchParams();
    body.append('chat_id', String(activeChatId));
    body.append('chat_type', activeChatType);
    for (let i = 0; i < messageIds.length; i++) {
        body.append('message_ids[]', String(messageIds[i]));
    }

    fetch('get_message_read_stats.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
    })
        .then(function (res) {
            if (!res.ok) {
                throw new Error('read_stats_error');
            }
            return res.json();
        })
        .then(function (data) {
            if (data.ok) {
                updateReadStats(data.stats || []);
            }
        })
        .catch(function () {});
}

function loadMessageReaders(messageId) {
    fetch('get_message_readers.php?chat_type=' + encodeURIComponent(activeChatType) + '&message_id=' + encodeURIComponent(String(messageId)), { cache: 'no-store' })
        .then(function (res) {
            if (!res.ok) {
                throw new Error('readers_load_error');
            }
            return res.json();
        })
        .then(function (data) {
            if (!data.ok) {
                return;
            }

            messageReadersTitle.textContent = activeChatType === 'group' ? 'Прочитали сообщение' : 'Прочитано сообщение';
            messageReadersList.innerHTML = '';

            const readers = data.readers || [];
            if (readers.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'group-member-row';
                empty.textContent = activeChatType === 'group' ? 'Пока никто не прочитал' : 'Сообщение ещё не прочитано';
                messageReadersList.appendChild(empty);
            } else {
                for (let i = 0; i < readers.length; i++) {
                    const item = document.createElement('div');
                    item.className = 'group-member-row';
                    item.textContent = readers[i].nickname;
                    messageReadersList.appendChild(item);
                }
            }

            openModal(messageReadersModal);
        })
        .catch(function () {});
}

function ensureMessageObserver() {
    if (messageObserver) {
        messageObserver.disconnect();
    }

    messageObserver = new IntersectionObserver(
        function (entries) {
            const visibleUnreadIds = [];

            for (let i = 0; i < entries.length; i++) {
                const entry = entries[i];
                if (!entry.isIntersecting) {
                    continue;
                }

                const senderId = Number(entry.target.dataset.senderId || 0);
                const messageId = Number(entry.target.dataset.messageId || 0);

                if (senderId !== currentUserId && !readStateByMessageId[messageId]) {
                    visibleUnreadIds.push(messageId);
                }
            }

            if (visibleUnreadIds.length > 0) {
                markMessagesAsRead(visibleUnreadIds);
            }
        },
        {
            root: chatBox,
            threshold: 0.65
        }
    );
}

function appendMessages(messages) {
    if (!messages || messages.length === 0) {
        return;
    }

    const isInitialLoad = lastId === 0;
    const existingIds = new Set();
    const existingRows = chatBox.querySelectorAll('.message-row');
    for (let i = 0; i < existingRows.length; i++) {
        const renderedId = Number(existingRows[i].dataset.messageId || 0);
        if (renderedId > 0) {
            existingIds.add(renderedId);
        }
    }

    for (let i = 0; i < messages.length; i++) {
        const messageId = Number(messages[i].id);
        if (!messageId) {
            continue;
        }

        if (!existingIds.has(messageId)) {
            const row = createMessageRow(messages[i]);
            chatBox.appendChild(row);
            if (messageObserver) {
                messageObserver.observe(row);
            }
            existingIds.add(messageId);
        }

        if (messageId > lastId) {
            lastId = messageId;
        }
    }

    if (isInitialLoad && pendingScrollMessageId > 0) {
        const currentToken = pendingScrollToken;

        const tryScrollToPendingMessage = function (attempt) {
            if (currentToken !== pendingScrollToken || pendingScrollMessageId <= 0) {
                return;
            }

            const targetRow = chatBox.querySelector('[data-message-id="' + pendingScrollMessageId + '"]');
            if (targetRow) {
                targetRow.scrollIntoView({ block: 'center' });
                pendingScrollMessageId = 0;
                return;
            }

            if (attempt >= 8) {
                chatBox.scrollTop = chatBox.scrollHeight;
                pendingScrollMessageId = 0;
                return;
            }

            window.setTimeout(function () {
                tryScrollToPendingMessage(attempt + 1);
            }, attempt < 3 ? 60 : 120);
        };

        window.requestAnimationFrame(function () {
            tryScrollToPendingMessage(0);
        });
        return;
    }

    chatBox.scrollTop = chatBox.scrollHeight;
}

function markMessagesAsRead(messageIds) {
    const newIds = [];
    for (let i = 0; i < messageIds.length; i++) {
        const messageId = Number(messageIds[i]);
        if (!messageId || readStateByMessageId[messageId]) {
            continue;
        }
        readStateByMessageId[messageId] = 'pending';
        newIds.push(messageId);
    }

    if (newIds.length === 0) {
        return;
    }

    const body = new URLSearchParams();
    body.append('chat_id', String(activeChatId));
    body.append('chat_type', activeChatType);
    for (let i = 0; i < newIds.length; i++) {
        body.append('message_ids[]', String(newIds[i]));
    }

    fetch('mark_chat_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
    })
        .then(function (res) {
            if (!res.ok) {
                throw new Error('mark_read_error');
            }
            return res.json();
        })
        .then(function (data) {
            if (data.ok) {
                for (let i = 0; i < newIds.length; i++) {
                    readStateByMessageId[newIds[i]] = 'sent';
                }
                loadChats(true);
            }
        })
        .catch(function () {
            for (let i = 0; i < newIds.length; i++) {
                delete readStateByMessageId[newIds[i]];
            }
        });
}

function loadMessages() {
    if (!activeChatId) {
        return;
    }

    const url = 'get_chat_messages.php?chat_id=' + activeChatId + '&chat_type=' + activeChatType + '&last_id=' + lastId;
    fetch(url, { cache: 'no-store' })
        .then(function (res) {
            if (!res.ok) {
                throw new Error('load_error');
            }
            return res.json();
        })
        .then(function (data) {
            if (data.ok) {
                appendMessages(data.messages);
                refreshMessageReadStats();
            }
        })
        .catch(function () {});
}

function resetNoChatState() {
    pendingScrollToken += 1;
    activeChatId = 0;
    activeChatType = 'private';
    activeChatAvatarUrl = '';
    activeGroupCreator = false;
    activeGroupMembers = [];
    activeGroupCreatorId = 0;
    lastId = 0;
    readStateByMessageId = {};
    chatBox.innerHTML = '';
    clearReply();
    if (messageObserver) {
        messageObserver.disconnect();
    }
    deleteGroupButton.classList.add('hidden');
    setHeaderView('Выбери диалог', 'none', '');
    setChatVisibility(false);
    closeModal(groupManageModal);
    closeModal(deleteGroupConfirmModal);
    closeModal(messageReadersModal);
}

function loadChats(keepActive) {
    fetch('get_chats.php', { cache: 'no-store' })
        .then(function (res) {
            if (!res.ok) {
                throw new Error('chat_load_error');
            }
            return res.json();
        })
        .then(function (data) {
            if (!data.ok) {
                return;
            }

            renderChats(data.chats);

            if (data.chats.length === 0) {
                resetNoChatState();
                highlightActiveItem();
                return;
            }

            if (requestedInitialChatId > 0) {
                for (let i = 0; i < data.chats.length; i++) {
                    const sameId = Number(data.chats[i].chat_id) === requestedInitialChatId;
                    const sameType = data.chats[i].chat_type === requestedInitialChatType;
                    if (sameId && sameType) {
                        setActiveChat(
                            data.chats[i].chat_id,
                            data.chats[i].chat_type,
                            data.chats[i].title,
                            data.chats[i].avatar_url || '',
                            Number(data.chats[i].is_group_creator) === 1,
                            true,
                            Number(data.chats[i].first_unread_message_id || 0)
                        );
                        requestedInitialChatId = 0;
                        return;
                    }
                }
                requestedInitialChatId = 0;
            }

            if (keepActive && activeChatId) {
                for (let i = 0; i < data.chats.length; i++) {
                    const sameId = Number(data.chats[i].chat_id) === activeChatId;
                    const sameType = data.chats[i].chat_type === activeChatType;
                    if (sameId && sameType) {
                        activeChatAvatarUrl = data.chats[i].avatar_url || '';
                        activeGroupCreator = Number(data.chats[i].is_group_creator) === 1;
                        setHeaderView(data.chats[i].title, data.chats[i].chat_type, activeChatAvatarUrl);
                        highlightActiveItem();
                        return;
                    }
                }
            }

            if (!activeChatId) {
                setChatVisibility(false);
                highlightActiveItem();
            }
        })
        .catch(function () {});
}

function sendMessage(text) {
    const body = new FormData();
    body.append('chat_id', String(activeChatId));
    body.append('chat_type', activeChatType);
    body.append('message', text);
    if (activeReply && activeReply.id) {
        body.append('reply_to_message_id', String(activeReply.id));
    }
    if (messageImageInput.files && messageImageInput.files[0]) {
        body.append('image', messageImageInput.files[0]);
    }
    if (messageDocumentInput.files && messageDocumentInput.files[0]) {
        body.append('document', messageDocumentInput.files[0]);
    }

    return (window.ChatApi ? window.ChatApi.postFormData('send_message.php', body) : fetch('send_message.php', {
        method: 'POST',
        body: body
    }).then(function (res) {
        if (!res.ok) {
            throw new Error('send_error');
        }
        return res.json();
    }));
}

activeChatTitle.addEventListener('click', function (e) {
    if (activeChatType === 'group' && activeChatId) {
        e.preventDefault();
        loadGroupMembers(true);
        return;
    }
    e.preventDefault();
});

leaveChatButton.addEventListener('click', function () {
    resetNoChatState();
    highlightActiveItem();
});

messageImageButton.addEventListener('click', function () {
    messageImageInput.click();
});

messageDocumentButton.addEventListener('click', function () {
    messageDocumentInput.click();
});

groupAvatarButton.addEventListener('click', function () {
    groupAvatarInput.click();
});

groupManageAvatarButton.addEventListener('click', function () {
    if (!groupManageAvatarInput.disabled) {
        groupManageAvatarInput.click();
    }
});

messageImageInput.addEventListener('change', updateImageStatus);
messageDocumentInput.addEventListener('change', updateImageStatus);
groupAvatarInput.addEventListener('change', function () {
    updateGroupAvatarPreview(groupAvatarInput, groupAvatarFilename, groupAvatarPreviewWrap, groupAvatarPreview, clearGroupAvatarButton);
});
groupManageAvatarInput.addEventListener('change', function () {
    updateGroupAvatarPreview(
        groupManageAvatarInput,
        groupManageAvatarFilename,
        groupManageAvatarPreviewWrap,
        groupManageAvatarPreview,
        clearGroupManageAvatarButton
    );
});

clearMessageImageButton.addEventListener('click', function () {
    clearImageSelection();
    clearDocumentSelection();
});

clearGroupAvatarButton.addEventListener('click', function () {
    clearGroupAvatarSelection(groupAvatarInput, groupAvatarFilename, groupAvatarPreviewWrap, groupAvatarPreview, clearGroupAvatarButton);
});

clearGroupManageAvatarButton.addEventListener('click', function () {
    clearGroupAvatarSelection(
        groupManageAvatarInput,
        groupManageAvatarFilename,
        groupManageAvatarPreviewWrap,
        groupManageAvatarPreview,
        clearGroupManageAvatarButton
    );
});

clearReplyButton.addEventListener('click', function () {
    clearReply();
});

messageInput.addEventListener('paste', function (e) {
    if (!e.clipboardData || !e.clipboardData.items) {
        return;
    }

    for (let i = 0; i < e.clipboardData.items.length; i++) {
        const item = e.clipboardData.items[i];
        if (item.kind === 'file' && item.type.indexOf('image/') === 0) {
            const file = item.getAsFile();
            if (!file) {
                return;
            }

            const transfer = new DataTransfer();
            transfer.items.add(new File([file], file.name || 'clipboard-image.png', { type: file.type }));
            messageImageInput.files = transfer.files;
            updateImageStatus();
            break;
        }
    }
});

chatList.addEventListener('click', function (e) {
    const button = e.target.closest('.chat-item');
    if (!button) {
        return;
    }

    setActiveChat(
        Number(button.dataset.chatId),
        button.dataset.chatType,
        button.dataset.title || 'Чат',
        button.dataset.avatarUrl || '',
        button.dataset.groupCreator === '1',
        true,
        Number(button.dataset.firstUnreadMessageId || 0)
    );
});

messageForm.addEventListener('submit', function (e) {
    e.preventDefault();

    if (!activeChatId || isSending) {
        return;
    }

    const text = messageInput.value.trim();
    const hasImage = messageImageInput.files && messageImageInput.files[0];
    const hasDocument = messageDocumentInput.files && messageDocumentInput.files[0];

    if (text === '' && !hasImage && !hasDocument) {
        return;
    }

    isSending = true;

    sendMessage(text)
        .then(function (data) {
            if (data.ok) {
                messageInput.value = '';
                clearImageSelection();
                clearDocumentSelection();
                clearReply();
                loadMessages();
                loadChats(true);
            }
        })
        .catch(function () {
            messageImageStatus.textContent = 'Не удалось отправить сообщение (возможно, аккаунт ограничен)';
            messageImageStatus.classList.remove('hidden');
        })
        .finally(function () {
            isSending = false;
        });
});

openSearchModalButton.addEventListener('click', function () {
    searchResult.innerHTML = '';
    searchTag.value = '';
    openModal(searchModal);
});

openCreateGroupModalButton.addEventListener('click', function () {
    groupName.value = '';
    createGroupMessage.textContent = '';
    createGroupMessage.classList.add('hidden');
    clearGroupAvatarSelection(groupAvatarInput, groupAvatarFilename, groupAvatarPreviewWrap, groupAvatarPreview, clearGroupAvatarButton);
    renderMultiSelectOptions(groupMembersSelect, privateContacts);
    openModal(createGroupModal);
});

searchForm.addEventListener('submit', function (e) {
    e.preventDefault();

    const tag = searchTag.value.trim();
    if (tag === '') {
        return;
    }

    fetch('search_user.php?tag=' + encodeURIComponent(tag), { cache: 'no-store' })
        .then(function (res) {
            if (!res.ok) {
                throw new Error('search_error');
            }
            return res.json();
        })
        .then(function (data) {
            if (!data.ok || !data.user) {
                searchResult.innerHTML = '<div class="error">Пользователь не найден</div>';
                return;
            }

            const user = data.user;
            searchResult.innerHTML = '';

            const wrapper = document.createElement('div');
            wrapper.className = 'search-user';

            const avatar = document.createElement('img');
            avatar.className = 'search-user-avatar';
            avatar.src = user.avatar_url || 'default_avatar.webp';
            avatar.alt = '';

            const name = document.createElement('div');
            name.className = 'search-name';
            name.textContent = user.nickname;

            const openButton = document.createElement('button');
            openButton.type = 'button';
            openButton.textContent = 'Открыть чат';

            wrapper.appendChild(avatar);
            wrapper.appendChild(name);
            wrapper.appendChild(openButton);
            searchResult.appendChild(wrapper);

            openButton.addEventListener('click', function () {
                const body = new URLSearchParams();
                body.append('user_id', String(user.id));

                fetch('open_chat.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString()
                })
                    .then(function (res) {
                        if (!res.ok) {
                            throw new Error('open_error');
                        }
                        return res.json();
                    })
                    .then(function (openData) {
                        if (!openData.ok) {
                            return;
                        }
                        closeModal(searchModal);
                        loadPrivateContacts();
                        loadChats(true);
                        setActiveChat(openData.chat_id, 'private', openData.title, openData.avatar_url || '', false, true, 0);
                    })
                    .catch(function () {});
            });
        })
        .catch(function () {
            searchResult.innerHTML = '<div class="error">Ошибка поиска</div>';
        });
});

createGroupForm.addEventListener('submit', function (e) {
    e.preventDefault();

    const nameValue = groupName.value.trim();
    const selectedUsers = Array.from(groupMembersSelect.selectedOptions)
        .map(function (option) { return option.value; })
        .filter(function (value) { return value !== ''; });

    if (nameValue === '' || selectedUsers.length < 2) {
        createGroupMessage.textContent = 'Нужно указать название и выбрать минимум 2 участников';
        createGroupMessage.classList.remove('hidden');
        return;
    }

    const body = new FormData();
    body.append('group_name', nameValue);
    for (let i = 0; i < selectedUsers.length; i++) {
        body.append('invited_user_ids[]', selectedUsers[i]);
    }
    if (groupAvatarInput.files && groupAvatarInput.files[0]) {
        body.append('group_avatar', groupAvatarInput.files[0]);
    }

    fetch('create_group.php', {
        method: 'POST',
        body: body
    })
        .then(function (res) {
            if (!res.ok) {
                throw new Error('create_group_error');
            }
            return res.json();
        })
        .then(function (data) {
            if (!data.ok) {
                createGroupMessage.textContent = 'Не удалось создать группу';
                createGroupMessage.classList.remove('hidden');
                return;
            }

            closeModal(createGroupModal);
            loadChats(true);
            setActiveChat(data.chat_id, 'group', data.title, data.avatar_url || '', true, true, 0);
        })
        .catch(function () {
            createGroupMessage.textContent = 'Не удалось создать группу';
            createGroupMessage.classList.remove('hidden');
        });
});

function manageGroupMember(action, userId) {
    if (!activeChatId || activeChatType !== 'group' || userId === '') {
        return;
    }

    const body = new URLSearchParams();
    body.append('group_id', String(activeChatId));
    body.append('action', action);
    body.append('target_user_id', userId);

    fetch('manage_group_members.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
    })
        .then(function (res) {
            if (!res.ok) {
                throw new Error('manage_group_error');
            }
            return res.json();
        })
        .then(function (data) {
            if (!data.ok) {
                groupManageMessage.textContent = 'Ошибка действия';
                return;
            }
            groupManageMessage.textContent = data.message || '';
            loadGroupMembers(false);
        })
        .catch(function () {
            groupManageMessage.textContent = 'Ошибка действия';
        });
}

groupAddForm.addEventListener('submit', function (e) {
    e.preventDefault();
    manageGroupMember('add', groupAddSelect.value);
});

groupRemoveForm.addEventListener('submit', function (e) {
    e.preventDefault();
    manageGroupMember('remove', groupRemoveSelect.value);
});

groupUpdateForm.addEventListener('submit', function (e) {
    e.preventDefault();

    if (!activeChatId || activeChatType !== 'group' || !activeGroupCreator) {
        return;
    }

    const body = new FormData();
    body.append('group_id', String(activeChatId));
    body.append('group_name', groupManageName.value.trim());
    if (groupManageAvatarInput.files && groupManageAvatarInput.files[0]) {
        body.append('group_avatar', groupManageAvatarInput.files[0]);
    }

    fetch('update_group.php', {
        method: 'POST',
        body: body
    })
        .then(function (res) {
            if (!res.ok) {
                throw new Error('update_group_error');
            }
            return res.json();
        })
        .then(function (data) {
            if (!data.ok) {
                groupManageMessage.textContent = 'Не удалось обновить группу';
                return;
            }

            groupManageMessage.textContent = 'Группа обновлена';
            activeChatAvatarUrl = data.avatar_url || '';
            setHeaderView(data.title || activeChatTitle.textContent, 'group', activeChatAvatarUrl);
            activeChatTitle.textContent = data.title || activeChatTitle.textContent;
            loadChats(true);
            loadGroupMembers(false);
        })
        .catch(function () {
            groupManageMessage.textContent = 'Не удалось обновить группу';
        });
});

deleteGroupButton.addEventListener('click', function () {
    if (!activeChatId || activeChatType !== 'group') {
        return;
    }
    pendingGroupDelete = true;
    openModal(deleteGroupConfirmModal);
});

cancelDeleteGroupButton.addEventListener('click', function () {
    pendingGroupDelete = false;
    closeModal(deleteGroupConfirmModal);
});

confirmDeleteGroupButton.addEventListener('click', function () {
    if (!pendingGroupDelete || !activeChatId || activeChatType !== 'group') {
        return;
    }

    const body = new URLSearchParams();
    body.append('group_id', String(activeChatId));

    fetch('delete_group.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
    })
        .then(function (res) {
            if (!res.ok) {
                throw new Error('delete_group_error');
            }
            return res.json();
        })
        .then(function (data) {
            if (!data.ok) {
                groupManageMessage.textContent = 'Не удалось удалить группу';
                return;
            }
            pendingGroupDelete = false;
            closeModal(deleteGroupConfirmModal);
            closeModal(groupManageModal);
            resetNoChatState();
            loadChats(false);
        })
        .catch(function () {
            groupManageMessage.textContent = 'Не удалось удалить группу';
        });
});

if (window.initCustomSelects) {
    window.initCustomSelects(document);
}
loadPrivateContacts();
loadChats(false);
setChatVisibility(false);
setHeaderView('Выбери диалог', 'none', '');
ensureMessageObserver();
updateImageStatus();

setInterval(function () {
    loadMessages();
    loadChats(true);
    refreshMessageReadStats();
}, 1800);
