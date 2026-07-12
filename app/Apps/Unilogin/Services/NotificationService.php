<?php

namespace App\Apps\Unilogin\Services;

use App\Apps\Unilogin\Models\MessageTemplate;
use App\Apps\Unilogin\Models\NotificationConfig;
use App\Apps\Unilogin\Models\NotificationLog;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function sendEmail(string $to, string $templateCode, array $variables = []): bool
    {
        $template = MessageTemplate::where('template_code', $templateCode)
            ->where('status', 1)
            ->first();

        if (!$template) {
            return false;
        }

        $subject = $template->subject ? $template->renderContent($variables) : '';
        $content = $template->renderContent($variables);

        $log = NotificationLog::create([
            'type' => 'email',
            'recipient' => $to,
            'subject' => $subject,
            'content' => $content,
            'template_code' => $templateCode,
            'status' => 'pending',
        ]);

        try {
            $config = $this->getEmailConfig();
            if (!$config) {
                $log->update(['status' => 'failed', 'error' => '邮件服务未配置']);
                return false;
            }

            Mail::raw($content, function ($message) use ($to, $subject) {
                $message->to($to)->subject($subject);
            });

            $log->update(['status' => 'sent']);
            return true;
        } catch (\Exception $e) {
            $log->update(['status' => 'failed', 'error' => $e->getMessage()]);
            return false;
        }
    }

    public function sendSms(string $to, string $templateCode, array $variables = []): bool
    {
        $template = MessageTemplate::where('template_code', $templateCode)
            ->where('status', 1)
            ->first();

        if (!$template) {
            return false;
        }

        $content = $template->renderContent($variables);

        $log = NotificationLog::create([
            'type' => 'sms',
            'recipient' => $to,
            'content' => $content,
            'template_code' => $templateCode,
            'status' => 'pending',
        ]);

        try {
            $config = $this->getSmsConfig();
            if (!$config) {
                $log->update(['status' => 'failed', 'error' => '短信服务未配置']);
                return false;
            }

            $this->callSmsGateway($to, $content, $config);
            $log->update(['status' => 'sent']);
            return true;
        } catch (\Exception $e) {
            $log->update(['status' => 'failed', 'error' => $e->getMessage()]);
            return false;
        }
    }

    public function getEmailConfig(): ?array
    {
        $config = NotificationConfig::where('type', 'email')->first();
        return $config?->config;
    }

    public function getSmsConfig(): ?array
    {
        $config = NotificationConfig::where('type', 'sms')->first();
        return $config?->config;
    }

    public function testEmail(string $to): bool
    {
        return $this->sendEmail($to, 'LOGIN_VERIFY', ['code' => '123456']);
    }

    public function testSms(string $to): bool
    {
        return $this->sendSms($to, 'LOGIN_VERIFY', ['code' => '123456']);
    }

    protected function callSmsGateway(string $to, string $content, array $config): void
    {
        \Log::info('SMS Gateway Call', [
            'to' => $to,
            'content' => $content,
            'gateway' => $config['gateway'] ?? 'default',
        ]);
    }
}
