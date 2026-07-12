<?php

namespace App\Apps\Payclient\Controllers\User;

use App\Apps\Payclient\Services\ConfigService;
use Illuminate\Routing\Controller;

class RefundController extends Controller
{
    public function __construct(
        private ConfigService $configService,
    ) {}

    public function index()
    {
        if (!$this->configService->isConfigured()) {
            return view('payclient::User.not-configured');
        }

        return view('payclient::User.refunds');
    }
}
