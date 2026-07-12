#!/usr/bin/env bash
# CmsproVideoanalysis ASR 服务一键部署脚本 (Linux)
set -e

echo "============================================"
echo "  CmsproVideoanalysis ASR 服务部署 (Linux)"
echo "============================================"
echo ""

# 切换到脚本所在目录
cd "$(dirname "$0")"

# 清华镜像源（覆盖系统 pip 配置，避免错误源导致失败）
PIP_INDEX=https://pypi.tuna.tsinghua.edu.cn/simple
PIP_HOST=pypi.tuna.tsinghua.edu.cn

# ============ 1. 检查 Python ============
if ! command -v python3 &> /dev/null; then
    echo "[错误] 未检测到 python3，请先安装 Python 3.10+"
    echo "       Debian/Ubuntu: sudo apt install python3 python3-venv python3-pip"
    echo "       CentOS/RHEL:   sudo yum install python3"
    exit 1
fi
PYVER=$(python3 --version 2>&1 | awk '{print $2}')
echo "[信息] 检测到 Python $PYVER"

# ============ 2. 检查 ffmpeg ============
if ! command -v ffmpeg &> /dev/null; then
    echo "[警告] 未检测到 ffmpeg，尝试自动安装..."
    if command -v apt &> /dev/null; then
        sudo apt update && sudo apt install -y ffmpeg
    elif command -v yum &> /dev/null; then
        sudo yum install -y ffmpeg
    else
        echo "[错误] 无法自动安装 ffmpeg，请手动安装后重试"
        exit 1
    fi
fi
echo "[信息] ffmpeg 检测通过"

# ============ 3. 创建虚拟环境 ============
if [ ! -d "venv" ]; then
    echo "[信息] 创建虚拟环境 venv ..."
    python3 -m venv venv
else
    echo "[信息] 虚拟环境 venv 已存在，跳过创建"
fi

# ============ 4. 激活虚拟环境并升级 pip ============
echo "[信息] 激活虚拟环境并升级 pip（使用清华镜像源）..."
source venv/bin/activate
python -m pip install --upgrade pip -i $PIP_INDEX --trusted-host $PIP_HOST

# ============ 5. 安装依赖 ============
echo "[信息] 安装 Python 依赖（使用清华镜像源，覆盖系统 pip 配置）..."
pip install -r requirements.txt -i $PIP_INDEX --trusted-host $PIP_HOST

# ============ 6. 生成 .env ============
if [ ! -f ".env" ]; then
    echo "[信息] 从 .env.example 创建 .env ..."
    cp .env.example .env
else
    echo "[信息] .env 已存在，跳过创建"
fi

# ============ 7. 检查模型目录 ============
MODEL_ROOT=$(grep -E '^MODEL_ROOT=' .env | cut -d'=' -f2 | tr -d '\r')
if [ -z "$MODEL_ROOT" ]; then
    MODEL_ROOT="/opt/ai_models"
fi

MODEL_FOUND=0
for m in tiny base small medium large-v3; do
    if [ -d "$MODEL_ROOT/$m" ]; then
        MODEL_FOUND=1
        break
    fi
done

if [ "$MODEL_FOUND" -eq 0 ]; then
    echo ""
    echo "[警告] 未在 $MODEL_ROOT 检测到 faster-whisper 模型"
    echo "       请下载 medium 模型解压至 $MODEL_ROOT/medium"
    echo "       下载地址：https://huggingface.co/Systran/faster-whisper-medium"
    echo "       若无法访问 HuggingFace，可使用镜像：https://hf-mirror.com/Systran/faster-whisper-medium"
fi

# ============ 8. 可选：安装 systemd 托管 ============
if [ ! -f "/etc/systemd/system/asr.service" ] && [ -d "/etc/systemd/system" ]; then
    echo ""
    read -p "[询问] 是否安装 systemd 托管服务（推荐生产环境）？[y/N] " INSTALL_SYSTEMD
    if [[ "$INSTALL_SYSTEMD" =~ ^[Yy]$ ]]; then
        SCRIPT_PATH=$(pwd)/asr_server.py
        VENV_PATH=$(pwd)/venv
        cat > /tmp/asr.service <<EOF
[Unit]
Description=FasterWhisper ASR Service
After=network.target

[Service]
User=www-data
WorkingDirectory=$(pwd)
ExecStart=$VENV_PATH/bin/uvicorn asr_server:app --host 0.0.0.0 --port 8000 --workers 1
Restart=always

[Install]
WantedBy=multi-user.target
EOF
        sudo cp /tmp/asr.service /etc/systemd/system/asr.service
        sudo systemctl daemon-reload
        sudo systemctl enable asr
        echo "[信息] systemd 服务已安装，使用以下命令管理："
        echo "       启动：sudo systemctl start asr"
        echo "       状态：sudo systemctl status asr"
        echo "       停止：sudo systemctl stop asr"
    fi
fi

echo ""
echo "============================================"
echo "  部署完成！"
echo "============================================"
echo "启动服务：bash start.sh 或 uvicorn asr_server:app"
echo "服务地址：http://127.0.0.1:8000"
echo "后台配置：在 CmsproVideoanalysis 「ASR 配置」页填入上述地址"
