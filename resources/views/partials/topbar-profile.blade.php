<div class="inv-topbar-profile" aria-label="Signed-in user">
    <div class="inv-sidebar-profile-avatar inv-topbar-profile-avatar">
        @if(auth()->user()->profile_picture)
            <img src="{{ asset('storage/' . auth()->user()->profile_picture) }}" alt="{{ auth()->user()->name }}">
        @else
            {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
        @endif
    </div>
    <div class="inv-topbar-profile-info">
        <div class="inv-topbar-profile-name">{{ auth()->user()->name }}</div>
        <div class="inv-topbar-profile-role">{{ auth()->user()->role ?? 'User' }}</div>
    </div>
</div>
