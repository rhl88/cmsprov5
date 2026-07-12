<?php

namespace App\Apps\CmsproAppointment\Controllers\Admin;

use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function index()
    {
        $settings = DB::table('config_items')
            ->where('code', 'like', 'app_cmspro_appointment_%')
            ->get()
            ->mapWithKeys(function ($item) {
                $key = str_replace('app_cmspro_appointment_', '', $item->code);
                return [$key => $item->value];
            })
            ->toArray();

        return response()->json(ApiResponse::success($settings));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'settings' => 'required|array',
        ]);

        foreach ($data['settings'] as $key => $value) {
            $code = 'app_cmspro_appointment_' . $key;
            DB::table('config_items')->updateOrInsert(
                ['code' => $code],
                ['value' => $value, 'update_time' => now()]
            );
        }

        return response()->json(ApiResponse::success(null, '设置更新成功'));
    }
}
