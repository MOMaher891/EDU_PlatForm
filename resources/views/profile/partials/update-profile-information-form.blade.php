<section>
    <header class="mb-4">
        <p class="text-muted mb-0">
            قم بتحديث معلومات الحساب والبريد الإلكتروني الخاص بك.
        </p>
    </header>

    @if (Route::has('verification.send'))
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>
    @endif

    <form method="post" action="{{ route('profile.update') }}" class="mt-3">
        @csrf
        @method('patch')

        <div class="mb-3">
            <label for="name" class="form-label fw-semibold">الاسم الكامل</label>
            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required autocomplete="name">
            @error('name')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label fw-semibold">البريد الإلكتروني</label>
            <input type="email" name="email" id="email" class="form-control @error('email', $user->email) is-invalid @enderror" value="{{ old('email', $user->email) }}" required autocomplete="email">
            @error('email')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-2 text-warning">
                    <p class="small mb-1">بريدك الإلكتروني غير مؤكد بعد.</p>
                    @if (Route::has('verification.send'))
                    <button form="send-verification" class="btn btn-sm btn-link p-0 text-decoration-underline text-warning align-baseline">
                        انقر هنا لإعادة إرسال رابط التأكيد.
                    </button>
                    @endif

                    @if (session('status') === 'verification-link-sent')
                        <div class="alert alert-success mt-2 py-2 px-3 small border-0 shadow-sm">
                            تم إرسال رابط تأكيد جديد إلى بريدك الإلكتروني.
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <div class="d-flex align-items-center gap-3 mt-4">
            <button type="submit" class="btn btn-primary px-4">
                <i class="fas fa-save me-1"></i>
                حفظ التعديلات
            </button>

            @if (session('status') === 'profile-updated')
                <span class="text-success fw-semibold"><i class="fas fa-check-circle me-1"></i>تم الحفظ بنجاح.</span>
            @endif
        </div>
    </form>
</section>
