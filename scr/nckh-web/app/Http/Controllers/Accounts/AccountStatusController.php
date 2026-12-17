<?php

namespace App\Http\Controllers\Accounts;

use App\Actions\Accounts\ChangeAccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Accounts\AccountStatusFilterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountStatusController extends Controller
{
    public function index(AccountStatusFilterRequest $request): View
    {
        $this->ensureReady();
        $filters = $request->filters();
        $email = $filters['email'] ?? '';
        $role = $filters['role'] ?? '';
        $roles = UserRole::cases();
        $accounts = User::query()->with('accountStatusChangedBy')
            ->when($email !== '', fn ($query) => $query->where('email', 'like', '%'.$email.'%'))
            ->when($role !== '', fn ($query) => $query->where('role', $role))
            ->orderByDesc('id')->paginate(20)->appends(Arr::except($filters, 'page'));

        return view('accounts.status.index', compact('accounts', 'email', 'role', 'roles', 'filters'));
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
