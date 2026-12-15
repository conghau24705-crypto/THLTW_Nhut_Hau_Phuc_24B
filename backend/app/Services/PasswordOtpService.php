<?php

namespace App\Services;

use App\Mail\PasswordChangeOtp;
use App\Models\Admin;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordOtpService
{
    private const EXPIRY_MINUTES = 10;
    private const RESEND_SECONDS = 60;
    private const MAX_SENDS_PER_HOUR = 5;
    private const MAX_ATTEMPTS = 5;

    // Tạo mã mới và vô hiệu hóa mã trước đó khi gửi lại thành công.
    public function send(Member|Admin|User $account): void
    {
        try {
            DB::transaction(function () use ($account): void {
                $account = $this->lockAccount($account);
                $email = $account->email;
                abort_unless(filter_var($email, FILTER_VALIDATE_EMAIL), 422, 'Tài khoản chưa có email hợp lệ.');

                $query = $this->otpFor($account);
                $previous = $query->first();
                $now = now();
                $withinHour = $previous && Carbon::parse($previous->send_window_started_at)->addHour()->isAfter($now);
                abort_if(
                    $previous && Carbon::parse($previous->sent_at)->addSeconds(self::RESEND_SECONDS)->isAfter($now),
                    429,
                    'Vui lòng chờ 60 giây trước khi gửi lại mã OTP.'
                );
                abort_if(
                    $withinHour && $previous->send_count >= self::MAX_SENDS_PER_HOUR,
                    429,
                    'Đã đạt giới hạn gửi mã OTP trong giờ. Vui lòng thử lại sau.'
                );

                do {
                    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                    $digest = $this->digest($account, $email, $code);
                } while ($previous && hash_equals($previous->code_digest, $digest));

                $query->updateOrInsert([
                    'account_type' => $account->getMorphClass(),
                    'account_id' => $account->getKey(),
                ], [
                    'email' => $email,
                    'code_digest' => $digest,
                    'attempts' => 0,
                    'sent_at' => $now,
                    'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
                    'consumed_at' => null,
                    'send_window_started_at' => $withinHour ? $previous->send_window_started_at : $now,
                    'send_count' => $withinHour ? $previous->send_count + 1 : 1,
                ]);

                // Chỉ dùng SMTP để mã OTP không đi vào trình gửi mail dạng log.
                Mail::mailer('smtp')->to($email)->send(new PasswordChangeOtp($code, self::EXPIRY_MINUTES));
            });
        } catch (TransportExceptionInterface) {
            abort(503, 'Chưa gửi được email OTP. Vui lòng thử lại sau.');
        }
    }

    // Kiểm tra mã và thu hồi toàn bộ token cùng lúc với thay đổi mật khẩu.
    public function changePassword(Member|Admin|User $account, string $code, string $password): void
    {
        $error = DB::transaction(function () use ($account, $code, $password): ?string {
            $account = $this->lockAccount($account);
            $query = $this->otpFor($account);
            $otp = $query->first();

            if (! $otp || $otp->email !== $account->email) {
                return 'Vui lòng yêu cầu mã OTP mới.';
            }
            if ($otp->consumed_at !== null) {
                return 'Mã OTP đã được sử dụng.';
            }
            if (Carbon::parse($otp->expires_at)->lessThanOrEqualTo(now())) {
                return 'Mã OTP đã hết hạn.';
            }
            if ($otp->attempts >= self::MAX_ATTEMPTS) {
                return 'Đã hết lượt thử. Vui lòng yêu cầu mã OTP mới.';
            }
            if (! hash_equals($otp->code_digest, $this->digest($account, $otp->email, $code))) {
                // Trả lỗi sau khi transaction lưu số lần nhập sai.
                $query->increment('attempts');

                return 'Mã OTP không đúng.';
            }

            $account->password = $password;
            $account->save();
            $account->tokens()->delete();
            $query->update(['consumed_at' => now()]);

            return null;
        });

        if ($error !== null) {
            throw ValidationException::withMessages(['otp' => $error]);
        }
    }

    // Khóa hàng tài khoản để gửi lại, xác nhận và thu hồi token chạy tuần tự.
    private function lockAccount(Member|Admin|User $account): Member|Admin|User
    {
        $current = $account->newQuery()->lockForUpdate()->find($account->getKey());
        $token = $account->currentAccessToken();

        abort_unless($current && (int) $current->status === 1, 403, 'Tài khoản không hoạt động.');
        abort_unless(
            $token instanceof PersonalAccessToken && $current->tokens()->whereKey($token->getKey())->exists(),
            401,
            'Vui lòng đăng nhập lại.'
        );

        return $current;
    }

    // Tách dữ liệu OTP của thành viên và quản trị viên dù ID trùng nhau.
    private function otpFor(Member|Admin|User $account): Builder
    {
        return DB::table('password_change_otps')->where([
            'account_type' => $account->getMorphClass(),
            'account_id' => $account->getKey(),
        ]);
    }

    // Băm mã cùng ID và email để mỗi mã chỉ có giá trị với đúng tài khoản.
    private function digest(Member|Admin|User $account, string $email, string $code): string
    {
        $key = config('app.key');
        if (! is_string($key) || $key === '') {
            throw new \RuntimeException('APP_KEY is required.');
        }

        return hash_hmac('sha256', json_encode([
            'password-change-otp', $account->getMorphClass(), $account->getKey(), $email, $code,
        ], JSON_THROW_ON_ERROR), $key);
    }
}
