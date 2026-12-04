/**
 * CmsProImage —— CMSPRO 前端图片处理组件（第一期：WebP 压缩）
 *
 * @version 1.0.0
 * @author  CmsPro
 * @license MIT
 *
 * 设计约束（改动前请先读）：
 * 1. 零依赖：不引用 jQuery、layui 或任何第三方库，任意页面均可直接引用；
 * 2. 无副作用：不读页面 DOM、不改按钮状态、不弹提示、不 hook XHR / FormData；
 * 3. 配置外置：所有策略由调用方通过 options 传入，组件只负责「把图压小」；
 * 4. 永不阻断：任何异常、不支持、无收益的情况都返回原文件，由调用方决定后续。
 *
 * 用法：
 *   <script src="{{ asset('CmsProUi/component/cmspro-image/cmspro-image.js') }}"></script>
 *
 *   CmsProImage.compress(file, { quality: 0.75 }).then(function (result) {
 *       // result.file 为最终要上传的文件（压缩失败时就是原文件）
 *       // result.compressed 表示是否真的替换了
 *       // result.reason 说明发生了什么：ok / unsupported / animated / too-small / ...
 *   });
 *
 *   // 多文件串行（大图并行解码会打爆移动端内存，组件默认串行）
 *   CmsProImage.compressMany(files, { quality: 0.75, onProgress: fn });
 */

(function (root, factory) {
    if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.CmsProImage = factory();
    }
})(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    var VERSION = '1.1.0';

    var MIME_WEBP = 'image/webp';

    /**
     * format: 'auto' 时的输出格式表（输出格式跟随原扩展名）
     *
     * auto 用于「必须保持原扩展名」的场景，典型是附件替换：框架的替换语义是
     * 覆盖写原物理文件、保持附件路径与 URL 不变，改成别的格式会让 URL 后缀
     * 与实际内容不一致。bmp 没有浏览器编码器，不在表内，命中即回退原文件。
     */
    var AUTO_FORMATS = {
        jpg: { mime: 'image/jpeg', ext: 'jpg' },
        jpeg: { mime: 'image/jpeg', ext: 'jpeg' },
        jfif: { mime: 'image/jpeg', ext: 'jfif' },
        png: { mime: 'image/png', ext: 'png' },
        webp: { mime: 'image/webp', ext: 'webp' }
    };

    /**
     * 显式指定输出格式（format: 'jpeg' | 'png' | 'webp'）
     *
     * 供「输出格式必须由调用方决定」的场景使用，例如附件替换：输出格式要跟随
     * 被替换的那个附件的扩展名（webp 附件就得输出 webp），而不是跟随新上传的文件。
     */
    var EXPLICIT_FORMATS = {
        jpeg: { mime: 'image/jpeg', ext: 'jpg' },
        jpg: { mime: 'image/jpeg', ext: 'jpg' },
        png: { mime: 'image/png', ext: 'png' },
        webp: { mime: 'image/webp', ext: 'webp' }
    };

    /**
     * 允许压缩的输入格式
     *
     * 只挑收益明确且不会破坏内容的格式：
     * - jpg/jpeg/jfif：照片主战场，收益最大；
     * - bmp：未压缩位图，必压；
     * - png：截图与透明图，需在运行时排除 APNG（见 isAnimatedPng）。
     *
     * 明确不压：
     * - gif：逐帧动画，Canvas 只会保留第一帧；
     * - webp：通常已经压过，重压收益低，且可能是动态 WebP；
     * - svg：矢量图，转位图是降级而非压缩；
     * - avif/heic/heif：浏览器内编码支持不稳定，解码也可能失败。
     */
    var COMPRESSIBLE_EXTENSIONS = ['jpg', 'jpeg', 'jfif', 'bmp', 'png'];

    /**
     * 单张画布的像素安全上限
     *
     * 移动端 Safari 对 Canvas 面积有硬上限，超限时 toBlob 会返回 null 而不是抛错，
     * 表现为「静默失败」。这里先按 4096×4096 做等比降采样，把风险挡在编码之前。
     */
    var MAX_CANVAS_PIXELS = 16777216;

    /** 支持性探测结果缓存：toDataURL 探测是同步的，只需一次 */
    var supportCache = null;

    function getExtension(name) {
        var value = String(name || '');
        var index = value.lastIndexOf('.');
        return index > 0 ? value.slice(index + 1).toLowerCase() : '';
    }

    function toNumber(value, fallback) {
        var num = Number(value);
        return isFinite(num) ? num : fallback;
    }

    function clamp(value, min, max, fallback) {
        var num = toNumber(value, fallback);
        if (num < min) return min;
        if (num > max) return max;
        return num;
    }

    /**
     * 浏览器是否具备 WebP 编码能力
     *
     * 用 toDataURL 同步探测：不支持时浏览器会静默回退为 image/png，
     * 因此只认前缀为 data:image/webp 的结果，不看 UA。
     */
    function isSupported() {
        if (supportCache !== null) return supportCache;

        try {
            var canvas = document.createElement('canvas');
            canvas.width = 1;
            canvas.height = 1;
            supportCache = String(canvas.toDataURL(MIME_WEBP)).indexOf('data:image/webp') === 0;
        } catch (err) {
            supportCache = false;
        }

        return supportCache;
    }

    /**
     * 该文件是否属于「可压缩」的输入
     *
     * 同步判断，供页面在做体积预校验时直接调用。
     * APNG 无法同步识别（需读文件头），留到 compress 阶段异步排除。
     */
    function isCompressible(file) {
        if (!file || typeof file.name !== 'string') return false;
        return COMPRESSIBLE_EXTENSIONS.indexOf(getExtension(file.name)) !== -1;
    }

    /**
     * 解析本次输出的目标格式，返回 { mime, ext }；返回 null 表示无法编码、直接回退
     *
     * - format: 'webp'（默认）：所有可压输入统一转 WebP；
     * - format: 'jpeg' / 'png' / 'webp'：显式指定输出，由调用方决定（如替换时跟随原附件扩展名）；
     * - format: 'auto'：输出格式跟随原扩展名，扩展名不在表内（bmp/gif/svg）则不压，
     *   绝不把不认识的扩展名配成别的 MIME。
     */
    function resolveTargetFormat(file, format) {
        if (!file || typeof file.name !== 'string') return null;

        if (format === 'auto') {
            return AUTO_FORMATS[getExtension(file.name)] || null;
        }

        return EXPLICIT_FORMATS[format] || null;
    }

    function readArrayBuffer(blob) {
        if (blob.arrayBuffer) return blob.arrayBuffer();
        return new Promise(function (resolve, reject) {
            var reader = new FileReader();
            reader.onload = function () { resolve(reader.result); };
            reader.onerror = function () { reject(new Error('read_error')); };
            reader.readAsArrayBuffer(blob);
        });
    }

    /**
     * 识别 APNG（扩展名同样是 .png，但 Canvas 只能画出第一帧）
     *
     * 判据是 PNG chunk 流里存在 acTL（Animation Control Chunk），
     * 该块必须出现在 IDAT 之前，因此只读前 64KB 即可，成本可忽略。
     */
    function isAnimatedPng(file) {
        if (getExtension(file.name) !== 'png') return Promise.resolve(false);

        return readArrayBuffer(file.slice(0, 65536)).then(function (buffer) {
            var bytes = new Uint8Array(buffer);
            for (var i = 0; i < bytes.length - 3; i++) {
                if (bytes[i] === 0x61 && bytes[i + 1] === 0x63 && bytes[i + 2] === 0x54 && bytes[i + 3] === 0x4C) {
                    return true;
                }
            }
            return false;
        }).catch(function () {
            return false;
        });
    }

    /**
     * 解码为可绘制对象
     *
     * 优先 createImageBitmap 并显式声明 from-image，让 EXIF 方向在解码阶段就被应用；
     * 失败时退回 Image 元素（现代浏览器对 img 同样默认应用 EXIF 方向）。
     * 两条路径都统一成 { source, width, height, release }，避免调用方分叉。
     */
    function decodeImage(file) {
        if (typeof createImageBitmap === 'function') {
            return createImageBitmap(file, { imageOrientation: 'from-image' })
                .then(function (bitmap) {
                    return {
                        source: bitmap,
                        width: bitmap.width,
                        height: bitmap.height,
                        release: function () { if (bitmap.close) bitmap.close(); }
                    };
                })
                .catch(function () {
                    return createImageBitmap(file).then(function (bitmap) {
                        return {
                            source: bitmap,
                            width: bitmap.width,
                            height: bitmap.height,
                            release: function () { if (bitmap.close) bitmap.close(); }
                        };
                    });
                })
                .catch(function () { return decodeByImage(file); });
        }

        return decodeByImage(file);
    }

    function decodeByImage(file) {
        return new Promise(function (resolve, reject) {
            var url = URL.createObjectURL(file);
            var image = new Image();

            image.onload = function () {
                resolve({
                    source: image,
                    width: image.naturalWidth || image.width,
                    height: image.naturalHeight || image.height,
                    release: function () { URL.revokeObjectURL(url); }
                });
            };
            image.onerror = function () {
                URL.revokeObjectURL(url);
                reject(new Error('decode_error'));
            };
            image.src = url;
        });
    }

    /**
     * 计算目标尺寸
     *
     * 先按调用方给的最大边长等比缩放，再兜底压到画布像素安全上限。
     * 不主动放大小图：scale 只减不增。
     */
    function fitDimensions(width, height, maxWidth, maxHeight, maxPixels) {
        var scale = 1;

        if (maxWidth > 0 && width > maxWidth) scale = Math.min(scale, maxWidth / width);
        if (maxHeight > 0 && height > maxHeight) scale = Math.min(scale, maxHeight / height);
        if (maxPixels > 0 && width * height * scale * scale > maxPixels) {
            scale = Math.min(scale, Math.sqrt(maxPixels / (width * height)));
        }

        return {
            width: Math.max(1, Math.round(width * scale)),
            height: Math.max(1, Math.round(height * scale))
        };
    }

    /**
     * 绘制到 Canvas
     *
     * 不填底色：WebP 原生支持 alpha，PNG 的透明背景必须原样保留。
     * 只有将来要输出 JPEG 时才需要处理透明区域，那不在此组件职责内。
     */
    function drawToCanvas(source, width, height) {
        var canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;

        var context = canvas.getContext('2d');
        if (!context) throw new Error('canvas_context_unavailable');

        context.imageSmoothingEnabled = true;
        if ('imageSmoothingQuality' in context) context.imageSmoothingQuality = 'high';
        context.drawImage(source, 0, 0, width, height);

        return canvas;
    }

    /** 编码为 WebP；返回 null 视为失败，由上层统一回退 */
    function encodeCanvas(canvas, mime, quality) {
        return new Promise(function (resolve, reject) {
            if (!canvas.toBlob) {
                reject(new Error('toBlob_unsupported'));
                return;
            }

            try {
                canvas.toBlob(function (blob) {
                    if (!blob) {
                        reject(new Error('encode_null'));
                        return;
                    }
                    // 不支持时浏览器会静默回退成 PNG，这里必须校验真实类型
                    if (String(blob.type).toLowerCase() !== mime) {
                        reject(new Error('encode_fallback'));
                        return;
                    }
                    resolve(blob);
                }, mime, quality);
            } catch (err) {
                reject(err);
            }
        });
    }

    /**
     * 按目标 MIME 编码并给错误打标
     *
     * 打标的目的是让最终 reason 能区分「解码失败」和「编码失败」：
     * 前者多见于格式不受支持，后者多见于画布过大或内存不足，
     * 两者在排查时是完全不同的问题。
     */
    function encodeTo(canvas, mime, quality) {
        return encodeCanvas(canvas, mime, quality).catch(function (err) {
            var wrapped = new Error('encode_error');
            wrapped.encodeError = true;
            wrapped.cause = err;
            throw wrapped;
        });
    }

    /** 按目标格式生成文件名；原文件无后缀时直接追加 */
    function buildFileName(name, extension) {
        var base = String(name || 'image');
        var index = base.lastIndexOf('.');
        if (index > 0) base = base.slice(0, index);
        if (!base) base = 'image';
        return base + '.' + extension;
    }

    function toFile(blob, name) {
        try {
            return new File([blob], name, { type: blob.type, lastModified: Date.now() });
        } catch (err) {
            // 老浏览器没有 File 构造器：退化为 Blob，调用方按 Blob 上传同样可行
            blob.name = name;
            return blob;
        }
    }

    function normalizeOptions(options) {
        var opts = options || {};

        return {
            format: opts.format || 'webp',
            quality: clamp(opts.quality, 0.1, 1, 0.75),
            maxWidth: Math.max(0, toNumber(opts.maxWidth, 0)),
            maxHeight: Math.max(0, toNumber(opts.maxHeight, 0)),
            minBytes: Math.max(0, toNumber(opts.minBytes, 200 * 1024)),
            maxBytes: Math.max(0, toNumber(opts.maxBytes, 0)),
            rename: opts.rename !== false,
            skipAnimated: opts.skipAnimated !== false,
            fallbackToOriginal: opts.fallbackToOriginal !== false,
            onProgress: typeof opts.onProgress === 'function' ? opts.onProgress : null
        };
    }

    function buildResult(file, originalFile, compressed, reason, meta) {
        meta = meta || {};
        return {
            file: file,
            compressed: !!compressed,
            reason: reason,
            originalSize: originalFile ? originalFile.size : 0,
            outputSize: file ? file.size : 0,
            width: meta.width || 0,
            height: meta.height || 0,
            durationMs: meta.durationMs || 0
        };
    }

    /** 统一回退：返回原文件并附带原因，永不抛错 */
    function fallbackResult(originalFile, reason, startedAt) {
        return buildResult(originalFile, originalFile, false, reason, {
            durationMs: Date.now() - startedAt
        });
    }

    /**
     * 超出目标体积时再降采样一次
     *
     * 只重试一次：按面积比开方缩放并留 5% 余量。二次仍超限则如实返回 too-large，
     * 由调用方决定「拒绝上传」还是「接受并提示」，组件不替业务做决定。
     */
    function encodeWithinLimit(canvas, blob, maxBytes, quality, mime) {
        if (!maxBytes || blob.size <= maxBytes) {
            return Promise.resolve({ blob: blob, withinLimit: true });
        }

        var ratio = Math.sqrt(maxBytes / blob.size) * 0.95;
        var width = Math.max(1, Math.round(canvas.width * ratio));
        var height = Math.max(1, Math.round(canvas.height * ratio));

        if (width === canvas.width && height === canvas.height) {
            return Promise.resolve({ blob: blob, withinLimit: false });
        }

        var resized = drawToCanvas(canvas, width, height);

        return encodeTo(resized, mime, quality).then(function (nextBlob) {
            return { blob: nextBlob, withinLimit: nextBlob.size <= maxBytes };
        });
    }

    /**
     * 压缩单个文件
     *
     * 执行顺序刻意把「最便宜的判断」放前面：支持性 → 格式 → 体积 → APNG → 解码 → 编码，
     * 避免为一个 10KB 的小图先做一次完整解码。
     */
    function compress(file, options) {
        var startedAt = Date.now();
        var opts = normalizeOptions(options);

        if (!file) return Promise.resolve(fallbackResult(file, 'invalid-file', startedAt));

        var target = resolveTargetFormat(file, opts.format);
        if (!target) return Promise.resolve(fallbackResult(file, 'unsupported-format', startedAt));

        // 只有 WebP 输出需要探测编码能力；JPEG/PNG 属于 Canvas 基础能力，由编码阶段兜底
        if (target.mime === MIME_WEBP && !isSupported()) {
            return Promise.resolve(fallbackResult(file, 'unsupported', startedAt));
        }

        // 输入白名单：原表之外，auto 模式允许 webp 再压一次（重压仍有收益的场景）
        var autoWebp = opts.format === 'auto' && getExtension(file.name) === 'webp';
        if (!isCompressible(file) && !autoWebp) {
            return Promise.resolve(fallbackResult(file, 'unsupported-format', startedAt));
        }

        if (opts.minBytes > 0 && file.size < opts.minBytes) {
            return Promise.resolve(fallbackResult(file, 'too-small', startedAt));
        }

        return isAnimatedPng(file).then(function (animated) {
            if (animated && opts.skipAnimated) {
                return fallbackResult(file, 'animated', startedAt);
            }

            return decodeImage(file).then(function (decoded) {
                var dimensions = fitDimensions(
                    decoded.width,
                    decoded.height,
                    opts.maxWidth,
                    opts.maxHeight,
                    MAX_CANVAS_PIXELS
                );

                var canvas;
                try {
                    canvas = drawToCanvas(decoded.source, dimensions.width, dimensions.height);
                } finally {
                    decoded.release();
                }

                return encodeTo(canvas, target.mime, opts.quality).then(function (blob) {
                    return encodeWithinLimit(canvas, blob, opts.maxBytes, opts.quality, target.mime).then(function (outcome) {
                        var finalBlob = outcome.blob;

                        // 压完反而更大：保留原图。这是 WebP/PNG 对已压缩图片的常见结果，
                        // 不是失败，但绝不能拿更大的文件去替换。
                        if (finalBlob.size >= file.size) {
                            return fallbackResult(file, 'no-gain', startedAt);
                        }

                        var finalFile = opts.rename
                            ? toFile(finalBlob, buildFileName(file.name, target.ext))
                            : toFile(finalBlob, file.name);

                        return buildResult(
                            finalFile,
                            file,
                            true,
                            outcome.withinLimit ? 'ok' : 'too-large',
                            {
                                width: dimensions.width,
                                height: dimensions.height,
                                durationMs: Date.now() - startedAt
                            }
                        );
                    });
                });
            }).catch(function (err) {
                if (!opts.fallbackToOriginal) throw new Error('compress_failed');
                return fallbackResult(file, err && err.encodeError ? 'encode-error' : 'decode-error', startedAt);
            });
        }).catch(function () {
            if (!opts.fallbackToOriginal) throw new Error('compress_failed');
            return fallbackResult(file, 'error', startedAt);
        });
    }

    /**
     * 多文件串行压缩
     *
     * 串行不是性能妥协，而是稳定性要求：移动端同时解码多张大图会直接返回空 canvas。
     * onProgress 回报 { index, total, result }，调用方可据此刷新行状态。
     */
    function compressMany(files, options) {
        var list = Array.prototype.slice.call(files || []);
        var opts = normalizeOptions(options);
        var results = [];
        var cursor = 0;

        function next() {
            if (cursor >= list.length) return Promise.resolve(results);

            var index = cursor++;
            return compress(list[index], opts).then(function (result) {
                results.push(result);

                if (opts.onProgress) {
                    try {
                        opts.onProgress({ index: index, total: list.length, result: result });
                    } catch (err) {
                        // 进度回调由调用方提供，其异常不应影响压缩流程
                    }
                }

                return next();
            });
        }

        return next();
    }

    return {
        version: VERSION,
        isSupported: isSupported,
        isCompressible: isCompressible,
        compress: compress,
        compressMany: compressMany,
        buildFileName: buildFileName,
        normalizeOptions: normalizeOptions,
        resetSupportCache: function () { supportCache = null; }
    };
});
