<?php

namespace App\Notifications;

use App\Enums\Portal;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Password reset mail. Portal users get a link to their own portal's reset
 * form; buyers get the code to enter in the mobile application.
 */
class ResetPasswordNotification extends Notification
{
    public function __construct(private readonly string $token) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');
        $portal = Portal::forRole($notifiable->role);

        $message = (new MailMessage)
            ->subject('إعادة تعيين كلمة المرور')
            ->greeting("مرحبًا {$notifiable->name}،")
            ->line('وصلنا طلب لإعادة تعيين كلمة المرور الخاصة بحسابك.');

        $message = $portal === null
            ? $message->line('أدخل الرمز التالي في التطبيق لإكمال العملية:')->line($this->token)
            : $message->action('إعادة تعيين كلمة المرور', route($portal->route('password.reset'), [
                'token' => $this->token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]));

        return $message
            ->line("تنتهي صلاحية هذا الطلب خلال {$minutes} دقيقة.")
            ->line('إذا لم تطلب إعادة التعيين فتجاهل هذه الرسالة.');
    }
}
