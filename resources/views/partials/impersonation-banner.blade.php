<div class="impersonation-warning-banner py-2 px-3 text-white border-bottom shadow d-flex justify-content-between align-items-center flex-wrap gap-2" 
     style="background: linear-gradient(90deg, #991b1b 0%, #dc2626 50%, #991b1b 100%); z-index: 999999; position: sticky; top: 0; font-family: 'Cairo', sans-serif;">
    <div class="d-flex align-items-center gap-2">
        <i class="fas fa-exclamation-triangle animate__animated animate__flash animate__infinite animate__slower text-warning fs-5"></i>
        <span>
            <strong>تنبيه الدعم الفني:</strong> 
            أنت مسجل دخول حالياً كمسؤول المنصة باسم 
            <span class="badge bg-white text-danger fw-bold fs-7">{{ auth()->user()->name }}</span> 
            بواسطة المسؤول الرئيسي 
            <span class="badge bg-dark text-white fw-bold fs-7">{{ session('impersonator_name') }}</span>.
        </span>
    </div>
    <div>
        <a href="{{ route('impersonate.leave') }}" class="btn btn-sm btn-light text-danger fw-bold shadow-sm d-inline-flex align-items-center gap-2 px-3 py-1.5 border-0 hover-scale">
            <i class="fas fa-sign-out-alt"></i>
            إنهاء الدعم والعودة للوحة المركزية
        </a>
    </div>
</div>

<style>
    .impersonation-warning-banner .hover-scale {
        transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
    }
    .impersonation-warning-banner .hover-scale:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }
</style>
