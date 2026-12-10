@push('head')
<style>
    body { background: #fff; }
    .auth-side {
        background:
            linear-gradient(160deg, rgba(18,20,23,.96) 0%, rgba(30,33,38,.96) 60%, rgba(43,47,54,.96) 100%),
            repeating-linear-gradient(45deg, rgba(253,184,19,.06) 0 2px, transparent 2px 22px);
        color: #E5E7EB; border-right: 4px solid var(--ust-gold);
    }
    .auth-side h2 { color: #fff; font-size: 2rem; line-height: 1.2; }
    .auth-side h2 span { color: var(--ust-gold); }
    .auth-feature { display: flex; gap: .9rem; align-items: flex-start; }
    .auth-feature .icon-tile { width: 40px; height: 40px; font-size: 1.05rem; border-radius: 10px; }
    .auth-feature p { color: #9CA3AF; margin: 0; font-size: .85rem; }
    .auth-form { width: 100%; max-width: 410px; }
    .auth-form .form-control { padding-top: .7rem; padding-bottom: .7rem; }
</style>
@endpush
