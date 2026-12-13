{{-- Coordinator only: edit, archive or delete this scholar's account. --}}
<div class="card mt-4 no-print" style="border-left: 4px solid var(--ust-gold)" id="manage">
    <div class="card-header py-3">
        <div class="section-head">
            <span class="icon-tile sm"><i class="bi bi-gear"></i></span>
            <div>
                <div class="fw-semibold">Manage account</div>
                <div class="small text-muted fw-normal">Only the coordinator sees this. The scholar's DTR days stay their own.</div>
            </div>
        </div>
    </div>
    <form method="POST" action="{{ route('scholars.update', $user) }}" class="card-body border-bottom">
        @csrf @method('PUT')
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold" for="m-name">Full name</label>
                <input id="m-name" name="name" value="{{ old('name', $user->name) }}" required class="form-control @error('name') is-invalid @enderror">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold" for="m-student">Student / scholar no.</label>
                <input id="m-student" name="student_no" value="{{ old('student_no', $user->student_no) }}" class="form-control" placeholder="optional">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold" for="m-email">Email (used to sign in)</label>
                <input id="m-email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="form-control @error('email') is-invalid @enderror">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold" for="m-section">Library section</label>
                <select id="m-section" name="section_id" required class="form-select @error('section_id') is-invalid @enderror">
                    <option value="" disabled @selected(! old('section_id', $user->section_id))>Choose a section</option>
                    @foreach ($sections as $sec)
                        <option value="{{ $sec->id }}" @selected(old('section_id', $user->section_id) == $sec->id)>{{ $sec->name }}</option>
                    @endforeach
                </select>
                @error('section_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold" for="m-password">New password <span class="text-muted fw-normal">(only to reset a forgotten one)</span></label>
                <input id="m-password" type="password" name="password" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" placeholder="Leave blank to keep">
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6 d-flex align-items-end">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="confirmed" value="1" id="m-confirmed" @checked(old('confirmed', $user->section_confirmed_at !== null))>
                    <label class="form-check-label" for="m-confirmed">Confirmed in this section</label>
                </div>
            </div>
        </div>
        <button class="btn btn-ust mt-3"><i class="bi bi-check2 me-1"></i> Save changes</button>
    </form>
    <div class="card-body d-flex flex-wrap gap-3 justify-content-between align-items-center">
        @if ($user->archived_at)
            <div class="small"><span class="badge rounded-pill bg-secondary">Archived {{ $user->archived_at->format('M j, Y') }}</span> This scholar can't sign in.</div>
            <div class="d-flex gap-2">
                <form method="POST" action="{{ route('scholars.restore', $user) }}">@csrf
                    <button class="btn btn-white border"><i class="bi bi-arrow-counterclockwise me-1"></i> Restore</button>
                </form>
                @include('team._delete', ['scholar' => $user])
            </div>
        @else
            <div class="small text-muted"><strong>Archive</strong> when a scholar leaves: they can't sign in, and their records are kept. <strong>Delete</strong> removes everything for good.</div>
            <div class="d-flex gap-2">
                <form method="POST" action="{{ route('scholars.archive', $user) }}" onsubmit="return confirm('Archive {{ e(addslashes($user->name)) }}? They won\'t be able to sign in. You can restore them later.')">@csrf
                    <button class="btn btn-white border"><i class="bi bi-archive me-1"></i> Archive</button>
                </form>
                @include('team._delete', ['scholar' => $user])
            </div>
        @endif
    </div>
</div>
