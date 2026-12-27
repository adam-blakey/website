<?php

use App\Mail\AdminContact;
use App\Mail\ContactConfirmation;
use App\Models\Contact;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Lunaweb\RecaptchaV3\Facades\RecaptchaV3;

const DROP_CONFIRMATION_SENT = 'database/migrations/2026_12_27_000000_drop_confirmation_sent_from_contacts_table.php';

beforeEach(function () {
    config([
        'app.admin_email' => 'admin@example.test',
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => ':memory:',
        'queue.default' => 'database',
    ]);
    DB::purge('sqlite');
    Artisan::call('migrate');
});

function submitContactForm()
{
    RecaptchaV3::swap(new class
    {
        public function verify(): float
        {
            return 1.0;
        }
    });

    return test()->post('/contact', [
        'name' => 'Visitor',
        'email' => 'visitor@example.test',
        'message' => 'Hello',
        'g-recaptcha-response' => 'token',
    ]);
}

function sentTo(): array
{
    return Mail::mailer('array')->getSymfonyTransport()->messages()
        ->map(fn ($message) => $message->getEnvelope()->getRecipients()[0]->getAddress())
        ->all();
}

it('queues the contact emails and leaves the worker to send them', function () {
    submitContactForm()->assertSessionHasNoErrors()->assertSessionHas('success');

    expect(DB::table('jobs')->count())->toBe(2)
        ->and(sentTo())->toBe([]);

    Artisan::call('queue:work --stop-when-empty');

    expect(DB::table('jobs')->count())->toBe(0)
        ->and(sentTo())->toBe(['admin@example.test', 'visitor@example.test']);
});

it('queues emails for contacts still waiting when confirmation_sent is dropped', function () {
    $contact = ['name' => 'Visitor', 'message' => 'Hello', 'ip_address' => '127.0.0.1'];
    Contact::create([...$contact, 'email' => 'emailed@example.test']);
    Artisan::call('migrate:rollback', ['--path' => DROP_CONFIRMATION_SENT]);
    Contact::create([...$contact, 'email' => 'waiting@example.test']);
    Mail::fake();

    Artisan::call('migrate', ['--path' => DROP_CONFIRMATION_SENT]);

    Mail::assertQueuedCount(2);
    Mail::assertQueued(AdminContact::class, fn ($mail) => $mail->contact->email === 'waiting@example.test');
    Mail::assertQueued(ContactConfirmation::class, fn ($mail) => $mail->hasTo('waiting@example.test'));
});
