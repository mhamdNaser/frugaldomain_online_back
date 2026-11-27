<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ContactController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $accepted = response()->json(['message' => 'Thanks, your message was sent.'], 202);

        // Honeypot: real visitors never see this field. Answer like a success so bots learn nothing.
        if ($request->filled('website')) {
            return $accepted;
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'locale' => ['required', 'in:en,ar'],
        ]);

        $ip = $request->ip();
        $contact = ContactMessage::create($data + [
            'ip_hash' => $ip ? hash_hmac('sha256', $ip, (string) config('app.key')) : null,
        ]);

        $inbox = config('mail.contact_inbox');
        if (is_string($inbox) && $inbox !== '') {
            try {
                Mail::to($inbox)->send(new ContactMessageReceived($contact));
            } catch (Throwable $e) {
                // The message is already saved; a mail outage must not lose it or fail the request.
                Log::error('contact mail failed', ['contact_id' => $contact->id, 'error' => $e->getMessage()]);
            }
        }

        return $accepted;
    }
}
