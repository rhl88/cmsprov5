<?php

namespace Tests\Unit\CmsproRabbitmath;

use App\Apps\CmsproRabbitmath\Services\QuestionService;

/**
 * QuestionService 单元测试
 */
class QuestionServiceTest extends RabbitmathTestCase
{
    protected QuestionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new QuestionService();
    }

    // ========== generateQuestion ==========

    // T-Q-01: 生成20以内加法题，结果不超过20
    public function test_generate_question_bank1_result_within_20(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $q = $this->service->generateQuestion(1);
            $this->assertLessThanOrEqual(20, $q['answer'], '20以内题库答案应≤20');
            $this->assertGreaterThanOrEqual(1, $q['answer'], '答案应≥1');
            $this->assertContains($q['operator'], ['+', '-']);
            $this->assertStringMatchesFormat('%d %s %d', $q['expression']);
        }
    }

    // T-Q-02: 生成50以内加法题，结果不超过50
    public function test_generate_question_bank2_result_within_50(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $q = $this->service->generateQuestion(2);
            $this->assertLessThanOrEqual(50, $q['answer']);
            $this->assertGreaterThanOrEqual(1, $q['answer']);
        }
    }

    // T-Q-03: 生成100以内加法题，结果不超过100
    public function test_generate_question_bank3_result_within_100(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $q = $this->service->generateQuestion(3);
            $this->assertLessThanOrEqual(100, $q['answer']);
            $this->assertGreaterThanOrEqual(1, $q['answer']);
        }
    }

    // T-Q-04: 20以内减法结果为正数
    public function test_generate_question_bank1_subtraction_positive(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $q = $this->service->generateQuestion(1);
            if ($q['operator'] === '-') {
                $this->assertGreaterThan(0, $q['answer'], '减法结果应为正数');
                $this->assertGreaterThan($q['num2'], $q['num1'], '被减数应大于减数');
            }
        }
    }

    // T-Q-05: 100以内等级强制进位/退位
    public function test_generate_question_bank3_requires_carry_borrow(): void
    {
        $foundCarry = false;
        $foundBorrow = false;

        for ($i = 0; $i < 100; $i++) {
            $q = $this->service->generateQuestion(3);
            if ($q['operator'] === '+') {
                $carry = ($q['num1'] % 10) + ($q['num2'] % 10) >= 10;
                if ($carry) $foundCarry = true;
            } else {
                $borrow = ($q['num1'] % 10) < ($q['num2'] % 10);
                if ($borrow) $foundBorrow = true;
            }
            if ($foundCarry && $foundBorrow) break;
        }

        $this->assertTrue($foundCarry, '100以内题库应产出有进位加法题');
        $this->assertTrue($foundBorrow, '100以内题库应产出有退位减法题');
    }

    // ========== generateRound ==========

    // T-Q-06: generateRound 返回指定数量题目
    public function test_generate_round_count(): void
    {
        $questions = $this->service->generateRound(1, 6);
        $this->assertCount(6, $questions);

        $questions = $this->service->generateRound(2, 3);
        $this->assertCount(3, $questions);
    }

    // T-Q-07: generateRound 题目不重复
    public function test_generate_round_no_duplicates(): void
    {
        $questions = $this->service->generateRound(1, 6);
        $expressions = array_column($questions, 'expression');
        $this->assertCount(6, array_unique($expressions), '一轮题目不应有重复');
    }

    // T-Q-08: generateRound 每题结构完整
    public function test_generate_round_question_structure(): void
    {
        $questions = $this->service->generateRound(1, 6);
        foreach ($questions as $q) {
            $this->assertArrayHasKey('expression', $q);
            $this->assertArrayHasKey('answer', $q);
            $this->assertArrayHasKey('num1', $q);
            $this->assertArrayHasKey('num2', $q);
            $this->assertArrayHasKey('operator', $q);
            $this->assertIsInt($q['answer']);
            $this->assertIsInt($q['num1']);
            $this->assertIsInt($q['num2']);
        }
    }

    // ========== generateRemedyRound ==========

    // T-Q-09: 补救关生成3题
    public function test_generate_remedy_round(): void
    {
        $questions = $this->service->generateRemedyRound(1, 3);
        $this->assertCount(3, $questions);
    }

    // ========== generateReviewRound ==========

    // T-Q-10: 复习关生成5题
    public function test_generate_review_round(): void
    {
        $questions = $this->service->generateReviewRound(2, 8, 5);
        $this->assertCount(5, $questions);
    }

    // ========== 边界测试 ==========

    // T-Q-11: 大量题目生成不抛出异常
    public function test_generate_large_round_no_exception(): void
    {
        for ($bank = 1; $bank <= 3; $bank++) {
            $questions = $this->service->generateRound($bank, 6);
            $this->assertCount(6, $questions);

            // 验证所有答案正确
            foreach ($questions as $q) {
                $expected = $q['operator'] === '+'
                    ? $q['num1'] + $q['num2']
                    : $q['num1'] - $q['num2'];
                $this->assertEquals($expected, $q['answer']);
            }
        }
    }

    // T-Q-12: 答案数学正确性
    public function test_generate_question_answer_correctness(): void
    {
        for ($i = 0; $i < 100; $i++) {
            $q = $this->service->generateQuestion(1);
            $expected = $q['operator'] === '+'
                ? $q['num1'] + $q['num2']
                : $q['num1'] - $q['num2'];
            $this->assertEquals($expected, $q['answer'], "题目 {$q['expression']} 答案应是 $expected");
        }
    }
}
