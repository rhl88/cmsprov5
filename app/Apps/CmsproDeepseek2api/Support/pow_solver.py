#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
DeepSeek PoW Challenge Solver
调用 DeepSeek 官方 sha3_wasm_bg.wasm 文件的 wasm_solve 函数计算 PoW answer

输入参数（JSON via stdin）:
{
    "algorithm": "DeepSeekHashV1",
    "challenge": "...",
    "salt": "...",
    "difficulty": 144000,
    "expire_at": 1782650607641,
    "signature": "..."
}

输出（JSON via stdout）:
{
    "success": true,
    "answer": 12345,
    "elapsed_ms": 100.5
}
或
{
    "success": false,
    "error": "error message"
}
"""

import sys
import json
import time
import os

def solve_pow(challenge_data, wasm_path):
    """
    调用 WASM 的 wasm_solve 函数计算 PoW answer

    算法基于 deepwiki 文档:
    https://deepwiki.com/LLM-Red-Team/deepseek-free-api/5.3-proof-of-work-system

    流程:
    1. prefix = salt + "_" + expire_at + "_"
    2. retptr = __wbindgen_add_to_stack_pointer(-16)
    3. ptr0, len0 = encodeString(challenge)
    4. ptr1, len1 = encodeString(prefix)
    5. wasm_solve(retptr, ptr0, len0, ptr1, len1, difficulty)
    6. status = readInt32(retptr + 0)
    7. answer = readFloat64(retptr + 8)
    8. __wbindgen_add_to_stack_pointer(16)
    """
    try:
        from wasmtime import Engine, Store, Module, Instance, Memory
    except ImportError as e:
        return {"success": False, "error": f"wasmtime not installed: {e}"}

    if not os.path.exists(wasm_path):
        return {"success": False, "error": f"WASM file not found: {wasm_path}"}

    # 读取输入参数
    algorithm = challenge_data.get("algorithm", "")
    challenge = challenge_data.get("challenge", "")
    salt = challenge_data.get("salt", "")
    difficulty = int(challenge_data.get("difficulty", 0))
    expire_at = challenge_data.get("expire_at", "")

    if algorithm != "DeepSeekHashV1":
        return {"success": False, "error": f"Unsupported algorithm: {algorithm}"}

    # 构造 prefix
    prefix = f"{salt}_{expire_at}_"

    start_time = time.time()

    # 加载 WASM 模块
    engine = Engine()
    store = Store(engine)
    module = Module.from_file(engine, wasm_path)
    instance = Instance(store, module, [])

    # 获取导出函数
    exports = instance.exports(store)

    # 查找导出项
    memory = None
    wasm_solve = None
    add_to_stack_pointer = None
    alloc_func = None  # __wbindgen_export_0
    realloc_func = None  # __wbindgen_export_1

    for name in exports:
        export = exports[name]
        if name == "memory":
            memory = export
        elif name == "wasm_solve":
            wasm_solve = export
        elif name == "__wbindgen_add_to_stack_pointer":
            add_to_stack_pointer = export
        elif name == "__wbindgen_export_0":
            alloc_func = export
        elif name == "__wbindgen_export_1":
            realloc_func = export
        elif name == "wasm_deepseek_hash_v1":
            # 可能是另一个入口函数
            pass

    if memory is None or wasm_solve is None or add_to_stack_pointer is None:
        return {"success": False, "error": "Required WASM exports not found"}

    # encodeString: 把字符串写入 WASM 内存
    def encode_string(s):
        """将字符串 UTF-8 编码写入 WASM 内存，返回 (ptr, len)"""
        data = s.encode('utf-8')
        size = len(data)
        # 对齐: 字符串通常用 1 字节对齐，但 wasm-bindgen 用 16 字节对齐
        align = 1
        if alloc_func is None:
            # 如果没有 alloc 函数，用 dealloc 的反向操作或直接写到固定位置
            # 但通常 __wbindgen_export_0 就是 alloc 函数
            return None, 0

        ptr = alloc_func(store, size, align)
        # 写入内存
        memory.write(store, data, ptr)
        return ptr, size

    # 1. 分配栈空间
    retptr = add_to_stack_pointer(store, -16)

    try:
        # 2. 编码 challenge 字符串
        ptr0, len0 = encode_string(challenge)
        if ptr0 is None:
            return {"success": False, "error": "Failed to encode challenge string"}

        # 3. 编码 prefix 字符串
        ptr1, len1 = encode_string(prefix)
        if ptr1 is None:
            return {"success": False, "error": "Failed to encode prefix string"}

        # 4. 调用 wasm_solve(retptr, ptr0, len0, ptr1, len1, difficulty)
        # 注意: difficulty 参数是 f64 (float64) 类型
        wasm_solve(store, retptr, ptr0, len0, ptr1, len1, float(difficulty))

        # 5. 读取返回值
        # status: int32 at retptr + 0
        # answer: float64 at retptr + 8
        ret_bytes = memory.read(store, retptr, retptr + 4)
        status = int.from_bytes(ret_bytes, 'little', signed=True)

        ret_bytes2 = memory.read(store, retptr + 8, retptr + 16)
        # answer 是 float64，用 struct 解析
        import struct
        answer_double = struct.unpack('<d', ret_bytes2)[0]
        answer_int = int(answer_double)

        elapsed_ms = (time.time() - start_time) * 1000

        if status == 0:
            return {
                "success": False,
                "error": f"wasm_solve returned status=0 (no solution found), answer={answer_int}",
                "elapsed_ms": elapsed_ms
            }

        return {
            "success": True,
            "answer": answer_int,
            "elapsed_ms": elapsed_ms,
            "status": status
        }
    finally:
        # 恢复栈指针
        add_to_stack_pointer(store, 16)


def main():
    # 从 stdin 读取 JSON 输入
    try:
        input_data = sys.stdin.read()
        challenge_data = json.loads(input_data)
    except Exception as e:
        print(json.dumps({"success": False, "error": f"Invalid input: {e}"}))
        sys.exit(1)

    # WASM 文件路径（与脚本同目录）
    script_dir = os.path.dirname(os.path.abspath(__file__))
    wasm_path = os.path.join(script_dir, "sha3_wasm_bg.wasm")

    result = solve_pow(challenge_data, wasm_path)
    print(json.dumps(result, ensure_ascii=False))


if __name__ == "__main__":
    main()
