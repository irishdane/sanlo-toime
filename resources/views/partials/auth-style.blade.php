@push('head')
<style>
    .auth-bg {
        min-height: 100vh;
        background:
            radial-gradient(circle at 15% 20%, rgba(255,255,255,.35) 0 120px, transparent 121px),
            radial-gradient(circle at 85% 85%, rgba(0,0,0,.06) 0 180px, transparent 181px),
            linear-gradient(135deg, #FDB813 0%, #FFD45C 55%, #FFE9A8 100%);
    }
    .auth-card { max-width: 440px; border: 0; border-radius: 1.25rem; box-shadow: 0 20px 45px rgba(120, 84, 0, .18); }
    .auth-logo { width: 64px; height: 64px; border-radius: 50%; background: #1E1E1E; color: #FDB813;
                 display: inline-flex; align-items: center; justify-content: center; font-size: 1.9rem; }
</style>
@endpush
