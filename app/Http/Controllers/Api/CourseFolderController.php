<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseFolder;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CourseFolderController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Get the complete recursive folder and content tree for a course.
     * High performance: fetches all folders and lessons in 2 queries,
     * then builds the tree in memory to avoid N+1 queries.
     */
    public function tree(Course $course)
    {
        $user = Auth::user();
        // Authorize: Admin or Instructor who owns this course
        if (!$user->isAdmin() && !($user->isInstructor() && $course->instructor_id === $user->id)) {
            return response()->json(['error' => 'Unauthorized access to this course content.'], 403);
        }

        try {
            // 1. Fetch folders sorted naturally ascending by title, and lessons sorted by order_index
            $folders = CourseFolder::where('course_id', $course->id)
                ->get()
                ->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)
                ->values();

            $lessons = Lesson::where('course_id', $course->id)
                ->orderBy('order_index')
                ->get();

            $foldersById = [];
            $rootNodes = [];

            // 2. Map folders to helper array structure
            foreach ($folders as $folder) {
                $foldersById[$folder->id] = [
                    'id' => $folder->id,
                    'type' => 'folder',
                    'title' => $folder->title,
                    'parent_id' => $folder->parent_id,
                    'price' => $folder->price,
                    'is_published' => (bool) ($folder->is_published ?? true),
                    'order_index' => $folder->order_index,
                    'children' => []
                ];
            }

            // 3. Place lessons in their folders or root
            foreach ($lessons as $lesson) {
                $lessonData = [
                    'id' => $lesson->id,
                    'type' => 'file',
                    'title' => $lesson->title,
                    'content' => $lesson->content,
                    'file_type' => $lesson->file_type ?? 'file',
                    'file_name' => $lesson->file_name,
                    'file_size' => $lesson->file_size_human ?? '0 B',
                    'file_url' => $lesson->file_url,
                    'video_url' => $lesson->playable_video_url,
                    'is_free' => (bool) $lesson->is_free,
                    'is_active' => (bool) $lesson->is_active,
                    'price' => $lesson->price,
                    'order_index' => $lesson->order_index,
                    'folder_id' => $lesson->folder_id
                ];

                if ($lesson->folder_id && isset($foldersById[$lesson->folder_id])) {
                    $foldersById[$lesson->folder_id]['children'][] = $lessonData;
                } else {
                    $rootNodes[] = $lessonData;
                }
            }

            // 4. Place folders in their parent folders or root
            foreach ($foldersById as $folderId => $folderData) {
                $parentId = $folderData['parent_id'];
                if ($parentId && isset($foldersById[$parentId])) {
                    // Note: Use reference to allow nested updates
                    $foldersById[$parentId]['children'][] = &$foldersById[$folderId];
                } else {
                    $rootNodes[] = &$foldersById[$folderId];
                }
            }

            // 5. Clean references and sort:
            // Since elements were retrieved sorted, folders/files are naturally in order.
            // We return the tree root.
            return response()->json($rootNodes);

        } catch (\Exception $e) {
            Log::error('Error loading course tree: ' . $e->getMessage(), [
                'course_id' => $course->id,
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Server error occurred while loading folder tree.'], 500);
        }
    }

    /**
     * Store a newly created folder.
     */
    public function store(Request $request, Course $course)
    {
        $user = Auth::user();
        if (!$user->isAdmin() && !($user->isInstructor() && $course->instructor_id === $user->id)) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'parent_id' => 'nullable|integer|exists:course_folders,id',
            'price' => 'nullable|numeric|min:0',
            'order_index' => 'nullable|integer',
            'is_published' => 'nullable|boolean'
        ]);

        // If parent_id is supplied, verify it belongs to this course
        if ($request->parent_id) {
            $parent = CourseFolder::where('id', $request->parent_id)
                ->where('course_id', $course->id)
                ->first();
            if (!$parent) {
                return response()->json(['error' => 'Invalid parent folder.'], 400);
            }
        }

        $folder = CourseFolder::create([
            'course_id' => $course->id,
            'parent_id' => $request->parent_id,
            'title' => $request->title,
            'price' => $request->price,
            'is_published' => $request->has('is_published') ? $request->boolean('is_published') : true,
            'order_index' => $request->order_index ?? 0
        ]);

        return response()->json([
            'success' => true,
            'folder' => $folder
        ], 201);
    }

    /**
     * Update the folder title/rename.
     */
    public function update(Request $request, CourseFolder $folder)
    {
        $user = Auth::user();
        $course = $folder->course;
        if (!$user->isAdmin() && !($user->isInstructor() && $course->instructor_id === $user->id)) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'price' => 'nullable|numeric|min:0',
            'is_published' => 'sometimes|boolean'
        ]);

        $updateData = [];
        if ($request->has('title')) {
            $updateData['title'] = $request->title;
        }
        if ($request->exists('price')) {
            $updateData['price'] = $request->price;
        }
        if ($request->has('is_published')) {
            $updateData['is_published'] = $request->boolean('is_published');
        }

        $folder->update($updateData);

        return response()->json([
            'success' => true,
            'folder' => $folder
        ]);
    }

    /**
     * Move folder to another folder or change order.
     */
    public function move(Request $request, CourseFolder $folder)
    {
        $user = Auth::user();
        $course = $folder->course;
        if (!$user->isAdmin() && !($user->isInstructor() && $course->instructor_id === $user->id)) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'parent_id' => 'nullable|integer|exists:course_folders,id',
            'order_index' => 'nullable|integer'
        ]);

        $targetParentId = $request->parent_id;

        // 1. Verify parent belongs to same course
        if ($targetParentId) {
            $parent = CourseFolder::where('id', $targetParentId)
                ->where('course_id', $course->id)
                ->first();
            if (!$parent) {
                return response()->json(['error' => 'Target parent folder must belong to the same course.'], 422);
            }

            // 2. Prevent circular reference (moving folder into itself or its descendant)
            if ($this->isDescendant($folder->id, $targetParentId)) {
                return response()->json(['error' => 'Cannot move a folder inside itself or its sub-folders.'], 422);
            }
        }

        $folder->update([
            'parent_id' => $targetParentId,
            'order_index' => $request->order_index ?? $folder->order_index
        ]);

        return response()->json([
            'success' => true,
            'folder' => $folder
        ]);
    }

    /**
     * Delete the folder (soft deletes automatically cascaded).
     */
    public function destroy(CourseFolder $folder)
    {
        $user = Auth::user();
        $course = $folder->course;
        if (!$user->isAdmin() && !($user->isInstructor() && $course->instructor_id === $user->id)) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $folder->delete();

        return response()->json([
            'success' => true,
            'message' => 'Folder and all its contents deleted successfully.'
        ]);
    }

    /**
     * Recursive helper to check if a folder is a descendant of another.
     */
    private function isDescendant($folderId, $targetParentId)
    {
        if ($folderId == $targetParentId) {
            return true;
        }

        $current = CourseFolder::find($targetParentId);
        while ($current && $current->parent_id) {
            if ($current->parent_id == $folderId) {
                return true;
            }
            $current = CourseFolder::find($current->parent_id);
        }

        return false;
    }

    /**
     * Batch reorder items (folders and lessons) within a parent container.
     */
    public function reorder(Request $request, Course $course)
    {
        $user = Auth::user();
        if (!$user->isAdmin() && !($user->isInstructor() && $course->instructor_id === $user->id)) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|integer',
            'items.*.type' => 'required|in:folder,file',
            'parent_id' => 'nullable|integer'
        ]);

        try {
            \DB::transaction(function () use ($request, $course) {
                $parentId = $request->parent_id;

                foreach ($request->items as $index => $item) {
                    if ($item['type'] === 'folder') {
                        CourseFolder::where('id', $item['id'])
                            ->where('course_id', $course->id)
                            ->update([
                                'parent_id' => $parentId,
                                'order_index' => $index
                            ]);
                    } else {
                        Lesson::where('id', $item['id'])
                            ->where('course_id', $course->id)
                            ->update([
                                'folder_id' => $parentId,
                                'order_index' => $index
                            ]);
                    }
                }
            });

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('Error batch reordering course content tree: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to batch reorder items.'], 500);
        }
    }
}
