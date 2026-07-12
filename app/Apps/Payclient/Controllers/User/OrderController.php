<?php

namespace App\Apps\Payclient\Controllers\User;

use App\Apps\Payclient\Services\ConfigService;
use Illuminate\Routing\Controller;

class OrderController extends Controller
{
    public function __construct(
        private ConfigService $configService,
    ) {}

    public function index()
    {
        if (!$this->configService->isConfigured()) {
            return view('payclient::User.not-configured');
        }

        return view('payclient::User.orders');
    }

    public function detail($id)
    {
        if (!$this->configService->isConfigured()) {
            return view('payclient::User.not-configured');
        }

        return view('payclient::User.order-detail', ['id' => $id]);
    }

    public function pay()
    {
        return redirect('/user/payclient/recharge');
    }
}
