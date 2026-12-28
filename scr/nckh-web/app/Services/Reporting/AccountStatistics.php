<?php

namespace App\Services\Reporting;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AccountStatistics
{
    public function query(array $filters): Builder
    {
        return User::query()->select(['id', 'name', 'email', 'role', 'is_active', 'email_verified_at',
            'approved_at', 'created_at', 'account_status_changed_at', 'account_status_changed_by_user_id'])
            ->when(isset($filters['q']), fn ($query) => $query->where(fn ($match) => $match
                ->where('name', 'like', '%'.$filters['q'].'%')->orWhere('email', 'like', '%'.$filters['q'].'%')))
            ->when(isset($filters['email']), fn ($query) => $query->where('email', 'like', '%'.$filters['email'].'%'))
            ->when(isset($filters['role']), fn ($query) => $query->where('role', $filters['role']))
            ->when(isset($filters['activity']), fn ($query) => $query->where('is_active', $filters['activity'] === 'active'))
            ->when(isset($filters['verification']), fn ($query) => $query->whereNull('email_verified_at', not: $filters['verification'] === 'verified'))
            ->when(isset($filters['approval']), fn ($query) => $query->where('role', UserRole::Lecturer->value)
                ->whereNull('approved_at', not: $filters['approval'] === 'approved'));
    }

    public function metrics(Builder $query): array
    {
        $groups = (clone $query)->select(['role', 'is_active'])->selectRaw(
            'CASE WHEN email_verified_at IS NULL THEN 0 ELSE 1 END as verified, '
            .'CASE WHEN approved_at IS NULL THEN 0 ELSE 1 END as approved, COUNT(*) as total'
        )->groupBy('role', 'is_active', 'verified', 'approved')->toBase()->get();
        $lecturers = $groups->where('role', UserRole::Lecturer->value);

        return ['Tổng tài khoản' => $groups->sum('total')] + collect(UserRole::cases())->mapWithKeys(
            fn (UserRole $role) => [$role->label() => $groups->where('role', $role->value)->sum('total')],
        )->all() + [
            'Đang hoạt động' => $groups->where('is_active', true)->sum('total'),
            'Đã khóa' => $groups->where('is_active', false)->sum('total'),
            'Chưa xác minh email' => $groups->where('verified', 0)->sum('total'),
            'Giảng viên chờ xác nhận' => $lecturers->where('verified', 1)->where('approved', 0)->sum('total'),
            'Giảng viên đã xác nhận' => $lecturers->where('approved', 1)->sum('total'),
        ];
    }

    public function exportRows(Builder $query): iterable
    {
        $index = 0;
        foreach ($query->lazyByIdDesc(200) as $user) {
            yield [++$index, $user->name, $user->email, $user->role?->label() ?? 'Chưa cấp vai trò',
                $user->isLocked() ? 'Đã khóa' : 'Đang hoạt động',
                $user->email_verified_at ? 'Đã xác minh' : 'Chưa xác minh',
                $user->role !== UserRole::Lecturer ? 'Không áp dụng' : ($user->approved_at ? 'Đã xác nhận' :
                    ($user->email_verified_at ? 'Chờ xác nhận' : 'Chưa đủ điều kiện xác nhận')),
                $user->created_at?->format('d/m/Y')];
        }
    }
}
