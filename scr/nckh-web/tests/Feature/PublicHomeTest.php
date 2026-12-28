<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_the_public_home_and_auth_pages(): void
    {
        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('Cổng Đăng ký NCKH Sinh viên')
            ->assertSee('images/tvu-campus.png')
            ->assertSee('Đăng nhập')
            ->assertSee('images/logo-tvu.png')
            ->assertSee('Quy trình nghiên cứu khoa học')
            ->assertSee('Hỗ trợ sinh viên đăng ký đề tài nghiên cứu khoa học, theo dõi quá trình xét duyệt, thực hiện, báo cáo tiến độ và nghiệm thu đề tài trực tuyến.')
            ->assertSee('Xác nhận kết thúc đề tài')
            ->assertSee('khcn@tvu.edu.vn')
            ->assertDontSee('ktcn@tvu.edu.vn')
            ->assertDontSee('Các chức năng theo dõi xử lý sẽ được bổ sung')
            ->assertSee('Xem biểu mẫu')
            ->assertSee(route('templates.index'))
            ->assertSee(route('login'))
            ->assertSee(route('register.student'))
            ->assertSee(route('register.lecturer'));

        $this->assertGuest();
        $this->get(route('login'))->assertOk();
        $this->get(route('register.student'))->assertOk();
        $this->get(route('register.lecturer'))->assertOk();
    }

    public function test_authenticated_student_still_uses_the_portal_and_logout_form(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student, 'name' => 'Sinh Viên Test']);

        $this->actingAs($student)->get(route('app.student'))
            ->assertOk()
            ->assertSee('Xin chào,')
            ->assertSee('Sinh Viên Test')
            ->assertSee('images/logo-tvu.png')
            ->assertSee(route('logout'));

        $this->get(route('public.home'))->assertOk();
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
