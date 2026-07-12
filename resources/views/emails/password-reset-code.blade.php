<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; margin: 0; padding: 0; background: #f5f5f5;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background: #f5f5f5;">
        <tr>
            <td align="center" style="padding: 40px 20px;">
                <table width="480" cellpadding="0" cellspacing="0" style="background: #fff; border-radius: 8px; overflow: hidden;">
                    <tr>
                        <td style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px 30px 20px; text-align: center;">
                            <h1 style="color: #fff; margin: 0; font-size: 22px;">用户中心</h1>
                            <p style="color: rgba(255,255,255,0.8); margin: 8px 0 0; font-size: 14px;">密码重置验证码</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 30px;">
                            <p style="margin: 0 0 16px; color: #333; font-size: 15px; line-height: 1.6;">
                                您好，<strong>{{ $nickname }}</strong>：
                            </p>
                            <p style="margin: 0 0 20px; color: #666; font-size: 14px; line-height: 1.6;">
                                您正在进行密码重置操作，验证码如下：
                            </p>
                            <div style="background: #f7f8fa; border-radius: 6px; padding: 20px; text-align: center; margin-bottom: 24px;">
                                <span style="font-size: 32px; font-weight: bold; letter-spacing: 8px; color: #667eea; font-family: monospace;">{{ $code }}</span>
                            </div>
                            <p style="margin: 0 0 8px; color: #999; font-size: 13px; text-align: center;">
                                验证码有效期 {{ $minutes }} 分钟
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 0 30px 30px; border-top: 1px solid #eee; padding-top: 20px;">
                            <p style="margin: 0; color: #999; font-size: 12px; text-align: center;">
                                如果这不是您的操作，请忽略此邮件。<br>
                                此邮件由系统自动发送，请勿直接回复。
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
