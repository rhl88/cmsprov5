# CmsProImage

CMSPRO 前端图片处理组件（默认压成 WebP，也支持保持原格式压缩）。零依赖，不依赖 jQuery / layui，可被后台视图、应用视图、前台模板直接引用。

当前版本 `1.1.0`。

## 引用

```html
<script src="{{ asset('CmsProUi/component/cmspro-image/cmspro-image.js') }}"></script>
```

组件只向全局挂载 `window.CmsProImage` 一个命名空间，不产生其他副作用。

## 能力

| 方法 | 说明 |
| --- | --- |
| `CmsProImage.isSupported()` | 浏览器是否支持 WebP 编码（同步探测，结果缓存） |
| `CmsProImage.isCompressible(file)` | 该文件是否属于可压缩输入（同步，按扩展名判断） |
| `CmsProImage.compress(file, options)` | 压缩单文件，返回 `Promise<Result>` |
| `CmsProImage.compressMany(files, options)` | 多文件串行压缩，返回 `Promise<Result[]>` |
| `CmsProImage.version` | 组件版本号 |

### options

全部可选，括号内为默认值。

- `format`（`'webp'`）：输出格式。
  - `'webp'`：所有可压输入统一转 WebP，文件名同步改为 `.webp`；
  - `'auto'`：输出格式跟随原扩展名（jpg/jpeg/jfif → JPEG、png → PNG、webp → WebP），
    扩展名不在表内（bmp/gif/svg）直接回退原文件。**必须保持原扩展名的场景用它**
    （如附件替换：框架保持附件路径与 URL 不变，改成别的格式会让 URL 后缀与内容不符）。
- `quality`（0.75）：有损质量，0.1–1；PNG 输出忽略此项（浏览器 PNG 编码不支持质量控制）
- `maxWidth` / `maxHeight`（0）：最大边长，0 表示不主动缩放
- `minBytes`（204800）：小于该体积直接跳过，避免小图压完反而更大
- `maxBytes`（0）：目标体积上限，超过时按面积比降采样重编一次；0 表示不限制
- `rename`（true）：是否按目标格式改写文件名后缀
- `skipAnimated`（true）：是否跳过 APNG
- `fallbackToOriginal`（true）：任何失败都返回原文件，不抛异常
- `onProgress`：`compressMany` 的进度回调 `{ index, total, result }`

### Result

```
{
  file,          // 最终要上传的 File（回退时就是原文件）
  compressed,    // 是否真的替换了
  reason,        // ok | unsupported | unsupported-format | animated | too-small
                 // | no-gain | too-large | decode-error | error | invalid-file
  originalSize, outputSize, width, height, durationMs
}
```

调用方应同时判断 `compressed` 与 `reason`：`too-large` 表示压缩成功但仍超过目标体积，是否上传由业务决定。

## 输入策略

| 输入 | 是否压缩 | 原因 |
| --- | --- | --- |
| jpg / jpeg / jfif | 是 | 收益最大 |
| bmp | 仅 `format:'webp'` | 未压缩位图，转 WebP 收益大；`auto` 模式下没有 BMP 编码器，回退原文件 |
| png | 是（排除 APNG） | 截图类收益高；APNG 会被 Canvas 压成单帧 |
| webp | 仅 `format:'auto'` | 默认不重压；auto 模式下允许重压一次，无收益返回 `no-gain` |
| gif | 否 | 逐帧动画会被破坏 |
| svg / avif / heic | 否 | 矢量图或编码支持不稳定 |

## 适用与不适用

**适合**：后台附件上传、工单附件、富文本插图、文章封面、商品图、前台投稿。

**不适合**：邮件附件（Outlook 桌面版不显示 WebP）、PDF 生成源图（TCPDF 类库普遍不支持）、需要原图归档的素材库、头像（体积小且路径固定）。

## 实现约定

1. 不解码 GIF / 动态 WebP，不碰动画内容；
2. 压缩前后体积不变大才替换，否则返回 `no-gain`；
3. 绘制不填底色，PNG 透明通道原样保留（WebP 支持 alpha）；
4. Canvas 像素超过 4096×4096 时先等比降采样，规避移动端返回空 canvas；
5. 全程串行，避免多张大图并行解码撑爆内存；
6. 任何异常都在组件内部兜底为「原文件」，绝不阻断上传流程。

## 维护

- 版本变更同步更新文件头 `@version`；
- `options` 与 `Result` 只增字段、不改语义，保证旧调用方不受影响；
- 修改后请用同目录 `test.html`（如有）或附件页验收样本回归：8MB 手机 JPEG、透明 PNG、文字截图、GIF、APNG、超大图、已压缩小图。
