function getRequest(url) {
    return new Promise(function(resolve, reject) {
        wx.request({
            url: getApp().globalData.request_url + url,
            header: {
                "content-type": "application/x-www-form-urlencoded"
            },
            method: "GET",
            success: function success(res) {
                resolve(res);
            },
            fail: function fail(res) {
                reject(res);
            }
        });
    });
}

function pad2(n) {
    return n < 10 ? '0' + n : '' + n;
}

function formatClock(ms) {
    var d = new Date(ms);
    return pad2(d.getHours()) + ':' + pad2(d.getMinutes()) + ':' + pad2(d.getSeconds());
}

// 用服务端返回的剩余秒数换成本地截止时间，避免手机时钟与服务端偏差
function parseWatchInfo(source, base) {
    var src = source || {};
    base = base || {};
    function num(v, fallback) {
        return (v === undefined || v === null || v === '') ? fallback : (parseInt(v, 10) || 0);
    }
    var dailyCount = num(src.daily_watch_count, num(base.daily_watch_count, 0));
    var dailyLimit = num(src.daily_limit, num(src.daily_video_limit, num(base.daily_limit, 0)));
    var intervalCount = num(src.interval_watch_count, num(base.interval_watch_count, 0));
    var intervalLimit = num(src.interval_limit, num(src.interval_video_limit, num(base.interval_limit, 0)));
    var intervalMinutes = num(src.interval_minutes, num(base.interval_minutes, 0));
    var blockedUntil = num(src.interval_blocked_until, num(base.interval_blocked_until, 0));
    if (src.interval_remaining_seconds !== undefined) {
        var remaining = num(src.interval_remaining_seconds, 0);
        blockedUntil = remaining > 0 ? Date.now() + remaining * 1000 : 0;
    }
    return {
        daily_watch_count: dailyCount,
        daily_limit: dailyLimit,
        daily_remaining: Math.max(0, dailyLimit - dailyCount),
        interval_watch_count: intervalCount,
        interval_limit: intervalLimit,
        interval_minutes: intervalMinutes,
        interval_blocked_until: blockedUntil
    };
}

function getWatchBlockMessage(info) {
    if (!info) return '';
    if (info.daily_limit > 0 && info.daily_watch_count >= info.daily_limit) {
        return '您今日观看视频次数已达上限（' + info.daily_limit + '次），请明天再来！';
    }
    if (info.interval_limit > 0 && info.interval_blocked_until > Date.now() && info.interval_watch_count >= info.interval_limit) {
        return '您在' + info.interval_minutes + '分钟内观看视频次数已达上限（' + info.interval_limit + '次），请在' + formatClock(info.interval_blocked_until) + '后再试！';
    }
    return '';
}

module.exports = {
    getRequest: getRequest,
    parseWatchInfo: parseWatchInfo,
    getWatchBlockMessage: getWatchBlockMessage
};
