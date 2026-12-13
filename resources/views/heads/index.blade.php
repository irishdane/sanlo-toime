@extends('layouts.app')
@section('title', 'Head Librarians · Scholar DTR')

@section('content')
<x-page-header icon="bi-person-workspace" title="Head Librarians" subtitle="Create accounts for section heads and choose which sections they look after." />

<div class="row g-4">
    {{-- Sections overview --}}
    <div class="col-xl-7">
        <div class="card h-100">
            <div class="card-header py-3">
                <div class="section-head">
                    <span class="icon-tile sm"><i class="bi bi-diagram-3"></i></span>
                    <div>
                        <div class="fw-semibold">Sections</div>
                        <div class="small text-muted fw-normal">Who heads each section, and how many scholars are in it</div>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Section</th>
                            <th>Head Librarian</th>
                            <th class="text-end">Scholars</th>
                            <th class="text-end pe-3">Waiting</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($sections as $sec)
                        <tr>
                            <td class="ps-3 fw-medium">
                                <a href="{{ route('team.index', ['section' => $sec->id]) }}" class="text-decoration-none">{{ $sec->name }}</a>
                            </td>
                            <td class="small">
                                @forelse ($sec->heads as $h){{ $h->name }}@if (! $loop->last), @endif
                                @empty<span class="text-danger"><i class="bi bi-exclamation-circle"></i> No head yet</span>@endforelse
                            </td>
                            <td class="text-end">{{ $sec->confirmed_count }}</td>
                            <td class="text-end pe-3">
                                @if ($sec->pending_count)<span class="badge rounded-pill bg-ust-soft text-dark">{{ $sec->pending_count }}</span>
                                @else<span class="text-muted">0</span>@endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- New head --}}
    <div class="col-xl-5">
        <div class="card card-accent h-100">
            <div class="card-header py-3">
                <div class="section-head">
                    <span class="icon-tile sm"><i class="bi bi-person-plus"></i></span>
                    <div>
                        <div class="fw-semibold">Add a Head Librarian</div>
                        <div class="small text-muted fw-normal">They sign in with this email and the temporary password</div>
                    </div>
                </div>
            </div>
            <form method="POST" action="{{ route('heads.store') }}" class="card-body">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="new-name">Full name</label>
                    <input id="new-name" name="name" value="{{ old('name') }}" required class="form-control @error('name') is-invalid @enderror">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="new-email">Email</label>
                    <input id="new-email" type="email" name="email" value="{{ old('email') }}" required class="form-control @error('email') is-invalid @enderror" placeholder="name@ust.edu.ph">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="new-password">Temporary password</label>
                    <input id="new-password" type="password" name="password" required autocomplete="new-password" class="form-control @error('password') is-invalid @enderror">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Tell it to them in person. They should change it in Profile after signing in.</div>
                </div>
                <div class="mb-3">
                    <div class="form-label fw-semibold">Sections</div>
                    <div class="row row-cols-1 row-cols-sm-2 g-1">
                        @foreach ($sections as $sec)
                            <div class="col">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="sections[]" value="{{ $sec->id }}" id="new-sec-{{ $sec->id }}" @checked(in_array($sec->id, old('sections', [])))>
                                    <label class="form-check-label small" for="new-sec-{{ $sec->id }}">{{ $sec->name }}</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <button class="btn btn-ust w-100"><i class="bi bi-person-plus me-1"></i> Create account</button>
            </form>
        </div>
    </div>
</div>

{{-- Existing heads --}}
<div class="card mt-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <div class="section-head">
            <span class="icon-tile sm"><i class="bi bi-people"></i></span>
            <div class="fw-semibold">Head Librarian accounts</div>
        </div>
        <span class="badge rounded-pill bg-ust-soft text-dark">{{ $heads->count() }}</span>
    </div>
    @if ($heads->isEmpty())
        <div class="card-body text-muted text-center py-4">No Head Librarian accounts yet. Add one above.</div>
    @else
        <ul class="list-group list-group-flush">
            @foreach ($heads as $h)
                <li class="list-group-item py-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold {{ $h->archived_at ? 'text-muted' : '' }}">
                                {{ $h->name }}
                                @if ($h->archived_at)<span class="badge rounded-pill bg-secondary ms-1">Archived</span>@endif
                            </div>
                            <div class="small text-muted">{{ $h->email }} · {{ $h->headSections->pluck('name')->join(', ') ?: 'No sections' }}</div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-sm btn-white border" type="button" data-bs-toggle="collapse" data-bs-target="#edit-{{ $h->id }}" aria-expanded="false" aria-controls="edit-{{ $h->id }}">
                                <i class="bi bi-pencil me-1"></i>Edit
                            </button>
                            @if ($h->archived_at)
                                <form method="POST" action="{{ route('heads.restore', $h) }}">@csrf
                                    <button class="btn btn-sm btn-white border"><i class="bi bi-arrow-counterclockwise me-1"></i>Restore</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('heads.archive', $h) }}" onsubmit="return confirm('Archive {{ e(addslashes($h->name)) }}? They won\'t be able to sign in. You can restore them later.')">@csrf
                                    <button class="btn btn-sm btn-white border"><i class="bi bi-archive me-1"></i>Archive</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('heads.destroy', $h) }}" onsubmit="return confirm('Permanently delete {{ e(addslashes($h->name)) }}\'s account? This cannot be undone. Their scholars and DTR records stay.')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-white border text-danger"><i class="bi bi-trash me-1"></i>Delete</button>
                            </form>
                        </div>
                    </div>
                    <div class="collapse" id="edit-{{ $h->id }}">
                        <form method="POST" action="{{ route('heads.update', $h) }}" class="border rounded-3 p-3 mt-3 bg-light">
                            @csrf @method('PUT')
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="name-{{ $h->id }}">Full name</label>
                                    <input id="name-{{ $h->id }}" name="name" value="{{ $h->name }}" required class="form-control form-control-sm">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="email-{{ $h->id }}">Email</label>
                                    <input id="email-{{ $h->id }}" type="email" name="email" value="{{ $h->email }}" required class="form-control form-control-sm">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="password-{{ $h->id }}">New password <span class="text-muted fw-normal">(only to reset a forgotten one)</span></label>
                                    <input id="password-{{ $h->id }}" type="password" name="password" autocomplete="new-password" class="form-control form-control-sm" placeholder="Leave blank to keep">
                                </div>
                            </div>
                            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-1 mb-3">
                                @foreach ($sections as $sec)
                                    <div class="col">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="sections[]" value="{{ $sec->id }}" id="sec-{{ $h->id }}-{{ $sec->id }}" @checked($h->headSections->contains('id', $sec->id))>
                                            <label class="form-check-label small" for="sec-{{ $h->id }}-{{ $sec->id }}">{{ $sec->name }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <button class="btn btn-sm btn-ust"><i class="bi bi-check2 me-1"></i>Save</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
@endsection
