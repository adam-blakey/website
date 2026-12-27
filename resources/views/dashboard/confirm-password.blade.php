<x-dashboard-layout title="Confirm your password">
    <form method="POST" action="{{ route('password.confirm.store') }}" class="card col-md-6 col-lg-4">
        @csrf
        <div class="card-body">
            <x-dashboard.field name="password" label="Password" type="password" required autofocus autocomplete="current-password" />
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary">Continue</button>
        </div>
    </form>
</x-dashboard-layout>
