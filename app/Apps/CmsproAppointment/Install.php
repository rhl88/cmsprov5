<?php

namespace App\Apps\CmsproAppointment;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Install
{
    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultData();
        $this->registerSourceChannels();
    }

    public function uninstall(): void
    {
        $this->removeSourceChannels();
        $this->rollbackMigrations();
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
        $this->registerSourceChannels();
    }

    protected function seedDefaultData(): void
    {
        // 默认疾病/专长标签（通用级，institution_id=0）
        $defaultDiseases = [
            '心血管疾病', '呼吸系统疾病', '消化系统疾病', '内分泌疾病',
            '神经系统疾病', '骨科疾病', '泌尿系统疾病', '皮肤科疾病',
            '眼科疾病', '耳鼻喉科疾病', '口腔疾病', '精神心理疾病',
        ];

        foreach ($defaultDiseases as $i => $name) {
            $exists = DB::table('app_cmspro_appointment_diseases')
                ->where('institution_id', 0)
                ->where('name', $name)
                ->exists();
            if (!$exists) {
                DB::table('app_cmspro_appointment_diseases')->insert([
                    'institution_id' => 0,
                    'name' => $name,
                    'sort' => $i,
                    'status' => 1,
                    'create_time' => now(),
                    'update_time' => now(),
                ]);
            }
        }
    }

    /**
     * 注册预约应用的来源渠道（资金）
     */
    protected function registerSourceChannels(): void
    {
        $financeChannels = [
            ['code' => 'cmspro.appointment.payment', 'name' => '预约挂号支付', 'app_id' => 'cmspro.appointment', 'description' => '预约挂号诊金支付'],
            ['code' => 'cmspro.appointment.refund', 'name' => '预约取消退款', 'app_id' => 'cmspro.appointment', 'description' => '预约取消退还诊金'],
        ];

        if (DB::getSchemaBuilder()->hasTable('app_finance_source_channels')) {
            foreach ($financeChannels as $channel) {
                if (!DB::table('app_finance_source_channels')->where('code', $channel['code'])->exists()) {
                    DB::table('app_finance_source_channels')->insert(array_merge($channel, [
                        'status' => 1,
                        'create_time' => now(),
                        'update_time' => now(),
                    ]));
                }
            }
        }
    }

    /**
     * 移除预约应用注册的来源渠道
     */
    protected function removeSourceChannels(): void
    {
        $financeCodes = ['cmspro.appointment.payment', 'cmspro.appointment.refund'];

        if (DB::getSchemaBuilder()->hasTable('app_finance_source_channels')) {
            DB::table('app_finance_source_channels')->whereIn('code', $financeCodes)->delete();
        }

        // 清理已注册的积分来源渠道和规则
        $pointsCodes = ['cmspro.appointment.create', 'cmspro.appointment.complete', 'cmspro.appointment.cancel', 'cmspro.appointment.no_show'];
        if (DB::getSchemaBuilder()->hasTable('app_points_source_channels')) {
            DB::table('app_points_source_channels')->whereIn('code', $pointsCodes)->delete();
        }
        if (DB::getSchemaBuilder()->hasTable('app_points_rules')) {
            DB::table('app_points_rules')->whereIn('event', $pointsCodes)->delete();
        }
    }

    protected function runMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach ($migrationFiles as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'up')) {
                try {
                    $migration->up();
                    DB::table('migrations')->insert([
                        'migration' => $migrationName,
                        'batch' => DB::table('migrations')->max('batch') + 1,
                    ]);
                } catch (\Throwable $e) {
                    Log::error('名医预约应用迁移执行失败', [
                        'app' => 'cmspro.appointment',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    protected function rollbackMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach (array_reverse($migrationFiles) as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (!DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'down')) {
                try {
                    $migration->down();
                    DB::table('migrations')->where('migration', $migrationName)->delete();
                } catch (\Throwable $e) {
                    Log::error('名医预约应用迁移回滚失败', [
                        'app' => 'cmspro.appointment',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }
}
