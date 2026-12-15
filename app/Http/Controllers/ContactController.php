<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Mail\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function create(): View
    {
        return view('contact');
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        Mail::to(config('app.contact_email'))
            ->queue(new ContactMessage($request->validated()));

        return redirect()
            ->route('contact')
            ->with('status', 'Mulțumim! Mesajul tău a fost trimis.');
    }
}
