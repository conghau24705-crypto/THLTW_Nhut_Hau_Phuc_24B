<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class PasswordChangeOtp extends Mailable
{
    // Nhận mã OTP và thời hạn để hiển thị trong email.
    public function __construct(public string $code, public int $expiryMinutes) {}

    // Đặt tiêu đề và nạp mẫu email đổi mật khẩu.
    public function build(): static
    {
        return $this->subject('Mã OTP đổi mật khẩu')->view('mail.password-change-otp');
    }
}
