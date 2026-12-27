@php($user = auth()->user())

<x-dashboard-layout title="Two-factor authentication">
    <div class="card col-lg-6">
        @if ($user->hasEnabledTwoFactorAuthentication())
            <div class="card-body">
                <p>Two-factor authentication is on. If you lose your phone, log in with one of these recovery codes. Each works once.</p>
                <ul class="list-unstyled font-monospace mb-0">
                    @foreach ($user->recoveryCodes() as $recoveryCode)
                        <li>{{ $recoveryCode }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="card-footer d-flex justify-content-between">
                <form method="POST" action="{{ route('two-factor.disable') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-ghost-danger">Turn off</button>
                </form>
                <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                    @csrf
                    <button type="submit" class="btn">Create new recovery codes</button>
                </form>
            </div>
        @elseif ($user->two_factor_secret)
            <div class="card-body">
                <p>Scan this with your authenticator app, or type in the key below it.</p>
                <div class="bg-white d-inline-block p-3 mb-3" role="img" aria-label="QR code for your authenticator app">{!! $user->twoFactorQrCodeSvg() !!}</div>
                <p class="font-monospace">{{ decrypt($user->two_factor_secret) }}</p>
                @error('code', 'confirmTwoFactorAuthentication')
                    <div class="alert alert-danger" role="alert">{{ $message }}</div>
                @enderror
                <form method="POST" action="{{ route('two-factor.confirm') }}" id="confirm-two-factor">
                    @csrf
                    <x-dashboard.field name="code" label="Code from your app" required autofocus autocomplete="one-time-code" inputmode="numeric" />
                </form>
            </div>
            <div class="card-footer d-flex justify-content-between">
                <form method="POST" action="{{ route('two-factor.disable') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn">Cancel</button>
                </form>
                <button type="submit" form="confirm-two-factor" class="btn btn-primary">Turn on</button>
            </div>
        @else
            <div class="card-body">
                <p class="mb-0">Ask for a code from an authenticator app each time you log in.</p>
            </div>
            <div class="card-footer text-end">
                <form method="POST" action="{{ route('two-factor.enable') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Set up</button>
                </form>
            </div>
        @endif
    </div>
</x-dashboard-layout>
