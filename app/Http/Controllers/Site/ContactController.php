<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Support\PublicRequestMailer;
use App\Support\StructuredData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContactController extends Controller
{
    /** Subjects offered on the form. Stored as the key; labels are translated in the view. */
    public const SUBJECTS = ['training', 'private', 'consultancy', 'other'];

    public function create(Request $request): View
    {
        return view('site.contact', [
            'subject' => in_array($request->query('subject'), self::SUBJECTS, true) ? $request->query('subject') : null,
            'schema' => StructuredData::graph(
                StructuredData::organization(),
                StructuredData::breadcrumbs([
                    __('Home') => localized_route('home'),
                    __('Contact') => localized_route('contact'),
                ]),
            ),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('website')) {
            return redirect(localized_route('contact'))->with('sent', true);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'required_without:phone', 'email:rfc', 'max:160'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:30', 'regex:/^[0-9+\s().-]{6,30}$/'],
            'company' => ['nullable', 'string', 'max:160'],
            'subject' => ['nullable', Rule::in(self::SUBJECTS)],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ], [
            'email.required_without' => __('Give an email address or a phone number so we can reply.'),
            'phone.required_without' => __('Give an email address or a phone number so we can reply.'),
        ], [
            'name' => __('name'),
            'phone' => __('phone number'),
            'message' => __('message'),
        ]);

        $message = ContactMessage::create($data + [
            'locale' => app()->getLocale(),
            'status' => 'new',
            'ip_address' => $request->ip(),
        ]);

        PublicRequestMailer::send('Contact message #'.$message->id, [
            'Subject' => $message->subject,
            'Name' => $message->name,
            'Phone' => $message->phone,
            'Email' => $message->email,
            'Company' => $message->company,
            'Message' => $message->message,
            'Site language' => $message->locale,
        ], $message->email);

        return redirect(localized_route('contact'))->with('sent', true);
    }
}
