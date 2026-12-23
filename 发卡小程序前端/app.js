App({
    onLaunch: function onLaunch() {},
    globalData: {
        // 请替换为你的后端部署地址（需在微信小程序后台配置 request 合法域名）
        request_url: "https://your-api-domain.example.com/",
        // 请替换为你在微信小程序后台申请的广告位 ID
        interstitialAdUnitId: "adunit-0000000000000000",
        customAdUnitId: "adunit-0000000000000000"
    }
});
