<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskLog;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TaskController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $today = Carbon::now('Asia/Karachi')->toDateString();
        $isPlanExpired = false;

        $eligibility = $user->getTaskEligibilityStatus();
        $activeSub = $user->activePackage;

        $completedTodayCount = TaskLog::where('user_id', $user->id)
            ->where('completed_date', $today)
            ->count();

        $dailyLimit = $user->effective_daily_task_limit;
        $remainingTasks = max(0, $dailyLimit - $completedTodayCount);

        $isFirstTaskBonus = $user->isEligibleForJoiningBonus();

        if ($isFirstTaskBonus) {
            $rewardPerTask = 5.00;
            $joiningBonusAmount = 50.00;
        } else {
            $level = $user->referral_level ?? 0;
            $packageReward = optional(optional($user->activePackage)->package)->reward_per_task ?? 7.00;
            $dailyTarget = (float) Setting::get("ad_reward_level_{$level}", $packageReward);
            $rewardPerTask = round($dailyTarget / max(1, (int) $dailyLimit), 2);
            $joiningBonusAmount = 0.00;
        }

        $completedTaskIds = TaskLog::where('user_id', $user->id)
            ->where('completed_date', $today)
            ->pluck('task_id')
            ->toArray();

        $tasks = Task::where('is_active', true)->get();

        return view('tasks.index', compact(
            'tasks',
            'eligibility',
            'activeSub',
            'completedTodayCount',
            'dailyLimit',
            'rewardPerTask',
            'remainingTasks',
            'completedTaskIds',
            'isPlanExpired',
            'isFirstTaskBonus',
            'joiningBonusAmount'
        ));
    }

    /**
     * Play button click completes task immediately and credits balance (no 15s timer or Claim button).
     */
    public function start(Request $request, Task $task)
    {
        $user = auth()->user();
        $today = Carbon::now('Asia/Karachi')->toDateString();

        $result = $this->processTaskCompletion($user, $task, $today);

        if (!$result['ok']) {
            return response()->json([
                'status'  => 'error',
                'message' => $result['message'],
            ], $result['code']);
        }

        return response()->json([
            'status'          => 'completed',
            'message'         => $result['message'],
            'completed_today' => $result['completed_today'],
            'daily_limit'     => $result['daily_limit'],
        ]);
    }

    /**
     * Fallback route (if legacy complete route is called).
     */
    public function complete(Request $request, Task $task)
    {
        $user = auth()->user();
        $today = Carbon::now('Asia/Karachi')->toDateString();

        $result = $this->processTaskCompletion($user, $task, $today);

        if (!$result['ok']) {
            return redirect()->route('tasks.index')->with('error', $result['message']);
        }

        return redirect()->route('tasks.index')->with('success', $result['message']);
    }

    /**
     * Atomic task completion + wallet credit with row lock to prevent duplicate earnings.
     */
    private function processTaskCompletion(User $user, Task $task, string $today): array
    {
        if (!$user->hasPurchasedPlan()) {
            return ['ok' => false, 'code' => 403, 'message' => 'Please activate a plan first.'];
        }

        $eligibility = $user->getTaskEligibilityStatus();
        if (!$eligibility['unlocked']) {
            return ['ok' => false, 'code' => 403, 'message' => $eligibility['reason']];
        }

        return DB::transaction(function () use ($user, $task, $today) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
            $wallet = $lockedUser->wallet()->lockForUpdate()->first();

            if (!$wallet) {
                $wallet = $lockedUser->wallet()->create([
                    'main_balance'         => 0.00,
                    'rewards_balance'      => 0.00,
                    'task_earnings'        => 0.00,
                    'referral_earnings'    => 0.00,
                    'staff_earnings'       => 0.00,
                    'withdrawable_balance' => 0.00,
                ]);
            }

            $dailyLimit = max(1, (int) $lockedUser->effective_daily_task_limit);

            $completedTodayCount = TaskLog::where('user_id', $lockedUser->id)
                ->where('completed_date', $today)
                ->count();

            if ($completedTodayCount >= $dailyLimit) {
                return ['ok' => false, 'code' => 403, 'message' => 'You have reached your daily task limit for today.'];
            }

            $alreadyCompleted = TaskLog::where('user_id', $lockedUser->id)
                ->where('task_id', $task->id)
                ->where('completed_date', $today)
                ->exists();

            if ($alreadyCompleted) {
                return ['ok' => false, 'code' => 409, 'message' => 'This task is already completed today.'];
            }

            $userPackageId = optional($lockedUser->activePackage)->id;
            $hasAnyPreviousTask = TaskLog::where('user_id', $lockedUser->id)->exists();
            $isFirstTaskWithBonus = (bool) $lockedUser->joining_bonus_eligible
                && !(bool) $lockedUser->joining_bonus_claimed
                && !$hasAnyPreviousTask;

            if ($isFirstTaskWithBonus) {
                $joiningBonus = 50.00;
                $firstTaskReward = 5.00;
                $totalCredit = $joiningBonus + $firstTaskReward;

                $wallet->main_balance += $totalCredit;
                $wallet->withdrawable_balance += $totalCredit;
                $wallet->rewards_balance += $joiningBonus;
                $wallet->referral_earnings += $joiningBonus;
                $wallet->task_earnings += $firstTaskReward;
                $wallet->save();

                $lockedUser->joining_bonus_claimed = true;
                $lockedUser->save();

                TaskLog::create([
                    'user_id'         => $lockedUser->id,
                    'task_id'         => $task->id,
                    'user_package_id' => $userPackageId,
                    'reward_earned'   => $firstTaskReward,
                    'completed_date'  => $today,
                ]);

                Transaction::create([
                    'user_id'     => $lockedUser->id,
                    'type'        => 'referral_bonus',
                    'amount'      => $joiningBonus,
                    'description' => 'One-time New User Joining Bonus credited on first task claim',
                ]);

                Transaction::create([
                    'user_id'     => $lockedUser->id,
                    'type'        => 'task_reward',
                    'amount'      => $firstTaskReward,
                    'description' => "First task completed: {$task->title}",
                ]);

                return [
                    'ok'              => true,
                    'code'            => 200,
                    'message'         => 'Task completed! Earning added to your balance.',
                    'completed_today' => $completedTodayCount + 1,
                    'daily_limit'     => $dailyLimit,
                ];
            }

            $level = $lockedUser->referral_level ?? 0;
            $packageReward = optional(optional($lockedUser->activePackage)->package)->reward_per_task ?? 7.00;
            $dailyTarget = (float) Setting::get("ad_reward_level_{$level}", $packageReward);

            // Split the whole-day earning across today's task limit; last task gets the exact remainder
            if (($completedTodayCount + 1) >= $dailyLimit) {
                $earnedToday = (float) TaskLog::where('user_id', $lockedUser->id)
                    ->where('completed_date', $today)
                    ->sum('reward_earned');
                $rewardAmount = max(0, round($dailyTarget - $earnedToday, 2));
            } else {
                $rewardAmount = round($dailyTarget / $dailyLimit, 2);
            }

            $wallet->main_balance += $rewardAmount;
            $wallet->withdrawable_balance += $rewardAmount;
            $wallet->task_earnings += $rewardAmount;
            $wallet->save();

            TaskLog::create([
                'user_id'         => $lockedUser->id,
                'task_id'         => $task->id,
                'user_package_id' => $userPackageId,
                'reward_earned'   => $rewardAmount,
                'completed_date'  => $today,
            ]);

            Transaction::create([
                'user_id'     => $lockedUser->id,
                'type'        => 'task_reward',
                'amount'      => $rewardAmount,
                'description' => "Completed task: {$task->title} (Level {$level} daily rate: Rs. {$dailyTarget})",
            ]);

            return [
                'ok'              => true,
                'code'            => 200,
                'message'         => 'Task completed! Earning added to your balance.',
                'completed_today' => $completedTodayCount + 1,
                'daily_limit'     => $dailyLimit,
            ];
        });
    }
}
