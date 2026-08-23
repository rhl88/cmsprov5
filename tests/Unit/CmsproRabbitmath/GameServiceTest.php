<?php

namespace Tests\Unit\CmsproRabbitmath;

use App\Apps\CmsproRabbitmath\Models\GameRecord;
use App\Apps\CmsproRabbitmath\Models\GameUser;
use App\Apps\CmsproRabbitmath\Models\WrongQuestion;
use App\Apps\CmsproRabbitmath\Models\DailyStat;
use App\Apps\CmsproRabbitmath\Services\GameService;
use App\Apps\CmsproRabbitmath\Services\QuestionService;

/**
 * GameService 单元测试 —— 核心闯关逻辑
 */
class GameServiceTest extends RabbitmathTestCase
{
    protected GameService $service;
    protected GameUser $gameUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createDefaultConfigs();
        $this->gameUser = $this->createGameUser(['user_id' => 1]);
        $this->service = new GameService(new QuestionService());
    }

    // ========== startRound ==========

    // T-GAME-01: 开始一轮闯关返回正确结构
    public function test_start_round_returns_valid_structure(): void
    {
        $result = $this->service->startRound($this->gameUser);

        $this->assertArrayHasKey('record_id', $result);
        $this->assertArrayHasKey('questions', $result);
        $this->assertArrayHasKey('time_limit', $result);
        $this->assertArrayHasKey('bank_level', $result);
        $this->assertArrayHasKey('bank_level_desc', $result);
        $this->assertArrayHasKey('consecutive_pass_rounds', $result);
        $this->assertCount(6, $result['questions']);
    }

    // T-GAME-02: startRound 创建闯关记录
    public function test_start_round_creates_record(): void
    {
        $this->service->startRound($this->gameUser);

        $this->assertEquals(1, GameRecord::count());
        $record = GameRecord::first();
        $this->assertEquals('normal', $record->round_type);
        $this->assertEquals(1, $record->bank_level);
        $this->assertEquals(10, $record->time_limit);
    }

    // ========== submitRound 全部正确 ==========

    // T-GAME-03: 全部答对通过闯关
    public function test_submit_round_all_correct_passes(): void
    {
        $result = $this->service->startRound($this->gameUser);
        $recordId = $result['record_id'];
        $questions = $result['questions'];

        // 所有题答对
        $answers = [];
        foreach ($questions as $q) {
            $answers[] = $q['answer'];
        }

        $submitResult = $this->service->submitRound(
            $this->gameUser, $recordId, $answers, 15
        );

        $this->assertTrue($submitResult['is_passed']);
        $this->assertEquals(6, $submitResult['correct_count']);
        $this->assertEquals(6, $submitResult['total_count']);
        $this->assertArrayHasKey('food_type', $submitResult);
        $this->assertArrayHasKey('rest_reminder', $submitResult);
    }

    // T-GAME-04: 全部答对连续轮次+1
    public function test_submit_round_all_correct_increments_consecutive(): void
    {
        $result = $this->service->startRound($this->gameUser);
        $answers = array_map(fn($q) => $q['answer'], $result['questions']);

        $this->service->submitRound($this->gameUser, $result['record_id'], $answers, 10);

        $this->gameUser->refresh();
        $this->assertEquals(1, $this->gameUser->consecutive_pass_rounds);
        $this->assertEquals(1, $this->gameUser->stage_pass_rounds);
    }

    // T-GAME-05: 全部答对获得食物（不含每日打卡奖励）
    public function test_submit_round_all_correct_gets_food(): void
    {
        // 预设今日已打卡，避免额外获得每日首次打卡奖励
        $this->gameUser->last_active_date = today()->format('Y-m-d');
        $this->gameUser->is_checked_today = 1;
        $this->gameUser->save();

        $result = $this->service->startRound($this->gameUser);
        $answers = array_map(fn($q) => $q['answer'], $result['questions']);

        $this->service->submitRound($this->gameUser, $result['record_id'], $answers, 10);

        $this->gameUser->refresh();
        $totalFood = $this->gameUser->food_carrot + $this->gameUser->food_milk;
        $this->assertEquals(1, $totalFood, '一轮达标应获得1份食物（不含打卡奖励）');
    }

    // ========== submitRound 有错题 ==========

    // T-GAME-06: 有答错时闯关不通过
    public function test_submit_round_with_wrong_answers_fails(): void
    {
        $result = $this->service->startRound($this->gameUser);
        $answers = [999, 999, 999, 999, 999, 999]; // 全部错

        $submitResult = $this->service->submitRound(
            $this->gameUser, $result['record_id'], $answers, 15
        );

        $this->assertFalse($submitResult['is_passed']);
        $this->assertEquals(0, $submitResult['correct_count']);
    }

    // T-GAME-07: 答错记录到错题本
    public function test_submit_round_records_wrong_questions(): void
    {
        $result = $this->service->startRound($this->gameUser);
        $answers = [999, 999, 999, 999, 999, 999];

        $this->service->submitRound($this->gameUser, $result['record_id'], $answers, 15);

        $this->assertEquals(6, WrongQuestion::count());
        $wrong = WrongQuestion::first();
        $this->assertEquals(1, $wrong->user_id);
        $this->assertEquals(0, $wrong->is_mastered);
        $this->assertEquals(999, $wrong->user_answer);
    }

    // T-GAME-08: 同一错题重复出错次数累加
    public function test_submit_round_same_wrong_question_increments(): void
    {
        // 使用 mock QuestionService 返回固定题目，确保两次都答错同一题
        $questionService = $this->createMock(QuestionService::class);
        $fixedQuestions = [
            ['expression' => '1 + 1', 'answer' => 2, 'num1' => 1, 'num2' => 1, 'operator' => '+'],
            ['expression' => '2 + 3', 'answer' => 5, 'num1' => 2, 'num2' => 3, 'operator' => '+'],
            ['expression' => '5 - 2', 'answer' => 3, 'num1' => 5, 'num2' => 2, 'operator' => '-'],
            ['expression' => '10 - 4', 'answer' => 6, 'num1' => 10, 'num2' => 4, 'operator' => '-'],
            ['expression' => '3 + 7', 'answer' => 10, 'num1' => 3, 'num2' => 7, 'operator' => '+'],
            ['expression' => '8 - 3', 'answer' => 5, 'num1' => 8, 'num2' => 3, 'operator' => '-'],
        ];
        $questionService->method('generateRound')->willReturn($fixedQuestions);
        $service = new GameService($questionService);

        // 复用 setUp 创建的 $this->gameUser（user_id=1）
        // 第一轮，第一题答错
        $result = $service->startRound($this->gameUser);
        $answers = [999, 5, 3, 6, 10, 5];
        $service->submitRound($this->gameUser, $result['record_id'], $answers, 10);

        // 第二轮，第一题还是答错
        $result2 = $service->startRound($this->gameUser);
        $answers2 = [999, 5, 3, 6, 10, 5];
        $service->submitRound($this->gameUser, $result2['record_id'], $answers2, 10);

        // 验证同一错题（1+1）的 occurrence_count 累加到2
        $wrongRecord = WrongQuestion::where('question_text', '1 + 1')->first();
        $this->assertNotNull($wrongRecord);
        $this->assertGreaterThanOrEqual(2, $wrongRecord->occurrence_count);
    }

    // ========== 达标后错误 ==========

    // T-GAME-09: 未达标时可补救
    public function test_fail_round_can_remedy(): void
    {
        $result = $this->service->startRound($this->gameUser);
        $answers = [999, 999, 999, 999, 999, 999];

        $submitResult = $this->service->submitRound(
            $this->gameUser, $result['record_id'], $answers, 15
        );

        $this->assertFalse($submitResult['is_passed']);
        $this->assertArrayHasKey('can_remedy', $submitResult);
        $this->assertTrue($submitResult['can_remedy']);
        $this->assertEquals(2, $submitResult['remedy_remaining']);
    }

    // ========== 每日首次打卡 ==========

    // T-GAME-10: 每日首次达标额外奖励食物
    public function test_first_daily_pass_gets_checkin_bonus(): void
    {
        $this->gameUser->last_active_date = today()->format('Y-m-d');
        $this->gameUser->is_checked_today = 0;
        $this->gameUser->save();

        $result = $this->service->startRound($this->gameUser);
        $answers = array_map(fn($q) => $q['answer'], $result['questions']);

        $submitResult = $this->service->submitRound(
            $this->gameUser, $result['record_id'], $answers, 10
        );

        $this->assertNotNull($submitResult['check_in_bonus']);
        $this->assertContains($submitResult['check_in_bonus'], ['carrot', 'milk']);

        $this->gameUser->refresh();
        $this->assertEquals(1, $this->gameUser->is_checked_today);
    }

    // T-GAME-11: 第二次达标不再有打卡奖励
    public function test_second_daily_pass_no_checkin_bonus(): void
    {
        $this->gameUser->last_active_date = today()->format('Y-m-d');
        $this->gameUser->is_checked_today = 0;
        $this->gameUser->save();

        // 第一轮达标
        $result1 = $this->service->startRound($this->gameUser);
        $answers1 = array_map(fn($q) => $q['answer'], $result1['questions']);
        $submit1 = $this->service->submitRound($this->gameUser, $result1['record_id'], $answers1, 10);
        $this->assertNotNull($submit1['check_in_bonus']);

        // 第二轮达标
        $this->gameUser->refresh();
        $result2 = $this->service->startRound($this->gameUser);
        $answers2 = array_map(fn($q) => $q['answer'], $result2['questions']);
        $submit2 = $this->service->submitRound($this->gameUser, $result2['record_id'], $answers2, 10);
        $this->assertNull($submit2['check_in_bonus']);
    }

    // ========== 升级测试 ==========

    // T-GAME-12: 连续10轮达标时限缩短1秒
    public function test_consecutive_10_passes_reduces_time_limit(): void
    {
        $this->gameUser->consecutive_pass_rounds = 9;
        $this->gameUser->save();

        $result = $this->service->startRound($this->gameUser);
        $answers = array_map(fn($q) => $q['answer'], $result['questions']);

        $submitResult = $this->service->submitRound(
            $this->gameUser, $result['record_id'], $answers, 10
        );

        $this->assertArrayHasKey('upgrade', $submitResult);
        $this->assertNotNull($submitResult['upgrade']);
        $this->assertEquals('time_limit_upgrade', $submitResult['upgrade']['type']);

        $this->gameUser->refresh();
        $this->assertEquals(9, $this->gameUser->current_time_limit);
        $this->assertEquals(0, $this->gameUser->consecutive_pass_rounds);
    }

    // T-GAME-13: 连续6轮达标触发里程碑提示
    public function test_consecutive_6_passes_triggers_milestone(): void
    {
        $this->gameUser->consecutive_pass_rounds = 5;
        $this->gameUser->save();

        $result = $this->service->startRound($this->gameUser);
        $answers = array_map(fn($q) => $q['answer'], $result['questions']);

        $submitResult = $this->service->submitRound(
            $this->gameUser, $result['record_id'], $answers, 10
        );

        $this->assertArrayHasKey('milestone', $submitResult);
        $this->assertEquals('halfway', $submitResult['milestone']['type']);
    }

    // T-GAME-14: 连续3轮达标触发激励提示
    public function test_consecutive_3_passes_triggers_encourage(): void
    {
        $this->gameUser->consecutive_pass_rounds = 2;
        $this->gameUser->save();

        $result = $this->service->startRound($this->gameUser);
        $answers = array_map(fn($q) => $q['answer'], $result['questions']);

        $submitResult = $this->service->submitRound(
            $this->gameUser, $result['record_id'], $answers, 10
        );

        $this->assertArrayHasKey('milestone', $submitResult);
        $this->assertEquals('encourage', $submitResult['milestone']['type']);
    }

    // T-GAME-15: 时限降至最低后升级题库
    public function test_min_time_limit_triggers_bank_upgrade(): void
    {
        $this->gameUser->current_time_limit = 3;
        $this->gameUser->consecutive_pass_rounds = 10;
        $this->gameUser->save();

        $result = $this->service->startRound($this->gameUser);
        $answers = array_map(fn($q) => $q['answer'], $result['questions']);

        $submitResult = $this->service->submitRound(
            $this->gameUser, $result['record_id'], $answers, 10
        );

        $this->assertNotNull($submitResult['upgrade']);
        $this->assertEquals('bank_level_upgrade', $submitResult['upgrade']['type']);

        $this->gameUser->refresh();
        $this->assertEquals(2, $this->gameUser->current_bank_level);
        $this->assertEquals(10, $this->gameUser->current_time_limit);
    }

    // ========== 每日统计 ==========

    // T-GAME-16: submitRound 更新每日统计
    public function test_submit_round_updates_daily_stat(): void
    {
        $result = $this->service->startRound($this->gameUser);
        $answers = array_map(fn($q) => $q['answer'], $result['questions']);

        $this->service->submitRound($this->gameUser, $result['record_id'], $answers, 10);

        $stat = DailyStat::where('user_id', 1)->where('stat_date', today())->first();
        $this->assertNotNull($stat);
        $this->assertEquals(1, $stat->rounds_played);
        $this->assertEquals(1, $stat->rounds_passed);
        $this->assertEquals(6, $stat->correct_count);
        $this->assertEquals(6, $stat->total_count);
    }

    // ========== 休息提醒 ==========

    // T-GAME-17: 第5轮达标触发休息提醒
    public function test_rest_reminder_at_5_rounds(): void
    {
        // 创建4条已达标统计（模拟今日已达标4轮，加上当前轮共5轮触发提醒）
        $stat = \App\Apps\CmsproRabbitmath\Models\DailyStat::create([
            'user_id' => 1,
            'stat_date' => today(),
            'rounds_played' => 4,
            'rounds_passed' => 4,
            'correct_count' => 24,
            'total_count' => 24,
            'avg_duration' => 2.5,
        ]);

        $result = $this->service->startRound($this->gameUser);
        $answers = array_map(fn($q) => $q['answer'], $result['questions']);
        $submitResult = $this->service->submitRound(
            $this->gameUser, $result['record_id'], $answers, 10
        );

        $this->assertTrue($submitResult['rest_reminder']);
    }

    // T-GAME-18: 第3轮不触发休息提醒
    public function test_no_rest_reminder_at_3_rounds(): void
    {
        \App\Apps\CmsproRabbitmath\Models\DailyStat::create([
            'user_id' => 1,
            'stat_date' => today(),
            'rounds_played' => 3,
            'rounds_passed' => 3,
            'correct_count' => 18,
            'total_count' => 18,
            'avg_duration' => 2.5,
        ]);

        $result = $this->service->startRound($this->gameUser);
        $answers = array_map(fn($q) => $q['answer'], $result['questions']);
        $submitResult = $this->service->submitRound(
            $this->gameUser, $result['record_id'], $answers, 10
        );

        $this->assertFalse($submitResult['rest_reminder']);
    }

    // ========== 补救关 ==========

    // T-GAME-19: 补救关成功保留连续轮次
    public function test_remedy_success_preserves_consecutive(): void
    {
        $this->gameUser->consecutive_pass_rounds = 5;
        $this->gameUser->save();

        $remedyResult = $this->service->startRemedy($this->gameUser);
        $questions = $remedyResult['questions'];
        $answers = [];
        foreach ($questions as $q) {
            $answers[] = $q['answer'];
        }

        $submitResult = $this->service->submitRemedy(
            $this->gameUser, $remedyResult['record_id'], $answers, 10
        );

        $this->assertTrue($submitResult['is_passed']);
        $this->gameUser->refresh();
        $this->assertEquals(5, $this->gameUser->consecutive_pass_rounds, '补救成功应保留连续轮次');
    }

    // T-GAME-20: 补救关成功不发放食物
    public function test_remedy_success_no_food(): void
    {
        $this->gameUser->food_carrot = 0;
        $this->gameUser->food_milk = 0;
        $this->gameUser->save();

        $remedyResult = $this->service->startRemedy($this->gameUser);
        $answers = array_map(fn($q) => $q['answer'], $remedyResult['questions']);

        $this->service->submitRemedy($this->gameUser, $remedyResult['record_id'], $answers, 10);

        $this->gameUser->refresh();
        $this->assertEquals(0, $this->gameUser->food_carrot);
        $this->assertEquals(0, $this->gameUser->food_milk);
        $this->assertNull($remedyResult['food_type'] ?? null);
    }

    // T-GAME-21: 补救关失败连续轮次清零
    public function test_remedy_fail_resets_consecutive(): void
    {
        $this->gameUser->consecutive_pass_rounds = 5;
        $this->gameUser->save();

        $remedyResult = $this->service->startRemedy($this->gameUser);
        $answers = [999, 999, 999];

        $submitResult = $this->service->submitRemedy(
            $this->gameUser, $remedyResult['record_id'], $answers, 10
        );

        $this->assertFalse($submitResult['is_passed']);
        $this->gameUser->refresh();
        $this->assertEquals(0, $this->gameUser->consecutive_pass_rounds);
    }

    // T-GAME-22: 补救关用完每日次数后不能再使用
    public function test_remedy_exhausted_daily_limit(): void
    {
        $this->gameUser->today_remedy_count = 2;
        $this->gameUser->save();

        $result = $this->service->startRemedy($this->gameUser);

        $this->assertArrayHasKey('error', $result);
        $this->assertEquals('今日补救次数已用完', $result['error']);
    }

    // T-GAME-23: 补救关错题记录到错题本
    public function test_remedy_records_wrong_questions(): void
    {
        $remedyResult = $this->service->startRemedy($this->gameUser);
        $answers = [999, 999, 999]; // 全答错

        $this->service->submitRemedy($this->gameUser, $remedyResult['record_id'], $answers, 10);

        $this->assertEquals(3, WrongQuestion::count(), '补救关答错的题应记录到错题本');
    }

    // ========== 升级时 stuck_days 归零 ==========

    // T-GAME-24: 时限升级后 stuck_days 归零
    public function test_time_limit_upgrade_resets_stuck_days(): void
    {
        $this->gameUser->consecutive_pass_rounds = 9;
        $this->gameUser->stuck_days = 10;
        $this->gameUser->save();

        $result = $this->service->startRound($this->gameUser);
        $answers = array_map(fn($q) => $q['answer'], $result['questions']);
        $this->service->submitRound($this->gameUser, $result['record_id'], $answers, 10);

        $this->gameUser->refresh();
        $this->assertEquals(0, $this->gameUser->stuck_days, '升级后卡壳天数应归零');
        $this->assertEquals(9, $this->gameUser->current_time_limit);
    }
}
