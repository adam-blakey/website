<x-dashboard-layout title="Log in">
    <form method="POST" action="{{ route('login.store') }}" class="card col-md-6 col-lg-4">
        @csrf
        <div class="card-body">
            <x-dashboard.field name="email" label="Email" type="email" required autofocus autocomplete="username" />
            <x-dashboard.field name="password" label="Password" type="password" required autocomplete="current-password" />
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary">Log in</button>
        </div>
    </form>
</x-dashboard-layout>
