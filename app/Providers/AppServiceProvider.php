<?php

namespace App\Providers;

use App\View\Composers\SidebarComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Services\ProxmoxService::class, function ($app) {
            return new \App\Services\ProxmoxService;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('partials.sidebar', SidebarComposer::class);
    }
}



function boot(): void
{
    // تخصيص شكل إيميل التحقق
    VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
        return (new MailMessage)
            ->subject('تفعيل حسابك في Zero Down Network') // عنوان الرسالة
            ->greeting('أهلاً بك يا ' . $notifiable->name) // الترحيب
            ->line('شكراً لتسجيلك في منصتنا السحابية. يرجى الضغط على الزر أدناه لتفعيل حسابك والبدء في إدارة سيرفراتك.')
            ->action('لتفعيل الحساب اضغط هنا', $url) // الزر اللي طلبته
            ->line('إذا لم تقم بإنشاء هذا الحساب، فلا داعي لاتخاذ أي إجراء آخر.')
            ->salutation('مع تحيات فريق Zero Down Network');
    });
}