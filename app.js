$(document).ready(function(){
    const url = "https://api.open-meteo.com/v1/forecast?latitude=25.03&longitude=121.56&current_weather=true";

    $("#weatherData").html("天氣資料載入中...");

    $.ajax({
        url: url,
        method: "GET",
        dataType: "json",
        timeout: 7000 // 7秒超時
    })
    .done(function(res){
        if (res && res.current_weather) {
            let w = res.current_weather;
            $("#weatherData").html(
                `台北現在溫度：<strong>${w.temperature}°C</strong>，風速：${w.windspeed} km/h`
            );
        } else {
            $("#weatherData").html("⚠️ 天氣資料格式異常，暫時無法取得");
        }
    })
    .fail(function(xhr, status){
        if (status === "timeout") {
            $("#weatherData").html("⏳ 連線逾時，請稍後再試");
        } else {
            $("#weatherData").html("❌ 無法連接天氣服務，請檢查網路或稍後再試");
        }
    });
});
