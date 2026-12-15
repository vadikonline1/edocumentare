<p><strong>Nume:</strong> {{ $contact['name'] }}</p>
<p><strong>Email:</strong> {{ $contact['email'] }}</p>
@if (! empty($contact['phone']))
    <p><strong>Telefon:</strong> {{ $contact['phone'] }}</p>
@endif
<p><strong>Mesaj:</strong></p>
<p>{{ $contact['message'] }}</p>
