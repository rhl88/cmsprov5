#!/usr/bin/env bash
# CmsproVideoanalysis ASR 服务启动脚本 (Linux)
cd "$(dirname "$0")"

echo "============================================"
echo "  CmsproVideoanalysis ASR 服务启动"
echo "============================================"
echo ""

if [ ! -d "venv" ]; then
    echo "[错误] 未检测到 venv 虚拟环境，请先执行 bash install.sh 部署"
    exit 1
fi

source venv/bin/activate

echo "[信息] 启动 ASR 服务，监听地址见 .env ..."
echo "[信息] 按 Ctrl+C 停止服务"
echo ""

# 读取 .env 中的监听配置
if [ -f ".env" ]; then
    BIND_HOST=$(grep -E '^BIND_HOST=' .env | cut -d'=' -f2 | tr -d '\r')
    BIND_PORT=$(grep -E '^BIND_PORT=' .env | cut -d'=' -f2 | tr -d '\r')
fi
BIND_HOST=${BIND_HOST:-127.0.0.1}
BIND_PORT=${BIND_PORT:-8000}

python -m uvicorn asr_server:app --host $BIND_HOST --port $BIND_PORT --workers 1
