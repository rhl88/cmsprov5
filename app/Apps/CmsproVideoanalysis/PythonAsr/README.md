# CmsproVideoanalysis ASR 服务部署说明

本目录是 CmsproVideoanalysis 应用配套的本地 Python ASR 推理服务，基于 Faster-Whisper + FastAPI。应用本身不启动 Python 服务，由部署方独立运行，Laravel 端通过 HTTP 对接。

## 环境要求

- Python 3.10+
- ffmpeg（音频解码依赖）
- 模型文件（faster-whisper 的 tiny/base/small/medium）

## Windows 本地部署

1. 新建目录 `D:\ai_asr`，将本目录下 `asr_server.py`、`.env.example` 复制进去
2. 复制 `.env.example` 为 `.env`，按需修改 `MODEL_ROOT` 路径
3. 创建模型目录 `D:\ai_models`，下载 faster-whisper medium 模型放入
4. 安装 ffmpeg（choco install ffmpeg 或手动下载配置环境变量）
5. 创建虚拟环境并安装依赖：

```bash
python -m venv venv
venv\Scripts\activate
pip install faster-whisper fastapi uvicorn python-multipart python-dotenv psutil
```

6. 启动服务：

```bash
uvicorn asr_server:app
```

7. 在 CmsproVideoanalysis 后台「ASR配置」页面填入 `http://127.0.0.1:8000`，保存测试连接

## Linux 服务器部署

1. 进入应用目录下的 `PythonAsr` 子目录（或将本目录拷贝到任意位置，如 `/opt/asr`）
2. 复制 `.env.example` 为 `.env`，按需修改 `MODEL_ROOT`、`BIND_HOST`
3. 运行部署脚本（自动安装 ffmpeg、创建 venv、安装依赖）：

```bash
bash install.sh
```

4. 下载模型（走国内镜像）：

```bash
bash download_model.sh
```

5. 启动服务：

```bash
# 前台调试
bash start.sh

# 生产环境（install.sh 已安装 systemd 时）
sudo systemctl start asr
sudo systemctl status asr
```

6. 在 CmsproVideoanalysis 后台「ASR配置」页面填入 `http://127.0.0.1:8000`（同机部署）或服务器 IP，保存测试连接

### systemd 手动配置（install.sh 未自动安装时）

创建 `/etc/systemd/system/asr.service`（以下 `/opt/asr` 为示例路径，请按实际部署目录替换）：

```ini
[Unit]
Description=FasterWhisper ASR Service
After=network.target

[Service]
User=www-data
WorkingDirectory=/opt/asr
ExecStart=/opt/asr/venv/bin/uvicorn asr_server:app --host 0.0.0.0 --port 8000 --workers 1
Restart=always

[Install]
WantedBy=multi-user.target
```

```bash
systemctl daemon-reload
systemctl enable asr
systemctl start asr
```

## 接口说明

| 方法 | 路径 | 用途 |
|------|------|------|
| POST | /transcribe | 业务转写（multipart 上传音频 file 字段 + lang 字段） |
| GET | /admin/config | 获取当前运行配置 |
| POST | /admin/update_param | 更新推理参数（vad_filter / beam_size） |
| POST | /admin/switch_model | 切换模型（自动重载） |
| GET | /admin/status | 获取服务实时状态（PID/内存/模型） |

## 注意事项

- 无 CUDA 显卡固定 `DEVICE=cpu`，无需安装 CUDA 驱动
- 模型文件必须存放 SSD，机械硬盘加载缓慢
- 16G 整机内存推荐 `medium` 模型，禁用 `large-v3`（内存溢出）
- uvicorn 固定 `--workers 1`，多进程会翻倍占用内存
- Linux 下 systemd 运行用户 `www-data` 需要模型文件夹读写权限
- Windows 路径用正斜杠 `D:/ai_models`，不要用反斜杠
