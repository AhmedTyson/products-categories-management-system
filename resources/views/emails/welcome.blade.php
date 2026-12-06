<x-mail::message>
# Welcome to {{ config('app.name') }}, {{ $user->name }}!

Thank you for registering an account with us.

<x-mail::button :url="$appUrl">
Explore {{ config('app.name') }}
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
