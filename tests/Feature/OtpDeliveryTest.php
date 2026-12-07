<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OtpDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_email_has_sender_and_a_single_use_expiring_code(): void
    {
        config(['mail.default' => 'array', 'mail.from.address' => 'kaitourae@gmail.com', 'mail.from.name' => 'SIMASTA - BPS Kota Batu']);
        $user = User::factory()->unverified()->create(['role' => 'mahasiswa']);
        OtpService::send($user);
        $message = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertSame('kaitourae@gmail.com', $message->getFrom()[0]->getAddress());
        $this->assertSame($user->email, $message->getTo()[0]->getAddress());
        $this->assertSame('Kode Verifikasi SIMASTA', $message->getSubject());
        preg_match('/>\s*(\d{6})\s*</', $message->getHtmlBody(), $matches);
        $this->assertNotEmpty($matches);
        $code = $matches[1];
        $otp = $user->otps()->sole();
        $this->assertNotSame($code, $otp->code_hash);
        $this->assertTrue(Hash::check($code, $otp->code_hash));
        $this->assertTrue(OtpService::verify($user, $code));
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertFalse(OtpService::verify($user, $code));
        OtpService::send($user);
        $newMessage = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        preg_match('/>\s*(\d{6})\s*</', $newMessage->getHtmlBody(), $newMatches);
        $this->assertNotEmpty($newMatches);
        $this->assertTrue(Hash::check($newMatches[1], $user->otps()->sole()->code_hash));
        $this->travel(6)->minutes();
        $this->assertFalse(OtpService::verify($user, $newMatches[1]));
    }

    public function test_failed_email_delivery_keeps_the_pending_account_recoverable(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'mahasiswa', 'password' => 'Test-password-2026']);
        Mail::shouldReceive('to')->once()->with($user->email)->andReturnSelf();
        Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('SMTP unavailable'));
        $this->post('/login', ['email' => $user->email, 'password' => 'Test-password-2026'])
            ->assertRedirect(route('otp.show'))->assertSessionHasErrors('code')->assertSessionHas('otp_user_id', $user->id);
        $this->assertGuest();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_registration_still_opens_otp_when_smtp_fails_without_losing_the_account(): void
    {
        Mail::shouldReceive('to')->once()->with('otp-recovery@example.com')->andReturnSelf();
        Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('SMTP unavailable'));
        $this->post('/register', [
            'nama_lengkap' => 'Uji Pemulihan OTP',
            'no_telp' => '081234567890',
            'email' => 'otp-recovery@example.com',
            'password' => 'Test-password-2026',
            'password_confirmation' => 'Test-password-2026',
        ])->assertRedirect(route('otp.show'))->assertSessionHasErrors('code');

        $user = User::where('email', 'otp-recovery@example.com')->sole();
        $this->assertSame($user->id, session('otp_user_id'));
        $this->assertNull($user->email_verified_at);
        $this->assertNotNull($user->mahasiswa);
        $this->assertGuest();
        $this->get(route('otp.show'))->assertOk()->assertSee('otp-recovery@example.com');
    }
}
