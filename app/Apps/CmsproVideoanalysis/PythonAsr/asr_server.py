"""
CmsproVideoanalysis 应用配套 ASR 推理服务

基于 Faster-Whisper + FastAPI，提供：
  - 业务转写接口 POST /transcribe
  - 可视化管理接口 GET/POST /admin/*

部署说明见同目录 README.md
"""

from fastapi import FastAPI, UploadFile, File, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from faster_whisper import WhisperModel
import tempfile
import os
import pathlib
import psutil
from dotenv import load_dotenv

# 加载环境配置
load_dotenv()
MODEL_ROOT = os.getenv("MODEL_ROOT", "./models")
DEVICE = os.getenv("DEVICE", "cpu")
COMPUTE_TYPE = os.getenv("COMPUTE_TYPE", "int8")
BIND_HOST = os.getenv("BIND_HOST", "127.0.0.1")
BIND_PORT = int(os.getenv("BIND_PORT", 8000))
WHISPER_MODEL = os.getenv("WHISPER_MODEL", "medium")

app = FastAPI(title="CmsproVideoanalysis ASR 推理服务")
# 跨域放行 Laravel 后台请求
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# 全局动态参数
global_model = None
global_model_name = WHISPER_MODEL
global_vad_filter = True
global_beam_size = 5


def load_model(model_name: str):
    """加载指定名称的模型"""
    global global_model, global_model_name
    model_path = pathlib.Path(MODEL_ROOT) / model_name
    global_model = WhisperModel(str(model_path), device=DEVICE, compute_type=COMPUTE_TYPE)
    global_model_name = model_name


# 初始化加载默认模型
load_model(WHISPER_MODEL)


# ===================== 业务转写接口（Laravel 业务调用） =====================
@app.post("/transcribe")
async def transcribe_audio(file: UploadFile = File(...), lang: str = "zh"):
    if not file:
        raise HTTPException(status_code=400, detail="音频文件不能为空")

    tmp = tempfile.NamedTemporaryFile(delete=False)
    tmp.write(await file.read())
    tmp_path = tmp.name
    tmp.close()

    try:
        segments, info = global_model.transcribe(
            tmp_path,
            language=lang,
            vad_filter=global_vad_filter,
            beam_size=global_beam_size,
        )
        seg_data = []
        full_text = ""
        for seg in segments:
            seg_data.append([
                round(seg.start, 2),
                round(seg.end, 2),
                seg.text.strip(),
            ])
            full_text += seg.text.strip() + " "
        return {
            "code": 0,
            "text": full_text.strip(),
            "segments": seg_data,
            "lang": info.language,
            "confidence": round(info.language_probability, 2),
        }
    finally:
        os.unlink(tmp_path)


# ===================== Laravel 可视化管理接口 =====================
@app.get("/admin/config")
async def get_config():
    """获取当前服务全部运行配置"""
    return {
        "model_root": MODEL_ROOT,
        "device": DEVICE,
        "compute_type": COMPUTE_TYPE,
        "current_model": global_model_name,
        "vad_filter": global_vad_filter,
        "beam_size": global_beam_size,
        "host": BIND_HOST,
        "port": BIND_PORT,
    }


@app.post("/admin/update_param")
async def update_param(vad_filter: bool = None, beam_size: int = None):
    """更新推理参数（无需重载模型）"""
    global global_vad_filter, global_beam_size
    if vad_filter is not None:
        global_vad_filter = vad_filter
    if beam_size is not None and 1 <= beam_size <= 10:
        global_beam_size = beam_size
    return {"code": 0, "msg": "推理参数更新成功"}


@app.post("/admin/switch_model")
async def switch_model(model_name: str):
    """切换转写模型（自动重载模型）"""
    try:
        load_model(model_name)
        return {"code": 0, "msg": f"模型切换至 {model_name} 加载完成"}
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"模型加载失败：{str(e)}")


@app.get("/admin/status")
async def service_status():
    """获取服务实时运行状态（内存、PID、当前模型）"""
    pid = os.getpid()
    process = psutil.Process(pid)
    mem_mb = process.memory_info().rss / 1024 / 1024
    return {
        "running": True,
        "pid": pid,
        "memory_mb": round(mem_mb, 2),
        "current_model": global_model_name,
        "device": DEVICE,
    }


if __name__ == "__main__":
    import uvicorn
    uvicorn.run("asr_server:app", host=BIND_HOST, port=BIND_PORT, workers=1)
