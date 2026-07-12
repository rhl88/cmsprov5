#!/bin/bash
# Download faster-whisper medium model (Linux)
# Usage: bash download_model.sh
set -e

# 切换到脚本所在目录
cd "$(dirname "$0")"

echo "============================================"
echo "  Download faster-whisper medium model"
echo "============================================"
echo ""

# 检查 venv
if [ ! -f "venv/bin/python" ]; then
    echo "[ERROR] venv not found, please run install.sh first"
    exit 1
fi

# 激活 venv
source venv/bin/activate

# 读取 .env 中的 MODEL_ROOT，默认 /opt/ai_models
MODEL_ROOT="/opt/ai_models"
if [ -f ".env" ]; then
    VALUE=$(grep -E "^MODEL_ROOT=" .env | cut -d'=' -f2-)
    if [ -n "$VALUE" ]; then
        MODEL_ROOT="$VALUE"
    fi
fi

MODEL_DIR="${MODEL_ROOT}/medium"

# 已存在则跳过
if [ -f "${MODEL_DIR}/model.bin" ]; then
    echo "[INFO] Model already exists at ${MODEL_DIR}"
    exit 0
fi

echo "[INFO] Model will be downloaded to: ${MODEL_DIR}"
echo "[INFO] Using hf-mirror.com (China mirror)"
echo "[INFO] File size ~1.5GB, please be patient"
echo ""

mkdir -p "${MODEL_ROOT}"

export HF_ENDPOINT=https://hf-mirror.com
hf download Systran/faster-whisper-medium --local-dir "${MODEL_DIR}"

echo ""
echo "============================================"
echo "  Model downloaded successfully!"
echo "============================================"
echo "Location: ${MODEL_DIR}"
echo "Next: run bash start.sh to start the service"
echo ""
