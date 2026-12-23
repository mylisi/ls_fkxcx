var utils = require("../../utils/util");

var interstitialAd = null;
var rewardedVideoAd = null;

Page({

    data: {
        adUnitId: "",
        data: [],
        classArray: [],
        allClassArray: [],
        classIndex: 0,
        cid: "",
        searchKeyword: "",
        videoWatchInfo: {
            daily_watch_count: 0,
            daily_limit: 10,
            daily_remaining: 10,
            interval_watch_count: 0,
            interval_limit: 3,
            interval_minutes: 30,
            interval_blocked_until: 0
        }
    },

    onLoad: function onLoad() {
        this.setData({
            adUnitId: getApp().globalData.customAdUnitId
        });
        try {
            var info = wx.getSystemInfoSync();
            if (info.platform == 'windows' || info.platform == 'mac') {
                wx.showModal({
                    title: '温馨提示!',
                    content: '请使用手机端登录',
                    showCancel: false,
                    success: function success() {
                        wx.exitMiniProgram();
                    }
                });
                return;
            }
        } catch (err) {
            // 读取设备信息失败时按手机端继续
        }

        this.getClassDatas();
    },

    onShow: function onShow() {
        if (this.data.searchKeyword) {
            this.onSearchClear();
        }
    },

    onUnload: function onUnload() {
        if (this._searchTimer) {
            clearTimeout(this._searchTimer);
            this._searchTimer = null;
        }
        if (this._adTimer) {
            clearTimeout(this._adTimer);
            this._adTimer = null;
        }
    },

    interstitialAd: function () {
        if (!interstitialAd && wx.createInterstitialAd) {
            interstitialAd = wx.createInterstitialAd({
                adUnitId: getApp().globalData.interstitialAdUnitId
            });
            interstitialAd.onLoad(() => {});
            interstitialAd.onError(() => {});
            interstitialAd.onClose(() => {});
        }
        if (interstitialAd) {
            interstitialAd.show().catch(() => {});
        }
    },

    // 首屏数据渲染完成后再展示插屏广告，避免广告初始化与登录/接口请求争抢资源
    showInterstitialAdWhenIdle: function () {
        var that = this;
        if (that._adScheduled) {
            return;
        }
        that._adScheduled = true;
        that._adTimer = setTimeout(function () {
            that._adTimer = null;
            that.interstitialAd();
        }, 300);
    },

    showDataLoading: function () {
        if (this._dataLoading) {
            return;
        }
        this._dataLoading = true;
        wx.showLoading({
            title: "加载中"
        });
    },

    hideDataLoading: function () {
        if (!this._dataLoading) {
            return;
        }
        this._dataLoading = false;
        wx.hideLoading();
    },

    getClassDatas: function getClassDatas() {
        var that = this;
        that.showDataLoading();
        wx.login({
            success: function success(code) {
                utils.getRequest("/Api/classDatas.php?code=" + code.code).then(function (res) {
                    that.hideDataLoading();
                    if (res.data.code == 200) {
                        var classes = res.data.class || [];
                        that.setData({
                            data: res.data.data,
                            classArray: classes,
                            allClassArray: classes,
                            cid: classes.length ? classes[0].cid : "",
                            videoWatchInfo: utils.parseWatchInfo(res.data.data, {
                                daily_limit: 10,
                                interval_limit: 3,
                                interval_minutes: 30
                            })
                        }, function () {
                            that.showInterstitialAdWhenIdle();
                        });
                        wx.setNavigationBarTitle({
                            title: res.data.data.xcx_name
                        });
                    } else {
                        wx.showModal({
                            title: "提示",
                            content: res.data.msg,
                            showCancel: false,
                            confirmText: "重试",
                            success: function success() {
                                that.getClassDatas();
                            }
                        });
                    }
                }).catch(function () {
                    that.hideDataLoading();
                    wx.showModal({
                        title: "提示",
                        content: "网络请求超时",
                        confirmText: "重试",
                        success: function success() {
                            that.getClassDatas();
                        }
                    });
                });
            },
            fail: function () {
                that.hideDataLoading();
                wx.showModal({
                    title: "提示",
                    content: "登录失败，请重试",
                    confirmText: "重试",
                    success: function success() {
                        that.getClassDatas();
                    }
                });
            }
        });
    },

    // 输入即时回显，筛选逻辑防抖，避免每个字符都重排整个分类列表
    onSearchInput: function (e) {
        var keyword = (e.detail.value || '').toLowerCase();
        var that = this;

        if (that._searchTimer) {
            clearTimeout(that._searchTimer);
        }
        if (keyword !== that.data.searchKeyword) {
            that.setData({ searchKeyword: keyword });
        }
        that._searchTimer = setTimeout(function () {
            that._searchTimer = null;
            that.applySearch(keyword);
        }, 150);
    },

    onSearchClear: function () {
        if (this._searchTimer) {
            clearTimeout(this._searchTimer);
            this._searchTimer = null;
        }
        this.setData({ searchKeyword: '' });
        this.applySearch('');
    },

    applySearch: function (keyword) {
        var allClasses = this.data.allClassArray || [];
        if (!allClasses.length) {
            return;
        }

        if (keyword === '') {
            this.setData({
                classArray: allClasses,
                classIndex: 0,
                cid: allClasses[0].cid
            });
            return;
        }

        var filteredClasses = allClasses.filter(function (item) {
            return String(item.name || '').toLowerCase().indexOf(keyword) !== -1;
        });

        if (filteredClasses.length > 0) {
            this.setData({
                classArray: filteredClasses,
                classIndex: 0,
                cid: filteredClasses[0].cid
            });
        } else {
            this.setData({
                classArray: allClasses
            });
            wx.showToast({
                title: '未找到匹配分类',
                icon: 'none',
                duration: 2000
            });
        }
    },

    onProductTap: function (e) {
        wx.navigateTo({
            url: '/pages/detail/detail?index=' + e.currentTarget.dataset.index
        });
    },

    ensureCanWatch: function () {
        var blockMsg = utils.getWatchBlockMessage(this.data.videoWatchInfo);
        if (blockMsg) {
            wx.showModal({
                title: "提示",
                content: blockMsg,
                showCancel: false
            });
            return false;
        }
        return true;
    },

    watchVideo: function () {
        var that = this;
        var currentClass = that.data.classArray[that.data.classIndex];

        if (!rewardedVideoAd) {
            rewardedVideoAd = wx.createRewardedVideoAd({
                adUnitId: that.data.data.adVideoId
            });
            rewardedVideoAd.onError(function () {
                wx.showModal({
                    title: "提示",
                    content: "视频广告加载失败",
                    showCancel: false
                });
            });
        }

        rewardedVideoAd.show().catch(function () {
            rewardedVideoAd.load().then(function () {
                rewardedVideoAd.show();
            });
        });

        rewardedVideoAd.onClose(function (res) {
            if (res && res.isEnded || void 0 === res) {
                wx.login({
                    success: function success(code) {
                        utils.getRequest("/Api/recordVideoWatch.php?code=" + code.code + "&cid=" + that.data.cid).then(function (res) {
                            var watchInfo = utils.parseWatchInfo(res.data.data, that.data.videoWatchInfo);
                            if (res.data.code == 200) {
                                var classArray = that.data.classArray;
                                var currentVideoTimes = parseInt(currentClass.video_times) || 0;
                                var watchedTimes = res.data.data.watched_times || 0;
                                if (currentVideoTimes > 0 && watchedTimes > currentVideoTimes) {
                                    watchedTimes = currentVideoTimes;
                                }
                                classArray[that.data.classIndex].watched_times = watchedTimes;
                                classArray[that.data.classIndex].video_status = res.data.data.is_completed ? 1 : 0;

                                that.setData({
                                    classArray: classArray,
                                    videoWatchInfo: watchInfo
                                });

                                if (res.data.data.is_completed) {
                                    if (that.data.data.examine == 2 || currentClass.video_times == 1) {
                                        that.ok();
                                    } else {
                                        wx.showModal({
                                            title: "观看进度",
                                            content: "已观看 " + res.data.data.watched_times + "/" + res.data.data.required_times + " 次视频广告，达到领取条件！",
                                            showCancel: false
                                        });
                                    }
                                } else {
                                    wx.showModal({
                                        title: "观看进度",
                                        content: "已观看 " + res.data.data.watched_times + "/" + res.data.data.required_times + " 次视频广告，还需观看 " + res.data.data.remaining_times + " 次",
                                        showCancel: false
                                    });
                                }
                            } else {
                                that.setData({
                                    videoWatchInfo: watchInfo
                                });
                                wx.showModal({
                                    title: "提示",
                                    content: res.data.msg,
                                    showCancel: false
                                });
                            }
                        }).catch(function () {
                            wx.showModal({
                                title: "提示",
                                content: "网络请求超时",
                                showCancel: false
                            });
                        });
                    }
                });
            } else {
                wx.showModal({
                    title: "提示",
                    content: that.data.data.adVideoTip != "" ? that.data.data.adVideoTip : "视频未完整观看，无法获取奖励",
                    showCancel: false
                });
            }

            rewardedVideoAd.offClose();
        });
    },

    ok: function ok() {
        var that = this;

        wx.login({
            success: function success(code) {
                utils.getRequest("/Api/getCarmel.php?code=" + code.code + "&cid=" + that.data.cid).then(function (res) {
                    if (res.data.code == 200) {
                        wx.showModal({
                            title: "领取成功",
                            content: "卡密：" + res.data.carmel + "\n\n卡密已复制到剪贴板",
                            showCancel: false,
                            success: function () {
                                wx.setClipboardData({
                                    data: res.data.carmel,
                                    success: function () {
                                        wx.showToast({
                                            title: "复制成功",
                                            icon: "success",
                                            duration: 2000
                                        });
                                    }
                                });
                                that.getClassDatas();
                            }
                        });
                    } else {
                        wx.showModal({
                            title: "提示",
                            content: res.data.msg,
                            showCancel: false
                        });
                    }
                }).catch(function () {
                    wx.showModal({
                        title: "提示",
                        content: "网络请求超时",
                        showCancel: false
                    });
                });
            }
        });
    },
    onShareAppMessage: function () {}
});
