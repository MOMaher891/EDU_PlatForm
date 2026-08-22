<section>
    <header class="mb-3">
        <p class="text-muted small mb-3">
            بمجرد حذف حسابك، سيتم حذف جميع بياناتك ومواردك بشكل نهائي. يرجى تنزيل أي معلومات ترغب في الاحتفاظ بها أولاً.
        </p>
    </header>

    <!-- Trigger Button -->
    <button type="button" class="btn btn-danger px-4 btn-sm" data-bs-toggle="modal" data-bs-target="#confirmUserDeletionModal">
        <i class="fas fa-trash-alt me-1"></i>
        حذف الحساب نهائياً
    </button>

    <!-- Bootstrap 5 Modal -->
    <div class="modal fade" id="confirmUserDeletionModal" tabindex="-1" aria-labelledby="confirmUserDeletionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="post" action="{{ route('profile.destroy') }}">
                    @csrf
                    @method('delete')

                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold text-danger" id="confirmUserDeletionModalLabel">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            تأكيد حذف الحساب؟
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                    </div>

                    <div class="modal-body py-3 text-start">
                        <p class="text-muted small mb-3">
                            بمجرد حذف حسابك، سيتم حذف جميع الموارد والبيانات نهائياً وبلا رجعة. يرجى إدخال كلمة المرور الخاصة بك لتأكيد رغبتك في الحذف النهائي للملف الشخصي.
                        </p>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-semibold">كلمة المرور لتأكيد الحذف</label>
                            <input type="password" name="password" id="password" class="form-control @error('password', 'userDeletion') is-invalid @enderror" placeholder="أدخل كلمة المرور الحالية" required>
                            @error('password', 'userDeletion')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash-alt me-1"></i>
                            حذف الحساب
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

@error('password', 'userDeletion')
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var myModal = new bootstrap.Modal(document.getElementById('confirmUserDeletionModal'));
        myModal.show();
    });
</script>
@endpush
@enderror
