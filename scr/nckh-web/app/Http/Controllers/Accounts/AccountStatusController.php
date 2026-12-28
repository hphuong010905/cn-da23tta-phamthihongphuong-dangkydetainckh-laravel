<?php

namespace App\Http\Controllers\Accounts;

use App\Actions\Accounts\ChangeAccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Accounts\AccountStatusFilterRequest;
use App\Models\User;
use App\Services\Reporting\AccountStatistics;
use App\Services\Reporting\ExcelDownload;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountStatusController extends Controller
{
    public function index(AccountStatusFilterRequest $request, AccountStatistics $statistics): View
    {
        $this->ensureReady();
        $filters = $request->filters();
        $email = $filters['email'] ?? '';
        $role = $filters['role'] ?? '';
        $roles = UserRole::cases();
        $query = $statistics->query($filters);
        $metrics = $statistics->metrics($query);
        $accounts = $query->with('accountStatusChangedBy')
            ->orderByDesc('id')->paginate(20)->appends(Arr::except($filters, 'page'));

        return view('accounts.status.index', compact('accounts', 'email', 'role', 'roles', 'filters', 'metrics'));
    }

    public function export(AccountStatusFilterRequest $request, AccountStatistics $statistics, ExcelDownload $excel): StreamedResponse
    {
        $this->ensureReady();
        $filters = $request->filters();
        $query = $statistics->query($filters);
        $labels = [
            'q' => 'Họ tên hoặc email', 'email' => 'Email', 'role' => 'Vai trò', 'activity' => 'Trạng thái tài khoản',
            'verification' => 'Xác minh email', 'approval' => 'Xác nhận giảng viên',
        ];
        $criteria = [['Phạm vi', 'Quản lý tài khoản']];
        foreach (array_intersect_key($filters, $labels) as $key => $value) {
            $criteria[] = [$labels[$key], match ($key) {
                'role' => UserRole::from($value)->label(),
                'activity' => $value === 'active' ? 'Đang hoạt động' : 'Đã khóa',
                'verification' => $value === 'verified' ? 'Đã xác minh' : 'Chưa xác minh',
                'approval' => $value === 'approved' ? 'Đã xác nhận' : 'Chưa xác nhận',
                default => $value,
            }];
        }
        $criteria = array_merge($criteria, collect($statistics->metrics($query))->map(fn ($value, $key) => [$key, $value])->values()->all());

        return $excel->response('danh-sach-tai-khoan', 'Danh sách tài khoản', $criteria,
            ['STT', 'Họ tên', 'Email', 'Vai trò', 'Trạng thái tài khoản', 'Trạng thái xác minh', 'Trạng thái phê duyệt', 'Ngày tạo'],
            $statistics->exportRows($query));
    }

    public function lock(AccountStatusFilterRequest $request, User $account, ChangeAccountStatus $action): RedirectResponse
    {
        return $this->changeStatus($request, $account, $action, false, 'Đã khóa tài khoản và thu hồi các phiên đăng nhập trước đó.');
    }

    public function unlock(AccountStatusFilterRequest $request, User $account, ChangeAccountStatus $action): RedirectResponse
    {
        return $this->changeStatus($request, $account, $action, true, 'Đã mở khóa tài khoản. Người dùng có thể đăng nhập lại.');
    }

    private function changeStatus(
        AccountStatusFilterRequest $request,
        User $account,
        ChangeAccountStatus $action,
        bool $active,
        string $message,
    ): RedirectResponse {
        $this->ensureReady();
        $returnUrl = route('admin.accounts.index', $request->filters());
        try {
            $action->handle($request->user(), $account, $active);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo($returnUrl);
        }

        return redirect()->to($returnUrl)->with('status', $message);
    }

    private function ensureReady(): void
    {
        abort_unless(Schema::hasColumn('users', 'account_status_changed_by_user_id'), 503, 'Chức năng quản lý tài khoản đang chờ cập nhật.');
    }
}
