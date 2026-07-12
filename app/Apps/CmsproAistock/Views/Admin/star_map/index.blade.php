<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>大盘星图 - AI智能选股</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { width: 100%; height: 100%; overflow: hidden; }
        .star-map-wrapper { position: relative; width: 100%; height: 100%; }
        .star-map-wrapper iframe { width: 100%; height: 100%; border: none; }
        /* 覆盖左上角东方财富LOGO区域 */
        .logo-overlay {
            position: absolute;
            top: 0;
            left: 0;
            z-index: 10;
            padding: 15px 4px;
            font-size: 16px;
            font-weight: 700;
            color: #fff;
            background: #383b44;
            font-family: 'Microsoft YaHei', sans-serif;
            letter-spacing: 2px;
            line-height: 1;
            display: flex;
            align-items: center;
        }
        .logo-overlay i { font-size: 18px; }
        /* 右上角全屏按钮 */
        .fullscreen-overlay {
            position: absolute;
            top: 10px;
            right: 20px;
            z-index: 10;
            background: #383b44;
            padding: 2px 20px 2px 20px;
        }
        .fullscreen-overlay .fullscreen-btn {
            border: none;
            background: transparent;
            color: #fff;
            font-size: 16px;
            cursor: pointer;
            padding: 0;
            line-height: 1;
        }
        .fullscreen-overlay .fullscreen-btn:hover { color: #5fb878; }
        /* 覆盖左下角扫一扫下载APP区域 */
        .bottom-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            z-index: 10;
            background: #262931;
            width: 150px;
            height: 135px;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
</head>
<body>
<div class="star-map-wrapper">
    <div class="logo-overlay"><i class="fa fa-line-chart"></i> AI智能选股</div>
    <div class="fullscreen-overlay"><button class="fullscreen-btn" onclick="toggleFullscreen(this)" title="全屏"><i class="fa fa-expand"></i></button></div>
    <div class="bottom-overlay"></div>
    <iframe src="https://quote.eastmoney.com/stockhotmap/" allowfullscreen></iframe>
</div>
<script>
function toggleFullscreen(btn) {
    var icon = btn.querySelector('i');
    var wrapper = document.querySelector('.star-map-wrapper');
    if (!document.fullscreenElement) {
        wrapper.requestFullscreen();
        icon.className = 'fa fa-compress';
    } else {
        document.exitFullscreen();
        icon.className = 'fa fa-expand';
    }
}
</script>
</body>
</html>
