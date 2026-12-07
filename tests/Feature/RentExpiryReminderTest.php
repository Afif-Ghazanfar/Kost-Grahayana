<?php

namespace Tests\Feature;

use App\Mail\RentExpiryReminderMail;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RentExpiryReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_sends_email_only_on_h7_h3_and_h1_milestones(): void
    {
        Mail::fake();

        $h7 = Tenancy::factory()->create(['end_date' => now()->startOfDay()->addDays(7)->toDateString()]);
        $h5 = Tenancy::factory()->create(['end_date' => now()->startOfDay()->addDays(5)->toDateString()]);
        $h3 = Tenancy::factory()->create(['end_date' => now()->startOfDay()->addDays(3)->toDateString()]);
        $h2 = Tenancy::factory()->create(['end_date' => now()->startOfDay()->addDays(2)->toDateString()]);
        $h1 = Tenancy::factory()->create(['end_date' => now()->startOfDay()->addDays(1)->toDateString()]);
        $h0 = Tenancy::factory()->create(['end_date' => now()->startOfDay()->toDateString()]);
        $ended = Tenancy::factory()->create([
            'status' => Tenancy::STATUS_SELESAI,
            'end_date' => now()->startOfDay()->addDays(3)->toDateString(),
        ]);

        Artisan::call('kos:ingatkan-sewa');

        Mail::assertSent(RentExpiryReminderMail::class, 3);
        Mail::assertSent(RentExpiryReminderMail::class, fn (RentExpiryReminderMail $mail) => $mail->hasTo($h7->user->email) && $mail->daysLeft === 7);
        Mail::assertSent(RentExpiryReminderMail::class, fn (RentExpiryReminderMail $mail) => $mail->hasTo($h3->user->email) && $mail->daysLeft === 3);
        Mail::assertSent(RentExpiryReminderMail::class, fn (RentExpiryReminderMail $mail) => $mail->hasTo($h1->user->email) && $mail->daysLeft === 1);

        Mail::assertNotSent(RentExpiryReminderMail::class, fn (RentExpiryReminderMail $mail) => $mail->hasTo($h5->user->email));
        Mail::assertNotSent(RentExpiryReminderMail::class, fn (RentExpiryReminderMail $mail) => $mail->hasTo($h2->user->email));
        Mail::assertNotSent(RentExpiryReminderMail::class, fn (RentExpiryReminderMail $mail) => $mail->hasTo($h0->user->email));
        Mail::assertNotSent(RentExpiryReminderMail::class, fn (RentExpiryReminderMail $mail) => $mail->hasTo($ended->user->email));
    }

    public function test_does_not_send_duplicate_reminder_for_same_milestone_unless_forced(): void
    {
        Mail::fake();

        $tenancy = Tenancy::factory()->create([
            'end_date' => now()->startOfDay()->addDays(7)->toDateString(),
        ]);

        Artisan::call('kos:ingatkan-sewa');
        Artisan::call('kos:ingatkan-sewa');

        Mail::assertSent(RentExpiryReminderMail::class, 1);

        $this->travel(4)->days();
        Artisan::call('kos:ingatkan-sewa');

        Mail::assertSent(RentExpiryReminderMail::class, 2);
        Mail::assertSent(RentExpiryReminderMail::class, fn (RentExpiryReminderMail $mail) => $mail->hasTo($tenancy->user->email) && $mail->daysLeft === 3);

        Artisan::call('kos:ingatkan-sewa', ['--force' => true]);
        Mail::assertSent(RentExpiryReminderMail::class, 3);
    }

    public function test_admin_can_trigger_reminders_manually_and_tenant_is_forbidden(): void
    {
        Mail::fake();

        $tenancy = Tenancy::factory()->create([
            'end_date' => now()->startOfDay()->addDays(1)->toDateString(),
        ]);
        $admin = User::factory()->admin()->create();
        $tenant = $tenancy->user;

        $this->actingAs($tenant)
            ->post(route('admin.reminders.send'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.reminders.send'))
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(RentExpiryReminderMail::class, fn (RentExpiryReminderMail $mail) => $mail->hasTo($tenant->email) && $mail->daysLeft === 1);
    }
}
