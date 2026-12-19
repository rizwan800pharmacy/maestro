<?php
namespace Tests\Unit;
use App\Models\Department;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;
class MaestroScheduleTest extends TestCase {
 public function test_twenty_four_hours_and_regular_hours_use_department_timezone():void {
  $d=new Department(['timezone'=>'Asia/Dubai','working_hours'=>['mon'=>[['start'=>'00:00','end'=>'00:00']],'tue'=>[['start'=>'09:00','end'=>'18:00']]]]);
  $this->assertTrue($d->isOpenAt(CarbonImmutable::parse('2026-12-14 23:59:00','Asia/Dubai')));
  $this->assertFalse($d->isOpenAt(CarbonImmutable::parse('2026-12-15 08:59:00','Asia/Dubai')));
  $this->assertTrue($d->isOpenAt(CarbonImmutable::parse('2026-12-15 05:00:00','UTC')));
  $this->assertFalse($d->isOpenAt(CarbonImmutable::parse('2026-12-15 18:00:00','Asia/Dubai')));
 }
 public function test_overnight_window_and_date_overrides_are_respected():void {
  $d=new Department(['timezone'=>'Asia/Dubai','working_hours'=>['mon'=>[['start'=>'22:00','end'=>'06:00']]],'date_overrides'=>['2026-12-22'=>[],'2026-12-23'=>[['start'=>'10:00','end'=>'12:00']]]]);
  $this->assertTrue($d->isOpenAt(CarbonImmutable::parse('2026-12-15 02:00:00','Asia/Dubai')));
  $this->assertFalse($d->isOpenAt(CarbonImmutable::parse('2026-12-15 07:00:00','Asia/Dubai')));
  $this->assertFalse($d->isOpenAt(CarbonImmutable::parse('2026-12-22 02:00:00','Asia/Dubai')));
  $this->assertTrue($d->isOpenAt(CarbonImmutable::parse('2026-12-23 11:00:00','Asia/Dubai')));
  $this->assertFalse($d->isOpenAt(CarbonImmutable::parse('2026-12-23 13:00:00','Asia/Dubai')));
 }
}
