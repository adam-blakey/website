<x-dashboard-layout title="Enter your code">
    <form method="POST" action="{{ route('two-factor.login.store') }}" class="card col-md-6 col-lg-4">
        @csrf
        <div class="card-body">
            <x-dashboard.field name="code" label="Code" autofocus autocomplete="one-time-code" inputmode="numeric" hint="The 6 digits from your authenticator app." />
            <details @if ($errors->has('recovery_code')) open @endif>
                <summary class="mb-3">Use a recovery code instead</summary>
                <x-dashboard.field name="recovery_code" label="Recovery code" autocomplete="off" />
            </details>
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary">Log in</button>
        </div>
    </form>
</x-dashboard-layout>
