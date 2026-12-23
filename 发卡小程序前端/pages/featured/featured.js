var utils = require("../../utils/util");
let interstitialAd = null;

Page({
    data: {
        adUnitId: '',
        data: {}
    },

    onLoad: function onLoad() {
        this.setData({
            adUnitId: getApp().globalData.customAdUnitId
        });
        if (wx.createInterstitialAd) {
            interstitialAd = wx.createInterstitialAd({
                adUnitId: getApp().globalData.interstitialAdUnitId
            });
            interstitialAd.onError((err) => {console.error('插屏广告加载失败', err)});
        }
        if (interstitialAd) {
            interstitialAd.show().catch((err) => {
                console.error(err)
            });
        }
        
        this.getFeaturedData();
    },

    getFeaturedData: function() {
        var that = this;
        wx.showLoading({
            title: "加载中"
        });
        wx.login({
            success: function success(code) {
                utils.getRequest("/Api/classDatas.php?code=" + code.code).then(function(res) {
                    wx.hideLoading();
                    if (res.data.code == 200) {
                        that.setData({
                            data: res.data.data
                        });
                    } else {
                        wx.showModal({
                            title: "提示",
                            content: res.data.msg,
                            showCancel: false,
                            confirmText: "重试",
                            success: function success() {
                                that.getFeaturedData();
                            }
                        });
                    }
                }).catch(function(res) {
                    wx.hideLoading();
                    wx.showModal({
                        title: "提示",
                        content: "网络请求超时",
                        confirmText: "重试",
                        success: function success() {
                            that.getFeaturedData();
                        }
                    });
                });
            }
        });
    },

    navigateToMiniProgram: function(e) {
        const appId = e.currentTarget.dataset.appid;
        const path = e.currentTarget.dataset.path;
        if (appId) {
            wx.navigateToMiniProgram({
                appId: appId,
                path: path,
                fail(err) {
                    console.error('跳转失败', err);
                }
            });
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
