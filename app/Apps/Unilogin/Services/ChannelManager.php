<?php

namespace App\Apps\Unilogin\Services;

use App\Apps\Unilogin\OAuth2\{
    OAuth2AdapterInterface, BaseAdapter, GithubAdapter, GoogleAdapter,
    WechatAdapter, QqAdapter, WeiboAdapter, DingtalkAdapter, FeishuAdapter,
    MicrosoftAdapter, AppleAdapter, TwitterAdapter, FacebookAdapter,
    LinkedinAdapter, DouyinAdapter, GiteeAdapter
};

class ChannelManager
{
    protected array $adapters = [];

    public function registerDefaultAdapters(): void
    {
        $this->register('github', new GithubAdapter());
        $this->register('google', new GoogleAdapter());
        $this->register('wechat', new WechatAdapter());
        $this->register('qq', new QqAdapter());
        $this->register('weibo', new WeiboAdapter());
        $this->register('dingtalk', new DingtalkAdapter());
        $this->register('feishu', new FeishuAdapter());
        $this->register('microsoft', new MicrosoftAdapter());
        $this->register('apple', new AppleAdapter());
        $this->register('twitter', new TwitterAdapter());
        $this->register('facebook', new FacebookAdapter());
        $this->register('linkedin', new LinkedinAdapter());
        $this->register('douyin', new DouyinAdapter());
        $this->register('gitee', new GiteeAdapter());
    }

    public function register(string $channelCode, OAuth2AdapterInterface $adapter): void
    {
        $this->adapters[$channelCode] = $adapter;
    }

    public function getAdapter(string $channelCode): ?OAuth2AdapterInterface
    {
        return $this->adapters[$channelCode] ?? null;
    }

    public function getAvailableChannels(): array
    {
        return array_keys($this->adapters);
    }
}
