var utils = require("../../utils/util");
var rewardedVideoAd = null;

// 富文本预处理：图片自适应、清理占位符、统一段落间距
function normalizeRichHtml(html) {
    if (!html) return '';
    var str = String(html);
    str = str.replace(/<img([^>]*?)\/?>/gi, function (match, attrs) {
        var cleaned = attrs.replace(/\s*style\s*=\s*("[^"]*"|'[^']*')/gi, '');
        return '<img' + cleaned + ' style="max-width:100%;height:auto;display:block;margin:12rpx 0;border-radius:8rpx;" />';
    });
    str = str.replace(/&nbsp;/gi, ' ');
    str = str.replace(/(<br\s*\/?>\s*){2,}/gi, '<br/>');
    str = str.replace(/<p(\s[^>]*)?>/gi, function (match) {
        if (/style\s*=/i.test(match)) return match;
        return '<p style="margin:0 0 12rpx 0;">';
    });
    return str.trim();
}

// 富文本转纯文本：保留段落换行与列表符号
function htmlToPlainText(html) {
    if (!html) return '';
    return String(html)
        .replace(/<br\s*\/?>/gi, '\n')
        .replace(/<li[^>]*>/gi, '• ')
        .replace(/<\/(p|div|li|tr|h[1-6])>/gi, '\n')
        .replace(/<[^>]+>/g, '')
        .replace(/&nbsp;/gi, ' ')
        .replace(/&lt;/gi, '<')
        .replace(/&gt;/gi, '>')
        .replace(/&amp;/gi, '&')
        .replace(/[ \t]+\n/g, '\n')
        .replace(/\n{3,}/g, '\n\n')
        .trim();
}

Page({
    data: {
        adUnitId: '',
        introduce: '',
        hasIntro: false,
        introExpanded: false,
        introLong: false,
        copied: false,
        videoTimes: 0,
        watchedTimes: 0,
        remainingTimes: 0,
        cid: '',
        received: false,
        adVideoTip: '',
        adVideoId: '',
        examine: 0,
        statusKey: 'progress',
        statusEyebrow: '',
        statusValue: '',
        statusDesc: '',
        ctaText: '观看广告领取',
        cardKey: '',
        cardKeyCopied: false,
        progressStyle: 'width:0%;'
    },

    onLoad: function(options) {
        this._unloaded = false;
        this.setData({
            adUnitId: getApp().globalData.customAdUnitId
        });
        
        var that = this;
        var index = options.index || 0;
        
        var pages = getCurrentPages();
        var prevPage = pages[pages.length - 2];
        
        if (prevPage && prevPage.data.classArray) {
            var product = prevPage.data.classArray[index];
            var globalData = prevPage.data.data;
            
            
            var videoTimes = parseInt(product.video_times) || 0;
            var watchedTimes = parseInt(product.watched_times) || 0;
            // 后台调小观看次数后，展示进度不超过当前要求的次数
            if (videoTimes > 0 && watchedTimes > videoTimes) {
                watchedTimes = videoTimes;
            }
            var remainingTimes = Math.max(0, videoTimes - watchedTimes);

            that._watchInfo = utils.parseWatchInfo(prevPage.data.videoWatchInfo || globalData, {
                daily_limit: 10,
                interval_limit: 3,
                interval_minutes: 30
            });
            var introRaw = product.introduce || '';
            var introHtml = normalizeRichHtml(introRaw);
            var introText = htmlToPlainText(introHtml);
            var hasImages = /<img/i.test(introRaw);
            that._introRaw = introRaw;

            that.setData({
                introduce: introHtml,
                hasIntro: introText.length > 0 || hasImages,
                introLong: introText.replace(/\s/g, '').length > 160 || hasImages,
                videoTimes: videoTimes,
                watchedTimes: watchedTimes,
                remainingTimes: remainingTimes,
                cid: product.cid,
                adVideoId: globalData.adVideoId,
                examine: globalData.examine,
                adVideoTip: globalData.adVideoTip || ''
            });
            that._syncStatus();
            
            wx.setNavigationBarTitle({
                title: product.name
            });
        } else {
            wx.showToast({
                title: '数据加载失败',
                icon: 'none'
            });
        }
    },

    // 统一计算状态文案、配色与主按钮文案，避免各处重复拼接
    _syncStatus: function() {
        var that = this;
        var d = that.data;
        var set = {
            progressStyle: 'width:' + (d.videoTimes > 0 ? Math.min(100, Math.round(d.watchedTimes / d.videoTimes * 100)) : 0) + '%;'
        };

        if (d.received) {
            set.statusKey = 'done';
            set.statusEyebrow = '领取完成';
            set.statusValue = '卡密已到手';
            set.statusDesc = '已复制到剪贴板，也可在下方卡片再次复制';
            set.ctaText = '已领取';
        } else if (d.videoTimes === 0) {
            set.statusKey = 'direct';
            set.statusEyebrow = '无需观看广告';
            set.statusValue = '直接领取卡密';
            set.statusDesc = '点击下方按钮即可获取';
            set.ctaText = '直接领取卡密';
        } else if (d.remainingTimes > 0) {
            set.statusKey = 'progress';
            set.statusEyebrow = '领取进度';
            set.statusValue = '还需观看 ' + d.remainingTimes + ' 次';
            set.statusDesc = '观看 ' + d.videoTimes + ' 次激励视频后可领取';
            set.ctaText = '观看广告领取';
        } else {
            set.statusKey = 'ready';
            set.statusEyebrow = '观看已完成';
            set.statusValue = '可以领取了';
            set.statusDesc = '点击下方按钮获取卡密';
            set.ctaText = '领取卡密';
        }

        that.setData(set);
    },

    handleReceive: function() {
        var that = this;

        if (that.data.received) {
            wx.showToast({
                title: '已领取，请勿重复领取',
                icon: 'none'
            });
            return;
        }

        if (that.data.videoTimes === 0) {
            that.ok();
        } else if (that.data.remainingTimes > 0) {
            // 需要观看广告，先按后台配置的时间段/每日限制拦截
            var blockMsg = utils.getWatchBlockMessage(that._watchInfo);
            if (blockMsg) {
                wx.showModal({
                    title: "提示",
                    content: blockMsg,
                    showCancel: false
                });
                return;
            }
            that.watchVideo();
        } else {
            that.ok();
        }
    },

    _syncPrevWatchInfo: function() {
        var pages = getCurrentPages();
        var prevPage = pages[pages.length - 2];
        if (prevPage && prevPage.setData && prevPage.data.videoWatchInfo) {
            prevPage.setData({
                videoWatchInfo: this._watchInfo
            });
        }
    },

    watchVideo: function() {
        var that = this;

        if (!rewardedVideoAd) {
            rewardedVideoAd = wx.createRewardedVideoAd({
                adUnitId: that.data.adVideoId
            });
            
            rewardedVideoAd.onError(function(err) {
                console.error("视频广告加载失败:", err.errCode, err.errMsg, err);
                wx.showModal({
                    title: "提示",
                    content: "视频广告加载失败",
                    showCancel: false
                });
            });
        }

        rewardedVideoAd.show().catch(function() {
            rewardedVideoAd.load().then(function() {
                rewardedVideoAd.show();
            });
        });

        rewardedVideoAd.onClose(function(res) {
            if (that._unloaded) return;
            if (res && res.isEnded || void 0 === res) {
                // 视频观看完成，上报与领取期间显示加载中
                wx.showLoading({
                    title: '加载中',
                    mask: true
                });
                wx.login({
                    success: function(code) {
                        utils.getRequest("/Api/recordVideoWatch.php?code=" + code.code + "&cid=" + that.data.cid).then(function(res) {
                            if (that._unloaded) return;
                            that._watchInfo = utils.parseWatchInfo(res.data.data, that._watchInfo);
                            that._syncPrevWatchInfo();
                            if (res.data.code == 200) {
                                var watchedTimes = res.data.data.watched_times || 0;
                                if (that.data.videoTimes > 0 && watchedTimes > that.data.videoTimes) {
                                    watchedTimes = that.data.videoTimes;
                                }
                                var remainingTimes = Math.max(0, that.data.videoTimes - watchedTimes);
                                
                                that.setData({
                                    watchedTimes: watchedTimes,
                                    remainingTimes: remainingTimes
                                });
                                that._syncStatus();

                                if (res.data.data.is_completed) {
                                    if (that.data.examine == 2 || that.data.videoTimes == 1) {
                                        that.ok();
                                    } else {
                                        wx.hideLoading();
                                        wx.showModal({
                                            title: "观看进度",
                                            content: "已观看 " + watchedTimes + "/" + that.data.videoTimes + " 次视频广告，达到领取条件！",
                                            showCancel: false
                                        });
                                    }
                                } else {
                                    wx.hideLoading();
                                    wx.showModal({
                                        title: "观看进度",
                                        content: "已观看 " + watchedTimes + "/" + that.data.videoTimes + " 次视频广告，还需观看 " + remainingTimes + " 次",
                                        showCancel: false
                                    });
                                }
                            } else {
                                wx.hideLoading();
                                wx.showModal({
                                    title: "提示",
                                    content: res.data.msg,
                                    showCancel: false
                                });
                            }
                        }).catch(function(err) {
                            console.error(err);
                            wx.hideLoading();
                            wx.showModal({
                                title: "提示",
                                content: "网络请求超时",
                                showCancel: false
                            });
                        });
                    },
                    fail: function() {
                        wx.hideLoading();
                        wx.showModal({
                            title: "提示",
                            content: "登录失败，请重试",
                            showCancel: false
                        });
                    }
                });
            } else {
                wx.showModal({
                    title: "提示",
                    content: that.data.adVideoTip ? that.data.adVideoTip : "视频未完整观看，无法获取奖励",
                    showCancel: false
                });
            }

            rewardedVideoAd.offClose();
        });
    },

    ok: function() {
        var that = this;

        wx.showLoading({
            title: '加载中',
            mask: true
        });

        wx.login({
            success: function(code) {
                utils.getRequest("/Api/getCarmel.php?code=" + code.code + "&cid=" + that.data.cid).then(function(res) {
                    if (that._unloaded) return;
                    if (res.data.code == 200) {
                        wx.hideLoading();
                        var cardKey = res.data.carmel || '';

                        that.setData({
                            received: true,
                            cardKey: cardKey,
                            cardKeyCopied: false
                        });
                        that._syncStatus();

                        var refreshPrevPage = function() {
                            var pages = getCurrentPages();
                            var prevPage = pages[pages.length - 2];
                            if (prevPage && prevPage.getClassDatas) {
                                prevPage.getClassDatas();
                            }
                        };

                        wx.setClipboardData({
                            data: cardKey,
                            success: function() {
                                wx.showToast({
                                    title: '领取成功，卡密已复制',
                                    icon: 'success',
                                    duration: 2000
                                });
                                refreshPrevPage();
                            },
                            fail: function() {
                                wx.showToast({
                                    title: '领取成功，请手动复制卡密',
                                    icon: 'none',
                                    duration: 2000
                                });
                                refreshPrevPage();
                            }
                        });
                    } else {
                        wx.hideLoading();
                        wx.showModal({
                            title: "提示",
                            content: res.data.msg,
                            showCancel: false
                        });
                    }
                }).catch(function(err) {
                    console.error(err);
                    wx.hideLoading();
                    wx.showModal({
                        title: "提示",
                        content: "网络请求超时",
                        showCancel: false
                    });
                });
            },
            fail: function() {
                wx.hideLoading();
                wx.showModal({
                    title: "提示",
                    content: "登录失败，请重试",
                    showCancel: false
                });
            }
        });
    },

    toggleIntro: function() {
        this.setData({
            introExpanded: !this.data.introExpanded
        });
    },

    copyIntroduce: function() {
        var that = this;
        // 使用原始富文本转纯文本，保留段落换行
        var plainText = htmlToPlainText(that._introRaw || that.data.introduce);
        if (!plainText) return;

        wx.setClipboardData({
            data: plainText,
            success: function() {
                that.setData({
                    copied: true
                });
                if (that._copiedTimer) {
                    clearTimeout(that._copiedTimer);
                }
                that._copiedTimer = setTimeout(function() {
                    that.setData({
                        copied: false
                    });
                    that._copiedTimer = null;
                }, 1500);
            },
            fail: function() {
                wx.showToast({
                    title: '复制失败',
                    icon: 'none',
                    duration: 2000
                });
            }
        });
    },

    copyCardKey: function() {
        var that = this;
        var cardKey = that.data.cardKey;
        if (!cardKey) return;

        wx.setClipboardData({
            data: cardKey,
            success: function() {
                that.setData({
                    cardKeyCopied: true
                });
                if (that._cardKeyTimer) {
                    clearTimeout(that._cardKeyTimer);
                }
                that._cardKeyTimer = setTimeout(function() {
                    that.setData({
                        cardKeyCopied: false
                    });
                    that._cardKeyTimer = null;
                }, 1500);
            },
            fail: function() {
                wx.showToast({
                    title: '复制失败',
                    icon: 'none',
                    duration: 2000
                });
            }
        });
    },

    onUnload: function() {
        this._unloaded = true;
        wx.hideLoading();
        if (this._copiedTimer) {
            clearTimeout(this._copiedTimer);
            this._copiedTimer = null;
        }
        if (this._cardKeyTimer) {
            clearTimeout(this._cardKeyTimer);
            this._cardKeyTimer = null;
        }
        if (rewardedVideoAd) {
            rewardedVideoAd.offError();
            rewardedVideoAd.offClose();
            rewardedVideoAd = null;
        }
    },
    adLoad: function() {
    },

    adError: function(err) {
        console.error('视频广告加载失败', err);
    },

    adClose: function() {
    },

    onShareAppMessage: function() {}
});
