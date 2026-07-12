/**
 * AI智能选股应用前端脚本
 */

// 异动消息实时刷新
var AistockAlert = {
    unreadCount: 0,
    refreshInterval: null,

    // 启动实时刷新
    start: function() {
        var self = this;
        this.checkUnread();
        this.refreshInterval = setInterval(function() {
            self.checkUnread();
        }, 10000);
    },

    // 停止实时刷新
    stop: function() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
            this.refreshInterval = null;
        }
    },

    // 检查未读数量
    checkUnread: function() {
        var self = this;
        $.get('/api/user/cmspro/aistock/alerts/unread-count', function(res) {
            if (res.code === 0) {
                var count = res.data.count;
                if (count !== self.unreadCount) {
                    self.unreadCount = count;
                    self.updateBadge(count);
                    self.reloadList();
                }
            }
        });
    },

    // 更新角标
    updateBadge: function(count) {
        var badge = $('#unreadBadge');
        if (count > 0) {
            badge.text(count).show();
            document.title = '(' + count + ') 异动消息 - AI智能选股';
        } else {
            badge.hide();
            document.title = '异动消息 - AI智能选股';
        }
    },

    // 刷新列表
    reloadList: function() {
        if (typeof layui !== 'undefined' && layui.table) {
            layui.table.reload('alert-table');
        }
    }
};

// 热度评分颜色
function getHeatColor(score) {
    if (score >= 80) return 'red';
    if (score >= 60) return 'orange';
    if (score >= 40) return 'blue';
    return 'gray';
}

// 热度评分文本
function getHeatText(score) {
    if (score >= 80) return '极高';
    if (score >= 60) return '高';
    if (score >= 40) return '中';
    return '低';
}

// HTML转义
function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}
