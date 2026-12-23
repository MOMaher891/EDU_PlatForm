@props(['course'])
@php
    $courseExams = \App\Models\Exam::where('course_id', $course->id)->get();
@endphp

<div class="file-explorer-container my-4" 
     x-data="fileExplorer({{ $course->id }}, '{{ csrf_token() }}', '{{ \App\Models\Setting::getCached()->default_currency ?? 'USD' }}')"
     x-init="initExplorer()">
     
    <!-- Loading Overlay -->
    <div class="explorer-loading-overlay" x-show="loading" x-transition>
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">جاري التحميل...</span>
        </div>
        <h6 class="mt-2 text-primary">جاري تحميل الملفات...</h6>
    </div>

    <div class="row g-3">
        <!-- Sidebar Tree View (Right-aligned for RTL) -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm h-100 sidebar-explorer-card">
                <div class="card-header bg-white border-0 py-3">
                    <h6 class="card-title mb-0 fw-bold text-dark">
                        <i class="fas fa-folder-open text-primary me-2"></i>
                        شجرة المجلدات
                    </h6>
                </div>
                <div class="card-body p-2 scrollable-sidebar">
                    <!-- Root Folder Node -->
                    <div class="sidebar-folder-node" 
                         :class="currentFolderId === null ? 'active' : ''"
                         @click="selectFolder(null)">
                        <i class="fas fa-home me-2"></i>
                        <span>ملفات الكورس الرئيسية</span>
                    </div>
                    
                    <hr class="my-2 opacity-25">

                    <!-- Rendered Flattened Folder tree list -->
                    <div class="folder-tree-list">
                        <template x-for="folder in flatFolders" :key="folder.id">
                            <div class="sidebar-folder-node d-flex align-items-center"
                                 :class="currentFolderId === folder.id ? 'active' : ''"
                                 :style="'margin-inline-start: ' + (folder.depth * 15) + 'px'"
                                 @click="selectFolder(folder.id)"
                                 @dragover.prevent="dragOverNode(folder.id)"
                                 @dragleave="dragLeaveNode()"
                                 @drop="dropOnNode(folder.id)"
                                 :class="dragOverFolderId === folder.id ? 'drag-target-node' : ''">
                                 
                                <button class="btn btn-sm btn-link p-0 me-1 toggle-expand-btn text-muted" 
                                        @click.stop="toggleFolder(folder.id)">
                                    <i class="fas" :class="folder.expanded ? 'fa-chevron-down' : 'fa-chevron-left'"></i>
                                </button>
                                
                                <i class="fas fa-folder me-2 text-warning folder-tree-icon"></i>
                                <span class="text-truncate flex-grow-1" x-text="folder.title"></span>
                                <template x-if="folder.price && parseFloat(folder.price) > 0">
                                    <span class="badge bg-primary bg-opacity-10 text-primary ms-1 small" style="font-size: 0.75rem;" x-text="folder.price + ' ' + currency"></span>
                                </template>
                            </div>
                        </template>
                        <template x-if="flatFolders.length === 0">
                            <div class="text-center py-3 text-muted">
                                <small>لا توجد مجلدات فرعية</small>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Workspace (Grid/List View) -->
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm h-100 main-explorer-card">
                <!-- Toolbar Header -->
                <div class="card-header bg-white border-0 py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <!-- Breadcrumbs & Search -->
                    <div class="flex-grow-1">
                        <nav aria-label="breadcrumb" class="mb-0">
                            <ol class="breadcrumb explorer-breadcrumbs mb-0">
                                <li class="breadcrumb-item" @click="selectFolder(null)">
                                    <a href="javascript:void(0)"><i class="fas fa-home text-primary"></i></a>
                                </li>
                                <template x-for="crumb in breadcrumbs" :key="crumb.id">
                                    <li class="breadcrumb-item" @click="selectFolder(crumb.id)">
                                        <a href="javascript:void(0)" x-text="crumb.title"></a>
                                    </li>
                                </template>
                            </ol>
                        </nav>
                    </div>

                    <!-- Actions Panel -->
                    <div class="d-flex align-items-center gap-2">
                        <!-- Create New Menu -->
                        <div class="dropdown">
                            <button class="btn btn-primary btn-sm d-flex align-items-center gap-1 dropdown-toggle" 
                                    type="button" data-bs-toggle="dropdown">
                                <i class="fas fa-plus"></i>
                                <span>جديد</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                <li>
                                    <a class="dropdown-item py-2" href="javascript:void(0)" @click="openCreateFolderModal()">
                                        <i class="fas fa-folder-plus text-warning me-2"></i>
                                        مجلد جديد
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2" href="javascript:void(0)" @click="openUploadModal()">
                                        <i class="fas fa-file-upload text-info me-2"></i>
                                        رفع محتوى / درس
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2" href="javascript:void(0)" @click="openBulkUploadModal()">
                                        <i class="fas fa-layer-group text-primary me-2"></i>
                                        رفع محتويات / دروس
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <!-- Grid/List toggle -->
                        <button class="btn btn-outline-secondary btn-sm" @click="viewMode = (viewMode === 'grid' ? 'list' : 'grid')" title="تبديل طريقة العرض">
                            <i class="fas" :class="viewMode === 'grid' ? 'fa-list' : 'fa-th-large'"></i>
                        </button>
                    </div>
                </div>

                <!-- Active Directory Workspace -->
                <div class="card-body px-4 py-3" 
                     @dragover.prevent="dragOverWorkspace()"
                     @dragleave="dragLeaveWorkspace()"
                     @drop="dropOnWorkspace()"
                     :class="dragOverFolderId === currentFolderId ? 'drag-target-workspace' : ''">
                     
                    <!-- Grid View Mode -->
                    <div x-show="viewMode === 'grid'" x-transition>
                        <!-- Folder Section -->
                        <h6 class="text-uppercase text-muted fw-bold mb-3 fs-7" x-show="currentFolders.length > 0">المجلدات</h6>
                        <div class="row g-3 row-cols-2 row-cols-md-3 row-cols-xl-4 mb-4">
                            <template x-for="folder in currentFolders" :key="folder.id">
                                <div class="col">
                                    <div class="folder-grid-card h-100" 
                                         :class="[draggedItem && draggedItem.type === 'folder' && draggedItem.id === folder.id ? 'dragging' : '', dragOverFolderId === folder.id ? 'drag-target-node' : '', folder.is_published === false ? 'opacity-75' : '']"
                                         draggable="true"
                                         @dragstart="dragStart($event, 'folder', folder)"
                                         @dragend="dragEnd()"
                                         @dragover.prevent="dragOverNode(folder.id)"
                                         @dragleave="dragLeaveNode()"
                                         @drop.stop="dropOnNode(folder.id)"
                                         @click="selectFolder(folder.id)"
                                         @contextmenu.prevent="showContextMenu($event, 'folder', folder)">
                                         
                                        <div class="d-flex align-items-center justify-content-between w-100">
                                            <i class="fas fa-folder fa-2x" :class="folder.is_published === false ? 'text-secondary' : 'text-warning'"></i>
                                            <!-- Context Button -->
                                            <div class="dropdown" @click.stop>
                                                <button class="card-action-btn" data-bs-toggle="dropdown" aria-label="خيارات إضافية" title="خيارات">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <ul class="dropdown-menu shadow border-0">
                                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" @click="openRenameFolderModal(folder)"><i class="fas fa-edit me-2"></i>تعديل الاسم</a></li>
                                                    <li>
                                                        <a class="dropdown-item py-2" href="javascript:void(0)" @click="toggleFolderPublish(folder)">
                                                            <i class="fas me-2" :class="folder.is_published !== false ? 'fa-eye-slash text-warning' : 'fa-eye text-success'"></i>
                                                            <span x-text="folder.is_published !== false ? 'تحويل لمسودة (إخفاء)' : 'نشر المجلد (إظهار)'"></span>
                                                        </a>
                                                    </li>
                                                    <li><a class="dropdown-item py-2 text-danger" href="javascript:void(0)" @click="confirmDelete('folder', folder)"><i class="fas fa-trash me-2"></i>حذف المجلد</a></li>
                                                </ul>
                                            </div>
                                        </div>
                                        <span class="folder-title mt-2 text-truncate w-100" x-text="folder.title"></span>
                                        <div class="d-flex flex-wrap gap-1 mt-1 align-self-start">
                                            <template x-if="folder.is_published === false">
                                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25">
                                                    <i class="fas fa-eye-slash me-1"></i>مسودة
                                                </span>
                                            </template>
                                            <template x-if="folder.price && parseFloat(folder.price) > 0">
                                                <span class="badge bg-primary bg-opacity-10 text-primary" x-text="folder.price + ' ' + currency"></span>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Content Files Section -->
                        <h6 class="text-uppercase text-muted fw-bold mb-3 fs-7" x-show="currentFiles.length > 0">الملفات والمحتوى</h6>
                        <div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-4">
                            <template x-for="file in currentFiles" :key="file.id">
                                <div class="col">
                                    <div class="file-grid-card h-100"
                                         :class="draggedItem && draggedItem.type === 'file' && draggedItem.id === file.id ? 'dragging' : ''"
                                         draggable="true"
                                         @dragstart="dragStart($event, 'file', file)"
                                         @dragend="dragEnd()"
                                         @contextmenu.prevent="showContextMenu($event, 'file', file)"
                                         @click="openPreviewModal(file)">
                                         
                                        <div class="d-flex align-items-start justify-content-between w-100">
                                            <div class="file-type-icon" :class="getFileColorClass(file.file_type)">
                                                <i class="fas" :class="getFileIconClass(file.file_type)"></i>
                                            </div>
                                            <!-- Action Button -->
                                            <div class="dropdown" @click.stop>
                                                <button class="card-action-btn" data-bs-toggle="dropdown" aria-label="خيارات إضافية" title="خيارات">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <ul class="dropdown-menu shadow border-0">
                                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" @click="openPreviewModal(file)"><i class="fas fa-eye me-2 text-primary"></i>معاينة المحتوى</a></li>
                                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" @click="openEditFileModal(file)"><i class="fas fa-edit me-2"></i>تعديل المحتوى</a></li>
                                                    <li><a class="dropdown-item py-2 text-danger" href="javascript:void(0)" @click="confirmDelete('file', file)"><i class="fas fa-trash me-2"></i>حذف المحتوى</a></li>
                                                </ul>
                                            </div>
                                        </div>
                                        
                                        <span class="file-title mt-2 fw-medium text-truncate w-100" x-text="file.title"></span>
                                        
                                        <div class="d-flex align-items-center justify-content-between w-100 mt-3 pt-2 border-top border-light">
                                            <span class="file-size text-muted" x-text="file.file_size"></span>
                                            <template x-if="file.price && parseFloat(file.price) > 0">
                                                <span class="badge bg-success bg-opacity-10 text-success" x-text="file.price + ' ' + currency"></span>
                                            </template>
                                            <template x-if="!file.price || parseFloat(file.price) <= 0">
                                                <span class="badge bg-primary bg-opacity-10 text-primary">مجاني</span>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- List View Mode -->
                    <div x-show="viewMode === 'list'" x-transition>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle explorer-list-table mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">الاسم</th>
                                        <th scope="col">النوع</th>
                                        <th scope="col">الحجم</th>
                                        <th scope="col">السعر</th>
                                        <th scope="col">الحالة</th>
                                        <th scope="col" class="text-end">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Folders Row -->
                                    <template x-for="folder in currentFolders" :key="folder.id">
                                        <tr @click="selectFolder(folder.id)"
                                            draggable="true"
                                            @dragstart="dragStart($event, 'folder', folder)"
                                            @dragend="dragEnd()"
                                            @dragover.prevent="dragOverNode(folder.id)"
                                            @dragleave="dragLeaveNode()"
                                            @drop.stop="dropOnNode(folder.id)"
                                            :class="dragOverFolderId === folder.id ? 'table-info' : ''"
                                            @contextmenu.prevent="showContextMenu($event, 'folder', folder)">
                                            
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <i class="fas fa-folder fa-lg" :class="folder.is_published === false ? 'text-secondary' : 'text-warning'"></i>
                                                    <span class="fw-bold" x-text="folder.title"></span>
                                                    <template x-if="folder.is_published === false">
                                                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25">مسودة</span>
                                                    </template>
                                                </div>
                                            </td>
                                            <td>مجلد</td>
                                            <td>--</td>
                                            <td>
                                                <template x-if="folder.price && parseFloat(folder.price) > 0">
                                                    <span class="badge bg-primary bg-opacity-10 text-primary" x-text="folder.price + ' ' + currency"></span>
                                                </template>
                                                <template x-if="!folder.price || parseFloat(folder.price) <= 0">
                                                    <span>--</span>
                                                </template>
                                            </td>
                                            <td>--</td>
                                            <td class="text-end" @click.stop>
                                                <div class="dropdown">
                                                    <button class="card-action-btn" data-bs-toggle="dropdown" aria-label="خيارات إضافية" title="خيارات">
                                                        <i class="fas fa-ellipsis-h"></i>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                                        <li><a class="dropdown-item py-2" href="javascript:void(0)" @click="openRenameFolderModal(folder)"><i class="fas fa-edit me-2"></i>تعديل الاسم</a></li>
                                                        <li>
                                                            <a class="dropdown-item py-2" href="javascript:void(0)" @click="toggleFolderPublish(folder)">
                                                                <i class="fas me-2" :class="folder.is_published !== false ? 'fa-eye-slash text-warning' : 'fa-eye text-success'"></i>
                                                                <span x-text="folder.is_published !== false ? 'تحويل لمسودة (إخفاء)' : 'نشر المجلد (إظهار)'"></span>
                                                            </a>
                                                        </li>
                                                        <li><a class="dropdown-item py-2 text-danger" href="javascript:void(0)" @click="confirmDelete('folder', folder)"><i class="fas fa-trash me-2"></i>حذف المجلد</a></li>
                                                    </ul>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>

                                    <!-- Files Row -->
                                    <template x-for="file in currentFiles" :key="file.id">
                                        <tr draggable="true"
                                            style="cursor: pointer;"
                                            @dragstart="dragStart($event, 'file', file)"
                                            @dragend="dragEnd()"
                                            @contextmenu.prevent="showContextMenu($event, 'file', file)"
                                            @click="openPreviewModal(file)">
                                            
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="file-type-icon-sm me-2" :class="getFileColorClass(file.file_type)">
                                                        <i class="fas" :class="getFileIconClass(file.file_type)"></i>
                                                    </div>
                                                    <span class="fw-medium" x-text="file.title"></span>
                                                </div>
                                            </td>
                                            <td x-text="file.file_type"></td>
                                            <td x-text="file.file_size"></td>
                                            <td>
                                                <template x-if="file.price && parseFloat(file.price) > 0">
                                                    <span class="text-success fw-semibold" x-text="file.price + ' ' + currency"></span>
                                                </template>
                                                <template x-if="!file.price || parseFloat(file.price) <= 0">
                                                    <span class="text-primary">مجاني</span>
                                                </template>
                                            </td>
                                            <td>
                                                <template x-if="file.is_active">
                                                    <span class="badge bg-success bg-opacity-10 text-success">نشط</span>
                                                </template>
                                                <template x-if="!file.is_active">
                                                    <span class="badge bg-secondary bg-opacity-10 text-secondary">مسودة</span>
                                                </template>
                                            </td>
                                            <td class="text-end" @click.stop>
                                                <div class="dropdown">
                                                    <button class="card-action-btn" data-bs-toggle="dropdown" aria-label="خيارات إضافية" title="خيارات">
                                                        <i class="fas fa-ellipsis-h"></i>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                                        <li><a class="dropdown-item py-2" href="javascript:void(0)" @click="openPreviewModal(file)"><i class="fas fa-eye me-2 text-primary"></i>معاينة المحتوى</a></li>
                                                        <li><a class="dropdown-item py-2" href="javascript:void(0)" @click="openEditFileModal(file)"><i class="fas fa-edit me-2"></i>تعديل المحتوى</a></li>
                                                        <li><a class="dropdown-item py-2 text-danger" href="javascript:void(0)" @click="confirmDelete('file', file)"><i class="fas fa-trash me-2"></i>حذف المحتوى</a></li>
                                                    </ul>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Empty State -->
                    <div class="text-center py-5 my-3" x-show="currentFolders.length === 0 && currentFiles.length === 0">
                        <i class="fas fa-folder-open fa-4x text-muted opacity-50 mb-3"></i>
                        <h6 class="text-muted fw-bold">هذا المجلد فارغ حالياً</h6>
                        <p class="text-muted fs-7">اضغط على زر (جديد) لإضافة مجلدات أو ملفات هنا</p>
                        <div class="d-flex justify-content-center gap-2 mt-3">
                            <button class="btn btn-outline-primary btn-sm" @click="openUploadModal()">
                                <i class="fas fa-file-upload me-1"></i> رفع محتوى فردي
                            </button>
                            <button class="btn btn-primary btn-sm" @click="openBulkUploadModal()">
                                <i class="fas fa-layer-group me-1"></i> رفع محتويات / دروس
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Custom Right-Click Context Menu -->
    <div class="custom-context-menu shadow border-0"
         x-show="contextMenu.visible"
         @click.away="contextMenu.visible = false"
         :style="'top: ' + contextMenu.y + 'px; left: ' + contextMenu.x + 'px;'"
         x-transition>
         
        <div class="context-menu-header text-muted py-1 px-3 border-bottom fs-7" x-text="'العنصر: ' + contextMenu.item.title"></div>
        <ul class="list-unstyled mb-0 py-1">
            <template x-if="contextMenu.type === 'folder'">
                <li>
                    <a class="context-item py-2 px-3" href="javascript:void(0)" @click="openRenameFolderModal(contextMenu.item)">
                        <i class="fas fa-edit me-2"></i>تغيير الاسم
                    </a>
                </li>
                <li>
                    <a class="context-item py-2 px-3" href="javascript:void(0)" @click="toggleFolderPublish(contextMenu.item); contextMenu.visible = false">
                        <i class="fas me-2" :class="contextMenu.item.is_published !== false ? 'fa-eye-slash text-warning' : 'fa-eye text-success'"></i>
                        <span x-text="contextMenu.item.is_published !== false ? 'تحويل لمسودة (إخفاء)' : 'نشر المجلد (إظهار)'"></span>
                    </a>
                </li>
            </template>
            <template x-if="contextMenu.type === 'file'">
                                                <li>
                                                    <a class="context-item py-2 px-3" href="javascript:void(0)" @click="openPreviewModal(contextMenu.item)">
                                                        <i class="fas fa-eye me-2 text-primary"></i>معاينة المحتوى
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="context-item py-2 px-3" href="javascript:void(0)" @click="openEditFileModal(contextMenu.item)">
                                                        <i class="fas fa-edit me-2"></i>تعديل المحتوى
                                                    </a>
                                                </li>
                                            </template>
            <li>
                <a class="context-item py-2 px-3 text-danger" href="javascript:void(0)" @click="confirmDelete(contextMenu.type, contextMenu.item)">
                    <i class="fas fa-trash me-2"></i>حذف
                </a>
            </li>
        </ul>
    </div>

    <!-- Create Folder Modal -->
    <template x-teleport="body">
        <div class="modal fade" id="createFolderModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">مجلد جديد</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form @submit.prevent="createFolder()">
                        <div class="modal-body py-4">
                            <div class="mb-3">
                                <label for="newFolderName" class="form-label fw-bold">اسم المجلد</label>
                                <input type="text" class="form-control" id="newFolderName" x-model="modalForms.folder.title" placeholder="اكتب اسم المجلد..." required>
                            </div>
                            <div class="mb-3">
                                @php
                                    $currencyMap = [
                                        'USD' => 'بالدولار',
                                        'EGP' => 'بالجنيه المصري',
                                        'SAR' => 'بالريال السعودي',
                                        'EUR' => 'باليورو',
                                        'GBP' => 'بالجنيه الإسترليني',
                                    ];
                                    $currentCurrency = \App\Models\Setting::getCached()->default_currency ?? 'USD';
                                    $currencyLabel = $currencyMap[$currentCurrency] ?? "بـ $currentCurrency";
                                @endphp
                                <label for="newFolderPrice" class="form-label fw-bold">سعر المجلد كامل (اختياري - كباقة {{ $currencyLabel }})</label>
                                <input type="number" class="form-control" id="newFolderPrice" step="0.01" min="0" x-model="modalForms.folder.price" placeholder="0.00">
                                <div class="form-text text-muted">اتركه فارغاً لكي لا يكون المجلد قابلاً للشراء كباقة واحدة.</div>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="newFolderPublished" x-model="modalForms.folder.is_published">
                                <label class="form-check-label fw-bold" for="newFolderPublished">نشر المجلد (ظاهر للطلاب)</label>
                                <div class="form-text text-muted">عند إيقاف التفعيل يصبح المجلد «مسودة» ومخفياً عن الطلاب.</div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                            <button type="submit" class="btn btn-primary">إنشاء المجلد</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </template>

    <!-- Rename Folder Modal -->
    <template x-teleport="body">
        <div class="modal fade" id="renameFolderModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">إعادة تسمية المجلد</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form @submit.prevent="renameFolder()">
                        <div class="modal-body py-4">
                            <div class="mb-3">
                                <label for="renameFolderInput" class="form-label fw-bold">اسم المجلد الجديد</label>
                                <input type="text" class="form-control" id="renameFolderInput" x-model="modalForms.rename.title" required>
                            </div>
                            <div class="mb-3">
                                @php
                                    $currentCurrency = \App\Models\Setting::getCached()->default_currency ?? 'USD';
                                    $currencyLabel = $currencyMap[$currentCurrency] ?? "بـ $currentCurrency";
                                @endphp
                                <label for="renameFolderPrice" class="form-label fw-bold">سعر المجلد كامل (اختياري - كباقة {{ $currencyLabel }})</label>
                                <input type="number" class="form-control" id="renameFolderPrice" step="0.01" min="0" x-model="modalForms.rename.price" placeholder="0.00">
                                <div class="form-text text-muted">اتركه فارغاً لكي لا يكون المجلد قابلاً للشراء كباقة واحدة.</div>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="renameFolderPublished" x-model="modalForms.rename.is_published">
                                <label class="form-check-label fw-bold" for="renameFolderPublished">نشر المجلد (ظاهر للطلاب)</label>
                                <div class="form-text text-muted">عند إيقاف التفعيل يصبح المجلد «مسودة» ومخفياً عن الطلاب.</div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                            <button type="submit" class="btn btn-primary">تحديث</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </template>

    <!-- Upload/Edit Content File Modal -->
    <template x-teleport="body">
        <div class="modal fade" id="uploadFileModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" x-text="modalForms.file.isEdit ? 'تعديل المحتوى' : 'إضافة محتوى / درس جديد'"></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" :disabled="modalForms.file.isUploading"></button>
                    </div>
                    <form @submit.prevent="submitFileForm()">
                        <div class="modal-body py-4">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="fileTitle" class="form-label fw-bold">عنوان الدرس / المحتوى</label>
                                    <input type="text" class="form-control" id="fileTitle" x-model="modalForms.file.title" placeholder="اكتب العنوان..." required>
                                </div>
                                
                                <div class="col-md-6">
                                    <label for="fileType" class="form-label fw-bold">نوع المحتوى</label>
                                    <select class="form-select" id="fileType" x-model="modalForms.file.file_type" required>
                                        <option value="video">فيديو (Video)</option>
                                        <option value="pdf">ملف PDF</option>
                                        <option value="document">مستند نصي / ملف</option>
                                        <option value="quiz">اختبار (Quiz)</option>
                                        <option value="image">صورة (Image)</option>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label for="fileDescription" class="form-label fw-bold">الوصف / النص المصاحب</label>
                                    <textarea class="form-control" id="fileDescription" rows="3" x-model="modalForms.file.content" placeholder="اكتب شرحاً أو تفاصيل إضافية للمحتوى..."></textarea>
                                </div>

                                <div class="col-md-6" x-show="modalForms.file.file_type === 'video'">
                                    <label for="videoUrl" class="form-label fw-bold">رابط فيديو خارجي (يوتيوب/فيميو/تيليجرام/درايف)</label>
                                    <input type="url" class="form-control" id="videoUrl" x-model="modalForms.file.video_url" placeholder="https://youtube.com/...">
                                </div>

                                <div class="col-md-6" x-show="modalForms.file.file_type === 'video'">
                                    <label for="videoDuration" class="form-label fw-bold">مدة الفيديو (بالدقائق)</label>
                                    <input type="number" class="form-control" id="videoDuration" x-model="modalForms.file.video_duration" min="0">
                                </div>

                                <div class="col-md-6">
                                    @php
                                        $currencyMap = [
                                            'USD' => 'بالدولار',
                                            'EGP' => 'بالجنيه المصري',
                                            'SAR' => 'بالريال السعودي',
                                            'EUR' => 'باليورو',
                                            'GBP' => 'بالجنيه الإسترليني',
                                        ];
                                        $currentCurrency = \App\Models\Setting::getCached()->default_currency ?? 'USD';
                                        $currencyLabel = $currencyMap[$currentCurrency] ?? "بـ $currentCurrency";
                                    @endphp
                                    <label for="filePrice" class="form-label fw-bold">سعر الدرس (إذا كان منفصلاً {{ $currencyLabel }})</label>
                                    <input type="number" class="form-control" id="filePrice" step="0.01" min="0" x-model="modalForms.file.price" placeholder="0.00">
                                </div>

                                <div class="col-md-3 mt-4">
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" id="fileIsFree" x-model="modalForms.file.is_free">
                                        <label class="form-check-label fw-bold" for="fileIsFree">درس مجاني (Free)</label>
                                    </div>
                                </div>

                                <div class="col-md-3 mt-4">
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" id="fileIsActive" x-model="modalForms.file.is_active">
                                        <label class="form-check-label fw-bold" for="fileIsActive">نشط / منشور</label>
                                    </div>
                                </div>

                                <!-- Exam Dropdown for Quiz Type -->
                                <div class="col-12 mt-3" x-show="modalForms.file.file_type === 'quiz'">
                                    <label for="fileExamId" class="form-label fw-bold">اختر الاختبار المربوط بهذا الدرس</label>
                                    <select class="form-select" id="fileExamId" x-model="modalForms.file.exam_id">
                                        <option value="">-- اختر اختباراً --</option>
                                        @foreach($courseExams as $exam)
                                            <option value="{{ $exam->id }}">{{ $exam->title }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Prerequisite Settings -->
                                <div class="col-12 mt-3 border-top pt-3">
                                    <h6 class="fw-bold text-dark mb-2"><i class="fas fa-lock me-1"></i> شروط العبور (متطلبات مسبقة لهذا الدرس)</h6>
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <label for="prereqExam" class="form-label small fw-bold">اختبار متطلب مسبق</label>
                                            <select class="form-select" id="prereqExam" x-model="modalForms.file.prerequisite_exam_id">
                                                <option value="">-- بدون اختبار متطلب --</option>
                                                @foreach($courseExams as $exam)
                                                    <option value="{{ $exam->id }}">{{ $exam->title }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label for="prereqPercentage" class="form-label small fw-bold">نسبة المرور (%)</label>
                                            <input type="number" class="form-control" id="prereqPercentage" x-model.number="modalForms.file.required_pass_percentage" min="0" max="100">
                                        </div>
                                        <div class="col-md-3 mt-4">
                                            <div class="form-check form-switch mt-2">
                                                <input class="form-check-input" type="checkbox" id="prereqMandatory" x-model="modalForms.file.is_prerequisite_mandatory">
                                                <label class="form-check-label fw-bold small" for="prereqMandatory">إجباري</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- File Attachment -->
                                <div class="col-12 mt-3" x-show="modalForms.file.file_type !== 'quiz'">
                                    <label for="lessonFile" class="form-label fw-bold">
                                        <span x-show="modalForms.file.file_type === 'video'">ملف الفيديو (فيديو)</span>
                                        <span x-show="modalForms.file.file_type === 'pdf'">ملف PDF</span>
                                        <span x-show="modalForms.file.file_type === 'image'">ملف الصورة</span>
                                        <span x-show="modalForms.file.file_type === 'document'">ملف المستند / المرفق</span>
                                    </label>
                                    <input type="file" class="form-control" id="lessonFile" @change="handleFileSelect($event)" :disabled="modalForms.file.isUploading">
                                    <small class="text-muted mt-1 d-block" x-show="modalForms.file.isEdit">اترك الحقل فارغاً إذا كنت لا تريد استبدال الملف الحالي.</small>
                                </div>

                                <!-- Real-time Upload Progress Bar -->
                                <div class="col-12 mt-3" x-show="modalForms.file.isUploading" x-transition>
                                    <div class="card border border-primary-subtle bg-primary bg-opacity-10 shadow-sm">
                                        <div class="card-body p-3">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="spinner-border spinner-border-sm text-primary" role="status" x-show="modalForms.file.uploadProgress < 100"></div>
                                                    <i class="fas fa-check-circle text-success" x-show="modalForms.file.uploadProgress >= 100"></i>
                                                    <span class="fw-bold fs-7 text-dark" x-text="modalForms.file.uploadStatus"></span>
                                                </div>
                                                <span class="badge bg-primary fs-7" x-text="modalForms.file.uploadProgress + '%'"></span>
                                            </div>
                                            
                                            <div class="progress" style="height: 12px; border-radius: 6px;">
                                                <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" 
                                                     role="progressbar" 
                                                     :style="'width: ' + modalForms.file.uploadProgress + '%;'"
                                                     :aria-valuenow="modalForms.file.uploadProgress" 
                                                     aria-valuemin="0" 
                                                     aria-valuemax="100"></div>
                                            </div>

                                            <div class="d-flex justify-content-between align-items-center mt-2 fs-8 text-muted" x-show="modalForms.file.totalBytes > 0">
                                                <span>
                                                    تم رفع: <strong x-text="formatFileSize(modalForms.file.uploadedBytes)"></strong> من <strong x-text="formatFileSize(modalForms.file.totalBytes)"></strong>
                                                </span>
                                                <span class="text-warning-emphasis fw-medium">
                                                    <i class="fas fa-exclamation-triangle me-1"></i> يُرجى عدم إغلاق النافذة أثناء الرفع
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" :disabled="modalForms.file.isUploading">إلغاء</button>
                            <button type="submit" class="btn btn-primary" :disabled="modalForms.file.isUploading">
                                <span class="spinner-border spinner-border-sm me-1" x-show="modalForms.file.isUploading"></span>
                                <i class="fas fa-cloud-upload-alt me-1" x-show="!modalForms.file.isUploading"></i>
                                <span x-show="modalForms.file.isUploading" x-text="modalForms.file.uploadProgress < 100 ? ('جاري الرفع ' + modalForms.file.uploadProgress + '%') : 'جاري الحفظ...'"></span>
                                <span x-show="!modalForms.file.isUploading" x-text="modalForms.file.isEdit ? 'تحديث المحتوى' : 'حفظ المحتوى'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </template>

    <!-- Bulk Upload Content Files Modal -->
    <template x-teleport="body">
        <div class="modal fade" id="bulkUploadModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-light">
                        <div class="d-flex align-items-center gap-2">
                            <div class="p-2 bg-primary bg-opacity-10 text-primary rounded-3">
                                <i class="fas fa-layer-group fa-lg"></i>
                            </div>
                            <div>
                                <h5 class="modal-title fw-bold mb-0">رفع محتويات / دروس متعددة</h5>
                                <div class="fs-7 text-muted mt-1">
                                    <span>المجلد الحالي: </span>
                                    <template x-if="currentFolderName">
                                        <span class="badge bg-warning bg-opacity-10 text-dark border border-warning-subtle">
                                            <i class="fas fa-folder text-warning me-1"></i>
                                            <span x-text="currentFolderName"></span>
                                        </span>
                                    </template>
                                    <template x-if="!currentFolderName">
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border">
                                            <i class="fas fa-home me-1"></i>
                                            المجلد الرئيسي
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" :disabled="bulkUpload.isUploading"></button>
                    </div>
                    <div class="modal-body p-4">
                        <!-- Dropzone Area -->
                        <div class="bulk-dropzone p-4 text-center rounded-3 mb-3"
                             :class="{ 'is-dragover': bulkUpload.isDraggingOver }"
                             @dragenter.prevent="bulkDragEnter($event)"
                             @dragover.prevent="bulkDragOver($event)"
                             @dragleave.prevent="bulkDragLeave($event)"
                             @drop.prevent="handleBulkFileDrop($event)"
                             @click="$refs.bulkFileInput.click()"
                             style="cursor: pointer;">
                            
                            <input type="file" multiple x-ref="bulkFileInput" @change="handleBulkFileSelect($event)" class="d-none">
                            
                            <div class="py-3">
                                <i class="fas fa-cloud-upload-alt fa-3x mb-3 dropzone-icon" 
                                   :class="bulkUpload.isDraggingOver ? 'text-primary' : 'text-primary'"></i>
                                
                                <h6 class="fw-bold mb-1 dropzone-title" x-show="!bulkUpload.isDraggingOver">اضغط هنا لاختيار الملفات أو اسحبها وأفلتها هنا</h6>
                                <h5 class="fw-bold mb-1 dropzone-title text-primary" x-show="bulkUpload.isDraggingOver">أفلت الملفات هنا الآن للرفع! 📥</h5>
                                
                                <p class="text-muted fs-7 mb-0" x-show="!bulkUpload.isDraggingOver">يمكنك رفع عدة ملفات معاً (فيديوهات، ملفات PDF، مستندات، صور)</p>
                                <p class="text-primary fs-7 mb-0 fw-semibold" x-show="bulkUpload.isDraggingOver">اترك زر الماوس لإضافة الملفات إلى القائمة فوراً</p>
                                
                                <span class="badge mt-2"
                                      :class="bulkUpload.isDraggingOver ? 'bg-primary text-white shadow' : 'bg-info bg-opacity-10 text-info'">
                                    <i class="fas fa-magic me-1"></i>
                                    سيتم تسمية الدروس تلقائياً بنفس اسم الملف وتحديد نوعها من الامتداد
                                </span>
                            </div>
                        </div>

                        <!-- Progress Bar (shown when uploading or completed) -->
                        <div class="mb-4" x-show="bulkUpload.isUploading || bulkUpload.completedCount > 0" x-transition>
                            <div class="d-flex justify-content-between align-items-center mb-1 fs-7">
                                <span class="fw-bold text-dark">
                                    تقدم الرفع:
                                    <span x-text="bulkUpload.completedCount"></span> من <span x-text="bulkUpload.files.length"></span> ملف
                                </span>
                                <span class="fw-bold text-primary" x-text="bulkOverallProgress + '%'"></span>
                            </div>
                            <div class="progress" style="height: 10px; border-radius: 6px;">
                                <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" 
                                     role="progressbar" 
                                     :style="'width: ' + bulkOverallProgress + '%;'"></div>
                            </div>
                        </div>

                        <!-- Selected Files List -->
                        <div x-show="bulkUpload.files.length > 0" x-transition>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold fs-7 text-muted">
                                    الملفات المحددة (<span x-text="bulkUpload.files.length"></span>)
                                </span>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-primary" @click="$refs.bulkFileInput.click()" :disabled="bulkUpload.isUploading">
                                        <i class="fas fa-plus me-1"></i> إضافة المزيد من الملفات
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" @click="clearBulkFiles()" :disabled="bulkUpload.isUploading">
                                        <i class="fas fa-trash-alt me-1"></i> تفريغ القائمة
                                    </button>
                                </div>
                            </div>

                            <div class="bulk-files-list overflow-auto border rounded-3" style="max-height: 280px;">
                                <table class="table table-hover align-middle mb-0 fs-7">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th style="width: 40px;">#</th>
                                            <th>اسم الملف / الدرس</th>
                                            <th>النوع</th>
                                            <th>الحجم</th>
                                            <th class="text-center" style="width: 140px;">الحالة</th>
                                            <th style="width: 50px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="(item, index) in bulkUpload.files" :key="index">
                                            <tr>
                                                <td class="text-muted" x-text="index + 1"></td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <i class="fas" :class="getFileIconClass(item.fileType) + ' ' + getFileColorClass(item.fileType)"></i>
                                                        <div class="text-truncate" style="max-width: 250px;" :title="item.file.name">
                                                            <strong x-text="item.title"></strong>
                                                            <div class="fs-8 text-muted" x-text="item.file.name"></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge" :class="getBulkTypeBadgeClass(item.fileType)" x-text="getBulkTypeLabel(item.fileType)"></span>
                                                </td>
                                                <td class="text-muted" x-text="formatFileSize(item.file.size)"></td>
                                                <td class="text-center">
                                                    <!-- Pending -->
                                                    <template x-if="item.status === 'pending'">
                                                        <span class="badge bg-secondary-subtle text-secondary border">في الانتظار</span>
                                                    </template>
                                                    <!-- Uploading -->
                                                    <template x-if="item.status === 'uploading'">
                                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                                            <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                                                            <span class="text-primary fw-bold" x-text="item.progress + '%'"></span>
                                                        </div>
                                                    </template>
                                                    <!-- Success -->
                                                    <template x-if="item.status === 'success'">
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                            <i class="fas fa-check-circle me-1"></i> تم الرفع
                                                        </span>
                                                    </template>
                                                    <!-- Error -->
                                                    <template x-if="item.status === 'error'">
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle" :title="item.error">
                                                            <i class="fas fa-exclamation-circle me-1"></i> فشل
                                                        </span>
                                                    </template>
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-link text-danger p-0" 
                                                            x-show="item.status === 'pending' && !bulkUpload.isUploading" 
                                                            @click="removeBulkFile(index)">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" :disabled="bulkUpload.isUploading">
                            <span x-text="bulkUploadAllDone ? 'إغلاق' : 'إلغاء'"></span>
                        </button>
                        <template x-if="!bulkUploadAllDone">
                            <button type="button" class="btn btn-primary" 
                                    @click="startBulkUpload()" 
                                    :disabled="bulkUpload.isUploading || bulkPendingCount === 0">
                                <span x-show="bulkUpload.isUploading" class="spinner-border spinner-border-sm me-1"></span>
                                <i x-show="!bulkUpload.isUploading" class="fas fa-cloud-upload-alt me-1"></i>
                                <span x-text="bulkUpload.isUploading ? 'جاري الرفع...' : ('بدء رفع الملفات (' + bulkPendingCount + ')')"></span>
                            </button>
                        </template>
                        <template x-if="bulkUploadAllDone">
                            <button type="button" class="btn btn-success" data-bs-dismiss="modal">
                                <i class="fas fa-check-double me-1"></i> تم الانتهاء
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <!-- Delete Confirmation Modal -->
    <template x-teleport="body">
        <div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title fw-bold"><i class="fas fa-exclamation-triangle me-2"></i>تأكيد الحذف</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body py-4">
                        <p class="mb-0 fw-medium">هل أنت متأكد تماماً من حذف هذا العنصر؟</p>
                        <p class="text-danger mt-2 mb-0 fs-7" x-show="modalForms.delete.type === 'folder'">
                            <i class="fas fa-info-circle me-1"></i>
                            تحذير: سيتم حذف المجلد وكافة المجلدات والملفات الفرعية بداخله تلقائياً!
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="button" class="btn btn-danger" @click="executeDelete()">نعم، احذف العنصر</button>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <!-- Preview Content File Modal -->
    <template x-teleport="body">
        <div class="modal fade" id="previewFileModal" tabindex="-1" aria-hidden="true" @hide.bs.modal="stopVideo()">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-light">
                        <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2">
                            <i class="fas" :class="getFileIconClass(previewFile.file_type) + ' ' + getFileColorClass(previewFile.file_type)"></i>
                            <span x-text="previewFile.title"></span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" @click="stopVideo()"></button>
                    </div>
                    <div class="modal-body py-4">
                        <!-- Video Display -->
                        <template x-if="previewFile.file_type === 'video'">
                            <div class="mb-4">
                                <div class="ratio ratio-16x9 rounded overflow-hidden bg-black shadow-sm">
                                    <!-- External video player -->
                                    <template x-if="previewFile.video_embed_url">
                                        <iframe :src="previewFile.video_embed_url"
                                                frameborder="0"
                                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                                allowfullscreen>
                                        </iframe>
                                    </template>
                                    <!-- Local video player or external video url -->
                                    <template x-if="!previewFile.video_embed_url && (previewFile.video_url || previewFile.file_url)">
                                        <video id="previewModalVideo" controls class="w-100 h-100">
                                            <source :src="previewFile.file_url || previewFile.video_url" type="video/mp4">
                                            متصفحك لا يدعم تشغيل الفيديو
                                        </video>
                                    </template>
                                    <template x-if="!previewFile.video_embed_url && !previewFile.video_url && !previewFile.file_url">
                                        <div class="d-flex align-items-center justify-content-center text-white h-100 bg-dark">
                                            <span>لا يوجد ملف فيديو مرفوع أو رابط فيديو خارجي</span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <!-- Image Display -->
                        <template x-if="previewFile.file_type === 'image' && previewFile.file_url">
                            <div class="mb-4 text-center">
                                <img :src="previewFile.file_url" class="img-fluid rounded shadow-sm" style="max-height: 400px;" alt="معاينة الصورة">
                            </div>
                        </template>

                        <!-- PDF Display -->
                        <template x-if="previewFile.file_type === 'pdf' && previewFile.file_url">
                            <div class="mb-4">
                                <div class="ratio ratio-4x3 rounded overflow-hidden border">
                                    <iframe :src="previewFile.file_url" class="w-100 h-100"></iframe>
                                </div>
                            </div>
                        </template>

                        <!-- Details Section -->
                        <div class="row g-3">
                            <div class="col-md-8">
                                <h6 class="fw-bold mb-2">الوصف / النص المصاحب:</h6>
                                <div class="p-3 bg-light rounded text-secondary" style="min-height: 100px; white-space: pre-line;" x-text="previewFile.content || 'لا يوجد وصف مضاف لهذا الدرس.'"></div>
                            </div>
                            <div class="col-md-4">
                                <h6 class="fw-bold mb-2">معلومات الدرس:</h6>
                                <ul class="list-group list-group-flush border rounded">
                                    <li class="list-group-item d-flex justify-content-between align-items-center fs-7">
                                        <span class="text-muted">نوع المحتوى:</span>
                                        <span class="fw-bold text-capitalize" x-text="previewFile.file_type"></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center fs-7" x-show="previewFile.file_name">
                                        <span class="text-muted">اسم الملف:</span>
                                        <span class="fw-bold text-truncate" style="max-width: 120px;" x-text="previewFile.file_name" :title="previewFile.file_name"></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center fs-7" x-show="previewFile.file_size">
                                        <span class="text-muted">حجم الملف:</span>
                                        <span class="fw-bold" x-text="previewFile.file_size"></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center fs-7">
                                        <span class="text-muted">السعر:</span>
                                        <template x-if="previewFile.is_free">
                                            <span class="badge bg-primary">مجاني</span>
                                        </template>
                                        <template x-if="!previewFile.is_free">
                                            <span class="fw-bold text-success" x-text="previewFile.price ? previewFile.price + ' ' + currency : '0.00 ' + currency"></span>
                                        </template>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center fs-7">
                                        <span class="text-muted">الحالة:</span>
                                        <span class="badge" :class="previewFile.is_active ? 'bg-success' : 'bg-secondary'" x-text="previewFile.is_active ? 'نشط' : 'مسودة'"></span>
                                    </li>
                                </ul>
                                <template x-if="previewFile.file_url">
                                    <a :href="previewFile.file_url" target="_blank" class="btn btn-outline-primary btn-sm w-100 mt-3 d-flex align-items-center justify-content-center gap-1">
                                        <i class="fas fa-external-link-alt"></i>
                                        <span>عرض الملف في علامة تبويب جديدة</span>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" @click="stopVideo()">إغلاق المعاينة</button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>

<style>
/* CSS styles for premium File Explorer */
.file-explorer-container {
    position: relative;
    font-family: 'Cairo', sans-serif;
    direction: rtl;
}

.explorer-loading-overlay {
    position: absolute;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(5px);
    z-index: 1050;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    border-radius: var(--border-radius);
    min-height: 400px;
}

[data-bs-theme="dark"] .explorer-loading-overlay {
    background: rgba(30, 41, 59, 0.85);
}

.sidebar-explorer-card, .main-explorer-card {
    border-radius: var(--border-radius);
    overflow: hidden;
}

.scrollable-sidebar {
    max-height: 500px;
    overflow-y: auto;
}

.sidebar-folder-node {
    padding: 10px 14px;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.25s ease;
    user-select: none;
    font-weight: 500;
    color: #475569;
}

.sidebar-folder-node:hover {
    background-color: rgba(99, 102, 241, 0.08);
    color: var(--primary-color);
}

.sidebar-folder-node.active {
    background-color: rgba(99, 102, 241, 0.15) !important;
    color: var(--primary-dark) !important;
    font-weight: 700;
}

.toggle-expand-btn {
    width: 20px;
    height: 20px;
    line-height: 20px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 4px;
    transition: background-color 0.2s;
}

.toggle-expand-btn:hover {
    background-color: rgba(0,0,0,0.05);
}

/* Breadcrumbs style */
.explorer-breadcrumbs {
    display: flex;
    flex-wrap: wrap;
    padding: 0;
    list-style: none;
}

.explorer-breadcrumbs .breadcrumb-item {
    font-weight: 600;
    font-size: 0.95rem;
}

.explorer-breadcrumbs .breadcrumb-item a {
    color: #475569;
    text-decoration: none;
    transition: color 0.2s;
}

.explorer-breadcrumbs .breadcrumb-item a:hover {
    color: var(--primary-color);
}

.explorer-breadcrumbs .breadcrumb-item + .breadcrumb-item::before {
    content: "◀" !important;
    font-size: 0.65rem;
    color: #94a3b8;
    vertical-align: middle;
    margin: 0 8px;
}

/* Grid layout items */
.folder-grid-card, .file-grid-card {
    border: 1.5px solid #f1f5f9;
    border-radius: 12px;
    padding: 18px;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    position: relative;
    background-color: #fff;
    user-select: none;
    z-index: 1;
}

.folder-grid-card:hover, .file-grid-card:hover {
    border-color: rgba(99, 102, 241, 0.4);
    box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.15);
    transform: translateY(-3px);
    z-index: 5;
}

/* Ensure open dropdown menus are ALWAYS layered above all other cards */
.folder-grid-card:has(.dropdown.show),
.folder-grid-card:has(.dropdown-menu.show),
.file-grid-card:has(.dropdown.show),
.file-grid-card:has(.dropdown-menu.show),
.folder-grid-card:focus-within,
.file-grid-card:focus-within {
    z-index: 1050 !important;
}

.row > .col:has(.dropdown.show),
.row > .col:has(.dropdown-menu.show),
.row > .col:focus-within {
    z-index: 1050 !important;
    position: relative;
}

.folder-grid-card .dropdown,
.file-grid-card .dropdown {
    position: relative;
    z-index: 1055;
}

.folder-grid-card .dropdown-menu,
.file-grid-card .dropdown-menu {
    z-index: 1060 !important;
}

/* Clickable Action Button (3 dots) */
.card-action-btn {
    width: 36px;
    height: 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    color: #64748b;
    background: transparent;
    border: none;
    padding: 0;
    cursor: pointer;
    font-size: 1.15rem;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

.folder-grid-card .card-action-btn,
.file-grid-card .card-action-btn {
    margin-inline-end: -10px;
    margin-block-start: -6px;
}

.card-action-btn:hover,
.card-action-btn:focus-visible,
.card-action-btn[aria-expanded="true"],
.dropdown.show > .card-action-btn {
    background-color: rgba(99, 102, 241, 0.12);
    color: var(--primary-color) !important;
}

[data-bs-theme="dark"] .card-action-btn {
    color: #94a3b8;
}

[data-bs-theme="dark"] .card-action-btn:hover,
[data-bs-theme="dark"] .card-action-btn:focus-visible,
[data-bs-theme="dark"] .card-action-btn[aria-expanded="true"],
[data-bs-theme="dark"] .dropdown.show > .card-action-btn {
    background-color: rgba(255, 255, 255, 0.12);
    color: #f8fafc !important;
}

[data-bs-theme="dark"] .folder-grid-card, 
[data-bs-theme="dark"] .file-grid-card {
    background-color: #1e293b;
    border-color: #334155;
}

.folder-grid-card.dragging, .file-grid-card.dragging {
    opacity: 0.4;
    border-style: dashed;
}

.folder-title, .file-title {
    font-size: 0.95rem;
    font-weight: 600;
    color: #1e293b;
}

[data-bs-theme="dark"] .folder-title, 
[data-bs-theme="dark"] .file-title {
    color: #f8fafc;
}

.file-type-icon {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.file-type-icon-sm {
    width: 28px;
    height: 28px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.9rem;
}

/* File explorer categories colors */
.icon-video { background-color: rgba(239, 68, 68, 0.1) !important; color: #ef4444 !important; }
.icon-pdf { background-color: rgba(225, 29, 72, 0.1) !important; color: #e11d48 !important; }
.icon-document { background-color: rgba(59, 130, 246, 0.1) !important; color: #3b82f6 !important; }
.icon-quiz { background-color: rgba(16, 185, 129, 0.1) !important; color: #10b981 !important; }
.icon-image { background-color: rgba(245, 158, 11, 0.1) !important; color: #f59e0b !important; }
.icon-fallback { background-color: rgba(107, 114, 128, 0.1) !important; color: #6b7280 !important; }

/* Drag and drop targets visual cues */
.drag-target-node {
    background-color: rgba(99, 102, 241, 0.25) !important;
    border: 2px dashed var(--primary-color) !important;
    transform: scale(1.05);
}

.drag-target-workspace {
    border: 2.5px dashed var(--primary-color) !important;
    background-color: rgba(99, 102, 241, 0.04) !important;
}

/* Right Click Context Menu */
.custom-context-menu {
    position: fixed;
    z-index: 10000;
    width: 170px;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 8px;
    border: 1px solid rgba(0,0,0,0.08);
}

[data-bs-theme="dark"] .custom-context-menu {
    background: rgba(30, 41, 59, 0.95);
    border-color: rgba(255,255,255,0.08);
}

.context-item {
    display: flex;
    align-items: center;
    color: #475569;
    text-decoration: none;
    transition: all 0.2s;
}

.context-item:hover {
    background-color: rgba(99, 102, 241, 0.1);
    color: var(--primary-color);
}

/* Responsive Font Sizes */
.fs-7 { font-size: 0.8rem; }
.fs-8 { font-size: 0.72rem; }
.explorer-list-table th { font-weight: 700; color: #475569; }

/* Bulk Upload Dropzone & UI */
.bulk-dropzone {
    border: 2.5px dashed #94a3b8 !important;
    background-color: rgba(248, 250, 252, 0.8) !important;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
}
.bulk-dropzone * {
    pointer-events: none;
}
.bulk-dropzone .dropzone-icon {
    transition: transform 0.25s ease, color 0.25s ease;
}
.bulk-dropzone:hover {
    border-color: var(--primary-color) !important;
    background-color: rgba(99, 102, 241, 0.08) !important;
}

/* Active Drag Over State - Strong Visual Feedback */
.bulk-dropzone.is-dragover {
    border-color: #4f46e5 !important;
    border-style: solid !important;
    background-color: rgba(99, 102, 241, 0.18) !important;
    box-shadow: 0 0 25px rgba(99, 102, 241, 0.4), inset 0 0 15px rgba(99, 102, 241, 0.2) !important;
    transform: scale(1.02);
}
.bulk-dropzone.is-dragover .dropzone-icon {
    transform: scale(1.3) translateY(-6px);
    color: #4f46e5 !important;
}

[data-bs-theme="dark"] .bulk-dropzone {
    background-color: #1e293b !important;
    border-color: #475569 !important;
}
[data-bs-theme="dark"] .bulk-dropzone:hover {
    border-color: #818cf8 !important;
    background-color: rgba(99, 102, 241, 0.12) !important;
}
[data-bs-theme="dark"] .bulk-dropzone.is-dragover {
    border-color: #818cf8 !important;
    border-style: solid !important;
    background-color: rgba(99, 102, 241, 0.35) !important;
    box-shadow: 0 0 35px rgba(99, 102, 241, 0.6), inset 0 0 25px rgba(99, 102, 241, 0.3) !important;
    transform: scale(1.02);
}
[data-bs-theme="dark"] .bulk-dropzone.is-dragover .dropzone-icon {
    transform: scale(1.3) translateY(-6px);
    color: #a5b4fc !important;
}
[data-bs-theme="dark"] .bulk-dropzone.is-dragover .dropzone-title {
    color: #a5b4fc !important;
}
[data-bs-theme="dark"] .bulk-files-list {
    border-color: #334155 !important;
}
[data-bs-theme="dark"] .bulk-files-list table {
    color: #f8fafc;
}
</style>

<script>
// Alpine.js explorer controller
function fileExplorer(courseId, csrfToken, currency) {
    return {
        courseId: courseId,
        csrfToken: csrfToken,
        currency: currency,
        loading: false,
        viewMode: 'grid', // grid or list
        treeData: [],
        currentFolderId: null,
        expandedFolders: [],
        dragOverFolderId: null,
        draggedItem: null,
        
        // Bulk upload state
        bulkUpload: {
            files: [],
            isUploading: false,
            completedCount: 0,
            isDraggingOver: false
        },

        // Modal and forms state
        modalForms: {
            folder: { title: '', parent_id: null, price: '', is_published: true },
            rename: { id: null, type: 'folder', title: '', price: '', is_published: true },
            file: {
                id: null,
                title: '',
                content: '',
                file_type: 'video',
                video_url: '',
                video_duration: '',
                price: '',
                is_free: false,
                is_active: true,
                isEdit: false,
                isUploading: false,
                uploadProgress: 0,
                uploadStatus: '',
                uploadedBytes: 0,
                totalBytes: 0
            },
            delete: { type: 'folder', id: null }
        },
        
        selectedFileObject: null, // Holds actual File object to upload

        // Right-click context menu
        contextMenu: {
            visible: false,
            x: 0,
            y: 0,
            type: 'folder',
            item: {}
        },

        // Preview file state
        previewFile: {
            visible: false,
            title: '',
            content: '',
            file_type: 'video',
            video_url: '',
            video_embed_url: '',
            file_url: '',
            file_name: '',
            file_size: '',
            price: '',
            is_free: false,
            is_active: true
        },

        openPreviewModal(file) {
            this.previewFile = {
                title: file.title || '',
                content: file.content || '',
                file_type: file.file_type || 'video',
                video_url: file.video_url || '',
                video_embed_url: this.getVideoEmbedUrl(file.video_url),
                file_url: file.file_url || '',
                file_name: file.file_name || '',
                file_size: file.file_size || '',
                price: file.price || '',
                is_free: !!file.is_free,
                is_active: !!file.is_active
            };
            const modal = new bootstrap.Modal(document.getElementById('previewFileModal'));
            modal.show();
        },

        stopVideo() {
            const video = document.getElementById('previewModalVideo');
            if (video) {
                video.pause();
                video.currentTime = 0;
            }
            this.previewFile.video_embed_url = ''; // stops embed playbacks
        },

        getVideoEmbedUrl(url) {
            if (!url) return '';
            
            // YouTube
            if (url.includes('youtube.com') || url.includes('youtu.be')) {
                const regExp = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|\&v=)([^#\&\?]*).*/;
                const match = url.match(regExp);
                return (match && match[2].length === 11) ? 'https://www.youtube.com/embed/' + match[2] : '';
            }
            
            // Vimeo
            if (url.includes('vimeo.com')) {
                const regExp = /vimeo\.com\/(?:channels\/(?:\w+\/)?|groups\/(?:[^\/]*)\/videos\/|album\/(?:\d+)\/video\/|video\/|)(\d+)(?:$|[?&])/;
                const match = url.match(regExp);
                return match ? 'https://player.vimeo.com/video/' + match[1] : '';
            }
            
            // Telegram
            if (url.includes('t.me/') || url.includes('telegram.me/')) {
                const isPrivate = url.includes('/c/');
                const regExp = /(?:t\.me|telegram\.me)\/(?:c\/)?([^\/]+)\/(\d+)/i;
                const match = url.match(regExp);
                if (match) {
                    const channelId = match[1];
                    const messageId = match[2];
                    return isPrivate 
                        ? 'https://t.me/c/' + channelId + '/' + messageId + '?embed=1'
                        : 'https://t.me/' + channelId + '/' + messageId + '?embed=1';
                }
            }
            
            // Google Drive
            if (url.includes('drive.google.com') || url.includes('docs.google.com')) {
                const regExp = /(?:drive|docs)\.google\.com\/(?:file\/d\/|open\?id=)([a-zA-Z0-9_-]+)/;
                const match = url.match(regExp);
                return match ? 'https://drive.google.com/file/d/' + match[1] + '/preview' : '';
            }
            
            return '';
        },

        initExplorer() {
            this.fetchTree();
            
            // Close context menu on scroll or click elsewhere
            window.addEventListener('click', () => this.contextMenu.visible = false);
            window.addEventListener('contextmenu', () => this.contextMenu.visible = false);

            // Elevate z-index of card and parent column when dropdown is opened
            document.addEventListener('show.bs.dropdown', (e) => {
                const card = e.target.closest('.folder-grid-card, .file-grid-card');
                if (card) {
                    card.style.zIndex = '1050';
                    const col = card.closest('.col');
                    if (col) col.style.zIndex = '1050';
                }
            });
            document.addEventListener('hidden.bs.dropdown', (e) => {
                const card = e.target.closest('.folder-grid-card, .file-grid-card');
                if (card) {
                    card.style.zIndex = '';
                    const col = card.closest('.col');
                    if (col) col.style.zIndex = '';
                }
            });
        },

        fetchTree() {
            this.loading = true;
            fetch(`/api/courses/${this.courseId}/tree`)
                .then(res => {
                    if (!res.ok) throw new Error('API Error');
                    return res.json();
                })
                .then(data => {
                    this.treeData = data;
                })
                .catch(err => {
                    console.error('Error fetching tree:', err);
                })
                .finally(() => {
                    this.loading = false;
                });
        },

        // Helper to flatten folder hierarchy for sidebar
        get flatFolders() {
            const list = [];
            this.flattenTreeNodes(this.treeData, 0, list);
            return list;
        },

        flattenTreeNodes(nodes, depth, list) {
            nodes.forEach(node => {
                if (node.type === 'folder') {
                    const isExpanded = this.expandedFolders.includes(node.id);
                    list.push({
                        id: node.id,
                        title: node.title,
                        parent_id: node.parent_id,
                        price: node.price,
                        depth: depth,
                        expanded: isExpanded
                    });
                    
                    if (isExpanded && node.children) {
                        this.flattenTreeNodes(node.children, depth + 1, list);
                    }
                }
            });
        },

        // Filter current folder nodes
        get currentFolders() {
            const contents = this.currentContents;
            return contents.filter(item => item.type === 'folder');
        },

        // Filter current files
        get currentFiles() {
            const contents = this.currentContents;
            return contents.filter(item => item.type === 'file');
        },

        // Find active folder's contents in the tree data structure
        get currentContents() {
            if (this.currentFolderId === null) {
                return this.treeData;
            }
            const folder = this.findFolderById(this.treeData, this.currentFolderId);
            return folder ? folder.children : [];
        },

        findFolderById(nodes, id) {
            for (let node of nodes) {
                if (node.type === 'folder' && node.id === id) {
                    return node;
                }
                if (node.children) {
                    const found = this.findFolderById(node.children, id);
                    if (found) return found;
                }
            }
            return null;
        },

        // Breadcrumbs calculation
        get breadcrumbs() {
            if (this.currentFolderId === null) return [];
            const crumbs = [];
            this.buildBreadcrumbs(this.treeData, this.currentFolderId, crumbs);
            return crumbs.reverse();
        },

        buildBreadcrumbs(nodes, targetId, crumbs) {
            for (let node of nodes) {
                if (node.type === 'folder') {
                    if (node.id === targetId) {
                        crumbs.push({ id: node.id, title: node.title });
                        return true;
                    }
                    if (node.children) {
                        const found = this.buildBreadcrumbs(node.children, targetId, crumbs);
                        if (found) {
                            crumbs.push({ id: node.id, title: node.title });
                            return true;
                        }
                    }
                }
            }
            return false;
        },

        selectFolder(id) {
            this.currentFolderId = id;
            if (id && !this.expandedFolders.includes(id)) {
                this.expandedFolders.push(id);
            }
        },

        toggleFolder(id) {
            const idx = this.expandedFolders.indexOf(id);
            if (idx === -1) {
                this.expandedFolders.push(id);
            } else {
                this.expandedFolders.splice(idx, 1);
            }
        },

        // --- Drag and Drop Logic ---
        dragStart(e, type, item) {
            this.draggedItem = { type, id: item.id };
            e.dataTransfer.setData('text/plain', JSON.stringify(this.draggedItem));
        },

        dragEnd() {
            this.draggedItem = null;
            this.dragOverFolderId = null;
        },

        dragOverNode(folderId) {
            // Prevent dragging onto itself
            if (this.draggedItem && this.draggedItem.type === 'folder' && this.draggedItem.id === folderId) {
                return;
            }
            this.dragOverFolderId = folderId;
        },

        dragLeaveNode() {
            this.dragOverFolderId = null;
        },

        dropOnNode(folderId) {
            if (!this.draggedItem) return;
            const moved = this.draggedItem;
            this.dragOverFolderId = null;
            
            if (moved.type === 'folder' && moved.id === folderId) return;

            this.moveItemApi(moved.type, moved.id, folderId);
        },

        dragOverWorkspace() {
            // Drop on current folder (root or active folder)
            this.dragOverFolderId = this.currentFolderId;
        },

        dragLeaveWorkspace() {
            this.dragOverFolderId = null;
        },

        dropOnWorkspace() {
            if (!this.draggedItem) return;
            const moved = this.draggedItem;
            this.dragOverFolderId = null;
            
            // Move item to the current folder level
            this.moveItemApi(moved.type, moved.id, this.currentFolderId);
        },

        moveItemApi(type, id, targetFolderId) {
            this.loading = true;
            const url = type === 'folder' ? `/api/folders/${id}/move` : `/api/lessons/${id}/move`;
            const payload = {
                folder_id: targetFolderId,
                parent_id: targetFolderId
            };

            fetch(url, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                if (data.error) {
                    alert('خطأ: ' + data.error);
                }
                this.fetchTree();
            })
            .catch(err => {
                console.error(err);
                alert('حدث خطأ أثناء نقل العنصر');
            })
            .finally(() => {
                this.loading = false;
            });
        },

        // --- CRUD Modal Actions ---
        openCreateFolderModal() {
            this.modalForms.folder.title = '';
            this.modalForms.folder.price = '';
            this.modalForms.folder.is_published = true;
            this.modalForms.folder.parent_id = this.currentFolderId;
            const modal = new bootstrap.Modal(document.getElementById('createFolderModal'));
            modal.show();
        },

        createFolder() {
            this.loading = true;
            const modal = bootstrap.Modal.getInstance(document.getElementById('createFolderModal'));
            
            fetch(`/api/courses/${this.courseId}/folders`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                },
                body: JSON.stringify({
                    title: this.modalForms.folder.title,
                    parent_id: this.currentFolderId,
                    price: this.modalForms.folder.price,
                    is_published: this.modalForms.folder.is_published ? 1 : 0
                })
            })
            .then(res => res.json())
            .then(data => {
                modal.hide();
                if (data.success) {
                    if (this.currentFolderId && !this.expandedFolders.includes(this.currentFolderId)) {
                        this.expandedFolders.push(this.currentFolderId);
                    }
                    this.fetchTree();
                } else {
                    alert('خطأ أثناء إنشاء المجلد: ' + (data.error || ''));
                }
            })
            .catch(err => console.error(err))
            .finally(() => this.loading = false);
        },

        openRenameFolderModal(folder) {
            this.modalForms.rename.id = folder.id;
            this.modalForms.rename.title = folder.title;
            this.modalForms.rename.price = folder.price || '';
            this.modalForms.rename.is_published = folder.is_published !== false;
            const modal = new bootstrap.Modal(document.getElementById('renameFolderModal'));
            modal.show();
        },

        renameFolder() {
            this.loading = true;
            const modal = bootstrap.Modal.getInstance(document.getElementById('renameFolderModal'));
            
            fetch(`/api/folders/${this.modalForms.rename.id}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                },
                body: JSON.stringify({
                    title: this.modalForms.rename.title,
                    price: this.modalForms.rename.price,
                    is_published: this.modalForms.rename.is_published ? 1 : 0
                })
            })
            .then(res => res.json())
            .then(data => {
                modal.hide();
                this.fetchTree();
            })
            .catch(err => console.error(err))
            .finally(() => this.loading = false);
        },

        toggleFolderPublish(folder) {
            this.loading = true;
            const nextState = folder.is_published === false ? 1 : 0;

            fetch(`/api/folders/${folder.id}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                },
                body: JSON.stringify({
                    is_published: nextState
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.fetchTree();
                } else {
                    alert('تعذر تحديث حالة المجلد');
                }
            })
            .catch(err => console.error(err))
            .finally(() => this.loading = false);
        },

        openUploadModal() {
            this.modalForms.file = {
                id: null,
                title: '',
                content: '',
                file_type: 'video',
                video_url: '',
                video_duration: '',
                price: '',
                is_free: false,
                is_active: true,
                exam_id: '',
                prerequisite_exam_id: '',
                required_pass_percentage: 50,
                is_prerequisite_mandatory: true,
                isEdit: false,
                isUploading: false,
                uploadProgress: 0,
                uploadStatus: '',
                uploadedBytes: 0,
                totalBytes: 0
            };
            this.selectedFileObject = null;
            document.getElementById('lessonFile').value = ''; // Reset file input
            const modal = new bootstrap.Modal(document.getElementById('uploadFileModal'));
            modal.show();
        },

        openEditFileModal(file) {
            this.modalForms.file = {
                id: file.id,
                title: file.title,
                content: file.content || '',
                file_type: file.file_type || 'video',
                video_url: file.video_url || '',
                video_duration: file.video_duration || '',
                price: file.price || '',
                is_free: file.is_free,
                is_active: file.is_active,
                exam_id: file.exam_id || '',
                prerequisite_exam_id: file.prerequisite_exam_id || '',
                required_pass_percentage: file.required_pass_percentage !== undefined ? file.required_pass_percentage : 50,
                is_prerequisite_mandatory: file.is_prerequisite_mandatory !== undefined ? file.is_prerequisite_mandatory : true,
                isEdit: true,
                isUploading: false,
                uploadProgress: 0,
                uploadStatus: '',
                uploadedBytes: 0,
                totalBytes: 0
            };
            this.selectedFileObject = null;
            document.getElementById('lessonFile').value = ''; // Reset file input
            const modal = new bootstrap.Modal(document.getElementById('uploadFileModal'));
            modal.show();
        },

        handleFileSelect(e) {
            this.selectedFileObject = e.target.files[0];
        },

        submitFileForm() {
            this.loading = true;
            this.modalForms.file.isUploading = true;
            this.modalForms.file.uploadProgress = 0;
            this.modalForms.file.uploadStatus = this.selectedFileObject ? 'جاري رفع الملف...' : 'جاري حفظ البيانات...';
            
            const modalEl = document.getElementById('uploadFileModal');
            const modal = bootstrap.Modal.getInstance(modalEl);
            
            const formData = new FormData();
            formData.append('title', this.modalForms.file.title);
            formData.append('content', this.modalForms.file.content || '');
            formData.append('file_type', this.modalForms.file.file_type);
            formData.append('video_url', this.modalForms.file.video_url || '');
            formData.append('video_duration', this.modalForms.file.video_duration || '');
            formData.append('price', this.modalForms.file.price || '');
            formData.append('is_free', this.modalForms.file.is_free ? '1' : '0');
            formData.append('is_active', this.modalForms.file.is_active ? '1' : '0');
            formData.append('exam_id', this.modalForms.file.exam_id || '');
            formData.append('prerequisite_exam_id', this.modalForms.file.prerequisite_exam_id || '');
            formData.append('required_pass_percentage', this.modalForms.file.required_pass_percentage !== undefined ? this.modalForms.file.required_pass_percentage : '50');
            formData.append('is_prerequisite_mandatory', this.modalForms.file.is_prerequisite_mandatory ? '1' : '0');
            
            if (this.selectedFileObject) {
                formData.append('lesson_file', this.selectedFileObject);
            }

            if (!this.modalForms.file.isEdit) {
                // Add folder_id if creating new file
                if (this.currentFolderId) {
                    formData.append('folder_id', this.currentFolderId);
                }
            }

            const url = this.modalForms.file.isEdit 
                ? `/api/lessons/${this.modalForms.file.id}` 
                : `/api/courses/${this.courseId}/lessons`;

            // Note: Since Laravel PUT request doesn't natively parse FormData, we spoof it or use POST
            if (this.modalForms.file.isEdit) {
                formData.append('_method', 'PUT');
            }

            const xhr = new XMLHttpRequest();
            xhr.open('POST', url);
            xhr.setRequestHeader('X-CSRF-TOKEN', this.csrfToken);
            xhr.setRequestHeader('Accept', 'application/json');

            xhr.upload.onprogress = (e) => {
                if (e.lengthComputable) {
                    const percent = Math.round((e.loaded / e.total) * 100);
                    this.modalForms.file.uploadProgress = percent;
                    this.modalForms.file.uploadedBytes = e.loaded;
                    this.modalForms.file.totalBytes = e.total;
                    if (percent >= 100) {
                        this.modalForms.file.uploadStatus = 'اكتمل رفع الملف! جاري معالجة البيانات على السيرفر...';
                    } else {
                        this.modalForms.file.uploadStatus = `جاري رفع الملف (${percent}%)... يرجى الانتظار`;
                    }
                }
            };

            xhr.onload = () => {
                this.loading = false;
                this.modalForms.file.isUploading = false;
                let resData = null;
                try {
                    resData = JSON.parse(xhr.responseText);
                } catch (e) {}

                if (xhr.status >= 200 && xhr.status < 300) {
                    modal.hide();
                    this.fetchTree();
                } else {
                    const errorMsg = (resData && resData.message) 
                        || (resData && resData.error) 
                        || (resData && resData.errors ? Object.values(resData.errors).flat().join('\n') : null) 
                        || 'حدث خطأ غير معروف على السيرفر (' + xhr.status + ')';
                    alert('فشلت العملية: ' + errorMsg);
                }
            };

            xhr.onerror = () => {
                this.loading = false;
                this.modalForms.file.isUploading = false;
                alert('حدث خطأ في الاتصال بالسيرفر أثناء رفع الملف.');
            };

            xhr.send(formData);
        },

        confirmDelete(type, item) {
            this.modalForms.delete.type = type;
            this.modalForms.delete.id = item.id;
            const modal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
            modal.show();
        },

        executeDelete() {
            this.loading = true;
            const modal = bootstrap.Modal.getInstance(document.getElementById('deleteConfirmModal'));
            const type = this.modalForms.delete.type;
            const id = this.modalForms.delete.id;
            const url = type === 'folder' ? `/api/folders/${id}` : `/api/lessons/${id}`;

            fetch(url, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': this.csrfToken
                }
            })
            .then(res => res.json())
            .then(data => {
                modal.hide();
                this.fetchTree();
            })
            .catch(err => console.error(err))
            .finally(() => this.loading = false);
        },

        // --- Context Menu UI ---
        showContextMenu(e, type, item) {
            this.contextMenu.type = type;
            this.contextMenu.item = item;
            this.contextMenu.x = e.clientX;
            this.contextMenu.y = e.clientY;
            this.contextMenu.visible = true;
        },

        // --- File Utility Icons/Colors ---
        getFileIconClass(fileType) {
            switch(fileType) {
                case 'video': return 'fa-video';
                case 'pdf': return 'fa-file-pdf';
                case 'document': return 'fa-file-word';
                case 'quiz': return 'fa-question-circle';
                case 'image': return 'fa-file-image';
                default: return 'fa-file';
            }
        },

        getFileColorClass(fileType) {
            switch(fileType) {
                case 'video': return 'icon-video';
                case 'pdf': return 'icon-pdf';
                case 'document': return 'icon-document';
                case 'quiz': return 'icon-quiz';
                case 'image': return 'icon-image';
                default: return 'icon-fallback';
            }
        },

        // --- Bulk Upload Logic ---
        get currentFolderName() {
            if (!this.currentFolderId) return null;
            const folder = this.findFolderById(this.treeData, this.currentFolderId);
            return folder ? folder.title : null;
        },

        get bulkPendingCount() {
            return this.bulkUpload.files.filter(f => f.status === 'pending').length;
        },

        get bulkOverallProgress() {
            if (this.bulkUpload.files.length === 0) return 0;
            const total = this.bulkUpload.files.length * 100;
            const current = this.bulkUpload.files.reduce((acc, f) => {
                if (f.status === 'success' || f.status === 'error') return acc + 100;
                return acc + (f.progress || 0);
            }, 0);
            return Math.round((current / total) * 100);
        },

        get bulkUploadAllDone() {
            return this.bulkUpload.files.length > 0 && 
                   this.bulkPendingCount === 0 && 
                   !this.bulkUpload.isUploading;
        },

        openBulkUploadModal() {
            this.bulkUpload = {
                files: [],
                isUploading: false,
                completedCount: 0,
                isDraggingOver: false,
                dragCounter: 0
            };
            if (this.$refs && this.$refs.bulkFileInput) {
                this.$refs.bulkFileInput.value = '';
            }
            const modal = new bootstrap.Modal(document.getElementById('bulkUploadModal'));
            modal.show();
        },

        handleBulkFileSelect(e) {
            const selected = Array.from(e.target.files);
            this.addFilesToBulk(selected);
            e.target.value = '';
        },

        bulkDragEnter(e) {
            this.bulkUpload.dragCounter = (this.bulkUpload.dragCounter || 0) + 1;
            this.bulkUpload.isDraggingOver = true;
        },

        bulkDragOver(e) {
            e.dataTransfer.dropEffect = 'copy';
            this.bulkUpload.isDraggingOver = true;
        },

        bulkDragLeave(e) {
            this.bulkUpload.dragCounter = (this.bulkUpload.dragCounter || 1) - 1;
            if (this.bulkUpload.dragCounter <= 0) {
                this.bulkUpload.dragCounter = 0;
                this.bulkUpload.isDraggingOver = false;
            }
        },

        handleBulkFileDrop(e) {
            this.bulkUpload.dragCounter = 0;
            this.bulkUpload.isDraggingOver = false;
            if (e.dataTransfer && e.dataTransfer.files) {
                const dropped = Array.from(e.dataTransfer.files);
                this.addFilesToBulk(dropped);
            }
        },

        addFilesToBulk(fileList) {
            fileList.forEach(file => {
                const fileType = this.detectFileTypeFromName(file.name);
                const title = this.getTitleFromFilename(file.name);
                this.bulkUpload.files.push({
                    file: file,
                    title: title,
                    fileType: fileType,
                    status: 'pending',
                    progress: 0,
                    error: null
                });
            });
        },

        removeBulkFile(index) {
            this.bulkUpload.files.splice(index, 1);
        },

        clearBulkFiles() {
            this.bulkUpload.files = [];
        },

        detectFileTypeFromName(fileName) {
            const ext = fileName.split('.').pop().toLowerCase();
            const videoExts = ['mp4', 'avi', 'mov', 'wmv', 'mkv', 'webm', 'flv', 'm4v', '3gp', 'ts'];
            const pdfExts = ['pdf'];
            const imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp', 'ico', 'tiff'];
            
            if (videoExts.includes(ext)) return 'video';
            if (pdfExts.includes(ext)) return 'pdf';
            if (imageExts.includes(ext)) return 'image';
            return 'document';
        },

        getTitleFromFilename(fileName) {
            const lastDot = fileName.lastIndexOf('.');
            if (lastDot <= 0) return fileName;
            return fileName.substring(0, lastDot);
        },

        formatFileSize(bytes) {
            if (!bytes || bytes === 0) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        },

        getBulkTypeBadgeClass(fileType) {
            switch(fileType) {
                case 'video': return 'bg-danger-subtle text-danger border border-danger-subtle';
                case 'pdf': return 'bg-danger bg-opacity-10 text-danger border border-danger-subtle';
                case 'image': return 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                default: return 'bg-primary-subtle text-primary border border-primary-subtle';
            }
        },

        getBulkTypeLabel(fileType) {
            switch(fileType) {
                case 'video': return 'فيديو';
                case 'pdf': return 'PDF';
                case 'image': return 'صورة';
                default: return 'مستند';
            }
        },

        async startBulkUpload() {
            const pendingFiles = this.bulkUpload.files.filter(f => f.status === 'pending');
            if (pendingFiles.length === 0) return;

            this.bulkUpload.isUploading = true;

            for (const item of pendingFiles) {
                if (!this.bulkUpload.isUploading) break;

                item.status = 'uploading';
                item.progress = 0;

                try {
                    await this.uploadSingleBulkFile(item);
                    item.status = 'success';
                    item.progress = 100;
                } catch (err) {
                    item.status = 'error';
                    item.error = err.message || err || 'فشل في رفع الملف';
                }

                this.bulkUpload.completedCount = this.bulkUpload.files.filter(f => f.status === 'success' || f.status === 'error').length;
            }

            this.bulkUpload.isUploading = false;
            this.fetchTree(); // Refresh directory tree immediately!
        },

        uploadSingleBulkFile(item) {
            return new Promise((resolve, reject) => {
                const formData = new FormData();
                formData.append('lesson_file', item.file);
                formData.append('title', item.title);
                formData.append('file_type', item.fileType);
                if (this.currentFolderId) {
                    formData.append('folder_id', this.currentFolderId);
                }

                const xhr = new XMLHttpRequest();
                xhr.open('POST', `/api/courses/${this.courseId}/lessons/bulk`);
                xhr.setRequestHeader('X-CSRF-TOKEN', this.csrfToken);
                xhr.setRequestHeader('Accept', 'application/json');

                xhr.upload.onprogress = (e) => {
                    if (e.lengthComputable) {
                        const percent = Math.round((e.loaded / e.total) * 100);
                        item.progress = percent;
                    }
                };

                xhr.onload = () => {
                    let resData = null;
                    try {
                        resData = JSON.parse(xhr.responseText);
                    } catch (e) {}

                    if (xhr.status >= 200 && xhr.status < 300) {
                        resolve(resData);
                    } else {
                        const msg = (resData && (resData.message || resData.error))
                            || (resData && resData.errors ? Object.values(resData.errors).flat().join(' ') : null)
                            || 'خطأ في الرفع (' + xhr.status + ')';
                        reject(new Error(msg));
                    }
                };

                xhr.onerror = () => {
                    reject(new Error('خطأ في الاتصال بالسيرفر'));
                };

                xhr.send(formData);
            });
        }
    };
}
</script>
