(function () {
    const statsNode = document.getElementById('adminStats');
    const reportsNode = document.getElementById('adminReports');

    function renderStats(stats) {
        statsNode.innerHTML = [
            '<div><strong>Новые пользователи:</strong> ' + Number(stats.new_users || 0) + '</div>',
            '<div><strong>Заблокированные:</strong> ' + Number(stats.blocked_users || 0) + '</div>',
            '<div><strong>Личные сообщения:</strong> ' + Number(stats.private_messages || 0) + '</div>',
            '<div><strong>Групповые сообщения:</strong> ' + Number(stats.group_messages || 0) + '</div>',
            '<div><strong>Открытые жалобы:</strong> ' + Number(stats.open_reports || 0) + '</div>'
        ].join('');
    }

    function renderReports(reports) {
        if (!reports || reports.length === 0) {
            reportsNode.innerHTML = '<div>Открытых жалоб нет.</div>';
            return;
        }

        const rows = reports.map(function (item) {
            const safeText = (item.message_text || '').replace(/</g, '&lt;');
            return [
                '<div class="profile-view-row">',
                '<div><strong>#' + Number(item.id) + '</strong> / ' + item.chat_type + ' / message #' + Number(item.message_id) + '</div>',
                '<div>На: <strong>' + item.reported_nickname + '</strong> | От: ' + item.reporter_nickname + '</div>',
                '<div>Причина: ' + item.reason_code + (item.reason_text ? ' (' + item.reason_text + ')' : '') + '</div>',
                '<div>Текст: ' + safeText + '</div>',
                '<div class="panel-actions">',
                '<button class="panel-action-button" data-action="block_user" data-report-id="' + Number(item.id) + '">Заблокировать</button>',
                '<button class="panel-action-button secondary-panel-button" data-action="dismiss" data-report-id="' + Number(item.id) + '">Отклонить</button>',
                '</div>',
                '</div>'
            ].join('');
        });

        reportsNode.innerHTML = rows.join('');
    }

    function loadStats() {
        fetch('api/dashboard.php?period=7d', { cache: 'no-store' })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.ok) {
                    renderStats(data.stats || {});
                } else {
                    statsNode.textContent = 'Не удалось загрузить статистику';
                }
            })
            .catch(function () {
                statsNode.textContent = 'Не удалось загрузить статистику';
            });
    }

    function loadReports() {
        fetch('api/reports.php?status=open', { cache: 'no-store' })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.ok) {
                    renderReports(data.reports || []);
                } else {
                    reportsNode.textContent = 'Не удалось загрузить жалобы';
                }
            })
            .catch(function () {
                reportsNode.textContent = 'Не удалось загрузить жалобы';
            });
    }

    reportsNode.addEventListener('click', function (e) {
        const button = e.target.closest('button[data-report-id]');
        if (!button) {
            return;
        }
        const reportId = Number(button.getAttribute('data-report-id'));
        const action = button.getAttribute('data-action');
        if (!reportId || !action) {
            return;
        }

        button.disabled = true;
        const body = new URLSearchParams();
        body.append('report_id', String(reportId));
        body.append('action', action);

        fetch('api/report_action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.ok) {
                    loadStats();
                    loadReports();
                } else {
                    button.disabled = false;
                }
            })
            .catch(function () {
                button.disabled = false;
            });
    });

    loadStats();
    loadReports();
})();
