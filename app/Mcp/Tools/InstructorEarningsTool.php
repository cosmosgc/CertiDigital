<?php

namespace App\Mcp\Tools;

use App\Models\CourseClassAttendance;
use App\Models\Instructor;
use App\Models\InstructorPayment;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Carbon;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Calculates instructor earnings for a month (YYYY-MM) from attendances x contract rate, AND compares against recorded payments. IMPORTANT: "earnings" is what was worked, "paid_amount" is what was actually paid (InstructorPayment). "pending" = earnings - paid. Never claim someone was fully paid unless pending <= 0 AND a payment record exists. Always report earned, paid, pending and payment status.')]
#[IsReadOnly]
#[IsIdempotent]
class InstructorEarningsTool extends Tool
{
    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();
        if (! $user) {
            return true;
        }

        return method_exists($user, 'hasRole') ? $user->hasRole('admin') : true;
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate(
            [
                'month' => 'required|date_format:Y-m',
                'instructor_id' => 'nullable|integer|exists:instructors,id',
            ],
            ['month.date_format' => 'Month must be YYYY-MM, e.g. 2026-10.']
        );

        $monthStart = Carbon::createFromFormat('Y-m', $validated['month'])->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $attendances = CourseClassAttendance::with(['courseClass.instructor.contracts', 'courseClass.course'])
            ->whereBetween('attendance_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get();

        if (! empty($validated['instructor_id'])) {
            $attendances = $attendances->filter(
                fn ($a) => $a->courseClass?->instructor_id == $validated['instructor_id']
            );
        }

        $grouped = $attendances->groupBy(fn ($a) => $a->courseClass?->instructor_id ?? 0);
        $rows = [];

        // Recorded payments for the month, keyed by instructor.
        $payments = InstructorPayment::whereBetween('reference_month', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get()
            ->keyBy('instructor_id');

        foreach ($grouped as $instructorId => $items) {
            $instructor = Instructor::find($instructorId);

            // Group by course: contracts are per-course (course_id match) with
            // NULL course_id as fallback — same logic as FinancialReportController.
            $byCourse = $items->groupBy(fn ($a) => $a->courseClass?->course_id ?? 0);
            $hours = (float) $items->sum('duration_hours');
            $sessions = $items->count();
            $earnings = 0.0;
            $breakdown = [];

            foreach ($byCourse as $courseId => $courseItems) {
                $cHours = (float) $courseItems->sum('duration_hours');
                $cSessions = $courseItems->count();
                $contract = $instructor?->contracts->first(function ($c) use ($monthStart, $monthEnd, $courseId) {
                    if (! $c->active) {
                        return false;
                    }
                    if ($courseId && $c->course_id && (int) $c->course_id !== (int) $courseId) {
                        return false;
                    }

                    return $c->starts_at && $c->starts_at->lte($monthEnd)
                        && (! $c->ends_at || $c->ends_at->gte($monthStart));
                });

                $cEarnings = 0.0;
                $contractNote = null;
                if ($contract) {
                    if ($contract->payment_type === 'hourly') {
                        $cEarnings = $cHours * (float) $contract->hourly_rate;
                    } elseif ($contract->payment_type === 'monthly_fixed' && $cSessions > 0) {
                        $cEarnings = (float) $contract->monthly_amount;
                    }
                } else {
                    $contractNote = 'NO active contract for this course/month: these hours earn R$ 0. Flag to admin.';
                }
                $earnings += $cEarnings;
                $breakdown[] = [
                    'course_id' => $courseId,
                    'course' => $courseItems->first()?->courseClass?->course?->title,
                    'hours' => $cHours,
                    'sessions' => $cSessions,
                    'payment_type' => $contract?->payment_type,
                    'contract_id' => $contract?->id,
                    'rate' => $contract?->payment_type === 'hourly'
                        ? (float) $contract->hourly_rate
                        : (float) $contract?->monthly_amount,
                    'earnings' => round($cEarnings, 2),
                    'warning' => $contractNote,
                ];
            }

            $payment = $payments->get($instructorId);
            $paidAmount = $payment ? (float) $payment->amount : 0.0;
            $pending = round($earnings - $paidAmount, 2);
            $isPaid = $payment && $payment->paid_at !== null;
            if (! $payment) {
                $status = 'no_payment_record';
            } elseif ($isPaid && $pending <= 0.005) {
                $status = 'paid_in_full';
            } elseif ($isPaid) {
                $status = 'paid_partial'; // a payment was posted but less than earned
            } else {
                $status = 'recorded_unpaid'; // amount recorded but paid_at is null
            }

            $rows[] = [
                'instructor_id' => $instructorId,
                'instructor' => $instructor?->full_name,
                'hours' => $hours,
                'sessions' => $sessions,
                'earned' => round($earnings, 2),
                'earnings' => round($earnings, 2), // alias for backwards compat
                'paid_amount' => round($paidAmount, 2),
                'pending' => $pending,
                'payment_status' => $status,
                'paid_at' => $payment?->paid_at?->toDateTimeString(),
                'by_course' => $breakdown,
            ];
        }

        $totalEarned = round(array_sum(array_column($rows, 'earned')), 2);
        $totalPaid = round(array_sum(array_column($rows, 'paid_amount')), 2);

        return Response::structured([
            'month' => $validated['month'],
            'total_earned' => $totalEarned,
            'total_earnings' => $totalEarned, // alias for backwards compat
            'total_paid' => $totalPaid,
            'total_pending' => round($totalEarned - $totalPaid, 2),
            'rows' => $rows,
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'month' => $schema->string()->description('Month YYYY-MM, e.g. 2026-10.')->required(),
            'instructor_id' => $schema->integer()->description('Optional instructor ID filter.'),
        ];
    }
}
