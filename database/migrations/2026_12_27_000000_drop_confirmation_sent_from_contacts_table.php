<?php

use App\Mail\AdminContact;
use App\Mail\ContactConfirmation;
use App\Models\Contact;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Contact::where('confirmation_sent', false)->each(function (Contact $contact) {
            Mail::queue(new AdminContact($contact));
            Mail::queue(new ContactConfirmation($contact));
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn('confirmation_sent');
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->boolean('confirmation_sent')->default(false);
        });

        DB::table('contacts')->update(['confirmation_sent' => true]);
    }
};
