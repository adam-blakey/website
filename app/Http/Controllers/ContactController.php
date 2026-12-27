<?php

namespace App\Http\Controllers;

use App\Mail\AdminContact;
use App\Mail\ContactConfirmation;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function show()
    {
        return view('contact');
    }

    public function submit(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'message' => 'required|string|max:5000',
            'g-recaptcha-response' => 'required|recaptchav3:contact,0.5',
        ]);

        $contact = Contact::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'message' => $validated['message'],
            'ip_address' => $request->ip(),
        ]);

        Mail::queue(new AdminContact($contact));
        Mail::queue(new ContactConfirmation($contact));

        Log::info('Contact form submitted', ['contact_id' => $contact->id]);

        return redirect()->route('contact')->with('success', 'Your message has been sent. We will get back to you soon!');
    }
}
