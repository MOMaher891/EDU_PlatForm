<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseFolder;
use App\Models\Lesson;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class LessonApiController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Create a new lesson/content item.
     */
    public function store(Request $request, Course $course)
    {
        $user = Auth::user();
        if (!$user->isAdmin() && ($user->isInstructor() && $course->instructor_id !== $user->id)) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        // Clean up video_url if it points to an internal uploaded file
        if ($request->filled('video_url')) {
            $videoUrl = $request->input('video_url');
            if (str_contains($videoUrl, '/media/lessons/') || str_contains($videoUrl, '/storage/')) {
                $request->merge(['video_url' => null]);
            }
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
            'video_url' => 'nullable|url|max:500',
            'video_duration' => 'nullable|integer|min:0',
            'file_type' => 'required|in:video,pdf,document,quiz,image',
            'order_index' => 'nullable|integer|min:0',
            'price' => 'nullable|numeric|min:0',
            'is_free' => 'boolean',
            'is_active' => 'boolean',
            'folder_id' => 'nullable|integer|exists:course_folders,id',
            'lesson_file' => 'nullable|file|max:' . Setting::getMaxFileSizeKB(),
            'exam_id' => 'nullable|integer|exists:exams,id',
            'prerequisite_exam_id' => 'nullable|integer|exists:exams,id',
            'required_pass_percentage' => 'nullable|integer|min:0|max:100',
            'is_prerequisite_mandatory' => 'boolean'
        ]);

        // If folder_id is supplied, verify it belongs to this course
        if ($request->folder_id) {
            $folder = CourseFolder::where('id', $request->folder_id)
                ->where('course_id', $course->id)
                ->first();
            if (!$folder) {
                return response()->json(['error' => 'Invalid folder selected.'], 400);
            }
        }

        try {
            $data = $request->except(['lesson_file']);
            $data['course_id'] = $course->id;
            
            // In API requests, boolean fields can be passed as strings or ints
            $data['is_free'] = $request->boolean('is_free');
            $data['is_active'] = $request->boolean('is_active');
            
            $data['exam_id'] = $request->input('exam_id') ?: null;
            $data['prerequisite_exam_id'] = $request->input('prerequisite_exam_id') ?: null;
            $data['required_pass_percentage'] = $request->input('required_pass_percentage', 50);
            $data['is_prerequisite_mandatory'] = $request->boolean('is_prerequisite_mandatory', true);

            // Handle file upload
            if ($request->hasFile('lesson_file') && $request->file('lesson_file')->isValid()) {
                $file = $request->file('lesson_file');
                $fileName = time() . '_' . $file->getClientOriginalName();
                $filePath = $file->storeAs('lessons', $fileName, 'permanent');

                $data['file_path'] = $filePath;
                $data['file_name'] = $file->getClientOriginalName();
                $data['file_size'] = $file->getSize();
                $data['mime_type'] = $file->getMimeType();

                // Update file_type based on mime type if not explicitly set
                if (str_starts_with($data['mime_type'], 'video/')) {
                    $data['file_type'] = 'video';
                } elseif (str_starts_with($data['mime_type'], 'image/')) {
                    $data['file_type'] = 'image';
                } elseif ($data['mime_type'] === 'application/pdf') {
                    $data['file_type'] = 'pdf';
                } elseif (
                    in_array($data['mime_type'], [
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/vnd.ms-excel',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.ms-powerpoint',
                        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                        'text/plain'
                    ])
                ) {
                    $data['file_type'] = 'document';
                }
            }

            // Set order index
            if (!isset($data['order_index'])) {
                if ($request->folder_id) {
                    $data['order_index'] = Lesson::where('folder_id', $request->folder_id)->max('order_index') + 1;
                } else {
                    $data['order_index'] = Lesson::where('course_id', $course->id)->whereNull('folder_id')->max('order_index') + 1;
                }
            }

            $lesson = Lesson::create($data);

            return response()->json([
                'success' => true,
                'lesson' => $lesson
            ], 201);

        } catch (\Exception $e) {
            Log::error('Error storing lesson: ' . $e->getMessage(), [
                'course_id' => $course->id,
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Failed to create lesson: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Bulk upload lessons/files to a course or folder.
     */
    public function bulkUpload(Request $request, Course $course)
    {
        $user = Auth::user();
        if (!$user->isAdmin() && ($user->isInstructor() && $course->instructor_id !== $user->id)) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'folder_id' => 'nullable|integer|exists:course_folders,id',
            'files' => 'nullable|array',
            'files.*' => 'file|max:' . Setting::getMaxFileSizeKB(),
            'lesson_file' => 'nullable|file|max:' . Setting::getMaxFileSizeKB(),
            'file' => 'nullable|file|max:' . Setting::getMaxFileSizeKB(),
            'title' => 'nullable|string|max:255',
            'file_type' => 'nullable|string|in:video,pdf,document,quiz,image'
        ]);

        if ($request->filled('folder_id')) {
            $folder = CourseFolder::where('id', $request->folder_id)
                ->where('course_id', $course->id)
                ->first();
            if (!$folder) {
                return response()->json(['error' => 'المجلد المحدد غير صالح لهذه الدورة.'], 400);
            }
        }

        $uploadedFiles = [];
        if ($request->hasFile('files')) {
            $uploadedFiles = $request->file('files');
        } elseif ($request->hasFile('lesson_file')) {
            $uploadedFiles = [$request->file('lesson_file')];
        } elseif ($request->hasFile('file')) {
            $uploadedFiles = [$request->file('file')];
        }

        if (empty($uploadedFiles)) {
            return response()->json(['error' => 'لم يتم إرسال أي ملفات للرفع.'], 400);
        }

        $createdLessons = [];
        $folderId = $request->input('folder_id') ?: null;

        $videoExts = ['mp4', 'avi', 'mov', 'wmv', 'mkv', 'webm', 'flv', 'm4v', '3gp', 'ts'];
        $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp', 'ico', 'tiff'];
        $pdfExts = ['pdf'];

        try {
            foreach ($uploadedFiles as $file) {
                if (!$file->isValid()) {
                    continue;
                }

                $originalName = $file->getClientOriginalName();
                $ext = strtolower($file->getClientOriginalExtension());
                $mime = $file->getMimeType() ?: '';

                // Title: use custom if single file & provided, otherwise strip extension
                $title = $request->input('title');
                if (count($uploadedFiles) > 1 || empty($title)) {
                    $title = pathinfo($originalName, PATHINFO_FILENAME);
                    if (empty(trim($title))) {
                        $title = $originalName;
                    }
                }

                // File type: use custom if provided, otherwise detect from extension/mime
                $fileType = $request->input('file_type');
                if (count($uploadedFiles) > 1 || empty($fileType)) {
                    if (in_array($ext, $videoExts) || str_starts_with($mime, 'video/')) {
                        $fileType = 'video';
                    } elseif (in_array($ext, $pdfExts) || $mime === 'application/pdf') {
                        $fileType = 'pdf';
                    } elseif (in_array($ext, $imageExts) || str_starts_with($mime, 'image/')) {
                        $fileType = 'image';
                    } else {
                        $fileType = 'document';
                    }
                }

                // Unique safe filename
                $safeName = time() . '_' . uniqid() . '_' . preg_replace('/[^\w\.\-_]/u', '_', $originalName);
                $filePath = $file->storeAs('lessons', $safeName, 'permanent');

                // Order index
                if ($folderId) {
                    $orderIndex = (Lesson::where('folder_id', $folderId)->max('order_index') ?? 0) + 1;
                } else {
                    $orderIndex = (Lesson::where('course_id', $course->id)->whereNull('folder_id')->max('order_index') ?? 0) + 1;
                }

                $lesson = Lesson::create([
                    'course_id' => $course->id,
                    'folder_id' => $folderId,
                    'title' => $title,
                    'file_type' => $fileType,
                    'file_path' => $filePath,
                    'file_name' => $originalName,
                    'file_size' => $file->getSize(),
                    'mime_type' => $mime,
                    'order_index' => $orderIndex,
                    'is_free' => false,
                    'is_active' => true,
                    'price' => null,
                    'content' => null,
                    'required_pass_percentage' => 50,
                    'is_prerequisite_mandatory' => true,
                ]);

                $createdLessons[] = $lesson;
            }

            return response()->json([
                'success' => true,
                'count' => count($createdLessons),
                'lessons' => $createdLessons
            ], 201);

        } catch (\Exception $e) {
            Log::error('Error in bulkUpload lessons: ' . $e->getMessage(), [
                'course_id' => $course->id,
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'حدث خطأ أثناء الرفع الجماعي: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update an existing lesson.
     */
    public function update(Request $request, Lesson $lesson)
    {
        $user = Auth::user();
        $course = $lesson->course;
        if (!$user->isAdmin() && ($user->isInstructor() && $course->instructor_id !== $user->id)) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        // Clean up video_url if it points to an internal uploaded file
        if ($request->filled('video_url')) {
            $videoUrl = $request->input('video_url');
            if (str_contains($videoUrl, '/media/lessons/') || str_contains($videoUrl, '/storage/')) {
                $request->merge(['video_url' => null]);
            }
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
            'video_url' => 'nullable|url|max:500',
            'video_duration' => 'nullable|integer|min:0',
            'file_type' => 'required|in:video,pdf,document,quiz,image',
            'order_index' => 'nullable|integer|min:0',
            'price' => 'nullable|numeric|min:0',
            'is_free' => 'boolean',
            'is_active' => 'boolean',
            'lesson_file' => 'nullable|file|max:' . Setting::getMaxFileSizeKB(),
            'exam_id' => 'nullable|integer|exists:exams,id',
            'prerequisite_exam_id' => 'nullable|integer|exists:exams,id',
            'required_pass_percentage' => 'nullable|integer|min:0|max:100',
            'is_prerequisite_mandatory' => 'boolean'
        ]);

        try {
            $data = $request->except(['lesson_file']);
            $data['is_free'] = $request->boolean('is_free');
            $data['is_active'] = $request->boolean('is_active');

            $data['exam_id'] = $request->input('exam_id') ?: null;
            $data['prerequisite_exam_id'] = $request->input('prerequisite_exam_id') ?: null;
            $data['required_pass_percentage'] = $request->input('required_pass_percentage', 50);
            $data['is_prerequisite_mandatory'] = $request->boolean('is_prerequisite_mandatory', true);

            // Handle file upload
            if ($request->hasFile('lesson_file') && $request->file('lesson_file')->isValid()) {
                // Delete old file if exists
                if ($lesson->file_path && Storage::disk('permanent')->exists($lesson->file_path)) {
                    Storage::disk('permanent')->delete($lesson->file_path);
                }
                if ($lesson->file_path && Storage::disk('public')->exists($lesson->file_path)) {
                    Storage::disk('public')->delete($lesson->file_path);
                }

                $file = $request->file('lesson_file');
                $fileName = time() . '_' . $file->getClientOriginalName();
                $filePath = $file->storeAs('lessons', $fileName, 'permanent');

                $data['file_path'] = $filePath;
                $data['file_name'] = $file->getClientOriginalName();
                $data['file_size'] = $file->getSize();
                $data['mime_type'] = $file->getMimeType();

                // Update file_type based on mime type if not explicitly set
                if (str_starts_with($data['mime_type'], 'video/')) {
                    $data['file_type'] = 'video';
                } elseif (str_starts_with($data['mime_type'], 'image/')) {
                    $data['file_type'] = 'image';
                } elseif ($data['mime_type'] === 'application/pdf') {
                    $data['file_type'] = 'pdf';
                } elseif (
                    in_array($data['mime_type'], [
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/vnd.ms-excel',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.ms-powerpoint',
                        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                        'text/plain'
                    ])
                ) {
                    $data['file_type'] = 'document';
                }
            }

            $lesson->update($data);

            return response()->json([
                'success' => true,
                'lesson' => $lesson
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating lesson: ' . $e->getMessage(), [
                'lesson_id' => $lesson->id,
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Failed to update lesson: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Move a lesson to another folder or change order index.
     */
    public function move(Request $request, Lesson $lesson)
    {
        $user = Auth::user();
        $course = $lesson->course;
        if (!$user->isAdmin() && ($user->isInstructor() && $course->instructor_id !== $user->id)) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'folder_id' => 'nullable|integer|exists:course_folders,id',
            'order_index' => 'nullable|integer'
        ]);

        $targetFolderId = $request->folder_id;

        // Verify folder belongs to the same course
        if ($targetFolderId) {
            $folder = CourseFolder::where('id', $targetFolderId)
                ->where('course_id', $course->id)
                ->first();
            if (!$folder) {
                return response()->json(['error' => 'Target folder must belong to the same course.'], 400);
            }
        }

        $lesson->update([
            'folder_id' => $targetFolderId,
            'order_index' => $request->order_index ?? $lesson->order_index
        ]);

        return response()->json([
            'success' => true,
            'lesson' => $lesson
        ]);
    }

    /**
     * Delete a lesson.
     */
    public function destroy(Lesson $lesson)
    {
        $user = Auth::user();
        $course = $lesson->course;
        if (!$user->isAdmin() && ($user->isInstructor() && $course->instructor_id !== $user->id)) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        try {
            $lesson->delete(); // This calls the boot deleted/deleting callback to clean files
            return response()->json([
                'success' => true,
                'message' => 'Lesson deleted successfully.'
            ]);
        } catch (\Exception $e) {
            Log::error('Error deleting lesson: ' . $e->getMessage(), [
                'lesson_id' => $lesson->id,
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Failed to delete lesson.'], 500);
        }
    }
}
